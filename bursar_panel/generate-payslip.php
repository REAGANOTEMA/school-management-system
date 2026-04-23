<?php
session_start();
include('../assets/noSessionRedirect.php');
include('./verifyBursarRole.php');

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="payslip.pdf"');

// Database connection
$conn = new mysqli('localhost', 'root', '', 'school_management');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$payroll_id = $_GET['payroll_id'] ?? 0;
$employee_id = $_GET['employee_id'] ?? 0;

// Get payslip data
if ($payroll_id > 0) {
    $stmt = $conn->prepare("
        SELECT pr.*, e.first_name, e.last_name, e.employee_number, e.email, e.phone,
               e.bank_name, e.bank_account, e.national_id, e.address, e.position_id,
               d.department_name, p.position_name
        FROM payroll_records pr 
        JOIN employees e ON pr.employee_id = e.id 
        LEFT JOIN departments d ON e.department_id = d.id 
        LEFT JOIN positions p ON e.position_id = p.id 
        WHERE pr.id = ?
    ");
    $stmt->bind_param("i", $payroll_id);
    $stmt->execute();
    $payslip_data = $stmt->get_result()->fetch_assoc();
} elseif ($employee_id > 0) {
    // Get latest payroll record for employee
    $stmt = $conn->prepare("
        SELECT pr.*, e.first_name, e.last_name, e.employee_number, e.email, e.phone,
               e.bank_name, e.bank_account, e.national_id, e.address, e.position_id,
               d.department_name, p.position_name
        FROM payroll_records pr 
        JOIN employees e ON pr.employee_id = e.id 
        LEFT JOIN departments d ON e.department_id = d.id 
        LEFT JOIN positions p ON e.position_id = p.id 
        WHERE pr.employee_id = ? 
        ORDER BY pr.pay_period DESC 
        LIMIT 1
    ");
    $stmt->bind_param("i", $employee_id);
    $stmt->execute();
    $payslip_data = $stmt->get_result()->fetch_assoc();
}

if (!$payslip_data) {
    echo "Payslip data not found";
    exit();
}

// Get allowances and deductions details
$allowances = $conn->prepare("
    SELECT allowance_name, amount, type FROM allowances 
    WHERE employee_id = ? AND status = 'active'
");
$allowances->bind_param("i", $payslip_data['employee_id']);
$allowances->execute();
$allowances_data = $allowances->get_result()->fetch_all(MYSQLI_ASSOC);

$deductions = $conn->prepare("
    SELECT deduction_name, amount, type, percentage FROM deductions 
    WHERE employee_id = ? AND status = 'active'
");
$deductions->bind_param("i", $payslip_data['employee_id']);
$deductions->execute();
$deductions_data = $deductions->get_result()->fetch_all(MYSQLI_ASSOC);

// Create payslip HTML
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Payslip - Iganga School of Nursing and Midwifery</title>
    <style>
        @page {
            margin: 20mm;
            size: A4;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 0;
            background: #fff;
            color: #333;
        }
        
        .payslip {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            border: 2px solid #8B0000;
            background: #fff;
            position: relative;
        }
        
        .payslip-header {
            background: linear-gradient(135deg, #8B0000 0%, #3B2F2F 50%, #8B0000 100%);
            color: #FFF8DC;
            padding: 20px;
            text-align: center;
            position: relative;
            border-bottom: 3px solid #FFD700;
        }
        
        .payslip-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: repeating-linear-gradient(
                45deg,
                #8B0000,
                #8B0000 10px,
                #FFF8DC 10px,
                #FFF8DC 20px,
                #3B2F2F 20px,
                #3B2F2F 30px
            );
        }
        
        .school-logo {
            width: 80px;
            height: 80px;
            margin-bottom: 10px;
            border: 3px solid #FFD700;
            border-radius: 50%;
            padding: 5px;
            background: #FFF8DC;
        }
        
        .school-name {
            font-size: 24px;
            font-weight: bold;
            margin: 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .payslip-title {
            font-size: 20px;
            font-weight: bold;
            margin: 10px 0 0 0;
            color: #FFD700;
        }
        
        .payslip-period {
            font-size: 14px;
            margin: 5px 0;
            opacity: 0.9;
        }
        
        .employee-info {
            display: flex;
            justify-content: space-between;
            padding: 20px;
            background: #FFF8DC;
            border-bottom: 1px solid #3B2F2F;
        }
        
        .employee-details {
            flex: 1;
        }
        
        .employee-details h3 {
            color: #8B0000;
            margin: 0 0 10px 0;
            font-size: 18px;
            border-bottom: 2px solid #FFD700;
            padding-bottom: 5px;
        }
        
        .detail-row {
            display: flex;
            margin: 5px 0;
            font-size: 12px;
        }
        
        .detail-label {
            font-weight: bold;
            color: #3B2F2F;
            width: 120px;
        }
        
        .detail-value {
            color: #333;
            flex: 1;
        }
        
        .salary-section {
            padding: 20px;
        }
        
        .section-title {
            background: #8B0000;
            color: #FFF8DC;
            padding: 10px;
            font-weight: bold;
            font-size: 14px;
            margin: 0 0 15px 0;
            border-radius: 5px;
            text-align: center;
        }
        
        .salary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .salary-table th {
            background: #3B2F2F;
            color: #FFF8DC;
            padding: 8px;
            text-align: left;
            font-size: 12px;
            font-weight: bold;
        }
        
        .salary-table td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
            font-size: 12px;
        }
        
        .salary-table tr:nth-child(even) {
            background: #f9f9f9;
        }
        
        .amount {
            text-align: right;
            font-weight: bold;
        }
        
        .total-row {
            background: #8B0000 !important;
            color: #FFF8DC !important;
            font-weight: bold;
        }
        
        .total-row td {
            border-bottom: 2px solid #FFD700;
        }
        
        .net-salary {
            font-size: 16px;
            font-weight: bold;
            color: #8B0000;
        }
        
        .payslip-footer {
            background: linear-gradient(135deg, #3B2F2F 0%, #8B0000 50%, #3B2F2F 100%);
            color: #FFF8DC;
            padding: 20px;
            text-align: center;
            border-top: 3px solid #FFD700;
        }
        
        .footer-text {
            font-size: 12px;
            margin: 5px 0;
        }
        
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
            padding: 0 20px;
        }
        
        .signature-box {
            width: 200px;
            text-align: center;
            border-top: 1px solid #333;
            padding-top: 5px;
            font-size: 12px;
        }
        
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            color: rgba(139, 0, 0, 0.1);
            font-weight: bold;
            pointer-events: none;
            z-index: -1;
        }
        
        .payslip-number {
            position: absolute;
            top: 10px;
            right: 20px;
            background: #FFD700;
            color: #8B0000;
            padding: 5px 10px;
            border-radius: 3px;
            font-weight: bold;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="payslip">
        <div class="watermark">PAID</div>
        <div class="payslip-number">PS-<?php echo str_pad($payslip_data['id'], 8, '0', STR_PAD_LEFT); ?></div>
        
        <div class="payslip-header">
            <img src="../images/school-logo.png" alt="School Logo" class="school-logo">
            <h1 class="school-name">Iganga School of Nursing and Midwifery</h1>
            <h2 class="payslip-title">PAYSLIP</h2>
            <p class="payslip-period">Pay Period: <?php echo date('F Y', strtotime($payslip_data['pay_period'] . '-01')); ?></p>
            <p class="payslip-period">Pay Date: <?php echo date('d F Y', strtotime($payslip_data['pay_date'])); ?></p>
        </div>
        
        <div class="employee-info">
            <div class="employee-details">
                <h3>Employee Information</h3>
                <div class="detail-row">
                    <span class="detail-label">Name:</span>
                    <span class="detail-value"><?php echo $payslip_data['first_name'] . ' ' . $payslip_data['last_name']; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Employee No:</span>
                    <span class="detail-value"><?php echo $payslip_data['employee_number']; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Department:</span>
                    <span class="detail-value"><?php echo $payslip_data['department_name']; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Position:</span>
                    <span class="detail-value"><?php echo $payslip_data['position_name']; ?></span>
                </div>
            </div>
            
            <div class="employee-details">
                <h3>Bank Information</h3>
                <div class="detail-row">
                    <span class="detail-label">Bank Name:</span>
                    <span class="detail-value"><?php echo $payslip_data['bank_name']; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Account No:</span>
                    <span class="detail-value"><?php echo $payslip_data['bank_account']; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Email:</span>
                    <span class="detail-value"><?php echo $payslip_data['email']; ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Phone:</span>
                    <span class="detail-value"><?php echo $payslip_data['phone']; ?></span>
                </div>
            </div>
        </div>
        
        <div class="salary-section">
            <h3 class="section-title">EARNINGS</h3>
            <table class="salary-table">
                <tr>
                    <th>Description</th>
                    <th>Amount (UGX)</th>
                </tr>
                <tr>
                    <td>Basic Salary</td>
                    <td class="amount"><?php echo number_format($payslip_data['basic_salary']); ?></td>
                </tr>
                <?php foreach ($allowances_data as $allowance): ?>
                <tr>
                    <td><?php echo $allowance['allowance_name']; ?></td>
                    <td class="amount"><?php echo number_format($allowance['amount']); ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td>Gross Salary</td>
                    <td class="amount"><?php echo number_format($payslip_data['gross_salary']); ?></td>
                </tr>
            </table>
            
            <h3 class="section-title">DEDUCTIONS</h3>
            <table class="salary-table">
                <tr>
                    <th>Description</th>
                    <th>Amount (UGX)</th>
                </tr>
                <?php foreach ($deductions_data as $deduction): ?>
                <tr>
                    <td><?php echo $deduction['deduction_name']; ?>
                        <?php if ($deduction['type'] === 'percentage'): ?>
                        (<?php echo $deduction['percentage']; ?>%)
                        <?php endif; ?>
                    </td>
                    <td class="amount"><?php echo number_format($deduction['amount']); ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td>Total Deductions</td>
                    <td class="amount"><?php echo number_format($payslip_data['deductions']); ?></td>
                </tr>
            </table>
            
            <table class="salary-table">
                <tr class="net-salary">
                    <td>NET SALARY</td>
                    <td class="amount">UGX <?php echo number_format($payslip_data['net_salary']); ?></td>
                </tr>
            </table>
        </div>
        
        <div class="signature-section">
            <div class="signature-box">
                <div style="height: 60px;"></div>
                Employee Signature
            </div>
            <div class="signature-box">
                <div style="height: 60px;"></div>
                Bursar Signature
            </div>
        </div>
        
        <div class="payslip-footer">
            <p class="footer-text">This is a computer-generated payslip and does not require a signature</p>
            <p class="footer-text">Iganga School of Nursing and Midwifery - Bursar Department</p>
            <p class="footer-text">Generated on: <?php echo date('d F Y, h:i A'); ?></p>
            <p class="footer-text">For inquiries, contact: bursar@iganganursing.edu.ug | +256 XXX XXX XXX</p>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>
