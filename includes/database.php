<?php
require_once 'config.php';

class Database {
    private $connection;
    private static $instance = null;
    
    public function __construct() {
        try {
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // User methods
    public function createUser($phone, $userType, $password) {
        $stmt = $this->connection->prepare(
            "INSERT INTO users (phone, user_type, password_hash) VALUES (?, ?, ?)"
        );
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        return $stmt->execute([$phone, $userType, $passwordHash]);
    }
    
    public function getUserByPhone($phone) {
        $stmt = $this->connection->prepare("SELECT * FROM users WHERE phone = ?");
        $stmt->execute([$phone]);
        return $stmt->fetch();
    }
    
    public function getUserById($id) {
        $stmt = $this->connection->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    // Order methods
    public function placeOrder($customerId, $quantity, $filterPlant, $colony) {
        $stmt = $this->connection->prepare(
            "INSERT INTO orders (customer_id, quantity, filter_plant, colony, status) VALUES (?, ?, ?, ?, 'pending')"
        );
        $result = $stmt->execute([$customerId, $quantity, $filterPlant, $colony]);
        
        if ($result) {
            return $this->connection->lastInsertId();
        }
        return false;
    }
    
    public function getCurrentOrder($customerId) {
        $stmt = $this->connection->prepare(
            "SELECT o.*, u.phone as customer_phone, 
                    dbp.full_name as delivery_boy_name
             FROM orders o 
             LEFT JOIN users u ON o.customer_id = u.id 
             LEFT JOIN delivery_boy_profiles dbp ON o.delivery_boy_id = dbp.user_id 
             WHERE o.customer_id = ? AND o.status IN ('pending', 'accepted')
             ORDER BY o.created_at DESC LIMIT 1"
        );
        $stmt->execute([$customerId]);
        return $stmt->fetch();
    }
    
    // In Database class, update the getAvailableOrders method
public function getAvailableOrders($deliveryBoyColonies = null) {
    $sql = "SELECT o.*, cp.full_name as customer_name, cp.address, u.phone as customer_phone
            FROM orders o 
            JOIN customer_profiles cp ON o.customer_id = cp.user_id
            JOIN users u ON o.customer_id = u.id
            WHERE o.status = 'pending'";
    
    $params = [];
    
    if ($deliveryBoyColonies && !empty($deliveryBoyColonies)) {
        // If colonies is a JSON string, decode it
        if (is_string($deliveryBoyColonies)) {
            $coloniesArray = json_decode($deliveryBoyColonies, true);
        } else {
            $coloniesArray = $deliveryBoyColonies;
        }
        
        if ($coloniesArray && is_array($coloniesArray)) {
            // Create placeholders for each colony
            $placeholders = implode(',', array_fill(0, count($coloniesArray), '?'));
            $sql .= " AND o.colony IN ($placeholders)";
            $params = array_merge($params, $coloniesArray);
        }
    }
    
    $sql .= " ORDER BY o.created_at DESC";
    
    $stmt = $this->connection->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}
    
    public function acceptOrder($orderId, $deliveryBoyId) {
        $stmt = $this->connection->prepare(
            "UPDATE orders SET delivery_boy_id = ?, status = 'accepted', accepted_at = NOW() WHERE id = ? AND status = 'pending'"
        );
        return $stmt->execute([$deliveryBoyId, $orderId]);
    }
    
    public function completeOrder($orderId, $deliveryBoyId) {
        $stmt = $this->connection->prepare(
            "UPDATE orders SET status = 'completed', completed_at = NOW() WHERE id = ? AND delivery_boy_id = ? AND status = 'accepted'"
        );
        return $stmt->execute([$orderId, $deliveryBoyId]);
    }
    
    // Profile methods
    public function createCustomerProfile($userId, $fullName, $address, $colony, $consumption) {
        $stmt = $this->connection->prepare(
            "INSERT INTO customer_profiles (user_id, full_name, address, colony, expected_consumption) VALUES (?, ?, ?, ?, ?)"
        );
        return $stmt->execute([$userId, $fullName, $address, $colony, $consumption]);
    }
    
    public function getCustomerProfile($userId) {
        $stmt = $this->connection->prepare(
            "SELECT * FROM customer_profiles WHERE user_id = ?"
        );
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
    
    public function getDeliveryBoyProfile($userId) {
        $stmt = $this->connection->prepare(
            "SELECT * FROM delivery_boy_profiles WHERE user_id = ?"
        );
        $stmt->execute([$userId]);
        return $stmt->fetch();
    }
    
    // Filter plants methods
    public function getFilterPlants($activeOnly = false) {
        $sql = "SELECT * FROM filter_plants";
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        $sql .= " ORDER BY name";
        
        $stmt = $this->connection->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function addFilterPlant($name, $address, $contactPhone = '', $managerName = '', $coloniesCovered = '[]') {
        $stmt = $this->connection->prepare(
            "INSERT INTO filter_plants (name, address, contact_phone, manager_name, colonies_covered) VALUES (?, ?, ?, ?, ?)"
        );
        return $stmt->execute([$name, $address, $contactPhone, $managerName, $coloniesCovered]);
    }
    
    public function updateFilterPlant($id, $name, $address, $contactPhone = '', $managerName = '', $coloniesCovered = '[]') {
        $stmt = $this->connection->prepare(
            "UPDATE filter_plants SET name = ?, address = ?, contact_phone = ?, manager_name = ?, colonies_covered = ? WHERE id = ?"
        );
        return $stmt->execute([$name, $address, $contactPhone, $managerName, $coloniesCovered, $id]);
    }
    
    public function toggleFilterPlantStatus($plantId) {
        $stmt = $this->connection->prepare("UPDATE filter_plants SET is_active = NOT is_active WHERE id = ?");
        return $stmt->execute([$plantId]);
    }
    
    public function deleteFilterPlant($plantId) {
        $stmt = $this->connection->prepare("DELETE FROM filter_plants WHERE id = ?");
        return $stmt->execute([$plantId]);
    }
    
    public function isPlantUsed($plantId) {
        $plantName = $this->connection->query("SELECT name FROM filter_plants WHERE id = $plantId")->fetch()['name'];
        $stmt = $this->connection->prepare("SELECT COUNT(*) as count FROM delivery_boy_profiles WHERE filter_plant = ?");
        $stmt->execute([$plantName]);
        return $stmt->fetch()['count'] > 0;
    }
    
    // Notifications
    public function createNotification($userId, $orderId, $type, $title, $message) {
        $stmt = $this->connection->prepare(
            "INSERT INTO notifications (user_id, order_id, type, title, message) VALUES (?, ?, ?, ?, ?)"
        );
        return $stmt->execute([$userId, $orderId, $type, $title, $message]);
    }
    
    public function getNotifications($userId, $limit = 10) {
        $stmt = $this->connection->prepare(
            "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?"
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    // Colony methods
    public function getColonies() {
        $stmt = $this->connection->prepare("SELECT * FROM colonies ORDER BY name");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function addColony($name, $description = '') {
        $stmt = $this->connection->prepare("INSERT INTO colonies (name, description) VALUES (?, ?)");
        return $stmt->execute([$name, $description]);
    }
    
    public function deleteColony($id) {
        $stmt = $this->connection->prepare("DELETE FROM colonies WHERE id = ?");
        return $stmt->execute([$id]);
    }
    
    // Admin methods for user management
    public function getAllUsers() {
        $stmt = $this->connection->prepare("
            SELECT u.*, 
                   COALESCE(cp.full_name, dbp.full_name) as full_name,
                   cp.address,
                   cp.colony,
                   dbp.colonies as delivery_colonies
            FROM users u
            LEFT JOIN customer_profiles cp ON u.id = cp.user_id
            LEFT JOIN delivery_boy_profiles dbp ON u.id = dbp.user_id
            ORDER BY u.created_at DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    public function toggleUserStatus($userId) {
        $stmt = $this->connection->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
        return $stmt->execute([$userId]);
    }
    
    public function deleteUser($userId) {
        $stmt = $this->connection->prepare("DELETE FROM users WHERE id = ?");
        return $stmt->execute([$userId]);
    }
}
?>