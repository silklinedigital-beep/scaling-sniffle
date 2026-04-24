<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/dashboard.php'); exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid form submission. Please try again.';
    } else {
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $error = 'Please enter your email and password.';
        } else {
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !verifyPassword($password, $user['password_hash'])) {
                $error = 'Incorrect email or password.';
            } else {
                loginUser($user);
                $redirect = $_SESSION['redirect_after_login'] ?? SITE_URL . '/dashboard.php';
                unset($_SESSION['redirect_after_login']);
                header('Location: ' . $redirect); exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign In — Cognitive Blueprint™</title>
  <link rel="stylesheet" href="assets/css/app.css" />
</head>
<body>
<div class="auth-page">
  <div class="auth-logo">Cognitive <span>Blueprint™</span></div>
  <div class="auth-card">
    <h1>Welcome back</h1>
    <p class="auth-subtitle">Sign in to access your results and reports.</p>

    <?php if ($error): ?>
      <div class="flash flash--error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?= flashRender() ?>

    <form method="POST" novalidate>
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input class="form-input" type="email" name="email"
               value="<?= htmlspecialchars($email) ?>"
               autocomplete="email" required autofocus>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input class="form-input" type="password" name="password"
               autocomplete="current-password" required>
      </div>
      <button type="submit" class="btn btn--primary btn--full">Sign in</button>
    </form>

    <div class="auth-footer">
      Don't have an account? <a href="register.php">Create one — it's free</a>
    </div>
  </div>
</div>
</body>
</html>
