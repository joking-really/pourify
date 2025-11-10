<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || getUserType() !== 'customer') {
    sendJsonResponse(false, 'Unauthorized access');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Invalid request method');
}

$quantity = intval($_POST['quantity'] ?? 0);
$filterPlant = sanitizeInput($_POST['filter_plant'] ?? '');

if ($quantity <= 0 || empty($filterPlant)) {
    sendJsonResponse(false, 'Invalid order details');
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];
$userProfile = $db->getCustomerProfile($userId);

if (!$userProfile) {
    sendJsonResponse(false, 'Profile not found');
}

$orderId = $db->placeOrder($userId, $quantity, $filterPlant, $userProfile['colony']);

if ($orderId) {
    // Create notification
    $db->createNotification(
        $userId, 
        $orderId, 
        'order_placed', 
        'Order Placed Successfully', 
        "Your order for $quantity bottles has been placed and is pending acceptance."
    );
    
    sendJsonResponse(true, 'Order placed successfully', ['order_id' => $orderId]);
} else {
    sendJsonResponse(false, 'Failed to place order');
}
?>
