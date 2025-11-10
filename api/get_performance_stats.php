<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || getUserType() !== 'delivery_boy') {
    sendJsonResponse(false, 'Unauthorized access');
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];

// Today's orders
$stmt = $db->getConnection()->prepare(
    "SELECT COUNT(*) as count FROM orders WHERE delivery_boy_id = ? AND DATE(created_at) = CURDATE()"
);
$stmt->execute([$userId]);
$todayOrders = $stmt->fetch()['count'];

// Completed orders
$stmt = $db->getConnection()->prepare(
    "SELECT COUNT(*) as count FROM orders WHERE delivery_boy_id = ? AND status = 'completed'"
);
$stmt->execute([$userId]);
$completedOrders = $stmt->fetch()['count'];

// Pending orders
$stmt = $db->getConnection()->prepare(
    "SELECT COUNT(*) as count FROM orders WHERE delivery_boy_id = ? AND status = 'accepted'"
);
$stmt->execute([$userId]);
$pendingOrders = $stmt->fetch()['count'];

// Total earnings (10 PKR per bottle)
$stmt = $db->getConnection()->prepare(
    "SELECT SUM(quantity) as total_bottles FROM orders WHERE delivery_boy_id = ? AND status = 'completed'"
);
$stmt->execute([$userId]);
$totalBottles = $stmt->fetch()['total_bottles'] ?? 0;
$totalEarnings = $totalBottles * 10;

sendJsonResponse(true, '', [
    'today_orders' => $todayOrders,
    'completed_orders' => $completedOrders,
    'pending_orders' => $pendingOrders,
    'total_earnings' => $totalEarnings
]);
?>