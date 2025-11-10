<?php
require_once '../includes/auth_check.php';

if (getUserType() !== 'admin') {
    redirect('../index.php');
}

$db = Database::getInstance();

// Handle plant actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_plant'])) {
        $name = sanitizeInput($_POST['name']);
        $address = sanitizeInput($_POST['address']);
        $contact_phone = sanitizeInput($_POST['contact_phone']);
        $manager_name = sanitizeInput($_POST['manager_name']);
        $colonies_covered = json_encode($_POST['colonies'] ?? []);
        
        if (empty($name) || empty($address)) {
            $error = "Plant name and address are required";
        } else {
            $stmt = $db->getConnection()->prepare(
                "INSERT INTO filter_plants (name, address, contact_phone, manager_name, colonies_covered) VALUES (?, ?, ?, ?, ?)"
            );
            if ($stmt->execute([$name, $address, $contact_phone, $manager_name, $colonies_covered])) {
                $success = "Filter plant '$name' added successfully!";
            } else {
                $error = "Failed to add filter plant. It might already exist.";
            }
        }
    } elseif (isset($_POST['edit_plant'])) {
        $plantId = intval($_POST['plant_id']);
        $name = sanitizeInput($_POST['name']);
        $address = sanitizeInput($_POST['address']);
        $contact_phone = sanitizeInput($_POST['contact_phone']);
        $manager_name = sanitizeInput($_POST['manager_name']);
        $colonies_covered = json_encode($_POST['colonies'] ?? []);
        
        $stmt = $db->getConnection()->prepare(
            "UPDATE filter_plants SET name = ?, address = ?, contact_phone = ?, manager_name = ?, colonies_covered = ? WHERE id = ?"
        );
        if ($stmt->execute([$name, $address, $contact_phone, $manager_name, $colonies_covered, $plantId])) {
            $success = "Filter plant updated successfully!";
        } else {
            $error = "Failed to update filter plant.";
        }
    } elseif (isset($_POST['toggle_plant'])) {
        $plantId = intval($_POST['plant_id']);
        $currentStatus = $db->getConnection()->query("SELECT is_active FROM filter_plants WHERE id = $plantId")->fetch()['is_active'];
        $newStatus = $currentStatus ? 0 : 1;
        
        $stmt = $db->getConnection()->prepare("UPDATE filter_plants SET is_active = ? WHERE id = ?");
        if ($stmt->execute([$newStatus, $plantId])) {
            $success = "Filter plant status updated successfully!";
        } else {
            $error = "Failed to update filter plant status.";
        }
    } elseif (isset($_POST['delete_plant'])) {
        $plantId = intval($_POST['plant_id']);
        
        // Check if plant is being used by any delivery boys
        $inUse = $db->getConnection()->query(
            "SELECT COUNT(*) as count FROM delivery_boy_profiles WHERE filter_plant = (SELECT name FROM filter_plants WHERE id = $plantId)"
        )->fetch()['count'];
        
        if ($inUse > 0) {
            $error = "Cannot delete filter plant. It is currently assigned to $inUse delivery boy(s).";
        } else {
            $stmt = $db->getConnection()->prepare("DELETE FROM filter_plants WHERE id = ?");
            if ($stmt->execute([$plantId])) {
                $success = "Filter plant deleted successfully!";
            } else {
                $error = "Failed to delete filter plant.";
            }
        }
    }
}

// Get all filter plants
$plants = $db->getConnection()->query("SELECT * FROM filter_plants ORDER BY name")->fetchAll();

