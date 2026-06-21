<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$orderId = (int)($_POST['order_id'] ?? $_GET['order_id'] ?? 0);
if ($orderId > 0) {
    $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$orderId]);
}
header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/admin/orders.php'));
exit;
