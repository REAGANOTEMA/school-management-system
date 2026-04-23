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
            case 'add_account':
                addAccount($conn);
                break;
            case 'add_transaction':
                addTransaction($conn);
                break;
            case 'reconcile_bank':
                reconcileBank($conn);
                break;
            case 'generate_trial_balance':
                generateTrialBalance($conn);
                break;
            case 'generate_income_statement':
                generateIncomeStatement($conn);
                break;
        }
    }
}

// Get accounts data
$accounts = $conn->query("
    SELECT a.*, 
           (SELECT SUM(debit_amount) FROM transactions WHERE account_id = a.id) as total_debits,
           (SELECT SUM(credit_amount) FROM transactions WHERE account_id = a.id) as total_credits
    FROM chart_of_accounts a 
    ORDER BY a.account_code
");

$transactions = $conn->query("
    SELECT t.*, a.account_name, a.account_code 
    FROM transactions t 
    JOIN chart_of_accounts a ON t.account_id = a.id 
    ORDER BY t.transaction_date DESC, t.created_at DESC
");

$bank_accounts = $conn->query("SELECT * FROM bank_accounts ORDER BY bank_name");

function addAccount($conn) {
    $account_code = $_POST['account_code'];
    $account_name = $_POST['account_name'];
    $account_type = $_POST['account_type'];
    $description = $_POST['description'];
    
    $stmt = $conn->prepare("
        INSERT INTO chart_of_accounts 
        (account_code, account_name, account_type, description, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param("ssss", $account_code, $account_name, $account_type, $description);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Account added successfully!";
    } else {
        $_SESSION['error'] = "Error adding account: " . $conn->error;
    }
    
    header("Location: accounts-ledger.php");
    exit();
}

function addTransaction($conn) {
    $account_id = $_POST['account_id'];
    $transaction_date = $_POST['transaction_date'];
    $description = $_POST['description'];
    $debit_amount = $_POST['debit_amount'] ?: 0;
    $credit_amount = $_POST['credit_amount'] ?: 0;
    $reference_number = $_POST['reference_number'];
    
    $stmt = $conn->prepare("
        INSERT INTO transactions 
        (account_id, transaction_date, description, debit_amount, credit_amount, reference_number, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param("issddss", $account_id, $transaction_date, $description, $debit_amount, $credit_amount, $reference_number);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Transaction recorded successfully!";
    } else {
        $_SESSION['error'] = "Error recording transaction: " . $conn->error;
    }
    
    header("Location: accounts-ledger.php");
    exit();
}

function reconcileBank($conn) {
    $bank_account_id = $_POST['bank_account_id'];
    $statement_date = $_POST['statement_date'];
    $statement_balance = $_POST['statement_balance'];
    
    // Get book balance
    $book_balance = getBankBookBalance($conn, $bank_account_id);
    
    $reconciliation = $statement_balance - $book_balance;
    
    $stmt = $conn->prepare("
        INSERT INTO bank_reconciliations 
        (bank_account_id, statement_date, statement_balance, book_balance, reconciliation_amount, created_at) 
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param("isdddd", $bank_account_id, $statement_date, $statement_balance, $book_balance, $reconciliation);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Bank reconciliation completed successfully!";
    } else {
        $_SESSION['error'] = "Error reconciling bank: " . $conn->error;
    }
    
    header("Location: accounts-ledger.php");
    exit();
}

function getBankBookBalance($conn, $bank_account_id) {
    // This would calculate the actual book balance from transactions
    // For now, return a placeholder
    return 0;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accounts & Ledger - Bursar Dashboard</title>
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
            <a href="accounts-ledger.php" class="active">
                <span class="material-icons-sharp">account_balance_wallet</span>
                <h3>Accounts</h3>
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
            <h1 class="page-title gold-glow">Accounts & Ledger Management</h1>
            <p class="page-subtitle">General ledger, chart of accounts, and financial statements</p>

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

            <!-- Financial Overview -->
            <section class="financial-overview-section">
                <h2 class="section-title gold-glow">Financial Overview</h2>
                <div class="financial-stats-grid">
                    <div class="financial-stat-card stripe-horizontal gold-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-coins"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Total Assets</h3>
                            <p class="stat-value">UGX <?php echo number_format(getTotalAssets($conn)); ?></p>
                            <span class="stat-period">Current Balance</span>
                        </div>
                    </div>

                    <div class="financial-stat-card stripe-vertical red-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-credit-card"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Total Liabilities</h3>
                            <p class="stat-value">UGX <?php echo number_format(getTotalLiabilities($conn)); ?></p>
                            <span class="stat-period">Outstanding</span>
                        </div>
                    </div>

                    <div class="financial-stat-card stripe-diagonal gold-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Net Worth</h3>
                            <p class="stat-value">UGX <?php echo number_format(getNetWorth($conn)); ?></p>
                            <span class="stat-period">Assets - Liabilities</span>
                        </div>
                    </div>

                    <div class="financial-stat-card stripe-pattern red-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Monthly Revenue</h3>
                            <p class="stat-value">UGX <?php echo number_format(getMonthlyRevenue($conn)); ?></p>
                            <span class="stat-period">This Month</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Chart of Accounts -->
            <section class="chart-accounts-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Chart of Accounts</h2>
                    <div class="account-actions">
                        <button class="btn btn-primary" onclick="showAddAccountModal()">
                            <i class="fa-solid fa-plus"></i>
                            Add Account
                        </button>
                        <button class="btn btn-info" onclick="exportChartOfAccounts()">
                            <i class="fa-solid fa-download"></i>
                            Export
                        </button>
                    </div>
                </div>

                <div class="accounts-filters">
                    <select id="accountTypeFilter" class="form-control">
                        <option value="">All Types</option>
                        <option value="asset">Assets</option>
                        <option value="liability">Liabilities</option>
                        <option value="equity">Equity</option>
                        <option value="revenue">Revenue</option>
                        <option value="expense">Expenses</option>
                    </select>
                    <input type="text" id="accountSearch" class="form-control" placeholder="Search accounts...">
                </div>

                <div class="accounts-table-container">
                    <table class="accounts-table">
                        <thead>
                            <tr>
                                <th>Account Code</th>
                                <th>Account Name</th>
                                <th>Type</th>
                                <th>Description</th>
                                <th>Total Debits</th>
                                <th>Total Credits</th>
                                <th>Balance</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($account = $accounts->fetch_assoc()): ?>
                            <?php
                            $balance = $account['total_debits'] - $account['total_credits'];
                            $balance_class = $balance > 0 ? 'debit' : ($balance < 0 ? 'credit' : 'zero');
                            ?>
                            <tr>
                                <td>
                                    <span class="account-code"><?php echo $account['account_code']; ?></span>
                                </td>
                                <td>
                                    <span class="account-name"><?php echo $account['account_name']; ?></span>
                                </td>
                                <td>
                                    <span class="account-type <?php echo $account['account_type']; ?>">
                                        <?php echo ucfirst($account['account_type']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="account-description"><?php echo $account['description']; ?></span>
                                </td>
                                <td class="amount debit">UGX <?php echo number_format($account['total_debits']); ?></td>
                                <td class="amount credit">UGX <?php echo number_format($account['total_credits']); ?></td>
                                <td class="amount <?php echo $balance_class; ?>">
                                    UGX <?php echo number_format(abs($balance)); ?>
                                    <span class="balance-indicator"><?php echo $balance > 0 ? 'Dr' : ($balance < 0 ? 'Cr' : '0'); ?></span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-primary" onclick="viewAccountDetails(<?php echo $account['id']; ?>)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-info" onclick="editAccount(<?php echo $account['id']; ?>)">
                                            <i class="fa-solid fa-edit"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- General Ledger -->
            <section class="general-ledger-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">General Ledger</h2>
                    <div class="ledger-actions">
                        <button class="btn btn-primary" onclick="showAddTransactionModal()">
                            <i class="fa-solid fa-plus"></i>
                            Add Transaction
                        </button>
                        <button class="btn btn-info" onclick="exportLedger()">
                            <i class="fa-solid fa-download"></i>
                            Export
                        </button>
                    </div>
                </div>

                <div class="ledger-filters">
                    <select id="accountFilter" class="form-control">
                        <option value="">All Accounts</option>
                        <?php
                        $accounts = $conn->query("SELECT * FROM chart_of_accounts ORDER BY account_name");
                        while ($acc = $accounts->fetch_assoc()) {
                            echo "<option value='{$acc['id']}'>{$acc['account_name']}</option>";
                        }
                        ?>
                    </select>
                    <input type="date" id="dateFrom" class="form-control" value="<?php echo date('Y-m-01'); ?>">
                    <input type="date" id="dateTo" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="transactions-table-container">
                    <table class="transactions-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Account</th>
                                <th>Description</th>
                                <th>Reference</th>
                                <th>Debit</th>
                                <th>Credit</th>
                                <th>Balance</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($transaction = $transactions->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($transaction['transaction_date'])); ?></td>
                                <td>
                                    <div class="account-info">
                                        <span class="account-code"><?php echo $transaction['account_code']; ?></span>
                                        <span class="account-name"><?php echo $transaction['account_name']; ?></span>
                                    </div>
                                </td>
                                <td><?php echo $transaction['description']; ?></td>
                                <td>
                                    <span class="reference-number"><?php echo $transaction['reference_number']; ?></span>
                                </td>
                                <td class="amount debit">
                                    <?php echo $transaction['debit_amount'] > 0 ? 'UGX ' . number_format($transaction['debit_amount']) : '-'; ?>
                                </td>
                                <td class="amount credit">
                                    <?php echo $transaction['credit_amount'] > 0 ? 'UGX ' . number_format($transaction['credit_amount']) : '-'; ?>
                                </td>
                                <td class="amount">
                                    UGX <?php echo number_format($transaction['debit_amount'] - $transaction['credit_amount']); ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-info" onclick="viewTransactionDetails(<?php echo $transaction['id']; ?>)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning" onclick="editTransaction(<?php echo $transaction['id']; ?>)">
                                            <i class="fa-solid fa-edit"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Bank Reconciliation -->
            <section class="bank-reconciliation-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Bank Reconciliation</h2>
                    <button class="btn btn-primary" onclick="showReconciliationModal()">
                        <i class="fa-solid fa-balance-scale"></i>
                        Reconcile Bank
                    </button>
                </div>

                <div class="bank-accounts-grid">
                    <?php while ($bank = $bank_accounts->fetch_assoc()): ?>
                    <div class="bank-account-card stripe-diagonal">
                        <div class="bank-header">
                            <h4><?php echo $bank['bank_name']; ?></h4>
                            <span class="account-number"><?php echo $bank['account_number']; ?></span>
                        </div>
                        <div class="bank-details">
                            <div class="balance-item">
                                <span class="label">Book Balance:</span>
                                <span class="value">UGX <?php echo number_format($bank['book_balance']); ?></span>
                            </div>
                            <div class="balance-item">
                                <span class="label">Statement Balance:</span>
                                <span class="value">UGX <?php echo number_format($bank['statement_balance']); ?></span>
                            </div>
                            <div class="balance-item">
                                <span class="label">Difference:</span>
                                <span class="value <?php echo abs($bank['reconciliation_amount']) > 0 ? 'warning' : 'success'; ?>">
                                    UGX <?php echo number_format(abs($bank['reconciliation_amount'])); ?>
                                </span>
                            </div>
                        </div>
                        <div class="bank-actions">
                            <button class="btn btn-sm btn-primary" onclick="reconcileBankAccount(<?php echo $bank['id']; ?>)">
                                <i class="fa-solid fa-sync"></i>
                                Reconcile
                            </button>
                            <button class="btn btn-sm btn-info" onclick="viewBankDetails(<?php echo $bank['id']; ?>)">
                                <i class="fa-solid fa-eye"></i>
                                Details
                            </button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </section>

            <!-- Financial Statements -->
            <section class="financial-statements-section">
                <h2 class="section-title gold-glow">Financial Statements</h2>
                <div class="statements-grid">
                    <div class="statement-card stripe-horizontal" onclick="generateTrialBalance()">
                        <div class="statement-icon gold-glow">
                            <i class="fa-solid fa-balance-scale"></i>
                        </div>
                        <h3>Trial Balance</h3>
                        <p>Generate trial balance report</p>
                    </div>

                    <div class="statement-card stripe-vertical" onclick="generateIncomeStatement()">
                        <div class="statement-icon red-glow">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                        <h3>Income Statement</h3>
                        <p>Revenue and expenses summary</p>
                    </div>

                    <div class="statement-card stripe-diagonal" onclick="generateBalanceSheet()">
                        <div class="statement-icon gold-glow">
                            <i class="fa-solid fa-coins"></i>
                        </div>
                        <h3>Balance Sheet</h3>
                        <p>Assets, liabilities, and equity</p>
                    </div>

                    <div class="statement-card stripe-pattern" onclick="generateCashFlow()">
                        <div class="statement-icon red-glow">
                            <i class="fa-solid fa-water"></i>
                        </div>
                        <h3>Cash Flow Statement</h3>
                        <p>Cash inflows and outflows</p>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Add Account Modal -->
    <div id="addAccountModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add Account</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="accounts-ledger.php">
                <input type="hidden" name="action" value="add_account">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Account Code</label>
                            <input type="text" name="account_code" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Account Name</label>
                            <input type="text" name="account_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Account Type</label>
                            <select name="account_type" class="form-control" required>
                                <option value="">Select Type</option>
                                <option value="asset">Asset</option>
                                <option value="liability">Liability</option>
                                <option value="equity">Equity</option>
                                <option value="revenue">Revenue</option>
                                <option value="expense">Expense</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Add Account</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addAccountModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Transaction Modal -->
    <div id="addTransactionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add Transaction</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="accounts-ledger.php">
                <input type="hidden" name="action" value="add_transaction">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Account</label>
                            <select name="account_id" class="form-control" required>
                                <option value="">Select Account</option>
                                <?php
                                $accounts = $conn->query("SELECT * FROM chart_of_accounts ORDER BY account_name");
                                while ($acc = $accounts->fetch_assoc()) {
                                    echo "<option value='{$acc['id']}'>{$acc['account_code']} - {$acc['account_name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Transaction Date</label>
                            <input type="date" name="transaction_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Description</label>
                            <input type="text" name="description" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Reference Number</label>
                            <input type="text" name="reference_number" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Debit Amount (UGX)</label>
                            <input type="number" name="debit_amount" class="form-control" min="0">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Credit Amount (UGX)</label>
                            <input type="number" name="credit_amount" class="form-control" min="0">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Add Transaction</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addTransactionModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/accounts-ledger.js"></script>
</body>
</html>

<?php
// Helper functions
function getTotalAssets($conn) {
    $result = $conn->query("
        SELECT SUM(total_debits - total_credits) as total 
        FROM chart_of_accounts 
        WHERE account_type = 'asset'
    ");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}

function getTotalLiabilities($conn) {
    $result = $conn->query("
        SELECT SUM(total_credits - total_debits) as total 
        FROM chart_of_accounts 
        WHERE account_type = 'liability'
    ");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}

function getNetWorth($conn) {
    return getTotalAssets($conn) - getTotalLiabilities($conn);
}

function getMonthlyRevenue($conn) {
    $result = $conn->query("
        SELECT SUM(total_credits - total_debits) as total 
        FROM chart_of_accounts 
        WHERE account_type = 'revenue'
    ");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}
?>
