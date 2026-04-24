<?php
require_once 'config/database.php';
require_once 'classes/Auth.php';
require_once 'classes/Student.php';
require_once 'classes/Finance.php';

$database = new Database();
$auth = new Auth($database);
$student = new Student($database);
$finance = new Finance($database);

// Require authentication
$auth->requireAuth();
$auth->requireRole('student');

$current_user = $auth->getCurrentUser();
$student_info = $student->getStudentByUserId($current_user['user_id']);

if (!$student_info) {
    header('Location: login.php');
    exit();
}

// Get financial data
$balance = $finance->getStudentBalance($student_info['id']);
$payment_history = $finance->getPaymentHistory($student_info['id']);
$fee_structure = $finance->getFeeStructure($student_info['id']);
$payment_stats = $finance->getPaymentStatistics($student_info['id']);
$payment_methods = $finance->getPaymentMethods();

// Handle payment form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['make_payment'])) {
    $amount_paid = floatval($_POST['amount_paid']);
    $payment_method = $_POST['payment_method'];
    $transaction_id = $_POST['transaction_id'] ?? null;
    $description = $_POST['description'] ?? null;
    
    $result = $finance->processPayment($student_info['id'], $amount_paid, $payment_method, $transaction_id, $description);
    
    if ($result['success']) {
        // Generate receipt
        $receipt_result = $finance->generateReceipt($result['payment_id']);
        
        if ($receipt_result['success']) {
            $receipt_url = 'receipts/' . $receipt_result['filename'];
            $success_message = "Payment successful! <a href='$receipt_url' target='_blank' class='btn btn-sm btn-primary'><i class='fas fa-file-invoice me-1'></i>View Receipt</a> Receipt Number: " . $result['receipt_number'];
        } else {
            $success_message = "Payment successful! Receipt: " . $result['receipt_number'];
        }
        
        // Refresh data
        $balance = $finance->getStudentBalance($student_info['id']);
        $payment_history = $finance->getPaymentHistory($student_info['id']);
        $payment_stats = $finance->getPaymentStatistics($student_info['id']);
    } else {
        $error_message = $result['message'];
    }
}

