<?php
// Start session to check if user is already logged in
session_start();

// Clear any invalid or expired sessions
if (isset($_SESSION['user_id']) && !isset($_SESSION['user_type'])) {
    // Invalid session - missing user_type
    session_destroy();
    header("Location: ../src/frontend/index.php");
    exit();
}

// Check if user is already logged in with valid session data
if (isset($_SESSION['user_id']) && isset($_SESSION['user_type']) &&
    ($_SESSION['user_type'] === 'admin' || $_SESSION['user_type'] === 'user')) {

    // User is logged in with valid role, redirect based on role
    if ($_SESSION['user_type'] === 'admin') {
        header("Location: ../src/admin/dashboard.php");
        exit();
    } else {
        header("Location: ../src/frontend/dashboard.php");
        exit();
    }
}

// If not logged in or invalid session, redirect to login page
header("Location: ../src/frontend/index.php");
exit();
?>



