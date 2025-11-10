<?php
require_once 'functions.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$currentPage = basename($_SERVER['PHP_SELF']);
$userType = getUserType();

// Role-based access control
if (strpos($_SERVER['REQUEST_URI'], '/customer/') !== false && $userType !== 'customer') {
    redirect('../index.php');
}

if (strpos($_SERVER['REQUEST_URI'], '/delivery/') !== false && $userType !== 'delivery_boy') {
    redirect('../index.php');
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];

// Load user profile based on type
if ($userType === 'customer') {
    $userProfile = $db->getCustomerProfile($userId);
} else {
    $userProfile = $db->getDeliveryBoyProfile($userId);
}
?>