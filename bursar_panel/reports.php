<?php
session_start();
include('../assets/noSessionRedirect.php');
include('./verifyBursarRole.php');

// Database connection
$conn = new mysqli('localhost', 'root', '', 'school_management');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle report generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_report'])) {
    $report_type = $_POST['report_type'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $format = $_POST['format'];
    
    generateReport($conn, $report_type, $start_date, $end_date, $format);
}

// Get report statistics
$daily_collections = getDailyCollections($conn);
$weekly_collections = getWeeklyCollections($conn);
$monthly_collections = getMonthlyCollections($conn);
$outstanding_balances = getOutstandingBalances($conn);
$revenue_by_category = getRevenueByCategory($conn);

function getDailyCollections($conn) {
    $result = $conn->query("
        SELECT DATE(payment_date) as date, SUM(amount) as total, COUNT(*) as count 
        FROM payments 
        WHERE status = 'completed' AND payment_date >= DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)
        GROUP BY DATE(payment_date) 
        ORDER BY date DESC
    ");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getWeeklyCollections($conn) {
    $result = $conn->query("
        SELECT YEARWEEK(payment_date) as week, SUM(amount) as total, COUNT(*) as count 
        FROM payments 
        WHERE status = 'completed' AND payment_date >= DATE_SUB(CURRENT_DATE, INTERVAL 12 WEEK)
        GROUP BY YEARWEEK(payment_date) 
        ORDER BY week DESC
    ");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getMonthlyCollections($conn) {
    $result = $conn->query("
        SELECT DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(amount) as total, COUNT(*) as count 
        FROM payments 
        WHERE status = 'completed' AND payment_date >= DATE_SUB(CURRENT_DATE, INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(payment_date, '%Y-%m') 
        ORDER BY month DESC
    ");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getOutstandingBalances($conn) {
    $result = $conn->query("
        SELECT sf.*, s.first_name, s.last_name, s.student_number, p.program_name 
        FROM student_fees sf 
        JOIN students s ON sf.student_id = s.id 
        JOIN programs p ON s.program_id = p.id 
        WHERE sf.balance > 0 
        ORDER BY sf.balance DESC
    ");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function getRevenueByCategory($conn) {
    $result = $conn->query("
        SELECT 
            SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash,
            SUM(CASE WHEN payment_method = 'mobile_money' THEN amount ELSE 0 END) as mobile_money,
            SUM(CASE WHEN payment_method = 'bank_transfer' THEN amount ELSE 0 END) as bank_transfer,
            SUM(CASE WHEN payment_method = 'cheque' THEN amount ELSE 0 END) as cheque,
            SUM(amount) as total
        FROM payments 
        WHERE status = 'completed' AND payment_date >= DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)
    ");
    return $result->fetch_assoc();
}

function generateReport($conn, $report_type, $start_date, $end_date, $format) {
    $data = [];
    
    switch ($report_type) {
        case 'daily_collections':
            $data = generateDailyCollectionsReport($conn, $start_date, $end_date);
            break;
        case 'weekly_collections':
            $data = generateWeeklyCollectionsReport($conn, $start_date, $end_date);
            break;
        case 'monthly_collections':
            $data = generateMonthlyCollectionsReport($conn, $start_date, $end_date);
            break;
        case 'outstanding_balances':
            $data = generateOutstandingBalancesReport($conn);
            break;
        case 'revenue_summary':
            $data = generateRevenueSummaryReport($conn, $start_date, $end_date);
            break;
        case 'student_accounts':
            $data = generateStudentAccountsReport($conn);
            break;
    }
    
    if ($format === 'pdf') {
        generatePDFReport($report_type, $data, $start_date, $end_date);
    } else {
        generateExcelReport($report_type, $data, $start_date, $end_date);
    }
}

function generateDailyCollectionsReport($conn, $start_date, $end_date) {
    $stmt = $conn->prepare("
        SELECT DATE(payment_date) as date, SUM(amount) as total, COUNT(*) as count,
               SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash,
               SUM(CASE WHEN payment_method = 'mobile_money' THEN amount ELSE 0 END) as mobile_money,
               SUM(CASE WHEN payment_method = 'bank_transfer' THEN amount ELSE 0 END) as bank_transfer,
               SUM(CASE WHEN payment_method = 'cheque' THEN amount ELSE 0 END) as cheque
        FROM payments 
        WHERE status = 'completed' AND payment_date BETWEEN ? AND ?
        GROUP BY DATE(payment_date) 
        ORDER BY date
    ");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function generateOutstandingBalancesReport($conn) {
    $result = $conn->query("
        SELECT sf.*, s.first_name, s.last_name, s.student_number, s.email, s.phone,
               p.program_name, sf.due_date,
               DATEDIFF(sf.due_date, CURDATE()) as days_overdue
        FROM student_fees sf 
        JOIN students s ON sf.student_id = s.id 
        JOIN programs p ON s.program_id = p.id 
        WHERE sf.balance > 0 
        ORDER BY sf.balance DESC
    ");
    return $result->fetch_all(MYSQLI_ASSOC);
}

function generateRevenueSummaryReport($conn, $start_date, $end_date) {
    $stmt = $conn->prepare("
        SELECT 
            DATE_FORMAT(payment_date, '%Y-%m') as month,
            SUM(amount) as total,
            COUNT(*) as transaction_count,
            SUM(CASE WHEN payment_method = 'cash' THEN amount ELSE 0 END) as cash,
            SUM(CASE WHEN payment_method = 'mobile_money' THEN amount ELSE 0 END) as mobile_money,
            SUM(CASE WHEN payment_method = 'bank_transfer' THEN amount ELSE 0 END) as bank_transfer,
            SUM(CASE WHEN payment_method = 'cheque' THEN amount ELSE 0 END) as cheque
        FROM payments 
        WHERE status = 'completed' AND payment_date BETWEEN ? AND ?
        GROUP BY DATE_FORMAT(payment_date, '%Y-%m') 
        ORDER BY month
    ");
    $stmt->bind_param("ss", $start_date, $end_date);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function generatePDFReport($report_type, $data, $start_date, $end_date) {
    // This would use a PDF library like TCPDF or FPDF
    // For now, we'll create a simple HTML version that can be printed to PDF
    $filename = $report_type . '_' . $start_date . '_to_' . $end_date . '.pdf';
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Generate PDF content here
    echo "PDF Report: $report_type from $start_date to $end_date";
    exit();
}

function generateExcelReport($report_type, $data, $start_date, $end_date) {
    // This would use a library like PHPExcel
    // For now, we'll create a simple CSV version
    $filename = $report_type . '_' . $start_date . '_to_' . $end_date . '.csv';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // Add headers
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
    }
    
    // Add data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Reports - Bursar Dashboard</title>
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
            <a href="reports.php" class="active">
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
                    <a href="change-password.php">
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
            <h1 class="page-title gold-glow">Financial Reports & Analytics</h1>
            <p class="page-subtitle">Generate comprehensive financial reports and analyze revenue trends</p>

            <!-- Report Generation -->
            <section class="report-generation-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Generate Report</h2>
                </div>

                <div class="report-form-card stripe-vertical">
                    <form method="POST" action="reports.php" id="reportForm">
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Report Type</label>
                                <select name="report_type" class="form-control" required>
                                    <option value="">Select Report Type</option>
                                    <option value="daily_collections">Daily Collections</option>
                                    <option value="weekly_collections">Weekly Collections</option>
                                    <option value="monthly_collections">Monthly Collections</option>
                                    <option value="outstanding_balances">Outstanding Balances</option>
                                    <option value="revenue_summary">Revenue Summary</option>
                                    <option value="student_accounts">Student Accounts</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Start Date</label>
                                <input type="date" name="start_date" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">End Date</label>
                                <input type="date" name="end_date" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Format</label>
                                <select name="format" class="form-control" required>
                                    <option value="pdf">PDF</option>
                                    <option value="excel">Excel</option>
                                    <option value="csv">CSV</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="generate_report" class="btn btn-primary">
                                <i class="fa-solid fa-file-download"></i>
                                Generate Report
                            </button>
                            <button type="button" class="btn btn-info" onclick="previewReport()">
                                <i class="fa-solid fa-eye"></i>
                                Preview
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <!-- Key Metrics -->
            <section class="key-metrics-section">
                <h2 class="section-title gold-glow">Key Financial Metrics</h2>
                <div class="metrics-grid">
                    <div class="metric-card stripe-horizontal gold-glow">
                        <div class="metric-icon">
                            <i class="fa-solid fa-calendar-day"></i>
                        </div>
                        <div class="metric-content">
                            <h3>Today's Collections</h3>
                            <p class="metric-value">UGX <?php echo number_format(getTodayCollections($conn)); ?></p>
                            <span class="metric-change positive">Daily Performance</span>
                        </div>
                    </div>

                    <div class="metric-card stripe-vertical red-glow">
                        <div class="metric-icon">
                            <i class="fa-solid fa-calendar-week"></i>
                        </div>
                        <div class="metric-content">
                            <h3>This Week</h3>
                            <p class="metric-value">UGX <?php echo number_format(getWeekCollections($conn)); ?></p>
                            <span class="metric-change positive">Weekly Performance</span>
                        </div>
                    </div>

                    <div class="metric-card stripe-diagonal gold-glow">
                        <div class="metric-icon">
                            <i class="fa-solid fa-calendar-alt"></i>
                        </div>
                        <div class="metric-content">
                            <h3>This Month</h3>
                            <p class="metric-value">UGX <?php echo number_format(getMonthCollections($conn)); ?></p>
                            <span class="metric-change positive">Monthly Performance</span>
                        </div>
                    </div>

                    <div class="metric-card stripe-pattern red-glow">
                        <div class="metric-icon">
                            <i class="fa-solid fa-exclamation-triangle"></i>
                        </div>
                        <div class="metric-content">
                            <h3>Outstanding</h3>
                            <p class="metric-value">UGX <?php echo number_format(getTotalOutstanding($conn)); ?></p>
                            <span class="metric-change negative">Total Debt</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Collections Chart -->
            <section class="collections-chart-section">
                <h2 class="section-title gold-glow">Collections Trend</h2>
                <div class="chart-controls">
                    <select id="chartPeriod" class="form-control" onchange="updateCollectionsChart()">
                        <option value="daily">Daily (Last 30 Days)</option>
                        <option value="weekly">Weekly (Last 12 Weeks)</option>
                        <option value="monthly">Monthly (Last 12 Months)</option>
                    </select>
                </div>
                <div class="chart-container stripe-horizontal">
                    <canvas id="collectionsChart"></canvas>
                </div>
            </section>

            <!-- Revenue by Category -->
            <section class="revenue-category-section">
                <h2 class="section-title gold-glow">Revenue by Payment Method</h2>
                <div class="revenue-grid">
                    <div class="revenue-chart-card stripe-vertical">
                        <h3>Payment Methods Distribution</h3>
                        <canvas id="paymentMethodsChart"></canvas>
                    </div>
                    <div class="revenue-stats-card stripe-diagonal">
                        <h3>Payment Methods Summary</h3>
                        <div class="revenue-stats">
                            <div class="revenue-stat-item">
                                <span class="stat-label">Cash</span>
                                <span class="stat-value">UGX <?php echo number_format($revenue_by_category['cash']); ?></span>
                            </div>
                            <div class="revenue-stat-item">
                                <span class="stat-label">Mobile Money</span>
                                <span class="stat-value">UGX <?php echo number_format($revenue_by_category['mobile_money']); ?></span>
                            </div>
                            <div class="revenue-stat-item">
                                <span class="stat-label">Bank Transfer</span>
                                <span class="stat-value">UGX <?php echo number_format($revenue_by_category['bank_transfer']); ?></span>
                            </div>
                            <div class="revenue-stat-item">
                                <span class="stat-label">Cheque</span>
                                <span class="stat-value">UGX <?php echo number_format($revenue_by_category['cheque']); ?></span>
                            </div>
                            <div class="revenue-stat-item total">
                                <span class="stat-label">Total</span>
                                <span class="stat-value">UGX <?php echo number_format($revenue_by_category['total']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Outstanding Balances -->
            <section class="outstanding-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Outstanding Balances</h2>
                    <div class="summary-stats">
                        <span class="stat-badge">Total Outstanding: UGX <?php echo number_format(getTotalOutstanding($conn)); ?></span>
                        <span class="stat-badge">Students: <?php echo count($outstanding_balances); ?></span>
                    </div>
                </div>

                <div class="outstanding-table-container">
                    <table class="outstanding-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Program</th>
                                <th>Total Amount</th>
                                <th>Paid Amount</th>
                                <th>Balance</th>
                                <th>Due Date</th>
                                <th>Days Overdue</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($outstanding_balances, 0, 10) as $student): ?>
                            <tr>
                                <td>
                                    <div class="student-info">
                                        <span class="student-name"><?php echo $student['first_name'] . ' ' . $student['last_name']; ?></span>
                                        <span class="student-number"><?php echo $student['student_number']; ?></span>
                                    </div>
                                </td>
                                <td><?php echo $student['program_name']; ?></td>
                                <td>UGX <?php echo number_format($student['total_amount']); ?></td>
                                <td>UGX <?php echo number_format($student['paid_amount']); ?></td>
                                <td class="balance outstanding">UGX <?php echo number_format($student['balance']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($student['due_date'])); ?></td>
                                <td>
                                    <span class="days-overdue <?php echo $student['days_overdue'] > 0 ? 'overdue' : 'pending'; ?>">
                                        <?php echo $student['days_overdue'] > 0 ? $student['days_overdue'] . ' days' : 'Due Soon'; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status status-<?php echo $student['days_overdue'] > 0 ? 'overdue' : 'pending'; ?>">
                                        <?php echo $student['days_overdue'] > 0 ? 'Overdue' : 'Pending'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-primary" onclick="sendReminder(<?php echo $student['student_id']; ?>)">
                                            <i class="fa-solid fa-bell"></i>
                                        </button>
                                        <button class="btn btn-sm btn-info" onclick="viewStudentAccount(<?php echo $student['student_id']; ?>)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (count($outstanding_balances) > 10): ?>
                <div class="table-footer">
                    <button class="btn btn-info" onclick="viewAllOutstanding()">
                        <i class="fa-solid fa-list"></i>
                        View All Outstanding Balances
                    </button>
                </div>
                <?php endif; ?>
            </section>

            <!-- Quick Reports -->
            <section class="quick-reports-section">
                <h2 class="section-title gold-glow">Quick Reports</h2>
                <div class="quick-reports-grid">
                    <div class="quick-report-card stripe-diagonal" onclick="generateQuickReport('today')">
                        <div class="report-icon gold-glow">
                            <i class="fa-solid fa-calendar-day"></i>
                        </div>
                        <h3>Today's Report</h3>
                        <p>Daily collections and transactions</p>
                    </div>

                    <div class="quick-report-card stripe-vertical" onclick="generateQuickReport('week')">
                        <div class="report-icon red-glow">
                            <i class="fa-solid fa-calendar-week"></i>
                        </div>
                        <h3>Weekly Report</h3>
                        <p>7-day financial summary</p>
                    </div>

                    <div class="quick-report-card stripe-horizontal" onclick="generateQuickReport('month')">
                        <div class="report-icon gold-glow">
                            <i class="fa-solid fa-calendar-alt"></i>
                        </div>
                        <h3>Monthly Report</h3>
                        <p>30-day comprehensive analysis</p>
                    </div>

                    <div class="quick-report-card stripe-pattern" onclick="generateQuickReport('debtors')">
                        <div class="report-icon red-glow">
                            <i class="fa-solid fa-exclamation-triangle"></i>
                        </div>
                        <h3>Debtors Report</h3>
                        <p>All outstanding balances</p>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/reports.js"></script>
</body>
</html>

<?php
// Helper functions for metrics
function getTodayCollections($conn) {
    $result = $conn->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed' AND DATE(payment_date) = CURDATE()");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}

function getWeekCollections($conn) {
    $result = $conn->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed' AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}

function getMonthCollections($conn) {
    $result = $conn->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed' AND MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}

function getTotalOutstanding($conn) {
    $result = $conn->query("SELECT SUM(balance) as total FROM student_fees WHERE balance > 0");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}
?>
