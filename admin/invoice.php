<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$orderId = (int)($_GET['order_id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();
if (!$order) { die('Order not found.'); }

// Mark as seen the moment an admin opens its invoice
if (!$order['admin_seen']) {
    $pdo->prepare("UPDATE orders SET admin_seen = 1 WHERE id = ?")->execute([$orderId]);
}

$itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$cafeName = get_setting($pdo, 'cafe_name', 'Brew & Bite Cafe');
$cafeAddress = get_setting($pdo, 'cafe_address', '');
$cafePhone = get_setting($pdo, 'cafe_phone', '');

$invoiceNo = 'INV-' . str_pad($order['id'], 5, '0', STR_PAD_LEFT);
$isPaid = $order['payment_status'] === 'paid';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= $invoiceNo ?> — <?= htmlspecialchars($cafeName) ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="admin-body">
<div style="max-width:760px;margin:30px auto;padding:0 20px;">

  <div class="no-print" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;">
    <a href="/admin/orders.php" class="btn btn-outline btn-sm">← Back to Orders</a>
    <div style="display:flex;gap:10px;">
      <?php if (!$isPaid && $order['payment_method'] === 'cash'): ?>
        <form method="POST" action="/admin/update_order.php" onsubmit="return confirm('Confirm this order was paid in cash?');">
          <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
          <input type="hidden" name="action" value="confirm_cash">
          <button class="btn btn-primary btn-sm">Confirm Cash Paid</button>
        </form>
      <?php endif; ?>
      <button onclick="window.print()" class="btn btn-dark btn-sm">🖨️ Print / Save PDF</button>
    </div>
  </div>

  <div class="invoice-wrap">
    <div class="invoice-head">
      <div>
        <h2><?= htmlspecialchars($cafeName) ?></h2>
        <p style="margin:0;color:#6b5a4a;font-size:13.5px;"><?= htmlspecialchars($cafeAddress) ?><br><?= htmlspecialchars($cafePhone) ?></p>
      </div>
      <div class="invoice-meta">
        <p style="margin:0;font-size:18px;font-weight:700;color:var(--espresso);"><?= $isPaid ? 'RECEIPT' : 'BILL' ?></p>
        <p style="margin:0;"><?= $invoiceNo ?></p>
        <p style="margin:0;">Date: <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></p>
        <span class="pill <?= $isPaid ? 'pill-paid' : 'pill-pending' ?> invoice-status"><?= $isPaid ? 'PAID' : 'PAYMENT DUE' ?></span>
      </div>
    </div>

    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:20px;margin-bottom:6px;">
      <div>
        <p style="margin:0;font-weight:700;color:#8a7967;font-size:12px;text-transform:uppercase;">Billed To</p>
        <p style="margin:4px 0 0;"><?= htmlspecialchars($order['customer_name']) ?></p>
        <p style="margin:0;color:#6b5a4a;"><?= htmlspecialchars($order['phone']) ?></p>
        <?php if ($order['email']): ?><p style="margin:0;color:#6b5a4a;"><?= htmlspecialchars($order['email']) ?></p><?php endif; ?>
      </div>
      <div style="text-align:right;">
        <p style="margin:0;font-weight:700;color:#8a7967;font-size:12px;text-transform:uppercase;">Booking Time</p>
        <p style="margin:4px 0 0;"><?= date('d M Y, h:i A', strtotime($order['booking_time'])) ?></p>
        <p style="margin:8px 0 0;font-weight:700;color:#8a7967;font-size:12px;text-transform:uppercase;">Payment Method</p>
        <p style="margin:4px 0 0;"><?= $order['payment_method']==='esewa' ? 'eSewa (Online)' : 'Cash on Arrival' ?></p>
        <?php if ($order['esewa_ref_id']): ?>
          <p style="margin:0;color:#6b5a4a;font-size:13px;">Ref ID: <?= htmlspecialchars($order['esewa_ref_id']) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <table class="invoice-table">
      <thead><tr><th>Item</th><th>Qty</th><th style="text-align:right;">Unit Price</th><th style="text-align:right;">Amount</th></tr></thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td><?= htmlspecialchars($it['item_name']) ?></td>
            <td><?= $it['qty'] ?></td>
            <td style="text-align:right;">Rs. <?= number_format($it['price'],2) ?></td>
            <td style="text-align:right;">Rs. <?= number_format($it['price']*$it['qty'],2) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="invoice-totals">
      <div><span>Subtotal</span><span>Rs. <?= number_format($order['total_amount'],2) ?></span></div>
      <div class="grand"><span>Total</span><span>Rs. <?= number_format($order['total_amount'],2) ?></span></div>
    </div>

    <?php if ($order['note']): ?>
      <div style="margin-top:24px;padding-top:14px;border-top:1px dashed var(--line);font-size:13.5px;color:#6b5a4a;">
        <strong>Note:</strong> <?= htmlspecialchars($order['note']) ?>
      </div>
    <?php endif; ?>

    <p style="text-align:center;margin-top:34px;color:#9a8a78;font-size:13px;">Thank you for visiting <?= htmlspecialchars($cafeName) ?>! ☕</p>
  </div>
</div>
</body>
</html>
