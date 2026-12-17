<?php
declare(strict_types=1);

/**
 * Every editable content type, shared by the CMS (admin/) and the API (api/).
 *
 * Field options: label, type (text|textarea|email|url|path|int|bool|enum), max,
 * required, options (enum), default, private (only returned to a signed-in admin),
 * only ('create' or 'update' when a field can't be set in the other case).
 */
function content_resources(): array
{
    $sort = ['label' => 'Sort order', 'type' => 'int', 'default' => 0];

    return [
        'profile' => [
            'label' => 'Profile', 'singular' => 'Profile', 'table' => 'profile', 'title' => 'full_name',
            'fields' => [
                'full_name' => ['label' => 'Full name', 'type' => 'text', 'max' => 100, 'required' => true],
                'headline' => ['label' => 'Headline', 'type' => 'text', 'max' => 160, 'required' => true],
                'bio_short' => ['label' => 'Short bio (hero)', 'type' => 'textarea', 'max' => 300, 'required' => true],
                'bio_long' => ['label' => 'Long bio (about)', 'type' => 'textarea', 'max' => 5000, 'required' => true],
                'location' => ['label' => 'Location', 'type' => 'text', 'max' => 120, 'required' => true],
                'email_primary' => ['label' => 'Email', 'type' => 'email', 'max' => 120, 'required' => true],
                'email_secondary' => ['label' => 'Second email (not public)', 'type' => 'email', 'max' => 120, 'private' => true],
                'phone' => ['label' => 'Phone (not public)', 'type' => 'text', 'max' => 30, 'private' => true],
                'photo_url' => ['label' => 'Photo path or URL', 'type' => 'path', 'max' => 255],
                'cv_url' => ['label' => 'CV path or URL', 'type' => 'path', 'max' => 255],
                'github_url' => ['label' => 'GitHub URL', 'type' => 'url', 'max' => 255],
                'linkedin_url' => ['label' => 'LinkedIn URL', 'type' => 'url', 'max' => 255],
            ],
        ],
        'projects' => [
            'label' => 'Projects', 'singular' => 'Project', 'table' => 'projects', 'title' => 'title',
            'order' => 'sort_order, id',
            'fields' => [
                'title' => ['label' => 'Title', 'type' => 'text', 'max' => 100, 'required' => true],
                'slug' => ['label' => 'Slug (blank = from title)', 'type' => 'text', 'max' => 100],
                'status' => ['label' => 'Status', 'type' => 'enum', 'options' => ['live', 'prototype', 'in_progress', 'completed'], 'default' => 'prototype'],
                'role' => ['label' => 'Your role', 'type' => 'text', 'max' => 100, 'required' => true],
                'period_label' => ['label' => 'Period', 'type' => 'text', 'max' => 50],
                'summary' => ['label' => 'Summary (card)', 'type' => 'textarea', 'max' => 255, 'required' => true],
                'description' => ['label' => 'Description (details popup)', 'type' => 'textarea', 'max' => 5000],
                'thumbnail_url' => ['label' => 'Thumbnail path or URL', 'type' => 'path', 'max' => 255],
                'live_url' => ['label' => 'Live URL', 'type' => 'url', 'max' => 255],
                'repo_url' => ['label' => 'GitHub URL', 'type' => 'url', 'max' => 255],
                'is_featured' => ['label' => 'Show on the portfolio', 'type' => 'bool', 'default' => true],
                'sort_order' => $sort,
            ],
        ],
        'skills' => [
            'label' => 'Skills', 'singular' => 'Skill', 'table' => 'skills', 'title' => 'name',
            'order' => 'category, sort_order, id',
            'fields' => [
                'name' => ['label' => 'Name', 'type' => 'text', 'max' => 80, 'required' => true],
                'category' => ['label' => 'Category', 'type' => 'enum', 'options' => ['Languages', 'Web & Mobile', 'Databases & DevOps', 'Tools & Concepts'], 'required' => true],
                'sort_order' => $sort,
            ],
        ],
        'experiences' => [
            'label' => 'Experience', 'singular' => 'Experience', 'table' => 'experiences', 'title' => 'title',
            'order' => 'sort_order, id',
            'fields' => [
                'title' => ['label' => 'Title', 'type' => 'text', 'max' => 120, 'required' => true],
                'organization' => ['label' => 'Organization', 'type' => 'text', 'max' => 150, 'required' => true],
                'location' => ['label' => 'Location', 'type' => 'text', 'max' => 120],
                'type' => ['label' => 'Type', 'type' => 'enum', 'options' => ['ojt', 'work', 'venture', 'leadership'], 'required' => true],
                'period_label' => ['label' => 'Period', 'type' => 'text', 'max' => 60, 'required' => true],
                'description' => ['label' => 'Description', 'type' => 'textarea', 'max' => 5000, 'required' => true],
                'sort_order' => $sort,
            ],
        ],
        'education' => [
            'label' => 'Education', 'singular' => 'Education entry', 'table' => 'education', 'title' => 'degree_or_track',
            'order' => 'sort_order, id',
            'fields' => [
                'degree_or_track' => ['label' => 'Degree or track', 'type' => 'text', 'max' => 150, 'required' => true],
                'institution' => ['label' => 'Institution', 'type' => 'text', 'max' => 150, 'required' => true],
                'location' => ['label' => 'Location', 'type' => 'text', 'max' => 120],
                'period_label' => ['label' => 'Period', 'type' => 'text', 'max' => 60, 'required' => true],
                'notes' => ['label' => 'Notes', 'type' => 'text', 'max' => 200],
                'sort_order' => $sort,
            ],
        ],
        'certifications' => [
            'label' => 'Certifications', 'singular' => 'Certification', 'table' => 'certifications', 'title' => 'title',
            'order' => 'sort_order, id',
            'fields' => [
                'title' => ['label' => 'Title', 'type' => 'text', 'max' => 150, 'required' => true],
                'issuer' => ['label' => 'Issuer', 'type' => 'text', 'max' => 120, 'required' => true],
                'year_label' => ['label' => 'Year', 'type' => 'text', 'max' => 20, 'required' => true],
                'credential_url' => ['label' => 'Credential URL', 'type' => 'url', 'max' => 255],
                'sort_order' => $sort,
            ],
        ],
        'messages' => [
            'label' => 'Messages', 'singular' => 'Message', 'table' => 'contact_messages', 'title' => 'sender_name',
            'order' => 'created_at DESC, id DESC',
            'fields' => [
                'sender_name' => ['label' => 'Name', 'type' => 'text', 'max' => 100, 'required' => true, 'only' => 'create'],
                'sender_email' => ['label' => 'Email', 'type' => 'email', 'max' => 120, 'required' => true, 'only' => 'create'],
                'subject' => ['label' => 'Subject', 'type' => 'text', 'max' => 150, 'only' => 'create'],
                'message' => ['label' => 'Message', 'type' => 'textarea', 'max' => 5000, 'required' => true, 'only' => 'create'],
                'is_read' => ['label' => 'Read', 'type' => 'bool', 'only' => 'update'],
            ],
        ],
    ];
}

