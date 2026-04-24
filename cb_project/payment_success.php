<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireVerified();

$sessionId = $_GET['session_id'] ?? '';
$order     = null;
$delivered = false;

if ($sessionId) {
    // Look up the order
    $stmt = db()->prepare("
        SELECT o.*, rd.report_path, rd.email_sent
        FROM orders o
        LEFT JOIN report_deliveries rd ON rd.order_id = o.id
        WHERE o.stripe_session_id = ? AND o.user_id = ?
    ");
    $stmt->execute([$sessionId, $_SESSION['user_id']]);
    $order = $stmt->fetch();

    if ($order) {
        $delivered = $order['status'] === 'fulfilled' && $order['email_sent'];
    }
}

unset($_SESSION['pending_stripe_session']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Payment Confirmed — Cognitive Blueprint™</title>
  <link rel="stylesheet" href="assets/css/app.css" />
  <style>
    .dots { display:flex; gap:6px; justify-content:center; margin:16px 0; }
    .dots span {
      width:8px; height:8px; border-radius:50%;
      background:var(--cobalt); opacity:.3;
      animation: pulse 1.4s infinite;
    }
    .dots span:nth-child(2){ animation-delay:.2s }
    .dots span:nth-child(3){ animation-delay:.4s }
    @keyframes pulse { 0%,80%,100%{opacity:.3} 40%{opacity:1} }
  </style>
</head>
<body>
<nav class="site-nav">
  <div class="site-nav__inner">
    <a href="dashboard.php" class="site-nav__logo">Cognitive <span>Blueprint™</span></a>
    <div class="site-nav__links">
      <a href="dashboard.php">My Dashboard</a>
      <a href="logout.php">Sign out</a>
    </div>
  </div>
</nav>

<div class="status-page">
  <?php if ($delivered): ?>
    <div class="status-icon status-icon--success">✅</div>
    <h1 style="font-family:'Playfair Display',serif;margin-bottom:12px">Your report is on its way</h1>
    <p style="max-width:480px;text-align:center;color:var(--ink-soft)">
      Your Deep Dive Report has been sent to <strong><?= e($_SESSION['user_email'] ?? '') ?></strong>.
      It's also saved permanently in your dashboard.
    </p>
    <div style="margin-top:28px;display:flex;gap:14px;flex-wrap:wrap;justify-content:center">
      <a href="dashboard.php" class="btn btn--primary">Go to my dashboard</a>
    </div>

  <?php else: ?>
    <div class="status-icon status-icon--pending" style="background:var(--warning-bg)">⏳</div>
    <h1 style="font-family:'Playfair Display',serif;margin-bottom:12px">Payment confirmed!</h1>
    <p style="max-width:480px;text-align:center;color:var(--ink-soft)">
      Your payment went through. Your personalized Deep Dive Report is being generated now.
    </p>
    <div class="dots"><span></span><span></span><span></span></div>
    <p style="font-size:.875rem;color:var(--muted);max-width:420px;text-align:center">
      You'll receive an email at <strong><?= e($_SESSION['user_email'] ?? '') ?></strong> within a few minutes.
      It will also appear in your dashboard as soon as it's ready.
    </p>
    <div style="margin-top:28px;display:flex;gap:14px;flex-wrap:wrap;justify-content:center">
      <a href="dashboard.php" class="btn btn--primary">Go to my dashboard</a>
    </div>

    <!-- Auto-refresh every 8 seconds to check delivery status -->
    <?php if ($order): ?>
    <script>
      let checks = 0;
      const maxChecks = 12; // try for ~96 seconds
      function checkStatus() {
        if (checks >= maxChecks) return;
        checks++;
        fetch('check_order.php?session_id=<?= urlencode($sessionId) ?>')
          .then(r => r.json())
          .then(data => {
            if (data.fulfilled) window.location.reload();
            else setTimeout(checkStatus, 8000);
          })
          .catch(() => setTimeout(checkStatus, 8000));
      }
      setTimeout(checkStatus, 8000);
    </script>
    <?php endif; ?>
  <?php endif; ?>
</div>
</body>
</html>
