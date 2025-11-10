<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = AuthMiddleware::authenticate();
    
    if ($user['user_type'] !== 'customer') {
        MobileResponse::error('Only customers can place orders');
    }
    
    $input = getJsonInput();
    $quantity = intval($input['quantity'] ?? 0);
    $filterPlant = sanitizeInput($input['filter_plant'] ?? 'any');
    
    if ($quantity <= 0) {
        MobileResponse::error('Invalid quantity');
    }
    
    $db = Database::getInstance();
    $customerProfile = $db->getCustomerProfile($user['id']);
    
    if (!$customerProfile) {
        MobileResponse::error('Customer profile not found');
    }
    
    $orderId = $db->placeOrder($user['id'], $quantity, $filterPlant, $customerProfile['colony']);
    
    if ($orderId) {
        // Create notification
        $db->createNotification(
            $user['id'], 
            $orderId, 
            'order_placed', 
            'Order Placed Successfully', 
            "Your order for $quantity bottles has been placed and is pending acceptance."
        );
        
        MobileResponse::success('Order placed successfully', ['order_id' => $orderId]);
    } else {
        MobileResponse::error('Failed to place order');
    }
} else {
    MobileResponse::error('Method not allowed', 405);
}
?>