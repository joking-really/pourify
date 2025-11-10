<?php
require_once '../includes/auth_check.php';

if (getUserType() !== 'admin') {
    redirect('../index.php');
}

$db = Database::getInstance();
$colonies = $db->getConnection()->query("SELECT * FROM colonies ORDER BY name")->fetchAll();
$filterPlants = $db->getFilterPlants();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = sanitizeInput($_POST['phone']);
    $userType = sanitizeInput($_POST['user_type']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $fullName = sanitizeInput($_POST['full_name']);
    
    // Common validation
    if (empty($phone) || empty($userType) || empty($password) || empty($fullName)) {
        $error = 'All fields are required';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        // Check if phone already exists
        $existingUser = $db->getUserByPhone($phone);
        if ($existingUser) {
            $error = 'Phone number already registered';
        } else {
            // Create user
            if ($db->createUser($phone, $userType, $password)) {
                $userId = $db->getConnection()->lastInsertId();
                
                // Create profile based on user type
                if ($userType === 'customer') {
                    $address = sanitizeInput($_POST['address']);
                    $colony = sanitizeInput($_POST['colony']);
                    $consumption = sanitizeInput($_POST['expected_consumption']);
                    
                    if ($db->createCustomerProfile($userId, $fullName, $address, $colony, $consumption)) {
                        $success = "Customer '$fullName' created successfully!";
                    } else {
                        $error = 'Failed to create customer profile';
                    }
                    
                } elseif ($userType === 'delivery_boy') {
                    $selectedColonies = $_POST['colonies'] ?? [];
                    $filterPlant = sanitizeInput($_POST['filter_plant']);
                    $capacity = intval($_POST['capacity']);
                    
                    if (!empty($selectedColonies)) {
                        $coloniesJson = json_encode($selectedColonies);
                        $stmt = $db->getConnection()->prepare(
                            "INSERT INTO delivery_boy_profiles (user_id, full_name, colonies, filter_plant, capacity) VALUES (?, ?, ?, ?, ?)"
                        );
                        if ($stmt->execute([$userId, $fullName, $coloniesJson, $filterPlant, $capacity])) {
                            $success = "Delivery boy '$fullName' created successfully!";
                        } else {
                            $error = 'Failed to create delivery boy profile';
                        }
                    } else {
                        $error = 'Please select at least one colony';
                    }
                    
                } elseif ($userType === 'plant_manager') {
                    $assignedPlant = intval($_POST['assigned_plant'] ?? 0);
                    
                    if ($assignedPlant > 0) {
                        // Assign plant manager to the filter plant
                        $stmt = $db->getConnection()->prepare(
                            "UPDATE filter_plants SET plant_manager_id = ? WHERE id = ?"
                        );
                        if ($stmt->execute([$userId, $assignedPlant])) {
                            $success = "Plant manager '$fullName' created and assigned successfully!";
                        } else {
                            $error = 'Failed to assign plant manager to filter plant';
                        }
                    } else {
                        $success = "Plant manager '$fullName' created successfully! (No plant assigned)";
                    }
                    
                } else {
                    $success = "User '$fullName' created successfully!";
                }
            } else {
                $error = 'Failed to create user';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create User - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .user-type-section {
            display: none;
        }
        .user-type-section.active {
            display: block;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-tint"></i> <?php echo APP_NAME; ?> - Admin
            </a>
            <div class="navbar-nav ms-auto">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <a href="manage_users.php" class="btn btn-info btn-sm me-2">
                    <i class="fas fa-users"></i> Manage Users
                </a>
                <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user-plus"></i> Create New User
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <!-- Basic Information -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?php echo $_POST['phone'] ?? ''; ?>" required 
                                               placeholder="+1234567890">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="user_type" class="form-label">User Type</label>
                                        <select class="form-select" id="user_type" name="user_type" required onchange="toggleUserTypeSections()">
                                            <option value="">Select Type</option>
                                            <option value="customer" <?php echo ($_POST['user_type'] ?? '') === 'customer' ? 'selected' : ''; ?>>Customer</option>
                                            <option value="delivery_boy" <?php echo ($_POST['user_type'] ?? '') === 'delivery_boy' ? 'selected' : ''; ?>>Delivery Boy</option>
                                            <option value="plant_manager" <?php echo ($_POST['user_type'] ?? '') === 'plant_manager' ? 'selected' : ''; ?>>Plant Manager</option>
                                            <option value="admin" <?php echo ($_POST['user_type'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="full_name" class="form-label">Full Name</label>
                                        <input type="text" class="form-control" id="full_name" name="full_name" 
                                               value="<?php echo $_POST['full_name'] ?? ''; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password</label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">Confirm Password</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                </div>
                            </div>

                            <!-- Customer Specific Fields -->
                            <div id="customerSection" class="user-type-section">
                                <hr>
                                <h6>Customer Information</h6>
                                <div class="row">
                                    <div class="col-12">
                                        <div class="mb-3">
                                            <label for="address" class="form-label">Address</label>
                                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo $_POST['address'] ?? ''; ?></textarea>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="colony" class="form-label">Colony</label>
                                            <select class="form-select" id="colony" name="colony">
                                                <option value="">Select Colony</option>
                                                <?php foreach ($colonies as $colony): ?>
                                                    <option value="<?php echo $colony['name']; ?>" 
                                                        <?php echo ($_POST['colony'] ?? '') === $colony['name'] ? 'selected' : ''; ?>>
                                                        <?php echo $colony['name']; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="expected_consumption" class="form-label">Expected Consumption</label>
                                            <select class="form-select" id="expected_consumption" name="expected_consumption">
                                                <option value="">Select Consumption</option>
                                                <option value="5-10" <?php echo ($_POST['expected_consumption'] ?? '') === '5-10' ? 'selected' : ''; ?>>5-10 Bottles</option>
                                                <option value="11-20" <?php echo ($_POST['expected_consumption'] ?? '') === '11-20' ? 'selected' : ''; ?>>11-20 Bottles</option>
                                                <option value="20+" <?php echo ($_POST['expected_consumption'] ?? '') === '20+' ? 'selected' : ''; ?>>20+ Bottles</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Plant Manager Specific Fields -->
                            <div id="plantManagerSection" class="user-type-section">
                                <hr>
                                <h6>Plant Manager Information</h6>
                                <div class="mb-3">
                                    <label for="assigned_plant" class="form-label">Assign to Filter Plant</label>
                                    <select class="form-select" id="assigned_plant" name="assigned_plant">
                                        <option value="">Select Filter Plant (Optional)</option>
                                        <?php 
                                        $availablePlants = $db->getConnection()->query("SELECT * FROM filter_plants WHERE plant_manager_id IS NULL OR plant_manager_id = '' ORDER BY name")->fetchAll();
                                        foreach ($availablePlants as $plant): ?>
                                            <option value="<?php echo $plant['id']; ?>" 
                                                <?php echo ($_POST['assigned_plant'] ?? '') == $plant['id'] ? 'selected' : ''; ?>>
                                                <?php echo $plant['name']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">Assign this manager to a filter plant (can be assigned later)</small>
                                </div>
                            </div>

                            <!-- Delivery Boy Specific Fields -->
                            <div id="deliveryBoySection" class="user-type-section">
                                <hr>
                                <h6>Delivery Boy Information</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="colonies" class="form-label">Colonies Covered</label>
                                            <select class="form-select" id="colonies" name="colonies[]" multiple size="4">
                                                <?php foreach ($colonies as $colony): ?>
                                                    <option value="<?php echo $colony['name']; ?>" 
                                                        <?php echo in_array($colony['name'], $_POST['colonies'] ?? []) ? 'selected' : ''; ?>>
                                                        <?php echo $colony['name']; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="form-text text-muted">Hold Ctrl/Cmd to select multiple colonies</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="filter_plant" class="form-label">Filter Plant</label>
                                            <select class="form-select" id="filter_plant" name="filter_plant">
                                                <option value="">Select Filter Plant</option>
                                                <?php foreach ($filterPlants as $plant): ?>
                                                    <option value="<?php echo $plant['name']; ?>" 
                                                        <?php echo ($_POST['filter_plant'] ?? '') === $plant['name'] ? 'selected' : ''; ?>>
                                                        <?php echo $plant['name']; ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="capacity" class="form-label">Daily Capacity</label>
                                            <input type="number" class="form-control" id="capacity" name="capacity" 
                                                   value="<?php echo $_POST['capacity'] ?? 50; ?>" min="1">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-success btn-lg w-100">
                                <i class="fas fa-user-plus"></i> Create User
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleUserTypeSections() {
            const userType = document.getElementById('user_type').value;
            
            // Hide all sections
            document.getElementById('customerSection').classList.remove('active');
            document.getElementById('deliveryBoySection').classList.remove('active');
            document.getElementById('plantManagerSection').classList.remove('active');
            
            // Show relevant section
            if (userType === 'customer') {
                document.getElementById('customerSection').classList.add('active');
            } else if (userType === 'delivery_boy') {
                document.getElementById('deliveryBoySection').classList.add('active');
            } else if (userType === 'plant_manager') {
                document.getElementById('plantManagerSection').classList.add('active');
            }
        }
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', toggleUserTypeSections);
    </script>
</body>
</html>