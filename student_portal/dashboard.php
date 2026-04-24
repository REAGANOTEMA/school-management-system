<?php
require_once 'config/database.php';
require_once 'classes/Auth.php';
require_once 'classes/Student.php';

$database = new Database();
$auth = new Auth($database);
$student = new Student($database);

// Require authentication
$auth->requireAuth();
$auth->requireRole('student');

$current_user = $auth->getCurrentUser();
$student_info = $student->getStudentByUserId($current_user['user_id']);

if (!$student_info) {
    // Student record not found, redirect to login
    header('Location: login.php');
    exit();
}

// Get student data
$financial_status = $student->getFinancialStatus($student_info['id']);
$notifications = $student->getNotifications($current_user['user_id']);
$announcements = $student->getAnnouncements();
$messages = $student->getMessages($current_user['user_id'], 5);
$unread_notifications = $student->getUnreadNotificationsCount($current_user['user_id']);
$unread_messages = $student->getUnreadMessagesCount($current_user['user_id']);
$gpa = $student->calculateGPA($student_info['id']);
$semester_stats = $student->getSemesterStats($student_info['id']);

// Handle notification dismissal
if (isset($_GET['dismiss_notification'])) {
    $notification_id = $_GET['dismiss_notification'];
    $student->markNotificationRead($notification_id, $current_user['user_id']);
    header('Location: dashboard.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - ISNM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0a1628;
            --secondary-color: #FFD700;
            --accent-color: #1e3a5f;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --text-light: #ffffff;
            --text-dark: #333333;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .dashboard-container {
            background: rgba(255, 255, 255, 0.95);
            min-height: 100vh;
            backdrop-filter: blur(10px);
        }
        
        .sidebar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            min-height: 100vh;
            color: var(--text-light);
            padding: 20px 0;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px solid var(--secondary-color);
            margin-bottom: 15px;
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .nav-item {
            margin-bottom: 5px;
        }
        
        .nav-link {
            color: var(--text-light);
            padding: 12px 20px;
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 0 25px 25px 0;
            margin-left: 10px;
        }
        
        .nav-link:hover, .nav-link.active {
            background: rgba(255, 215, 0, 0.2);
            color: var(--secondary-color);
            transform: translateX(5px);
        }
        
        .nav-link i {
            margin-right: 10px;
            width: 20px;
        }
        
        .main-content {
            padding: 30px;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: var(--text-light);
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .stat-card.success {
            border-left-color: var(--success-color);
        }
        
        .stat-card.warning {
            border-left-color: var(--warning-color);
        }
        
        .stat-card.danger {
            border-left-color: var(--danger-color);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }
        
        .stat-icon.primary {
            background: rgba(10, 22, 40, 0.1);
            color: var(--primary-color);
        }
        
        .stat-icon.success {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .stat-icon.warning {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }
        
        .stat-icon.danger {
            background: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .notification-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--primary-color);
        }
        
        .notification-card.warning {
            border-left-color: var(--warning-color);
        }
        
        .notification-card.danger {
            border-left-color: var(--danger-color);
        }
        
        .notification-card.success {
            border-left-color: var(--success-color);
        }
        
        .announcement-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--secondary-color);
        }
        
        .message-card {
            background: white;
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 10px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
            border-left: 4px solid var(--accent-color);
        }
        
        .unread-indicator {
            width: 8px;
            height: 8px;
            background: var(--secondary-color);
            border-radius: 50%;
            display: inline-block;
            margin-left: 5px;
        }
        
        .badge-counter {
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.7rem;
            margin-left: 5px;
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(10, 22, 40, 0.3);
        }
        
        .btn-warning-custom {
            background: linear-gradient(135deg, var(--warning-color) 0%, #e0a800 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        
        .btn-warning-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 193, 7, 0.3);
        }
        
        .fee-status {
            font-size: 1.2rem;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 25px;
            display: inline-block;
        }
        
        .fee-status.paid {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
            border: 2px solid var(--success-color);
        }
        
        .fee-status.unpaid {
            background: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
            border: 2px solid var(--danger-color);
        }
        
        .fee-status.partial {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
            border: 2px solid var(--warning-color);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
                padding: 15px 0;
            }
            
            .main-content {
                padding: 20px 15px;
            }
            
            .stat-card {
                padding: 20px;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid dashboard-container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar">
                <div class="sidebar-header">
                    <img src="../images/school-logo.png" alt="School Logo" class="user-avatar">
                    <h5><?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?></h5>
                    <p class="mb-0"><?php echo htmlspecialchars($student_info['student_number']); ?></p>
                    <small><?php echo htmlspecialchars($student_info['program']); ?></small>
                </div>
                
                <nav class="sidebar-nav">
                    <div class="nav-item">
                        <a href="dashboard.php" class="nav-link active">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="fees.php" class="nav-link">
                            <i class="fas fa-money-bill-wave"></i>
                            Fees
                            <?php if ($financial_status && $financial_status['balance'] > 0): ?>
                                <span class="badge-counter">!</span>
                            <?php endif; ?>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="transcript.php" class="nav-link">
                            <i class="fas fa-file-alt"></i>
                            Transcript
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="messages.php" class="nav-link">
                            <i class="fas fa-envelope"></i>
                            Messages
                            <?php if ($unread_messages > 0): ?>
                                <span class="badge-counter"><?php echo $unread_messages; ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="announcements.php" class="nav-link">
                            <i class="fas fa-bullhorn"></i>
                            Announcements
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="profile.php" class="nav-link">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="logout.php" class="nav-link">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </div>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="mb-2">Student Dashboard</h1>
                            <p class="mb-0">Welcome back, <?php echo htmlspecialchars($current_user['first_name']); ?>!</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <div class="fee-status <?php 
                                echo $financial_status ? (
                                    $financial_status['balance'] <= 0 ? 'paid' : 
                                    ($financial_status['amount_paid'] > 0 ? 'partial' : 'unpaid')
                                ) : 'unpaid'; 
                            ?>">
                                <?php 
                                if ($financial_status) {
                                    if ($financial_status['balance'] <= 0) {
                                        echo '✓ Fees Paid';
                                    } elseif ($financial_status['amount_paid'] > 0) {
                                        echo '⚠ Partial Payment';
                                    } else {
                                        echo '✗ Fees Outstanding';
                                    }
                                } else {
                                    echo '✗ Fees Outstanding';
                                }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="stat-card">
                            <div class="stat-icon primary">
                                <i class="fas fa-graduation-cap"></i>
                            </div>
                            <div class="stat-value"><?php echo htmlspecialchars($student_info['year_of_study']); ?></div>
                            <div class="stat-label">Year of Study</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="stat-card <?php echo $gpa >= 3.0 ? 'success' : ($gpa >= 2.0 ? 'warning' : 'danger'); ?>">
                            <div class="stat-icon <?php echo $gpa >= 3.0 ? 'success' : ($gpa >= 2.0 ? 'warning' : 'danger'); ?>">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <div class="stat-value"><?php echo number_format($gpa, 2); ?></div>
                            <div class="stat-label">Current GPA</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="stat-card <?php echo $unread_messages > 0 ? 'warning' : 'success'; ?>">
                            <div class="stat-icon <?php echo $unread_messages > 0 ? 'warning' : 'success'; ?>">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="stat-value"><?php echo $unread_messages; ?></div>
                            <div class="stat-label">Unread Messages</div>
                        </div>
                    </div>
                    
                    <div class="col-md-3 col-sm-6 mb-3">
                        <div class="stat-card <?php echo $financial_status && $financial_status['balance'] <= 0 ? 'success' : 'danger'; ?>">
                            <div class="stat-icon <?php echo $financial_status && $financial_status['balance'] <= 0 ? 'success' : 'danger'; ?>">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-value">
                                <?php 
                                if ($financial_status) {
                                    echo number_format($financial_status['balance'], 0);
                                } else {
                                    echo 'N/A';
                                }
                                ?>
                            </div>
                            <div class="stat-label">Balance (UGX)</div>
                        </div>
                    </div>
                </div>
                
                <!-- Notifications and Alerts -->
                <?php if (!empty($notifications)): ?>
                    <div class="row mb-4">
                        <div class="col-12">
                            <h4 class="mb-3">Notifications</h4>
                            <?php foreach ($notifications as $notification): ?>
                                <?php if (!$notification['is_read']): ?>
                                    <div class="notification-card <?php echo $notification['type']; ?>">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h5 class="mb-2">
                                                    <?php echo htmlspecialchars($notification['title']); ?>
                                                    <?php if (!$notification['is_read']): ?>
                                                        <span class="unread-indicator"></span>
                                                    <?php endif; ?>
                                                </h5>
                                                <p class="mb-2"><?php echo htmlspecialchars($notification['message']); ?></p>
                                                <small class="text-muted">
                                                    <i class="fas fa-clock me-1"></i>
                                                    <?php echo date('M d, Y H:i', strtotime($notification['created_at'])); ?>
                                                </small>
                                            </div>
                                            <a href="dashboard.php?dismiss_notification=<?php echo $notification['id']; ?>" 
                                               class="btn btn-sm btn-outline-secondary">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Announcements -->
                <?php if (!empty($announcements)): ?>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h4 class="mb-3">Latest Announcements</h4>
                            <?php foreach ($announcements as $announcement): ?>
                                <div class="announcement-card">
                                    <h5 class="mb-2"><?php echo htmlspecialchars($announcement['title']); ?></h5>
                                    <p class="mb-2"><?php echo htmlspecialchars(substr($announcement['content'], 0, 150)) . '...'; ?></p>
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($announcement['first_name'] . ' ' . $announcement['last_name']); ?> •
                                        <?php echo date('M d, Y', strtotime($announcement['created_at'])); ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-center mt-3">
                                <a href="announcements.php" class="btn btn-primary-custom">View All Announcements</a>
                            </div>
                        </div>
                        
                        <!-- Recent Messages -->
                        <div class="col-md-6">
                            <h4 class="mb-3">Recent Messages</h4>
                            <?php if (!empty($messages)): ?>
                                <?php foreach ($messages as $message): ?>
                                    <div class="message-card">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1">
                                                    <?php echo htmlspecialchars($message['subject']); ?>
                                                    <?php if (!$message['is_read'] && $message['receiver_id'] == $current_user['user_id']): ?>
                                                        <span class="unread-indicator"></span>
                                                    <?php endif; ?>
                                                </h6>
                                                <p class="mb-1 small">
                                                    <?php 
                                                    if ($message['sender_id'] == $current_user['user_id']) {
                                                        echo 'To: ' . htmlspecialchars($message['receiver_first_name'] . ' ' . $message['receiver_last_name']);
                                                    } else {
                                                        echo 'From: ' . htmlspecialchars($message['sender_first_name'] . ' ' . $message['sender_last_name']);
                                                    }
                                                    ?>
                                                </p>
                                                <small class="text-muted">
                                                    <?php echo date('M d, H:i', strtotime($message['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted">No messages yet.</p>
                            <?php endif; ?>
                            <div class="text-center mt-3">
                                <a href="messages.php" class="btn btn-primary-custom">View All Messages</a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Quick Actions -->
                <div class="row">
                    <div class="col-12">
                        <h4 class="mb-3">Quick Actions</h4>
                        <div class="d-flex flex-wrap gap-3">
                            <?php if ($student->canDownloadTranscript($student_info['id'])): ?>
                                <a href="transcript.php" class="btn btn-primary-custom">
                                    <i class="fas fa-download me-2"></i>
                                    Download Transcript
                                </a>
                            <?php else: ?>
                                <button class="btn btn-warning-custom" disabled>
                                    <i class="fas fa-lock me-2"></i>
                                    Transcript (Fees Required)
                                </button>
                            <?php endif; ?>
                            
                            <a href="fees.php" class="btn btn-primary-custom">
                                <i class="fas fa-money-bill-wave me-2"></i>
                                View Fees
                            </a>
                            
                            <a href="messages.php" class="btn btn-primary-custom">
                                <i class="fas fa-envelope me-2"></i>
                                Send Message
                            </a>
                            
                            <a href="profile.php" class="btn btn-primary-custom">
                                <i class="fas fa-user me-2"></i>
                                Update Profile
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh notifications every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
