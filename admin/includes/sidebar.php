<?php
/** Expects $pdo, $activeNav set by the including page. */
$newPrepaidCount = count_new_prepaid($pdo);
$cafeName = get_setting($pdo, 'cafe_name', 'Brew & Bite Cafe');
$activeNav = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'Admin — ' . $cafeName) ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-sidebar" id="adminSidebar">
    <div class="brand"><span class="mark">☕</span> <?= htmlspecialchars($cafeName) ?></div>
    <ul class="admin-nav">
      <li><a href="/admin/dashboard.php" class="<?= $activeNav==='dashboard'?'active':'' ?>">📊 Dashboard
        <?php if ($newPrepaidCount > 0): ?><span class="badge-count" id="navBadge"><?= $newPrepaidCount ?></span><?php endif; ?>
      </a></li>
      <li><a href="/admin/orders.php" class="<?= $activeNav==='orders'?'active':'' ?>">🧾 Orders &amp; Billing</a></li>
      <li><a href="/admin/categories.php" class="<?= $activeNav==='categories'?'active':'' ?>">🗂️ Categories</a></li>
      <li><a href="/admin/menu.php" class="<?= $activeNav==='menu'?'active':'' ?>">🍽️ Menu Items</a></li>
      <li><a href="/admin/settings.php" class="<?= $activeNav==='settings'?'active':'' ?>">⚙️ eSewa &amp; Settings</a></li>
    </ul>
    <a href="/admin/logout.php" class="btn btn-outline btn-block" style="border-color:#5c4a3a;color:#e8dcc8;">Log out</a>
  </aside>

  <main class="admin-main">
