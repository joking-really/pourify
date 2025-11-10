<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Invalid request method');
}

$orderId = intval($_POST['order_id'] ?? 0);

if ($orderId <= 0) {
    sendJsonResponse(false, 'Invalid order ID');
}

$db = Database::getInstance();

// Get order details
$order = $db->getConnection()->query(
    "SELECT o.*, d.payment_rate, d.user_id as delivery_boy_id 
     FROM orders o 
     JOIN delivery_boy_profiles d ON o.delivery_boy_id = d.user_id 
     WHERE o.id = $orderId"
)->fetch();

if (!$order) {
    sendJsonResponse(false, 'Order not found');
}

// Check if payment already exists
$existingPayment = $db->getConnection()->query(
    "SELECT id FROM delivery_boy_payments WHERE order_id = $orderId"
)->fetch();

if ($existingPayment) {
    sendJsonResponse(false, 'Payment already exists for this order');
}

// Create payment record
$stmt = $db->getConnection()->prepare(
    "INSERT INTO delivery_boy_payments (delivery_boy_id, order_id, amount) VALUES (?, ?, ?)"
);

if ($stmt->execute([$order['delivery_boy_id'], $orderId, $order['payment_rate']])) {
    sendJsonResponse(true, 'Payment record created successfully');
} else {
    sendJsonResponse(false, 'Failed to create payment record');
}
?>