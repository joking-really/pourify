<?php
/**
 * Verify Pourify Database Setup
 */

echo "🔍 Verifying Pourify Database Setup...\n";

$host = 'localhost';
$username = 'root';
$password = '';
$database = 'pourify_db';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $tables = ['users', 'customer_profiles', 'delivery_boy_profiles', 'filter_plants', 'orders', 'notifications'];
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM $table");
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "✅ $table: $count records\n";
    }
    
    // Test login
    echo "\n🔐 Testing demo accounts...\n";
    $test_users = [
        ['+1234567890', 'customer'],
        ['+1234567891', 'delivery_boy']
    ];
    
    foreach ($test_users as $user) {
        $stmt = $pdo->prepare("SELECT u.*, p.full_name FROM users u 
                              LEFT JOIN customer_profiles p ON u.id = p.user_id 
                              WHERE u.phone = ? AND u.user_type = ?");
        $stmt->execute($user);
        $user_data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user_data) {
            echo "✅ {$user[1]}: {$user_data['full_name']} - Phone: {$user_data['phone']}\n";
        } else {
            echo "❌ {$user[1]}: Not found\n";
        }
    }
    
    echo "\n🎉 Setup verification completed!\n";
    
} catch (PDOException $e) {
    echo "❌ Verification failed: " . $e->getMessage() . "\n";
}
?>