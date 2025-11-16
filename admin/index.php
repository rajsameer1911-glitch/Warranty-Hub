<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if admin is already logged in
if (isAdminLoggedIn()) {
    redirect('dashboard.php');
} else {
    redirect('portal.php');
}
?>
