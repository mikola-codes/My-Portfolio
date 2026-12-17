<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/content.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin();
$pdo = get_db();
$resources = content_resources();

$section = $_GET['section'] ?? 'projects';
if ($section !== 'account' && !(is_string($section) && isset($resources[$section]))) {
    $section = 'projects';
}
$config = $resources[$section] ?? null;
$editId = $section === 'profile' ? 1 : (filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT) ?: null);

function redirect_with(string $notice, string $section): never
{
    $_SESSION['notice'] = $notice;
    header('Location: index.php?section=' . urlencode($section));
    exit;
}

$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);
$error = '';
$fieldErrors = [];
$submitted = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $postId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Your session token expired, so nothing was saved. Please try again.';
    } elseif ($section === 'account' && $action === 'change_password') {
        $problem = change_password(
            $pdo,
            (int) $_SESSION['admin_id'],
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['repeat_password'] ?? '')
        );
        if ($problem === null) {
            redirect_with('Password changed. Any API tokens were signed out.', 'account');
        }
        $error = $problem;
    } elseif ($config && $action === 'delete' && $section !== 'profile' && $postId) {
        content_delete($pdo, $section, $postId);
        redirect_with("{$config['singular']} deleted.", $section);
    } elseif ($section === 'messages' && $action === 'set_read' && $postId) {
        $isRead = ($_POST['is_read'] ?? '') === '1';
        if (content_get($pdo, 'messages', $postId)) {
            content_save($pdo, 'messages', $postId, ['is_read' => $isRead], 'patch');
        }
        redirect_with($isRead ? 'Marked as read.' : 'Marked as unread.', 'messages');
    } elseif ($config && $action === 'save' && $section !== 'messages') {
        $submitted = [];
        foreach ($config['fields'] as $name => $field) {
            $submitted[$name] = $_POST[$name] ?? ($field['type'] === 'bool' ? false : null);
        }
        if ($section === 'projects') {
            $submitted['skill_ids'] = $_POST['skill_ids'] ?? [];
            $submitted['highlights'] = [];
            foreach ((array) ($_POST['highlight_label'] ?? []) as $i => $label) {
                $details = $_POST['highlight_details'][$i] ?? '';
                if (trim((string) $label) !== '' || trim((string) $details) !== '') {
                    $submitted['highlights'][] = ['label' => $label, 'details' => $details];
                }
            }
        }

        $exists = $editId !== null && content_get($pdo, $section, $editId) !== null;
        if ($editId !== null && !$exists && $section !== 'profile') {
            redirect_with("That {$config['singular']} no longer exists.", $section);
        }
        try {
            content_save($pdo, $section, $exists ? $editId : null, $submitted, $exists ? 'replace' : 'create');
            redirect_with("{$config['singular']} saved.", $section);
        } catch (ContentError $e) {
            $error = 'Nothing was saved yet. Please fix the fields below.';
            $fieldErrors = $e->fields;
        }
    }
}

$rows = $config && $section !== 'profile' ? content_list($pdo, $section) : [];
$current = $config && $editId !== null ? content_get($pdo, $section, $editId) : null;
if ($editId !== null && $current === null && $section !== 'profile') {
    redirect_with("That {$config['singular']} no longer exists.", $section);
}
$values = $submitted ?? $current ?? [];
$unread = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
$skills = $section === 'projects' ? content_list($pdo, 'skills') : [];

/** Print one form field, filled in from $values. */
function render_field(string $name, array $field, mixed $value, ?string $problem): void
{
    $value ??= $field['default'] ?? '';
    $required = !empty($field['required']) ? ' required' : '';
    $max = isset($field['max']) ? ' maxlength="' . $field['max'] . '"' : '';
    $described = $problem !== null ? ' aria-invalid="true" aria-describedby="' . $name . '-error"' : '';
    $attrs = "id=\"{$name}\" name=\"{$name}\"{$required}{$described}";

    if ($field['type'] === 'bool') {
        echo '<div class="form-group check"><label><input type="checkbox" name="' . $name . '" value="1"' . ($value ? ' checked' : '') . '> ' . e($field['label']) . '</label>';
    } else {
        echo '<div class="form-group' . ($field['type'] === 'textarea' ? ' wide' : '') . '"><label for="' . $name . '">' . e($field['label']) . ($required ? ' *' : '') . '</label>';
        $text = is_scalar($value) ? (string) $value : '';
        if ($field['type'] === 'textarea') {
            echo "<textarea {$attrs}{$max} rows=\"" . ($field['max'] > 300 ? 5 : 2) . '">' . e($text) . '</textarea>';
        } elseif ($field['type'] === 'enum') {
            echo "<select {$attrs}>";
            foreach ($field['options'] as $option) {
                echo '<option value="' . e($option) . '"' . ($option === $text ? ' selected' : '') . '>' . e(str_replace('_', ' ', $option)) . '</option>';
            }
            echo '</select>';
        } else {
            $type = ['int' => 'number', 'email' => 'email', 'url' => 'url'][$field['type']] ?? 'text';
            echo "<input type=\"{$type}\" {$attrs}{$max}" . ($type === 'number' ? ' min="0"' : '') . ' value="' . e($text) . '">';
        }
    }
    if ($problem !== null) {
        echo '<p class="field-error" id="' . $name . '-error">' . e($problem) . '</p>';
    }
    echo '</div>';
}

