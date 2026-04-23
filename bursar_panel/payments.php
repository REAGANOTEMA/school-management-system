<?php
session_start();
include('../assets/noSessionRedirect.php');
include('./verifyBursarRole.php');

// Database connection
$conn = new mysqli('localhost', 'root', '', 'school_management');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'record_payment':
                recordPayment($conn);
                break;
            case 'verify_payment':
                verifyPayment($conn);
                break;
            case 'approve_payment':
                approvePayment($conn);
                break;
            case 'reject_payment':
                rejectPayment($conn);
                break;
            case 'refund_payment':
                refundPayment($conn);
                break;
        }
    }
}

// Get payments
$payments = $conn->query("
    SELECT p.*, s.first_name, s.last_name, s.student_number, pr.program_name 
    FROM payments p 
    JOIN students s ON p.student_id = s.id 
    JOIN programs pr ON s.program_id = pr.id 
    ORDER BY p.payment_date DESC, p.created_at DESC 
");

// Get pending payments
$pending_payments = $conn->query("
    SELECT p.*, s.first_name, s.last_name, s.student_number 
    FROM payments p 
    JOIN students s ON p.student_id = s.id 
    WHERE p.status = 'pending' 
    ORDER BY p.created_at DESC
");

// Get payment methods statistics
$payment_methods = $conn->query("
    SELECT payment_method, COUNT(*) as count, SUM(amount) as total 
    FROM payments 
    WHERE status = 'completed' 
    GROUP BY payment_method
");

function recordPayment($conn) {
    $student_id = $_POST['student_id'];
    $amount = $_POST['amount'];
    $payment_method = $_POST['payment_method'];
    $transaction_id = $_POST['transaction_id'];
    $payment_date = $_POST['payment_date'];
    $notes = $_POST['notes'];
    
    // Generate receipt number
    $receipt_number = 'REC' . date('Y') . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert payment record
        $stmt = $conn->prepare("
            INSERT INTO payments 
            (student_id, receipt_number, amount, payment_method, transaction_id, payment_date, notes, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        
        $stmt->bind_param("issssss", $student_id, $receipt_number, $amount, $payment_method, $transaction_id, $payment_date, $notes);
        $stmt->execute();
        
        // Update student fee balance
        $update_stmt = $conn->prepare("
            UPDATE student_fees 
            SET paid_amount = paid_amount + ?, balance = balance - ? 
            WHERE student_id = ? AND balance > 0
        ");
        $update_stmt->bind_param("ddi", $amount, $amount, $student_id);
        $update_stmt->execute();
        
        // If mobile money or bank transfer, mark as pending verification
        if ($payment_method === 'mobile_money' || $payment_method === 'bank_transfer') {
            $_SESSION['info'] = "Payment recorded successfully! Awaiting verification.";
        } else {
            // Auto-approve cash payments
            $payment_id = $conn->insert_id;
            approvePaymentById($conn, $payment_id);
            $_SESSION['success'] = "Payment recorded and approved successfully!";
        }
        
        $conn->commit();
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error recording payment: " . $e->getMessage();
    }
    
    header("Location: payments.php");
    exit();
}

function verifyPayment($conn) {
    $payment_id = $_POST['payment_id'];
    $verification_status = $_POST['verification_status'];
    $verification_notes = $_POST['verification_notes'];
    
    $stmt = $conn->prepare("
        UPDATE payments 
        SET verification_status = ?, verification_notes = ?, verified_at = NOW() 
        WHERE id = ?
    ");
    
    $stmt->bind_param("ssi", $verification_status, $verification_notes, $payment_id);
    
    if ($stmt->execute()) {
        if ($verification_status === 'verified') {
            approvePaymentById($conn, $payment_id);
            $_SESSION['success'] = "Payment verified and approved!";
        } else {
            rejectPaymentById($conn, $payment_id);
            $_SESSION['warning'] = "Payment rejected!";
        }
    } else {
        $_SESSION['error'] = "Error verifying payment: " . $conn->error;
    }
    
    header("Location: payments.php");
    exit();
}

function approvePaymentById($conn, $payment_id) {
    // Get payment details
    $payment = $conn->prepare("SELECT * FROM payments WHERE id = ?");
    $payment->bind_param("i", $payment_id);
    $payment->execute();
    $payment_data = $payment->get_result()->fetch_assoc();
    
    if ($payment_data) {
        // Update payment status
        $update = $conn->prepare("UPDATE payments SET status = 'completed', approved_at = NOW() WHERE id = ?");
        $update->bind_param("i", $payment_id);
        $update->execute();
        
        // Send receipt to student (implementation needed)
        sendPaymentReceipt($payment_data);
    }
}

function rejectPaymentById($conn, $payment_id) {
    // Get payment details
    $payment = $conn->prepare("SELECT * FROM payments WHERE id = ?");
    $payment->bind_param("i", $payment_id);
    $payment->execute();
    $payment_data = $payment->get_result()->fetch_assoc();
    
    if ($payment_data) {
        // Update payment status
        $update = $conn->prepare("UPDATE payments SET status = 'rejected', rejected_at = NOW() WHERE id = ?");
        $update->bind_param("i", $payment_id);
        $update->execute();
        
        // Refund student balance
        $refund = $conn->prepare("
            UPDATE student_fees 
            SET paid_amount = paid_amount - ?, balance = balance + ? 
            WHERE student_id = ?
        ");
        $refund->bind_param("ddi", $payment_data['amount'], $payment_data['amount'], $payment_data['student_id']);
        $refund->execute();
    }
}

function sendPaymentReceipt($payment_data) {
    // Implementation for sending payment receipt via email/SMS
    // This would integrate with email/SMS services
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Processing - Bursar Dashboard</title>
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
            <a href="payments.php" class="active">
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
            <h1 class="page-title gold-glow">Payment Processing</h1>
            <p class="page-subtitle">Record, verify, and manage student payments</p>

            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success stripe-horizontal">
                    <i class="fa-solid fa-check-circle"></i>
                    <span><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger stripe-horizontal">
                    <i class="fa-solid fa-exclamation-circle"></i>
                    <span><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['warning'])): ?>
                <div class="alert alert-warning stripe-horizontal">
                    <i class="fa-solid fa-exclamation-triangle"></i>
                    <span><?php echo $_SESSION['warning']; unset($_SESSION['warning']); ?></span>
                </div>
            <?php endif; ?>

            <!-- Payment Statistics -->
            <section class="payment-stats">
                <div class="stats-grid">
                    <div class="stat-card stripe-horizontal gold-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Total Collections</h3>
                            <p class="stat-value">UGX <?php echo number_format(getTotalCollections($conn)); ?></p>
                            <span class="stat-period">This Month</span>
                        </div>
                    </div>

                    <div class="stat-card stripe-vertical red-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-clock"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Pending Verification</h3>
                            <p class="stat-value"><?php echo getPendingCount($conn); ?></p>
                            <span class="stat-period">Awaiting Review</span>
                        </div>
                    </div>

                    <div class="stat-card stripe-diagonal gold-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-mobile-alt"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Mobile Money</h3>
                            <p class="stat-value"><?php echo getMobileMoneyCount($conn); ?></p>
                            <span class="stat-period">Transactions</span>
                        </div>
                    </div>

                    <div class="stat-card stripe-pattern red-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-university"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Bank Transfers</h3>
                            <p class="stat-value"><?php echo getBankTransferCount($conn); ?></p>
                            <span class="stat-period">Transactions</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Record Payment Section -->
            <section class="record-payment-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Record Payment</h2>
                    <button class="btn btn-primary" onclick="showRecordPaymentModal()">
                        <i class="fa-solid fa-plus"></i>
                        New Payment
                    </button>
                </div>

                <!-- Quick Payment Form -->
                <div class="quick-payment-form stripe-vertical">
                    <form method="POST" action="payments.php" id="quickPaymentForm">
                        <input type="hidden" name="action" value="record_payment">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Student</label>
                                <select name="student_id" class="form-control" required>
                                    <option value="">Select Student</option>
                                    <?php
                                    $students = $conn->query("SELECT id, first_name, last_name, student_number FROM students ORDER BY last_name");
                                    while ($student = $students->fetch_assoc()) {
                                        echo "<option value='{$student['id']}'>{$student['first_name']} {$student['last_name']} ({$student['student_number']})</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Amount (UGX)</label>
                                <input type="number" name="amount" class="form-control" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Payment Method</label>
                                <select name="payment_method" class="form-control" required onchange="togglePaymentFields()">
                                    <option value="">Select Method</option>
                                    <option value="cash">Cash</option>
                                    <option value="mobile_money">Mobile Money</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="cheque">Cheque</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Payment Date</label>
                                <input type="date" name="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                        <div class="form-row" id="transactionFields" style="display: none;">
                            <div class="form-group">
                                <label class="form-label">Transaction ID</label>
                                <input type="text" name="transaction_id" class="form-control">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Upload Proof</label>
                                <input type="file" name="proof_file" class="form-control" accept="image/*,.pdf">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group full-width">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa-solid fa-save"></i>
                                Record Payment
                            </button>
                            <button type="reset" class="btn btn-secondary">
                                <i class="fa-solid fa-times"></i>
                                Clear
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <!-- Pending Verification -->
            <?php if ($pending_payments->num_rows > 0): ?>
            <section class="pending-verification-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Pending Verification</h2>
                    <span class="badge badge-warning"><?php echo $pending_payments->num_rows; ?> payments</span>
                </div>

                <div class="pending-payments-grid">
                    <?php while ($payment = $pending_payments->fetch_assoc()): ?>
                    <div class="pending-payment-card stripe-diagonal">
                        <div class="payment-header">
                            <h4><?php echo $payment['first_name'] . ' ' . $payment['last_name']; ?></h4>
                            <span class="receipt-number"><?php echo $payment['receipt_number']; ?></span>
                        </div>
                        <div class="payment-details">
                            <p><strong>Student Number:</strong> <?php echo $payment['student_number']; ?></p>
                            <p><strong>Amount:</strong> UGX <?php echo number_format($payment['amount']); ?></p>
                            <p><strong>Method:</strong> <?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></p>
                            <p><strong>Transaction ID:</strong> <?php echo $payment['transaction_id'] ?: 'N/A'; ?></p>
                            <p><strong>Date:</strong> <?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></p>
                            <?php if ($payment['notes']): ?>
                            <p><strong>Notes:</strong> <?php echo $payment['notes']; ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="payment-actions">
                            <button class="btn btn-sm btn-success" onclick="verifyPayment(<?php echo $payment['id']; ?>, 'verified')">
                                <i class="fa-solid fa-check"></i>
                                Approve
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="verifyPayment(<?php echo $payment['id']; ?>, 'rejected')">
                                <i class="fa-solid fa-times"></i>
                                Reject
                            </button>
                            <button class="btn btn-sm btn-info" onclick="viewPaymentDetails(<?php echo $payment['id']; ?>)">
                                <i class="fa-solid fa-eye"></i>
                                Details
                            </button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Payment History -->
            <section class="payment-history-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Payment History</h2>
                    <div class="filter-controls">
                        <select id="statusFilter" class="form-control">
                            <option value="">All Status</option>
                            <option value="completed">Completed</option>
                            <option value="pending">Pending</option>
                            <option value="rejected">Rejected</option>
                        </select>
                        <select id="methodFilter" class="form-control">
                            <option value="">All Methods</option>
                            <option value="cash">Cash</option>
                            <option value="mobile_money">Mobile Money</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                        </select>
                        <input type="date" id="dateFilter" class="form-control">
                    </div>
                </div>

                <div class="payments-table-container">
                    <table class="payments-table">
                        <thead>
                            <tr>
                                <th>Receipt #</th>
                                <th>Student</th>
                                <th>Program</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Transaction ID</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($payment = $payments->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="receipt-number"><?php echo $payment['receipt_number']; ?></span>
                                </td>
                                <td>
                                    <div class="student-info">
                                        <span class="student-name"><?php echo $payment['first_name'] . ' ' . $payment['last_name']; ?></span>
                                        <span class="student-number"><?php echo $payment['student_number']; ?></span>
                                    </div>
                                </td>
                                <td><?php echo $payment['program_name']; ?></td>
                                <td class="amount">UGX <?php echo number_format($payment['amount']); ?></td>
                                <td>
                                    <span class="payment-method"><?php echo ucfirst(str_replace('_', ' ', $payment['payment_method'])); ?></span>
                                </td>
                                <td><?php echo $payment['transaction_id'] ?: 'N/A'; ?></td>
                                <td><?php echo date('M d, Y', strtotime($payment['payment_date'])); ?></td>
                                <td>
                                    <span class="status status-<?php echo $payment['status']; ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-primary" onclick="printReceipt('<?php echo $payment['receipt_number']; ?>')">
                                            <i class="fa-solid fa-print"></i>
                                        </button>
                                        <button class="btn btn-sm btn-info" onclick="viewPaymentDetails(<?php echo $payment['id']; ?>)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <?php if ($payment['status'] === 'completed'): ?>
                                        <button class="btn btn-sm btn-warning" onclick="refundPayment(<?php echo $payment['id']; ?>)">
                                            <i class="fa-solid fa-undo"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Payment Methods Statistics -->
            <section class="payment-methods-stats">
                <h2 class="section-title gold-glow">Payment Methods Statistics</h2>
                <div class="methods-stats-grid">
                    <?php while ($method = $payment_methods->fetch_assoc()): ?>
                    <div class="method-stat-card stripe-horizontal">
                        <div class="method-icon">
                            <?php
                            $icon = 'fa-money-bill-wave';
                            switch ($method['payment_method']) {
                                case 'mobile_money':
                                    $icon = 'fa-mobile-alt';
                                    break;
                                case 'bank_transfer':
                                    $icon = 'fa-university';
                                    break;
                                case 'cheque':
                                    $icon = 'fa-file-invoice';
                                    break;
                            }
                            ?>
                            <i class="fa-solid <?php echo $icon; ?>"></i>
                        </div>
                        <div class="method-content">
                            <h4><?php echo ucfirst(str_replace('_', ' ', $method['payment_method'])); ?></h4>
                            <p class="method-count"><?php echo $method['count']; ?> transactions</p>
                            <p class="method-total">UGX <?php echo number_format($method['total']); ?></p>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </section>
        </div>
    </main>

    <!-- Payment Details Modal -->
    <div id="paymentDetailsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Payment Details</h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body" id="paymentDetailsContent">
                <!-- Payment details will be loaded here -->
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary" onclick="printReceiptFromModal()">Print Receipt</button>
                <button class="btn btn-secondary" onclick="closeModal('paymentDetailsModal')">Close</button>
            </div>
        </div>
    </div>

    <!-- Verification Modal -->
    <div id="verificationModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Verify Payment</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="payments.php" id="verificationForm">
                <input type="hidden" name="action" value="verify_payment">
                <input type="hidden" name="payment_id" id="verificationPaymentId">
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Verification Status</label>
                        <select name="verification_status" class="form-control" required>
                            <option value="">Select Status</option>
                            <option value="verified">Verified</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Verification Notes</label>
                        <textarea name="verification_notes" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Submit Verification</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('verificationModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/payments.js"></script>
</body>
</html>

<?php
// Helper functions
function getTotalCollections($conn) {
    $result = $conn->query("SELECT SUM(amount) as total FROM payments WHERE status = 'completed' AND MONTH(payment_date) = MONTH(CURRENT_DATE)");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}

function getPendingCount($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM payments WHERE status = 'pending'");
    $row = $result->fetch_assoc();
    return $row['count'];
}

function getMobileMoneyCount($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM payments WHERE payment_method = 'mobile_money' AND status = 'completed'");
    $row = $result->fetch_assoc();
    return $row['count'];
}

function getBankTransferCount($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM payments WHERE payment_method = 'bank_transfer' AND status = 'completed'");
    $row = $result->fetch_assoc();
    return $row['count'];
}
?>
