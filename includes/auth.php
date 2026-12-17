<?php
declare(strict_types=1);

const TOKEN_HOURS = 8;
const RATE_WINDOW_MINUTES = 15;
const MAX_FAILED_LOGINS = 10;
const MAX_MESSAGES = 5;

function rate_limited(PDO $pdo, string $action, int $max): bool
{
    $pdo->exec('DELETE FROM rate_limits WHERE created_at < NOW() - INTERVAL ' . RATE_WINDOW_MINUTES . ' MINUTE');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM rate_limits WHERE action = ? AND ip = ?');
    $stmt->execute([$action, $_SERVER['REMOTE_ADDR'] ?? '']);
    return (int) $stmt->fetchColumn() >= $max;
}

function rate_record(PDO $pdo, string $action): void
{
    $pdo->prepare('INSERT INTO rate_limits (action, ip) VALUES (?, ?)')->execute([$action, $_SERVER['REMOTE_ADDR'] ?? '']);
}

/** Returns the admin's id, or null if the username or password is wrong. */
function check_login(PDO $pdo, string $username, string $password): ?int
{
    $stmt = $pdo->prepare('SELECT id, password_hash FROM admin_users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        return (int) $user['id'];
    }
    rate_record($pdo, 'login');
    return null;
}

/** Only a hash is stored, so the returned token can't be read back later. */
function issue_token(PDO $pdo, int $adminId): string
{
    $token = bin2hex(random_bytes(32));
    $pdo->exec('DELETE FROM api_tokens WHERE expires_at < NOW()');
    $pdo->prepare('INSERT INTO api_tokens (admin_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL ' . TOKEN_HOURS . ' HOUR)')
        ->execute([$adminId, hash('sha256', $token)]);
    return $token;
}

function token_is_valid(PDO $pdo, string $token): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM api_tokens WHERE token_hash = ? AND expires_at > NOW()');
    $stmt->execute([hash('sha256', $token)]);
    return (int) $stmt->fetchColumn() > 0;
}

function revoke_token(PDO $pdo, string $token): void
{
    $pdo->prepare('DELETE FROM api_tokens WHERE token_hash = ?')->execute([hash('sha256', $token)]);
}

/** Returns a problem to show, or null once the password is changed. Signs out every API token. */
function change_password(PDO $pdo, int $adminId, string $current, string $new, string $repeat): ?string
{
    $stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
    $stmt->execute([$adminId]);
    if (!password_verify($current, (string) $stmt->fetchColumn())) {
        return 'The current password is wrong.';
    }
    if (strlen($new) < 10 || strlen($new) > 72) {
        return 'The new password must be 10 to 72 characters.';
    }
    if ($new !== $repeat) {
        return 'The new passwords don\'t match.';
    }
    $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $adminId]);
    $pdo->prepare('DELETE FROM api_tokens WHERE admin_id = ?')->execute([$adminId]);
    return null;
}

/** True while the password from database/seed.sql is still in use. */
function uses_default_password(PDO $pdo, int $adminId): bool
{
    $stmt = $pdo->prepare('SELECT password_hash FROM admin_users WHERE id = ?');
    $stmt->execute([$adminId]);
    return password_verify('password', (string) $stmt->fetchColumn());
}
