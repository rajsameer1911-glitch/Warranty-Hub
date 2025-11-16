<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Portal - Warranty Hub</title>
    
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
                <div class="col-md-8 col-lg-6 col-xl-5">
                    <div class="auth-card">
                        <div class="auth-header">
                            <div class="auth-logo">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <h2 class="auth-title">Admin Portal</h2>
                            <p class="auth-subtitle">Warranty Hub Administration Center</p>
                        </div>
                        
                        <div class="auth-body">
                            <div class="admin-portal-options">
                                <div class="row g-4">
                                    <!-- Admin Login Card -->
                                    <div class="col-md-6">
                                        <div class="portal-option-card login-card">
                                            <div class="portal-icon">
                                                <i class="fas fa-sign-in-alt"></i>
                                            </div>
                                            <h4>Admin Login</h4>
                                            <p class="text-muted">Access your existing admin account</p>
                                            <div class="portal-features">
                                                <ul class="list-unstyled">
                                                    <li><i class="fas fa-check text-success me-2"></i>Dashboard Access</li>
                                                    <li><i class="fas fa-check text-success me-2"></i>User Management</li>
                                                    <li><i class="fas fa-check text-success me-2"></i>Product Control</li>
                                                    <li><i class="fas fa-check text-success me-2"></i>Claims Processing</li>
                                                </ul>
                                            </div>
                                            <a href="login.php" class="btn btn-primary portal-btn w-100">
                                                <i class="fas fa-sign-in-alt me-2"></i>Login to Admin Panel
                                            </a>
                                        </div>
                                    </div>
                                    
                                    <!-- Admin Signup Card -->
                                    <div class="col-md-6">
                                        <div class="portal-option-card signup-card">
                                            <div class="portal-icon">
                                                <i class="fas fa-user-plus"></i>
                                            </div>
                                            <h4>Create Admin Account</h4>
                                            <p class="text-muted">Register as a new administrator</p>
                                            <div class="portal-features">
                                                <ul class="list-unstyled">
                                                    <li><i class="fas fa-check text-info me-2"></i>Full Admin Access</li>
                                                    <li><i class="fas fa-check text-info me-2"></i>Role Selection</li>
                                                    <li><i class="fas fa-check text-info me-2"></i>Instant Activation</li>
                                                    <li><i class="fas fa-check text-info me-2"></i>Secure Registration</li>
                                                </ul>
                                            </div>
                                            <a href="signup.php" class="btn btn-info portal-btn w-100">
                                                <i class="fas fa-user-plus me-2"></i>Create Admin Account
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Quick Access Section -->
                                <div class="quick-access-section mt-4">
                                    <h5 class="text-center mb-3">
                                        <i class="fas fa-bolt me-2"></i>Quick Access
                                    </h5>
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <div class="quick-access-card">
                                                <i class="fas fa-tachometer-alt"></i>
                                                <span>Dashboard</span>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="quick-access-card">
                                                <i class="fas fa-users"></i>
                                                <span>Users</span>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="quick-access-card">
                                                <i class="fas fa-box"></i>
                                                <span>Products</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Demo Credentials -->
                                <div class="demo-credentials mt-4">
                                    <div class="alert alert-info">
                                        <h6><i class="fas fa-info-circle me-2"></i>Demo Credentials</h6>
                                        <p class="mb-2">For testing purposes, use these credentials:</p>
                                        <div class="row">
                                            <div class="col-6">
                                                <strong>Username:</strong> <code>admin</code>
                                            </div>
                                            <div class="col-6">
                                                <strong>Password:</strong> <code>password</code>
                                            </div>
                                        </div>
                                        <button class="btn btn-sm btn-outline-primary mt-2" onclick="goToLoginWithCredentials()">
                                            <i class="fas fa-rocket me-1"></i>Quick Login
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="auth-footer">
                            <div class="row text-center">
                                <div class="col-6">
                                    <a href="../index.php" class="auth-link">
                                        <i class="fas fa-home me-1"></i>Back to Main Site
                                    </a>
                                </div>
                                <div class="col-6">
                                    <a href="../pages/contact.php" class="auth-link">
                                        <i class="fas fa-envelope me-1"></i>Contact Support
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Quick login function
        function goToLoginWithCredentials() {
            // Store credentials in sessionStorage for auto-fill
            sessionStorage.setItem('quickLogin', 'true');
            window.location.href = 'login.php';
        }

        // Add hover effects to portal cards
        document.querySelectorAll('.portal-option-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Add click animation to quick access cards
        document.querySelectorAll('.quick-access-card').forEach(card => {
            card.addEventListener('click', function() {
                this.style.transform = 'scale(0.95)';
                setTimeout(() => {
                    this.style.transform = 'scale(1)';
                }, 150);
            });
        });

        // Animate cards on load
        window.addEventListener('load', function() {
            const cards = document.querySelectorAll('.portal-option-card');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 200);
            });
        });
    </script>

    <style>
        /* Additional Portal Styles */
        .portal-option-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            height: 100%;
            opacity: 0;
            transform: translateY(30px);
        }

        .portal-option-card:hover {
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
        }

        .login-card {
            border-left: 4px solid #3498db;
        }

        .signup-card {
            border-left: 4px solid #17a2b8;
        }

        .portal-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #3498db, #2980b9);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            font-size: 2rem;
            color: white;
            box-shadow: 0 10px 30px rgba(52, 152, 219, 0.3);
        }

        .signup-card .portal-icon {
            background: linear-gradient(135deg, #17a2b8, #138496);
            box-shadow: 0 10px 30px rgba(23, 162, 184, 0.3);
        }

        .portal-option-card h4 {
            color: #2c3e50;
            margin-bottom: 1rem;
            font-weight: 600;
        }

        .portal-features {
            margin: 1.5rem 0;
            text-align: left;
        }

        .portal-features ul li {
            padding: 0.25rem 0;
            font-size: 0.9rem;
        }

        .portal-btn {
            border-radius: 15px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .portal-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .quick-access-section {
            background: linear-gradient(135deg, rgba(52, 152, 219, 0.1), rgba(155, 89, 182, 0.1));
            border-radius: 15px;
            padding: 1.5rem;
            border: 1px solid rgba(52, 152, 219, 0.2);
        }

        .quick-access-card {
            background: rgba(255, 255, 255, 0.8);
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid rgba(52, 152, 219, 0.1);
        }

        .quick-access-card:hover {
            background: rgba(52, 152, 219, 0.1);
            transform: translateY(-3px);
        }

        .quick-access-card i {
            font-size: 1.5rem;
            color: #3498db;
            margin-bottom: 0.5rem;
            display: block;
        }

        .quick-access-card span {
            font-size: 0.9rem;
            font-weight: 600;
            color: #2c3e50;
        }

        .demo-credentials {
            background: linear-gradient(135deg, rgba(23, 162, 184, 0.1), rgba(40, 167, 69, 0.1));
            border-radius: 15px;
            padding: 0;
        }

        .demo-credentials .alert {
            margin: 0;
            border: none;
            background: transparent;
        }

        @media (max-width: 768px) {
            .portal-option-card {
                margin-bottom: 2rem;
            }
            
            .quick-access-section .row {
                text-align: center;
            }
        }
    </style>
</body>
</html>
