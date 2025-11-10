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

// Handle payment actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_paid'])) {
        $paymentId = intval($_POST['payment_id']);
        
        $stmt = $db->getConnection()->prepare(
            "UPDATE delivery_boy_payments SET status = 'paid', payment_date = NOW() WHERE id = ?"
        );
        if ($stmt->execute([$paymentId])) {
            $success = "Payment marked as paid successfully!";
        } else {
            $error = "Failed to update payment status.";
        }
    } elseif (isset($_POST['add_payment'])) {
        $deliveryBoyId = intval($_POST['delivery_boy_id']);
        $amount = floatval($_POST['amount']);
        
        if ($amount <= 0) {
            $error = "Payment amount must be greater than 0";
        } else {
            // Create manual payment record (order_id is NULL for manual payments)
            $stmt = $db->getConnection()->prepare(
                "INSERT INTO delivery_boy_payments (delivery_boy_id, order_id, amount, status, payment_date) 
                 VALUES (?, NULL, ?, 'paid', NOW())"
            );
            if ($stmt->execute([$deliveryBoyId, $amount])) {
                $success = "Manual payment added successfully!";
            } else {
                $error = "Failed to add manual payment.";
            }
        }
    } elseif (isset($_POST['bulk_pay'])) {
        $selectedPayments = $_POST['selected_payments'] ?? [];
        
        if (empty($selectedPayments)) {
            $error = "Please select at least one payment to mark as paid";
        } else {
            $placeholders = str_repeat('?,', count($selectedPayments) - 1) . '?';
            $stmt = $db->getConnection()->prepare(
                "UPDATE delivery_boy_payments SET status = 'paid', payment_date = NOW() 
                 WHERE id IN ($placeholders)"
            );
            if ($stmt->execute($selectedPayments)) {
                $success = count($selectedPayments) . " payments marked as paid successfully!";
            } else {
                $error = "Failed to update payments.";
            }
        }
    }
}

// Get payment records for this plant's delivery boys
$payments = $db->getConnection()->query(
    "SELECT p.*, d.full_name as delivery_boy_name, o.quantity, o.colony, o.id as order_id
     FROM delivery_boy_payments p
     LEFT JOIN orders o ON p.order_id = o.id
     JOIN delivery_boy_profiles d ON p.delivery_boy_id = d.user_id
     WHERE d.filter_plant = '{$assignedPlant['name']}'
     ORDER BY p.created_at DESC"
)->fetchAll();

// Get delivery boys for this plant (for manual payments)
$deliveryBoys = $db->getConnection()->query(
    "SELECT u.id, d.full_name 
     FROM users u
     JOIN delivery_boy_profiles d ON u.id = d.user_id
     WHERE d.filter_plant = '{$assignedPlant['name']}' AND u.is_active = 1
     ORDER BY d.full_name"
)->fetchAll();

// Calculate totals
$totalPending = 0;
$totalPaid = 0;
$pendingPayments = [];
$paidPayments = [];

foreach ($payments as $payment) {
    if ($payment['status'] === 'pending') {
        $totalPending += $payment['amount'];
        $pendingPayments[] = $payment;
    } else {
        $totalPaid += $payment['amount'];
        $paidPayments[] = $payment;
    }
}