/** Invalid input. $fields maps each field name to its problem. */
final class ContentError extends RuntimeException
{
    public function __construct(public readonly array $fields)
    {
        parent::__construct('Some fields are invalid.');
    }
}

/**
 * Validate $input and return clean column values.
 * $mode: 'create', 'replace' (omitted fields go back to their default) or 'patch'.
 */
function content_validate(string $resource, array $input, string $mode): array
{
    $fields = content_resources()[$resource]['fields'];
    $phase = $mode === 'create' ? 'create' : 'update';
    $clean = [];
    $errors = [];

    // Ignored so that a GET response can be edited and sent straight back.
    $known = ['id', 'created_at', 'updated_at'];
    if ($resource === 'projects') {
        array_push($known, 'skills', 'skill_ids', 'highlights');
    }
    foreach (array_diff(array_keys($input), array_keys($fields), $known) as $name) {
        $errors[$name] = 'Unknown field.';
    }

    foreach ($fields as $name => $field) {
        if (isset($field['only']) && $field['only'] !== $phase) {
            if (array_key_exists($name, $input)) {
                $errors[$name] = 'This field can\'t be set here.';
            }
            continue;
        }
        if (!array_key_exists($name, $input) && $mode === 'patch') {
            continue;
        }

        $value = $input[$name] ?? null;
        if (is_string($value)) {
            $value = trim($value);
        }
        if ($value === null || $value === '') {
            if (!empty($field['required'])) {
                $errors[$name] = 'Required.';
            } else {
                $clean[$name] = $field['default'] ?? null;
            }
            continue;
        }
        if (!is_scalar($value)) {
            $errors[$name] = 'Must be a single value.';
            continue;
        }

        switch ($field['type']) {
            case 'bool':
                $value = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                $problem = $value === null ? 'Must be true or false.' : null;
                break;
            case 'int':
                $value = is_bool($value) ? false : filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1000000]]);
                $problem = $value === false ? 'Must be a whole number from 0 to 1000000.' : null;
                break;
            default:
                $problem = content_text_problem($field, $value);
                $value = (string) $value;
        }

        if ($problem !== null) {
            $errors[$name] = $problem;
        } else {
            $clean[$name] = $value;
        }
    }

    if ($errors) {
        throw new ContentError($errors);
    }

    return array_map(fn ($v) => is_bool($v) ? (int) $v : $v, $clean);
}

