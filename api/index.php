<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/content.php';
require_once __DIR__ . '/../includes/auth.php';

ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
// Safe to open to any site: access uses bearer tokens, never cookies.
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

function respond(int $status, ?array $body = null): never
{
    http_response_code($status);
    if ($body !== null) {
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }
    exit;
}

function fail(int $status, string $message, array $fields = []): never
{
    respond($status, ['error' => ['message' => $message] + ($fields ? ['fields' => $fields] : [])]);
}

function not_allowed(string $allowed): never
{
    header("Allow: {$allowed}");
    fail(405, "Method not allowed. Use: {$allowed}.");
}

function json_body(): array
{
    $body = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($body) || ($body && array_is_list($body))) {
        fail(400, 'Send a JSON object as the request body (in Postman: Body > raw > JSON).');
    }
    return $body;
}

function bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    return preg_match('/^Bearer\s+(\S+)$/i', $header, $m) ? $m[1] : null;
}

set_exception_handler(function (Throwable $e): void {
    if ($e instanceof ContentError) {
        fail(422, $e->getMessage(), $e->fields);
    }
    error_log((string) $e);
    // Can't connect, unknown database, missing table
    if ($e instanceof PDOException && in_array($e->errorInfo[1] ?? null, [2002, 1049, 1146], true)) {
        fail(503, 'Database unavailable. Check that MySQL is running and database/schema.sql has been imported.');
    }
    fail(500, 'Something went wrong on the server.');
});

$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'OPTIONS') {
    respond(204);
}

$parts = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
$resource = $parts[0];
$resources = content_resources();

if ($resource === '') {
    respond(200, ['data' => ['name' => 'Portfolio API', 'resources' => array_keys($resources)]]);
}

$pdo = get_db();
$token = bearer_token();
$isAdmin = $token !== null && token_is_valid($pdo, $token);

$requireAdmin = function () use ($isAdmin, $token): void {
    if (!$isAdmin) {
        header('WWW-Authenticate: Bearer');
        fail(401, $token === null
            ? 'Log in with POST /auth/login and send the token as a Bearer token.'
            : 'This token is invalid or has expired. Log in again.');
    }
};

// --- Auth ---
if ($resource === 'auth') {
    $action = count($parts) === 2 ? $parts[1] : '';
    if ($action !== 'login' && $action !== 'logout') {
        fail(404, 'Not found.');
    }
    if ($method !== 'POST') {
        not_allowed('POST');
    }
    if ($action === 'logout') {
        $requireAdmin();
        revoke_token($pdo, $token);
        respond(204);
    }

    $body = json_body();
    if (!is_string($body['username'] ?? null) || !is_string($body['password'] ?? null)) {
        fail(422, 'Send a username and a password.');
    }
    if (rate_limited($pdo, 'login', MAX_FAILED_LOGINS)) {
        fail(429, 'Too many failed logins. Try again in ' . RATE_WINDOW_MINUTES . ' minutes.');
    }
    $adminId = check_login($pdo, $body['username'], $body['password']);
    if ($adminId === null) {
        fail(401, 'Wrong username or password.');
    }
    respond(200, ['data' => ['token' => issue_token($pdo, $adminId), 'token_type' => 'Bearer', 'expires_in' => TOKEN_HOURS * 3600]]);
}

// --- Content ---
if (!isset($resources[$resource]) || count($parts) > 2 || ($resource === 'profile' && isset($parts[1]))) {
    fail(404, 'Not found.');
}
$notFound = "{$resources[$resource]['singular']} not found.";

$id = $resource === 'profile' ? 1 : null;
if (isset($parts[1])) {
    $id = filter_var($parts[1], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        fail(404, $notFound);
    }
}

$allowed = match (true) {
    $resource === 'profile' => 'GET, PUT, PATCH',
    $id === null => 'GET, POST',
    $resource === 'messages' => 'GET, PATCH, DELETE',
    default => 'GET, PUT, PATCH, DELETE',
};
if (!in_array($method, explode(', ', $allowed), true)) {
    not_allowed($allowed);
}

// The public can read content and send a message. Everything else needs a token.
$isPublic = $resource === 'messages' ? $method === 'POST' : $method === 'GET';
if (!$isPublic) {
    $requireAdmin();
}

// Without a token, hide private fields and projects that aren't on the portfolio.
$visible = fn (array $row): bool => $isAdmin || $resource !== 'projects' || $row['is_featured'];
$present = fn (array $row): array => $isAdmin ? $row : array_filter(
    $row,
    fn (string $name): bool => empty($resources[$resource]['fields'][$name]['private']),
    ARRAY_FILTER_USE_KEY
);

if ($id === null && $method === 'GET') {
    $rows = array_values(array_filter(content_list($pdo, $resource), $visible));
    respond(200, ['data' => array_map($present, $rows)]);
}

if ($id === null) {
    $body = json_body();
    if ($resource === 'messages' && !$isAdmin && rate_limited($pdo, 'message', MAX_MESSAGES)) {
        fail(429, 'Too many messages. Try again in ' . RATE_WINDOW_MINUTES . ' minutes.');
    }
    $id = content_save($pdo, $resource, null, $body, 'create');
    if ($resource === 'messages' && !$isAdmin) {
        rate_record($pdo, 'message');
    }
    respond(201, ['data' => content_get($pdo, $resource, $id)]);
}

$row = content_get($pdo, $resource, $id);
if ($row === null || !$visible($row)) {
    fail(404, $notFound);
}

switch ($method) {
    case 'GET':
        respond(200, ['data' => $present($row)]);
    case 'DELETE':
        content_delete($pdo, $resource, $id);
        respond(204);
    default:
        content_save($pdo, $resource, $id, json_body(), $method === 'PUT' ? 'replace' : 'patch');
        respond(200, ['data' => content_get($pdo, $resource, $id)]);
}
