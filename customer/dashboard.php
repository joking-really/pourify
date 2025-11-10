<?php
require_once '../includes/auth_check.php';

$db = Database::getInstance();
$currentOrder = $db->getCurrentOrder($userId);
$filterPlants = $db->getFilterPlants();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-tint"></i> <?php echo APP_NAME; ?>
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?php echo $userProfile['full_name']; ?>
                </span>
                <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row">
            <!-- Quick Order Card -->
            <div class="col-md-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-bolt"></i> Quick Order
                        </h5>
                    </div>
                    <div class="card-body">
                        <form id="orderForm">
                            <div class="mb-3">
                                <label class="form-label">Number of Bottles</label>
                                <select class="form-select" id="quantity" required>
                                    <option value="1">1 Bottle</option>
                                    <option value="2">2 Bottles</option>
                                    <option value="5">5 Bottles</option>
                                    <option value="10">10 Bottles</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Filter Plant</label>
                                <select class="form-select" id="filterPlant" required>
                                    <option value="any">Any Plant</option>
                                    <?php foreach ($filterPlants as $plant): ?>
                                        <option value="<?php echo $plant['name']; ?>"><?php echo $plant['name']; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success w-100" id="placeOrderBtn">
                                <i class="fas fa-tint"></i> Place Order
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Order Status Card -->
            <div class="col-md-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-sync-alt"></i> Current Order Status
                        </h5>
                    </div>
                    <div class="card-body" id="currentOrderStatus">
                        <?php if ($currentOrder): ?>
                            <div class="order-status">
                                <h6>Order #<?php echo $currentOrder['id']; ?></h6>
                                <p class="mb-1"><strong>Quantity:</strong> <?php echo $currentOrder['quantity']; ?> bottles</p>
                                <p class="mb-1"><strong>Status:</strong> 
                                    <span class="badge <?php echo getStatusBadge($currentOrder['status']); ?>">
                                        <?php echo ucfirst($currentOrder['status']); ?>
                                    </span>
                                </p>
                                <p class="mb-1"><strong>Planted At:</strong> <?php echo date('M j, Y g:i A', strtotime($currentOrder['created_at'])); ?></p>
                                
                                <?php if ($currentOrder['status'] === 'accepted' && $currentOrder['delivery_boy_name']): ?>
                                    <p class="mb-0"><strong>Delivery Boy:</strong> <?php echo $currentOrder['delivery_boy_name']; ?></p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <i class="fas fa-inbox fa-3x mb-3"></i>
                                <p>No active orders</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-history"></i> Recent Orders
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped" id="recentOrdersTable">
                                <thead>
                                    <tr>
                                        <th>Order ID</th>
                                        <th>Quantity</th>
                                        <th>Plant</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Will be populated by JavaScript -->
                                </tbody>
                            </table>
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
    <script src="../assets/js/customer.js"></script>
</body>
</html>