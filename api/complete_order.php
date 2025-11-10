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

if ($db->completeOrder($orderId, $userId)) {
    // Create payment record for delivery boy
    $paymentCreated = file_get_contents(BASE_URL . 'api/create_payment.php', false, stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-type: application/x-www-form-urlencoded',
            'content' => http_build_query(['order_id' => $orderId])
        ]
    ]));
    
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
            'order_completed',
            'Order Delivered',
            "Your water delivery has been completed successfully. Thank you for choosing Pourify!"
        );
    }
    
    sendJsonResponse(true, 'Order marked as completed');
} else {
    sendJsonResponse(false, 'Failed to complete order');
}
?>
