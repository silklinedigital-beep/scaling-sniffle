<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireVerified();

$user = getCurrentUser();

$stmt = db()->prepare('SELECT * FROM assessment_results WHERE user_id = ? ORDER BY completed_at DESC LIMIT 1');
$stmt->execute([$user['id']]);
$result = $stmt->fetch();

if (!$result) {
    flashSet('info', 'Please complete the assessment first to unlock your Deep Dive Report.');
    header('Location: ' . SITE_URL . '/assessment.php'); exit;
}

$orderStmt = db()->prepare("
    SELECT o.*, rd.report_path FROM orders o
    LEFT JOIN report_deliveries rd ON rd.order_id = o.id
    WHERE o.user_id = ? AND o.status IN ('paid','fulfilled')
    ORDER BY o.created_at DESC LIMIT 1
");
$orderStmt->execute([$user['id']]);
$existingOrder = $orderStmt->fetch();

$primaryStyle   = ucfirst($result['primary_style']);
$secondaryStyle = ucfirst($result['secondary_style']);

// Load product settings
$pageTitle    = getProductSetting('page_title',    'The Deep Dive Report');
$heroSubtitle = getProductSetting('hero_subtitle', 'This report goes past the label — into the science, the blind spots, the strategies, and how to work with people who think differently.');
$priceDisplay = getProductSetting('price_display', '147');
$priceNote    = getProductSetting('price_note',    'One-time purchase · Instant delivery · Saved to your account permanently');
$promoEnabled = getProductSetting('promo_codes_enabled', '1') === '1';
$promoNote    = getProductSetting('promo_note',    'Have a promo code? You can enter it on the next page.');
$features     = json_decode(getProductSetting('features', '[]'), true) ?: [];

// Replace [PRIMARY] / [SECONDARY] placeholders in feature text
$features = array_map(function($f) use ($primaryStyle, $secondaryStyle) {
    $f['heading'] = str_replace(['[PRIMARY]','[SECONDARY]'], [$primaryStyle, $secondaryStyle], $f['heading']);
    $f['body']    = str_replace(['[PRIMARY]','[SECONDARY]'], [$primaryStyle, $secondaryStyle], $f['body']);
    return $f;
}, $features);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle) ?> — Cognitive Blueprint™</title>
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

<div class="product-hero">
  <div class="product-hero__inner" style="max-width:760px;margin:0 auto;padding:0 24px">
    <p class="kicker">Your Personalized Report</p>
    <h1>The <?= e($primaryStyle) ?> <?= e($pageTitle) ?></h1>
    <p>
      You think like <?= in_array(strtolower($primaryStyle[0]), ['a','e','i','o','u']) ? 'an' : 'a' ?> <?= e($primaryStyle) ?>.
      <?= e($heroSubtitle) ?>
    </p>
  </div>
</div>

<div class="product-body">

  <?php if ($existingOrder): ?>
  <div class="flash flash--success" style="text-align:center;margin-bottom:32px">
    You already own this report.
    <a href="dashboard.php" style="color:var(--success);font-weight:700">Go to your dashboard to download it →</a>
  </div>
  <?php endif; ?>

  <?= flashRender() ?>

  <div style="display:grid;grid-template-columns:1fr 340px;gap:40px;align-items:start">

    <div>
      <h2 style="font-family:'Playfair Display',serif;margin-bottom:24px">What's inside your report</h2>
      <ul class="feature-list">
        <?php foreach ($features as $f): ?>
        <li>
          <div class="check">✓</div>
          <div>
            <strong><?= e($f['heading']) ?></strong>
            <?php if (!empty($f['body'])): ?>— <?= e($f['body']) ?><?php endif; ?>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
      <div style="background:var(--panel);border-radius:var(--radius);padding:24px;margin-top:8px">
        <p style="font-size:.875rem;color:var(--ink-soft);margin:0">
          <strong style="color:var(--navy)">Your result:</strong>
          <?= e($primaryStyle) ?> primary · <?= e($secondaryStyle) ?> secondary ·
          Dominance Clarity <?= number_format((float)$result['dominance_clarity'], 0) ?>
        </p>
      </div>
    </div>

    <div>
      <div class="price-box">
        <div class="price-amount">$<?= e($priceDisplay) ?></div>
        <p class="price-desc"><?= nl2br(e($priceNote)) ?></p>
        <?php if (!$existingOrder): ?>
        <form action="create_checkout.php" method="POST">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <button type="submit" class="btn btn--gold btn--full" style="font-size:1rem;padding:15px 28px">
            Get my Deep Dive Report
          </button>
        </form>
        <?php if ($promoEnabled && $promoNote): ?>
        <p style="font-size:.8rem;color:var(--gold);margin-top:12px;font-weight:500">
          🏷️ <?= e($promoNote) ?>
        </p>
        <?php endif; ?>
        <p style="font-size:.8rem;color:var(--muted);margin-top:10px">
          Powered by Stripe · Secure checkout · Delivered to <?= e($user['email']) ?>
        </p>
        <?php else: ?>
        <a href="dashboard.php" class="btn btn--primary btn--full">View in my dashboard</a>
        <?php endif; ?>
      </div>
      <div style="background:var(--cobalt-soft);border-radius:var(--radius);padding:20px;margin-top:16px">
        <p style="font-size:.875rem;color:var(--cobalt);margin:0;line-height:1.6">
          <strong>Saved forever to your account.</strong>
          Your report is stored in your dashboard and emailed to you.
          Re-download it any time.
        </p>
      </div>
    </div>

  </div>
</div>

<footer style="background:var(--navy);color:rgba(255,255,255,.6);text-align:center;padding:32px 24px;font-size:.875rem;margin-top:60px">
  <p style="margin:0">© <?= date('Y') ?> Melissa Hughes | Cognitive Blueprint™ · All rights reserved</p>
</footer>
</body>
</html>
