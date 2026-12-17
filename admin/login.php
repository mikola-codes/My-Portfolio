<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session token.';
    } elseif (rate_limited(get_db(), 'login', MAX_FAILED_LOGINS)) {
        $error = 'Too many failed logins. Try again in ' . RATE_WINDOW_MINUTES . ' minutes.';
    } else {
        $adminId = check_login(get_db(), trim((string) ($_POST['username'] ?? '')), (string) ($_POST['password'] ?? ''));
        if ($adminId !== null) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $adminId;
            header('Location: index.php');
            exit;
        }
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>CMS Login — Portfolio</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="container" style="max-width:420px; padding-top:96px;">
    <div class="card">
      <h2 style="margin-bottom:20px;">CMS Admin Login</h2>
      <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-group">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" required>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%; justify-content:center;">Sign In</button>
      </form>
      <p style="margin-top:16px; text-align:center;"><a href="../portfolio.php">← Back to Portfolio</a></p>
    </div>
  </div>
</body>
</html>
