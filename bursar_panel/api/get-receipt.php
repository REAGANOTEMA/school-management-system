<?php
session_start();
include('../assets/noSessionRedirect.php');
include('./verifyBursarRole.php');

header('Content-Type: application/json');

// Database connection
$conn = new mysqli('localhost', 'root', '', 'school_management');
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

$receipt_number = $_GET['receipt'] ?? '';

if (empty($receipt_number)) {
    echo json_encode(['success' => false, 'message' => 'Receipt number required']);
    exit();
}

// Get receipt details
$stmt = $conn->prepare("
    SELECT p.*, s.first_name, s.last_name, s.student_number, s.email, s.phone,
           pr.program_name, sf.total_amount, sf.balance, sf.paid_amount
    FROM payments p 
    JOIN students s ON p.student_id = s.id 
    JOIN programs pr ON s.program_id = pr.id 
    LEFT JOIN student_fees sf ON s.id = sf.student_id AND sf.academic_year = YEAR(p.payment_date)
    WHERE p.receipt_number = ?
");
$stmt->bind_param("s", $receipt_number);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $receipt = $result->fetch_assoc();
    
    // Calculate previous balance
    $previous_balance = $receipt['total_amount'] - $receipt['paid_amount'] + $receipt['amount'];
    $new_balance = $receipt['balance'];
    
    $receipt_data = [
        'success' => true,
        'receipt' => [
            'receipt_number' => $receipt['receipt_number'],
            'student_name' => $receipt['first_name'] . ' ' . $receipt['last_name'],
            'student_number' => $receipt['student_number'],
            'program' => $receipt['program_name'],
            'payment_date' => $receipt['payment_date'],
            'amount' => $receipt['amount'],
            'payment_method' => $receipt['payment_method'],
            'transaction_id' => $receipt['transaction_id'],
            'previous_balance' => $previous_balance,
            'new_balance' => $new_balance,
            'notes' => $receipt['notes']
        ]
    ];
    
    echo json_encode($receipt_data);
} else {
    echo json_encode(['success' => false, 'message' => 'Receipt not found']);
}

$conn->close();
?>
