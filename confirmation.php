<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/settings.php';
$cafeName = get_setting($pdo, 'cafe_name', 'Brew & Bite Cafe');
$pageTitle = 'Booking Confirmed — ' . $cafeName;

$orderId = (int)($_GET['order_id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) { header('Location: /index.php'); exit; }

$items = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$items->execute([$orderId]);
$items = $items->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<section class="section" style="padding-top:60px;">
  <div class="container" style="max-width:560px;">
    <div class="card">
      <div style="text-align:center;">
        <div style="font-size:50px;">🧾</div>
        <h2>Booking Received!</h2>
        <p style="color:#6b5a4a;">
          <?php if ($order['payment_method'] === 'cash'): ?>
            Thanks, <?= htmlspecialchars($order['customer_name']) ?>! Please pay in cash when you arrive — our staff will confirm your payment at the counter.
          <?php else: ?>
            Thanks, <?= htmlspecialchars($order['customer_name']) ?>! Your order has been recorded.
          <?php endif; ?>
        </p>
      </div>
      <div class="perforation" style="margin:18px 0;"></div>
      <?php foreach ($items as $it): ?>
        <div class="cart-line"><span><?= $it['qty'] ?> × <?= htmlspecialchars($it['item_name']) ?></span><span>Rs. <?= number_format($it['price']*$it['qty'],2) ?></span></div>
      <?php endforeach; ?>
      <div class="cart-total"><span>Total</span><span><?= format_npr($order['total_amount']) ?></span></div>
      <div style="margin-top:14px;display:flex;justify-content:space-between;font-size:14px;color:#6b5a4a;">
        <span>Pickup / Table Time</span>
        <strong><?= date('d M Y, h:i A', strtotime($order['booking_time'])) ?></strong>
      </div>
      <div style="margin-top:6px;display:flex;justify-content:space-between;font-size:14px;color:#6b5a4a;">
        <span>Payment Method</span>
        <strong><?= $order['payment_method'] === 'cash' ? 'Cash on arrival' : 'eSewa' ?></strong>
      </div>
      <a href="/index.php" class="btn btn-primary btn-block" style="margin-top:22px;">Back to Home</a>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
