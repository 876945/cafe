<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/settings.php';
$cafeName = get_setting($pdo, 'cafe_name', 'Brew & Bite Cafe');
$pageTitle = 'Payment Cancelled — ' . $cafeName;
$orderId = (int)($_GET['order_id'] ?? 0);
require __DIR__ . '/../includes/header.php';
?>
<section class="section" style="padding-top:60px;">
  <div class="container" style="max-width:560px;">
    <div class="card" style="text-align:center;">
      <div style="font-size:50px;">❌</div>
      <h2>Payment Cancelled</h2>
      <p style="color:#6b5a4a;">Your payment was not completed. Your booking is saved, but it is not confirmed yet — you can try paying again or choose to pay with cash instead.</p>
      <div style="display:flex;gap:10px;justify-content:center;margin-top:18px;flex-wrap:wrap;">
        <a href="/esewa/initiate.php?order_id=<?= $orderId ?>" class="btn btn-primary">Try Payment Again</a>
        <a href="/book.php" class="btn btn-outline">Back to Booking</a>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
