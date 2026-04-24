<?php
require_once 'config/database.php';
require_once 'classes/Auth.php';

$database = new Database();
$auth = new Auth($database);

// Logout user
$result = $auth->logout();

// Redirect to login page regardless of result
header('Location: login.php');
exit();
?>
