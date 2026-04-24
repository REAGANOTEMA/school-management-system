<?php
require_once 'config/database.php';
require_once 'classes/Auth.php';
require_once 'classes/Student.php';
require_once 'classes/Finance.php';
require_once 'classes/Transcript.php';

$database = new Database();
$auth = new Auth($database);
$student = new Student($database);
$finance = new Finance($database);
$transcript = new Transcript($database);

// Require authentication
$auth->requireAuth();
$auth->requireRole('student');

$current_user = $auth->getCurrentUser();
$student_info = $student->getStudentByUserId($current_user['user_id']);

if (!$student_info) {
    header('Location: login.php');
    exit();
}

// Check if student can access transcript
$can_access = $transcript->canAccessTranscript($student_info['id']);

// Handle transcript download
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['download_transcript']) && $can_access) {
    $result = $transcript->generatePDFTranscript($student_info['id']);
    
    if ($result['success']) {
        $download_url = 'transcripts/' . $result['filename'];
        $success_message = "Transcript generated successfully! <a href='$download_url' target='_blank' class='btn btn-sm btn-primary'>View Transcript</a>";
    } else {
        $error_message = "Failed to generate transcript. Please try again.";
    }
}

// Get transcript data for preview
$transcript_data = $transcript->generateTranscriptData($student_info['id']);
$academic_summary = $transcript->getAcademicSummary($student_info['id']);
$semester_stats = $transcript->getSemesterStats($student_info['id']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Transcript - Student Portal - ISNM</title>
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
        
        .transcript-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .access-denied {
            background: rgba(220, 53, 69, 0.1);
            border: 2px solid var(--danger-color);
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            color: var(--danger-color);
        }
        
        .access-denied i {
            font-size: 4rem;
            margin-bottom: 20px;
        }
        
        .grade-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        
        .grade-a { background: rgba(40, 167, 69, 0.2); color: var(--success-color); }
        .grade-b { background: rgba(23, 162, 184, 0.2); color: #17a2b8; }
        .grade-c { background: rgba(255, 193, 7, 0.2); color: var(--warning-color); }
        .grade-d { background: rgba(253, 126, 20, 0.2); color: #fd7e14; }
        .grade-f { background: rgba(220, 53, 69, 0.2); color: var(--danger-color); }
        
        .gpa-display {
            font-size: 3rem;
            font-weight: 700;
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 10px;
        }
        
        .gpa-label {
            text-align: center;
            color: #6c757d;
            margin-bottom: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-item {
            background: rgba(10, 22, 40, 0.05);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .course-table {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table thead {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
        }
        
        .year-section {
            margin-bottom: 30px;
        }
        
        .year-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--secondary-color);
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            transition: all 0.3s ease;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(10, 22, 40, 0.3);
        }
        
        .btn-success-custom {
            background: linear-gradient(135deg, var(--success-color) 0%, #218838 100%);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            transition: all 0.3s ease;
        }
        
        .btn-success-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        
        .alert-custom {
            border-radius: 10px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .alert-success-custom {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }
        
        .alert-danger-custom {
            background: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
                padding: 15px 0;
            }
            
            .main-content {
                padding: 20px 15px;
            }
            
            .gpa-display {
                font-size: 2rem;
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
                        <a href="transcript.php" class="nav-link active">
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
                    <h1 class="mb-2">Academic Transcript</h1>
                    <p class="mb-0">View and download your academic records</p>
                </div>
                
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success-custom alert-custom">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger-custom alert-custom">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!$can_access): ?>
                    <!-- Access Denied -->
                    <div class="access-denied">
                        <i class="fas fa-lock"></i>
                        <h3>Access Restricted</h3>
                        <p class="mb-3">You cannot access your transcript at this time.</p>
                        <p class="mb-4">Please ensure all fees are paid to unlock transcript access.</p>
                        <a href="fees.php" class="btn btn-primary-custom">
                            <i class="fas fa-money-bill-wave me-2"></i>
                            View Fees
                        </a>
                    </div>
                <?php else: ?>
                    <!-- Transcript Content -->
                    <div class="transcript-card">
                        <div class="row mb-4">
                            <div class="col-md-8">
                                <h4 class="mb-3">Student Information</h4>
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Name:</strong> <?php echo htmlspecialchars($transcript_data['student_info']['first_name'] . ' ' . $transcript_data['student_info']['last_name']); ?></p>
                                        <p><strong>Student Number:</strong> <?php echo htmlspecialchars($transcript_data['student_info']['student_number']); ?></p>
                                        <p><strong>Program:</strong> <?php echo htmlspecialchars($transcript_data['student_info']['program']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Year of Study:</strong> <?php echo htmlspecialchars($transcript_data['student_info']['year_of_study']); ?></p>
                                        <p><strong>Current Semester:</strong> <?php echo htmlspecialchars($transcript_data['student_info']['semester']); ?></p>
                                        <p><strong>Admission Date:</strong> <?php echo date('F d, Y', strtotime($transcript_data['student_info']['admission_date'])); ?></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="gpa-display"><?php echo $transcript_data['overall_gpa']; ?></div>
                                <div class="gpa-label">Overall GPA</div>
                                <form method="POST" action="">
                                    <button type="submit" name="download_transcript" class="btn btn-success-custom">
                                        <i class="fas fa-download me-2"></i>
                                        Download Transcript
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Academic Summary -->
                    <div class="transcript-card">
                        <h4 class="mb-4">Academic Summary</h4>
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $semester_stats['total_courses'] ?? 0; ?></div>
                                <div class="stat-label">Total Courses</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $semester_stats['total_credits'] ?? 0; ?></div>
                                <div class="stat-label">Total Credits</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $semester_stats['passed_courses'] ?? 0; ?></div>
                                <div class="stat-label">Passed Courses</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $semester_stats['failed_courses'] ?? 0; ?></div>
                                <div class="stat-label">Failed Courses</div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Academic Records by Year -->
                    <?php if (!empty($transcript_data['academic_records'])): ?>
                        <?php foreach ($transcript_data['academic_records'] as $academic_year => $semesters): ?>
                            <div class="year-section">
                                <h5 class="year-title">Academic Year: <?php echo htmlspecialchars($academic_year); ?></h5>
                                
                                <?php foreach ($semesters as $semester => $records): ?>
                                    <div class="course-table mb-4">
                                        <h6 class="mb-3">Semester <?php echo $semester; ?></h6>
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Course Code</th>
                                                        <th>Course Title</th>
                                                        <th>Credits</th>
                                                        <th>Grade</th>
                                                        <th>Grade Points</th>
                                                        <th>Lecturer</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($records as $record): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($record['course_code']); ?></td>
                                                            <td><?php echo htmlspecialchars($record['course_title']); ?></td>
                                                            <td><?php echo $record['credits']; ?></td>
                                                            <td>
                                                                <span class="grade-badge grade-<?php echo strtolower(substr($record['grade'], 0, 1)); ?>">
                                                                    <?php echo htmlspecialchars($record['grade']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo $record['grade_point']; ?></td>
                                                            <td><?php echo htmlspecialchars($record['first_name'] . ' ' . $record['last_name'] ?? 'N/A'); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="transcript-card text-center">
                            <i class="fas fa-file-alt" style="font-size: 3rem; color: #6c757d; margin-bottom: 20px;"></i>
                            <h5>No Academic Records</h5>
                            <p class="text-muted">Your academic records will appear here once they are added by the administration.</p>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Yearly Summary -->
                    <?php if (!empty($academic_summary)): ?>
                        <div class="transcript-card">
                            <h4 class="mb-4">Yearly Performance Summary</h4>
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Academic Year</th>
                                            <th>Total Courses</th>
                                            <th>Total Credits</th>
                                            <th>GPA</th>
                                            <th>Passed</th>
                                            <th>Failed</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($academic_summary as $year): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($year['academic_year']); ?></td>
                                                <td><?php echo $year['total_courses']; ?></td>
                                                <td><?php echo $year['total_credits']; ?></td>
                                                <td>
                                                    <span class="grade-badge grade-<?php echo $year['gpa'] >= 3.5 ? 'a' : ($year['gpa'] >= 2.5 ? 'b' : ($year['gpa'] >= 2.0 ? 'c' : 'd')); ?>">
                                                        <?php echo number_format($year['gpa'], 2); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $year['passed_courses']; ?></td>
                                                <td><?php echo $year['failed_courses']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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
    </script>
</body>
</html>
