<?php
/**
 * Finance Class
 * Handles payments, balances, and fee management
 */

class Finance {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Get student balance for current semester
     */
    public function getStudentBalance($student_id) {
        $current_year = $this->getCurrentAcademicYear();
        $current_semester = $this->getCurrentSemester();
        
        $balance = $this->db->fetch(
            "SELECT * FROM student_balances 
             WHERE student_id = ? AND academic_year = ? AND semester = ?",
            [$student_id, $current_year, $current_semester],
            "sis"
        );
        
        if (!$balance) {
            // Create balance record if not exists
            $this->createBalanceRecord($student_id, $current_year, $current_semester);
            $balance = $this->db->fetch(
                "SELECT * FROM student_balances 
                 WHERE student_id = ? AND academic_year = ? AND semester = ?",
                [$student_id, $current_year, $current_semester],
                "sis"
            );
        }
        
        return $balance;
    }
    
    /**
     * Create balance record for student
     */
    private function createBalanceRecord($student_id, $academic_year, $semester) {
        $student = $this->db->fetch(
            "SELECT * FROM students WHERE id = ?",
            [$student_id],
            "s"
        );
        
        if (!$student) return false;
        
        $fee_structure = $this->db->fetch(
            "SELECT * FROM fee_structure 
             WHERE program = ? AND year_of_study = ? AND semester = ? AND academic_year = ?",
            [$student['program'], $student['year_of_study'], $semester, $academic_year],
            "ssis"
        );
        
        $total_fee = $fee_structure['total_fee'] ?? 0;
        
        $this->db->insert(
            "INSERT INTO student_balances (student_id, academic_year, semester, total_fee, amount_paid, balance, has_hold) 
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$student_id, $academic_year, $semester, $total_fee, 0, $total_fee, true],
            "sisiddi"
        );
        
