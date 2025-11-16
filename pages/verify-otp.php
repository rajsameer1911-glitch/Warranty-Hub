<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user came from registration
if (!isset($_SESSION['registration_email'])) {
    redirect('register.php');
}

$email = $_SESSION['registration_email'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = sanitize($_POST['otp']);
    
    if (empty($otp)) {
        $error = 'Please enter the OTP.';
    } elseif (strlen($otp) !== 6) {
        $error = 'OTP must be 6 digits.';
    } else {
        // Verify OTP
        $stmt = $pdo->prepare("SELECT id, otp, otp_expiry FROM users WHERE email = ? AND is_verified = 0");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            $error = 'User not found or already verified.';
        } elseif ($user['otp'] !== $otp) {
            $error = 'Invalid OTP. Please check and try again.';
        } elseif (new DateTime() > new DateTime($user['otp_expiry'])) {
            $error = 'OTP has expired. Please request a new one.';
        } else {
            // Verify user account
            $stmt = $pdo->prepare("UPDATE users SET is_verified = 1, otp = NULL, otp_expiry = NULL WHERE id = ?");
            
            if ($stmt->execute([$user['id']])) {
                $_SESSION['registration_success'] = 'Account verified successfully! You can now login.';
                unset($_SESSION['registration_email']);
                redirect('login.php');
            } else {
                $error = 'Verification failed. Please try again.';
            }
        }
    }
}

// Handle resend OTP
if (isset($_GET['resend']) && $_GET['resend'] === '1') {
    $otp = generateOTP();
    $otpExpiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
    
    $stmt = $pdo->prepare("UPDATE users SET otp = ?, otp_expiry = ? WHERE email = ?");
    
    if ($stmt->execute([$otp, $otpExpiry, $email])) {
        // Send OTP email
        $emailSubject = "New OTP for Warranty Hub Account Verification";
        $emailMessage = "Your new OTP for account verification is: " . $otp . ". This OTP will expire in 10 minutes.";
        sendEmail($email, $emailSubject, $emailMessage);
        
        $success = 'New OTP sent to your email address.';
    } else {
        $error = 'Failed to resend OTP. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - Warranty Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-lg border-0">
                    <div class="card-header text-center py-4">
                        <h3 class="mb-0">
                            <i class="fas fa-shield-check me-2"></i>Verify Account
                        </h3>
                        <p class="text-muted mb-0">Enter the OTP sent to your email</p>
                    </div>
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <div class="verification-icon">
                                <i class="fas fa-envelope fa-3x text-primary"></i>
                            </div>
                            <p class="mt-3 mb-1">We've sent a 6-digit code to:</p>
                            <strong><?= htmlspecialchars($email) ?></strong>
                        </div>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?= $success ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" class="needs-validation" novalidate>
                            <div class="mb-4">
                                <label for="otp" class="form-label text-center d-block">Enter OTP</label>
                                <input type="text" class="form-control form-control-lg text-center" 
                                       id="otp" name="otp" maxlength="6" 
                                       placeholder="000000" style="letter-spacing: 0.5em; font-size: 1.5rem;" required>
                                <div class="invalid-feedback">Please enter the 6-digit OTP.</div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 py-2">
                                <i class="fas fa-check me-2"></i>Verify Account
                            </button>
                        </form>
                        
                        <div class="text-center mt-4">
                            <p class="text-muted mb-2">Didn't receive the code?</p>
                            <a href="?resend=1" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-redo me-2"></i>Resend OTP
                            </a>
                        </div>
                        
                        <div class="text-center mt-3">
                            <small class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                OTP expires in <span id="countdown">10:00</span>
                            </small>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-3">
                    <a href="register.php" class="text-decoration-none">
                        <i class="fas fa-arrow-left me-2"></i>Back to Registration
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
    
    <script>
        // OTP input formatting
        document.getElementById('otp').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').substring(0, 6);
        });
        
        // Auto-focus on OTP field
        document.getElementById('otp').focus();
        
        // Countdown timer
        let timeLeft = 600; // 10 minutes in seconds
        const countdownElement = document.getElementById('countdown');
        
        function updateCountdown() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            countdownElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            if (timeLeft <= 0) {
                countdownElement.textContent = 'Expired';
                countdownElement.className = 'text-danger';
                clearInterval(countdownTimer);
            }
            
            timeLeft--;
        }
        
        const countdownTimer = setInterval(updateCountdown, 1000);
        updateCountdown(); // Initial call
        
        // Auto-submit when 6 digits entered
        document.getElementById('otp').addEventListener('input', function() {
            if (this.value.length === 6) {
                // Add small delay for better UX
                setTimeout(() => {
                    document.querySelector('form').submit();
                }, 500);
            }
        });
    </script>
</body>
</html>
