<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/settings.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /book.php');
    exit;
}

$name    = trim($_POST['customer_name'] ?? '');
$phone   = trim($_POST['phone'] ?? '');
$email   = trim($_POST['email'] ?? '');
$time    = trim($_POST['booking_time'] ?? '');
$note    = trim($_POST['note'] ?? '');
$method  = $_POST['payment_method'] ?? '';
$cartRaw = $_POST['cart_data'] ?? '[]';

$cart = json_decode($cartRaw, true);

$errors = [];
if ($name === '') $errors[] = 'Name is required.';
if ($phone === '') $errors[] = 'Phone is required.';
if ($time === '') $errors[] = 'Booking time is required.';
if (!in_array($method, ['esewa', 'cash'], true)) $errors[] = 'Please choose a payment method.';
if (!is_array($cart) || count($cart) === 0) $errors[] = 'Your cart is empty.';

if ($errors) {
    $pageTitle = 'Booking error';
    require __DIR__ . '/includes/header.php';
    echo '<div class="container section"><div class="alert alert-error"><strong>Please fix the following:</strong><ul>';
    foreach ($errors as $e) echo '<li>' . htmlspecialchars($e) . '</li>';
    echo '</ul><a href="/book.php" class="btn btn-outline" style="margin-top:10px;">← Back to booking</a></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Recalculate total server-side from trusted menu prices (don't trust client price blindly)
$total = 0;
$validatedItems = [];
$stmt = $pdo->prepare("SELECT id, name, price, is_available FROM menu_items WHERE id = ?");
foreach ($cart as $line) {
    $id  = (int)($line['id'] ?? 0);
    $qty = max(1, (int)($line['qty'] ?? 1));
    $stmt->execute([$id]);
    $mi = $stmt->fetch();
    if (!$mi || !$mi['is_available']) continue;
    $lineTotal = $mi['price'] * $qty;
    $total += $lineTotal;
    $validatedItems[] = ['name' => $mi['name'], 'price' => $mi['price'], 'qty' => $qty];
}

if ($total <= 0 || empty($validatedItems)) {
    header('Location: /book.php');
    exit;
}

try {
    $bookingDateTime = date('Y-m-d H:i:s', strtotime($time));

    $pdo->beginTransaction();
    $stmt = $pdo->prepare("
        INSERT INTO orders (customer_name, phone, email, booking_time, note, payment_method, payment_status, total_amount, admin_seen)
        VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, 1)
    ");
    $stmt->execute([$name, $phone, $email, $bookingDateTime, $note, $method, $total]);
    $orderId = $pdo->lastInsertId();

    $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, item_name, price, qty) VALUES (?, ?, ?, ?)");
    foreach ($validatedItems as $vi) {
        $itemStmt->execute([$orderId, $vi['name'], $vi['price'], $vi['qty']]);
    }
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    die('Could not save your order: ' . htmlspecialchars($e->getMessage()));
}

if ($method === 'esewa') {
    header('Location: /esewa/initiate.php?order_id=' . $orderId);
    exit;
} else {
    header('Location: /confirmation.php?order_id=' . $orderId);
    exit;
}
