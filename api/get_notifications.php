<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    sendJsonResponse(false, 'Unauthorized access');
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];
$notifications = $db->getNotifications($userId, 10);

sendJsonResponse(true, '', ['notifications' => $notifications]);
?>