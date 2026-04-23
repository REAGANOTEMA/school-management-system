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
            case 'create_budget':
                createBudget($conn);
                break;
            case 'allocate_department_budget':
                allocateDepartmentBudget($conn);
                break;
            case 'add_expense':
                addExpense($conn);
                break;
            case 'approve_expense':
                approveExpense($conn);
                break;
            case 'reject_expense':
                rejectExpense($conn);
                break;
        }
    }
}

// Get budget data
$budgets = $conn->query("
    SELECT b.*, d.department_name, u.first_name, u.last_name as created_by_name
    FROM budgets b 
    LEFT JOIN departments d ON b.department_id = d.id 
    LEFT JOIN users u ON b.created_by = u.id 
    ORDER BY b.fiscal_year DESC, b.created_at DESC
");

$department_budgets = $conn->query("
    SELECT db.*, d.department_name, b.budget_name, b.total_amount as budget_total
    FROM department_budgets db 
    JOIN departments d ON db.department_id = d.id 
    JOIN budgets b ON db.budget_id = b.id 
    ORDER BY db.created_at DESC
");

$expenses = $conn->query("
    SELECT e.*, d.department_name, u.first_name, u.last_name as requested_by_name
    FROM expenses e 
    JOIN departments d ON e.department_id = d.id 
    JOIN users u ON e.requested_by = u.id 
    ORDER BY e.expense_date DESC, e.created_at DESC
");

$departments = $conn->query("SELECT * FROM departments ORDER BY department_name");

function createBudget($conn) {
    $budget_name = $_POST['budget_name'];
    $fiscal_year = $_POST['fiscal_year'];
    $total_amount = $_POST['total_amount'];
    $budget_type = $_POST['budget_type'];
    $description = $_POST['description'];
    
    $stmt = $conn->prepare("
        INSERT INTO budgets 
        (budget_name, fiscal_year, total_amount, budget_type, description, created_by, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param("ssdssi", $budget_name, $fiscal_year, $total_amount, $budget_type, $description, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Budget created successfully!";
    } else {
        $_SESSION['error'] = "Error creating budget: " . $conn->error;
    }
    
    header("Location: budgeting.php");
    exit();
}

function allocateDepartmentBudget($conn) {
    $budget_id = $_POST['budget_id'];
    $department_id = $_POST['department_id'];
    $allocated_amount = $_POST['allocated_amount'];
    
    // Check if allocation already exists
    $check = $conn->prepare("
        SELECT id FROM department_budgets 
        WHERE budget_id = ? AND department_id = ?
    ");
    $check->bind_param("ii", $budget_id, $department_id);
    $check->execute();
    
    if ($check->get_result()->num_rows > 0) {
        // Update existing allocation
        $stmt = $conn->prepare("
            UPDATE department_budgets 
            SET allocated_amount = ?, updated_at = NOW() 
            WHERE budget_id = ? AND department_id = ?
        ");
        $stmt->bind_param("dii", $allocated_amount, $budget_id, $department_id);
    } else {
        // Create new allocation
        $stmt = $conn->prepare("
            INSERT INTO department_budgets 
            (budget_id, department_id, allocated_amount, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->bind_param("iid", $budget_id, $department_id, $allocated_amount);
    }
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Budget allocated successfully!";
    } else {
        $_SESSION['error'] = "Error allocating budget: " . $conn->error;
    }
    
    header("Location: budgeting.php");
    exit();
}

function addExpense($conn) {
    $department_id = $_POST['department_id'];
    $expense_category = $_POST['expense_category'];
    $amount = $_POST['amount'];
    $expense_date = $_POST['expense_date'];
    $description = $_POST['description'];
    $receipt_file = $_FILES['receipt_file'] ?? null;
    
    // Handle file upload
    $receipt_path = null;
    if ($receipt_file && $receipt_file['error'] === 0) {
        $upload_dir = 'uploads/receipts/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . '_' . basename($receipt_file['name']);
        $receipt_path = $upload_dir . $file_name;
        
        if (!move_uploaded_file($receipt_file['tmp_name'], $receipt_path)) {
            $_SESSION['error'] = "Error uploading receipt file";
            header("Location: budgeting.php");
            exit();
        }
    }
    
    $stmt = $conn->prepare("
        INSERT INTO expenses 
        (department_id, expense_category, amount, expense_date, description, receipt_file, requested_by, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
    ");
    
    $stmt->bind_param("isdsssi", $department_id, $expense_category, $amount, $expense_date, $description, $receipt_path, $_SESSION['user_id']);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Expense added successfully! Awaiting approval.";
    } else {
        $_SESSION['error'] = "Error adding expense: " . $conn->error;
    }
    
    header("Location: budgeting.php");
    exit();
}

function approveExpense($conn) {
    $expense_id = $_POST['expense_id'];
    $approval_notes = $_POST['approval_notes'];
    
    $stmt = $conn->prepare("
        UPDATE expenses 
        SET status = 'approved', approved_by = ?, approved_at = NOW(), approval_notes = ? 
        WHERE id = ?
    ");
    
    $stmt->bind_param("isi", $_SESSION['user_id'], $approval_notes, $expense_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Expense approved successfully!";
    } else {
        $_SESSION['error'] = "Error approving expense: " . $conn->error;
    }
    
    header("Location: budgeting.php");
    exit();
}

function rejectExpense($conn) {
    $expense_id = $_POST['expense_id'];
    $rejection_reason = $_POST['rejection_reason'];
    
    $stmt = $conn->prepare("
        UPDATE expenses 
        SET status = 'rejected', approved_by = ?, approved_at = NOW(), approval_notes = ? 
        WHERE id = ?
    ");
    
    $stmt->bind_param("isi", $_SESSION['user_id'], $rejection_reason, $expense_id);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Expense rejected successfully!";
    } else {
        $_SESSION['error'] = "Error rejecting expense: " . $conn->error;
    }
    
    header("Location: budgeting.php");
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
    <title>Budgeting & Expenditure - Bursar Dashboard</title>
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
            <a href="budgeting.php" class="active">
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
            <h1 class="page-title gold-glow">Budgeting & Expenditure Management</h1>
            <p class="page-subtitle">Create budgets, allocate funds, and track expenses</p>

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

            <!-- Budget Overview -->
            <section class="budget-overview-section">
                <h2 class="section-title gold-glow">Budget Overview</h2>
                <div class="budget-stats-grid">
                    <div class="budget-stat-card stripe-horizontal gold-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-wallet"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Total Budget</h3>
                            <p class="stat-value">UGX <?php echo number_format(getTotalBudget($conn)); ?></p>
                            <span class="stat-period">This Fiscal Year</span>
                        </div>
                    </div>

                    <div class="budget-stat-card stripe-vertical red-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-shopping-cart"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Total Expenses</h3>
                            <p class="stat-value">UGX <?php echo number_format(getTotalExpenses($conn)); ?></p>
                            <span class="stat-period">This Fiscal Year</span>
                        </div>
                    </div>

                    <div class="budget-stat-card stripe-diagonal gold-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-piggy-bank"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Remaining Balance</h3>
                            <p class="stat-value">UGX <?php echo number_format(getRemainingBalance($conn)); ?></p>
                            <span class="stat-period">Available Funds</span>
                        </div>
                    </div>

                    <div class="budget-stat-card stripe-pattern red-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-percentage"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Budget Utilization</h3>
                            <p class="stat-value"><?php echo getBudgetUtilization($conn); ?>%</p>
                            <span class="stat-period">Of Total Budget</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Budget Management -->
            <section class="budget-management-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Budget Management</h2>
                    <button class="btn btn-primary" onclick="showCreateBudgetModal()">
                        <i class="fa-solid fa-plus"></i>
                        Create Budget
                    </button>
                </div>

                <div class="budgets-table-container">
                    <table class="budgets-table">
                        <thead>
                            <tr>
                                <th>Budget Name</th>
                                <th>Fiscal Year</th>
                                <th>Total Amount</th>
                                <th>Allocated</th>
                                <th>Spent</th>
                                <th>Remaining</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($budget = $budgets->fetch_assoc()): ?>
                            <?php
                            $allocated = getBudgetAllocated($conn, $budget['id']);
                            $spent = getBudgetSpent($conn, $budget['id']);
                            $remaining = $budget['total_amount'] - $spent;
                            ?>
                            <tr>
                                <td>
                                    <div class="budget-info">
                                        <span class="budget-name"><?php echo $budget['budget_name']; ?></span>
                                        <span class="budget-description"><?php echo $budget['description']; ?></span>
                                    </div>
                                </td>
                                <td><?php echo $budget['fiscal_year']; ?></td>
                                <td class="amount">UGX <?php echo number_format($budget['total_amount']); ?></td>
                                <td class="amount">UGX <?php echo number_format($allocated); ?></td>
                                <td class="amount">UGX <?php echo number_format($spent); ?></td>
                                <td class="amount <?php echo $remaining < 0 ? 'negative' : 'positive'; ?>">
                                    UGX <?php echo number_format($remaining); ?>
                                </td>
                                <td>
                                    <span class="budget-type"><?php echo ucfirst($budget['budget_type']); ?></span>
                                </td>
                                <td>
                                    <span class="status status-<?php echo $remaining < 0 ? 'warning' : 'active'; ?>">
                                        <?php echo $remaining < 0 ? 'Over Budget' : 'Active'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-primary" onclick="allocateBudget(<?php echo $budget['id']; ?>)">
                                            <i class="fa-solid fa-chart-pie"></i>
                                        </button>
                                        <button class="btn btn-sm btn-info" onclick="viewBudgetDetails(<?php echo $budget['id']; ?>)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning" onclick="editBudget(<?php echo $budget['id']; ?>)">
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

            <!-- Department Budgets -->
            <section class="department-budgets-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Department Budgets</h2>
                    <button class="btn btn-primary" onclick="showAllocateBudgetModal()">
                        <i class="fa-solid fa-plus"></i>
                        Allocate Budget
                    </button>
                </div>

                <div class="department-budgets-grid">
                    <?php while ($dept_budget = $department_budgets->fetch_assoc()): ?>
                    <?php
                    $spent = getDepartmentSpent($conn, $dept_budget['department_id'], $dept_budget['budget_id']);
                    $remaining = $dept_budget['allocated_amount'] - $spent;
                    ?>
                    <div class="dept-budget-card stripe-diagonal">
                        <div class="dept-budget-header">
                            <h4><?php echo $dept_budget['department_name']; ?></h4>
                            <span class="status status-<?php echo $remaining < 0 ? 'warning' : 'active'; ?>">
                                <?php echo $remaining < 0 ? 'Over Budget' : 'Active'; ?>
                            </span>
                        </div>
                        <div class="dept-budget-details">
                            <div class="budget-item">
                                <span class="label">Budget:</span>
                                <span class="value">UGX <?php echo number_format($dept_budget['allocated_amount']); ?></span>
                            </div>
                            <div class="budget-item">
                                <span class="label">Spent:</span>
                                <span class="value">UGX <?php echo number_format($spent); ?></span>
                            </div>
                            <div class="budget-item">
                                <span class="label">Remaining:</span>
                                <span class="value <?php echo $remaining < 0 ? 'negative' : 'positive'; ?>">
                                    UGX <?php echo number_format($remaining); ?>
                                </span>
                            </div>
                        </div>
                        <div class="budget-progress">
                            <div class="progress">
                                <div class="progress-bar" style="width: <?php echo min(($spent / $dept_budget['allocated_amount']) * 100, 100); ?>%"></div>
                            </div>
                            <span class="progress-text"><?php echo round(($spent / $dept_budget['allocated_amount']) * 100, 1); ?>% used</span>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </section>

            <!-- Expense Management -->
            <section class="expense-management-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Expense Management</h2>
                    <button class="btn btn-primary" onclick="showAddExpenseModal()">
                        <i class="fa-solid fa-plus"></i>
                        Add Expense
                    </button>
                </div>

                <div class="expense-filters">
                    <select id="statusFilter" class="form-control">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                    <select id="departmentFilter" class="form-control">
                        <option value="">All Departments</option>
                        <?php while ($dept = $departments->fetch_assoc()): ?>
                        <option value="<?php echo $dept['id']; ?>"><?php echo $dept['department_name']; ?></option>
                        <?php endwhile; ?>
                    </select>
                    <input type="date" id="dateFilter" class="form-control">
                </div>

                <div class="expenses-table-container">
                    <table class="expenses-table">
                        <thead>
                            <tr>
                                <th>Expense ID</th>
                                <th>Department</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Amount</th>
                                <th>Date</th>
                                <th>Requested By</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($expense = $expenses->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <span class="expense-id">#<?php echo str_pad($expense['id'], 6, '0', STR_PAD_LEFT); ?></span>
                                </td>
                                <td><?php echo $expense['department_name']; ?></td>
                                <td>
                                    <span class="expense-category"><?php echo ucfirst(str_replace('_', ' ', $expense['expense_category'])); ?></span>
                                </td>
                                <td>
                                    <div class="expense-description">
                                        <span><?php echo $expense['description']; ?></span>
                                        <?php if ($expense['receipt_file']): ?>
                                        <a href="<?php echo $expense['receipt_file']; ?>" target="_blank" class="receipt-link">
                                            <i class="fa-solid fa-file-invoice"></i>
                                            View Receipt
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="amount">UGX <?php echo number_format($expense['amount']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($expense['expense_date'])); ?></td>
                                <td><?php echo $expense['requested_by_name']; ?></td>
                                <td>
                                    <span class="status status-<?php echo $expense['status']; ?>">
                                        <?php echo ucfirst($expense['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($expense['status'] === 'pending'): ?>
                                        <button class="btn btn-sm btn-success" onclick="approveExpense(<?php echo $expense['id']; ?>)">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="rejectExpense(<?php echo $expense['id']; ?>)">
                                            <i class="fa-solid fa-times"></i>
                                        </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-info" onclick="viewExpenseDetails(<?php echo $expense['id']; ?>)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>

    <!-- Create Budget Modal -->
    <div id="createBudgetModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Create Budget</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="budgeting.php">
                <input type="hidden" name="action" value="create_budget">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Budget Name</label>
                            <input type="text" name="budget_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Fiscal Year</label>
                            <input type="text" name="fiscal_year" class="form-control" value="<?php echo date('Y'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Total Amount (UGX)</label>
                            <input type="number" name="total_amount" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Budget Type</label>
                            <select name="budget_type" class="form-control" required>
                                <option value="annual">Annual</option>
                                <option value="semester">Semester</option>
                                <option value="term">Term</option>
                                <option value="project">Project</option>
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Create Budget</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createBudgetModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Expense Modal -->
    <div id="addExpenseModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add Expense</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="budgeting.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_expense">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Department</label>
                            <select name="department_id" class="form-control" required>
                                <option value="">Select Department</option>
                                <?php
                                $departments = $conn->query("SELECT * FROM departments ORDER BY department_name");
                                while ($dept = $departments->fetch_assoc()) {
                                    echo "<option value='{$dept['id']}'>{$dept['department_name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Expense Category</label>
                            <select name="expense_category" class="form-control" required>
                                <option value="">Select Category</option>
                                <option value="utilities">Utilities</option>
                                <option value="supplies">Supplies</option>
                                <option value="maintenance">Maintenance</option>
                                <option value="salaries">Salaries</option>
                                <option value="equipment">Equipment</option>
                                <option value="travel">Travel</option>
                                <option value="training">Training</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Amount (UGX)</label>
                            <input type="number" name="amount" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Expense Date</label>
                            <input type="date" name="expense_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Receipt File</label>
                            <input type="file" name="receipt_file" class="form-control" accept="image/*,.pdf">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Add Expense</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addExpenseModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/budgeting.js"></script>
</body>
</html>

<?php
// Helper functions
function getTotalBudget($conn) {
    $result = $conn->query("SELECT SUM(total_amount) as total FROM budgets WHERE fiscal_year = " . date('Y'));
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}

function getTotalExpenses($conn) {
    $result = $conn->query("SELECT SUM(amount) as total FROM expenses WHERE status = 'approved' AND YEAR(expense_date) = " . date('Y'));
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}

function getRemainingBalance($conn) {
    $total = getTotalBudget($conn);
    $spent = getTotalExpenses($conn);
    return $total - $spent;
}

function getBudgetUtilization($conn) {
    $total = getTotalBudget($conn);
    $spent = getTotalExpenses($conn);
    return $total > 0 ? round(($spent / $total) * 100, 1) : 0;
}

function getBudgetAllocated($conn, $budget_id) {
    $result = $conn->query("SELECT SUM(allocated_amount) as total FROM department_budgets WHERE budget_id = $budget_id");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}

function getBudgetSpent($conn, $budget_id) {
    $result = $conn->query("SELECT SUM(e.amount) as total FROM expenses e JOIN department_budgets db ON e.department_id = db.department_id WHERE db.budget_id = $budget_id AND e.status = 'approved'");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}

function getDepartmentSpent($conn, $department_id, $budget_id) {
    $result = $conn->query("SELECT SUM(amount) as total FROM expenses WHERE department_id = $department_id AND status = 'approved'");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}
?>
