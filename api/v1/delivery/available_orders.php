<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = AuthMiddleware::authenticate();
    
    if ($user['user_type'] !== 'delivery_boy') {
        MobileResponse::error('Only delivery boys can access this endpoint');
    }
    
    $db = Database::getInstance();
    
    // Get delivery boy's colonies
    $profile = $db->getDeliveryBoyProfile($user['id']);
    $colonies = [];
    if ($profile && $profile['colonies']) {
        $colonies = json_decode($profile['colonies'], true);
    }
    
    // Get available orders
    $availableOrders = $db->getAvailableOrders($colonies);
    
    // Get current active orders
    $activeOrders = $db->getConnection()->query(
        "SELECT o.*, c.full_name as customer_name, c.address, u.phone as customer_phone
         FROM orders o 
         JOIN customer_profiles c ON o.customer_id = c.user_id
         JOIN users u ON o.customer_id = u.id
         WHERE o.delivery_boy_id = {$user['id']} AND o.status = 'accepted'
         ORDER BY o.created_at DESC"
    )->fetchAll();
    
    MobileResponse::success('Data retrieved successfully', [
        'available_orders' => $availableOrders,
        'active_orders' => $activeOrders,
        'colonies' => $colonies
    ]);
} else {
    MobileResponse::error('Method not allowed', 405);
}
?>