<?php
session_start();
include('../assets/noSessionRedirect.php');
include('./verifyBursarRole.php');

// Get financial statistics
$today = date('Y-m-d');
$this_month = date('Y-m');
$total_collections_today = 0;
$outstanding_fees = 0;
$students_cleared = 0;
$students_not_cleared = 0;
$recent_transactions = array();
$alerts = array();

// Database connection
$conn = new mysqli('localhost', 'root', '', 'school_management');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get today's collections
$today_collections = $conn->query("SELECT SUM(amount) as total FROM payments WHERE payment_date = '$today'");
if ($today_collections->num_rows > 0) {
    $row = $today_collections->fetch_assoc();
    $total_collections_today = $row['total'] ? $row['total'] : 0;
}

// Get outstanding fees
$outstanding = $conn->query("SELECT SUM(balance) as total FROM student_fees WHERE balance > 0");
if ($outstanding->num_rows > 0) {
    $row = $outstanding->fetch_assoc();
    $outstanding_fees = $row['total'] ? $row['total'] : 0;
}

// Get student clearance status
$cleared = $conn->query("SELECT COUNT(*) as count FROM student_fees WHERE balance <= 0");
if ($cleared->num_rows > 0) {
    $row = $cleared->fetch_assoc();
    $students_cleared = $row['count'];
}

$not_cleared = $conn->query("SELECT COUNT(*) as count FROM student_fees WHERE balance > 0");
if ($not_cleared->num_rows > 0) {
    $row = $not_cleared->fetch_assoc();
    $students_not_cleared = $row['count'];
}

