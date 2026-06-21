<?php
require_once __DIR__ . '/includes/auth.php';
require_admin_login();
header('Content-Type: application/json');
echo json_encode(['count' => count_new_prepaid($pdo)]);
