<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once '../../includes/config.php';
require_once '../../includes/database.php';
require_once '../../includes/functions.php';

class MobileResponse {
    public static function send($success, $message = '', $data = []) {
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'data' => $data,
            'timestamp' => time()
        ]);
        exit();
    }
    
    public static function error($message, $code = 400) {
        http_response_code($code);
        self::send(false, $message);
    }
    
    public static function success($message = '', $data = []) {
        self::send(true, $message, $data);
    }
}

class AuthMiddleware {
    public static function authenticate() {
        $headers = apache_request_headers();
        $token = '';
        
        // Get token from header
        if (isset($headers['Authorization'])) {
            $token = str_replace('Bearer ', '', $headers['Authorization']);
        } elseif (isset($headers['authorization'])) {
            $token = str_replace('Bearer ', '', $headers['authorization']);
        }
        
        if (empty($token)) {
            MobileResponse::error('Authentication token required', 401);
        }
        
        $db = Database::getInstance();
        $stmt = $db->getConnection()->prepare(
            "SELECT u.* FROM users u 
             JOIN user_tokens t ON u.id = t.user_id 
             WHERE t.token = ? AND t.expires_at > NOW() AND u.is_active = 1"
        );
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            MobileResponse::error('Invalid or expired token', 401);
        }
        
        return $user;
    }
}

// Helper function to get JSON input
function getJsonInput() {
    $input = json_decode(file_get_contents('php://input'), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        MobileResponse::error('Invalid JSON input');
    }
    return $input;
}
?>