<?php
// Database connection
$conn = new mysqli('localhost', 'root', '', 'school_management');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check if bursar account already exists
$check_bursar = $conn->prepare("SELECT id FROM users WHERE username = 'Bursa1'");
$check_bursar->execute();
$result = $check_bursar->get_result();

if ($result->num_rows === 0) {
    // Create bursar account
    $username = 'Bursa1';
    $password = 'bursa123';
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    $first_name = 'Bursar';
    $last_name = 'User';
    $email = 'bursar@iganganursing.edu.ug';
    $role = 'bursar';
    $status = 'active';
    
    $stmt = $conn->prepare("
        INSERT INTO users 
        (username, password, first_name, last_name, email, role, status, created_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    
    $stmt->bind_param("sssssss", $username, $hashed_password, $first_name, $last_name, $email, $role, $status);
    
    if ($stmt->execute()) {
        echo "✅ Bursar account created successfully!<br>";
        echo "🔑 Username: Bursa1<br>";
        echo "🔑 Password: bursa123<br>";
        echo "🔗 Login URL: <a href='login.php'>Bursar Dashboard Login</a><br><br>";
        
        // Create necessary tables if they don't exist
        createTables($conn);
        
        echo "✅ Database tables initialized successfully!<br>";
        echo "🎉 Bursar Dashboard is now ready to use!";
    } else {
        echo "❌ Error creating bursar account: " . $conn->error;
    }
} else {
    echo "ℹ️ Bursar account already exists.<br>";
    echo "🔑 Username: Bursa1<br>";
    echo "🔑 Password: bursa123<br>";
    echo "🔗 Login URL: <a href='login.php'>Bursar Dashboard Login</a><br><br>";
    
    // Update password if needed
    $hashed_password = password_hash('bursa123', PASSWORD_DEFAULT);
    $update = $conn->prepare("UPDATE users SET password = ? WHERE username = 'Bursa1'");
    $update->bind_param("s", $hashed_password);
    $update->execute();
    
    echo "🔄 Password updated to: bursa123<br>";
}

function createTables($conn) {
    // Create employees table
    $conn->query("
        CREATE TABLE IF NOT EXISTS employees (
            id INT AUTO_INCREMENT PRIMARY KEY,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            employee_number VARCHAR(50) UNIQUE NOT NULL,
            department_id INT,
            position_id INT,
            basic_salary DECIMAL(15,2) NOT NULL,
            bank_name VARCHAR(100),
            bank_account VARCHAR(50),
            email VARCHAR(100),
            phone VARCHAR(20),
            hire_date DATE,
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Create departments table
    $conn->query("
        CREATE TABLE IF NOT EXISTS departments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            department_name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Create positions table
    $conn->query("
        CREATE TABLE IF NOT EXISTS positions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            position_name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Insert sample departments
    $conn->query("
        INSERT IGNORE INTO departments (department_name, description) VALUES
        ('Administration', 'School administration and management'),
        ('Academic', 'Teaching and academic staff'),
        ('Finance', 'Financial and accounting department'),
        ('Support', 'Support staff and maintenance')
    ");
    
    // Insert sample positions
    $conn->query("
        INSERT IGNORE INTO positions (position_name, description) VALUES
        ('Principal', 'School Principal'),
        ('Bursar', 'Financial Manager'),
        ('Lecturer', 'Teaching Staff'),
        ('Administrator', 'Administrative Staff'),
        ('Support Staff', 'Support Services')
    ");
    
    // Create payroll_records table
    $conn->query("
        CREATE TABLE IF NOT EXISTS payroll_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            pay_period VARCHAR(20) NOT NULL,
            pay_date DATE NOT NULL,
            basic_salary DECIMAL(15,2) NOT NULL,
            allowances DECIMAL(15,2) DEFAULT 0,
            gross_salary DECIMAL(15,2) NOT NULL,
            deductions DECIMAL(15,2) DEFAULT 0,
            net_salary DECIMAL(15,2) NOT NULL,
            status ENUM('pending', 'processed') DEFAULT 'processed',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id)
        )
    ");
    
    // Create allowances table
    $conn->query("
        CREATE TABLE IF NOT EXISTS allowances (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            allowance_name VARCHAR(100) NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            type ENUM('fixed', 'percentage') DEFAULT 'fixed',
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id)
        )
    ");
    
    // Create deductions table
    $conn->query("
        CREATE TABLE IF NOT EXISTS deductions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_id INT NOT NULL,
            deduction_name VARCHAR(100) NOT NULL,
            amount DECIMAL(15,2) DEFAULT 0,
            percentage DECIMAL(5,2) DEFAULT 0,
            type ENUM('fixed', 'percentage') DEFAULT 'fixed',
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (employee_id) REFERENCES employees(id)
        )
    ");
    
    // Create chart_of_accounts table
    $conn->query("
        CREATE TABLE IF NOT EXISTS chart_of_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            account_code VARCHAR(20) NOT NULL UNIQUE,
            account_name VARCHAR(200) NOT NULL,
            account_type ENUM('asset', 'liability', 'equity', 'revenue', 'expense') NOT NULL,
            description TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Insert sample chart of accounts
    $conn->query("
        INSERT IGNORE INTO chart_of_accounts (account_code, account_name, account_type, description) VALUES
        ('1001', 'Cash', 'asset', 'Petty cash and bank accounts'),
        ('1002', 'Bank Account', 'asset', 'Main bank account'),
        ('2001', 'Accounts Payable', 'liability', 'Outstanding payments'),
        ('3001', 'Capital', 'equity', 'Owner''s equity'),
        ('4001', 'Tuition Fees', 'revenue', 'Student tuition income'),
        ('5001', 'Salaries', 'expense', 'Staff salaries and wages')
    ");
    
    // Create transactions table
    $conn->query("
        CREATE TABLE IF NOT EXISTS transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            account_id INT NOT NULL,
            transaction_date DATE NOT NULL,
            description TEXT NOT NULL,
            debit_amount DECIMAL(15,2) DEFAULT 0,
            credit_amount DECIMAL(15,2) DEFAULT 0,
            reference_number VARCHAR(50),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (account_id) REFERENCES chart_of_accounts(id)
        )
    ");
    
    // Create fee_structures table
    $conn->query("
        CREATE TABLE IF NOT EXISTS fee_structures (
            id INT AUTO_INCREMENT PRIMARY KEY,
            program VARCHAR(100) NOT NULL,
            year_level VARCHAR(50) NOT NULL,
            tuition_fee DECIMAL(15,2) NOT NULL,
            accommodation_fee DECIMAL(15,2) DEFAULT 0,
            clinical_fee DECIMAL(15,2) DEFAULT 0,
            library_fee DECIMAL(15,2) DEFAULT 0,
            other_fees DECIMAL(15,2) DEFAULT 0,
            total_fee DECIMAL(15,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Create student_fees table
    $conn->query("
        CREATE TABLE IF NOT EXISTS student_fees (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            fee_structure_id INT NOT NULL,
            semester VARCHAR(50) NOT NULL,
            academic_year VARCHAR(20) NOT NULL,
            total_amount DECIMAL(15,2) NOT NULL,
            paid_amount DECIMAL(15,2) DEFAULT 0,
            balance DECIMAL(15,2) NOT NULL,
            scholarship_amount DECIMAL(15,2) DEFAULT 0,
            due_date DATE NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Create payments table
    $conn->query("
        CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            receipt_number VARCHAR(50) NOT NULL UNIQUE,
            amount DECIMAL(15,2) NOT NULL,
            payment_method ENUM('cash', 'mobile_money', 'bank_transfer', 'cheque') NOT NULL,
            transaction_id VARCHAR(100),
            payment_date DATE NOT NULL,
            notes TEXT,
            status ENUM('pending', 'completed', 'rejected') DEFAULT 'completed',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Create budgets table
    $conn->query("
        CREATE TABLE IF NOT EXISTS budgets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            budget_name VARCHAR(200) NOT NULL,
            fiscal_year VARCHAR(20) NOT NULL,
            total_amount DECIMAL(15,2) NOT NULL,
            budget_type ENUM('annual', 'semester', 'term', 'project') NOT NULL,
            description TEXT,
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    // Create expenses table
    $conn->query("
        CREATE TABLE IF NOT EXISTS expenses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            department_id INT NOT NULL,
            expense_category ENUM('utilities', 'supplies', 'maintenance', 'salaries', 'equipment', 'travel', 'training', 'other') NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            expense_date DATE NOT NULL,
            description TEXT NOT NULL,
            receipt_file VARCHAR(255),
            requested_by INT NOT NULL,
            status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
            approved_by INT,
            approved_at TIMESTAMP NULL,
            approval_notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");
    
    echo "✅ All necessary tables created successfully!";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Complete - Iganga School Bursar Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: linear-gradient(135deg, #8B0000 0%, #3B2F2F 50%, #8B0000 100%);
            color: #FFF8DC;
            margin: 0;
            padding: 40px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .setup-container {
            background: rgba(255, 248, 220, 0.1);
            border: 3px solid #FFD700;
            border-radius: 20px;
            padding: 40px;
            max-width: 600px;
            text-align: center;
            backdrop-filter: blur(10px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }
        
        .logo {
            width: 100px;
            height: 100px;
            margin: 0 auto 20px;
            border: 3px solid #FFD700;
            border-radius: 50%;
            padding: 10px;
            background: #FFF8DC;
        }
        
        h1 {
            color: #FFD700;
            font-size: 2.5rem;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
        }
        
        .success-message {
            background: rgba(34, 197, 94, 0.1);
            border: 2px solid #22c55e;
            color: #22c55e;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            font-size: 1.1rem;
        }
        
        .login-info {
            background: rgba(255, 215, 0, 0.1);
            border: 2px solid #FFD700;
            color: #FFF8DC;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
        }
        
        .login-info h3 {
            color: #FFD700;
            margin-bottom: 15px;
        }
        
        .credentials {
            font-family: 'Courier New', monospace;
            background: rgba(0, 0, 0, 0.2);
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 1.1rem;
        }
        
        .login-button {
            display: inline-block;
            background: linear-gradient(135deg, #8B0000 0%, #3B2F2F 50%, #8B0000 100%);
            color: #FFF8DC;
            padding: 15px 30px;
            text-decoration: none;
            border-radius: 10px;
            font-weight: bold;
            font-size: 1.1rem;
            border: 2px solid #FFD700;
            margin-top: 20px;
            transition: all 0.3s ease;
        }
        
        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(255, 215, 0, 0.3);
        }
        
        .features {
            text-align: left;
            margin: 30px 0;
        }
        
        .features h3 {
            color: #FFD700;
            margin-bottom: 15px;
        }
        
        .features ul {
            list-style: none;
            padding: 0;
        }
        
        .features li {
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 248, 220, 0.2);
        }
        
        .features li:before {
            content: "✅ ";
            color: #22c55e;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <img src="../images/school-logo.png" alt="School Logo" class="logo">
        <h1>🎉 Setup Complete!</h1>
        
        <div class="success-message">
            <strong>✅ Bursar Dashboard has been successfully configured!</strong>
        </div>
        
        <div class="login-info">
            <h3>🔑 Login Credentials</h3>
            <div class="credentials">
                Username: Bursa1<br>
                Password: bursa123
            </div>
            <p style="margin-top: 15px; font-size: 0.9rem; opacity: 0.8;">
                Please save these credentials securely. You can change the password after logging in.
            </p>
        </div>
        
        <div class="features">
            <h3>🚀 What's Included:</h3>
            <ul>
                <li>Complete Financial Management System</li>
                <li>Student Fee Management & Billing</li>
                <li>Payment Processing (Mobile Money, Bank, Cash)</li>
                <li>Professional Payslip Generation</li>
                <li>Budget & Expense Management</li>
                <li>Payroll & Staff Management</li>
                <li>Financial Reports & Analytics</li>
                <li>Accounts & Ledger Management</li>
                <li>Bank Reconciliation</li>
                <li>Professional Receipts with School Logo</li>
            </ul>
        </div>
        
        <a href="login.php" class="login-button">
            🏠 Go to Bursar Dashboard
        </a>
        
        <p style="margin-top: 30px; font-size: 0.9rem; opacity: 0.7;">
            Iganga School of Nursing and Midwifery - Bursar Department
        </p>
    </div>
</body>
</html>
