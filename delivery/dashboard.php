<?php
require_once '../includes/auth_check.php';

$db = Database::getInstance();

// Get delivery boy's colonies
$colonies = [];
if ($userProfile['colonies']) {
    $colonies = json_decode($userProfile['colonies'], true);
}

// Get available orders from ALL assigned colonies
$availableOrders = $db->getAvailableOrders($colonies);

// Get my active orders
$stmt = $db->getConnection()->prepare(
    "SELECT o.*, cp.full_name as customer_name, cp.address, u.phone as customer_phone
     FROM orders o 
     JOIN customer_profiles cp ON o.customer_id = cp.user_id
     JOIN users u ON o.customer_id = u.id
     WHERE o.delivery_boy_id = ? AND o.status = 'accepted'
     ORDER BY o.created_at DESC"
);
$stmt->execute([$userId]);
$myOrders = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-tint"></i> <?php echo APP_NAME; ?>
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?php echo $userProfile['full_name']; ?>
                </span>
                <span class="navbar-text me-3">
                    <small>Colonies: <?php echo implode(', ', $colonies ?: []); ?></small>
                </span>
                <div class="form-check form-switch me-3">
                    <input class="form-check-input" type="checkbox" id="availabilityToggle" 
                           <?php echo $userProfile['is_available'] ? 'checked' : ''; ?>>
                    <label class="form-check-label text-white" for="availabilityToggle">
                        Available
                    </label>
                </div>
                <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row">
            <!-- My Active Orders -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-list-check"></i> My Active Orders
                            <span class="badge bg-light text-dark ms-2"><?php echo count($myOrders); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($myOrders): ?>
                            <div class="list-group">
                                <?php foreach ($myOrders as $order): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Order #<?php echo $order['id']; ?></h6>
                                            <span class="badge bg-info"><?php echo ucfirst($order['status']); ?></span>
                                        </div>
                                        <p class="mb-1"><strong>Customer:</strong> <?php echo $order['customer_name']; ?></p>
                                        <p class="mb-1"><strong>Address:</strong> <?php echo $order['address']; ?></p>
                                        <p class="mb-1"><strong>Quantity:</strong> <?php echo $order['quantity']; ?> bottles</p>
                                        <p class="mb-1"><strong>Colony:</strong> <?php echo $order['colony']; ?></p>
                                        <p class="mb-1"><strong>Phone:</strong> <?php echo $order['customer_phone']; ?></p>
                                        <div class="mt-2">
                                            <button class="btn btn-success btn-sm complete-order" 
                                                    data-order-id="<?php echo $order['id']; ?>">
                                                <i class="fas fa-check"></i> Mark Completed
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <i class="fas fa-clipboard-list fa-3x mb-3"></i>
                                <p>No active orders</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Available Orders -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-clock"></i> Available Orders
                            <span class="badge bg-light text-dark ms-2"><?php echo count($availableOrders); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($availableOrders): ?>
                            <div class="list-group">
                                <?php foreach ($availableOrders as $order): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1">Order #<?php echo $order['id']; ?></h6>
                                            <span class="badge bg-warning">Pending</span>
                                        </div>
                                        <p class="mb-1"><strong>Customer:</strong> <?php echo $order['customer_name']; ?></p>
                                        <p class="mb-1"><strong>Address:</strong> <?php echo $order['address']; ?></p>
                                        <p class="mb-1"><strong>Quantity:</strong> <?php echo $order['quantity']; ?> bottles</p>
                                        <p class="mb-1"><strong>Colony:</strong> 
                                            <span class="badge bg-primary"><?php echo $order['colony']; ?></span>
                                        </p>
                                        <p class="mb-1"><strong>Filter Plant:</strong> <?php echo $order['filter_plant']; ?></p>
                                        <div class="mt-2">
                                            <button class="btn btn-primary btn-sm accept-order" 
                                                    data-order-id="<?php echo $order['id']; ?>">
                                                <i class="fas fa-handshake"></i> Accept Order
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <i class="fas fa-inbox fa-3x mb-3"></i>
                                <p>No available orders in your assigned colonies</p>
                                <?php if ($colonies): ?>
                                    <small>Your colonies: <?php echo implode(', ', $colonies); ?></small>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Performance Stats -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-line"></i> Performance Statistics
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3 class="text-primary" id="todayOrders">0</h3>
                                        <p class="mb-0">Today's Orders</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3 class="text-success" id="completedOrders">0</h3>
                                        <p class="mb-0">Completed</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3 class="text-warning" id="pendingOrders">0</h3>
                                        <p class="mb-0">Pending</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="card bg-light">
                                    <div class="card-body">
                                        <h3 class="text-info" id="totalEarnings">0</h3>
                                        <p class="mb-0">Total Earnings</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast for notifications -->
    <div class="toast-container position-fixed top-0 end-0 p-3">
        <div id="liveToast" class="toast" role="alert">
            <div class="toast-header">
                <strong class="me-auto" id="toastTitle">Notification</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body" id="toastMessage"></div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="../assets/js/delivery.js"></script>
</body>
</html>