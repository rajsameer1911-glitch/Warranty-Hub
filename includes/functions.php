<?php
// Common functions used throughout the application

// Sanitize input data
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Validate email
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Validate mobile number
function validateMobile($mobile) {
    return preg_match('/^[6-9]\d{9}$/', $mobile);
}

// Generate random OTP
function generateOTP($length = 6) {
    return str_pad(rand(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
}

// Hash password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Verify password
function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Generate unique claim number
function generateClaimNumber() {
    return 'WC' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

// Generate unique ticket number
function generateTicketNumber() {
    return 'TK' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

// Calculate warranty expiry date
function calculateWarrantyExpiry($purchaseDate, $durationMonths) {
    $date = new DateTime($purchaseDate);
    $date->add(new DateInterval('P' . $durationMonths . 'M'));
    return $date->format('Y-m-d');
}

// Check if warranty is active
function isWarrantyActive($expiryDate) {
    return new DateTime() <= new DateTime($expiryDate);
}

// Format date for display
function formatDate($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

// Time ago function
function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time/60) . ' minutes ago';
    if ($time < 86400) return floor($time/3600) . ' hours ago';
    if ($time < 2592000) return floor($time/86400) . ' days ago';
    if ($time < 31536000) return floor($time/2592000) . ' months ago';
    
    return floor($time/31536000) . ' years ago';
}

// Get days until expiry
function getDaysUntilExpiry($expiryDate) {
    $now = new DateTime();
    $expiry = new DateTime($expiryDate);
    $diff = $now->diff($expiry);
    
    if ($expiry < $now) {
        return -$diff->days; // Negative for expired
    }
    return $diff->days;
}

// Upload file function
function uploadFile($file, $uploadDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf']) {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Invalid file upload'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Upload failed with error code: ' . $file['error']];
    }

    if ($file['size'] > 5242880) { // 5MB limit
        return ['success' => false, 'message' => 'File size exceeds 5MB limit'];
    }

    $fileInfo = pathinfo($file['name']);
    $extension = strtolower($fileInfo['extension']);

    if (!in_array($extension, $allowedTypes)) {
        return ['success' => false, 'message' => 'File type not allowed'];
    }

    $fileName = uniqid() . '_' . time() . '.' . $extension;
    $targetPath = $uploadDir . '/' . $fileName;

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => true, 'filename' => $fileName, 'path' => $targetPath];
    }

    return ['success' => false, 'message' => 'Failed to move uploaded file'];
}

// Send email notification (placeholder - integrate with actual email service)
function sendEmail($to, $subject, $message, $isHTML = true) {
    // This is a placeholder function
    // In production, integrate with services like PHPMailer, SendGrid, etc.
    
    $headers = "From: noreply@warrantyhub.com\r\n";
    if ($isHTML) {
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    }
    
    return mail($to, $subject, $message, $headers);
}

// Get user by ID
function getUserById($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if admin is logged in
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Get warranty status badge
function getWarrantyStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge bg-warning"><i class="fas fa-clock me-1"></i>Pending</span>',
        'approved' => '<span class="badge bg-success"><i class="fas fa-check me-1"></i>Approved</span>',
        'rejected' => '<span class="badge bg-danger"><i class="fas fa-times me-1"></i>Rejected</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
}

// Get claim status badge
function getClaimStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge bg-warning"><i class="fas fa-clock me-1"></i>Pending</span>',
        'approved' => '<span class="badge bg-info"><i class="fas fa-thumbs-up me-1"></i>Approved</span>',
        'rejected' => '<span class="badge bg-danger"><i class="fas fa-thumbs-down me-1"></i>Rejected</span>',
        'completed' => '<span class="badge bg-success"><i class="fas fa-check-double me-1"></i>Completed</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
}


// Redirect function
function redirect($url) {
    header("Location: $url");
    exit();
}

// Get system setting
function getSystemSetting($pdo, $key, $default = null) {
    $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['setting_value'] : $default;
}

// Create notification
function createNotification($pdo, $userId, $title, $message, $type = 'info') {
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$userId, $title, $message, $type]);
}

?>
