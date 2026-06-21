<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/settings.php';
$cafeName = get_setting($pdo, 'cafe_name', 'Brew & Bite Cafe');
$pageTitle = 'Menu — ' . $cafeName;
$active = 'menu';

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order, name")->fetchAll();
$items = $pdo->query("
    SELECT mi.*, c.name AS cat_name, c.id AS cid FROM menu_items mi
    JOIN categories c ON c.id = mi.category_id
    ORDER BY c.sort_order, mi.name
")->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:50px;">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow">The full spread</span>
        <h2>Our Menu</h2>
      </div>
    </div>

    <div class="cat-pills" id="catPills">
      <button class="cat-pill active" data-cat="all">All</button>
      <?php foreach ($categories as $c): ?>
        <button class="cat-pill" data-cat="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></button>
      <?php endforeach; ?>
    </div>

    <div class="menu-grid" id="menuGrid">
      <?php foreach ($items as $item): ?>
      <div class="ticket <?= !$item['is_available'] ? 'unavailable' : '' ?>" data-cat="<?= $item['cid'] ?>">
        <?php if (!$item['is_available']): ?><span class="badge-soldout">Sold out</span><?php endif; ?>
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
          <?php if ($item['is_available']): ?>
            <a href="/book.php?add=<?= $item['id'] ?>" class="btn btn-dark btn-sm">Order</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<script>
const pills = document.querySelectorAll('.cat-pill');
const cards = document.querySelectorAll('#menuGrid .ticket');
pills.forEach(p => p.addEventListener('click', () => {
  pills.forEach(x => x.classList.remove('active'));
  p.classList.add('active');
  const cat = p.dataset.cat;
  cards.forEach(c => {
    c.style.display = (cat === 'all' || c.dataset.cat === cat) ? '' : 'none';
  });
}));
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
