<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/esewa_helper.php';

$orderId = (int)($_GET['order_id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    die('Order not found.');
}
if ($order['payment_status'] === 'paid') {
    header('Location: /confirmation.php?order_id=' . $orderId);
    exit;
}

// Unique transaction id per attempt (eSewa requires uniqueness)
$transactionUuid = 'ORD' . $orderId . '-' . time();

$pdo->prepare("UPDATE orders SET esewa_transaction_uuid = ? WHERE id = ?")
    ->execute([$transactionUuid, $orderId]);

$scheme   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'];
$successUrl = $scheme . '://' . $host . '/esewa/success.php';
$failureUrl = $scheme . '://' . $host . '/esewa/failure.php?order_id=' . $orderId;

$fields = esewa_build_payment_fields($pdo, (float)$order['total_amount'], $transactionUuid, $successUrl, $failureUrl);
$mode = get_setting($pdo, 'esewa_mode', 'sandbox');
$actionUrl = esewa_base_url($mode);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Redirecting to eSewa…</title>
<link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-card" style="text-align:center;">
    <h2>Redirecting to eSewa</h2>
    <p style="color:#6b5a4a;">Please wait, you're being taken to the secure eSewa payment page…</p>
    <form id="esewaForm" action="<?= htmlspecialchars($actionUrl) ?>" method="POST">
      <?php foreach ($fields as $key => $val): ?>
        <input type="hidden" name="<?= htmlspecialchars($key) ?>" value="<?= htmlspecialchars($val) ?>">
      <?php endforeach; ?>
    </form>
    <noscript><button form="esewaForm" class="btn btn-primary">Continue to eSewa</button></noscript>
  </div>
</div>
<script>document.getElementById('esewaForm').submit();</script>
</body>
</html>
