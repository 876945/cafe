<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/settings.php';
$cafeName = get_setting($pdo, 'cafe_name', 'Brew & Bite Cafe');
$pageTitle = $cafeName . ' — Slow Coffee, Honest Food';
$active = 'home';

$featured = $pdo->query("
    SELECT mi.*, c.name AS cat_name FROM menu_items mi
    JOIN categories c ON c.id = mi.category_id
    WHERE mi.is_available = 1
    ORDER BY mi.created_at DESC LIMIT 6
")->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
  <div class="container">
    <span class="eyebrow">Kathmandu's corner table</span>
    <h1>Good coffee, <em>cooked slow</em>, served warm.</h1>
    <p class="lead">Book your table or pre-order your favourite dish online — pay with eSewa in advance, or settle the bill in cash when you arrive.</p>
    <div class="hero-actions">
      <a href="/book.php" class="btn btn-primary">Book a Table / Order Food</a>
      <a href="/menu.php" class="btn btn-outline">View Full Menu</a>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow">From the kitchen</span>
        <h2>Today's picks</h2>
      </div>
      <a href="/menu.php" class="btn btn-outline btn-sm">See full menu →</a>
    </div>

    <div class="menu-grid">
      <?php foreach ($featured as $item): ?>
      <div class="ticket">
        <div class="thumb">
          <?php if (!empty($item['image_url'])): ?>
            <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
          <?php else: ?>
            <?= htmlspecialchars($item['name']) ?>
          <?php endif; ?>
        </div>
        <div class="body">
          <span class="cat-tag"><?= htmlspecialchars($item['cat_name']) ?></span>
          <h4><?= htmlspecialchars($item['name']) ?></h4>
          <p class="desc"><?= htmlspecialchars($item['description']) ?></p>
        </div>
        <div class="perforation"></div>
        <div class="price-row">
          <span class="price"><?= format_npr($item['price']) ?></span>
          <a href="/book.php" class="btn btn-dark btn-sm">Order</a>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (empty($featured)): ?>
        <p>No menu items yet — check back soon!</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section" style="padding-top:0;">
  <div class="container">
    <div class="card" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:20px;">
      <div>
        <h3 style="margin-bottom:6px;">Ready to eat?</h3>
        <p style="margin:0;color:#6b5a4a;">Reserve a time, choose your dishes, and pay however suits you.</p>
      </div>
      <a href="/book.php" class="btn btn-primary">Book Now</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
