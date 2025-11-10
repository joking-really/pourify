<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isLoggedIn()) {
    redirect('../index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = sanitizeInput($_POST['phone']);
    $password = $_POST['password'];
    
    if (empty($phone) || empty($password)) {
        $error = 'Phone number and password are required';
    } else {
        $db = Database::getInstance();
        $user = $db->getUserByPhone($phone);
        
        if ($user) {
            // Debug information (remove in production)
            error_log("Login attempt - Phone: $phone, User found: " . ($user ? 'Yes' : 'No'));
            error_log("Stored hash: " . $user['password_hash']);
            error_log("Password verify: " . (password_verify($password, $user['password_hash']) ? 'True' : 'False'));
            error_log("User active: " . ($user['is_active'] ? 'Yes' : 'No'));
            
            if (password_verify($password, $user['password_hash']) && $user['is_active']) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['phone'] = $user['phone'];
                
                // Check if profile is completed (for non-admin users)
                if ($user['user_type'] !== 'admin') {
                    if ($user['user_type'] === 'customer') {
                        $profile = $db->getCustomerProfile($user['id']);
                    } else {
                        $profile = $db->getDeliveryBoyProfile($user['id']);
                    }
                    
                    if (!$profile) {
                        redirect('complete_profile.php');
                        exit;
                    }
                }
                
                // Redirect based on user type
                if ($user['user_type'] === 'customer') {
                    redirect('../customer/dashboard.php');
                } elseif ($user['user_type'] === 'delivery_boy') {
                    redirect('../delivery/dashboard.php');
                } elseif ($user['user_type'] === 'admin') {
                    redirect('../admin/dashboard.php');
                }
                exit;
                
            } else {
                $error = 'Invalid phone number or password';
            }
        } else {
            $error = 'Invalid phone number or password';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .login-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            width: 100%;
            max-width: 400px;
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card card">
            <div class="card-header bg-primary text-white text-center">
                <h4 class="mb-0">Welcome Back</h4>
                <small><?php echo APP_NAME; ?></small>
            </div>
            <div class="card-body p-4">
                <!-- Rest of your login form content remains the same -->
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <!-- Demo Accounts Info -->
                <div class="alert alert-info">
                    <strong>Demo Accounts:</strong><br>
                    Admin: +1234567899 / 123456<br>
                    Customer: +1234567890 / 123456<br>
                    Delivery: +1234567891 / 123456<br>
                    Plant Manager: +1234567898 / manager123
                </div>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" id="phone" name="phone" 
                               value="<?php echo $_POST['phone'] ?? ''; ?>" required 
                               placeholder="+1234567890">
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 mb-3">Login</button>
                    
                    <div class="text-center">
                        <a href="register.php" class="text-decoration-none">Don't have an account? Register</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<!--<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="auth-card card shadow">
                    <div class="card-header bg-primary text-white text-center">
                        <h4 class="mb-0">Welcome Back</h4>
                        <small><?php echo APP_NAME; ?></small>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                         Demo Accounts Info -->
                     <!--   <div class="alert alert-info">
                            <strong>Demo Accounts:</strong><br>
                            Admin: +1234567899 / 123456<br>
                            Customer: +1234567890 / 123456<br>
                            Delivery: +1234567891 / 123456
                        </div>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo $_POST['phone'] ?? ''; ?>" required 
                                       placeholder="+1234567890">
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 mb-3">Login</button>
                            
                            <div class="text-center">
                                <a href="register.php" class="text-decoration-none">Don't have an account? Register</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> -->