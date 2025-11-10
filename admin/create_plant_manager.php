<?php
require_once '../includes/auth_check.php';

if (getUserType() !== 'admin') {
    redirect('../index.php');
}

$db = Database::getInstance();

// Get available plants (without managers or all plants for reassignment)
$plants = $db->getConnection()->query(
    "SELECT * FROM filter_plants ORDER BY name"
)->fetchAll();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = sanitizeInput($_POST['phone']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $fullName = sanitizeInput($_POST['full_name']);
    $assignedPlantId = intval($_POST['assigned_plant'] ?? 0);
    
    // Validation
    if (empty($phone) || empty($password) || empty($fullName)) {
        $error = 'Phone, password, and full name are required';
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
            // Create plant manager user
            if ($db->createUser($phone, 'plant_manager', $password)) {
                $userId = $db->getConnection()->lastInsertId();
                
                // Assign to plant if selected
                if ($assignedPlantId > 0) {
                    $stmt = $db->getConnection()->prepare(
                        "UPDATE filter_plants SET plant_manager_id = ?, manager_name = ? WHERE id = ?"
                    );
                    if ($stmt->execute([$userId, $fullName, $assignedPlantId])) {
                        $success = "Plant manager '$fullName' created and assigned successfully!";
                    } else {
                        $error = 'User created but failed to assign to plant.';
                    }
                } else {
                    $success = "Plant manager '$fullName' created successfully! (Not assigned to any plant)";
                }
            } else {
                $error = 'Failed to create plant manager user';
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
    <title>Create Plant Manager - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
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
            <div class="col-lg-6">
                <div class="card shadow">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user-tie"></i> Create Plant Manager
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
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="phone" class="form-label">Phone Number *</label>
                                        <input type="tel" class="form-control" id="phone" name="phone" 
                                               value="<?php echo $_POST['phone'] ?? ''; ?>" required 
                                               placeholder="+1234567890">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="full_name" class="form-label">Full Name *</label>
                                        <input type="text" class="form-control" id="full_name" name="full_name" 
                                               value="<?php echo $_POST['full_name'] ?? ''; ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="password" class="form-label">Password *</label>
                                        <input type="password" class="form-control" id="password" name="password" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="confirm_password" class="form-label">Confirm Password *</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="assigned_plant" class="form-label">Assign to Filter Plant</label>
                                <select class="form-select" id="assigned_plant" name="assigned_plant">
                                    <option value="">Select Filter Plant (Optional)</option>
                                    <?php foreach ($plants as $plant): ?>
                                        <option value="<?php echo $plant['id']; ?>" 
                                            <?php echo ($_POST['assigned_plant'] ?? '') == $plant['id'] ? 'selected' : ''; ?>>
                                            <?php echo $plant['name']; ?>
                                            <?php if ($plant['plant_manager_id']): ?>
                                                (Currently managed by: <?php echo $plant['manager_name'] ?: 'Existing Manager'; ?>)
                                            <?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">
                                    You can assign the plant manager to a filter plant now or later
                                </small>
                            </div>
                            
                            <button type="submit" class="btn btn-warning btn-lg w-100">
                                <i class="fas fa-user-tie"></i> Create Plant Manager
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Existing Plant Managers -->
                <div class="card shadow mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-list"></i> Existing Plant Managers
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Phone</th>
                                        <th>Assigned Plant</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $existingManagers = $db->getConnection()->query("
                                        SELECT u.phone, u.is_active, p.name as plant_name, p.manager_name
                                        FROM users u
                                        LEFT JOIN filter_plants p ON u.id = p.plant_manager_id
                                        WHERE u.user_type = 'plant_manager'
                                        ORDER BY p.name
                                    ")->fetchAll();
                                    
                                    foreach ($existingManagers as $manager): ?>
                                        <tr>
                                            <td><?php echo $manager['manager_name'] ?: 'Not Assigned'; ?></td>
                                            <td><?php echo $manager['phone']; ?></td>
                                            <td>
                                                <?php if ($manager['plant_name']): ?>
                                                    <?php echo $manager['plant_name']; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $manager['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                                    <?php echo $manager['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($existingManagers)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-3">
                                                <i class="fas fa-user-tie fa-2x mb-2"></i>
                                                <p>No plant managers created yet</p>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>