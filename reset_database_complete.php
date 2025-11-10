<?php
/**
 * Complete Database Reset for Pourify
 * This will recreate the entire database with proper demo data
 */

echo "🔄 Complete Pourify Database Reset\n";
echo "===================================\n";

// Database configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'pourify_db';

try {
    // Create connection
    $pdo = new PDO("mysql:host=$host", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Drop and recreate database
    echo "📦 Recreating database...\n";
    $pdo->exec("DROP DATABASE IF EXISTS $database");
    $pdo->exec("CREATE DATABASE $database CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE $database");
    
    // Read and execute the corrected SQL file
    echo "🔧 Creating tables and data...\n";
    $sql = file_get_contents('aquadrop_db_corrected.sql');
    
    if (!$sql) {
reset_database_complete        throw new Exception("Could not read SQL file");
    }
    
    // Split SQL statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement) && !preg_match('/^--/', $statement)) {
            $pdo->exec($statement);
        }
    }
    
    echo "✅ Database reset completed successfully!\n\n";
    
    // Display demo credentials
    echo "DEMO LOGIN CREDENTIALS:\n";
    echo "=======================\n";
    echo "ADMIN:\n";
    echo "Phone: +1234567899, Password: 123456\n\n";
    echo "CUSTOMERS:\n";
    echo "Phone: +1234567890, Password: 123456 (John Smith)\n";
    echo "Phone: +1234567892, Password: 123456 (Sarah Johnson)\n";
    echo "Phone: +1234567893, Password: 123456 (Michael Brown)\n\n";
    echo "DELIVERY BOY:\n";
    echo "Phone: +1234567891, Password: 123456 (Mike Delivery)\n\n";
    echo "You can now access the application at: http://localhost/pourify-app/\n";
    
} catch (PDOException $e) {
    echo "❌ Database Error: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>