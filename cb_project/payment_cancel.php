<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/auth.php';
requireVerified();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Payment Cancelled — Cognitive Blueprint™</title>
  <link rel="stylesheet" href="assets/css/app.css" />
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
  <div class="status-icon" style="background:var(--line-light);font-size:2rem">✕</div>
  <h1 style="font-family:'Playfair Display',serif;margin-bottom:12px">Payment cancelled</h1>
  <p style="color:var(--ink-soft);max-width:420px;text-align:center">
    No charge was made. Your assessment results are saved and you can purchase the Deep Dive Report whenever you're ready.
  </p>
  <div style="margin-top:28px;display:flex;gap:14px;flex-wrap:wrap;justify-content:center">
    <a href="product.php" class="btn btn--primary">Try again</a>
    <a href="dashboard.php" class="btn btn--secondary">Go to dashboard</a>
  </div>
</div>
</body>
</html>
