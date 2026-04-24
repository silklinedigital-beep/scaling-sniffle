<?php
$currentPage = basename($_SERVER['PHP_SELF']);
function adminActive(string $page): string {
    global $currentPage;
    return $currentPage === $page ? ' active' : '';
}
?>
<div class="admin-sidebar">
  <div class="admin-sidebar__logo">Cognitive <span>Blueprint™</span></div>
  <div class="admin-sidebar__label">Overview</div>
  <a href="dashboard.php" class="<?= adminActive('dashboard.php') ?>">📊 Dashboard</a>
  <div class="admin-sidebar__label" style="margin-top:16px">Data</div>
  <a href="users.php"   class="<?= adminActive('users.php') ?>">👤 Users</a>
  <a href="results.php" class="<?= adminActive('results.php') ?>">🧠 Assessment Results</a>
  <a href="orders.php"  class="<?= adminActive('orders.php') ?>">💳 Orders</a>
  <div class="admin-sidebar__label" style="margin-top:16px">Settings</div>
  <a href="product.php" class="<?= adminActive('product.php') ?>">🛍️ Product Page</a>
  <div class="admin-sidebar__label" style="margin-top:16px">Account</div>
  <a href="admin_logout.php">🚪 Sign out</a>
</div>
