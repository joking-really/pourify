<?php
require_once 'database.php';

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Get user type
function getUserType() {
    return $_SESSION['user_type'] ?? null;
}

// Redirect to URL
function redirect($url) {
    header("Location: $url");
    exit();
}

// Sanitize input data
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Format phone number
function formatPhone($phone) {
    return preg_replace('/[^0-9+]/', '', $phone);
}

// Get status badge class
function getStatusBadge($status) {
    $badges = [
        'pending' => 'bg-warning',
        'accepted' => 'bg-info',
        'completed' => 'bg-success',
        'cancelled' => 'bg-danger'
    ];
    
    return $badges[$status] ?? 'bg-secondary';
}

// Send JSON response
function sendJsonResponse($success, $message = '', $data = []) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}

// Validate phone number
function isValidPhone($phone) {
    return preg_match('/^\+?[1-9]\d{1,14}$/', $phone);
}

// Generate random OTP (for future use)
function generateOTP($length = 6) {
    return str_pad(random_int(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}
?>