// Get recent transactions
$recent = $conn->query("SELECT p.*, s.first_name, s.last_name, s.student_number 
                       FROM payments p 
                       JOIN students s ON p.student_id = s.id 
                       ORDER BY p.payment_date DESC, p.created_at DESC 
                       LIMIT 5");
while ($row = $recent->fetch_assoc()) {
    $recent_transactions[] = $row;
}

// Get alerts (overdue fees, pending approvals)
$overdue = $conn->query("SELECT COUNT(*) as count FROM student_fees WHERE balance > 0 AND due_date < CURDATE()");
if ($overdue->num_rows > 0) {
    $row = $overdue->fetch_assoc();
    if ($row['count'] > 0) {
        $alerts[] = array(
            'type' => 'warning',
            'message' => $row['count'] . ' students have overdue fees',
            'icon' => 'fa-exclamation-triangle'
        );
    }
}

$pending = $conn->query("SELECT COUNT(*) as count FROM payments WHERE status = 'pending'");
if ($pending->num_rows > 0) {
    $row = $pending->fetch_assoc();
    if ($row['count'] > 0) {
        $alerts[] = array(
            'type' => 'info',
            'message' => $row['count'] . ' payments pending verification',
            'icon' => 'fa-clock'
        );
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bursar Dashboard - Iganga School of Nursing and Midwifery</title>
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
            <a href="index.php" class="active">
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
            <!-- Dashboard Overview -->
            <section class="dashboard-overview">
                <h1 class="page-title gold-glow">Financial Dashboard</h1>
                <p class="page-subtitle">Welcome back, <?php echo $_SESSION['first_name']; ?>! Here's your financial overview.</p>
                
                <!-- Key Metrics -->
                <div class="metrics-grid">
                    <div class="metric-card stripe-horizontal gold-glow">
                        <div class="metric-icon">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </div>
                        <div class="metric-content">
                            <h3 class="metric-title">Today's Collections</h3>
                            <p class="metric-value">UGX <?php echo number_format($total_collections_today, 0); ?></p>
                            <span class="metric-change positive">+12.5% from yesterday</span>
                        </div>
                    </div>

                    <div class="metric-card stripe-vertical red-glow">
                        <div class="metric-icon">
                            <i class="fa-solid fa-exclamation-circle"></i>
                        </div>
                        <div class="metric-content">
                            <h3 class="metric-title">Outstanding Fees</h3>
                            <p class="metric-value">UGX <?php echo number_format($outstanding_fees, 0); ?></p>
                            <span class="metric-change negative">-5.2% from last month</span>
                        </div>
                    </div>

                    <div class="metric-card stripe-diagonal gold-glow">
                        <div class="metric-icon">
                            <i class="fa-solid fa-check-circle"></i>
                        </div>
                        <div class="metric-content">
                            <h3 class="metric-title">Students Cleared</h3>
                            <p class="metric-value"><?php echo $students_cleared; ?></p>
                            <span class="metric-change positive"><?php echo round(($students_cleared / ($students_cleared + $students_not_cleared)) * 100, 1); ?>% clearance rate</span>
                        </div>
                    </div>

                    <div class="metric-card stripe-pattern red-glow">
                        <div class="metric-icon">
                            <i class="fa-solid fa-times-circle"></i>
                        </div>
                        <div class="metric-content">
                            <h3 class="metric-title">Not Cleared</h3>
                            <p class="metric-value"><?php echo $students_not_cleared; ?></p>
                            <span class="metric-change negative"><?php echo round(($students_not_cleared / ($students_cleared + $students_not_cleared)) * 100, 1); ?>% pending</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Alerts Section -->
            <?php if (!empty($alerts)): ?>
            <section class="alerts-section">
                <h2 class="section-title gold-glow">Alerts & Notifications</h2>
                <div class="alerts-container">
                    <?php foreach ($alerts as $alert): ?>
                    <div class="alert alert-<?php echo $alert['type']; ?> stripe-horizontal">
                        <i class="fa-solid <?php echo $alert['icon']; ?>"></i>
                        <span><?php echo $alert['message']; ?></span>
                        <button class="alert-close">&times;</button>
                    </div>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Quick Actions -->
            <section class="quick-actions">
                <h2 class="section-title gold-glow">Quick Actions</h2>
                <div class="actions-grid">
                    <a href="fees-management.php?action=add" class="action-card stripe-diagonal">
                        <div class="action-icon gold-glow">
                            <i class="fa-solid fa-plus-circle"></i>
                        </div>
                        <h3>Add Fee Structure</h3>
                        <p>Create new fee categories</p>
                    </a>

                    <a href="payments.php?action=record" class="action-card stripe-vertical">
                        <div class="action-icon red-glow">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                        <h3>Record Payment</h3>
                        <p>Process student payments</p>
                    </a>

                    <a href="reports.php?action=generate" class="action-card stripe-horizontal">
                        <div class="action-icon gold-glow">
                            <i class="fa-solid fa-chart-bar"></i>
                        </div>
                        <h3>Generate Report</h3>
                        <p>Export financial reports</p>
                    </a>

                    <a href="communications.php?action=send" class="action-card stripe-pattern">
                        <div class="action-icon red-glow">
                            <i class="fa-solid fa-envelope"></i>
                        </div>
                        <h3>Send Reminders</h3>
                        <p>Notify students about fees</p>
                    </a>
                </div>
            </section>

            <!-- Recent Transactions -->
            <section class="recent-transactions">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Recent Transactions</h2>
                    <a href="payments.php" class="btn btn-primary">View All</a>
                </div>
                
                <div class="transactions-table-container">
                    <table class="transactions-table">
                        <thead>
                            <tr>
                                <th>Receipt #</th>
                                <th>Student</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_transactions as $transaction): ?>
                            <tr>
                                <td>
                                    <span class="receipt-number"><?php echo $transaction['receipt_number']; ?></span>
                                </td>
                                <td>
                                    <div class="student-info">
                                        <span class="student-name"><?php echo $transaction['first_name'] . ' ' . $transaction['last_name']; ?></span>
                                        <span class="student-number"><?php echo $transaction['student_number']; ?></span>
                                    </div>
                                </td>
                                <td class="amount">UGX <?php echo number_format($transaction['amount'], 0); ?></td>
                                <td>
                                    <span class="payment-method"><?php echo ucfirst($transaction['payment_method']); ?></span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($transaction['payment_date'])); ?></td>
                                <td>
                                    <span class="status status-<?php echo $transaction['status']; ?>">
                                        <?php echo ucfirst($transaction['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-primary" onclick="printReceipt('<?php echo $transaction['receipt_number']; ?>')">
                                            <i class="fa-solid fa-print"></i>
                                        </button>
                                        <button class="btn btn-sm btn-info" onclick="viewDetails('<?php echo $transaction['id']; ?>')">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Financial Overview Charts -->
            <section class="financial-charts">
                <h2 class="section-title gold-glow">Financial Overview</h2>
                <div class="charts-grid">
                    <div class="chart-card stripe-horizontal">
                        <h3>Monthly Collections</h3>
                        <canvas id="monthlyCollectionsChart"></canvas>
                    </div>
                    <div class="chart-card stripe-vertical">
                        <h3>Payment Methods Distribution</h3>
                        <canvas id="paymentMethodsChart"></canvas>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Receipt Print Modal -->
    <div id="receiptModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Print Receipt</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body" id="receiptContent">
                <!-- Receipt content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" onclick="printReceiptContent()">Print</button>
                <button class="btn btn-secondary" onclick="closeModal()">Close</button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="js/bursar-dashboard.js"></script>
</body>
</html>
