<?php
/**
 * Authentication Class
 * Handles user login, logout, and session management
 */

class Auth {
    private $db;
    private $session_timeout = 3600; // 1 hour
    
    public function __construct($database) {
        $this->db = $database;
        session_start();
    }
    
    /**
     * Login user with email and password
     */
    public function login($email, $password) {
        try {
            // Get user by email
            $user = $this->db->fetch(
                "SELECT u.*, s.first_name, s.last_name, s.student_number 
                 FROM users u 
                 LEFT JOIN students s ON u.id = s.user_id 
                 WHERE u.email = ? AND u.is_active = 1",
                [$email],
                "s"
            );
            
            if (!$user) {
                return ['success' => false, 'message' => 'Invalid email or password'];
            }
            
            // Verify password
            if (!password_verify($password, $user['password_hash'])) {
                return ['success' => false, 'message' => 'Invalid email or password'];
            }
            
            // Create session
            $session_token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', time() + $this->session_timeout);
            
            // Store session in database
            $this->db->insert(
                "INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at) 
                 VALUES (?, ?, ?, ?, ?)",
                [
                    $user['id'],
                    $session_token,
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT'],
                    $expires_at
                ],
                "sssss"
            );
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['session_token'] = $session_token;
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['first_name'] = $user['first_name'] ?? '';
            $_SESSION['last_name'] = $user['last_name'] ?? '';
            $_SESSION['student_number'] = $user['student_number'] ?? '';
            $_SESSION['login_time'] = time();
            
            return ['success' => true, 'user' => $user];
            
        } catch (Exception $e) {
            error_log("Login error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Login failed. Please try again.'];
        }
    }
    
    /**
     * Logout user
     */
    public function logout() {
        try {
            if (isset($_SESSION['session_token'])) {
                // Remove session from database
                $this->db->update(
                    "UPDATE user_sessions SET is_active = 0 WHERE session_token = ?",
                    [$_SESSION['session_token']],
                    "s"
                );
            }
            
            // Destroy session
            session_destroy();
            return ['success' => true];
            
        } catch (Exception $e) {
            error_log("Logout error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Logout failed'];
        }
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['session_token'])) {
            return false;
        }
        
        // Verify session exists and is active
        $session = $this->db->fetch(
            "SELECT * FROM user_sessions 
             WHERE session_token = ? AND user_id = ? AND is_active = 1 AND expires_at > NOW()",
            [$_SESSION['session_token'], $_SESSION['user_id']],
            "ss"
        );
        
        if (!$session) {
            $this->logout();
            return false;
        }
        
        return true;
    }
    
    /**
     * Get current user data
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        return [
            'user_id' => $_SESSION['user_id'],
            'email' => $_SESSION['email'],
            'role' => $_SESSION['user_role'],
            'first_name' => $_SESSION['first_name'],
            'last_name' => $_SESSION['last_name'],
            'student_number' => $_SESSION['student_number']
        ];
    }
    
    /**
     * Check if user has specific role
     */
    public function hasRole($role) {
        $current_user = $this->getCurrentUser();
        return $current_user && $current_user['role'] === $role;
    }
    
    /**
     * Require authentication
     */
    public function requireAuth() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit();
        }
    }
    
    /**
     * Require specific role
     */
    public function requireRole($role) {
        $this->requireAuth();
        
        if (!$this->hasRole($role)) {
            header('Location: unauthorized.php');
            exit();
        }
    }
    
    /**
     * Register new user
     */
    public function register($email, $password, $role, $student_data = []) {
        try {
            // Check if email already exists
            $existing = $this->db->fetch(
                "SELECT id FROM users WHERE email = ?",
                [$email],
                "s"
            );
            
            if ($existing) {
                return ['success' => false, 'message' => 'Email already exists'];
            }
            
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Start transaction
            $this->db->beginTransaction();
            
            // Create user
            $user_id = $this->db->insert(
                "INSERT INTO users (email, password_hash, role) VALUES (?, ?, ?)",
                [$email, $password_hash, $role],
                "sss"
            );
            
            // If student, create student record
            if ($role === 'student' && !empty($student_data)) {
                $this->db->insert(
                    "INSERT INTO students (user_id, student_number, first_name, last_name, date_of_birth, gender, phone, address, admission_date, program, year_of_study, semester) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $user_id,
                        $student_data['student_number'],
                        $student_data['first_name'],
                        $student_data['last_name'],
                        $student_data['date_of_birth'],
                        $student_data['gender'],
                        $student_data['phone'],
                        $student_data['address'],
                        $student_data['admission_date'],
                        $student_data['program'],
                        $student_data['year_of_study'],
                        $student_data['semester']
                    ],
                    "sssssssssssi"
                );
            }
            
            $this->db->commit();
            
            return ['success' => true, 'message' => 'Registration successful'];
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Registration error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Registration failed'];
        }
    }
    
    /**
     * Change password
     */
    public function changePassword($current_password, $new_password) {
        $current_user = $this->getCurrentUser();
        
        if (!$current_user) {
            return ['success' => false, 'message' => 'User not found'];
        }
        
        try {
            // Get current password hash
            $user = $this->db->fetch(
                "SELECT password_hash FROM users WHERE id = ?",
                [$current_user['user_id']],
                "s"
            );
            
            if (!$user || !password_verify($current_password, $user['password_hash'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }
            
            // Update password
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            $this->db->update(
                "UPDATE users SET password_hash = ? WHERE id = ?",
                [$new_password_hash, $current_user['user_id']],
                "ss"
            );
            
            return ['success' => true, 'message' => 'Password changed successfully'];
            
        } catch (Exception $e) {
            error_log("Password change error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Password change failed'];
        }
    }
    
    /**
     * Clean up expired sessions
     */
    public function cleanupExpiredSessions() {
        $this->db->update(
            "UPDATE user_sessions SET is_active = 0 WHERE expires_at < NOW()",
            [],
            ""
        );
    }
}
?>
