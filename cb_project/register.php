<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';

if (isLoggedIn()) {
    header('Location: ' . SITE_URL . '/assessment.php'); exit;
}

$errors = [];
$values = ['first_name' => '', 'last_name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    } else {
        $values['first_name'] = trim($_POST['first_name'] ?? '');
        $values['last_name']  = trim($_POST['last_name']  ?? '');
        $values['email']      = strtolower(trim($_POST['email'] ?? ''));
        $password             = $_POST['password'] ?? '';
        $confirm              = $_POST['password_confirm'] ?? '';

        if (!$values['first_name']) $errors[] = 'First name is required.';
        if (!$values['last_name'])  $errors[] = 'Last name is required.';
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if (!$errors) {
            // Check for existing account
            $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$values['email']]);
            if ($stmt->fetch()) {
                $errors[] = 'An account with this email already exists. <a href="login.php">Sign in instead?</a>';
            }
        }

        if (!$errors) {
            $token    = generateToken();
            $expires  = date('Y-m-d H:i:s', time() + TOKEN_EXPIRY_HOURS * 3600);
            $hash     = hashPassword($password);

            db()->prepare('
                INSERT INTO users (first_name, last_name, email, password_hash, verify_token, token_expires)
                VALUES (?, ?, ?, ?, ?, ?)
            ')->execute([$values['first_name'], $values['last_name'], $values['email'], $hash, $token, $expires]);

            $userId = db()->lastInsertId();
            $user   = ['first_name' => $values['first_name'], 'last_name' => $values['last_name'], 'email' => $values['email']];

            sendVerificationEmail($user, $token);

            // Log them in (unverified)
            loginUser(array_merge($user, ['id' => $userId, 'is_verified' => 0]));
            header('Location: ' . SITE_URL . '/verify_pending.php'); exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Create Account — Cognitive Blueprint™</title>
  <link rel="stylesheet" href="assets/css/app.css" />
</head>
<body>
<div class="auth-page">
  <div class="auth-logo">Cognitive <span>Blueprint™</span></div>
  <div class="auth-card">
    <h1>Create your account</h1>
    <p class="auth-subtitle">Discover your cognitive thinking style — free.</p>

    <?php if ($errors): ?>
      <div class="flash flash--error">
        <?php foreach ($errors as $e): ?>
          <div><?= $e ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="POST" novalidate>
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <div class="form-row">
        <div class="form-group">
          <label class="form-label">First Name</label>
          <input class="form-input" type="text" name="first_name"
                 value="<?= htmlspecialchars($values['first_name']) ?>"
                 autocomplete="given-name" required>
        </div>
        <div class="form-group">
          <label class="form-label">Last Name</label>
          <input class="form-input" type="text" name="last_name"
                 value="<?= htmlspecialchars($values['last_name']) ?>"
                 autocomplete="family-name" required>
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Email Address</label>
        <input class="form-input" type="email" name="email"
               value="<?= htmlspecialchars($values['email']) ?>"
               autocomplete="email" required>
      </div>
      <div class="form-group">
        <label class="form-label">Password</label>
        <input class="form-input" type="password" name="password"
               autocomplete="new-password" required minlength="8">
        <p class="form-hint">Minimum 8 characters</p>
      </div>
      <div class="form-group">
        <label class="form-label">Confirm Password</label>
        <input class="form-input" type="password" name="password_confirm"
               autocomplete="new-password" required>
      </div>
      <button type="submit" class="btn btn--primary btn--full">Create my account</button>
    </form>

    <div class="auth-footer">
      Already have an account? <a href="login.php">Sign in</a>
    </div>
  </div>
</div>
</body>
</html>