function content_text_problem(array $field, mixed $value): ?string
{
    if (!is_string($value) && !is_int($value)) {
        return 'Must be text.';
    }
    $value = (string) $value;
    if (!mb_check_encoding($value, 'UTF-8')) {
        return 'Must be valid UTF-8 text.';
    }
    if (isset($field['max']) && mb_strlen($value) > $field['max']) {
        return "Must be {$field['max']} characters or fewer.";
    }
    $isHttpUrl = preg_match('~^https?://~i', $value) && filter_var($value, FILTER_VALIDATE_URL);

    return match ($field['type']) {
        'enum' => in_array($value, $field['options'], true) ? null : 'Must be one of: ' . implode(', ', $field['options']) . '.',
        'email' => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Must be a valid email address.',
        'url' => $isHttpUrl ? null : 'Must be a full URL starting with http:// or https://.',
        // A colon is only allowed in an http(s) URL, which rules out javascript: links.
        'path' => $isHttpUrl || !str_contains($value, ':') ? null : 'Must be a file path or an http(s) URL.',
        default => null,
    };
}

/** Validate project highlights: [{"label": ..., "details": ...}, ...] */
function content_validate_highlights(mixed $input): array
{
    if (!is_array($input) || !array_is_list($input)) {
        throw new ContentError(['highlights' => 'Must be a list of {label, details} objects.']);
    }
    $clean = [];
    foreach ($input as $i => $row) {
        $label = is_array($row) ? ($row['label'] ?? null) : null;
        $details = is_array($row) ? ($row['details'] ?? null) : null;
        if (!is_string($label) || !is_string($details) || trim($label) === '' || trim($details) === '') {
            throw new ContentError(['highlights' => 'Highlight ' . ($i + 1) . ' needs both a label and details.']);
        }
        foreach ([[$label, 80, 'label'], [$details, 300, 'details']] as [$text, $max, $name]) {
            $problem = content_text_problem(['type' => 'text', 'max' => $max], trim($text));
            if ($problem !== null) {
                throw new ContentError(['highlights' => 'Highlight ' . ($i + 1) . " {$name}: {$problem}"]);
            }
        }
        $clean[] = ['label' => trim($label), 'details' => trim($details)];
    }
    return $clean;
}

