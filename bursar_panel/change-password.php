<?php
session_start();
include('../assets/noSessionRedirect.php');
include('./verifyBursarRole.php');

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Database connection
    $conn = new mysqli('localhost', 'root', '', 'school_management');
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Get current password from database
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    
    // Verify current password
    if (password_verify($current_password, $user['password'])) {
        // Check if new passwords match
        if ($new_password === $confirm_password) {
            // Validate new password strength
            if (strlen($new_password) >= 8) {
                // Hash new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                // Update password
                $update_stmt = $conn->prepare("UPDATE users SET password = ?, password_changed_at = NOW() WHERE id = ?");
                $update_stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
                
                if ($update_stmt->execute()) {
                    $_SESSION['success'] = "Password changed successfully!";
                    header("Location: index.php");
                    exit();
                } else {
                    $_SESSION['error'] = "Error updating password. Please try again.";
                }
            } else {
                $_SESSION['error'] = "New password must be at least 8 characters long.";
            }
        } else {
            $_SESSION['error'] = "New passwords do not match.";
        }
    } else {
        $_SESSION['error'] = "Current password is incorrect.";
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
    <title>Change Password - Bursar Dashboard</title>
    <link rel="shortcut icon" href="../images/school-logo.png">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Sharp" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../css/premium-theme.css">
    <link rel="stylesheet" href="css/bursar-dashboard.css">
    <link rel="stylesheet" href="../css/oranbyte-google-translator.css">
    <script src="../js/oranbyte-google-translator.js"></script>
</head>
<body class="stripe-diagonal">
    <header class="stripe-horizontal">
        <div class="logo">
            <img src="../images/school-logo.png" alt="Iganga School of Nursing and Midwifery" class="gold-glow">
            <h2 class="gold-glow">B<span class="danger">U</span>RSAR</h2>
        </div>
        <div class="navbar">
            <a href="index.php">
                <span class="material-icons-sharp">dashboard</span>
                <h3>Dashboard</h3>
            </a>
            <a href="fees-management.php">
                <span class="material-icons-sharp">payments</span>
                <h3>Fees</h3>
            </a>
            <a href="payments.php">
                <span class="material-icons-sharp">receipt</span>
                <h3>Payments</h3>
            </a>
            <a href="reports.php">
                <span class="material-icons-sharp">assessment</span>
                <h3>Reports</h3>
            </a>
            <a href="budgeting.php">
                <span class="material-icons-sharp">account_balance</span>
                <h3>Budget</h3>
            </a>
            <a href="payroll.php">
                <span class="material-icons-sharp">people</span>
                <h3>Payroll</h3>
            </a>
            <a href="inventory.php">
                <span class="material-icons-sharp">inventory</span>
                <h3>Assets</h3>
            </a>
            <a href="settings.php">
                <span class="material-icons-sharp">settings</span>
                <h3>Settings</h3>
            </a>
            <div class="profile-dropdown">
                <a href="#" class="profile-btn">
                    <span class="material-icons-sharp">person</span>
                    <h3>Profile</h3>
                    <span class="material-icons-sharp">arrow_drop_down</span>
                </a>
                <div class="dropdown-menu">
                    <a href="profile.php">
                        <span class="material-icons-sharp">person</span>
                        My Profile
                    </a>
                    <a href="change-password.php" class="active">
                        <span class="material-icons-sharp">lock</span>
                        Change Password
                    </a>
                    <a href="../logout.php">
                        <span class="material-icons-sharp">logout</span>
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <h1 class="page-title gold-glow">Change Password</h1>
            <p class="page-subtitle">Update your account password for security</p>

            <!-- Error/Success Messages -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger stripe-horizontal">
                    <i class="fa-solid fa-exclamation-circle"></i>
                    <span><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
                </div>
            <?php endif; ?>

            <section class="password-change-section">
                <div class="password-form-card stripe-vertical">
                    <div class="form-header">
                        <div class="form-icon gold-glow">
                            <i class="fa-solid fa-lock"></i>
                        </div>
                        <h2>Security Settings</h2>
                        <p>Choose a strong password to protect your account</p>
                    </div>

                    <form method="POST" action="change-password.php" class="password-form">
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fa-solid fa-key"></i>
                                Current Password
                            </label>
                            <input type="password" name="current_password" class="form-control" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('current_password')">
                                <i class="fa-solid fa-eye" id="toggle-current_password"></i>
                            </button>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fa-solid fa-lock"></i>
                                New Password
                            </label>
                            <input type="password" name="new_password" id="new_password" class="form-control" required minlength="8">
                            <button type="button" class="password-toggle" onclick="togglePassword('new_password')">
                                <i class="fa-solid fa-eye" id="toggle-new_password"></i>
                            </button>
                            <div class="password-strength">
                                <div class="strength-bar">
                                    <div class="strength-fill" id="strengthFill"></div>
                                </div>
                                <span class="strength-text" id="strengthText">Enter a password</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <i class="fa-solid fa-check-circle"></i>
                                Confirm New Password
                            </label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                            <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                <i class="fa-solid fa-eye" id="toggle-confirm_password"></i>
                            </button>
                            <div class="password-match" id="passwordMatch">
                                <i class="fa-solid fa-check-circle"></i>
                                <span>Passwords match</span>
                            </div>
                        </div>

                        <div class="password-requirements">
                            <h4>Password Requirements:</h4>
                            <ul>
                                <li id="length-req">
                                    <i class="fa-solid fa-times"></i>
                                    At least 8 characters
                                </li>
                                <li id="uppercase-req">
                                    <i class="fa-solid fa-times"></i>
                                    One uppercase letter
                                </li>
                                <li id="lowercase-req">
                                    <i class="fa-solid fa-times"></i>
                                    One lowercase letter
                                </li>
                                <li id="number-req">
                                    <i class="fa-solid fa-times"></i>
                                    One number
                                </li>
                                <li id="special-req">
                                    <i class="fa-solid fa-times"></i>
                                    One special character
                                </li>
                            </ul>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-save"></i>
                                Change Password
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="fa-solid fa-times"></i>
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </section>

            <!-- Security Tips -->
            <section class="security-tips-section">
                <h2 class="section-title gold-glow">Security Tips</h2>
                <div class="tips-grid">
                    <div class="tip-card stripe-horizontal">
                        <div class="tip-icon gold-glow">
                            <i class="fa-solid fa-shield-alt"></i>
                        </div>
                        <h3>Use Strong Passwords</h3>
                        <p>Create passwords with mixed characters, numbers, and symbols</p>
                    </div>

                    <div class="tip-card stripe-vertical">
                        <div class="tip-icon red-glow">
                            <i class="fa-solid fa-sync"></i>
                        </div>
                        <h3>Regular Updates</h3>
                        <p>Change your password regularly for better security</p>
                    </div>

                    <div class="tip-card stripe-diagonal">
                        <div class="tip-icon gold-glow">
                            <i class="fa-solid fa-user-secret"></i>
                        </div>
                        <h3>Keep Private</h3>
                        <p>Never share your password with anyone</p>
                    </div>

                    <div class="tip-card stripe-pattern">
                        <div class="tip-icon red-glow">
                            <i class="fa-solid fa-different-brands"></i>
                        </div>
                        <h3>Unique Passwords</h3>
                        <p>Use different passwords for different accounts</p>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script>
        function togglePassword(fieldId) {
            const field = document.querySelector(`input[name="${fieldId}"], #${fieldId}`);
            const icon = document.getElementById(`toggle-${fieldId}`);
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Password strength checker
        function checkPasswordStrength(password) {
            let strength = 0;
            const requirements = {
                length: password.length >= 8,
                uppercase: /[A-Z]/.test(password),
                lowercase: /[a-z]/.test(password),
                number: /[0-9]/.test(password),
                special: /[!@#$%^&*(),.?":{}|<>]/.test(password)
            };

            // Update requirement indicators
            updateRequirement('length-req', requirements.length);
            updateRequirement('uppercase-req', requirements.uppercase);
            updateRequirement('lowercase-req', requirements.lowercase);
            updateRequirement('number-req', requirements.number);
            updateRequirement('special-req', requirements.special);

            // Calculate strength
            Object.values(requirements).forEach(met => {
                if (met) strength++;
            });

            // Update strength indicator
            const strengthFill = document.getElementById('strengthFill');
            const strengthText = document.getElementById('strengthText');
            
            const strengthLevels = [
                { width: '0%', color: '#ef4444', text: 'Very Weak' },
                { width: '20%', color: '#f97316', text: 'Weak' },
                { width: '40%', color: '#fbbf24', text: 'Fair' },
                { width: '60%', color: '#84cc16', text: 'Good' },
                { width: '80%', color: '#22c55e', text: 'Strong' },
                { width: '100%', color: '#059669', text: 'Very Strong' }
            ];

            const level = strengthLevels[strength];
            strengthFill.style.width = level.width;
            strengthFill.style.backgroundColor = level.color;
            strengthText.textContent = level.text;
            strengthText.style.color = level.color;
        }

        function updateRequirement(reqId, met) {
            const req = document.getElementById(reqId);
            const icon = req.querySelector('i');
            
            if (met) {
                icon.classList.remove('fa-times');
                icon.classList.add('fa-check');
                req.style.color = '#22c55e';
            } else {
                icon.classList.remove('fa-check');
                icon.classList.add('fa-times');
                req.style.color = '#ef4444';
            }
        }

        // Check password match
        function checkPasswordMatch() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const matchIndicator = document.getElementById('passwordMatch');
            
            if (confirmPassword.length > 0) {
                if (newPassword === confirmPassword) {
                    matchIndicator.style.color = '#22c55e';
                    matchIndicator.querySelector('i').className = 'fa-solid fa-check-circle';
                } else {
                    matchIndicator.style.color = '#ef4444';
                    matchIndicator.querySelector('i').className = 'fa-solid fa-times-circle';
                }
                matchIndicator.style.display = 'flex';
            } else {
                matchIndicator.style.display = 'none';
            }
        }

        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            const newPasswordField = document.getElementById('new_password');
            const confirmPasswordField = document.getElementById('confirm_password');
            
            newPasswordField.addEventListener('input', function() {
                checkPasswordStrength(this.value);
                checkPasswordMatch();
            });
            
            confirmPasswordField.addEventListener('input', checkPasswordMatch);
        });
    </script>
</body>
</html>
