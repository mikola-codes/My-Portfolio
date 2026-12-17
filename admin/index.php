<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';

require_admin();
$pdo = get_db();
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $stmt = $pdo->prepare('UPDATE profile SET full_name=?, headline=?, bio_short=?, bio_long=?, location=?, email_primary=?, github_url=?, linkedin_url=? WHERE id=1');
        $stmt->execute([
            trim($_POST['full_name']),
            trim($_POST['headline']),
            trim($_POST['bio_short']),
            trim($_POST['bio_long']),
            trim($_POST['location']),
            trim($_POST['email_primary']),
            trim($_POST['github_url']) ?: null,
            trim($_POST['linkedin_url']) ?: null,
        ]);
        $notice = 'Profile updated.';
    } elseif ($action === 'add_project') {
        $title = trim($_POST['title']);
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-'));
        $stmt = $pdo->prepare('INSERT INTO projects (title, slug, status, role, summary, period_label, live_url, repo_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $title,
            $slug . '-' . time(),
            $_POST['status'],
            trim($_POST['role']),
            trim($_POST['summary']),
            trim($_POST['period_label']) ?: null,
            trim($_POST['live_url']) ?: null,
            trim($_POST['repo_url']) ?: null,
        ]);
        $notice = 'Project added.';
    } elseif ($action === 'delete_project') {
        $pdo->prepare('DELETE FROM projects WHERE id = ?')->execute([(int) $_POST['id']]);
        $notice = 'Project deleted.';
    } elseif ($action === 'delete_message') {
        $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([(int) $_POST['id']]);
        $notice = 'Message deleted.';
    }
}

$profile = $pdo->query('SELECT * FROM profile WHERE id = 1')->fetch();
$projects = $pdo->query('SELECT * FROM projects ORDER BY sort_order ASC, id DESC')->fetchAll();
$messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CMS Dashboard — Portfolio</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="container nav-inner">
      <span class="brand">Portfolio CMS</span>
      <div style="display:flex; gap:16px;">
        <a href="../index.php" target="_blank">View Site</a>
        <a href="logout.php">Logout</a>
      </div>
    </div>
  </header>

  <main class="container" style="padding:40px 24px;">
    <?php if ($notice): ?>
      <div class="alert alert-success"><?= e($notice) ?></div>
    <?php endif; ?>

    <!-- Profile -->
    <div class="card" style="margin-bottom:32px;">
      <h2 style="margin-bottom:16px;">Profile Settings</h2>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="update_profile">
        <div class="projects-grid">
          <div class="form-group"><label>Full Name</label><input name="full_name" value="<?= e($profile['full_name']) ?>" required></div>
          <div class="form-group"><label>Location</label><input name="location" value="<?= e($profile['location']) ?>" required></div>
          <div class="form-group"><label>Email</label><input name="email_primary" value="<?= e($profile['email_primary']) ?>" required></div>
          <div class="form-group"><label>GitHub URL</label><input name="github_url" value="<?= e($profile['github_url']) ?>"></div>
        </div>
        <div class="form-group"><label>LinkedIn URL</label><input name="linkedin_url" value="<?= e($profile['linkedin_url']) ?>"></div>
        <div class="form-group"><label>Headline</label><input name="headline" value="<?= e($profile['headline']) ?>" required></div>
        <div class="form-group"><label>Short Bio (Hero)</label><textarea name="bio_short" rows="2" required><?= e($profile['bio_short']) ?></textarea></div>
        <div class="form-group"><label>Long Bio (About)</label><textarea name="bio_long" rows="3" required><?= e($profile['bio_long']) ?></textarea></div>
        <button type="submit" class="btn btn-primary">Save Profile</button>
      </form>
    </div>

    <!-- Projects -->
    <div class="card" style="margin-bottom:32px;">
      <h2 style="margin-bottom:16px;">Projects (<?= count($projects) ?>)</h2>
      <?php foreach ($projects as $p): ?>
        <div class="edu-item" style="display:flex; justify-content:space-between; align-items:center; gap:12px;">
          <div>
            <strong><?= e($p['title']) ?></strong> <span class="status-badge"><?= e($p['status']) ?></span>
            <div class="meta-line"><?= e($p['role']) ?> · <?= e($p['summary']) ?></div>
          </div>
          <form method="POST" onsubmit="return confirm('Delete this project?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete_project">
            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
            <button type="submit" class="btn btn-outline">Delete</button>
          </form>
        </div>
      <?php endforeach; ?>

      <h3 style="margin:24px 0 12px;">Add Project</h3>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add_project">
        <div class="projects-grid">
          <div class="form-group"><label>Title</label><input name="title" required></div>
          <div class="form-group"><label>Status</label>
            <select name="status" style="width:100%; padding:11px; border:1px solid var(--border); border-radius:8px;">
              <option value="live">live</option>
              <option value="prototype">prototype</option>
              <option value="in_progress">in_progress</option>
            </select>
          </div>
          <div class="form-group"><label>Role</label><input name="role" required></div>
          <div class="form-group"><label>Period</label><input name="period_label" placeholder="e.g. 2026"></div>
          <div class="form-group"><label>GitHub URL</label><input name="repo_url"></div>
          <div class="form-group"><label>Live URL</label><input name="live_url"></div>
        </div>
        <div class="form-group"><label>Summary</label><input name="summary" required></div>
        <button type="submit" class="btn btn-primary">Add Project</button>
      </form>
    </div>

    <!-- Messages -->
    <div class="card">
      <h2 style="margin-bottom:16px;">Contact Messages (<?= count($messages) ?>)</h2>
      <?php if (!$messages): ?>
        <p class="meta-line">No messages yet.</p>
      <?php endif; ?>
      <?php foreach ($messages as $m): ?>
        <div class="edu-item" style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
          <div>
            <strong><?= e($m['sender_name']) ?></strong> (<?= e($m['sender_email']) ?>)
            <?php if ($m['subject']): ?><div class="meta-line">Subject: <?= e($m['subject']) ?></div><?php endif; ?>
            <p style="margin:6px 0 0;"><?= e($m['message']) ?></p>
          </div>
          <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete_message">
            <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
            <button type="submit" class="btn btn-outline">Delete</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </main>
</body>
</html>
