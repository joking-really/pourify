<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || getUserType() !== 'delivery_boy') {
    sendJsonResponse(false, 'Unauthorized access');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Invalid request method');
}

$orderId = intval($_POST['order_id'] ?? 0);

if ($orderId <= 0) {
    sendJsonResponse(false, 'Invalid order ID');
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];

// Check if delivery boy is available
$profile = $db->getDeliveryBoyProfile($userId);
if (!$profile || !$profile['is_available']) {
    sendJsonResponse(false, 'You are not available for deliveries');
}

if ($db->acceptOrder($orderId, $userId)) {
    // Get order details for notification
    $stmt = $db->getConnection()->prepare(
        "SELECT customer_id FROM orders WHERE id = ?"
    );
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    
    if ($order) {
        // Create notification for customer
        $db->createNotification(
            $order['customer_id'],
            $orderId,
            'order_accepted',
            'Order Accepted',
            "Your order has been accepted by a delivery boy and is on its way!"
        );
    }
    
    sendJsonResponse(true, 'Order accepted successfully');
} else {
    sendJsonResponse(false, 'Failed to accept order. It may have been taken by someone else.');
}
?>
