<?php
require_once '../includes/auth_check.php';

if (getUserType() !== 'admin') {
    redirect('../index.php');
}

$db = Database::getInstance();

// Get statistics
$totalCustomers = $db->getConnection()->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'customer'")->fetch()['count'];
$totalDeliveryBoys = $db->getConnection()->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'delivery_boy'")->fetch()['count'];
$totalOrders = $db->getConnection()->query("SELECT COUNT(*) as count FROM orders")->fetch()['count'];
$pendingOrders = $db->getConnection()->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'")->fetch()['count'];

// Get recent orders
$recentOrders = $db->getConnection()->query("
    SELECT o.*, 
           c.full_name as customer_name,
           d.full_name as delivery_boy_name,
           u_c.phone as customer_phone,
           u_d.phone as delivery_boy_phone
    FROM orders o
    LEFT JOIN customer_profiles c ON o.customer_id = c.user_id
    LEFT JOIN delivery_boy_profiles d ON o.delivery_boy_id = d.user_id
    LEFT JOIN users u_c ON o.customer_id = u_c.id
    LEFT JOIN users u_d ON o.delivery_boy_id = u_d.id
    ORDER BY o.created_at DESC LIMIT 10
")->fetchAll();

// Get all colonies
$colonies = $db->getConnection()->query("SELECT * FROM colonies ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-tint"></i> <?php echo APP_NAME; ?> - Admin
            </a>
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-cog"></i> Admin Panel
                    </a>
                    <ul class="dropdown-menu">
                        <!-- In the navbar dropdown menu, add this line: -->
                        <li><a class="dropdown-item" href="manage_plants.php"><i class="fas fa-industry"></i> Manage Filter Plants</a></li>
                        <li><a class="dropdown-item" href="manage_users.php"><i class="fas fa-users"></i> Manage Users</a></li>
                        <li><a class="dropdown-item" href="manage_orders.php"><i class="fas fa-clipboard-list"></i> Manage Orders</a></li>
                        <li><a class="dropdown-item" href="manage_colonies.php"><i class="fas fa-map-marker-alt"></i> Manage Colonies</a></li>
                        <li><hr class="dropdown-divider"></li>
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
                                    Total Customers</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $totalCustomers; ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-users fa-2x text-gray-300"></i>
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
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $totalDeliveryBoys; ?></div>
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
        </div>

        <div class="row">
            <!-- Recent Orders -->
            <div class="col-lg-8 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-history"></i> Recent Orders
                        </h5>
                        <a href="manage_orders.php" class="btn btn-light btn-sm">View All</a>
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
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentOrders as $order): ?>
                                        <tr>
                                            <td>#<?php echo $order['id']; ?></td>
                                            <td>
                                                <?php echo $order['customer_name']; ?><br>
                                                <small class="text-muted"><?php echo $order['customer_phone']; ?></small>
                                            </td>
                                            <td>
                                                <?php echo $order['delivery_boy_name'] ?: '<span class="text-muted">Not assigned</span>'; ?>
                                                <?php if ($order['delivery_boy_phone']): ?>
                                                    <br><small class="text-muted"><?php echo $order['delivery_boy_phone']; ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo $order['quantity']; ?> bottles</td>
                                            <td>
                                                <span class="badge <?php echo getStatusBadge($order['status']); ?>">
                                                    <?php echo ucfirst($order['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M j, g:i A', strtotime($order['created_at'])); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-info view-order" data-order-id="<?php echo $order['id']; ?>">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if ($order['status'] === 'pending'): ?>
                                                    <button class="btn btn-sm btn-warning cancel-order" data-order-id="<?php echo $order['id']; ?>">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-bolt"></i> Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="create_user.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-plus"></i> Create New User
                            </a>
                            <!-- In the Quick Actions section, add this button: -->
                            <a href="create_plant_manager.php" class="btn btn-warning btn-lg">
    <i class="fas fa-user-tie"></i> Create Plant Manager
</a>
                            <a href="manage_colonies.php" class="btn btn-info btn-lg">
                                <i class="fas fa-map-marker-alt"></i> Manage Colonies
                            </a>
                            <a href="manage_orders.php" class="btn btn-warning btn-lg">
                                <i class="fas fa-clipboard-list"></i> View All Orders
                            </a>
                            <a href="reports.php" class="btn btn-success btn-lg">
                                <i class="fas fa-chart-bar"></i> View Reports
                            </a>
                            <!-- Add this button to the Quick Actions card: -->
<a href="manage_plants.php" class="btn btn-warning btn-lg">
    <i class="fas fa-industry"></i> Manage Filter Plants
</a>
                        </div>
                    </div>
                </div>

                <!-- Colonies Summary -->
                <div class="card shadow mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-map-marker-alt"></i> Colonies Summary
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="list-group">
                            <?php foreach ($colonies as $colony): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <?php echo $colony['name']; ?>
                                    <span class="badge bg-primary rounded-pill">
                                        <?php 
                                        $orderCount = $db->getConnection()->query(
                                            "SELECT COUNT(*) as count FROM orders WHERE colony = '{$colony['name']}'"
                                        )->fetch()['count'];
                                        echo $orderCount;
                                        ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Order Details Modal -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Order Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="orderDetailsContent">
                    <!-- Order details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../assets/js/admin.js"></script>
</body>
</html>