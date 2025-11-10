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

// Handle filters
$status_filter = $_GET['status'] ?? '';
$colony_filter = $_GET['colony'] ?? '';
$date_filter = $_GET['date'] ?? '';

// Build query with filters
$sql = "SELECT o.*, 
               c.full_name as customer_name,
               c.address,
               u_c.phone as customer_phone,
               d.full_name as delivery_boy_name,
               d.payment_rate,
               u_d.phone as delivery_boy_phone
        FROM orders o
        LEFT JOIN customer_profiles c ON o.customer_id = c.user_id
        LEFT JOIN users u_c ON o.customer_id = u_c.id
        LEFT JOIN delivery_boy_profiles d ON o.delivery_boy_id = d.user_id
        LEFT JOIN users u_d ON o.delivery_boy_id = u_d.id
        WHERE o.filter_plant = '{$assignedPlant['name']}'";

$params = [];

if ($status_filter) {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
}

if ($colony_filter) {
    $sql .= " AND o.colony = ?";
    $params[] = $colony_filter;
}

if ($date_filter) {
    $sql .= " AND DATE(o.created_at) = ?";
    $params[] = $date_filter;
}

$sql .= " ORDER BY o.created_at DESC";

$stmt = $db->getConnection()->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get colonies for filter (only colonies assigned to this plant)
$currentColonies = json_decode($assignedPlant['colonies_covered'], true) ?: [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders - <?php echo APP_NAME; ?></title>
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
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-clipboard-list"></i> Orders - <?php echo $assignedPlant['name']; ?>
                    <span class="badge bg-light text-dark ms-2"><?php echo count($orders); ?></span>
                </h5>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <div class="row mb-4">
                    <div class="col-md-8">
                        <form method="GET" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="accepted" <?php echo $status_filter === 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Colony</label>
                                <select name="colony" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Colonies</option>
                                    <?php foreach ($currentColonies as $colony): ?>
                                        <option value="<?php echo $colony; ?>" 
                                            <?php echo $colony_filter === $colony ? 'selected' : ''; ?>>
                                            <?php echo $colony; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Date</label>
                                <input type="date" name="date" class="form-control" value="<?php echo $date_filter; ?>" 
                                       onchange="this.form.submit()">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">&nbsp;</label>
                                <a href="orders.php" class="btn btn-secondary w-100">Clear Filters</a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Delivery Boy</th>
                                <th>Details</th>
                                <th>Timeline</th>
                                <th>Payment</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>
                                        <strong>#<?php echo $order['id']; ?></strong>
                                        <br>
                                        <span class="badge <?php echo getStatusBadge($order['status']); ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo $order['customer_name']; ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo $order['customer_phone']; ?></small>
                                        <br>
                                        <small><?php echo $order['colony']; ?></small>
                                    </td>
                                    <td>
                                        <?php if ($order['delivery_boy_name']): ?>
                                            <strong><?php echo $order['delivery_boy_name']; ?></strong>
                                            <br>
                                            <small class="text-muted"><?php echo $order['delivery_boy_phone']; ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">Not assigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo $order['quantity']; ?> bottles</strong>
                                        <br>
                                        <small><?php echo $order['filter_plant']; ?></small>
                                        <br>
                                        <small class="text-muted"><?php echo $order['colony']; ?></small>
                                    </td>
                                    <td>
                                        <small>
                                            <strong>Created:</strong> <?php echo date('M j, g:i A', strtotime($order['created_at'])); ?>
                                            <?php if ($order['accepted_at']): ?>
                                                <br><strong>Accepted:</strong> <?php echo date('M j, g:i A', strtotime($order['accepted_at'])); ?>
                                            <?php endif; ?>
                                            <?php if ($order['completed_at']): ?>
                                                <br><strong>Completed:</strong> <?php echo date('M j, g:i A', strtotime($order['completed_at'])); ?>
                                            <?php endif; ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php if ($order['status'] === 'completed' && $order['delivery_boy_name']): ?>
                                            <span class="badge bg-success">
                                                $<?php echo number_format($order['payment_rate'], 2); ?>
                                            </span>
                                            <br>
                                            <small class="text-muted">Paid to delivery boy</small>
                                        <?php elseif ($order['status'] === 'accepted' && $order['delivery_boy_name']): ?>
                                            <span class="badge bg-warning">
                                                $<?php echo number_format($order['payment_rate'], 2); ?>
                                            </span>
                                            <br>
                                            <small class="text-muted">Pending payment</small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($orders)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <p class="text-muted">No orders found</p>
                                        <?php if ($status_filter || $colony_filter || $date_filter): ?>
                                            <a href="orders.php" class="btn btn-primary">Clear filters to see all orders</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Order Statistics -->
                <div class="row mt-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center py-3">
                                <h4><?php echo count(array_filter($orders, fn($o) => $o['status'] === 'pending')); ?></h4>
                                <small>Pending Orders</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center py-3">
                                <h4><?php echo count(array_filter($orders, fn($o) => $o['status'] === 'accepted')); ?></h4>
                                <small>Accepted Orders</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center py-3">
                                <h4><?php echo count(array_filter($orders, fn($o) => $o['status'] === 'completed')); ?></h4>
                                <small>Completed Orders</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center py-3">
                                <h4>
                                    $<?php 
                                    $totalPayments = array_sum(array_map(function($order) {
                                        return ($order['status'] === 'completed' && $order['payment_rate']) ? $order['payment_rate'] : 0;
                                    }, $orders));
                                    echo number_format($totalPayments, 2);
                                    ?>
                                </h4>
                                <small>Total Payments</small>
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