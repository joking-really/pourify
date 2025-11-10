<?php
require_once '../includes/auth_check.php';

if (getUserType() !== 'admin') {
    redirect('../index.php');
}

$db = Database::getInstance();

// Get report data
$today = date('Y-m-d');
$week_start = date('Y-m-d', strtotime('monday this week'));
$month_start = date('Y-m-01');

// Today's stats
$today_orders = $db->getConnection()->query("SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = '$today'")->fetch()['count'];
$today_completed = $db->getConnection()->query("SELECT COUNT(*) as count FROM orders WHERE DATE(completed_at) = '$today' AND status = 'completed'")->fetch()['count'];

// Weekly stats
$week_orders = $db->getConnection()->query("SELECT COUNT(*) as count FROM orders WHERE created_at >= '$week_start'")->fetch()['count'];
$week_completed = $db->getConnection()->query("SELECT COUNT(*) as count FROM orders WHERE completed_at >= '$week_start' AND status = 'completed'")->fetch()['count'];

// Monthly stats
$month_orders = $db->getConnection()->query("SELECT COUNT(*) as count FROM orders WHERE created_at >= '$month_start'")->fetch()['count'];
$month_completed = $db->getConnection()->query("SELECT COUNT(*) as count FROM orders WHERE completed_at >= '$month_start' AND status = 'completed'")->fetch()['count'];

// Top delivery boys
$top_delivery_boys = $db->getConnection()->query("
    SELECT d.full_name, COUNT(o.id) as delivery_count, SUM(o.quantity) as total_bottles
    FROM orders o
    JOIN delivery_boy_profiles d ON o.delivery_boy_id = d.user_id
    WHERE o.status = 'completed'
    GROUP BY o.delivery_boy_id
    ORDER BY delivery_count DESC
    LIMIT 5
")->fetchAll();

// Colony-wise orders
$colony_orders = $db->getConnection()->query("
    SELECT colony, COUNT(*) as order_count, 
           SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count
    FROM orders 
    WHERE colony IS NOT NULL 
    GROUP BY colony 
    ORDER BY order_count DESC
")->fetchAll();

// Daily orders for the last 7 days
$daily_orders = $db->getConnection()->query("
    SELECT DATE(created_at) as order_date, COUNT(*) as order_count
    FROM orders 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at)
    ORDER BY order_date
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo APP_NAME; ?></title>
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
                <a href="manage_orders.php" class="btn btn-info btn-sm me-2">
                    <i class="fas fa-clipboard-list"></i> Manage Orders
                </a>
                <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <h2 class="mb-4"><i class="fas fa-chart-bar"></i> System Reports & Analytics</h2>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card border-left-primary shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                    Today's Orders</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $today_orders; ?></div>
                                <small class="text-success">Completed: <?php echo $today_completed; ?></small>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-calendar-day fa-2x text-gray-300"></i>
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
                                    This Week</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $week_orders; ?></div>
                                <small class="text-success">Completed: <?php echo $week_completed; ?></small>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-calendar-week fa-2x text-gray-300"></i>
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
                                    This Month</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $month_orders; ?></div>
                                <small class="text-success">Completed: <?php echo $month_completed; ?></small>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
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
                                    Total Customers</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    <?php echo $db->getConnection()->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'customer'")->fetch()['count']; ?>
                                </div>
                                <small>Active delivery boys: <?php echo $db->getConnection()->query("SELECT COUNT(*) as count FROM users WHERE user_type = 'delivery_boy' AND is_active = 1")->fetch()['count']; ?></small>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-users fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Top Delivery Boys -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-trophy"></i> Top Delivery Boys
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Rank</th>
                                        <th>Name</th>
                                        <th>Deliveries</th>
                                        <th>Total Bottles</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($top_delivery_boys as $index => $boy): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-<?php echo $index == 0 ? 'warning' : ($index == 1 ? 'secondary' : ($index == 2 ? 'danger' : 'info')); ?>">
                                                    #<?php echo $index + 1; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $boy['full_name']; ?></td>
                                            <td><?php echo $boy['delivery_count']; ?></td>
                                            <td><?php echo $boy['total_bottles']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($top_delivery_boys)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">No delivery data available</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Colony-wise Orders -->
            <div class="col-lg-6 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-map-marker-alt"></i> Orders by Colony
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Colony</th>
                                        <th>Total Orders</th>
                                        <th>Completed</th>
                                        <th>Success Rate</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($colony_orders as $colony): ?>
                                        <tr>
                                            <td><?php echo $colony['colony']; ?></td>
                                            <td><?php echo $colony['order_count']; ?></td>
                                            <td><?php echo $colony['completed_count']; ?></td>
                                            <td>
                                                <?php 
                                                $success_rate = $colony['order_count'] > 0 ? ($colony['completed_count'] / $colony['order_count']) * 100 : 0;
                                                $badge_class = $success_rate >= 80 ? 'bg-success' : ($success_rate >= 60 ? 'bg-warning' : 'bg-danger');
                                                ?>
                                                <span class="badge <?php echo $badge_class; ?>">
                                                    <?php echo number_format($success_rate, 1); ?>%
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="row">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-line"></i> Last 7 Days Order Trend
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Orders</th>
                                        <th>Progress</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($daily_orders as $daily): ?>
                                        <tr>
                                            <td><?php echo date('M j, Y', strtotime($daily['order_date'])); ?></td>
                                            <td><?php echo $daily['order_count']; ?></td>
                                            <td>
                                                <div class="progress" style="height: 20px;">
                                                    <?php 
                                                    $max_orders = max(array_column($daily_orders, 'order_count'));
                                                    $width = $max_orders > 0 ? ($daily['order_count'] / $max_orders) * 100 : 0;
                                                    ?>
                                                    <div class="progress-bar bg-success" style="width: <?php echo $width; ?>%">
                                                        <?php echo $daily['order_count']; ?>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($daily_orders)): ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">No order data available</td>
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