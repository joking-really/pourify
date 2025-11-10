<?php
require_once '../includes/auth_check.php';

if (getUserType() !== 'admin') {
    redirect('../index.php');
}

$db = Database::getInstance();

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_user'])) {
        $userId = intval($_POST['user_id']);
        $stmt = $db->getConnection()->prepare("DELETE FROM users WHERE id = ?");
        if ($stmt->execute([$userId])) {
            $success = "User deleted successfully!";
        } else {
            $error = "Failed to delete user.";
        }
    } elseif (isset($_POST['toggle_status'])) {
        $userId = intval($_POST['user_id']);
        $currentStatus = $db->getConnection()->query("SELECT is_active FROM users WHERE id = $userId")->fetch()['is_active'];
        $newStatus = $currentStatus ? 0 : 1;
        
        $stmt = $db->getConnection()->prepare("UPDATE users SET is_active = ? WHERE id = ?");
        if ($stmt->execute([$newStatus, $userId])) {
            $success = "User status updated successfully!";
        } else {
            $error = "Failed to update user status.";
        }
    }
}

// Get all users with their profiles
$users = $db->getConnection()->query("
    SELECT u.*, 
           COALESCE(cp.full_name, dbp.full_name) as full_name,
           cp.address,
           cp.colony,
           dbp.colonies as delivery_colonies,
           dbp.filter_plant,
           dbp.capacity
    FROM users u
    LEFT JOIN customer_profiles cp ON u.id = cp.user_id
    LEFT JOIN delivery_boy_profiles dbp ON u.id = dbp.user_id
    ORDER BY u.created_at DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - <?php echo APP_NAME; ?></title>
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
                <a href="create_user.php" class="btn btn-success btn-sm me-2">
                    <i class="fas fa-user-plus"></i> Create User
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
                    <i class="fas fa-users"></i> Manage Users
                    <span class="badge bg-light text-dark ms-2"><?php echo count($users); ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Phone</th>
                                <th>Type</th>
                                <th>Name</th>
                                <th>Details</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo $user['phone']; ?></td>
                                    <td>
                                        <span class="badge 
                                            <?php echo $user['user_type'] === 'admin' ? 'bg-danger' : 
                                                  ($user['user_type'] === 'delivery_boy' ? 'bg-warning' : 
                                                  ($user['user_type'] === 'plant_manager' ? 'bg-info' : 'bg-primary')); ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $user['user_type'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $user['full_name'] ?: '<span class="text-muted">No profile</span>'; ?></td>
                                    <td>
                                        <?php if ($user['user_type'] === 'customer' && $user['address']): ?>
                                            <small>
                                                <strong>Address:</strong> <?php echo $user['address']; ?><br>
                                                <strong>Colony:</strong> <?php echo $user['colony']; ?>
                                            </small>
                                        <?php elseif ($user['user_type'] === 'delivery_boy' && $user['delivery_colonies']): ?>
                                            <small>
                                                <strong>Plant:</strong> <?php echo $user['filter_plant']; ?><br>
                                                <strong>Colonies:</strong> <?php echo implode(', ', json_decode($user['delivery_colonies'], true) ?: []); ?>
                                            </small>
                                        <?php elseif ($user['user_type'] === 'plant_manager'): ?>
                                            <small>
                                                <?php
                                                $managedPlant = $db->getConnection()->query(
                                                    "SELECT name FROM filter_plants WHERE plant_manager_id = {$user['id']}"
                                                )->fetch();
                                                ?>
                                                <strong>Managed Plant:</strong> 
                                                <?php echo $managedPlant ? $managedPlant['name'] : '<span class="text-muted">Not assigned</span>'; ?>
                                            </small>
                                        <?php else: ?>
                                            <span class="text-muted">No details</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $user['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" name="toggle_status" class="btn btn-<?php echo $user['is_active'] ? 'warning' : 'success'; ?>">
                                                    <i class="fas fa-<?php echo $user['is_active'] ? 'pause' : 'play'; ?>"></i>
                                                </button>
                                            </form>
                                            <?php if ($user['user_type'] !== 'admin'): ?>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" name="delete_user" class="btn btn-danger">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>