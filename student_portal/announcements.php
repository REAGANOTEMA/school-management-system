<?php
require_once 'config/database.php';
require_once 'classes/Auth.php';
require_once 'classes/Student.php';
require_once 'classes/Announcement.php';

$database = new Database();
$auth = new Auth($database);
$student = new Student($database);
$announcement = new Announcement($database);

// Require authentication
$auth->requireAuth();
$auth->requireRole('student');

$current_user = $auth->getCurrentUser();
$student_info = $student->getStudentByUserId($current_user['user_id']);

if (!$student_info) {
    header('Location: login.php');
    exit();
}

// Handle announcement view
if (isset($_GET['view'])) {
    $announcement_id = $_GET['view'];
    $announcement->markAsViewed($announcement_id, $current_user['user_id']);
}

// Get announcements
$announcements = $announcement->getAnnouncements('student');
$recent_announcements = $announcement->getRecentAnnouncements('student');
$announcement_stats = $announcement->getAnnouncementStats($current_user['user_id']);
$unread_count = $announcement->getUnreadCount($current_user['user_id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Student Portal - ISNM</title>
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
        
        .announcement-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s ease;
        }
        
        .announcement-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }
        
        .announcement-card.urgent {
            border-left-color: var(--danger-color);
        }
        
        .announcement-card.high {
            border-left-color: var(--warning-color);
        }
        
        .announcement-card.medium {
            border-left-color: var(--info-color);
        }
        
        .announcement-card.low {
            border-left-color: var(--success-color);
        }
        
        .priority-badge {
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .priority-urgent {
            background: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
        }
        
        .priority-high {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
        }
        
        .priority-medium {
            background: rgba(23, 162, 184, 0.1);
            color: var(--info-color);
        }
        
        .priority-low {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
        }
        
        .announcement-header {
            display: flex;
            justify-content: between;
            align-items: start;
            margin-bottom: 15px;
        }
        
        .announcement-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 10px;
        }
        
        .announcement-meta {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .announcement-content {
            color: var(--text-dark);
            line-height: 1.6;
            margin-bottom: 20px;
        }
        
        .announcement-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #e9ecef;
        }
        
        .unread-indicator {
            width: 8px;
            height: 8px;
            background: var(--secondary-color);
            border-radius: 50%;
            display: inline-block;
            margin-left: 5px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-item {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-align: center;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .search-box {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }
        
        .search-input {
            border: 2px solid #e9ecef;
            border-radius: 25px;
            padding: 12px 20px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .search-input:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 215, 0, 0.25);
            outline: none;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #dee2e6;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
                padding: 15px 0;
            }
            
            .main-content {
                padding: 20px 15px;
            }
            
            .announcement-card {
                padding: 20px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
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
                        <a href="dashboard.php" class="nav-link">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="fees.php" class="nav-link">
                            <i class="fas fa-money-bill-wave"></i>
                            Fees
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
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="announcements.php" class="nav-link active">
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
                            <h1 class="mb-2">Announcements</h1>
                            <p class="mb-0">Stay updated with latest school news and notices</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <?php if ($unread_count > 0): ?>
                                <span class="badge bg-warning text-dark p-2">
                                    <i class="fas fa-bell me-1"></i>
                                    <?php echo $unread_count; ?> Unread
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $announcement_stats['total_announcements'] ?? 0; ?></div>
                        <div class="stat-label">Total Announcements</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $announcement_stats['urgent_count'] ?? 0; ?></div>
                        <div class="stat-label">Urgent</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $announcement_stats['high_count'] ?? 0; ?></div>
                        <div class="stat-label">High Priority</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value"><?php echo $unread_count; ?></div>
                        <div class="stat-label">Unread</div>
                    </div>
                </div>
                
                <!-- Search -->
                <div class="search-box">
                    <form method="GET" action="">
                        <div class="input-group">
                            <input type="text" class="form-control search-input" name="search" 
                                   placeholder="Search announcements..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                            <button class="btn btn-primary" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Announcements List -->
                <?php if (!empty($announcements)): ?>
                    <?php foreach ($announcements as $ann): ?>
                        <div class="announcement-card <?php echo $ann['priority']; ?>">
                            <div class="announcement-header">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center mb-2">
                                        <h3 class="announcement-title mb-0 me-3">
                                            <?php echo htmlspecialchars($ann['title']); ?>
                                            <?php if (!$ann['viewed']): ?>
                                                <span class="unread-indicator"></span>
                                            <?php endif; ?>
                                        </h3>
                                        <span class="priority-badge priority-<?php echo $ann['priority']; ?>">
                                            <?php echo $announcement->getPriorityDisplayName($ann['priority']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="announcement-meta">
                                        <span>
                                            <i class="fas fa-user me-1"></i>
                                            <?php echo htmlspecialchars($ann['first_name'] . ' ' . $ann['last_name']); ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-briefcase me-1"></i>
                                            <?php echo htmlspecialchars(ucfirst($ann['role'])); ?>
                                        </span>
                                        <span>
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo date('M d, Y H:i', strtotime($ann['created_at'])); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="announcement-content">
                                <?php 
                                $content = htmlspecialchars($ann['content']);
                                // Convert line breaks to <br>
                                $content = nl2br($content);
                                echo $content;
                                ?>
                            </div>
                            
                            <div class="announcement-footer">
                                <div>
                                    <small class="text-muted">
                                        Target: <?php echo $announcement->getTargetAudienceDisplayName($ann['target_audience']); ?>
                                    </small>
                                </div>
                                <div>
                                    <?php if (!$ann['viewed']): ?>
                                        <a href="announcements.php?view=<?php echo $ann['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-check me-1"></i>
                                            Mark as Read
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">
                                            <i class="fas fa-check-circle me-1"></i>
                                            Read
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-bullhorn"></i>
                        <h4>No Announcements</h4>
                        <p>There are no announcements at this time. Check back later for updates.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh announcements every 30 seconds
        setInterval(function() {
            if (!document.hidden) {
                location.reload();
            }
        }, 30000);
        
        // Smooth scroll for anchor links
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
    </script>
</body>
</html>
