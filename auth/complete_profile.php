<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isLoggedIn()) {
    redirect('login.php');
}

$db = Database::getInstance();
$userId = $_SESSION['user_id'];
$userType = $_SESSION['user_type'];

// Check if profile already exists
if ($userType === 'customer') {
    $profile = $db->getCustomerProfile($userId);
} else {
    $profile = $db->getDeliveryBoyProfile($userId);
}

if ($profile) {
    // Redirect based on user type
    if ($userType === 'customer') {
        redirect('../customer/dashboard.php');
    } else {
        redirect('../delivery/dashboard.php');
    }
}

// Get all colonies for dropdowns
$colonies = $db->getConnection()->query("SELECT * FROM colonies ORDER BY name")->fetchAll();
$filterPlants = $db->getFilterPlants(true); // Only active plants

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = sanitizeInput($_POST['full_name']);
    
    if ($userType === 'customer') {
        $address = sanitizeInput($_POST['address']);
        $colony = sanitizeInput($_POST['colony']);
        $consumption = sanitizeInput($_POST['expected_consumption']);
        
        if (empty($fullName) || empty($address) || empty($colony)) {
            $error = 'All fields are required';
        } else {
            if ($db->createCustomerProfile($userId, $fullName, $address, $colony, $consumption)) {
                // Redirect to appropriate dashboard
                redirect('../customer/dashboard.php');
            } else {
                $error = 'Failed to create profile. Please try again.';
            }
        }
    } else {
        $selectedColonies = $_POST['colonies'] ?? [];
        $filterPlant = sanitizeInput($_POST['filter_plant']);
        $capacity = intval($_POST['capacity']);
        
        if (empty($fullName) || empty($selectedColonies) || empty($filterPlant)) {
            $error = 'All fields are required';
        } else {
            $coloniesJson = json_encode($selectedColonies);
            $stmt = $db->getConnection()->prepare(
                "INSERT INTO delivery_boy_profiles (user_id, full_name, colonies, filter_plant, capacity) VALUES (?, ?, ?, ?, ?)"
            );
            if ($stmt->execute([$userId, $fullName, $coloniesJson, $filterPlant, $capacity])) {
                redirect('../delivery/dashboard.php');
            } else {
                $error = 'Failed to create profile. Please try again.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Profile - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .profile-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .profile-card {
            width: 100%;
            max-width: 600px;
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .user-type-badge {
            font-size: 0.9em;
            padding: 0.5em 1em;
        }
        .form-section {
            border-left: 4px solid #0d6efd;
            padding-left: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="profile-card card">
            <div class="card-header bg-primary text-white text-center position-relative">
                <h4 class="mb-0">Complete Your Profile</h4>
                <span class="user-type-badge badge bg-light text-dark position-absolute top-50 end-0 translate-middle-y me-3">
                    <?php echo ucfirst($userType); ?>
                </span>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> 
                    Please complete your profile to start using <?php echo APP_NAME; ?>
                </div>
                
                <form method="POST" action="">
                    <!-- Basic Information -->
                    <div class="form-section">
                        <h6 class="text-primary mb-3">
                            <i class="fas fa-user"></i> Basic Information
                        </h6>
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Full Name *</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   value="<?php echo $_POST['full_name'] ?? ''; ?>" required
                                   placeholder="Enter your full name">
                        </div>
                    </div>
                    
                    <?php if ($userType === 'customer'): ?>
                        <!-- Customer Specific Fields -->
                        <div class="form-section">
                            <h6 class="text-success mb-3">
                                <i class="fas fa-home"></i> Address Information
                            </h6>
                            <div class="mb-3">
                                <label for="address" class="form-label">Address *</label>
                                <textarea class="form-control" id="address" name="address" rows="3" required 
                                          placeholder="Enter your complete address"><?php echo $_POST['address'] ?? ''; ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label for="colony" class="form-label">Colony/Area *</label>
                                <select class="form-select" id="colony" name="colony" required>
                                    <option value="">Select Your Colony</option>
                                    <?php foreach ($colonies as $colony): ?>
                                        <option value="<?php echo $colony['name']; ?>" 
                                            <?php echo ($_POST['colony'] ?? '') === $colony['name'] ? 'selected' : ''; ?>>
                                            <?php echo $colony['name']; ?>
                                            <?php if ($colony['description']): ?>
                                                - <?php echo $colony['description']; ?>
                                            <?php endif; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="expected_consumption" class="form-label">Expected Monthly Consumption *</label>
                                <select class="form-select" id="expected_consumption" name="expected_consumption" required>
                                    <option value="">Select Your Consumption</option>
                                    <option value="5-10" <?php echo ($_POST['expected_consumption'] ?? '') === '5-10' ? 'selected' : ''; ?>>5-10 Bottles</option>
                                    <option value="11-20" <?php echo ($_POST['expected_consumption'] ?? '') === '11-20' ? 'selected' : ''; ?>>11-20 Bottles</option>
                                    <option value="20+" <?php echo ($_POST['expected_consumption'] ?? '') === '20+' ? 'selected' : ''; ?>>20+ Bottles</option>
                                </select>
                                <small class="form-text text-muted">This helps us serve you better</small>
                            </div>
                        </div>
                        
                    <?php else: ?>
                        <!-- Delivery Boy Specific Fields -->
                        <div class="form-section">
                            <h6 class="text-warning mb-3">
                                <i class="fas fa-map-marker-alt"></i> Service Area
                            </h6>
                            <div class="mb-3">
                                <label for="colonies" class="form-label">Colonies Covered *</label>
                                <select class="form-select" id="colonies" name="colonies[]" multiple required size="5">
                                    <?php foreach ($colonies as $colony): ?>
                                        <option value="<?php echo $colony['name']; ?>" 
                                            <?php echo in_array($colony['name'], $_POST['colonies'] ?? []) ? 'selected' : ''; ?>>
                                            <?php echo $colony['name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="form-text text-muted">Hold Ctrl/Cmd to select multiple colonies. These are the areas where you'll deliver water.</small>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h6 class="text-info mb-3">
                                <i class="fas fa-industry"></i> Work Information
                            </h6>
                            <div class="mb-3">
                                <label for="filter_plant" class="form-label">Assigned Filter Plant *</label>
                                <select class="form-select" id="filter_plant" name="filter_plant" required>
                                    <option value="">Select Your Filter Plant</option>
                                    <?php foreach ($filterPlants as $plant): ?>
                                        <option value="<?php echo $plant['name']; ?>" 
                                            <?php echo ($_POST['filter_plant'] ?? '') === $plant['name'] ? 'selected' : ''; ?>>
                                            <?php echo $plant['name']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="capacity" class="form-label">Daily Capacity (bottles) *</label>
                                <input type="number" class="form-control" id="capacity" name="capacity" 
                                       value="<?php echo $_POST['capacity'] ?? 50; ?>" min="1" max="200" required>
                                <small class="form-text text-muted">Maximum number of bottles you can deliver in a day</small>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-success btn-lg w-100 py-2">
                        <i class="fas fa-check-circle"></i> Complete Profile & Continue
                    </button>
                    
                    <div class="text-center mt-3">
                        <small class="text-muted">
                            You'll be redirected to your dashboard after completing your profile
                        </small>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add some interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Add focus styling to form sections
            const inputs = document.querySelectorAll('input, select, textarea');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('bg-light', 'rounded', 'p-2');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('bg-light', 'rounded', 'p-2');
                });
            });
            
            // Show selected colonies count for delivery boys
            const coloniesSelect = document.getElementById('colonies');
            if (coloniesSelect) {
                function updateColoniesCount() {
                    const selectedCount = coloniesSelect.selectedOptions.length;
                    const label = coloniesSelect.previousElementSibling;
                    const originalText = 'Colonies Covered *';
                    label.textContent = `${originalText} (${selectedCount} selected)`;
                }
                
                coloniesSelect.addEventListener('change', updateColoniesCount);
                updateColoniesCount(); // Initial count
            }
            
            // Capacity input validation
            const capacityInput = document.getElementById('capacity');
            if (capacityInput) {
                capacityInput.addEventListener('input', function() {
                    if (this.value < 1) this.value = 1;
                    if (this.value > 200) this.value = 200;
                });
            }
        });
    </script>
</body>
</html>