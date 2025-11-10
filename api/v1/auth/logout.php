<?php
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = AuthMiddleware::authenticate();
    $input = getJsonInput();
    $token = $input['token'] ?? '';
    
    $db = Database::getInstance();
    
    if (!empty($token)) {
        // Delete specific token
        $stmt = $db->getConnection()->prepare(
            "DELETE FROM user_tokens WHERE token = ? AND user_id = ?"
        );
        $stmt->execute([$token, $user['id']]);
    } else {
        // Delete all tokens for user
        $stmt = $db->getConnection()->prepare(
            "DELETE FROM user_tokens WHERE user_id = ?"
        );
        $stmt->execute([$user['id']]);
    }
    
    // Clear push token
    $stmt = $db->getConnection()->prepare(
        "UPDATE users SET push_token = NULL WHERE id = ?"
    );
    $stmt->execute([$user['id']]);
    
    MobileResponse::success('Logged out successfully');
} else {
    MobileResponse::error('Method not allowed', 405);
}
?>