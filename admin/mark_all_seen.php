<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_login();

$pdo->exec("UPDATE orders SET admin_seen = 1 WHERE payment_method = 'esewa' AND payment_status = 'paid' AND admin_seen = 0");

header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '/admin/dashboard.php'));
exit;
