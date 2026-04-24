<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$pdo = db();

$totalUsers        = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$verifiedUsers     = $pdo->query('SELECT COUNT(*) FROM users WHERE is_verified = 1')->fetchColumn();
$totalAssessments  = $pdo->query('SELECT COUNT(*) FROM assessment_results')->fetchColumn();
$totalDownloads    = $pdo->query('SELECT COUNT(*) FROM assessment_results WHERE cheatsheet_path IS NOT NULL')->fetchColumn();
$totalOrders       = $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('paid','fulfilled')")->fetchColumn();
$totalRevenue      = $pdo->query("SELECT COALESCE(SUM(amount_paid),0) FROM orders WHERE status IN ('paid','fulfilled')")->fetchColumn();
$totalDelivered    = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'fulfilled'")->fetchColumn();

// Recent signups (last 7 days)
$recentUsers = $pdo->query("
    SELECT u.first_name, u.last_name, u.email, u.created_at, u.is_verified,
           ar.primary_style, ar.secondary_style,
           CASE WHEN o.id IS NOT NULL THEN 1 ELSE 0 END AS purchased
    FROM users u
    LEFT JOIN assessment_results ar ON ar.user_id = u.id
    LEFT JOIN orders o ON o.user_id = u.id AND o.status IN ('paid','fulfilled')
    ORDER BY u.created_at DESC
    LIMIT 10
")->fetchAll();

// Style distribution
$styleRows = $pdo->query("
    SELECT primary_style, COUNT(*) AS total
    FROM assessment_results
    GROUP BY primary_style
    ORDER BY total DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Admin Dashboard — Cognitive Blueprint™</title>
  <link rel="stylesheet" href="../assets/css/app.css"/>
</head>
<body>
<div class="admin-layout">
  <?php include '_nav.php'; ?>
  <main class="admin-main">
    <div class="admin-header">
      <h1>Dashboard</h1>
      <p style="color:var(--muted);font-size:.875rem">Overview as of <?= date('F j, Y, g:i a') ?></p>
    </div>

    <!-- Stats -->
    <div class="stat-grid">
      <div class="stat-card">
        <div class="stat-card__value"><?= number_format($totalUsers) ?></div>
        <div class="stat-card__label">Total Accounts</div>
      </div>
      <div class="stat-card">
        <div class="stat-card__value"><?= number_format($totalAssessments) ?></div>
        <div class="stat-card__label">Assessments Completed</div>
      </div>
      <div class="stat-card">
        <div class="stat-card__value"><?= number_format($totalDownloads) ?></div>
        <div class="stat-card__label">Free Cheatsheets Downloaded</div>
      </div>
      <div class="stat-card">
        <div class="stat-card__value">$<?= number_format($totalRevenue / 100, 2) ?></div>
        <div class="stat-card__label">Total Revenue (<?= $totalOrders ?> orders)</div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:28px;margin-bottom:32px">

      <!-- Style distribution -->
      <div style="background:var(--white);border:1px solid var(--line-light);border-radius:var(--radius);padding:24px;box-shadow:var(--shadow-sm)">
        <h3 style="font-size:.875rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--muted);margin-bottom:16px">Result Distribution</h3>
        <?php
        $styleColors = ['architect'=>'#2255A4','visionary'=>'#8B5CF6','integrator'=>'#059669','catalyst'=>'#DC2626'];
        $maxCount    = max(array_column($styleRows, 'total') ?: [1]);
        foreach ($styleRows as $row):
          $pct   = round(($row['total'] / max($totalAssessments,1)) * 100);
          $color = $styleColors[$row['primary_style']] ?? '#22364f';
        ?>
        <div style="margin-bottom:14px">
          <div style="display:flex;justify-content:space-between;margin-bottom:4px">
            <span style="font-size:.875rem;font-weight:600;color:var(--navy)"><?= ucfirst(e($row['primary_style'])) ?></span>
            <span style="font-size:.8125rem;color:var(--muted)"><?= $row['total'] ?> · <?= $pct ?>%</span>
          </div>
          <div style="height:8px;background:var(--line-light);border-radius:99px;overflow:hidden">
            <div style="height:100%;width:<?= $pct ?>%;background:<?= $color ?>;border-radius:99px"></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Quick stats -->
      <div style="background:var(--white);border:1px solid var(--line-light);border-radius:var(--radius);padding:24px;box-shadow:var(--shadow-sm)">
        <h3 style="font-size:.875rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--muted);margin-bottom:16px">Conversion Funnel</h3>
        <?php
        $funnel = [
            ['label' => 'Registered accounts',       'value' => $totalUsers],
            ['label' => 'Verified email',             'value' => $verifiedUsers],
            ['label' => 'Completed assessment',       'value' => $totalAssessments],
            ['label' => 'Downloaded free cheatsheet', 'value' => $totalDownloads],
            ['label' => 'Purchased Deep Dive',        'value' => $totalOrders],
            ['label' => 'Report delivered',           'value' => $totalDelivered],
        ];
        foreach ($funnel as $f):
          $pct = $totalUsers > 0 ? round(($f['value'] / $totalUsers) * 100) : 0;
        ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--line-light)">
          <span style="font-size:.875rem;color:var(--ink-soft)"><?= e($f['label']) ?></span>
          <span style="font-size:.875rem;font-weight:600;color:var(--navy)"><?= number_format($f['value']) ?> <span style="font-weight:400;color:var(--muted)">(<?= $pct ?>%)</span></span>
        </div>
        <?php endforeach; ?>
      </div>

    </div>

    <!-- Recent users -->
    <h2 style="font-size:1rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--muted);margin-bottom:14px">10 Most Recent Users</h2>
    <table class="data-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Verified</th>
          <th>Result</th>
          <th>Purchased</th>
          <th>Joined</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentUsers as $u): ?>
        <tr>
          <td class="name-cell"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td>
            <?php if ($u['is_verified']): ?>
              <span class="badge badge--green">✓ Yes</span>
            <?php else: ?>
              <span class="badge badge--muted">Pending</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($u['primary_style']): ?>
              <span class="badge badge--navy"><?= ucfirst(e($u['primary_style'])) ?></span>
            <?php else: ?>
              <span style="color:var(--muted);font-size:.8rem">—</span>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($u['purchased']): ?>
              <span class="badge badge--green">✓ Paid</span>
            <?php else: ?>
              <span style="color:var(--muted);font-size:.8rem">—</span>
            <?php endif; ?>
          </td>
          <td style="color:var(--muted);font-size:.8125rem"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

  </main>
</div>
</body>
</html>