// Calculate this month's totals
$currentMonth = date('Y-m');
$monthlyPaid = $db->getConnection()->query(
    "SELECT SUM(amount) as total 
     FROM delivery_boy_payments p
     JOIN delivery_boy_profiles d ON p.delivery_boy_id = d.user_id
     WHERE d.filter_plant = '{$assignedPlant['name']}' 
     AND p.status = 'paid' 
     AND YEAR(p.payment_date) = YEAR('$currentMonth-01') 
     AND MONTH(p.payment_date) = MONTH('$currentMonth-01')"
)->fetch()['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Management - <?php echo APP_NAME; ?></title>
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
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row mb-4">
            <!-- Payment Statistics -->
            <div class="col-md-3">
                <div class="card border-left-success shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    Total Paid</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($totalPaid, 2); ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-left-warning shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                    Pending Payments</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($totalPending, 2); ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-clock fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-left-info shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                    This Month</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">$<?php echo number_format($monthlyPaid, 2); ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-calendar fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-left-primary shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                    Total Records</div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo count($payments); ?></div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-receipt fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Add Manual Payment -->
            <div class="col-lg-4 mb-4">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-plus-circle"></i> Add Manual Payment
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="mb-3">
                                <label for="delivery_boy_id" class="form-label">Delivery Boy</label>
                                <select class="form-select" id="delivery_boy_id" name="delivery_boy_id" required>
                                    <option value="">Select Delivery Boy</option>
                                    <?php foreach ($deliveryBoys as $boy): ?>
                                        <option value="<?php echo $boy['id']; ?>">
                                            <?php echo $boy['full_name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="amount" class="form-label">Amount ($)</label>
                                <input type="number" class="form-control" id="amount" name="amount" 
                                       step="0.01" min="0.01" max="1000" required
                                       placeholder="Enter payment amount">
                            </div>
                            
                            <button type="submit" name="add_payment" class="btn btn-success w-100">
                                <i class="fas fa-money-bill-wave"></i> Add Payment
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Bulk Payment Action -->
                <?php if (!empty($pendingPayments)): ?>
                <div class="card shadow mt-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-bolt"></i> Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <button type="button" onclick="submitBulkPayment()" class="btn btn-warning">
                                <i class="fas fa-check-double"></i> Pay All Selected Below
                            </button>
                            <small class="text-muted text-center">
                                Select payments from the pending list and click here to mark all as paid
                            </small>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Payment Records -->
            <div class="col-lg-8">
                <!-- Pending Payments -->
                <div class="card shadow mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-clock"></i> Pending Payments
                            <span class="badge bg-light text-dark ms-2"><?php echo count($pendingPayments); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($pendingPayments)): ?>
                            <form method="POST" id="bulkPaymentForm">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th width="30">
                                                <input type="checkbox" id="selectAllPending" class="form-check-input">
                                            </th>
                                            <th>Delivery Boy</th>
                                            <th>Details</th>
                                            <th>Amount</th>
                                            <th>Created</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pendingPayments as $payment): ?>
                                            <tr>
                                                <td>
                                                    <input type="checkbox" name="selected_payments[]" 
                                                           value="<?php echo $payment['id']; ?>" 
                                                           class="form-check-input pending-checkbox">
                                                </td>
                                                <td>
                                                    <strong><?php echo $payment['delivery_boy_name']; ?></strong>
                                                </td>
                                                <td>
                                                    <small>
                                                        <?php if ($payment['order_id']): ?>
                                                            Order #<?php echo $payment['order_id']; ?>
                                                            <br>
                                                            <?php echo $payment['quantity']; ?> bottles
                                                            <br>
                                                            <?php echo $payment['colony']; ?>
                                                        <?php else: ?>
                                                            <span class="text-info">Manual Payment</span>
                                                        <?php endif; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <strong class="text-warning">$<?php echo number_format($payment['amount'], 2); ?></strong>
                                                </td>
                                                <td>
                                                    <small><?php echo date('M j, g:i A', strtotime($payment['created_at'])); ?></small>
                                                </td>
                                                <td>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                                        <button type="submit" name="mark_paid" class="btn btn-success btn-sm">
                                                            <i class="fas fa-check"></i> Mark Paid
                                                        </button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            </form>
                        <?php else: ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-check-circle fa-2x mb-3"></i>
                                <p>No pending payments</p>
                                <small>All payments are up to date!</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Paid Payments -->
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-check-circle"></i> Paid Payments
                            <span class="badge bg-light text-dark ms-2"><?php echo count($paidPayments); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($paidPayments)): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Delivery Boy</th>
                                            <th>Details</th>
                                            <th>Amount</th>
                                            <th>Paid Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($paidPayments as $payment): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo $payment['delivery_boy_name']; ?></strong>
                                                </td>
                                                <td>
                                                    <small>
                                                        <?php if ($payment['order_id']): ?>
                                                            Order #<?php echo $payment['order_id']; ?>
                                                            <br>
                                                            <?php echo $payment['quantity']; ?> bottles
                                                            <br>
                                                            <?php echo $payment['colony']; ?>
                                                        <?php else: ?>
                                                            <span class="text-info">Manual Payment</span>
                                                        <?php endif; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <strong class="text-success">$<?php echo number_format($payment['amount'], 2); ?></strong>
                                                </td>
                                                <td>
                                                    <small><?php echo date('M j, g:i A', strtotime($payment['payment_date'])); ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check"></i> Paid
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted py-4">
                                <i class="fas fa-money-bill-wave fa-2x mb-3"></i>
                                <p>No paid payments yet</p>
                                <small>Payments will appear here once marked as paid</small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Select all checkboxes functionality
        document.getElementById('selectAllPending')?.addEventListener('change', function() {
            const checkboxes = document.querySelectorAll('.pending-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });

        // Bulk payment submission function
        function submitBulkPayment() {
            const checkedBoxes = document.querySelectorAll('.pending-checkbox:checked');
            if (checkedBoxes.length === 0) {
                alert('Please select at least one payment to mark as paid');
                return;
            }
            if (confirm('Mark ' + checkedBoxes.length + ' payment(s) as paid?')) {
                const form = document.getElementById('bulkPaymentForm');
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'bulk_pay';
                input.value = '1';
                form.appendChild(input);
                form.submit();
            }
        }

        // Form validation for manual payment
        document.querySelector('form[action=""]')?.addEventListener('submit', function(e) {
            const amount = document.getElementById('amount');
            if (amount && amount.value <= 0) {
                e.preventDefault();
                alert('Payment amount must be greater than 0');
                amount.focus();
            }
        });

        // Auto-refresh page every 30 seconds to see updates
        setTimeout(() => {
            window.location.reload();
        }, 30000);
    </script>
</body>
</html>