<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireAdmin();

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset  = ($page - 1) * $perPage;

$total      = db()->query('SELECT COUNT(*) FROM assessment_results')->fetchColumn();
$totalPages = max(1, ceil($total / $perPage));

$stmt = db()->prepare("
    SELECT ar.*, u.first_name, u.last_name, u.email,
           o.status AS order_status
    FROM assessment_results ar
    JOIN users u ON u.id = ar.user_id
    LEFT JOIN orders o ON o.user_id = ar.user_id AND o.status IN ('paid','fulfilled')
    ORDER BY ar.completed_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute();
$results = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Results — Admin</title>
  <link rel="stylesheet" href="../assets/css/app.css"/>
  <style>
    .answers-row { display:none }
    .answers-row.open { display:table-row }
    .answers-cell { background:var(--panel);padding:16px 20px }
    .answers-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:8px }
    .answer-item { background:var(--white);border:1px solid var(--line-light);border-radius:6px;padding:8px 12px;font-size:.8125rem }
    .answer-item .q { color:var(--muted);font-size:.75rem;margin-bottom:2px }
    .answer-item .a { color:var(--navy);font-weight:600 }
  </style>
</head>
<body>
<div class="admin-layout">
  <?php include '_nav.php'; ?>
  <main class="admin-main">
    <div class="admin-header">
      <h1>Assessment Results <span style="color:var(--muted);font-size:1rem;font-weight:400">(<?= number_format($total) ?>)</span></h1>
      <p style="color:var(--muted);font-size:.875rem">Click any row to expand and see the user's raw answers.</p>
    </div>

    <table class="data-table">
      <thead>
        <tr>
          <th>User</th>
          <th>Primary</th>
          <th>Secondary</th>
          <th>Clarity</th>
          <th>Cheatsheet</th>
          <th>Paid Report</th>
          <th>Completed</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($results as $r):
          $answers = json_decode($r['raw_answers'] ?? '{}', true) ?? [];
          $rowId   = 'row-' . $r['id'];
        ?>
        <tr style="cursor:pointer" onclick="toggleAnswers('<?= $rowId ?>')">
          <td>
            <div class="name-cell"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></div>
            <div style="font-size:.75rem;color:var(--muted)"><?= e($r['email']) ?></div>
          </td>
          <td><span class="badge badge--navy"><?= ucfirst(e($r['primary_style'])) ?></span></td>
          <td><span class="badge badge--muted"><?= ucfirst(e($r['secondary_style'])) ?></span></td>
          <td style="font-weight:600;color:var(--navy)"><?= number_format((float)$r['dominance_clarity'], 0) ?></td>
          <td>
            <?= $r['cheatsheet_path']
                ? '<span class="badge badge--green">✓ Saved</span>'
                : '<span style="color:var(--muted);font-size:.8rem">—</span>' ?>
          </td>
          <td>
            <?= ($r['order_status'] === 'fulfilled')
                ? '<span class="badge badge--green">✓ Delivered</span>'
                : '<span style="color:var(--muted);font-size:.8rem">—</span>' ?>
          </td>
          <td style="color:var(--muted);font-size:.8125rem;white-space:nowrap"><?= date('M j, Y', strtotime($r['completed_at'])) ?></td>
          <td style="color:var(--cobalt);font-size:.8125rem">▾ Answers</td>
        </tr>
        <tr class="answers-row" id="<?= $rowId ?>">
          <td colspan="8" class="answers-cell">
            <div class="answers-grid">
              <?php foreach ($answers as $qKey => $style): ?>
              <div class="answer-item">
                <div class="q"><?= e(strtoupper($qKey)) ?></div>
                <div class="a"><?= ucfirst(e($style)) ?></div>
              </div>
              <?php endforeach; ?>
              <?php if (!$answers): ?><div style="color:var(--muted);font-size:.875rem">No raw answers saved.</div><?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$results): ?>
          <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:32px">No results yet.</td></tr>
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
<script>
function toggleAnswers(id) {
  const row = document.getElementById(id);
  if (row) row.classList.toggle('open');
}
</script>
</body>
</html>