        return true;
    }
    
    /**
     * Process payment
     */
    public function processPayment($student_id, $amount_paid, $payment_method, $transaction_id = null, $description = null) {
        try {
            $this->db->beginTransaction();
            
            $current_year = $this->getCurrentAcademicYear();
            $current_semester = $this->getCurrentSemester();
            
            // Get current balance
            $balance = $this->getStudentBalance($student_id);
            
            if (!$balance) {
                throw new Exception("Balance record not found");
            }
            
            // Generate receipt number
            $receipt_number = $this->generateReceiptNumber();
            
            // Record payment
            $payment_id = $this->db->insert(
                "INSERT INTO payments (student_id, amount_paid, payment_method, transaction_id, payment_date, academic_year, semester, description, receipt_number) 
                 VALUES (?, ?, ?, ?, CURDATE(), ?, ?, ?, ?)",
                [$student_id, $amount_paid, $payment_method, $transaction_id, $current_year, $current_semester, $description, $receipt_number],
                "sdssssss"
            );
            
            // Update balance
            $new_amount_paid = $balance['amount_paid'] + $amount_paid;
            $new_balance = $balance['balance'] - $amount_paid;
            $has_hold = $new_balance > 0;
            
            $this->db->update(
                "UPDATE student_balances 
                 SET amount_paid = ?, balance = ?, has_hold = ?, last_updated = NOW() 
                 WHERE id = ?",
                [$new_amount_paid, $new_balance, $has_hold, $balance['id']],
                "ddii"
            );
            
            // Create notification for student
            $user_id = $this->db->fetch(
                "SELECT user_id FROM students WHERE id = ?",
                [$student_id],
                "s"
            )['user_id'];
            
            $notification_title = "Payment Received";
            $notification_message = sprintf(
                "Payment of UGX %s has been received. Your new balance is UGX %s. Receipt: %s",
                number_format($amount_paid),
                number_format($new_balance),
                $receipt_number
            );
            
            $this->db->insert(
                "INSERT INTO notifications (user_id, title, message, type, related_to) 
                 VALUES (?, ?, ?, 'success', 'fees')",
                [$user_id, $notification_title, $notification_message],
                "sss"
            );
            
            $this->db->commit();
            
            return [
                'success' => true,
                'payment_id' => $payment_id,
                'receipt_number' => $receipt_number,
                'new_balance' => $new_balance
            ];
            
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Payment processing error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Payment processing failed'];
        }
    }
    
    /**
     * Generate unique receipt number
     */
    private function generateReceiptNumber() {
        do {
            $receipt_number = 'REC' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            $existing = $this->db->fetch(
                "SELECT id FROM payments WHERE receipt_number = ?",
                [$receipt_number],
                "s"
            );
        } while ($existing);
        
        return $receipt_number;
    }
    
    /**
     * Get payment history
     */
    public function getPaymentHistory($student_id, $limit = 20) {
        return $this->db->fetchAll(
            "SELECT * FROM payments 
             WHERE student_id = ? 
             ORDER BY payment_date DESC, created_at DESC 
             LIMIT ?",
            [$student_id, $limit],
            "si"
        );
    }
    
    /**
     * Get fee structure for student
     */
    public function getFeeStructure($student_id) {
        $student = $this->db->fetch(
            "SELECT * FROM students WHERE id = ?",
            [$student_id],
            "s"
        );
        
        if (!$student) return null;
        
        $current_year = $this->getCurrentAcademicYear();
        $current_semester = $this->getCurrentSemester();
        
        return $this->db->fetch(
            "SELECT * FROM fee_structure 
             WHERE program = ? AND year_of_study = ? AND semester = ? AND academic_year = ?",
            [$student['program'], $student['year_of_study'], $current_semester, $current_year],
            "ssis"
        );
    }
    
    /**
     * Get all fee structures
     */
    public function getAllFeeStructures() {
        return $this->db->fetchAll(
            "SELECT fs.*, s.program_name 
             FROM fee_structure fs
             LEFT JOIN (SELECT DISTINCT program as program_name FROM students) s ON fs.program = s.program_name
             ORDER BY fs.academic_year DESC, fs.program, fs.year_of_study, fs.semester",
            [],
            ""
        );
    }
    
    /**
     * Add or update fee structure
     */
    public function updateFeeStructure($program, $year_of_study, $semester, $academic_year, $tuition_fee, $accommodation_fee, $library_fee, $lab_fee, $other_fees) {
        $total_fee = $tuition_fee + $accommodation_fee + $library_fee + $lab_fee + $other_fees;
        
        // Check if record exists
        $existing = $this->db->fetch(
            "SELECT id FROM fee_structure 
             WHERE program = ? AND year_of_study = ? AND semester = ? AND academic_year = ?",
            [$program, $year_of_study, $semester, $academic_year],
            "ssis"
        );
        
        if ($existing) {
            // Update existing record
            $this->db->update(
                "UPDATE fee_structure 
                 SET tuition_fee = ?, accommodation_fee = ?, library_fee = ?, lab_fee = ?, other_fees = ?, total_fee = ? 
                 WHERE id = ?",
                [$tuition_fee, $accommodation_fee, $library_fee, $lab_fee, $other_fees, $total_fee, $existing['id']],
                "dddddi"
            );
        } else {
            // Insert new record
            $this->db->insert(
                "INSERT INTO fee_structure (program, year_of_study, semester, academic_year, tuition_fee, accommodation_fee, library_fee, lab_fee, other_fees, total_fee) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [$program, $year_of_study, $semester, $academic_year, $tuition_fee, $accommodation_fee, $library_fee, $lab_fee, $other_fees, $total_fee],
                "ssisdddddd"
            );
        }
        
        return true;
    }
    
    /**
     * Get payment statistics
     */
    public function getPaymentStatistics($student_id) {
        $stats = $this->db->fetch(
            "SELECT 
                    COUNT(*) as total_payments,
                    SUM(amount_paid) as total_paid,
                    AVG(amount_paid) as average_payment,
                    MAX(payment_date) as last_payment_date
             FROM payments 
             WHERE student_id = ?",
            [$student_id],
            "s"
        );
        
        return $stats;
    }
    
    /**
     * Check if student has financial hold
     */
    public function hasFinancialHold($student_id) {
        $balance = $this->getStudentBalance($student_id);
        return $balance ? $balance['has_hold'] : true;
    }
    
    /**
     * Remove financial hold (admin function)
     */
    public function removeFinancialHold($student_id) {
        $current_year = $this->getCurrentAcademicYear();
        $current_semester = $this->getCurrentSemester();
        
        return $this->db->update(
            "UPDATE student_balances 
             SET has_hold = 0, last_updated = NOW() 
             WHERE student_id = ? AND academic_year = ? AND semester = ?",
            [$student_id, $current_year, $current_semester],
            "sis"
        );
    }
    
    /**
     * Get semester fee summary
     */
    public function getSemesterFeeSummary($student_id) {
        $balance = $this->getStudentBalance($student_id);
        $fee_structure = $this->getFeeStructure($student_id);
        
        return [
            'total_fee' => $balance['total_fee'] ?? 0,
            'amount_paid' => $balance['amount_paid'] ?? 0,
            'balance' => $balance['balance'] ?? 0,
            'has_hold' => $balance['has_hold'] ?? true,
            'fee_breakdown' => $fee_structure ?: null
        ];
    }
    
    /**
     * Get current academic year from system settings
     */
    private function getCurrentAcademicYear() {
        $setting = $this->db->fetch(
            "SELECT setting_value FROM system_settings WHERE setting_key = 'current_academic_year'",
            [],
            ""
        );
        return $setting['setting_value'] ?? '2024-2025';
    }
    
    /**
     * Get current semester from system settings
     */
    private function getCurrentSemester() {
        $setting = $this->db->fetch(
            "SELECT setting_value FROM system_settings WHERE setting_key = 'current_semester'",
            [],
            ""
        );
        return (int)($setting['setting_value'] ?? 1);
    }
    
    /**
     * Get payment methods
     */
    public function getPaymentMethods() {
        return [
            'cash' => 'Cash',
            'bank' => 'Bank Deposit',
            'mobile_money' => 'Mobile Money',
            'scholarship' => 'Scholarship'
        ];
    }
    
    /**
     * Generate fee report
     */
    public function generateFeeReport($student_id) {
        $student = $this->db->fetch(
            "SELECT s.*, u.email FROM students s JOIN users u ON s.user_id = u.id WHERE s.id = ?",
            [$student_id],
            "s"
        );
        
        if (!$student) return null;
        
        $balance = $this->getStudentBalance($student_id);
        $payments = $this->getPaymentHistory($student_id);
        $fee_structure = $this->getFeeStructure($student_id);
        
        return [
            'student' => $student,
            'balance' => $balance,
            'payments' => $payments,
            'fee_structure' => $fee_structure,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Generate professional receipt HTML
     */
    public function generateReceiptHTML($payment_id) {
        $payment = $this->db->fetch(
            "SELECT p.*, s.first_name, s.last_name, s.student_number, s.program, s.year_of_study 
             FROM payments p 
             JOIN students s ON p.student_id = s.id 
             WHERE p.id = ?",
            [$payment_id],
            "s"
        );
        
        if (!$payment) return null;
        
        $balance_after = $this->db->fetch(
            "SELECT balance FROM student_balances 
             WHERE student_id = ? AND academic_year = ? AND semester = ?",
            [$payment['student_id'], $payment['academic_year'], $payment['semester']],
            "sis"
        );
        
        $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - ' . htmlspecialchars($payment['receipt_number']) . '</title>
    <style>
        body {
            font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background: white;
            color: #333;
        }
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            border: 2px solid #0a1628;
            border-radius: 10px;
            overflow: hidden;
        }
        .receipt-header {
            background: linear-gradient(135deg, #0a1628 0%, #1e3a5f 100%);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
        }
        .school-logo {
            width: 100px;
            height: 100px;
            margin-bottom: 15px;
            border-radius: 50%;
            border: 3px solid #FFD700;
        }
        .school-name {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
            color: #FFD700;
        }
        .school-address {
            font-size: 14px;
            opacity: 0.9;
        }
        .receipt-title {
            background: #FFD700;
            color: #0a1628;
            padding: 15px;
            text-align: center;
            font-size: 20px;
            font-weight: 700;
        }
        .receipt-body {
            padding: 30px;
        }
        .receipt-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        .info-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            border-left: 4px solid #0a1628;
        }
        .info-title {
            font-size: 16px;
            font-weight: 600;
            color: #0a1628;
            margin-bottom: 15px;
            border-bottom: 2px solid #FFD700;
            padding-bottom: 5px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 5px 0;
        }
        .info-label {
            font-weight: 600;
            color: #666;
        }
        .info-value {
            color: #333;
            font-weight: 500;
        }
        .payment-details {
            background: linear-gradient(135deg, rgba(10, 22, 40, 0.05) 0%, rgba(30, 58, 95, 0.05) 100%);
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
            border: 1px solid #e9ecef;
        }
        .amount-display {
            text-align: center;
            margin: 20px 0;
        }
        .amount-label {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        .amount-value {
            font-size: 36px;
            font-weight: 700;
            color: #0a1628;
        }
        .payment-method {
            display: inline-block;
            background: #0a1628;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
        }
        .receipt-footer {
            background: #f8f9fa;
            padding: 20px 30px;
            border-top: 1px solid #e9ecef;
            text-align: center;
        }
        .footer-text {
            color: #666;
            font-size: 12px;
            margin-bottom: 10px;
        }
        .signature-section {
            display: flex;
            justify-content: space-between;
            margin-top: 30px;
        }
        .signature-box {
            width: 200px;
            text-align: center;
        }
        .signature-line {
            border-bottom: 2px solid #0a1628;
            margin-bottom: 5px;
            height: 40px;
        }
        .signature-title {
            font-size: 12px;
            color: #666;
            font-weight: 600;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            color: rgba(255, 215, 0, 0.1);
            font-weight: 700;
            z-index: 0;
        }
        .receipt-number {
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.2);
            padding: 10px 15px;
            border-radius: 5px;
            font-weight: 600;
        }
        @media print {
            body { margin: 0; padding: 10px; }
            .receipt-container { box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="receipt-header">
            <div class="watermark">PAID</div>
            <div class="receipt-number">Receipt: ' . htmlspecialchars($payment['receipt_number']) . '</div>
            <img src="../images/school-logo.jpeg" alt="School Logo" class="school-logo">
            <div class="school-name">Iganga School of Nursing & Midwifery</div>
            <div class="school-address">P.O. Box 1234, Iganga, Uganda | Tel: +256 123 456 789</div>
        </div>
        
        <div class="receipt-title">
            OFFICIAL PAYMENT RECEIPT
        </div>
        
        <div class="receipt-body">
            <div class="receipt-info">
                <div class="info-section">
                    <div class="info-title">Student Information</div>
                    <div class="info-row">
                        <span class="info-label">Name:</span>
                        <span class="info-value">' . htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']) . '</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Student Number:</span>
                        <span class="info-value">' . htmlspecialchars($payment['student_number']) . '</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Program:</span>
                        <span class="info-value">' . htmlspecialchars($payment['program']) . '</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Year of Study:</span>
                        <span class="info-value">' . htmlspecialchars($payment['year_of_study']) . '</span>
                    </div>
                </div>
                
                <div class="info-section">
                    <div class="info-title">Payment Information</div>
                    <div class="info-row">
                        <span class="info-label">Receipt Number:</span>
                        <span class="info-value">' . htmlspecialchars($payment['receipt_number']) . '</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Payment Date:</span>
                        <span class="info-value">' . date('F d, Y', strtotime($payment['payment_date'])) . '</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Academic Year:</span>
                        <span class="info-value">' . htmlspecialchars($payment['academic_year']) . '</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Semester:</span>
                        <span class="info-value">Semester ' . $payment['semester'] . '</span>
                    </div>
                </div>
            </div>
            
            <div class="payment-details">
                <div class="amount-display">
                    <div class="amount-label">Amount Paid</div>
                    <div class="amount-value">UGX ' . number_format($payment['amount_paid']) . '</div>
                    <div class="payment-method">
                        ' . htmlspecialchars($this->getPaymentMethods()[$payment['payment_method']] ?? $payment['payment_method']) . '
                    </div>
                </div>
                
                <?php if ($payment['transaction_id']): ?>
                <div class="info-row">
                    <span class="info-label">Transaction ID:</span>
                    <span class="info-value">' . htmlspecialchars($payment['transaction_id']) . '</span>
                </div>
                <?php endif; ?>
                
                <?php if ($payment['description']): ?>
                <div class="info-row">
                    <span class="info-label">Description:</span>
                    <span class="info-value">' . htmlspecialchars($payment['description']) . '</span>
                </div>
                <?php endif; ?>
                
                <div class="info-row">
                    <span class="info-label">Remaining Balance:</span>
                    <span class="info-value">UGX ' . number_format($balance_after['balance'] ?? 0) . '</span>
                </div>
            </div>
        </div>
        
        <div class="receipt-footer">
            <div class="footer-text">
                This receipt serves as proof of payment. Please keep it for your records.
            </div>
            <div class="footer-text">
                For inquiries, contact the Bursar\'s Office | Email: bursar@isnm.edu.ug
            </div>
            <div class="footer-text">
                Generated on: ' . date('F d, Y H:i:s') . '
            </div>
            
            <div class="signature-section">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-title">Student Signature</div>
                </div>
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-title">Cashier Signature</div>
                </div>
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-title">Bursar</div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Generate and save receipt
     */
    public function generateReceipt($payment_id) {
        $html = $this->generateReceiptHTML($payment_id);
        
        if (!$html) return null;
        
        $payment = $this->db->fetch(
            "SELECT receipt_number FROM payments WHERE id = ?",
            [$payment_id],
            "s"
        );
        
        $filename = 'receipt_' . $payment['receipt_number'] . '.html';
        $filepath = __DIR__ . '/../receipts/' . $filename;
        
        // Create receipts directory if not exists
        if (!is_dir(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }
        
        file_put_contents($filepath, $html);
        
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath
        ];
    }
}
?>
