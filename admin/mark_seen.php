<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$orderId = (int)($_POST['order_id'] ?? $_GET['order_id'] ?? 0);
if ($orderId > 0) {
    $pdo->prepare("UPDATE orders SET admin_seen = 1 WHERE id = ?")->execute([$orderId]);
}

if (!empty($_POST['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'count' => count_new_prepaid($pdo)]);
    exit;
}

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/admin/dashboard.php'));
exit;
