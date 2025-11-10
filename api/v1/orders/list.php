<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = AuthMiddleware::authenticate();
    $db = Database::getInstance();
    
    $userId = $user['id'];
    $userType = $user['user_type'];
    
    switch ($userType) {
        case 'customer':
            $orders = $db->getConnection()->query(
                "SELECT o.*, 
                        d.full_name as delivery_boy_name,
                        d.phone as delivery_boy_phone
                 FROM orders o 
                 LEFT JOIN delivery_boy_profiles d ON o.delivery_boy_id = d.user_id 
                 WHERE o.customer_id = $userId 
                 ORDER BY o.created_at DESC"
            )->fetchAll();
            break;
            
        case 'delivery_boy':
            $orders = $db->getConnection()->query(
                "SELECT o.*, 
                        c.full_name as customer_name,
                        c.address,
                        c.phone as customer_phone,
                        u.phone as customer_phone
                 FROM orders o 
                 JOIN customer_profiles c ON o.customer_id = c.user_id
                 JOIN users u ON o.customer_id = u.id
                 WHERE o.delivery_boy_id = $userId 
                 ORDER BY o.created_at DESC"
            )->fetchAll();
            break;
            
        case 'plant_manager':
            $assignedPlant = $db->getConnection()->query(
                "SELECT name FROM filter_plants WHERE plant_manager_id = $userId"
            )->fetch();
            
            if ($assignedPlant) {
                $orders = $db->getConnection()->query(
                    "SELECT o.*, 
                            c.full_name as customer_name,
                            d.full_name as delivery_boy_name
                     FROM orders o 
                     LEFT JOIN customer_profiles c ON o.customer_id = c.user_id
                     LEFT JOIN delivery_boy_profiles d ON o.delivery_boy_id = d.user_id
                     WHERE o.filter_plant = '{$assignedPlant['name']}'
                     ORDER BY o.created_at DESC"
                )->fetchAll();
            } else {
                $orders = [];
            }
            break;
            
        default:
            $orders = [];
    }
    
    MobileResponse::success('Orders retrieved successfully', ['orders' => $orders]);
} else {
    MobileResponse::error('Method not allowed', 405);
}
?>