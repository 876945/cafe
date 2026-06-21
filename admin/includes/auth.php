<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/settings.php';

function require_admin_login(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: /admin/login.php');
        exit;
    }
}

/** Count of new, unseen, paid eSewa orders -> drives the blinking alert */
function count_new_prepaid(PDO $pdo): int {
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM orders
        WHERE payment_method = 'esewa' AND payment_status = 'paid' AND admin_seen = 0
    ");
    return (int)$stmt->fetchColumn();
}
