<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput();
    
    $phone = sanitizeInput($input['phone'] ?? '');
    $password = $input['password'] ?? '';
    $pushToken = $input['push_token'] ?? ''; // For mobile notifications
    
    if (empty($phone) || empty($password)) {
        MobileResponse::error('Phone and password are required');
    }
    
    $db = Database::getInstance();
    $user = $db->getUserByPhone($phone);
    
    if ($user && password_verify($password, $user['password_hash']) && $user['is_active']) {
        // Generate API token
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        // Store token in database
        $stmt = $db->getConnection()->prepare(
            "INSERT INTO user_tokens (user_id, token, expires_at) VALUES (?, ?, ?)"
        );
        $stmt->execute([$user['id'], $token, $expires]);
        
        // Update push token if provided
        if (!empty($pushToken)) {
            $stmt = $db->getConnection()->prepare(
                "UPDATE users SET push_token = ? WHERE id = ?"
            );
            $stmt->execute([$pushToken, $user['id']]);
        }
        
        // Get user profile based on type
        $profile = [];
        if ($user['user_type'] === 'customer') {
            $profile = $db->getCustomerProfile($user['id']);
        } elseif ($user['user_type'] === 'delivery_boy') {
            $profile = $db->getDeliveryBoyProfile($user['id']);
        } elseif ($user['user_type'] === 'plant_manager') {
            $assignedPlant = $db->getConnection()->query(
                "SELECT * FROM filter_plants WHERE plant_manager_id = {$user['id']}"
            )->fetch();
            $profile = $assignedPlant ?: [];
        }
        
        MobileResponse::success('Login successful', [
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'phone' => $user['phone'],
                'user_type' => $user['user_type'],
                'is_active' => $user['is_active'],
                'profile' => $profile
            ]
        ]);
    } else {
        MobileResponse::error('Invalid phone number or password');
    }
} else {
    MobileResponse::error('Method not allowed', 405);
}
?>