/** Validate the ids of the skills linked to a project. */
function content_validate_skill_ids(PDO $pdo, mixed $input): array
{
    if (!is_array($input)) {
        throw new ContentError(['skill_ids' => 'Must be a list of skill ids.']);
    }
    $existing = $pdo->query('SELECT id FROM skills')->fetchAll(PDO::FETCH_COLUMN);
    $ids = [];
    foreach ($input as $value) {
        $id = is_int($value) || is_string($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
        if ($id === false || !in_array($id, $existing, true)) {
            throw new ContentError(['skill_ids' => 'Contains a skill id that does not exist.']);
        }
        $ids[$id] = $id;
    }
    return array_values($ids);
}

function content_list(PDO $pdo, string $resource): array
{
    $config = content_resources()[$resource];
    $rows = $pdo->query("SELECT * FROM {$config['table']} ORDER BY {$config['order']}")->fetchAll();
    return content_present($pdo, $resource, $rows);
}

function content_get(PDO $pdo, string $resource, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM ' . content_resources()[$resource]['table'] . ' WHERE id = ?');
    $stmt->execute([$id]);
    return content_present($pdo, $resource, $stmt->fetchAll())[0] ?? null;
}

/** Turn flags into booleans and attach each project's skills and highlights. */
function content_present(PDO $pdo, string $resource, array $rows): array
{
    foreach (content_resources()[$resource]['fields'] as $name => $field) {
        if ($field['type'] === 'bool') {
            foreach ($rows as &$row) {
                $row[$name] = (bool) $row[$name];
            }
            unset($row);
        }
    }

    if ($resource === 'projects' && $rows) {
        $skills = $highlights = [];
        $links = $pdo->query('SELECT ps.project_id, s.id, s.name FROM project_skills ps JOIN skills s ON s.id = ps.skill_id ORDER BY s.sort_order, s.id');
        foreach ($links as $link) {
            $skills[$link['project_id']][] = $link;
        }
        foreach ($pdo->query('SELECT project_id, label, details FROM project_highlights ORDER BY sort_order, id') as $h) {
            $highlights[$h['project_id']][] = ['label' => $h['label'], 'details' => $h['details']];
        }
        foreach ($rows as &$row) {
            $row['skill_ids'] = array_column($skills[$row['id']] ?? [], 'id');
            $row['skills'] = array_column($skills[$row['id']] ?? [], 'name');
            $row['highlights'] = $highlights[$row['id']] ?? [];
        }
        unset($row);
    }

    return $rows;
}

/**
 * Validate and save. $id is null to create a new entry. Returns the entry's id.
 * The caller checks that $id exists.
 */
function content_save(PDO $pdo, string $resource, ?int $id, array $input, string $mode): int
{
    $table = content_resources()[$resource]['table'];
    $data = content_validate($resource, $input, $mode);
    $highlights = $skillIds = null;

    if ($resource === 'projects') {
        // Omitted lists are left alone by a patch and emptied by a replace.
        if ($mode !== 'patch' || array_key_exists('highlights', $input)) {
            $highlights = content_validate_highlights($input['highlights'] ?? []);
        }
        if ($mode !== 'patch' || array_key_exists('skill_ids', $input)) {
            $skillIds = content_validate_skill_ids($pdo, $input['skill_ids'] ?? []);
        }
        if (array_key_exists('slug', $data)) {
            $title = $data['title'] ?? content_get($pdo, 'projects', (int) $id)['title'];
            $data['slug'] = content_slug($pdo, $data['slug'], $title, $id);
        }
    }

    $pdo->beginTransaction();
    try {
        if ($id === null) {
            if ($resource === 'profile') {
                $data['id'] = 1;
            }
            $columns = array_keys($data);
            $pdo->prepare("INSERT INTO {$table} (" . implode(', ', $columns) . ') VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')')
                ->execute(array_values($data));
            $id = $resource === 'profile' ? 1 : (int) $pdo->lastInsertId();
        } elseif ($data) {
            $pdo->prepare("UPDATE {$table} SET " . implode(' = ?, ', array_keys($data)) . ' = ? WHERE id = ?')
                ->execute([...array_values($data), $id]);
        }

        if ($highlights !== null) {
            $pdo->prepare('DELETE FROM project_highlights WHERE project_id = ?')->execute([$id]);
            $stmt = $pdo->prepare('INSERT INTO project_highlights (project_id, label, details, sort_order) VALUES (?, ?, ?, ?)');
            foreach ($highlights as $i => $h) {
                $stmt->execute([$id, $h['label'], $h['details'], $i + 1]);
            }
        }
        if ($skillIds !== null) {
            $pdo->prepare('DELETE FROM project_skills WHERE project_id = ?')->execute([$id]);
            $stmt = $pdo->prepare('INSERT INTO project_skills (project_id, skill_id) VALUES (?, ?)');
            foreach ($skillIds as $skillId) {
                $stmt->execute([$id, $skillId]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return $id;
}

function content_delete(PDO $pdo, string $resource, int $id): void
{
    $pdo->prepare('DELETE FROM ' . content_resources()[$resource]['table'] . ' WHERE id = ?')->execute([$id]);
}

/** A chosen slug must be free; one made from the title gets a number if it is taken. */
function content_slug(PDO $pdo, ?string $slug, string $title, ?int $id): string
{
    $make = fn (string $s): string => trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
    $taken = function (string $s) use ($pdo, $id): bool {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM projects WHERE slug = ? AND id <> ?');
        $stmt->execute([$s, $id ?? 0]);
        return (int) $stmt->fetchColumn() > 0;
    };

    if ($slug !== null) {
        if ($make($slug) !== $slug) {
            throw new ContentError(['slug' => 'Use only lowercase letters, numbers and single hyphens.']);
        }
        if ($taken($slug)) {
            throw new ContentError(['slug' => 'Already used by another project.']);
        }
        return $slug;
    }

    $base = substr($make($title), 0, 90) ?: 'project';
    $slug = $base;
    for ($n = 2; $taken($slug); $n++) {
        $slug = "{$base}-{$n}";
    }
    return $slug;
}
