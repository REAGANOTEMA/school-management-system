<?php
// Error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Session management
session_start();

// Include required files
require_once 'config/database.php';
require_once 'classes/Auth.php';

// Initialize database and auth
try {
    $database = new Database();
    $auth = new Auth($database);
} catch (Exception $e) {
    $error = "System initialization failed. Please contact administrator.";
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_submit'])) {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Security token mismatch. Please try again.";
    } else {
        // Sanitize and validate inputs
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        
        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (empty($password)) {
            $error = "Please enter your password.";
        } else {
            // Attempt login
            $result = $auth->login($email, $password);
            
            if ($result['success']) {
                // Clear session data
                unset($_SESSION['csrf_token']);
                
                // Redirect based on role
                switch ($result['user']['role']) {
                    case 'student':
                        header('Location: dashboard.php');
                        break;
                    case 'lecturer':
                        header('Location: ../lecturer/dashboard.php');
                        break;
                    case 'warden':
                    case 'matron':
                        header('Location: ../warden/dashboard.php');
                        break;
                    case 'admin':
                        header('Location: ../admin/dashboard.php');
                        break;
                    default:
                        header('Location: dashboard.php');
                }
                exit();
            } else {
                $error = $result['message'];
            }
        }
    }
}

// Generate CSRF token
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Portal Login - ISNM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0a1628;
            --secondary-color: #FFD700;
            --accent-color: #1e3a5f;
            --success-color: #28a745;
            --danger-color: #dc3545;
            --warning-color: #ffc107;
            --text-light: #ffffff;
            --text-dark: #333333;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }
        
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('../images/school-logo.jpeg') center/cover;
            opacity: 0.03;
            z-index: -1;
        }
        
        .login-container {
            width: 100%;
            max-width: 1200px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 25px;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            width: 100%;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: slideIn 0.6s ease-out;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: var(--text-light);
            padding: 50px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .login-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url('../images/school-logo.jpeg') center/contain no-repeat;
            opacity: 0.05;
            animation: rotate 60s linear infinite;
        }
        
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .school-logo-main {
            width: 120px;
            height: 120px;
            margin-bottom: 25px;
            border-radius: 50%;
            border: 4px solid var(--secondary-color);
            box-shadow: 0 8px 25px rgba(255, 215, 0, 0.3);
            position: relative;
            z-index: 2;
            animation: pulse 2s ease-in-out infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }
        
        .login-header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 15px;
            color: var(--secondary-color);
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
            position: relative;
            z-index: 2;
        }
        
        .login-header .subtitle {
            font-size: 1.2rem;
            opacity: 0.95;
            margin-bottom: 10px;
            position: relative;
            z-index: 2;
        }
        
        .login-header .tagline {
            font-size: 0.9rem;
            opacity: 0.8;
            font-style: italic;
            position: relative;
            z-index: 2;
        }
        
        .login-body {
            padding: 50px;
            position: relative;
        }
        
        .login-body::before {
            content: '';
            position: absolute;
            top: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            background: url('../images/school-logo.jpeg') center/contain no-repeat;
            opacity: 0.1;
        }
        
        .form-floating {
            margin-bottom: 25px;
            position: relative;
        }
        
        .form-control {
            border: 2px solid #e0e0e0;
            border-radius: 15px;
            padding: 15px 20px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.9);
        }
        
        .form-control:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.25rem rgba(255, 215, 0, 0.25);
            background: white;
            transform: translateY(-2px);
        }
        
        .form-floating label {
            color: #6c757d;
            font-weight: 500;
        }
        
        .input-group-text {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border: none;
            border-radius: 15px 0 0 15px;
        }
        
        .btn-login {
            background: linear-gradient(135deg, var(--secondary-color) 0%, #fbbf24 100%);
            color: var(--primary-color);
            border: none;
            border-radius: 15px;
            padding: 15px 40px;
            font-size: 1.1rem;
            font-weight: 700;
            width: 100%;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }
        
        .btn-login:hover::before {
            left: 100%;
        }
        
        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(255, 215, 0, 0.4);
        }
        
        .btn-login:active {
            transform: translateY(-1px);
        }
        
        .alert {
            border-radius: 15px;
            border: none;
            padding: 20px;
            margin-bottom: 25px;
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        
        .alert-danger {
            background: linear-gradient(135deg, rgba(220, 53, 69, 0.1) 0%, rgba(220, 53, 69, 0.05) 100%);
            color: var(--danger-color);
            border-left: 5px solid var(--danger-color);
        }
        
        .alert-success {
            background: linear-gradient(135deg, rgba(40, 167, 69, 0.1) 0%, rgba(40, 167, 69, 0.05) 100%);
            color: var(--success-color);
            border-left: 5px solid var(--success-color);
        }
        
        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 40px;
        }
        
        .feature-card {
            background: linear-gradient(135deg, rgba(10, 22, 40, 0.05) 0%, rgba(30, 58, 95, 0.05) 100%);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        .feature-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 15px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .feature-icon.student { background: linear-gradient(135deg, #28a745, #20c997); }
        .feature-icon.lecturer { background: linear-gradient(135deg, #007bff, #6610f2); }
        .feature-icon.warden { background: linear-gradient(135deg, #fd7e14, #e83e8c); }
        .feature-icon.admin { background: linear-gradient(135deg, #dc3545, #6f42c1); }
        
        .feature-title {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .feature-desc {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .footer-info {
            text-align: center;
            margin-top: 40px;
            padding-top: 30px;
            border-top: 1px solid #e9ecef;
        }
        
        .footer-logo {
            width: 40px;
            height: 40px;
            margin-bottom: 15px;
            border-radius: 50%;
            border: 2px solid var(--secondary-color);
        }
        
        .footer-text {
            color: #6c757d;
            font-size: 0.9rem;
            margin-bottom: 10px;
        }
        
        .security-badges {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
        }
        
        .security-badge {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .login-card {
                margin: 10px;
                border-radius: 20px;
            }
            
            .login-body {
                padding: 30px 20px;
            }
            
            .login-header {
                padding: 40px 20px;
            }
            
            .login-header h1 {
                font-size: 2.2rem;
            }
            
            .school-logo-main {
                width: 100px;
                height: 100px;
            }
            
            .feature-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .login-header h1 {
                font-size: 1.8rem;
            }
            
            .btn-login {
                padding: 12px 30px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <img src="../images/school-logo.jpeg" alt="School Logo" class="school-logo-main">
                <h1>Student Portal</h1>
                <p class="subtitle">Iganga School of Nursing & Midwifery</p>
                <p class="tagline">Excellence in Healthcare Education Since 1980</p>
            </div>
            
            <div class="login-body">
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Login Failed:</strong> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="loginForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="form-floating mb-3">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-envelope"></i>
                            </span>
                            <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required autocomplete="email">
                            <label for="email">Email Address</label>
                        </div>
                    </div>
                    
                    <div class="form-floating mb-4">
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Password" required autocomplete="current-password">
                            <label for="password">Password</label>
                        </div>
                    </div>
                    
                    <button type="submit" name="login_submit" class="btn btn-login">
                        <i class="fas fa-sign-in-alt me-2"></i>
                        Sign In to Portal
                    </button>
                </form>
                
                <div class="feature-grid">
                    <div class="feature-card">
                        <div class="feature-icon student">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div class="feature-title">Students</div>
                        <div class="feature-desc">Access academic records, fees, transcripts, and student services</div>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon lecturer">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div class="feature-title">Lecturers</div>
                        <div class="feature-desc">Manage classes, track attendance, and grade student performance</div>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon warden">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <div class="feature-title">Wardens/Matrons</div>
                        <div class="feature-desc">Oversee student welfare, discipline, and residential life</div>
                    </div>
                    
                    <div class="feature-card">
                        <div class="feature-icon admin">
                            <i class="fas fa-user-cog"></i>
                        </div>
                        <div class="feature-title">Administrators</div>
                        <div class="feature-desc">System management, reports, and institutional oversight</div>
                    </div>
                </div>
                
                <div class="footer-info">
                    <img src="../images/school-logo.jpeg" alt="School Logo" class="footer-logo">
                    <div class="footer-text">
                        <strong>Iganga School of Nursing & Midwifery</strong><br>
                        P.O. Box 1234, Iganga, Uganda<br>
                        Tel: +256 123 456 789 | Email: info@isnm.edu.ug
                    </div>
                    
                    <div class="security-badges">
                        <span class="security-badge">
                            <i class="fas fa-lock me-1"></i>Secure Login
                        </span>
                        <span class="security-badge">
                            <i class="fas fa-shield-alt me-1"></i>SSL Protected
                        </span>
                        <span class="security-badge">
                            <i class="fas fa-user-secret me-1"></i>Privacy Protected
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Enhanced login form functionality
        document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.getElementById('loginForm');
            const emailInput = document.getElementById('email');
            const passwordInput = document.getElementById('password');
            const submitBtn = loginForm.querySelector('button[type="submit"]');
            
            // Form validation
            loginForm.addEventListener('submit', function(e) {
                const email = emailInput.value.trim();
                const password = passwordInput.value;
                
                // Client-side validation
                if (!email) {
                    showError('Please enter your email address');
                    emailInput.focus();
                    e.preventDefault();
                    return;
                }
                
                if (!validateEmail(email)) {
                    showError('Please enter a valid email address');
                    emailInput.focus();
                    e.preventDefault();
                    return;
                }
                
                if (!password) {
                    showError('Please enter your password');
                    passwordInput.focus();
                    e.preventDefault();
                    return;
                }
                
                if (password.length < 6) {
                    showError('Password must be at least 6 characters long');
                    passwordInput.focus();
                    e.preventDefault();
                    return;
                }
                
                // Show loading state
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Signing In...';
            });
            
            // Real-time validation feedback
            emailInput.addEventListener('blur', function() {
                if (this.value && !validateEmail(this.value)) {
                    this.classList.add('is-invalid');
                } else {
                    this.classList.remove('is-invalid');
                }
            });
            
            passwordInput.addEventListener('input', function() {
                if (this.value.length >= 6) {
                    this.classList.add('is-valid');
                } else {
                    this.classList.remove('is-valid');
                }
            });
            
            // Auto-hide alerts after 5 seconds
            setTimeout(function() {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(function(alert) {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.remove();
                    }, 500);
                });
            }, 5000);
            
            // Add focus animations
            const inputs = document.querySelectorAll('.form-control');
            inputs.forEach(function(input) {
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'scale(1.02)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'scale(1)';
                });
            });
            
            // Feature cards hover effect
            const featureCards = document.querySelectorAll('.feature-card');
            featureCards.forEach(function(card) {
                card.addEventListener('mouseenter', function() {
                    const icon = this.querySelector('.feature-icon');
                    icon.style.transform = 'scale(1.1) rotate(5deg)';
                });
                
                card.addEventListener('mouseleave', function() {
                    const icon = this.querySelector('.feature-icon');
                    icon.style.transform = 'scale(1) rotate(0deg)';
                });
            });
            
            // Keyboard navigation
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && document.activeElement === emailInput) {
                    e.preventDefault();
                    passwordInput.focus();
                }
            });
            
            // Auto-focus email field on load
            emailInput.focus();
        });
        
        // Email validation function
        function validateEmail(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        }
        
        // Show error message function
        function showError(message) {
            // Remove existing alerts
            const existingAlerts = document.querySelectorAll('.alert');
            existingAlerts.forEach(alert => alert.remove());
            
            // Create new alert
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-danger';
            alertDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle me-2"></i>
                <strong>Login Error:</strong> ${message}
            `;
            
            // Insert at the top of login-body
            const loginBody = document.querySelector('.login-body');
            loginBody.insertBefore(alertDiv, loginBody.firstChild);
            
            // Auto-hide after 5 seconds
            setTimeout(function() {
                alertDiv.style.transition = 'opacity 0.5s';
                alertDiv.style.opacity = '0';
                setTimeout(function() {
                    alertDiv.remove();
                }, 500);
            }, 5000);
            
            // Scroll to top
            loginBody.scrollTop = 0;
        }
        
        // Prevent form resubmission on page refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
        
        // Add loading spinner to buttons on click
        document.querySelectorAll('button').forEach(function(button) {
            button.addEventListener('click', function() {
                if (!this.disabled) {
                    const originalText = this.innerHTML;
                    setTimeout(() => {
                        if (!this.disabled) {
                            this.innerHTML = originalText;
                        }
                    }, 2000);
                }
            });
        });
        
        // Parallax effect on mouse move
        document.addEventListener('mousemove', function(e) {
            const x = e.clientX / window.innerWidth;
            const y = e.clientY / window.innerHeight;
            
            const header = document.querySelector('.login-header');
            if (header) {
                header.style.backgroundPosition = `${x * 50}px ${y * 50}px`;
            }
        });
        
        // Add smooth scroll behavior
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Performance optimization - debounce resize events
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
                // Handle resize if needed
            }, 250);
        });
        
        // Console branding (remove in production)
        console.log('%c🏥 Iganga School of Nursing & Midwifery', 'color: #0a1628; font-size: 20px; font-weight: bold;');
        console.log('%cStudent Portal Login System', 'color: #FFD700; font-size: 14px;');
        console.log('%c© 2024 ISNM - Excellence in Healthcare Education', 'color: #666; font-size: 12px;');
    </script>
</body>
</html>
