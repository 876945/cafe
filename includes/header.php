<?php
/** Expects $pdo already loaded. Optional $active to highlight nav link. */
if (!isset($pdo)) { require_once __DIR__ . '/../config/db.php'; }
require_once __DIR__ . '/../config/settings.php';
$cafeName = get_setting($pdo, 'cafe_name', 'Brew & Bite Cafe');
$active = $active ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? $cafeName) ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="container nav">
    <a href="/index.php" class="brand"><span class="mark">☕</span> <?= htmlspecialchars($cafeName) ?></a>
    <ul class="nav-links">
      <li><a href="/index.php" class="<?= $active==='home'?'active':'' ?>">Home</a></li>
      <li><a href="/menu.php" class="<?= $active==='menu'?'active':'' ?>">Menu</a></li>
      <li><a href="/book.php" class="<?= $active==='book'?'active':'' ?>">Book a Table</a></li>
    </ul>
  </div>
</header>
