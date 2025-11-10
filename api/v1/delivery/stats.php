<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = AuthMiddleware::authenticate();
    
    if ($user['user_type'] !== 'delivery_boy') {
        MobileResponse::error('Only delivery boys can access this endpoint');
    }
    
    $db = Database::getInstance();
    $userId = $user['id'];
    
    // Today's stats
    $today = date('Y-m-d');
    $todayOrders = $db->getConnection()->query(
        "SELECT COUNT(*) as count FROM orders WHERE delivery_boy_id = $userId AND DATE(created_at) = '$today'"
    )->fetch()['count'];
    
    // Completed orders
    $completedOrders = $db->getConnection()->query(
        "SELECT COUNT(*) as count FROM orders WHERE delivery_boy_id = $userId AND status = 'completed'"
    )->fetch()['count'];
    
    // Pending orders
    $pendingOrders = $db->getConnection()->query(
        "SELECT COUNT(*) as count FROM orders WHERE delivery_boy_id = $userId AND status = 'accepted'"
    )->fetch()['count'];
    
    // Payment stats
    $paymentStats = $db->getConnection()->query(
        "SELECT 
            SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid,
            SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending,
            COUNT(*) as total_payments
         FROM delivery_boy_payments 
         WHERE delivery_boy_id = $userId"
    )->fetch();
    
    MobileResponse::success('Stats retrieved successfully', [
        'today_orders' => $todayOrders,
        'completed_orders' => $completedOrders,
        'pending_orders' => $pendingOrders,
        'payment_stats' => $paymentStats
    ]);
} else {
    MobileResponse::error('Method not allowed', 405);
}
?>