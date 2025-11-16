<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Redirect if already logged in as admin
if (isAdminLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        // Check admin credentials
        $stmt = $pdo->prepare("SELECT id, username, email, password, role, is_active FROM admins WHERE username = ? AND is_active = 1");
        if ($stmt->execute([$username]) && $admin = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (password_verify($password, $admin['password']) && $admin['is_active']) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_role'] = $admin['role'];
                
                // Track login session if table exists
                try {
                    $session_token = bin2hex(random_bytes(32));
                    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
                    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
                    
                    $stmt = $pdo->prepare("INSERT INTO admin_sessions (admin_id, ip_address, user_agent, session_token) VALUES (?, ?, ?, ?)");
                    $stmt->execute([$admin['id'], $ip_address, $user_agent, $session_token]);
                    $_SESSION['session_token'] = $session_token;
                } catch (PDOException $e) {
                    // admin_sessions table doesn't exist, continue without tracking
                }
                
                redirect('dashboard.php');
            } else {
                $error = 'Invalid credentials or account is inactive.';
            }
        } else {
            $error = 'Invalid credentials.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - Warranty Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/admin-auth.css" rel="stylesheet">
</head>
<body>
    <div class="auth-container">
        <div class="auth-background">
            <div class="auth-overlay"></div>
        </div>
        
        <div class="container">
            <div class="row justify-content-center align-items-center min-vh-100">
                <div class="col-md-6 col-lg-5 col-xl-4">
                    <div class="auth-card">
                        <div class="auth-header">
                            <div class="auth-logo">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <h2 class="auth-title">Admin Login</h2>
                            <p class="auth-subtitle">Access your admin dashboard</p>
                        </div>
                        
                        <div class="auth-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show">
                                    <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" class="auth-form needs-validation" novalidate>
                                <div class="form-floating">
                                    <input type="text" class="form-control" id="username" name="username" 
                                           value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" 
                                           placeholder="Username" required>
                                    <label for="username">
                                        <i class="fas fa-user me-2"></i>Username
                                    </label>
                                    <div class="invalid-feedback">Please enter your username.</div>
                                </div>
                                
                                <div class="form-floating">
                                    <input type="password" class="form-control" id="password" name="password" 
                                           placeholder="Password" required>
                                    <label for="password">
                                        <i class="fas fa-lock me-2"></i>Password
                                    </label>
                                    <div class="invalid-feedback">Please enter your password.</div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary auth-btn w-100">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login to Admin Panel
                                </button>
                            </form>
                            
                            <!-- Quick Login for Testing -->
                            <div class="quick-login">
                                <h6><i class="fas fa-bolt me-2"></i>Quick Login (Testing)</h6>
                                <p class="small text-muted mb-2">Use these credentials for quick access:</p>
                                <button type="button" class="btn quick-login-btn" onclick="fillCredentials('admin', 'password')">
                                    <i class="fas fa-user-shield me-1"></i>Admin Account
                                </button>
                            </div>
                        </div>
                        
                        <div class="auth-footer">
                            <p class="text-center mb-0">
                                Don't have an admin account? 
                                <a href="signup.php" class="auth-link">Create one here</a>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
                        
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Form validation
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // Quick login function
        function fillCredentials(username, password) {
            document.getElementById('username').value = username;
            document.getElementById('password').value = password;
            
            // Add visual feedback
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check me-1"></i>Filled!';
            btn.classList.add('auth-loading');
            
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.classList.remove('auth-loading');
            }, 1500);
        }

        // Check for quick login from portal
        window.addEventListener('load', function() {
            if (sessionStorage.getItem('quickLogin') === 'true') {
                fillCredentials('admin', 'password');
                sessionStorage.removeItem('quickLogin');
                
                // Show notification
                const alert = document.createElement('div');
                alert.className = 'alert alert-info alert-dismissible fade show';
                alert.innerHTML = '<i class="fas fa-info-circle me-2"></i>Demo credentials filled automatically! <button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                document.querySelector('.auth-body').insertBefore(alert, document.querySelector('form'));
            }
        });

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                if (alert.classList.contains('show')) {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 300);
                }
            });
        }, 5000);

        // Add floating label animation
        document.querySelectorAll('.form-floating input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentElement.classList.remove('focused');
                }
            });
        });
    </script>
</body>
</html>
