<?php
/**
 * Web-Based Password Reset for Pourify
 * Visit: http://localhost/pourify-app/web_reset.php
 */

echo "<!DOCTYPE html>
<html>
<head>
    <title>Pourify Password Reset</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 50px 0; }
        .container { max-width: 800px; }
        .card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class='container'>
        <div class='card'>
            <div class='card-header bg-primary text-white text-center'>
                <h2>🔐 Pourify Password Reset</h2>
            </div>
            <div class='card-body p-4'>
                <pre>";

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'pourify_db';

try {
    // Create connection
    $pdo = new PDO("mysql:host=$host;dbname=$database", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "📦 Connected to database successfully!\n\n";
    
    // Password to set for all demo accounts
    $newPassword = '123456';
    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    
    // Update passwords for all demo accounts
    $phones = ['+1234567890', '+1234567891', '+1234567892', '+1234567893', '+1234567899'];
    
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE phone = ?");
    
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
    
} catch (PDOException $e) {
    echo "❌ Database Error: " . $e->getMessage() . "\n";
    
    // Try to create database if it doesn't exist
    if ($e->getCode() == 1049) {
        echo "\n⚠️  Database not found. Trying to create it...\n";
        try {
            $pdo = new PDO("mysql:host=$host", $username, $password);
            $pdo->exec("CREATE DATABASE $database");
            $pdo->exec("USE $database");
            echo "✅ Database created successfully!\n";
            echo "🔧 Please run the setup again or import the SQL file.\n";
        } catch (PDOException $e2) {
            echo "❌ Could not create database: " . $e2->getMessage() . "\n";
        }
    }
}

echo "                </pre>
                
                <div class='alert alert-success'>
                    <h4>DEMO ACCOUNTS:</h4>
                    <strong>Admin:</strong> +1234567899 / 123456<br>
                    <strong>Customer 1:</strong> +1234567890 / 123456 (John Smith)<br>
                    <strong>Delivery Boy:</strong> +1234567891 / 123456 (Mike Delivery)<br>
                    <strong>Customer 2:</strong> +1234567892 / 123456 (Sarah Johnson)<br>
                    <strong>Customer 3:</strong> +1234567893 / 123456 (Michael Brown)
                </div>
                
                <div class='text-center'>
                    <a href='auth/login.php' class='btn btn-primary btn-lg'>Go to Login Page</a>
                    <a href='admin/dashboard.php' class='btn btn-success btn-lg'>Go to Admin Dashboard</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>";
?>