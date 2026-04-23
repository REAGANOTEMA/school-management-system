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
            case 'add_fee_structure':
                addFeeStructure($conn);
                break;
            case 'assign_fees':
                assignFeesToStudents($conn);
                break;
            case 'update_fee':
                updateFeeStructure($conn);
                break;
            case 'delete_fee':
                deleteFeeStructure($conn);
                break;
            case 'add_scholarship':
                addScholarship($conn);
                break;
        }
    }
}

// Get fee structures
$fee_structures = $conn->query("SELECT * FROM fee_structures ORDER BY program, year_level");

// Get student fees
$student_fees = $conn->query("
    SELECT sf.*, s.first_name, s.last_name, s.student_number, p.program_name 
    FROM student_fees sf 
    JOIN students s ON sf.student_id = s.id 
    JOIN programs p ON s.program_id = p.id 
    ORDER BY sf.due_date ASC
");

// Get scholarships
$scholarships = $conn->query("
    SELECT sch.*, s.first_name, s.last_name, s.student_number 
    FROM scholarships sch 
    JOIN students s ON sch.student_id = s.id 
    ORDER BY sch.created_at DESC
");

function addFeeStructure($conn) {
    $program = $_POST['program'];
    $year_level = $_POST['year_level'];
    $tuition_fee = $_POST['tuition_fee'];
    $accommodation_fee = $_POST['accommodation_fee'];
    $clinical_fee = $_POST['clinical_fee'];
    $library_fee = $_POST['library_fee'];
    $other_fees = $_POST['other_fees'];
    $total_fee = $tuition_fee + $accommodation_fee + $clinical_fee + $library_fee + $other_fees;
    
    $stmt = $conn->prepare("
        INSERT INTO fee_structures 
        (program, year_level, tuition_fee, accommodation_fee, clinical_fee, library_fee, other_fees, total_fee, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param("sddddddd", $program, $year_level, $tuition_fee, $accommodation_fee, $clinical_fee, $library_fee, $other_fees, $total_fee);
    
    if ($stmt->execute()) {
        $_SESSION['success'] = "Fee structure added successfully!";
    } else {
        $_SESSION['error'] = "Error adding fee structure: " . $conn->error;
    }
    
    header("Location: fees-management.php");
    exit();
}

function assignFeesToStudents($conn) {
    $program = $_POST['program'];
    $year_level = $_POST['year_level'];
    $semester = $_POST['semester'];
    $due_date = $_POST['due_date'];
    
    // Get fee structure
    $fee_structure = $conn->prepare("SELECT * FROM fee_structures WHERE program = ? AND year_level = ?");
    $fee_structure->bind_param("ss", $program, $year_level);
    $fee_structure->execute();
    $fee_data = $fee_structure->get_result()->fetch_assoc();
    
    if ($fee_data) {
        // Get students in this program and year
        $students = $conn->prepare("
            SELECT id FROM students 
            WHERE program_id = (SELECT id FROM programs WHERE program_name = ?) 
            AND current_year = ?
        ");
        $students->bind_param("ss", $program, $year_level);
        $students->execute();
        $students_result = $students->get_result();
        
        while ($student = $students_result->fetch_assoc()) {
            // Check if fee already assigned
            $check = $conn->prepare("
                SELECT id FROM student_fees 
                WHERE student_id = ? AND semester = ? AND academic_year = ?
            ");
            $check->bind_param("iss", $student['id'], $semester, date('Y'));
            $check->execute();
            
            if ($check->get_result()->num_rows == 0) {
                // Assign fees
                $assign = $conn->prepare("
                    INSERT INTO student_fees 
                    (student_id, fee_structure_id, semester, academic_year, total_amount, balance, due_date, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $assign->bind_param("iissdds", 
                    $student['id'], 
                    $fee_data['id'], 
                    $semester, 
                    date('Y'), 
                    $fee_data['total_fee'], 
                    $fee_data['total_fee'], 
                    $due_date
                );
                $assign->execute();
            }
        }
        
        $_SESSION['success'] = "Fees assigned to students successfully!";
    } else {
        $_SESSION['error'] = "Fee structure not found for this program and year level!";
    }
    
    header("Location: fees-management.php");
    exit();
}

function addScholarship($conn) {
    $student_id = $_POST['student_id'];
    $scholarship_type = $_POST['scholarship_type'];
    $amount = $_POST['amount'];
    $percentage = $_POST['percentage'];
    $academic_year = $_POST['academic_year'];
    
    $stmt = $conn->prepare("
        INSERT INTO scholarships 
        (student_id, scholarship_type, amount, percentage, academic_year, status, created_at) 
        VALUES (?, ?, ?, ?, ?, 'active', NOW())
    ");
    
    $stmt->bind_param("isddis", $student_id, $scholarship_type, $amount, $percentage, $academic_year);
    
    if ($stmt->execute()) {
        // Update student's fee balance
        updateStudentBalance($conn, $student_id);
        $_SESSION['success'] = "Scholarship added successfully!";
    } else {
        $_SESSION['error'] = "Error adding scholarship: " . $conn->error;
    }
    
    header("Location: fees-management.php");
    exit();
}

function updateStudentBalance($conn, $student_id) {
    // Get active scholarships for student
    $scholarships = $conn->prepare("
        SELECT * FROM scholarships 
        WHERE student_id = ? AND academic_year = ? AND status = 'active'
    ");
    $scholarships->bind_param("is", $student_id, date('Y'));
    $scholarships->execute();
    $scholarship_data = $scholarships->get_result();
    
    $total_scholarship = 0;
    while ($scholarship = $scholarship_data->fetch_assoc()) {
        if ($scholarship['percentage'] > 0) {
            // Calculate percentage-based scholarship
            $student_fees = $conn->prepare("SELECT total_amount FROM student_fees WHERE student_id = ? AND academic_year = ?");
            $student_fees->bind_param("is", $student_id, date('Y'));
            $student_fees->execute();
            $fee_data = $student_fees->get_result()->fetch_assoc();
            
            if ($fee_data) {
                $total_scholarship += ($fee_data['total_amount'] * $scholarship['percentage']) / 100;
            }
        } else {
            $total_scholarship += $scholarship['amount'];
        }
    }
    
    // Update student fee balance
    $update = $conn->prepare("
        UPDATE student_fees 
        SET balance = total_amount - ?, scholarship_amount = ? 
        WHERE student_id = ? AND academic_year = ?
    ");
    $update->bind_param("ddis", $total_scholarship, $total_scholarship, $student_id, date('Y'));
    $update->execute();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fees Management - Bursar Dashboard</title>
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
            <a href="fees-management.php" class="active">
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
            <h1 class="page-title gold-glow">Fees Management</h1>
            <p class="page-subtitle">Manage student fee structures, assignments, and scholarships</p>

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

            <!-- Fee Structure Management -->
            <section class="fee-structure-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Fee Structure Management</h2>
                    <button class="btn btn-primary" onclick="showAddFeeStructureModal()">
                        <i class="fa-solid fa-plus"></i>
                        Add Fee Structure
                    </button>
                </div>

                <div class="fee-structures-table-container">
                    <table class="fee-structures-table">
                        <thead>
                            <tr>
                                <th>Program</th>
                                <th>Year Level</th>
                                <th>Tuition Fee</th>
                                <th>Accommodation</th>
                                <th>Clinical Fee</th>
                                <th>Library Fee</th>
                                <th>Other Fees</th>
                                <th>Total Fee</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($fee = $fee_structures->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $fee['program']; ?></td>
                                <td><?php echo $fee['year_level']; ?></td>
                                <td>UGX <?php echo number_format($fee['tuition_fee']); ?></td>
                                <td>UGX <?php echo number_format($fee['accommodation_fee']); ?></td>
                                <td>UGX <?php echo number_format($fee['clinical_fee']); ?></td>
                                <td>UGX <?php echo number_format($fee['library_fee']); ?></td>
                                <td>UGX <?php echo number_format($fee['other_fees']); ?></td>
                                <td class="total-fee">UGX <?php echo number_format($fee['total_fee']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-info" onclick="editFeeStructure(<?php echo $fee['id']; ?>)">
                                            <i class="fa-solid fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary" onclick="assignFees(<?php echo $fee['id']; ?>)">
                                            <i class="fa-solid fa-user-plus"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" onclick="deleteFeeStructure(<?php echo $fee['id']; ?>)">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Student Fees Overview -->
            <section class="student-fees-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Student Fees Overview</h2>
                    <div class="filter-controls">
                        <select id="programFilter" class="form-control">
                            <option value="">All Programs</option>
                            <option value="Nursing">Nursing</option>
                            <option value="Midwifery">Midwifery</option>
                        </select>
                        <select id="statusFilter" class="form-control">
                            <option value="">All Status</option>
                            <option value="cleared">Cleared</option>
                            <option value="partial">Partial</option>
                            <option value="outstanding">Outstanding</option>
                        </select>
                    </div>
                </div>

                <div class="student-fees-table-container">
                    <table class="student-fees-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Program</th>
                                <th>Total Amount</th>
                                <th>Paid Amount</th>
                                <th>Balance</th>
                                <th>Scholarship</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($student_fee = $student_fees->fetch_assoc()): ?>
                            <?php
                            $status = 'outstanding';
                            if ($student_fee['balance'] <= 0) {
                                $status = 'cleared';
                            } elseif ($student_fee['paid_amount'] > 0) {
                                $status = 'partial';
                            }
                            ?>
                            <tr>
                                <td>
                                    <div class="student-info">
                                        <span class="student-name"><?php echo $student_fee['first_name'] . ' ' . $student_fee['last_name']; ?></span>
                                        <span class="student-number"><?php echo $student_fee['student_number']; ?></span>
                                    </div>
                                </td>
                                <td><?php echo $student_fee['program_name']; ?></td>
                                <td>UGX <?php echo number_format($student_fee['total_amount']); ?></td>
                                <td>UGX <?php echo number_format($student_fee['paid_amount']); ?></td>
                                <td class="balance <?php echo $status; ?>">
                                    UGX <?php echo number_format($student_fee['balance']); ?>
                                </td>
                                <td>
                                    <?php if ($student_fee['scholarship_amount'] > 0): ?>
                                        <span class="scholarship-badge">
                                            UGX <?php echo number_format($student_fee['scholarship_amount']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="no-scholarship">None</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($student_fee['due_date'])); ?></td>
                                <td>
                                    <span class="status status-<?php echo $status; ?>">
                                        <?php echo ucfirst($status); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-primary" onclick="viewStudentFees(<?php echo $student_fee['student_id']; ?>)">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-info" onclick="addScholarship(<?php echo $student_fee['student_id']; ?>)">
                                            <i class="fa-solid fa-award"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning" onclick="adjustFees(<?php echo $student_fee['student_id']; ?>)">
                                            <i class="fa-solid fa-sliders-h"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Scholarships Management -->
            <section class="scholarships-section">
                <div class="section-header">
                    <h2 class="section-title gold-glow">Scholarships Management</h2>
                    <button class="btn btn-primary" onclick="showAddScholarshipModal()">
                        <i class="fa-solid fa-plus"></i>
                        Add Scholarship
                    </button>
                </div>

                <div class="scholarships-grid">
                    <?php while ($scholarship = $scholarships->fetch_assoc()): ?>
                    <div class="scholarship-card stripe-diagonal">
                        <div class="scholarship-header">
                            <h4><?php echo $scholarship['scholarship_type']; ?></h4>
                            <span class="status status-<?php echo $scholarship['status']; ?>">
                                <?php echo ucfirst($scholarship['status']); ?>
                            </span>
                        </div>
                        <div class="scholarship-details">
                            <p><strong>Student:</strong> <?php echo $scholarship['first_name'] . ' ' . $scholarship['last_name']; ?></p>
                            <p><strong>Student Number:</strong> <?php echo $scholarship['student_number']; ?></p>
                            <p><strong>Amount:</strong> UGX <?php echo number_format($scholarship['amount']); ?></p>
                            <p><strong>Percentage:</strong> <?php echo $scholarship['percentage']; ?>%</p>
                            <p><strong>Academic Year:</strong> <?php echo $scholarship['academic_year']; ?></p>
                        </div>
                        <div class="scholarship-actions">
                            <button class="btn btn-sm btn-warning" onclick="editScholarship(<?php echo $scholarship['id']; ?>)">
                                <i class="fa-solid fa-edit"></i>
                                Edit
                            </button>
                            <button class="btn btn-sm btn-danger" onclick="deleteScholarship(<?php echo $scholarship['id']; ?>)">
                                <i class="fa-solid fa-trash"></i>
                                Delete
                            </button>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </section>
        </div>
    </main>

    <!-- Add Fee Structure Modal -->
    <div id="addFeeStructureModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add Fee Structure</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="fees-management.php">
                <input type="hidden" name="action" value="add_fee_structure">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Program</label>
                            <select name="program" class="form-control" required>
                                <option value="">Select Program</option>
                                <option value="Nursing">Nursing</option>
                                <option value="Midwifery">Midwifery</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Year Level</label>
                            <select name="year_level" class="form-control" required>
                                <option value="">Select Year</option>
                                <option value="Year 1">Year 1</option>
                                <option value="Year 2">Year 2</option>
                                <option value="Year 3">Year 3</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tuition Fee (UGX)</label>
                            <input type="number" name="tuition_fee" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Accommodation Fee (UGX)</label>
                            <input type="number" name="accommodation_fee" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Clinical Fee (UGX)</label>
                            <input type="number" name="clinical_fee" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Library Fee (UGX)</label>
                            <input type="number" name="library_fee" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Other Fees (UGX)</label>
                            <input type="number" name="other_fees" class="form-control" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Save Fee Structure</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addFeeStructureModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Scholarship Modal -->
    <div id="addScholarshipModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add Scholarship</h3>
                <button class="modal-close">&times;</button>
            </div>
            <form method="POST" action="fees-management.php">
                <input type="hidden" name="action" value="add_scholarship">
                <div class="modal-body">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Student</label>
                            <select name="student_id" class="form-control" required>
                                <option value="">Select Student</option>
                                <!-- Populate with students -->
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Scholarship Type</label>
                            <input type="text" name="scholarship_type" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Amount (UGX)</label>
                            <input type="number" name="amount" class="form-control">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Percentage (%)</label>
                            <input type="number" name="percentage" class="form-control" min="0" max="100">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Academic Year</label>
                            <input type="text" name="academic_year" class="form-control" value="<?php echo date('Y'); ?>" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Add Scholarship</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addScholarshipModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script src="js/fees-management.js"></script>
</body>
</html>
