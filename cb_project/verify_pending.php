<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
if ($_SESSION['is_verified']) {
    header('Location: ' . SITE_URL . '/assessment.php'); exit;
}

$resent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if ($user && !$user['is_verified']) {
        $token   = generateToken();
        $expires = date('Y-m-d H:i:s', time() + TOKEN_EXPIRY_HOURS * 3600);
        db()->prepare('UPDATE users SET verify_token = ?, token_expires = ? WHERE id = ?')
            ->execute([$token, $expires, $user['id']]);
        sendVerificationEmail($user, $token);
        $resent = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Check Your Email — Cognitive Blueprint™</title>
  <link rel="stylesheet" href="assets/css/app.css" />
</head>
<body>
<div class="auth-page">
  <div class="auth-logo">Cognitive <span>Blueprint™</span></div>
  <div class="auth-card" style="text-align:center">
    <div style="font-size:3rem;margin-bottom:16px">✉️</div>
    <h1 style="font-size:1.4rem">Check your email</h1>
    <p style="margin-top:10px;margin-bottom:6px">
      We sent a verification link to <strong><?= htmlspecialchars($_SESSION['user_email'] ?? '') ?></strong>.
    </p>
    <p>Click the link in that email to activate your account and start the assessment.</p>

    <?php if ($resent): ?>
      <div class="flash flash--success" style="text-align:left;margin-top:20px">Verification email resent. Please check your inbox.</div>
    <?php endif; ?>

    <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--line-light)">
      <p style="font-size:.875rem;color:var(--muted);margin-bottom:16px">Didn't get the email? Check your spam folder, or resend it.</p>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <button type="submit" class="btn btn--secondary">Resend verification email</button>
      </form>
    </div>

    <div style="margin-top:20px">
      <a href="logout.php" style="font-size:.875rem;color:var(--muted)">Use a different account</a>
    </div>
  </div>
</div>
</body>
</html>
