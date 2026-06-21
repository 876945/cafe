<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/settings.php';
$cafeName = get_setting($pdo, 'cafe_name', 'Brew & Bite Cafe');
$pageTitle = 'Book a Table — ' . $cafeName;
$active = 'book';

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order, name")->fetchAll();
$items = $pdo->query("
    SELECT mi.*, c.name AS cat_name, c.id AS cid FROM menu_items mi
    JOIN categories c ON c.id = mi.category_id
    WHERE mi.is_available = 1
    ORDER BY c.sort_order, mi.name
")->fetchAll();

$preselect = isset($_GET['add']) ? (int)$_GET['add'] : 0;

require __DIR__ . '/includes/header.php';
?>

<section class="section" style="padding-top:50px;">
  <div class="container">
    <div class="section-head">
      <div>
        <span class="eyebrow">Reserve &amp; pre-order</span>
        <h2>Book Your Table</h2>
      </div>
    </div>

    <form id="bookingForm" action="/process_order.php" method="POST">
      <div class="booking-layout">

        <!-- LEFT: menu picker -->
        <div>
          <div class="cat-pills" id="catPills">
            <button type="button" class="cat-pill active" data-cat="all">All</button>
            <?php foreach ($categories as $c): ?>
              <button type="button" class="cat-pill" data-cat="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></button>
            <?php endforeach; ?>
          </div>

          <div class="menu-grid" id="menuGrid">
            <?php foreach ($items as $item): ?>
            <div class="ticket" data-cat="<?= $item['cid'] ?>"
                 data-id="<?= $item['id'] ?>"
                 data-name="<?= htmlspecialchars($item['name']) ?>"
                 data-price="<?= $item['price'] ?>">
              <div class="thumb">
                <?php if (!empty($item['image_url'])): ?>
                  <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="">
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
                <div class="qty-box">
                  <button type="button" class="qty-minus">−</button>
                  <span class="qty-val">0</span>
                  <button type="button" class="qty-plus">+</button>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- RIGHT: cart + details -->
        <div>
          <div class="card" style="margin-bottom:20px;">
            <h3 style="margin-bottom:14px;">Your Order</h3>
            <div id="cartLines"><p style="color:#9a8a78;">No items selected yet — tap “+” on a dish.</p></div>
            <div class="cart-total"><span>Total</span><span id="cartTotal">Rs. 0.00</span></div>
          </div>

          <div class="card">
            <h3 style="margin-bottom:14px;">Your Details</h3>
            <div class="form-group">
              <label for="customer_name">Full name</label>
              <input type="text" id="customer_name" name="customer_name" required>
            </div>
            <div class="form-group">
              <label for="phone">Phone number</label>
              <input type="tel" id="phone" name="phone" required>
            </div>
            <div class="form-group">
              <label for="email">Email (optional)</label>
              <input type="email" id="email" name="email">
            </div>
            <div class="form-group">
              <label for="booking_time">Pickup / table time</label>
              <input type="datetime-local" id="booking_time" name="booking_time" required>
            </div>
            <div class="form-group">
              <label for="note">Note for the kitchen (optional)</label>
              <textarea id="note" name="note" rows="2"></textarea>
            </div>

            <div class="form-group">
              <label>Payment method</label>
              <div class="pay-options">
                <label class="pay-option" id="optEsewa">
                  <input type="radio" name="payment_method" value="esewa" style="display:none;">
                  Pay Now — eSewa
                  <small>Confirmed instantly</small>
                </label>
                <label class="pay-option" id="optCash">
                  <input type="radio" name="payment_method" value="cash" style="display:none;">
                  Pay with Cash
                  <small>Confirmed by staff</small>
                </label>
              </div>
            </div>

            <input type="hidden" name="cart_data" id="cartDataInput">
            <button type="submit" class="btn btn-primary btn-block" id="submitBtn" disabled>Select items to continue</button>
          </div>
        </div>
      </div>
    </form>
  </div>
</section>

<script>
const cart = {}; // id -> {name, price, qty}
const preselectId = <?= json_encode($preselect) ?>;

function renderCart(){
  const lines = document.getElementById('cartLines');
  const ids = Object.keys(cart).filter(id => cart[id].qty > 0);
  let total = 0;
  if (ids.length === 0){
    lines.innerHTML = '<p style="color:#9a8a78;">No items selected yet — tap “+” on a dish.</p>';
  } else {
    lines.innerHTML = ids.map(id => {
      const it = cart[id];
      const lineTotal = it.price * it.qty;
      total += lineTotal;
      return `<div class="cart-line"><span>${it.qty} × ${it.name}</span><span>Rs. ${lineTotal.toFixed(2)}</span></div>`;
    }).join('');
  }
  document.getElementById('cartTotal').textContent = 'Rs. ' + total.toFixed(2);
  document.getElementById('cartDataInput').value = JSON.stringify(ids.map(id => ({
    id: parseInt(id), name: cart[id].name, price: cart[id].price, qty: cart[id].qty
  })));
  const submitBtn = document.getElementById('submitBtn');
  const hasItems = ids.length > 0;
  const hasPayment = document.querySelector('input[name=payment_method]:checked');
  submitBtn.disabled = !(hasItems && hasPayment);
  submitBtn.textContent = hasItems ? 'Confirm Booking' : 'Select items to continue';
}

document.querySelectorAll('#menuGrid .ticket').forEach(card => {
  const id = card.dataset.id;
  const name = card.dataset.name;
  const price = parseFloat(card.dataset.price);
  cart[id] = {name, price, qty: 0};
  const qtyEl = card.querySelector('.qty-val');

  card.querySelector('.qty-plus').addEventListener('click', () => {
    cart[id].qty++;
    qtyEl.textContent = cart[id].qty;
    renderCart();
  });
  card.querySelector('.qty-minus').addEventListener('click', () => {
    if (cart[id].qty > 0) cart[id].qty--;
    qtyEl.textContent = cart[id].qty;
    renderCart();
  });

  if (preselectId && parseInt(id) === preselectId){
    cart[id].qty = 1;
    qtyEl.textContent = 1;
  }
});

document.querySelectorAll('.pay-option').forEach(opt => {
  opt.addEventListener('click', () => {
    document.querySelectorAll('.pay-option').forEach(o => o.classList.remove('selected'));
    opt.classList.add('selected');
    opt.querySelector('input').checked = true;
    renderCart();
  });
});

// category filter
const pills = document.querySelectorAll('#catPills .cat-pill');
pills.forEach(p => p.addEventListener('click', () => {
  pills.forEach(x => x.classList.remove('active'));
  p.classList.add('active');
  const cat = p.dataset.cat;
  document.querySelectorAll('#menuGrid .ticket').forEach(c => {
    c.style.display = (cat === 'all' || c.dataset.cat === cat) ? '' : 'none';
  });
}));

// minimum bookable time = now
const dt = document.getElementById('booking_time');
const now = new Date(Date.now() - new Date().getTimezoneOffset()*60000);
dt.min = now.toISOString().slice(0,16);

renderCart();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
