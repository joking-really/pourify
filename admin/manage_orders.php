<?php
require_once '../includes/auth_check.php';

if (getUserType() !== 'admin') {
    redirect('../index.php');
}

$db = Database::getInstance();

// Handle filters
$status_filter = $_GET['status'] ?? '';
$colony_filter = $_GET['colony'] ?? '';

// Build query with filters
$sql = "SELECT o.*, 
               c.full_name as customer_name,
               c.address,
               d.full_name as delivery_boy_name,
               u_c.phone as customer_phone,
               u_d.phone as delivery_boy_phone
        FROM orders o
        LEFT JOIN customer_profiles c ON o.customer_id = c.user_id
        LEFT JOIN delivery_boy_profiles d ON o.delivery_boy_id = d.user_id
        LEFT JOIN users u_c ON o.customer_id = u_c.id
        LEFT JOIN users u_d ON o.delivery_boy_id = u_d.id
        WHERE 1=1";

$params = [];

if ($status_filter) {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
}

if ($colony_filter) {
    $sql .= " AND o.colony = ?";
    $params[] = $colony_filter;
}

$sql .= " ORDER BY o.created_at DESC";

$stmt = $db->getConnection()->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get colonies for filter
$colonies = $db->getConnection()->query("SELECT DISTINCT colony FROM orders WHERE colony IS NOT NULL ORDER BY colony")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - <?php echo APP_NAME; ?></title>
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
                <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="card shadow">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-clipboard-list"></i> Manage Orders
                    <span class="badge bg-light text-dark ms-2"><?php echo count($orders); ?></span>
                </h5>
                <div>
                    <a href="reports.php" class="btn btn-success btn-sm">
                        <i class="fas fa-chart-bar"></i> View Reports
                    </a>
                </div>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <form method="GET" class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label">Status Filter</label>
                                <select name="status" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Statuses</option>
                                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="accepted" <?php echo $status_filter === 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                    <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Colony Filter</label>
                                <select name="colony" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Colonies</option>
                                    <?php foreach ($colonies as $colony): ?>
                                        <option value="<?php echo $colony['colony']; ?>" 
                                            <?php echo $colony_filter === $colony['colony'] ? 'selected' : ''; ?>>
                                            <?php echo $colony['colony']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">&nbsp;</label>
                                <a href="manage_orders.php" class="btn btn-secondary w-100">Clear</a>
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
                                <th>Quantity</th>
                                <th>Colony</th>
                                <th>Status</th>
                                <th>Timeline</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>
                                        <strong>#<?php echo $order['id']; ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            <?php echo date('M j, g:i A', strtotime($order['created_at'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <strong><?php echo $order['customer_name']; ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo $order['customer_phone']; ?></small>
                                        <br>
                                        <small><?php echo substr($order['address'], 0, 30); ?>...</small>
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
                                        <span class="badge bg-info"><?php echo $order['quantity']; ?> bottles</span>
                                        <br>
                                        <small><?php echo $order['filter_plant']; ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo $order['colony']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo getStatusBadge($order['status']); ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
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
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-info view-order" data-order-id="<?php echo $order['id']; ?>">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <?php if ($order['status'] === 'pending'): ?>
                                                <button class="btn btn-warning cancel-order" data-order-id="<?php echo $order['id']; ?>">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <?php if (empty($orders)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No orders found</p>
                        </div>
                    <?php endif; ?>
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