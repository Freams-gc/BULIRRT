<?php
// logout.php
// Logout script

require_once '../config.php';

// Log the logout action
if (isLoggedIn()) {
    logAudit('User logged out', 'users', $_SESSION['user_id']);
}

// Destroy session
session_destroy();

// Redirect to login page
header('Location: login.php');
exit();
?>