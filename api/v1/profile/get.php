<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = AuthMiddleware::authenticate();
    $db = Database::getInstance();
    
    $profile = [];
    $userType = $user['user_type'];
    
    switch ($userType) {
        case 'customer':
            $profile = $db->getCustomerProfile($user['id']);
            break;
            
        case 'delivery_boy':
            $profile = $db->getDeliveryBoyProfile($user['id']);
            if ($profile && $profile['colonies']) {
                $profile['colonies'] = json_decode($profile['colonies'], true);
            }
            break;
            
        case 'plant_manager':
            $profile = $db->getConnection()->query(
                "SELECT * FROM filter_plants WHERE plant_manager_id = {$user['id']}"
            )->fetch();
            if ($profile && $profile['colonies_covered']) {
                $profile['colonies_covered'] = json_decode($profile['colonies_covered'], true);
            }
            break;
    }
    
    MobileResponse::success('Profile retrieved successfully', [
        'user' => [
            'id' => $user['id'],
            'phone' => $user['phone'],
            'user_type' => $user['user_type']
        ],
        'profile' => $profile
    ]);
} else {
    MobileResponse::error('Method not allowed', 405);
}
?>