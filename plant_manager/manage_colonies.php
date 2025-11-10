<?php
require_once '../includes/auth_check.php';

if (getUserType() !== 'plant_manager') {
    redirect('../index.php');
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];

// Get plant manager's assigned plant
$assignedPlant = $db->getConnection()->query(
    "SELECT * FROM filter_plants WHERE plant_manager_id = $userId"
)->fetch();

if (!$assignedPlant) {
    die("No filter plant assigned to you. Please contact administrator.");
}

// Get current colonies for this plant
$currentColonies = json_decode($assignedPlant['colonies_covered'], true) ?: [];

// Handle colony actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_colonies'])) {
        $selectedColonies = $_POST['colonies'] ?? [];
        
        // Merge with existing colonies and remove duplicates
        $newColonies = array_unique(array_merge($currentColonies, $selectedColonies));
        
        $coloniesJson = json_encode(array_values($newColonies));
        
        $stmt = $db->getConnection()->prepare(
            "UPDATE filter_plants SET colonies_covered = ? WHERE id = ?"
        );
        if ($stmt->execute([$coloniesJson, $assignedPlant['id']])) {
            $success = "Colonies added successfully!";
            $currentColonies = $newColonies;
        } else {
            $error = "Failed to add colonies.";
        }
    } elseif (isset($_POST['remove_colony'])) {
        $colonyToRemove = sanitizeInput($_POST['colony_name']);
        
        // Remove colony from array
        $newColonies = array_filter($currentColonies, function($colony) use ($colonyToRemove) {
            return $colony !== $colonyToRemove;
        });
        
        $coloniesJson = json_encode(array_values($newColonies));
        
        $stmt = $db->getConnection()->prepare(
            "UPDATE filter_plants SET colonies_covered = ? WHERE id = ?"
        );
        if ($stmt->execute([$coloniesJson, $assignedPlant['id']])) {
            $success = "Colony removed successfully!";
            $currentColonies = $newColonies;
        } else {
            $error = "Failed to remove colony.";
        }
    }
}

// Get all available colonies
$allColonies = $db->getConnection()->query("SELECT * FROM colonies ORDER BY name")->fetchAll();

// Get available colonies (not already assigned to this plant)
$availableColonies = array_filter($allColonies, function($colony) use ($currentColonies) {
    return !in_array($colony['name'], $currentColonies);
});

// Get order statistics for current colonies
$colonyStats = [];
foreach ($currentColonies as $colony) {
    $stats = $db->getConnection()->query(
        "SELECT 
            COUNT(*) as total_orders,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders
         FROM orders 
         WHERE colony = '$colony' AND filter_plant = '{$assignedPlant['name']}'"
    )->fetch();
    
    $colonyStats[$colony] = $stats;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Colonies - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-industry"></i> <?php echo APP_NAME; ?> - Plant Manager
            </a>
            <div class="navbar-nav ms-auto">
                <a href="dashboard.php" class="btn btn-outline-light btn-sm me-2">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row">
            <!-- Add Colonies -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-plus-circle"></i> Add Colonies
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($availableColonies)): ?>
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="colonies" class="form-label">Select Colonies to Add</label>
                                    <select class="form-select" id="colonies" name="colonies[]" multiple size="6">
                                        <?php foreach ($availableColonies as $colony): ?>
                                            <option value="<?php echo $colony['name']; ?>">
                                                <?php echo $colony['name']; ?>
                                                <?php if ($colony['description']): ?>
                                                    - <?php echo $colony['description']; ?>
                                                <?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="form-text text-muted">Hold Ctrl/Cmd to select multiple colonies</small>
                                </div>
                                
                                <button type="submit" name="add_colonies" class="btn btn-success w-100">
                                    <i class="fas fa-plus"></i> Add Selected Colonies
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="text-center text-muted py-3">
                                <i class="fas fa-check-circle fa-2x mb-2"></i>
                                <p>All available colonies are already assigned to your plant</p>
                                <small>Contact admin to add more colonies to the system</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Plant Information -->
                <div class="card shadow mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-info-circle"></i> Plant Information
                        </h5>
                    </div>
                    <div class="card-body">
                        <p><strong>Plant Name:</strong> <?php echo $assignedPlant['name']; ?></p>
                        <p><strong>Address:</strong> <?php echo $assignedPlant['address']; ?></p>
                        <?php if ($assignedPlant['manager_name']): ?>
                            <p><strong>Manager:</strong> <?php echo $assignedPlant['manager_name']; ?></p>
                        <?php endif; ?>
                        <?php if ($assignedPlant['contact_phone']): ?>
                            <p><strong>Contact:</strong> <?php echo $assignedPlant['contact_phone']; ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Current Colonies -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-map-marker-alt"></i> Current Colonies
                            <span class="badge bg-light text-dark ms-2"><?php echo count($currentColonies); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($currentColonies)): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Colony Name</th>
                                            <th>Orders</th>
                                            <th>Completed</th>
                                            <th>Pending</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($currentColonies as $colony): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo $colony; ?></strong>
                                                    <?php 
                                                    $colonyInfo = array_filter($allColonies, function($c) use ($colony) {
                                                        return $c['name'] === $colony;
                                                    });
                                                    $colonyInfo = reset($colonyInfo);
                                                    if ($colonyInfo && $colonyInfo['description']): ?>
                                                        <br><small class="text-muted"><?php echo $colonyInfo['description']; ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        <?php echo $colonyStats[$colony]['total_orders'] ?? 0; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-success">
                                                        <?php echo $colonyStats[$colony]['completed_orders'] ?? 0; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-warning">
                                                        <?php echo $colonyStats[$colony]['pending_orders'] ?? 0; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <form method="POST" class="d-inline"
                                                          onsubmit="return confirm('Are you sure you want to remove <?php echo $colony; ?> from your plant coverage?');">
                                                        <input type="hidden" name="colony_name" value="<?php echo $colony; ?>">
                                                        <button type="submit" name="remove_colony" class="btn btn-danger btn-sm">
                                                            <i class="fas fa-times"></i> Remove
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-map-marker-alt fa-3x mb-3"></i>
                                <p>No colonies assigned to your plant yet</p>
                                <p class="small">Add colonies from the left panel to start receiving orders</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Statistics -->
                <div class="card shadow mt-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-pie"></i> Colony Statistics
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="card bg-light">
                                    <div class="card-body py-3">
                                        <h4 class="text-primary"><?php echo count($currentColonies); ?></h4>
                                        <small>Colonies</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="card bg-light">
                                    <div class="card-body py-3">
                                        <h4 class="text-success">
                                            <?php 
                                            $totalOrders = array_sum(array_column($colonyStats, 'total_orders'));
                                            echo $totalOrders;
                                            ?>
                                        </h4>
                                        <small>Total Orders</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="card bg-light">
                                    <div class="card-body py-3">
                                        <h4 class="text-info">
                                            <?php 
                                            $pendingOrders = array_sum(array_column($colonyStats, 'pending_orders'));
                                            echo $pendingOrders;
                                            ?>
                                        </h4>
                                        <small>Pending</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>