<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'settings.php';
    redirect('login.php');
}

$user = getUserById($pdo, $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Warranty Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="dashboard.php">
                <i class="fas fa-shield-alt me-2"></i>Warranty Hub
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="register-product.php">
                            <i class="fas fa-plus me-1"></i>Register Product
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">
                            <i class="fas fa-box me-1"></i>My Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="warranty-claims.php">
                            <i class="fas fa-file-invoice me-1"></i>Claims
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($user['name']) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user me-2"></i>Profile
                            </a></li>
                            <li><a class="dropdown-item active" href="settings.php">
                                <i class="fas fa-cog me-2"></i>Settings
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Header Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1">
                            <i class="fas fa-cog me-2 text-primary"></i>Settings
                        </h2>
                        <p class="text-muted mb-0">Customize your Warranty Hub experience</p>
                    </div>
                    <div>
                        <a href="profile.php" class="btn btn-outline-primary">
                            <i class="fas fa-user me-2"></i>View Profile
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Theme Settings -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-palette me-2"></i>Appearance
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Theme Mode</label>
                            <div class="theme-options">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="theme" id="lightTheme" value="light" checked>
                                    <label class="form-check-label" for="lightTheme">
                                        <i class="fas fa-sun me-1"></i>Light
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="theme" id="darkTheme" value="dark">
                                    <label class="form-check-label" for="darkTheme">
                                        <i class="fas fa-moon me-1"></i>Dark
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="theme" id="autoTheme" value="auto">
                                    <label class="form-check-label" for="autoTheme">
                                        <i class="fas fa-adjust me-1"></i>Auto
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Color Scheme</label>
                            <div class="color-options d-flex gap-2">
                                <div class="color-option active" data-color="blue" style="background: linear-gradient(135deg, #0d6efd, #0dcaf0);"></div>
                                <div class="color-option" data-color="purple" style="background: linear-gradient(135deg, #6f42c1, #d63384);"></div>
                                <div class="color-option" data-color="green" style="background: linear-gradient(135deg, #198754, #20c997);"></div>
                                <div class="color-option" data-color="orange" style="background: linear-gradient(135deg, #fd7e14, #ffc107);"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notification Settings -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-bell me-2"></i>Notifications
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="notification-setting mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Email Notifications</h6>
                                    <small class="text-muted">Receive updates via email</small>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="emailNotifications" checked>
                                </div>
                            </div>
                        </div>
                        
                        <div class="notification-setting mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Warranty Expiry Alerts</h6>
                                    <small class="text-muted">Get notified before warranties expire</small>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="warrantyAlerts" checked>
                                </div>
                            </div>
                        </div>
                        
                        <div class="notification-setting mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Claim Updates</h6>
                                    <small class="text-muted">Notifications for claim status changes</small>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="claimUpdates" checked>
                                </div>
                            </div>
                        </div>
                        
                        <div class="notification-setting">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Marketing Emails</h6>
                                    <small class="text-muted">Product updates and promotions</small>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="marketingEmails">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Privacy Settings -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-shield-alt me-2"></i>Privacy & Security
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="privacy-setting mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Two-Factor Authentication</h6>
                                    <small class="text-muted">Add extra security to your account</small>
                                </div>
                                <button class="btn btn-outline-primary btn-sm">Enable</button>
                            </div>
                        </div>
                        
                        <div class="privacy-setting mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Login Sessions</h6>
                                    <small class="text-muted">Manage your active sessions</small>
                                </div>
                                <button class="btn btn-outline-secondary btn-sm">View Sessions</button>
                            </div>
                        </div>
                        
                        <div class="privacy-setting">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Data Export</h6>
                                    <small class="text-muted">Download your account data</small>
                                </div>
                                <button class="btn btn-outline-info btn-sm">Export Data</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Account Management -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-user-cog me-2"></i>Account Management
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="account-setting mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Account Status</h6>
                                    <small class="text-success">
                                        <i class="fas fa-check-circle me-1"></i>Active & Verified
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="account-setting mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">Deactivate Account</h6>
                                    <small class="text-muted">Temporarily disable your account</small>
                                </div>
                                <button class="btn btn-outline-warning btn-sm">Deactivate</button>
                            </div>
                        </div>
                        
                        <div class="account-setting">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1 text-danger">Delete Account</h6>
                                    <small class="text-muted">Permanently delete your account and data</small>
                                </div>
                                <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">Delete</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Save Settings Button -->
        <div class="row mt-4">
            <div class="col-12 text-center">
                <button class="btn btn-primary btn-lg" id="saveSettings">
                    <i class="fas fa-save me-2"></i>Save All Settings
                </button>
            </div>
        </div>
    </div>

    <!-- Delete Account Modal -->
    <div class="modal fade" id="deleteAccountModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>Delete Account
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <i class="fas fa-user-times fa-4x text-danger mb-3"></i>
                        <h5>Are you sure you want to delete your account?</h5>
                        <p class="text-muted">This action cannot be undone. All your data will be permanently deleted.</p>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6><i class="fas fa-exclamation-triangle me-2"></i>This will delete:</h6>
                        <ul class="mb-0">
                            <li>All registered products</li>
                            <li>Warranty claims and history</li>
                            <li>Account information</li>
                            <li>Uploaded documents</li>
                        </ul>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirmDelete" class="form-label">Type "DELETE" to confirm:</label>
                        <input type="text" class="form-control" id="confirmDelete" placeholder="Type DELETE">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn" disabled>Delete Account</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
    
    <script>
        // Theme switching
        document.querySelectorAll('input[name="theme"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const theme = this.value;
                if (theme === 'auto') {
                    // Auto theme based on system preference
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    document.documentElement.setAttribute('data-theme', prefersDark ? 'dark' : 'light');
                } else {
                    document.documentElement.setAttribute('data-theme', theme);
                }
                localStorage.setItem('theme', theme);
            });
        });
        
        // Color scheme switching
        document.querySelectorAll('.color-option').forEach(option => {
            option.addEventListener('click', function() {
                document.querySelectorAll('.color-option').forEach(opt => opt.classList.remove('active'));
                this.classList.add('active');
                
                const color = this.dataset.color;
                document.documentElement.setAttribute('data-color-scheme', color);
                localStorage.setItem('colorScheme', color);
            });
        });
        
        // Delete account confirmation
        document.getElementById('confirmDelete').addEventListener('input', function() {
            const deleteBtn = document.getElementById('confirmDeleteBtn');
            if (this.value === 'DELETE') {
                deleteBtn.disabled = false;
            } else {
                deleteBtn.disabled = true;
            }
        });
        
        // Save settings
        document.getElementById('saveSettings').addEventListener('click', function() {
            const settings = {
                theme: document.querySelector('input[name="theme"]:checked').value,
                colorScheme: document.querySelector('.color-option.active').dataset.color,
                emailNotifications: document.getElementById('emailNotifications').checked,
                warrantyAlerts: document.getElementById('warrantyAlerts').checked,
                claimUpdates: document.getElementById('claimUpdates').checked,
                marketingEmails: document.getElementById('marketingEmails').checked
            };
            
            // Save to localStorage (in a real app, you'd send to server)
            localStorage.setItem('userSettings', JSON.stringify(settings));
            
            // Show success message
            WarrantyHub.showNotification('Settings saved successfully!', 'success');
            
            // Add success animation
            this.classList.add('success-animation');
            setTimeout(() => this.classList.remove('success-animation'), 600);
        });
        
        // Load saved settings
        document.addEventListener('DOMContentLoaded', function() {
            const savedSettings = localStorage.getItem('userSettings');
            if (savedSettings) {
                const settings = JSON.parse(savedSettings);
                
                // Apply theme
                if (settings.theme) {
                    document.querySelector(`input[value="${settings.theme}"]`).checked = true;
                }
                
                // Apply color scheme
                if (settings.colorScheme) {
                    document.querySelectorAll('.color-option').forEach(opt => opt.classList.remove('active'));
                    document.querySelector(`[data-color="${settings.colorScheme}"]`).classList.add('active');
                }
                
                // Apply notification settings
                document.getElementById('emailNotifications').checked = settings.emailNotifications ?? true;
                document.getElementById('warrantyAlerts').checked = settings.warrantyAlerts ?? true;
                document.getElementById('claimUpdates').checked = settings.claimUpdates ?? true;
                document.getElementById('marketingEmails').checked = settings.marketingEmails ?? false;
            }
        });
    </script>
</body>
</html>
