<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/esewa_helper.php';

$cafeName = get_setting($pdo, 'cafe_name', 'Brew & Bite Cafe');
$pageTitle = 'Payment Result — ' . $cafeName;

$rawData = $_GET['data'] ?? '';
$decoded = $rawData ? json_decode(base64_decode($rawData), true) : null;

$order = null;
$verified = false;
$errorMsg = '';

if (is_array($decoded) && !empty($decoded['transaction_uuid'])) {
    $uuid = $decoded['transaction_uuid'];

    $stmt = $pdo->prepare("SELECT * FROM orders WHERE esewa_transaction_uuid = ?");
    $stmt->execute([$uuid]);
    $order = $stmt->fetch();

    if ($order) {
        // Re-verify directly with eSewa's status API (don't trust the redirect payload alone)
        $status = esewa_verify_status($pdo, (float)$order['total_amount'], $uuid);

        if ($status && isset($status['status']) && $status['status'] === 'COMPLETE') {
            $verified = true;
            $refId = $status['ref_id'] ?? ($decoded['transaction_code'] ?? null);

            if ($order['payment_status'] !== 'paid') {
                $pdo->prepare("
                    UPDATE orders
                    SET payment_status = 'paid', order_status = 'confirmed',
                        esewa_ref_id = ?, admin_seen = 0
                    WHERE id = ?
                ")->execute([$refId, $order['id']]);
            }
        } else {
            $errorMsg = 'Payment could not be verified with eSewa. If money was deducted, please contact us with your name and phone number.';
        }
    } else {
        $errorMsg = 'We could not find a matching order for this payment.';
    }
} else {
    $errorMsg = 'Invalid payment response received.';
}

require __DIR__ . '/../includes/header.php';
?>
<section class="section" style="padding-top:60px;">
  <div class="container" style="max-width:560px;">
    <?php if ($verified && $order): ?>
      <div class="card" style="text-align:center;">
        <div style="font-size:50px;">✅</div>
        <h2>Payment Successful!</h2>
        <p style="color:#6b5a4a;">Your table is booked and your order is confirmed. We'll have it ready at your selected time.</p>
        <div class="cart-line"><span>Order #</span><span><?= htmlspecialchars($order['id']) ?></span></div>
        <div class="cart-line"><span>Amount Paid</span><span><?= format_npr($order['total_amount']) ?></span></div>
        <div class="cart-line"><span>Reference ID</span><span><?= htmlspecialchars($order['esewa_ref_id'] ?? '-') ?></span></div>
        <a href="/index.php" class="btn btn-primary" style="margin-top:18px;">Back to Home</a>
      </div>
    <?php else: ?>
      <div class="card" style="text-align:center;">
        <div style="font-size:50px;">⚠️</div>
        <h2>Payment Could Not Be Verified</h2>
        <p style="color:#6b5a4a;"><?= htmlspecialchars($errorMsg) ?></p>
        <a href="/book.php" class="btn btn-outline" style="margin-top:18px;">Try Again</a>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
