<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$orderId = (int)($_POST['order_id'] ?? 0);
$action  = $_POST['action'] ?? '';

if ($orderId > 0) {
    if ($action === 'confirm_cash') {
        // Cash orders require admin to manually confirm the payment was received.
        $pdo->prepare("UPDATE orders SET payment_status = 'paid', order_status = 'confirmed' WHERE id = ? AND payment_method = 'cash'")
            ->execute([$orderId]);
    } elseif ($action === 'complete') {
        $pdo->prepare("UPDATE orders SET order_status = 'completed' WHERE id = ?")->execute([$orderId]);
    } elseif ($action === 'cancel') {
        $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = ?")->execute([$orderId]);
    }
}
header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/admin/orders.php'));
exit;
