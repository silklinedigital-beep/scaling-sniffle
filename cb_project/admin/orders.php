<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';
requireAdmin();

// Manual re-delivery action
$actionMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf($_POST['csrf_token'] ?? '')) {
    $action  = $_POST['action']   ?? '';
    $orderId = (int)($_POST['order_id'] ?? 0);

    if ($action === 'redeliver' && $orderId) {
        $ok = generateAndDeliverDeepDive($orderId);
        $actionMsg = $ok
            ? "✓ Report regenerated and emailed for order #{$orderId}."
            : "✗ Delivery failed for order #{$orderId}. Check error logs.";
    }
}

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset  = ($page - 1) * $perPage;

$total      = db()->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','paid','fulfilled','failed')")->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

$stmt = db()->prepare("
    SELECT o.*, u.first_name, u.last_name, u.email,
           ar.primary_style, ar.secondary_style,
           rd.email_sent, rd.report_path, rd.email_sent_at
    FROM orders o
    JOIN users u ON u.id = o.user_id
    JOIN assessment_results ar ON ar.id = o.result_id
    LEFT JOIN report_deliveries rd ON rd.order_id = o.id
    ORDER BY o.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute();
$orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Orders — Admin</title>
  <link rel="stylesheet" href="../assets/css/app.css"/>
</head>
<body>
<div class="admin-layout">
  <?php include '_nav.php'; ?>
  <main class="admin-main">
    <div class="admin-header">
      <h1>Orders <span style="color:var(--muted);font-size:1rem;font-weight:400">(<?= number_format($total) ?>)</span></h1>
    </div>

    <?php if ($actionMsg): ?>
      <div class="flash <?= str_starts_with($actionMsg,'✓') ? 'flash--success' : 'flash--error' ?>"><?= e($actionMsg) ?></div>
    <?php endif; ?>

    <table class="data-table">
      <thead>
        <tr>
          <th>#</th>
          <th>User</th>
          <th>Style</th>
          <th>Amount</th>
          <th>Status</th>
          <th>Email Sent</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
        <tr>
          <td style="color:var(--muted);font-size:.8125rem"><?= $o['id'] ?></td>
          <td>
            <div class="name-cell"><?= e($o['first_name'] . ' ' . $o['last_name']) ?></div>
            <div style="font-size:.75rem;color:var(--muted)"><?= e($o['email']) ?></div>
          </td>
          <td>
            <span class="badge badge--navy"><?= ucfirst(e($o['primary_style'])) ?></span>
          </td>
          <td style="font-weight:600;color:var(--navy)">
            <?= $o['amount_paid'] ? '$' . number_format($o['amount_paid']/100, 2) : '—' ?>
          </td>
          <td>
            <?php
            $statusBadge = [
              'pending'   => 'badge--muted',
              'paid'      => 'badge--amber',
              'fulfilled' => 'badge--green',
              'failed'    => 'flash--error',
            ][$o['status']] ?? 'badge--muted';
            ?>
            <span class="badge <?= $statusBadge ?>"><?= ucfirst(e($o['status'])) ?></span>
          </td>
          <td>
            <?php if ($o['email_sent']): ?>
              <span class="badge badge--green">✓ Sent</span>
              <div style="font-size:.75rem;color:var(--muted);margin-top:2px"><?= date('M j, g:ia', strtotime($o['email_sent_at'])) ?></div>
            <?php elseif ($o['status'] === 'fulfilled'): ?>
              <span class="badge badge--amber">PDF saved, email failed</span>
            <?php else: ?>
              <span style="color:var(--muted);font-size:.8rem">—</span>
            <?php endif; ?>
          </td>
          <td style="color:var(--muted);font-size:.8125rem;white-space:nowrap"><?= date('M j, Y', strtotime($o['created_at'])) ?></td>
          <td>
            <?php if (in_array($o['status'], ['paid','fulfilled'])): ?>
            <form method="POST" style="display:inline"
                  onsubmit="return confirm('Regenerate and re-email this report?')">
              <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
              <input type="hidden" name="action"   value="redeliver">
              <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
              <button type="submit" class="btn btn--secondary btn--sm">
                ↻ Redeliver
              </button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$orders): ?>
          <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:32px">No orders yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>

    <?php if ($totalPages > 1): ?>
    <div style="display:flex;gap:8px;margin-top:20px">
      <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <a href="?page=<?= $p ?>"
           class="btn btn--sm <?= $p === $page ? 'btn--primary' : 'btn--secondary' ?>"
           style="min-width:36px;padding:6px 10px"><?= $p ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>

  </main>
</div>
</body>
</html>
