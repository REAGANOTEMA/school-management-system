<?php
session_start();

// Check if already logged in
if (isset($_SESSION['bursar_access']) && $_SESSION['bursar_access'] === true) {
    header("Location: index.php");
    exit();
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];
    
    // Database connection - try common XAMPP passwords
    $passwords = ['', 'root', 'password', ''];
    $conn = null;
    
    foreach ($passwords as $pwd) {
        $conn = new mysqli('localhost', 'root', $pwd, 'school_management');
        if ($conn->connect_error === null) {
            break;
        }
        $conn = null;
    }
    
    if ($conn === null || $conn->connect_error) {
        die("Connection failed: Please check MySQL password. Common passwords: '', 'root', 'password'. Error: " . ($conn ? $conn->connect_error : "No valid password found"));
    }
    
    // Prepare statement to prevent SQL injection
    $stmt = $conn->prepare("SELECT id, username, password, role, first_name, last_name, email, status FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify password
        if (password_verify($password, $user['password'])) {
            // Check if user is active
            if ($user['status'] === 'active') {
                // Check if user has bursar access
                $allowed_roles = ['bursar', 'admin', 'superadmin'];
                if (in_array($user['role'], $allowed_roles)) {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['first_name'] = $user['first_name'];
                    $_SESSION['last_name'] = $user['last_name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['bursar_access'] = true;
                    
                    // Update last login
                    $update_stmt = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $update_stmt->bind_param("i", $user['id']);
                    $update_stmt->execute();
                    
                    $_SESSION['success'] = "Welcome to the Bursar Dashboard, " . $user['first_name'] . "!";
                    header("Location: index.php");
                    exit();
                } else {
                    $_SESSION['error'] = "Access denied. You don't have permission to access the Bursar Dashboard.";
                }
            } else {
                $_SESSION['error'] = "Your account is inactive. Please contact the administrator.";
            }
        } else {
            $_SESSION['error'] = "Invalid username or password.";
        }
    } else {
        $_SESSION['error'] = "Invalid username or password.";
    }
    
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bursar Login - Iganga School of Nursing and Midwifery</title>
    <link rel="shortcut icon" href="../images/school-logo.png">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/premium-theme.css">
    <link rel="stylesheet" href="css/bursar-login.css">
    <link rel="stylesheet" href="../css/oranbyte-google-translator.css">
    <script src="../js/oranbyte-google-translator.js"></script>
</head>
<body class="stripe-diagonal">
    <div class="login-container">
        <div class="login-card stripe-vertical">
            <div class="login-header">
                <div class="logo-section">
                    <img src="../images/school-logo.png" alt="School Logo" class="login-logo gold-glow">
                    <h1 class="login-title gold-glow">Bursar Dashboard</h1>
                    <p class="login-subtitle">Iganga School of Nursing and Midwifery</p>
                </div>
            </div>

            <!-- Error/Success Messages -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger stripe-horizontal">
                    <i class="fa-solid fa-exclamation-circle"></i>
                    <span><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success stripe-horizontal">
                    <i class="fa-solid fa-check-circle"></i>
                    <span><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="login-form">
                <div class="form-group">
                    <label class="form-label">
                        <i class="fa-solid fa-user"></i>
                        Username
                    </label>
                    <input type="text" name="username" class="form-control" placeholder="Enter your username" required>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fa-solid fa-lock"></i>
                        Password
                    </label>
                    <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <i class="fa-solid fa-eye" id="toggleIcon"></i>
                    </button>
                </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember">
                        <span>Remember me</span>
                    </label>
                    <a href="forgot-password.php" class="forgot-password">Forgot password?</a>
                </div>

                <button type="submit" class="btn btn-primary login-btn">
                    <i class="fa-solid fa-sign-in-alt"></i>
                    Sign In
                </button>
            </form>

            <div class="login-footer">
                <div class="security-info">
                    <i class="fa-solid fa-shield-alt"></i>
                    <span>Secure login with encrypted connection</span>
                </div>
                <div class="support-info">
                    <i class="fa-solid fa-headset"></i>
                    <span>Need help? Contact IT Support</span>
                </div>
            </div>
        </div>

        <div class="login-sidebar stripe-horizontal">
            <div class="sidebar-content">
                <h2 class="sidebar-title gold-glow">Financial Management System</h2>
                <p class="sidebar-description">
                    Comprehensive financial management solution for Iganga School of Nursing and Midwifery
                </p>
                
                <div class="features-list">
                    <div class="feature-item">
                        <i class="fa-solid fa-credit-card gold-glow"></i>
                        <span>Fee Management</span>
                    </div>
                    <div class="feature-item">
                        <i class="fa-solid fa-money-bill-wave red-glow"></i>
                        <span>Payment Processing</span>
                    </div>
                    <div class="feature-item">
                        <i class="fa-solid fa-chart-line gold-glow"></i>
                        <span>Financial Reports</span>
                    </div>
                    <div class="feature-item">
                        <i class="fa-solid fa-piggy-bank red-glow"></i>
                        <span>Budget Management</span>
                    </div>
                    <div class="feature-item">
                        <i class="fa-solid fa-users gold-glow"></i>
                        <span>Payroll System</span>
                    </div>
                    <div class="feature-item">
                        <i class="fa-solid fa-box red-glow"></i>
                        <span>Asset Tracking</span>
                    </div>
                </div>

                <div class="system-info">
                    <div class="info-item">
                        <i class="fa-solid fa-lock"></i>
                        <span>Secure & Encrypted</span>
                    </div>
                    <div class="info-item">
                        <i class="fa-solid fa-clock"></i>
                        <span>24/7 Access</span>
                    </div>
                    <div class="info-item">
                        <i class="fa-solid fa-mobile-alt"></i>
                        <span>Mobile Friendly</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.querySelector('input[name="password"]');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Auto-focus username field
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelector('input[name="username"]').focus();
        });

        // Add loading state to login button
        document.querySelector('.login-form').addEventListener('submit', function() {
            const loginBtn = document.querySelector('.login-btn');
            loginBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Signing in...';
            loginBtn.disabled = true;
        });
    </script>
</body>
</html>
