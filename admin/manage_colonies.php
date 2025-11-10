<?php
require_once '../includes/auth_check.php';

if (getUserType() !== 'admin') {
    redirect('../index.php');
}

$db = Database::getInstance();

// Handle colony actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_colony'])) {
        $name = sanitizeInput($_POST['name']);
        $description = sanitizeInput($_POST['description']);
        
        $stmt = $db->getConnection()->prepare("INSERT INTO colonies (name, description) VALUES (?, ?)");
        if ($stmt->execute([$name, $description])) {
            $success = "Colony '$name' added successfully!";
        } else {
            $error = "Failed to add colony. It might already exist.";
        }
    } elseif (isset($_POST['delete_colony'])) {
        $colonyId = intval($_POST['colony_id']);
        $stmt = $db->getConnection()->prepare("DELETE FROM colonies WHERE id = ?");
        if ($stmt->execute([$colonyId])) {
            $success = "Colony deleted successfully!";
        } else {
            $error = "Failed to delete colony. It might be in use.";
        }
    }
}

// Get all colonies
$colonies = $db->getConnection()->query("SELECT * FROM colonies ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Colonies - <?php echo APP_NAME; ?></title>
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
        <div class="row">
            <div class="col-lg-6">
                <!-- Add Colony Form -->
                <div class="card shadow mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-plus-circle"></i> Add New Colony
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="name" class="form-label">Colony Name</label>
                                <input type="text" class="form-control" id="name" name="name" required 
                                       placeholder="Enter colony name">
                            </div>
                            <div class="mb-3">
                                <label for="description" class="form-label">Description</label>
                                <textarea class="form-control" id="description" name="description" rows="3" 
                                          placeholder="Optional description of the colony"></textarea>
                            </div>
                            <button type="submit" name="add_colony" class="btn btn-success">
                                <i class="fas fa-plus"></i> Add Colony
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <!-- Colonies List -->
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-map-marker-alt"></i> All Colonies
                            <span class="badge bg-light text-dark ms-2"><?php echo count($colonies); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($colonies as $colony): ?>
                                        <tr>
                                            <td><?php echo $colony['id']; ?></td>
                                            <td><strong><?php echo $colony['name']; ?></strong></td>
                                            <td><?php echo $colony['description'] ?: '<span class="text-muted">No description</span>'; ?></td>
                                            <td><?php echo date('M j, Y', strtotime($colony['created_at'])); ?></td>
                                            <td>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this colony?');">
                                                    <input type="hidden" name="colony_id" value="<?php echo $colony['id']; ?>">
                                                    <button type="submit" name="delete_colony" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>