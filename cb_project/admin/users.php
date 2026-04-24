<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$search = trim($_GET['q'] ?? '');
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 30;
$offset  = ($page - 1) * $perPage;

$where  = '';
$params = [];
if ($search) {
    $where    = 'WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?';
    $params   = ["%$search%", "%$search%", "%$search%"];
}

$total = db()->prepare("SELECT COUNT(*) FROM users u $where");
$total->execute($params);
$totalCount = (int)$total->fetchColumn();
$totalPages = max(1, ceil($totalCount / $perPage));

$stmt = db()->prepare("
    SELECT u.*,
           ar.primary_style, ar.secondary_style, ar.completed_at AS result_date, ar.cheatsheet_path,
           o.status AS order_status, o.amount_paid, o.paid_at
    FROM users u
    LEFT JOIN assessment_results ar ON ar.user_id = u.id
    LEFT JOIN orders o ON o.user_id = u.id AND o.status IN ('paid','fulfilled')
    $where
    ORDER BY u.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Users — Admin</title>
  <link rel="stylesheet" href="../assets/css/app.css"/>
</head>
<body>
<div class="admin-layout">
  <?php include '_nav.php'; ?>
  <main class="admin-main">
    <div class="admin-header">
      <h1>Users <span style="color:var(--muted);font-size:1rem;font-weight:400">(<?= number_format($totalCount) ?>)</span></h1>
    </div>

    <!-- Search -->
    <form method="GET" style="margin-bottom:20px;display:flex;gap:10px">
      <input class="form-input" type="text" name="q" value="<?= e($search) ?>"
             placeholder="Search by name or email…" style="max-width:320px">
      <button type="submit" class="btn btn--secondary btn--sm">Search</button>
      <?php if ($search): ?><a href="users.php" class="btn btn--secondary btn--sm">Clear</a><?php endif; ?>
    </form>

    <table class="data-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Verified</th>
          <th>Assessment</th>
          <th>Free Report</th>
          <th>Purchase</th>
          <th>Joined</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td class="name-cell"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></td>
          <td><a href="mailto:<?= e($u['email']) ?>" style="color:var(--cobalt)"><?= e($u['email']) ?></a></td>
          <td>
            <?= $u['is_verified']
                ? '<span class="badge badge--green">✓ Verified</span>'
                : '<span class="badge badge--muted">Pending</span>' ?>
          </td>
          <td>
            <?php if ($u['primary_style']): ?>
              <div><span class="badge badge--navy"><?= ucfirst(e($u['primary_style'])) ?></span></div>
              <div style="font-size:.75rem;color:var(--muted);margin-top:2px"><?= date('M j Y', strtotime($u['result_date'])) ?></div>
            <?php else: ?>
              <span style="color:var(--muted);font-size:.8rem">Not taken</span>
            <?php endif; ?>
          </td>
          <td>
            <?= $u['cheatsheet_path']
                ? '<span class="badge badge--green">Downloaded</span>'
                : '<span style="color:var(--muted);font-size:.8rem">—</span>' ?>
          </td>
          <td>
            <?php if ($u['order_status'] === 'fulfilled'): ?>
              <span class="badge badge--green">✓ Delivered</span>
              <div style="font-size:.75rem;color:var(--muted);margin-top:2px">$<?= number_format($u['amount_paid']/100,2) ?> · <?= date('M j', strtotime($u['paid_at'])) ?></div>
            <?php elseif ($u['order_status'] === 'paid'): ?>
              <span class="badge badge--amber">Processing</span>
            <?php else: ?>
              <span style="color:var(--muted);font-size:.8rem">—</span>
            <?php endif; ?>
          </td>
          <td style="color:var(--muted);font-size:.8125rem;white-space:nowrap"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$users): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:32px">No users found.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div style="display:flex;gap:8px;margin-top:20px;align-items:center">
      <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <a href="?page=<?= $p ?>&q=<?= urlencode($search) ?>"
           class="btn btn--sm <?= $p === $page ? 'btn--primary' : 'btn--secondary' ?>"
           style="min-width:36px;padding:6px 10px"><?= $p ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>

  </main>
</div>
</body>
</html>
