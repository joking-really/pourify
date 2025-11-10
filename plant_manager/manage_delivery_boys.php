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

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['assign_delivery_boy'])) {
        $deliveryBoyId = intval($_POST['delivery_boy_id']);
        $paymentRate = floatval($_POST['payment_rate']);
        
        $stmt = $db->getConnection()->prepare(
            "UPDATE delivery_boy_profiles SET filter_plant = ?, payment_rate = ? WHERE user_id = ?"
        );
        if ($stmt->execute([$assignedPlant['name'], $paymentRate, $deliveryBoyId])) {
            $success = "Delivery boy assigned successfully!";
        } else {
            $error = "Failed to assign delivery boy.";
        }
    } elseif (isset($_POST['update_payment_rate'])) {
        $deliveryBoyId = intval($_POST['delivery_boy_id']);
        $paymentRate = floatval($_POST['payment_rate']);
        
        $stmt = $db->getConnection()->prepare(
            "UPDATE delivery_boy_profiles SET payment_rate = ? WHERE user_id = ? AND filter_plant = ?"
        );
        if ($stmt->execute([$paymentRate, $deliveryBoyId, $assignedPlant['name']])) {
            $success = "Payment rate updated successfully!";
        } else {
            $error = "Failed to update payment rate.";
        }
    } elseif (isset($_POST['remove_delivery_boy'])) {
        $deliveryBoyId = intval($_POST['delivery_boy_id']);
        
        $stmt = $db->getConnection()->prepare(
            "UPDATE delivery_boy_profiles SET filter_plant = NULL WHERE user_id = ? AND filter_plant = ?"
        );
        if ($stmt->execute([$deliveryBoyId, $assignedPlant['name']])) {
            $success = "Delivery boy removed successfully!";
        } else {
            $error = "Failed to remove delivery boy.";
        }
    }
}

// Get assigned delivery boys
$assignedBoys = $db->getConnection()->query(
    "SELECT u.id, u.phone, u.is_active, d.full_name, d.payment_rate, d.colonies, d.capacity
     FROM users u
     JOIN delivery_boy_profiles d ON u.id = d.user_id
     WHERE d.filter_plant = '{$assignedPlant['name']}'
     ORDER BY d.full_name"
)->fetchAll();

// Get available delivery boys (not assigned to any plant or assigned to other plants)
$availableBoys = $db->getConnection()->query(
    "SELECT u.id, u.phone, d.full_name, d.filter_plant as current_plant
     FROM users u
     JOIN delivery_boy_profiles d ON u.id = d.user_id
     WHERE u.user_type = 'delivery_boy' AND u.is_active = 1 
     AND (d.filter_plant IS NULL OR d.filter_plant != '{$assignedPlant['name']}')
     ORDER BY d.full_name"
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Delivery Boys - <?php echo APP_NAME; ?></title>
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
            <!-- Assign New Delivery Boy -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-user-plus"></i> Assign Delivery Boy
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="delivery_boy_id" class="form-label">Select Delivery Boy</label>
                                <select class="form-select" id="delivery_boy_id" name="delivery_boy_id" required>
                                    <option value="">Choose delivery boy...</option>
                                    <?php foreach ($availableBoys as $boy): ?>
                                        <option value="<?php echo $boy['id']; ?>">
                                            <?php echo $boy['full_name']; ?> (<?php echo $boy['phone']; ?>)
                                            <?php if ($boy['current_plant']): ?>
                                                - Currently at: <?php echo $boy['current_plant']; ?>
                                            <?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="payment_rate" class="form-label">Payment Rate per Delivery ($)</label>
                                <input type="number" class="form-control" id="payment_rate" name="payment_rate" 
                                       step="0.01" min="0.5" max="10" value="2.00" required>
                                <small class="form-text text-muted">Amount to pay per completed delivery</small>
                            </div>
                            
                            <button type="submit" name="assign_delivery_boy" class="btn btn-success w-100">
                                <i class="fas fa-user-plus"></i> Assign to Plant
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Assigned Delivery Boys -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-motorcycle"></i> Assigned Delivery Boys
                            <span class="badge bg-light text-dark ms-2"><?php echo count($assignedBoys); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Payment Rate</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assignedBoys as $boy): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo $boy['full_name']; ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo $boy['phone']; ?></small>
                                                <br>
                                                <small>Capacity: <?php echo $boy['capacity']; ?> bottles</small>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="delivery_boy_id" value="<?php echo $boy['id']; ?>">
                                                    <div class="input-group input-group-sm">
                                                        <span class="input-group-text">$</span>
                                                        <input type="number" name="payment_rate" 
                                                               value="<?php echo $boy['payment_rate']; ?>" 
                                                               step="0.01" min="0.5" max="10" 
                                                               class="form-control" style="width: 80px;">
                                                        <button type="submit" name="update_payment_rate" 
                                                                class="btn btn-outline-primary">
                                                            <i class="fas fa-save"></i>
                                                        </button>
                                                    </div>
                                                </form>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $boy['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                                    <?php echo $boy['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form method="POST" class="d-inline"
                                                      onsubmit="return confirm('Are you sure you want to remove this delivery boy from your plant?');">
                                                    <input type="hidden" name="delivery_boy_id" value="<?php echo $boy['id']; ?>">
                                                    <button type="submit" name="remove_delivery_boy" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-times"></i> Remove
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($assignedBoys)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                <i class="fas fa-motorcycle fa-2x mb-3"></i>
                                                <p>No delivery boys assigned to your plant</p>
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