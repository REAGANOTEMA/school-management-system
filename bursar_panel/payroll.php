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
            case 'add_employee':
                addEmployee($conn);
                break;
            case 'process_payroll':
                processPayroll($conn);
                break;
            case 'update_salary':
                updateSalary($conn);
                break;
            case 'add_allowance':
                addAllowance($conn);
                break;
            case 'add_deduction':
                addDeduction($conn);
                break;
            case 'generate_payslip':
                generatePayslip($conn);
                break;
        }
    }
}

// Get payroll data
$employees = $conn->query("
    SELECT e.*, d.department_name, p.position_name 
    FROM employees e 
    LEFT JOIN departments d ON e.department_id = d.id 
    LEFT JOIN positions p ON e.position_id = p.id 
    WHERE e.status = 'active'
    ORDER BY e.last_name, e.first_name
");

$payroll_records = $conn->query("
    SELECT pr.*, e.first_name, e.last_name, e.employee_number, d.department_name 
    FROM payroll_records pr 
    JOIN employees e ON pr.employee_id = e.id 
    LEFT JOIN departments d ON e.department_id = d.id 
    ORDER BY pr.pay_period DESC, e.last_name
");

$departments = $conn->query("SELECT * FROM departments ORDER BY department_name");
$positions = $conn->query("SELECT * FROM positions ORDER BY position_name");

function addEmployee($conn) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $employee_number = $_POST['employee_number'];
    $department_id = $_POST['department_id'];
    $position_id = $_POST['position_id'];
    $basic_salary = $_POST['basic_salary'];
    $bank_name = $_POST['bank_name'];
    $bank_account = $_POST['bank_account'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $hire_date = $_POST['hire_date'];
    
    $stmt = $conn->prepare("
        INSERT INTO employees 
        (first_name, last_name, employee_number, department_id, position_id, basic_salary, 
         bank_name, bank_account, email, phone, hire_date, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
    ");
    
    $stmt->bind_param("sssiidssssss", $first_name, $last_name, $employee_number, $department_id, 
                     $position_id, $basic_salary, $bank_name, $bank_account, $email, $phone, $hire_date);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Employee added successfully!";
    } else {
        $_SESSION['error'] = "Error adding employee: " . $conn->error;
    }
    
    header("Location: payroll.php");
    exit();
}

function processPayroll($conn) {
    $pay_period = $_POST['pay_period'];
    $pay_date = $_POST['pay_date'];
    
    // Get all active employees
    $employees = $conn->query("SELECT * FROM employees WHERE status = 'active'");
    
    $conn->begin_transaction();
    
    try {
        while ($employee = $employees->fetch_assoc()) {
            $gross_salary = calculateGrossSalary($conn, $employee['id']);
            $total_deductions = calculateTotalDeductions($conn, $employee['id'], $gross_salary);
            $net_salary = $gross_salary - $total_deductions;
            
            // Check if payroll already processed for this period
            $check = $conn->prepare("
                SELECT id FROM payroll_records 
                WHERE employee_id = ? AND pay_period = ?
            ");
            $check->bind_param("is", $employee['id'], $pay_period);
            $check->execute();
            
            if ($check->get_result()->num_rows === 0) {
                // Insert payroll record
                $stmt = $conn->prepare("
                    INSERT INTO payroll_records 
                    (employee_id, pay_period, pay_date, basic_salary, allowances, gross_salary, 
                     deductions, net_salary, status, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'processed', NOW())
                ");
                
                $allowances = calculateAllowances($conn, $employee['id']);
                
                $stmt->bind_param("issdddddd", $employee['id'], $pay_period, $pay_date, 
                                 $employee['basic_salary'], $allowances, $gross_salary, 
                                 $total_deductions, $net_salary);
                $stmt->execute();
            }
        }
        
        $conn->commit();
        $_SESSION['success'] = "Payroll processed successfully for period: $pay_period";
        
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error'] = "Error processing payroll: " . $e->getMessage();
    }
    
    header("Location: payroll.php");
    exit();
}

function calculateGrossSalary($conn, $employee_id) {
    $employee = $conn->prepare("SELECT basic_salary FROM employees WHERE id = ?");
    $employee->bind_param("i", $employee_id);
    $employee->execute();
    $emp_data = $employee->get_result()->fetch_assoc();
    
    $allowances = calculateAllowances($conn, $employee_id);
    
    return $emp_data['basic_salary'] + $allowances;
}

function calculateAllowances($conn, $employee_id) {
    $result = $conn->query("
        SELECT SUM(amount) as total FROM allowances 
        WHERE employee_id = ? AND status = 'active'
    ");
    $result->bind_param("i", $employee_id);
    $result->execute();
    $row = $result->get_result()->fetch_assoc();
    
    return $row['total'] ?: 0;
}

function calculateTotalDeductions($conn, $employee_id, $gross_salary) {
    $total = 0;
    
    // Get percentage-based deductions
    $result = $conn->query("
        SELECT percentage FROM deductions 
        WHERE employee_id = ? AND status = 'active' AND type = 'percentage'
    ");
    $result->bind_param("i", $employee_id);
    $result->execute();
    
    while ($deduction = $result->fetch_assoc()) {
        $total += ($gross_salary * $deduction['percentage']) / 100;
    }
    
    // Get fixed amount deductions
    $result = $conn->query("
        SELECT SUM(amount) as total FROM deductions 
        WHERE employee_id = ? AND status = 'active' AND type = 'fixed'
    ");
    $result->bind_param("i", $employee_id);
    $result->execute();
    $fixed = $result->get_result()->fetch_assoc();
    
    $total += $fixed['total'] ?: 0;
    
    return $total;
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Management - Bursar Dashboard</title>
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
            <a href="payroll.php" class="active">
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
            <h1 class="page-title gold-glow">Payroll Management</h1>
            <p class="page-subtitle">Manage staff salaries, allowances, and payroll processing</p>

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

            <!-- Payroll Overview -->
            <section class="payroll-overview-section">
                <h2 class="section-title gold-glow">Payroll Overview</h2>
                <div class="payroll-stats-grid">
                    <div class="payroll-stat-card stripe-horizontal gold-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Total Employees</h3>
                            <p class="stat-value"><?php echo getTotalEmployees($conn); ?></p>
                            <span class="stat-period">Active Staff</span>
                        </div>
                    </div>

                    <div class="payroll-stat-card stripe-vertical red-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-money-bill-wave"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Monthly Payroll</h3>
                            <p class="stat-value">UGX <?php echo number_format(getMonthlyPayroll($conn)); ?></p>
                            <span class="stat-period">This Month</span>
                        </div>
                    </div>

                    <div class="payroll-stat-card stripe-diagonal gold-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-hand-holding-usd"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Average Salary</h3>
                            <p class="stat-value">UGX <?php echo number_format(getAverageSalary($conn)); ?></p>
                            <span class="stat-period">Per Employee</span>
                        </div>
                    </div>

                    <div class="payroll-stat-card stripe-pattern red-glow">
                        <div class="stat-icon">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                        <div class="stat-content">
                            <h3>Last Processed</h3>
                            <p class="stat-value"><?php echo getLastPayrollDate($conn); ?></p>
                            <span class="stat-period">Pay Period</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Quick Actions -->
            <section class="quick-actions-section">
                <h2 class="section-title gold-glow">Quick Actions</h2>
                <div class="actions-grid">
                    <div class="action-card stripe-diagonal" onclick="showAddEmployeeModal()">
                        <div class="action-icon gold-glow">
                            <i class="fa-solid fa-user-plus"></i>
                        </div>
                        <h3>Add Employee</h3>
                        <p>Register new staff member</p>
                    </div>

                    <div class="action-card stripe-vertical" onclick="showProcessPayrollModal()">
                        <div class="action-icon red-glow">
                            <i class="fa-solid fa-calculator"></i>
                        </div>
                        <h3>Process Payroll</h3>
                        <p>Calculate monthly salaries</p>
                    </div>

                    <div class="action-card stripe-horizontal" onclick="showAddAllowanceModal()">
                        <div class="action-icon gold-glow">
                            <i class="fa-solid fa-plus-circle"></i>
                        </div>
                        <h3>Add Allowance</h3>
                        <p>Employee allowances</p>
                    </div>

                    <div class="action-card stripe-pattern" onclick="showAddDeductionModal()">
                        <div class="action-icon red-glow">
                            <i class="fa-solid fa-minus-circle"></i>
                        </div>
                        <h3>Add Deduction</h3>
                        <p>Employee deductions</p>
                    </div>
                </div>
            </section>

            <!-- Employee Management -->
            <section class="employee-management-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Employee Management</h2>
                    <div class="filter-controls">
                        <select id="departmentFilter" class="form-control">
                            <option value="">All Departments</option>
                            <?php while ($dept = $departments->fetch_assoc()): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo $dept['department_name']; ?></option>
                            <?php endwhile; ?>
                        </select>
                        <input type="text" id="employeeSearch" class="form-control" placeholder="Search employees...">
                    </div>
                </div>

                <div class="employees-table-container">
                    <table class="employees-table">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Employee Number</th>
                                <th>Department</th>
                                <th>Position</th>
                                <th>Basic Salary</th>
                                <th>Bank Account</th>
                                <th>Hire Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($employee = $employees->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="employee-info">
                                        <span class="employee-name"><?php echo $employee['first_name'] . ' ' . $employee['last_name']; ?></span>
                                        <span class="employee-contact"><?php echo $employee['email']; ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="employee-number"><?php echo $employee['employee_number']; ?></span>
                                </td>
                                <td><?php echo $employee['department_name'] ?: 'Not Assigned'; ?></td>
                                <td><?php echo $employee['position_name'] ?: 'Not Assigned'; ?></td>
                                <td class="salary">UGX <?php echo number_format($employee['basic_salary']); ?></td>
                                <td>
                                    <div class="bank-info">
                                        <span class="bank-name"><?php echo $employee['bank_name']; ?></span>
                                        <span class="account-number"><?php echo $employee['bank_account']; ?></span>
                                    </div>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($employee['hire_date'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-primary" onclick="viewEmployeeDetails(<?php echo $employee['id']; ?>)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-info" onclick="editEmployee(<?php echo $employee['id']; ?>)">
                                            <i class="fa-solid fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-success" onclick="generatePayslip(<?php echo $employee['id']; ?>)">
                                            <i class="fa-solid fa-file-invoice"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Payroll Records -->
            <section class="payroll-records-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Payroll Records</h2>
                    <div class="filter-controls">
                        <select id="periodFilter" class="form-control">
                            <option value="">All Periods</option>
                            <option value="<?php echo date('Y-m'); ?>"><?php echo date('F Y'); ?></option>
                            <option value="<?php echo date('Y-m', strtotime('-1 month')); ?>"><?php echo date('F Y', strtotime('-1 month')); ?></option>
                        </select>
                        <button class="btn btn-primary" onclick="exportPayrollReport()">
                            <i class="fa-solid fa-download"></i>
                            Export Report
                        </button>
                    </div>
                </div>

                <div class="payroll-records-table-container">
                    <table class="payroll-records-table">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Pay Period</th>
                                <th>Basic Salary</th>
                                <th>Allowances</th>
                                <th>Gross Salary</th>
                                <th>Deductions</th>
                                <th>Net Salary</th>
                                <th>Pay Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($record = $payroll_records->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <div class="employee-info">
                                        <span class="employee-name"><?php echo $record['first_name'] . ' ' . $record['last_name']; ?></span>
                                        <span class="employee-number"><?php echo $record['employee_number']; ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="pay-period"><?php echo date('F Y', strtotime($record['pay_period'] . '-01')); ?></span>
                                </td>
                                <td class="salary">UGX <?php echo number_format($record['basic_salary']); ?></td>
                                <td class="salary">UGX <?php echo number_format($record['allowances']); ?></td>
                                <td class="salary gross">UGX <?php echo number_format($record['gross_salary']); ?></td>
                                <td class="salary deductions">UGX <?php echo number_format($record['deductions']); ?></td>
                                <td class="salary net">UGX <?php echo number_format($record['net_salary']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($record['pay_date'])); ?></td>
                                <td>
                                    <span class="status status-<?php echo $record['status']; ?>">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-primary" onclick="printPayslip(<?php echo $record['id']; ?>)">
                                            <i class="fa-solid fa-print"></i>
                                        </button>
                                        <button class="btn btn-sm btn-info" onclick="viewPayslipDetails(<?php echo $record['id']; ?>)">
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

    <!-- Add Employee Modal -->
    <div id="addEmployeeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add Employee</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="payroll.php">
                <input type="hidden" name="action" value="add_employee">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Employee Number</label>
                            <input type="text" name="employee_number" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Department</label>
                            <select name="department_id" class="form-control">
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
                            <label class="form-label">Position</label>
                            <select name="position_id" class="form-control">
                                <option value="">Select Position</option>
                                <?php
                                $positions = $conn->query("SELECT * FROM positions ORDER BY position_name");
                                while ($pos = $positions->fetch_assoc()) {
                                    echo "<option value='{$pos['id']}'>{$pos['position_name']}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Basic Salary (UGX)</label>
                            <input type="number" name="basic_salary" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bank Name</label>
                            <input type="text" name="bank_name" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Bank Account</label>
                            <input type="text" name="bank_account" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Phone</label>
                            <input type="tel" name="phone" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Hire Date</label>
                            <input type="date" name="hire_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Add Employee</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addEmployeeModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Process Payroll Modal -->
    <div id="processPayrollModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Process Payroll</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="payroll.php">
                <input type="hidden" name="action" value="process_payroll">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Pay Period</label>
                            <input type="month" name="pay_period" class="form-control" value="<?php echo date('Y-m'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pay Date</label>
                            <input type="date" name="pay_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <div class="payroll-summary">
                        <h4>Payroll Summary</h4>
                        <div class="summary-item">
                            <span>Total Employees:</span>
                            <span><?php echo getTotalEmployees($conn); ?></span>
                        </div>
                        <div class="summary-item">
                            <span>Estimated Total:</span>
                            <span>UGX <?php echo number_format(getMonthlyPayroll($conn)); ?></span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Process Payroll</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('processPayrollModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/payroll.js"></script>
</body>
</html>

<?php
// Helper functions
function getTotalEmployees($conn) {
    $result = $conn->query("SELECT COUNT(*) as count FROM employees WHERE status = 'active'");
    $row = $result->fetch_assoc();
    return $row['count'];
}

function getMonthlyPayroll($conn) {
    $result = $conn->query("
        SELECT SUM(net_salary) as total FROM payroll_records 
        WHERE pay_period = '" . date('Y-m') . "' AND status = 'processed'
    ");
    $row = $result->fetch_assoc();
    
    if ($row['total']) {
        return $row['total'];
    }
    
    // If no processed payroll for current month, estimate from basic salaries
    $result = $conn->query("SELECT SUM(basic_salary) as total FROM employees WHERE status = 'active'");
    $row = $result->fetch_assoc();
    return $row['total'] ?: 0;
}

function getAverageSalary($conn) {
    $total = getMonthlyPayroll($conn);
    $count = getTotalEmployees($conn);
    return $count > 0 ? $total / $count : 0;
}

function getLastPayrollDate($conn) {
    $result = $conn->query("
        SELECT pay_period FROM payroll_records 
        ORDER BY pay_period DESC LIMIT 1
    ");
    $row = $result->fetch_assoc();
    
    if ($row) {
        return date('F Y', strtotime($row['pay_period'] . '-01'));
    }
    
    return 'Not processed';
}
?>