// Handle receipt viewing
if (isset($_GET['view_receipt'])) {
    $payment_id = $_GET['view_receipt'];
    $receipt_result = $finance->generateReceipt($payment_id);
    
    if ($receipt_result['success']) {
        header('Location: receipts/' . $receipt_result['filename']);
        exit();
    } else {
        $error_message = "Receipt not found";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fees - Student Portal - ISNM</title>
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
        
        .fee-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .balance-status {
            font-size: 2rem;
            font-weight: 700;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .balance-status.paid {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
            border: 2px solid var(--success-color);
        }
        
        .balance-status.unpaid {
            background: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
            border: 2px solid var(--danger-color);
        }
        
        .balance-status.partial {
            background: rgba(255, 193, 7, 0.1);
            color: var(--warning-color);
            border: 2px solid var(--warning-color);
        }
        
        .fee-breakdown {
            background: rgba(10, 22, 40, 0.05);
            border-radius: 10px;
            padding: 20px;
        }
        
        .fee-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }
        
        .fee-item:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 1.1rem;
            color: var(--primary-color);
        }
        
        .payment-history-table {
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
        
        .progress {
            height: 25px;
            border-radius: 15px;
            background: rgba(10, 22, 40, 0.1);
        }
        
        .progress-bar {
            border-radius: 15px;
            font-weight: 600;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-item {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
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
        
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
                padding: 15px 0;
            }
            
            .main-content {
                padding: 20px 15px;
            }
            
            .balance-status {
                font-size: 1.5rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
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
                        <a href="fees.php" class="nav-link active">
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
                    <h1 class="mb-2">Fee Management</h1>
                    <p class="mb-0">View your fee status and make payments</p>
                </div>
                
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success-custom alert-custom">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger-custom alert-custom">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Balance Status -->
                <div class="fee-card">
                    <h4 class="mb-4">Current Fee Status</h4>
                    
                    <div class="balance-status <?php 
                        echo $balance ? (
                            $balance['balance'] <= 0 ? 'paid' : 
                            ($balance['amount_paid'] > 0 ? 'partial' : 'unpaid')
                        ) : 'unpaid'; 
                    ?>">
                        <?php 
                        if ($balance) {
                            if ($balance['balance'] <= 0) {
                                echo '✓ Fees Fully Paid';
                            } elseif ($balance['amount_paid'] > 0) {
                                echo '⚠ Partial Payment';
                            } else {
                                echo '✗ Fees Outstanding';
                            }
                        } else {
                            echo '✗ Fees Outstanding';
                        }
                        ?>
                    </div>
                    
                    <?php if ($balance): ?>
                        <div class="progress mb-3">
                            <?php 
                            $percentage = $balance['total_fee'] > 0 ? ($balance['amount_paid'] / $balance['total_fee']) * 100 : 0;
                            $progress_class = $percentage >= 100 ? 'bg-success' : ($percentage >= 50 ? 'bg-warning' : 'bg-danger');
                            ?>
                            <div class="progress-bar <?php echo $progress_class; ?>" 
                                 role="progressbar" 
                                 style="width: <?php echo $percentage; ?>%"
                                 aria-valuenow="<?php echo $percentage; ?>" 
                                 aria-valuemin="0" 
                                 aria-valuemax="100">
                                <?php echo round($percentage, 1); ?>% Paid
                            </div>
                        </div>
                        
                        <div class="row text-center">
                            <div class="col-md-4">
                                <h5>Total Fee</h5>
                                <h3 class="text-primary">UGX <?php echo number_format($balance['total_fee']); ?></h3>
                            </div>
                            <div class="col-md-4">
                                <h5>Amount Paid</h5>
                                <h3 class="text-success">UGX <?php echo number_format($balance['amount_paid']); ?></h3>
                            </div>
                            <div class="col-md-4">
                                <h5>Balance</h5>
                                <h3 class="text-danger">UGX <?php echo number_format($balance['balance']); ?></h3>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Fee Breakdown -->
                <?php if ($fee_structure): ?>
                    <div class="fee-card">
                        <h4 class="mb-4">Fee Breakdown</h4>
                        <div class="fee-breakdown">
                            <div class="fee-item">
                                <span>Tuition Fee</span>
                                <span>UGX <?php echo number_format($fee_structure['tuition_fee']); ?></span>
                            </div>
                            <div class="fee-item">
                                <span>Accommodation Fee</span>
                                <span>UGX <?php echo number_format($fee_structure['accommodation_fee']); ?></span>
                            </div>
                            <div class="fee-item">
                                <span>Library Fee</span>
                                <span>UGX <?php echo number_format($fee_structure['library_fee']); ?></span>
                            </div>
                            <div class="fee-item">
                                <span>Laboratory Fee</span>
                                <span>UGX <?php echo number_format($fee_structure['lab_fee']); ?></span>
                            </div>
                            <div class="fee-item">
                                <span>Other Fees</span>
                                <span>UGX <?php echo number_format($fee_structure['other_fees']); ?></span>
                            </div>
                            <div class="fee-item">
                                <span>Total</span>
                                <span>UGX <?php echo number_format($fee_structure['total_fee']); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Make Payment Form -->
                <?php if ($balance && $balance['balance'] > 0): ?>
                    <div class="fee-card">
                        <h4 class="mb-4">
                            <i class="fas fa-credit-card me-2"></i>
                            Make Payment
                        </h4>
                        
                        <!-- Payment Summary -->
                        <div class="payment-summary mb-4">
                            <div class="alert alert-info">
                                <h6 class="alert-heading">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Payment Summary
                                </h6>
                                <div class="row">
                                    <div class="col-md-4">
                                        <strong>Outstanding Balance:</strong><br>
                                        <span class="text-danger">UGX <?php echo number_format($balance['balance']); ?></span>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Minimum Payment:</strong><br>
                                        <span>UGX 1,000</span>
                                    </div>
                                    <div class="col-md-4">
                                        <strong>Due Date:</strong><br>
                                        <span>End of Semester</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <form method="POST" action="" id="paymentForm">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="amount_paid" class="form-label">
                                        <i class="fas fa-money-bill-wave me-1"></i>
                                        Amount to Pay (UGX)
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">UGX</span>
                                        <input type="number" class="form-control" id="amount_paid" name="amount_paid" 
                                               min="1000" max="<?php echo $balance['balance']; ?>" 
                                               value="<?php echo min(500000, $balance['balance']); ?>" required>
                                    </div>
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="setAmount(<?php echo $balance['balance']; ?>)">
                                            Pay Full Amount
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setAmount(500000)">
                                            Pay UGX 500,000
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="setAmount(250000)">
                                            Pay UGX 250,000
                                        </button>
                                    </div>
                                    <small class="text-muted">Maximum: UGX <?php echo number_format($balance['balance']); ?></small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="payment_method" class="form-label">
                                        <i class="fas fa-wallet me-1"></i>
                                        Payment Method
                                    </label>
                                    <select class="form-select" id="payment_method" name="payment_method" required onchange="toggleTransactionField()">
                                        <option value="">Select Payment Method</option>
                                        <?php foreach ($payment_methods as $key => $value): ?>
                                            <option value="<?php echo $key; ?>"><?php echo $value; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3" id="transaction_field" style="display: none;">
                                    <label for="transaction_id" class="form-label">
                                        <i class="fas fa-hashtag me-1"></i>
                                        Transaction ID
                                    </label>
                                    <input type="text" class="form-control" id="transaction_id" name="transaction_id" 
                                           placeholder="Enter transaction/reference number">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="description" class="form-label">
                                        <i class="fas fa-comment me-1"></i>
                                        Description
                                    </label>
                                    <input type="text" class="form-control" id="description" name="description" 
                                           placeholder="Payment description (optional)">
                                </div>
                            </div>
                            
                            <!-- Payment Confirmation -->
                            <div class="payment-confirmation mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="confirm_payment" required>
                                    <label class="form-check-label" for="confirm_payment">
                                        I confirm that the payment details are correct and I authorize this transaction.
                                    </label>
                                </div>
                            </div>
                            
                            <div class="d-flex gap-2">
                                <button type="submit" name="make_payment" class="btn btn-success-custom" id="submitBtn">
                                    <i class="fas fa-credit-card me-2"></i>
                                    Process Payment
                                </button>
                                <button type="button" class="btn btn-outline-secondary" onclick="resetForm()">
                                    <i class="fas fa-redo me-2"></i>
                                    Reset
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
                
                <!-- Payment Statistics -->
                <?php if ($payment_stats && $payment_stats['total_payments'] > 0): ?>
                    <div class="fee-card">
                        <h4 class="mb-4">Payment Statistics</h4>
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $payment_stats['total_payments']; ?></div>
                                <div class="stat-label">Total Payments</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value">UGX <?php echo number_format($payment_stats['total_paid'] ?? 0); ?></div>
                                <div class="stat-label">Total Amount Paid</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value">UGX <?php echo number_format($payment_stats['average_payment'] ?? 0); ?></div>
                                <div class="stat-label">Average Payment</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $payment_stats['last_payment_date'] ? date('M d, Y', strtotime($payment_stats['last_payment_date'])) : 'N/A'; ?></div>
                                <div class="stat-label">Last Payment</div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Payment History -->
                <div class="payment-history-table">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Receipt #</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Method</th>
                                    <th>Transaction ID</th>
                                    <th>Description</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($payment_history)): ?>
                                    <?php foreach ($payment_history as $payment): ?>
                                        <tr>
                                            <td><strong><?php echo htmlspecialchars($payment['receipt_number']); ?></strong></td>
                                            <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                            <td class="text-success">UGX <?php echo number_format($payment['amount_paid']); ?></td>
                                            <td><?php echo htmlspecialchars($payment_methods[$payment['payment_method']] ?? $payment['payment_method']); ?></td>
                                            <td><?php echo htmlspecialchars($payment['transaction_id'] ?? 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($payment['description'] ?? 'N/A'); ?></td>
                                            <td>
                                                <a href="fees.php?view_receipt=<?php echo $payment['id']; ?>" target="_blank" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-file-invoice me-1"></i>
                                                    Receipt
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center text-muted">No payment history available</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set amount function
        function setAmount(amount) {
            const maxAmount = <?php echo $balance['balance'] ?? 0; ?>;
            const finalAmount = Math.min(amount, maxAmount);
            document.getElementById('amount_paid').value = finalAmount;
            updatePaymentSummary();
        }
        
        // Toggle transaction field based on payment method
        function toggleTransactionField() {
            const paymentMethod = document.getElementById('payment_method').value;
            const transactionField = document.getElementById('transaction_field');
            const transactionInput = document.getElementById('transaction_id');
            
            if (paymentMethod === 'cash' || paymentMethod === 'scholarship') {
                transactionField.style.display = 'none';
                transactionInput.required = false;
            } else {
                transactionField.style.display = 'block';
                transactionInput.required = true;
            }
        }
        
        // Reset form
        function resetForm() {
            document.getElementById('paymentForm').reset();
            document.getElementById('transaction_field').style.display = 'none';
            updatePaymentSummary();
        }
        
        // Update payment summary
        function updatePaymentSummary() {
            const amount = parseFloat(document.getElementById('amount_paid').value) || 0;
            const maxAmount = <?php echo $balance['balance'] ?? 0; ?>;
            const remaining = maxAmount - amount;
            
            // You can update UI elements here if needed
        }
        
        // Format currency input
        document.getElementById('amount_paid').addEventListener('input', function(e) {
            let value = parseInt(e.target.value);
            const maxAmount = <?php echo $balance['balance'] ?? 0; ?>;
            if (value > maxAmount) {
                e.target.value = maxAmount;
            }
            updatePaymentSummary();
        });
        
        // Form validation
        document.getElementById('paymentForm').addEventListener('submit', function(e) {
            const amount = parseFloat(document.getElementById('amount_paid').value);
            const paymentMethod = document.getElementById('payment_method').value;
            const confirmChecked = document.getElementById('confirm_payment').checked;
            
            if (amount < 1000) {
                e.preventDefault();
                alert('Minimum payment amount is UGX 1,000');
                return;
            }
            
            if (!paymentMethod) {
                e.preventDefault();
                alert('Please select a payment method');
                return;
            }
            
            if (!confirmChecked) {
                e.preventDefault();
                alert('Please confirm the payment details');
                return;
            }
            
            // Show loading state
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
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
        
        // Initialize
        updatePaymentSummary();
    </script>
</body>
</html>