// Get all colonies for the form
$colonies = $db->getConnection()->query("SELECT * FROM colonies ORDER BY name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Filter Plants - <?php echo APP_NAME; ?></title>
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
                <!-- Add/Edit Filter Plant Form -->
                <div class="card shadow mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-plus-circle"></i> 
                            <span id="formTitle">Add New Filter Plant</span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (isset($success)): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" id="plantForm">
                            <input type="hidden" name="plant_id" id="plant_id">
                            
                            <div class="mb-3">
                                <label for="name" class="form-label">Plant Name *</label>
                                <input type="text" class="form-control" id="name" name="name" required 
                                       placeholder="Enter plant name (e.g., Pure Water Plant - Downtown)">
                            </div>
                            
                            <div class="mb-3">
                                <label for="address" class="form-label">Address *</label>
                                <textarea class="form-control" id="address" name="address" rows="3" required 
                                          placeholder="Full address of the filter plant"></textarea>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="contact_phone" class="form-label">Contact Phone</label>
                                        <input type="tel" class="form-control" id="contact_phone" name="contact_phone" 
                                               placeholder="+1234567890">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="manager_name" class="form-label">Manager Name</label>
                                        <input type="text" class="form-control" id="manager_name" name="manager_name" 
                                               placeholder="Name of plant manager">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="colonies" class="form-label">Colonies Covered</label>
                                <select class="form-select" id="colonies" name="colonies[]" multiple size="4">
                                    <?php foreach ($colonies as $colony): ?>
                                        <option value="<?php echo $colony['name']; ?>">
                                            <?php echo $colony['name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Hold Ctrl/Cmd to select multiple colonies</small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" name="add_plant" id="submitButton" class="btn btn-success">
                                    <i class="fas fa-plus"></i> Add Filter Plant
                                </button>
                                <button type="button" id="cancelEdit" class="btn btn-secondary" style="display: none;">
                                    <i class="fas fa-times"></i> Cancel Edit
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <!-- Filter Plants List -->
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-industry"></i> Filter Plants
                            <span class="badge bg-light text-dark ms-2"><?php echo count($plants); ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Address</th>
                                        <th>Colonies</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($plants as $plant): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo $plant['name']; ?></strong>
                                                <?php if ($plant['manager_name']): ?>
                                                    <br><small class="text-muted">Manager: <?php echo $plant['manager_name']; ?></small>
                                                <?php endif; ?>
                                                <?php if ($plant['contact_phone']): ?>
                                                    <br><small class="text-muted"><?php echo $plant['contact_phone']; ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small><?php echo substr($plant['address'], 0, 50); ?>...</small>
                                            </td>
                                            <td>
                                                <?php 
                                                $colonies_list = json_decode($plant['colonies_covered'], true) ?: [];
                                                if (!empty($colonies_list)) {
                                                    echo '<small>' . implode(', ', $colonies_list) . '</small>';
                                                } else {
                                                    echo '<span class="text-muted">No colonies</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $plant['is_active'] ? 'bg-success' : 'bg-danger'; ?>">
                                                    <?php echo $plant['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <button class="btn btn-info edit-plant" 
                                                            data-plant-id="<?php echo $plant['id']; ?>"
                                                            data-plant-name="<?php echo $plant['name']; ?>"
                                                            data-plant-address="<?php echo $plant['address']; ?>"
                                                            data-plant-phone="<?php echo $plant['contact_phone']; ?>"
                                                            data-plant-manager="<?php echo $plant['manager_name']; ?>"
                                                            data-plant-colonies='<?php echo $plant['colonies_covered']; ?>'>
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="plant_id" value="<?php echo $plant['id']; ?>">
                                                        <button type="submit" name="toggle_plant" class="btn btn-<?php echo $plant['is_active'] ? 'warning' : 'success'; ?>">
                                                            <i class="fas fa-<?php echo $plant['is_active'] ? 'pause' : 'play'; ?>"></i>
                                                        </button>
                                                    </form>
                                                    
                                                    <form method="POST" class="d-inline" 
                                                          onsubmit="return confirm('Are you sure you want to delete this filter plant?');">
                                                        <input type="hidden" name="plant_id" value="<?php echo $plant['id']; ?>">
                                                        <button type="submit" name="delete_plant" class="btn btn-danger">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    
                                    <?php if (empty($plants)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">
                                                <i class="fas fa-industry fa-3x mb-3"></i>
                                                <p>No filter plants found</p>
                                                <a href="#" class="btn btn-primary" onclick="document.getElementById('name').focus();">
                                                    <i class="fas fa-plus"></i> Add First Filter Plant
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics -->
                <div class="card shadow mt-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-chart-pie"></i> Plant Statistics
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6">
                                <div class="card bg-light">
                                    <div class="card-body py-3">
                                        <h4 class="text-primary"><?php echo count($plants); ?></h4>
                                        <small>Total Plants</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="card bg-light">
                                    <div class="card-body py-3">
                                        <h4 class="text-success">
                                            <?php 
                                            $active_plants = array_filter($plants, function($plant) {
                                                return $plant['is_active'];
                                            });
                                            echo count($active_plants);
                                            ?>
                                        </h4>
                                        <small>Active Plants</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        // Edit plant functionality
        document.addEventListener('DOMContentLoaded', function() {
            const editButtons = document.querySelectorAll('.edit-plant');
            const formTitle = document.getElementById('formTitle');
            const submitButton = document.getElementById('submitButton');
            const cancelButton = document.getElementById('cancelEdit');
            const plantForm = document.getElementById('plantForm');
            const plantIdInput = document.getElementById('plant_id');
            const nameInput = document.getElementById('name');
            const addressInput = document.getElementById('address');
            const phoneInput = document.getElementById('contact_phone');
            const managerInput = document.getElementById('manager_name');
            const coloniesSelect = document.getElementById('colonies');
            
            editButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const plantId = this.getAttribute('data-plant-id');
                    const plantName = this.getAttribute('data-plant-name');
                    const plantAddress = this.getAttribute('data-plant-address');
                    const plantPhone = this.getAttribute('data-plant-phone') || '';
                    const plantManager = this.getAttribute('data-plant-manager') || '';
                    const plantColonies = JSON.parse(this.getAttribute('data-plant-colonies') || '[]');
                    
                    // Fill form with plant data
                    plantIdInput.value = plantId;
                    nameInput.value = plantName;
                    addressInput.value = plantAddress;
                    phoneInput.value = plantPhone;
                    managerInput.value = plantManager;
                    
                    // Clear and set colonies
                    Array.from(coloniesSelect.options).forEach(option => {
                        option.selected = plantColonies.includes(option.value);
                    });
                    
                    // Change form to edit mode
                    formTitle.textContent = 'Edit Filter Plant';
                    submitButton.innerHTML = '<i class="fas fa-save"></i> Update Filter Plant';
                    submitButton.name = 'edit_plant';
                    submitButton.classList.remove('btn-success');
                    submitButton.classList.add('btn-primary');
                    cancelButton.style.display = 'block';
                    
                    // Scroll to form
                    document.getElementById('plantForm').scrollIntoView({ behavior: 'smooth' });
                });
            });
            
            // Cancel edit
            cancelButton.addEventListener('click', function() {
                resetForm();
            });
            
            // Form reset on successful submission
            <?php if (isset($success)): ?>
                resetForm();
            <?php endif; ?>
            
            function resetForm() {
                plantForm.reset();
                plantIdInput.value = '';
                formTitle.textContent = 'Add New Filter Plant';
                submitButton.innerHTML = '<i class="fas fa-plus"></i> Add Filter Plant';
                submitButton.name = 'add_plant';
                submitButton.classList.remove('btn-primary');
                submitButton.classList.add('btn-success');
                cancelButton.style.display = 'none';
                
                // Clear colony selections
                Array.from(coloniesSelect.options).forEach(option => {
                    option.selected = false;
                });
            }
        });
    </script>
</body>
</html>