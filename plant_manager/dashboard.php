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

// Get statistics
$totalOrders = $db->getConnection()->query(
    "SELECT COUNT(*) as count FROM orders WHERE filter_plant = '{$assignedPlant['name']}'"
)->fetch()['count'];

$pendingOrders = $db->getConnection()->query(
    "SELECT COUNT(*) as count FROM orders WHERE filter_plant = '{$assignedPlant['name']}' AND status = 'pending'"
)->fetch()['count'];

$assignedDeliveryBoys = $db->getConnection()->query(
    "SELECT COUNT(*) as count FROM delivery_boy_profiles WHERE filter_plant = '{$assignedPlant['name']}'"
)->fetch()['count'];

$todayEarnings = $db->getConnection()->query(
    "SELECT SUM(db.payment_rate) as total 
     FROM orders o 
     JOIN delivery_boy_profiles db ON o.delivery_boy_id = db.user_id 
     WHERE o.filter_plant = '{$assignedPlant['name']}' 
     AND DATE(o.completed_at) = CURDATE() 
     AND o.status = 'completed'"
)->fetch()['total'] ?? 0;

// Get recent orders for this plant
$recentOrders = $db->getConnection()->query(
    "SELECT o.*, c.full_name as customer_name, d.full_name as delivery_boy_name
     FROM orders o
     LEFT JOIN customer_profiles c ON o.customer_id = c.user_id
     LEFT JOIN delivery_boy_profiles d ON o.delivery_boy_id = d.user_id
     WHERE o.filter_plant = '{$assignedPlant['name']}'
     ORDER BY o.created_at DESC LIMIT 10"
)->fetchAll();

// Get delivery boys for this plant
$deliveryBoys = $db->getConnection()->query(
    "SELECT u.id, u.phone, u.is_active, d.full_name, d.payment_rate, d.capacity,
            (SELECT COUNT(*) FROM orders WHERE delivery_boy_id = u.id AND status = 'completed') as completed_orders
     FROM users u
     JOIN delivery_boy_profiles d ON u.id = d.user_id
     WHERE d.filter_plant = '{$assignedPlant['name']}'
     ORDER BY d.full_name"
)->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plant Manager Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-industry"></i> <?php echo APP_NAME; ?> - Plant Manager
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user-tie"></i> <?php echo $assignedPlant['name']; ?>
                </span>
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-cog"></i> Management
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="manage_delivery_boys.php"><i class="fas fa-motorcycle"></i> Manage Delivery Boys</a></li>
                        <li><a class="dropdown-item" href="manage_colonies.php"><i class="fas fa-map-marker-alt"></i> Manage Colonies</a></li>
                        <li><a class="dropdown-item" href="orders.php"><i class="fas fa-clipboard-list"></i> View Orders</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="payments.php"><i class="fas fa-money-bill-wave"></i> Payment Management</a></li>
                        <li><a class="dropdown-item" href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-primary shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                    Total Orders</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $totalOrders; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-clipboard-list fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-warning shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                    Pending Orders</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $pendingOrders; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-clock fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-success shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    Delivery Boys</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $assignedDeliveryBoys; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-motorcycle fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-info shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                    Today's Earnings</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($todayEarnings, 2); ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Recent Orders -->
            <div class="col-lg-8 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-history"></i> Recent Orders
                        </h5>
                        <a href="orders.php" class="btn btn-light btn-sm">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Customer</th>
                                        <th>Delivery Boy</th>
                                        <th>Quantity</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentOrders as $order): ?>
                                        <tr>
                                            <td>#<?php echo $order['id']; ?></td>
                                            <td><?php echo $order['customer_name']; ?></td>
                                            <td>
                                                <?php echo $order['delivery_boy_name'] ?: '<span class="text-muted">Not assigned</span>'; ?>
                                            </td>
                                            <td><?php echo $order['quantity']; ?> bottles</td>
                                            <td>
                                                <span class="badge <?php echo getStatusBadge($order['status']); ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, g:i A', strtotime($order['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Delivery Boys Summary -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-motorcycle"></i> Delivery Boys
                            <span class="badge bg-light text-dark ms-2"><?php echo count($deliveryBoys); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <?php foreach ($deliveryBoys as $boy): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo $boy['full_name']; ?></h6>
                                        <span class="badge <?php echo $boy['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $boy['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </div>
                                    <p class="mb-1">
                                        <strong>Rate:</strong> $<?php echo $boy['payment_rate']; ?>/delivery<br>
                                        <strong>Completed:</strong> <?php echo $boy['completed_orders']; ?> orders<br>
                                        <strong>Capacity:</strong> <?php echo $boy['capacity']; ?> bottles/day
                                    </p>
                                    <small class="text-muted">Phone: <?php echo $boy['phone']; ?></small>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if (empty($deliveryBoys)): ?>
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-motorcycle fa-2x mb-2"></i>
                                    <p>No delivery boys assigned</p>
                                    <a href="manage_delivery_boys.php" class="btn btn-primary btn-sm">Add Delivery Boys</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card shadow mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-bolt"></i> Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="manage_delivery_boys.php" class="btn btn-success">
                                <i class="fas fa-user-plus"></i> Manage Delivery Boys
                            </a>
                            <a href="manage_colonies.php" class="btn btn-warning">
                                <i class="fas fa-map-marker-alt"></i> Manage Colonies
                            </a>
                            <a href="orders.php" class="btn btn-primary">
                                <i class="fas fa-clipboard-list"></i> View All Orders
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>