<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn() || getUserType() !== 'customer') {
    sendJsonResponse(false, 'Unauthorized access');
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];

$stmt = $db->getConnection()->prepare(
    "SELECT * FROM orders WHERE customer_id = ? ORDER BY created_at DESC LIMIT 10"
);
$stmt->execute([$userId]);
$orders = $stmt->fetchAll();

sendJsonResponse(true, '', ['orders' => $orders]);
?>