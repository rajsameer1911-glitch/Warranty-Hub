<?php
session_start();
require_once '../includes/functions.php';

// Clear remember me cookie if it exists
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Destroy session
session_destroy();

// Redirect to landing page
redirect('landing.php');
?>
