<?php
// Add this code to get payment statistics for the delivery boy
$paymentStats = $db->getConnection()->query(
    "SELECT 
        SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as total_paid,
        SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending,
        COUNT(*) as total_payments
     FROM delivery_boy_payments 
     WHERE delivery_boy_id = $userId"
)->fetch();

$weeklyEarnings = $db->getConnection()->query(
    "SELECT SUM(amount) as earnings 
     FROM delivery_boy_payments 
     WHERE delivery_boy_id = $userId 
     AND status = 'paid' 
     AND payment_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)"
)->fetch()['earnings'] ?? 0;
?>

<!-- Add Payment Statistics to the Performance Stats section -->
<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-money-bill-wave"></i> Earnings & Payments
                </h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h3 class="text-success">$<?php echo number_format($paymentStats['total_paid'] ?? 0, 2); ?></h3>
                                <p class="mb-0">Total Paid</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h3 class="text-warning">$<?php echo number_format($paymentStats['total_pending'] ?? 0, 2); ?></h3>
                                <p class="mb-0">Pending Payment</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h3 class="text-primary">$<?php echo number_format($weeklyEarnings, 2); ?></h3>
                                <p class="mb-0">This Week</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h3 class="text-info"><?php echo $paymentStats['total_payments'] ?? 0; ?></h3>
                                <p class="mb-0">Total Deliveries</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Payments Table -->
                <div class="mt-4">
                    <h6>Recent Payments</h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Order ID</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $recentPayments = $db->getConnection()->query(
                                    "SELECT p.*, o.quantity, o.colony 
                                     FROM delivery_boy_payments p
                                     JOIN orders o ON p.order_id = o.id
                                     WHERE p.delivery_boy_id = $userId 
                                     ORDER BY p.created_at DESC 
                                     LIMIT 5"
                                )->fetchAll();
                                
                                foreach ($recentPayments as $payment): ?>
                                    <tr>
                                        <td><?php echo date('M j', strtotime($payment['created_at'])); ?></td>
                                        <td>#<?php echo $payment['order_id']; ?></td>
                                        <td>$<?php echo number_format($payment['amount'], 2); ?></td>
                                        <td>
                                            <span class="badge <?php echo $payment['status'] === 'paid' ? 'bg-success' : 'bg-warning'; ?>">
                                                <?php echo ucfirst($payment['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($recentPayments)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No payment records yet</td>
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