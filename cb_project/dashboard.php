<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireVerified();

$user = getCurrentUser();

// Latest result
$resultStmt = db()->prepare('SELECT * FROM assessment_results WHERE user_id = ? ORDER BY completed_at DESC LIMIT 1');
$resultStmt->execute([$user['id']]);
$result = $resultStmt->fetch();

// Latest fulfilled order
$orderStmt = db()->prepare("
    SELECT o.*, rd.report_path, rd.email_sent, rd.created_at AS delivered_at
    FROM orders o
    LEFT JOIN report_deliveries rd ON rd.order_id = o.id
    WHERE o.user_id = ? AND o.status = 'fulfilled'
    ORDER BY o.paid_at DESC LIMIT 1
");
$orderStmt->execute([$user['id']]);
$fulfilledOrder = $orderStmt->fetch();

// Any pending order (paid but not yet fulfilled)
$pendingStmt = db()->prepare("SELECT * FROM orders WHERE user_id = ? AND status = 'paid' ORDER BY created_at DESC LIMIT 1");
$pendingStmt->execute([$user['id']]);
$pendingOrder = $pendingStmt->fetch();

$firstName    = $user['first_name'];
$primaryStyle = $result ? ucfirst($result['primary_style'])   : null;
$secondary    = $result ? ucfirst($result['secondary_style'])  : null;
$clarity      = $result ? (int)$result['dominance_clarity']    : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard — Cognitive Blueprint™</title>
  <link rel="stylesheet" href="assets/css/app.css" />
</head>
<body>

<nav class="site-nav">
  <div class="site-nav__inner">
    <a href="dashboard.php" class="site-nav__logo">Cognitive <span>Blueprint™</span></a>
    <div class="site-nav__links">
      <a href="assessment.php">Retake Assessment</a>
      <a href="logout.php">Sign out</a>
    </div>
  </div>
</nav>

<div class="dashboard">

  <?= flashRender() ?>

  <!-- Header -->
  <div class="dashboard__header">
    <div class="dashboard__greeting">
      <?php if ($result): ?>
        You think like <?php echo in_array(strtolower($primaryStyle[0]), ['a','e','i','o','u']) ? 'an' : 'a'; ?>
        <?= e($primaryStyle) ?>, <?= e($firstName) ?>.
      <?php else: ?>
        Welcome, <?= e($firstName) ?>.
      <?php endif; ?>
    </div>
    <p class="dashboard__subtitle">
      <?php if ($result): ?>
        <?= e($primaryStyle) ?> primary · <?= e($secondary) ?> secondary · Dominance Clarity <?= $clarity ?>
        <span style="color:var(--line-strong);margin:0 8px">·</span>
        <span style="color:var(--muted);font-size:.875rem">Completed <?= date('M j, Y', strtotime($result['completed_at'])) ?></span>
      <?php else: ?>
        You haven't taken the assessment yet.
      <?php endif; ?>
    </p>
  </div>

  <?php if (!$result): ?>
  <!-- No result yet -->
  <div style="background:var(--white);border:1px solid var(--line-light);border-radius:var(--radius-lg);padding:40px;text-align:center;box-shadow:var(--shadow-sm)">
    <div style="font-size:2.5rem;margin-bottom:16px">🧠</div>
    <h2 style="margin-bottom:10px">Discover your Cognitive Blueprint™</h2>
    <p style="color:var(--ink-soft);max-width:500px;margin:0 auto 28px">
      Take the 5-minute assessment to understand how your brain processes information, makes decisions, and performs under pressure.
    </p>
    <a href="assessment.php" class="btn btn--primary">Start the assessment</a>
  </div>
  <?php else: ?>

  <!-- Report Cards -->
  <div class="dashboard__grid">

    <!-- Free Cheatsheet -->
    <div class="report-card">
      <div class="report-card__kicker">Free Report</div>
      <h3 class="report-card__title"><?= e($primaryStyle) ?>–<?= e($secondary) ?> Cheatsheet</h3>
      <p class="report-card__meta">
        Your thinking style at a glance — profile, scores, blind spots, and collaboration notes.
        <?php if ($result['cheatsheet_saved_at']): ?>
          <br><span style="color:var(--muted)">Saved <?= date('M j, Y', strtotime($result['cheatsheet_saved_at'])) ?></span>
        <?php endif; ?>
      </p>
      <a href="download.php?type=cheatsheet" class="btn btn--secondary btn--sm">
        ↓ Download Cheatsheet
      </a>
    </div>

    <!-- Deep Dive -->
    <div class="report-card <?= (!$fulfilledOrder && !$pendingOrder) ? 'report-card--locked' : '' ?>">
      <div class="report-card__kicker">Paid Report</div>
      <h3 class="report-card__title">Deep Dive Report</h3>
      <?php if ($fulfilledOrder): ?>
        <p class="report-card__meta">
          Full analysis — strategies, leadership, pressure patterns, and collaboration guide.
          <br><span style="color:var(--muted)">Delivered <?= date('M j, Y', strtotime($fulfilledOrder['delivered_at'] ?? $fulfilledOrder['paid_at'])) ?></span>
        </p>
        <a href="download.php?type=deepdive&order_id=<?= $fulfilledOrder['id'] ?>"
           class="btn btn--primary btn--sm">↓ Download Deep Dive Report</a>
      <?php elseif ($pendingOrder): ?>
        <p class="report-card__meta" style="color:var(--amber,#92400e)">
          Your report is being generated. You'll receive it by email shortly.
        </p>
        <div style="display:flex;gap:6px;margin-top:8px">
          <span style="width:8px;height:8px;border-radius:50%;background:var(--cobalt);display:inline-block;animation:pulse 1.4s infinite"></span>
          <span style="width:8px;height:8px;border-radius:50%;background:var(--cobalt);display:inline-block;animation:pulse 1.4s .2s infinite"></span>
          <span style="width:8px;height:8px;border-radius:50%;background:var(--cobalt);display:inline-block;animation:pulse 1.4s .4s infinite"></span>
        </div>
        <style>@keyframes pulse{0%,80%,100%{opacity:.3}40%{opacity:1}}</style>
        <p style="font-size:.8rem;color:var(--muted);margin-top:10px">
          <a href="payment_success.php?session_id=<?= urlencode($pendingOrder['stripe_session_id']) ?>" style="color:var(--cobalt)">Check delivery status →</a>
        </p>
      <?php else: ?>
        <p class="report-card__meta">
          Full analysis with strategies, blind spots, leadership guidance, and a complete collaboration guide.
        </p>
        <a href="product.php" class="btn btn--gold btn--sm">Unlock Deep Dive — $49</a>
      <?php endif; ?>
    </div>

  </div>

  <!-- Scores Panel -->
  <div style="background:var(--white);border:1px solid var(--line-light);border-radius:var(--radius-lg);padding:28px 32px;box-shadow:var(--shadow-sm);margin-bottom:24px">
    <h3 style="margin-bottom:20px;font-size:1rem;letter-spacing:.04em;text-transform:uppercase;color:var(--muted);font-weight:600">Your Score Distribution</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px">
      <?php
      $ordered = json_decode($result['ordered_scores'], true) ?? [];
      $colors  = ['architect'=>'#2255A4','visionary'=>'#8B5CF6','integrator'=>'#059669','catalyst'=>'#DC2626'];
      $total   = array_sum(array_column($ordered, 1));
      foreach ($ordered as [$style, $score]):
        $pct   = $total > 0 ? round(($score / $total) * 100) : 0;
        $color = $colors[$style] ?? '#22364f';
        $isPrimary = $style === $result['primary_style'];
      ?>
      <div style="background:var(--panel);border-radius:var(--radius-sm);padding:16px;<?= $isPrimary ? 'border:1.5px solid '.$color.';background:rgba('.hexToRgb($color).',.05)' : '' ?>">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
          <span style="font-weight:600;font-size:.875rem;color:var(--navy)"><?= ucfirst(e($style)) ?></span>
          <?php if ($isPrimary): ?><span style="font-size:.7rem;background:<?= $color ?>;color:#fff;padding:2px 8px;border-radius:10px;font-weight:600">Primary</span><?php endif; ?>
        </div>
        <div style="height:6px;background:var(--line-light);border-radius:99px;overflow:hidden;margin-bottom:6px">
          <div style="height:100%;width:<?= $pct ?>%;background:<?= $color ?>;border-radius:99px;transition:width .5s ease"></div>
        </div>
        <div style="font-size:.8125rem;color:var(--ink-soft)"><?= $score ?> pts · <?= $pct ?>%</div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Quick actions -->
  <div style="display:flex;gap:12px;flex-wrap:wrap">
    <a href="assessment.php" class="btn btn--secondary btn--sm">Retake Assessment</a>
    <?php if (!$fulfilledOrder && !$pendingOrder): ?>
    <a href="product.php" class="btn btn--gold btn--sm">Unlock Deep Dive Report</a>
    <?php endif; ?>
  </div>

  <?php endif; ?>

</div>

<footer style="background:var(--navy);color:rgba(255,255,255,.5);text-align:center;padding:28px 24px;font-size:.8125rem;margin-top:60px">
  <p style="margin:0">© <?= date('Y') ?> Melissa Hughes | Cognitive Blueprint™ · <a href="mailto:hello@brainpowerrocks.com" style="color:rgba(255,255,255,.5)">hello@brainpowerrocks.com</a></p>
</footer>

</body>
</html>
<?php
// Helper used inline above
function hexToRgb(string $hex): string {
    $hex = ltrim($hex,'#');
    [$r,$g,$b] = [hexdec(substr($hex,0,2)), hexdec(substr($hex,2,2)), hexdec(substr($hex,4,2))];
    return "$r,$g,$b";
}
?>
