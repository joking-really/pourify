<?php
require_once 'includes/auth_check.php';

if ($userType === 'customer') {
    header('Location: customer/dashboard.php');
} elseif ($userType === 'delivery_boy') {
    header('Location: delivery/dashboard.php');
} elseif ($userType === 'admin') {
    header('Location: admin/dashboard.php');
} elseif ($userType === 'plant_manager') {
    header('Location: plant_manager/dashboard.php');
}
exit();
?>