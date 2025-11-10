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
$currentOrder = $db->getCurrentOrder($userId);

sendJsonResponse(true, '', ['order' => $currentOrder]);
?>