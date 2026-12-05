<?php
session_start();

// Clear all admin session variables
unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_email']);

// Destroy the current session
session_unset();
session_destroy();

// Redirect to Admin Login
header("Location: admin_login.php");
exit();
?>