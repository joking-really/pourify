<?php
/**
 * Password Reset Script for Pourify
 * This will reset all demo account passwords to '123456'
 */

require_once 'includes/config.php';
require_once 'includes/database.php';

echo "🔐 Resetting Pourify Passwords...\n";
echo "==================================\n";

$db = Database::getInstance();
$connection = $db->getConnection();

// Password to set for all demo accounts
$newPassword = '123456';
$passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

try {
    // Update passwords for all demo accounts
    $phones = ['+1234567890', '+1234567891', '+1234567892', '+1234567893', '+1234567899'];
    
    $stmt = $connection->prepare("UPDATE users SET password_hash = ? WHERE phone = ?");
    
    $updatedCount = 0;
    foreach ($phones as $phone) {
        $stmt->execute([$passwordHash, $phone]);
        if ($stmt->rowCount() > 0) {
            echo "✅ Updated password for: $phone\n";
            $updatedCount++;
        } else {
            echo "❌ User not found: $phone\n";
        }
    }
    
    echo "\n🎉 Password reset completed!\n";
    echo "Updated $updatedCount accounts.\n\n";
    
    echo "DEMO ACCOUNTS:\n";
    echo "==============\n";
    echo "Admin: +1234567899 / 123456\n";
    echo "Customer 1: +1234567890 / 123456 (John Smith)\n";
    echo "Delivery Boy: +1234567891 / 123456 (Mike Delivery)\n";
    echo "Customer 2: +1234567892 / 123456 (Sarah Johnson)\n";
    echo "Customer 3: +1234567893 / 123456 (Michael Brown)\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>