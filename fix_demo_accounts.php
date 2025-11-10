<?php
require_once 'includes/config.php';
require_once 'includes/database.php';

echo "Fixing demo accounts...\n";

$db = Database::getInstance();
$connection = $db->getConnection();

// Update passwords for demo accounts (password: 123456)
$passwordHash = password_hash('123456', PASSWORD_DEFAULT);

try {
    // Update customer account
    $stmt = $connection->prepare("UPDATE users SET password_hash = ? WHERE phone = ?");
    $stmt->execute([$passwordHash, '+1234567890']);
    echo "Updated customer account password\n";
    
    // Update delivery boy account
    $stmt->execute([$passwordHash, '+1234567891']);
    echo "Updated delivery boy account password\n";
    
    // Update second customer account
    $stmt->execute([$passwordHash, '+1234567892']);
    echo "Updated second customer account password\n";
    
    echo "Demo accounts fixed successfully!\n";
    echo "You can now login with:\n";
    echo "Customer: +1234567890 / 123456\n";
    echo "Delivery: +1234567891 / 123456\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>