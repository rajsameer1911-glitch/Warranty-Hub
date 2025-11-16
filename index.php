<?php
session_start();

// Check if database is set up
try {
    require_once 'config/database.php';
    require_once 'includes/functions.php';
    
    // Test if database tables exist
    $stmt = $pdo->query("SELECT COUNT(*) FROM users LIMIT 1");
    
    // Check if user is logged in and redirect accordingly
    if (isLoggedIn()) {
        header('Location: pages/dashboard.php');
    } else {
        header('Location: pages/landing.php');
    }
} catch (PDOException $e) {
    // Database not set up, redirect to setup
    header('Location: setup.php');
}
exit();
?>
