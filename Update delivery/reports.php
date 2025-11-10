<!-- Add these sections to admin/reports.php -->

<!-- Plant Manager Performance -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-warning text-dark">
                <h5 class="card-title mb-0">
                    <i class="fas fa-user-tie"></i> Plant Manager Performance
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Plant Manager</th>
                                <th>Filter Plant</th>
                                <th>Delivery Boys</th>
                                <th>Total Orders</th>
                                <th>Completed</th>
                                <th>Success Rate</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $plantManagers = $db->getConnection()->query("
                                SELECT u.id, u.phone, p.name as plant_name, 
                                       COALESCE(p.manager_name, 'Not Assigned') as manager_name,
                                       (SELECT COUNT(*) FROM delivery_boy_profiles WHERE filter_plant = p.name) as delivery_boys,
                                       (SELECT COUNT(*) FROM orders WHERE filter_plant = p.name) as total_orders,
                                       (SELECT COUNT(*) FROM orders WHERE filter_plant = p.name AND status = 'completed') as completed_orders
                                FROM filter_plants p
                                LEFT JOIN users u ON p.plant_manager_id = u.id
                                ORDER BY p.name
                            ")->fetchAll();
                            
                            foreach ($plantManagers as $manager): ?>
                                <tr>
                                    <td>
                                        <?php if ($manager['manager_name'] !== 'Not Assigned'): ?>
                                            <strong><?php echo $manager['manager_name']; ?></strong>
                                            <br><small class="text-muted"><?php echo $manager['phone']; ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">Not assigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $manager['plant_name']; ?></td>
                                    <td><?php echo $manager['delivery_boys']; ?></td>
                                    <td><?php echo $manager['total_orders']; ?></td>
                                    <td><?php echo $manager['completed_orders']; ?></td>
                                    <td>
                                        <?php 
                                        $success_rate = $manager['total_orders'] > 0 ? ($manager['completed_orders'] / $manager['total_orders']) * 100 : 0;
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

<!-- Payment Reports -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-success text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-money-bill-wave"></i> Payment Reports
                </h5>
            </div>
            <div class="card-body">
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body text-center py-3">
                                <h4 class="text-primary">
                                    $<?php 
                                    $totalPayments = $db->getConnection()->query("SELECT SUM(amount) as total FROM delivery_boy_payments")->fetch()['total'] ?? 0;
                                    echo number_format($totalPayments, 2);
                                    ?>
                                </h4>
                                <small>Total Payments</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body text-center py-3">
                                <h4 class="text-success">
                                    $<?php 
                                    $paidAmount = $db->getConnection()->query("SELECT SUM(amount) as total FROM delivery_boy_payments WHERE status = 'paid'")->fetch()['total'] ?? 0;
                                    echo number_format($paidAmount, 2);
                                    ?>
                                </h4>
                                <small>Total Paid</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body text-center py-3">
                                <h4 class="text-warning">
                                    $<?php 
                                    $pendingAmount = $db->getConnection()->query("SELECT SUM(amount) as total FROM delivery_boy_payments WHERE status = 'pending'")->fetch()['total'] ?? 0;
                                    echo number_format($pendingAmount, 2);
                                    ?>
                                </h4>
                                <small>Pending Payment</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-light">
                            <div class="card-body text-center py-3">
                                <h4 class="text-info">
                                    <?php 
                                    $totalRecords = $db->getConnection()->query("SELECT COUNT(*) as total FROM delivery_boy_payments")->fetch()['total'] ?? 0;
                                    echo $totalRecords;
                                    ?>
                                </h4>
                                <small>Payment Records</small>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Delivery Boy</th>
                                <th>Total Earnings</th>
                                <th>Paid</th>
                                <th>Pending</th>
                                <th>Delivery Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $deliveryBoyPayments = $db->getConnection()->query("
                                SELECT d.full_name,
                                       SUM(p.amount) as total_earnings,
                                       SUM(CASE WHEN p.status = 'paid' THEN p.amount ELSE 0 END) as paid_amount,
                                       SUM(CASE WHEN p.status = 'pending' THEN p.amount ELSE 0 END) as pending_amount,
                                       COUNT(p.id) as delivery_count
                                FROM delivery_boy_profiles d
                                LEFT JOIN delivery_boy_payments p ON d.user_id = p.delivery_boy_id
                                GROUP BY d.user_id
                                ORDER BY total_earnings DESC
                            ")->fetchAll();
                            
                            foreach ($deliveryBoyPayments as $boy): ?>
                                <tr>
                                    <td><?php echo $boy['full_name']; ?></td>
                                    <td>$<?php echo number_format($boy['total_earnings'] ?? 0, 2); ?></td>
                                    <td>$<?php echo number_format($boy['paid_amount'] ?? 0, 2); ?></td>
                                    <td>$<?php echo number_format($boy['pending_amount'] ?? 0, 2); ?></td>
                                    <td><?php echo $boy['delivery_count']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>