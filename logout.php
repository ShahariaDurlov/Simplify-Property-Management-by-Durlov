<?php
session_start();

// Log the logout activity
if (isset($_SESSION['username'])) {
    // You can log this to a database table if you have one
    // For now, we'll just clear the session
}

// Clear all session variables
$_SESSION = array();

// Destroy the session
session_destroy();

// Redirect with message
header('Location: index.php');
exit;
?>