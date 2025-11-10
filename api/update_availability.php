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

// Get delivery boy's colonies
$profile = $db->getDeliveryBoyProfile($userId);
$colonies = [];
if ($profile && $profile['colonies']) {
    $colonies = json_decode($profile['colonies'], true);
}

// Get available orders from all assigned colonies
$availableOrders = $db->getAvailableOrders($colonies);

sendJsonResponse(true, '', ['orders' => $availableOrders]);
?>