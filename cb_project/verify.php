<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$token = trim($_GET['token'] ?? '');
$error = '';

if (!$token) {
    $error = 'Verification link is missing. Please check your email.';
} else {
    $stmt = db()->prepare('
        SELECT * FROM users
        WHERE verify_token = ? AND token_expires > NOW() AND is_verified = 0
    ');
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        $error = 'This verification link is invalid or has expired. Please register again or contact support.';
    } else {
        db()->prepare('
            UPDATE users SET is_verified = 1, verify_token = NULL, token_expires = NULL WHERE id = ?
        ')->execute([$user['id']]);

        // Update session if already logged in as this user
        if (isLoggedIn() && $_SESSION['user_id'] == $user['id']) {
            $_SESSION['is_verified'] = true;
        } elseif (!isLoggedIn()) {
            loginUser(array_merge($user, ['is_verified' => 1]));
        }

        header('Location: ' . SITE_URL . '/assessment.php'); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Verify Email — Cognitive Blueprint™</title>
  <link rel="stylesheet" href="assets/css/app.css" />
</head>
<body>
<div class="auth-page">
  <div class="auth-logo">Cognitive <span>Blueprint™</span></div>
  <div class="auth-card" style="text-align:center">
    <div style="font-size:2.5rem;margin-bottom:16px">⚠️</div>
    <h1 style="font-size:1.3rem">Verification failed</h1>
    <p style="margin-top:12px"><?= htmlspecialchars($error) ?></p>
    <a href="register.php" class="btn btn--primary" style="margin-top:24px;display:inline-flex">Create account</a>
  </div>
</div>
</body>
</html>
