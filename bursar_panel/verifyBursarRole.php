<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: ../login.php");
    exit();
}

// Check if user has bursar role
$allowed_roles = ['bursar', 'admin', 'superadmin'];
if (!in_array($_SESSION['role'], $allowed_roles)) {
    $_SESSION['error'] = "Access denied. You don't have permission to access the Bursar Dashboard.";
    header("Location: ../index.php");
    exit();
}

// Additional security check - verify user exists and has correct role in database
$conn = new mysqli('localhost', 'root', '', 'school_management');
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$stmt = $conn->prepare("SELECT role, status FROM users WHERE id = ? AND status = 'active'");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "User account not found or inactive.";
    header("Location: ../login.php");
    exit();
}

$user = $result->fetch_assoc();
if (!in_array($user['role'], $allowed_roles)) {
    $_SESSION['error'] = "Access denied. Role not authorized for Bursar Dashboard.";
    header("Location: ../index.php");
    exit();
}

$conn->close();

// Set bursar-specific session variables
$_SESSION['bursar_access'] = true;
$_SESSION['full_name'] = $_SESSION['first_name'] . ' ' . $_SESSION['last_name'];
?>