function render_highlight_row(string $label = '', string $details = ''): void
{
    echo '<div class="highlight-row">'
        . '<input name="highlight_label[]" maxlength="80" placeholder="Label" aria-label="Highlight label" value="' . e($label) . '">'
        . '<input name="highlight_details[]" maxlength="300" placeholder="Details" aria-label="Highlight details" value="' . e($details) . '">'
        . '</div>';
}

/** One-line summary shown under each entry's title in the list. */
function row_meta(string $section, array $row): string
{
    $parts = match ($section) {
        'projects' => [$row['role'], $row['period_label'], $row['is_featured'] ? null : 'Hidden from the portfolio'],
        'skills' => [$row['category']],
        'experiences' => [$row['organization'], $row['period_label']],
        'education' => [$row['institution'], $row['period_label']],
        'certifications' => [$row['issuer'], $row['year_label']],
        default => [],
    };
    return implode(' · ', array_filter($parts));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($config['label'] ?? 'Account') ?> — Portfolio CMS</title>
  <link rel="stylesheet" href="../assets/css/style.css">
  <link rel="stylesheet" href="admin.css">
</head>
<body class="admin">
  <header class="site-header">
    <div class="container nav-inner">
      <span class="brand">Portfolio CMS</span>
      <div class="admin-links">
        <a href="../portfolio.php" target="_blank" rel="noopener">View Site</a>
        <a href="logout.php">Logout</a>
      </div>
    </div>
  </header>

  <main class="container admin-main">
    <nav class="admin-tabs" aria-label="CMS sections">
      <?php foreach ($resources as $key => $r): ?>
        <a href="?section=<?= e($key) ?>"<?= $key === $section ? ' aria-current="page"' : '' ?>><?= e($r['label']) ?><?= $key === 'messages' && $unread ? " ({$unread})" : '' ?></a>
      <?php endforeach; ?>
      <a href="?section=account"<?= $section === 'account' ? ' aria-current="page"' : '' ?>>Account</a>
    </nav>

    <?php if (uses_default_password($pdo, (int) $_SESSION['admin_id'])): ?>
      <div class="alert alert-error">You're still using the default password. <a href="?section=account">Change it</a> before putting this site online.</div>
    <?php endif; ?>
    <?php if ($notice): ?><div class="alert alert-success" role="status"><?= e($notice) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>

    <?php if ($section === 'account'): ?>
      <div class="card">
        <h2>Change password</h2>
        <form method="POST" class="account-form">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="change_password">
          <div class="form-group"><label for="current_password">Current password</label><input type="password" id="current_password" name="current_password" autocomplete="current-password" required></div>
          <div class="form-group"><label for="new_password">New password (10 characters or more)</label><input type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="10" maxlength="72" required></div>
          <div class="form-group"><label for="repeat_password">New password again</label><input type="password" id="repeat_password" name="repeat_password" autocomplete="new-password" minlength="10" maxlength="72" required></div>
          <button type="submit" class="btn btn-primary">Change password</button>
        </form>
      </div>

    <?php elseif ($section === 'messages'): ?>
      <div class="card">
        <h2>Messages (<?= count($rows) ?>)</h2>
        <?php if (!$rows): ?><p class="meta-line">No messages yet.</p><?php endif; ?>
        <?php foreach ($rows as $m): ?>
          <div class="edu-item admin-row">
            <div>
              <strong><?= e($m['sender_name']) ?></strong>
              <a href="mailto:<?= e($m['sender_email']) ?>"><?= e($m['sender_email']) ?></a>
              <?php if (!$m['is_read']): ?><span class="status-badge">new</span><?php endif; ?>
              <div class="meta-line"><?= e($m['created_at']) ?><?= $m['subject'] ? ' · ' . e($m['subject']) : '' ?></div>
              <p class="message-text"><?= e($m['message']) ?></p>
            </div>
            <div class="row-actions">
              <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="set_read">
                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                <input type="hidden" name="is_read" value="<?= $m['is_read'] ? '0' : '1' ?>">
                <button type="submit" class="btn btn-outline"><?= $m['is_read'] ? 'Mark unread' : 'Mark read' ?></button>
              </form>
              <form method="POST" data-confirm="Delete this message?">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                <button type="submit" class="btn btn-outline">Delete</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    <?php else: ?>
      <?php if ($section !== 'profile'): ?>
        <div class="card">
          <h2><?= e($config['label']) ?> (<?= count($rows) ?>)</h2>
          <?php if (!$rows): ?><p class="meta-line">Nothing here yet. Add the first one below.</p><?php endif; ?>
          <?php foreach ($rows as $row): ?>
            <div class="edu-item admin-row">
              <div>
                <strong><?= e($row[$config['title']]) ?></strong>
                <?php if ($section === 'projects'): ?><span class="status-badge"><?= e(str_replace('_', ' ', $row['status'])) ?></span><?php endif; ?>
                <div class="meta-line"><?= e(row_meta($section, $row)) ?></div>
              </div>
              <div class="row-actions">
                <a class="btn btn-outline" href="?section=<?= e($section) ?>&amp;edit=<?= $row['id'] ?>#form">Edit</a>
                <form method="POST" action="?section=<?= e($section) ?>" data-confirm="Delete “<?= e($row[$config['title']]) ?>”?">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $row['id'] ?>">
                  <button type="submit" class="btn btn-outline">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="card" id="form">
        <h2><?= $section === 'profile' ? 'Profile' : ($editId ? 'Edit ' . e($current[$config['title']]) : 'Add ' . e(strtolower($config['singular']))) ?></h2>
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="save">
          <div class="form-grid">
            <?php foreach ($config['fields'] as $name => $field) {
                render_field($name, $field, $values[$name] ?? null, $fieldErrors[$name] ?? null);
            } ?>
          </div>

          <?php if ($section === 'projects'): ?>
            <fieldset>
              <legend>Skills used</legend>
              <div class="skill-checks">
                <?php foreach ($skills as $s): ?>
                  <label><input type="checkbox" name="skill_ids[]" value="<?= $s['id'] ?>"<?= in_array($s['id'], (array) ($values['skill_ids'] ?? [])) ? ' checked' : '' ?>> <?= e($s['name']) ?></label>
                <?php endforeach; ?>
              </div>
              <?php if (isset($fieldErrors['skill_ids'])): ?><p class="field-error"><?= e($fieldErrors['skill_ids']) ?></p><?php endif; ?>
            </fieldset>
            <fieldset>
              <legend>Highlights (clear a row to remove it)</legend>
              <div id="highlightRows">
                <?php foreach ($values['highlights'] ?? [] as $h) {
                    render_highlight_row((string) $h['label'], (string) $h['details']);
                }
                render_highlight_row(); ?>
              </div>
              <button type="button" class="btn btn-outline" id="addHighlight">Add another highlight</button>
              <?php if (isset($fieldErrors['highlights'])): ?><p class="field-error"><?= e($fieldErrors['highlights']) ?></p><?php endif; ?>
            </fieldset>
          <?php endif; ?>

          <div class="row-actions">
            <button type="submit" class="btn btn-primary">Save</button>
            <?php if ($editId && $section !== 'profile'): ?><a class="btn btn-outline" href="?section=<?= e($section) ?>">Cancel</a><?php endif; ?>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </main>

  <script>
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
      form.addEventListener('submit', (event) => {
        if (!confirm(form.dataset.confirm)) event.preventDefault();
      });
    });

    const rows = document.getElementById('highlightRows');
    document.getElementById('addHighlight')?.addEventListener('click', () => {
      const row = rows.lastElementChild.cloneNode(true);
      row.querySelectorAll('input').forEach((input) => { input.value = ''; });
      rows.append(row);
      row.querySelector('input').focus();
    });
  </script>
</body>
</html>
