<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect('login.php');
}

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_settings') {
        $settings = [
            'company_name' => sanitize($_POST['company_name']),
            'email_notifications' => isset($_POST['email_notifications']) ? '1' : '0',
            'sms_notifications' => isset($_POST['sms_notifications']) ? '1' : '0',
            'chatbot_enabled' => isset($_POST['chatbot_enabled']) ? '1' : '0',
            'qr_scanner_enabled' => isset($_POST['qr_scanner_enabled']) ? '1' : '0',
            'max_file_size' => (int)$_POST['max_file_size'],
            'allowed_file_types' => sanitize($_POST['allowed_file_types'])
        ];
        
        $updated = 0;
        foreach ($settings as $key => $value) {
            $stmt = $pdo->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
            if ($stmt->execute([$value, $key])) {
                $updated++;
            }
        }
        
        if ($updated > 0) {
            $success = "Settings updated successfully!";
        } else {
            $error = "Failed to update settings.";
        }
    }
}

// Get current settings
$stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings");
$settings_data = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Get system statistics
$stats = [];
$stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$stats['total_products'] = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$stats['total_claims'] = $pdo->query("SELECT COUNT(*) FROM warranty_claims")->fetchColumn();
$stats['total_categories'] = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$stats['total_brands'] = $pdo->query("SELECT COUNT(*) FROM brands")->fetchColumn();
$stats['database_size'] = "N/A"; // Would need specific database queries to calculate
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Admin Panel</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/admin.css" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <i class="fas fa-shield-alt me-2"></i>
                <span>Warranty Hub</span>
                <small class="d-block text-muted">Admin Panel</small>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="users.php">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="products.php">
                        <i class="fas fa-box"></i>
                        <span>Products</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="claims.php">
                        <i class="fas fa-file-invoice"></i>
                        <span>Claims</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="warranties.php">
                        <i class="fas fa-shield-check"></i>
                        <span>Warranties</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="categories.php">
                        <i class="fas fa-tags"></i>
                        <span>Categories</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="brands.php">
                        <i class="fas fa-copyright"></i>
                        <span>Brands</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="reports.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="settings.php">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </a>
                </li>
            </ul>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Top Navigation -->
        <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom">
            <div class="container-fluid">
                <button class="btn btn-link sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                
                <div class="navbar-nav ms-auto">
                    <div class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                            <div class="admin-avatar me-2">
                                <i class="fas fa-user-shield"></i>
                            </div>
                            <div class="admin-info">
                                <span class="admin-name"><?= htmlspecialchars($_SESSION['admin_username']) ?></span>
                                <small class="admin-role text-muted d-block"><?= ucfirst($_SESSION['admin_role']) ?></small>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php">
                                <i class="fas fa-user me-2"></i>Profile
                            </a></li>
                            <li><a class="dropdown-item" href="settings.php">
                                <i class="fas fa-cog me-2"></i>Settings
                            </a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="content-wrapper">
            <div class="container-fluid">
                <!-- Page Header -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="page-header">
                            <h1 class="page-title">
                                <i class="fas fa-cog me-2"></i>System Settings
                            </h1>
                            <p class="page-description">Configure system preferences and options</p>
                        </div>
                    </div>
                </div>

                <?php if (isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle me-2"></i><?= $success ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Settings Form -->
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-sliders-h me-2"></i>System Configuration
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_settings">
                                    
                                    <!-- General Settings -->
                                    <div class="settings-section mb-4">
                                        <h6 class="settings-section-title">
                                            <i class="fas fa-building me-2"></i>General Settings
                                        </h6>
                                        
                                        <div class="mb-3">
                                            <label for="company_name" class="form-label">Company Name</label>
                                            <input type="text" class="form-control" id="company_name" name="company_name" 
                                                   value="<?= htmlspecialchars($settings_data['company_name'] ?? 'Warranty Hub') ?>">
                                        </div>
                                    </div>

                                    <!-- Notification Settings -->
                                    <div class="settings-section mb-4">
                                        <h6 class="settings-section-title">
                                            <i class="fas fa-bell me-2"></i>Notification Settings
                                        </h6>
                                        
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="email_notifications" name="email_notifications" 
                                                   <?= ($settings_data['email_notifications'] ?? '1') === '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="email_notifications">
                                                Email Notifications
                                            </label>
                                            <div class="form-text">Send email notifications to users</div>
                                        </div>
                                        
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="sms_notifications" name="sms_notifications" 
                                                   <?= ($settings_data['sms_notifications'] ?? '0') === '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="sms_notifications">
                                                SMS Notifications
                                            </label>
                                            <div class="form-text">Send SMS notifications to users</div>
                                        </div>
                                    </div>

                                    <!-- Feature Settings -->
                                    <div class="settings-section mb-4">
                                        <h6 class="settings-section-title">
                                            <i class="fas fa-toggle-on me-2"></i>Feature Settings
                                        </h6>
                                        
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="chatbot_enabled" name="chatbot_enabled" 
                                                   <?= ($settings_data['chatbot_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="chatbot_enabled">
                                                Chatbot Feature
                                            </label>
                                            <div class="form-text">Enable AI chatbot for customer support</div>
                                        </div>
                                        
                                        <div class="form-check form-switch mb-3">
                                            <input class="form-check-input" type="checkbox" id="qr_scanner_enabled" name="qr_scanner_enabled" 
                                                   <?= ($settings_data['qr_scanner_enabled'] ?? '1') === '1' ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="qr_scanner_enabled">
                                                QR Code Scanner
                                            </label>
                                            <div class="form-text">Enable QR code scanning for products</div>
                                        </div>
                                    </div>

                                    <!-- File Upload Settings -->
                                    <div class="settings-section mb-4">
                                        <h6 class="settings-section-title">
                                            <i class="fas fa-upload me-2"></i>File Upload Settings
                                        </h6>
                                        
                                        <div class="mb-3">
                                            <label for="max_file_size" class="form-label">Maximum File Size (MB)</label>
                                            <input type="number" class="form-control" id="max_file_size" name="max_file_size" 
                                                   value="<?= ($settings_data['max_file_size'] ?? 5242880) / 1024 / 1024 ?>" min="1" max="50">
                                            <div class="form-text">Maximum file size for uploads in megabytes</div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="allowed_file_types" class="form-label">Allowed File Types</label>
                                            <input type="text" class="form-control" id="allowed_file_types" name="allowed_file_types" 
                                                   value="<?= htmlspecialchars($settings_data['allowed_file_types'] ?? 'jpg,jpeg,png,pdf') ?>">
                                            <div class="form-text">Comma-separated list of allowed file extensions</div>
                                        </div>
                                    </div>

                                    <div class="d-grid">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-2"></i>Save Settings
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- System Information -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-info-circle me-2"></i>System Information
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="system-info">
                                    <div class="info-item">
                                        <div class="info-label">Total Users</div>
                                        <div class="info-value"><?= number_format($stats['total_users']) ?></div>
                                    </div>
                                    
                                    <div class="info-item">
                                        <div class="info-label">Total Products</div>
                                        <div class="info-value"><?= number_format($stats['total_products']) ?></div>
                                    </div>
                                    
                                    <div class="info-item">
                                        <div class="info-label">Total Claims</div>
                                        <div class="info-value"><?= number_format($stats['total_claims']) ?></div>
                                    </div>
                                    
                                    <div class="info-item">
                                        <div class="info-label">Categories</div>
                                        <div class="info-value"><?= number_format($stats['total_categories']) ?></div>
                                    </div>
                                    
                                    <div class="info-item">
                                        <div class="info-label">Brands</div>
                                        <div class="info-value"><?= number_format($stats['total_brands']) ?></div>
                                    </div>
                                    
                                    <div class="info-item">
                                        <div class="info-label">PHP Version</div>
                                        <div class="info-value"><?= phpversion() ?></div>
                                    </div>
                                    
                                    <div class="info-item">
                                        <div class="info-label">Server Software</div>
                                        <div class="info-value"><?= $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown' ?></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Actions -->
                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-bolt me-2"></i>Quick Actions
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <button type="button" class="btn btn-outline-primary" onclick="clearCache()">
                                        <i class="fas fa-broom me-2"></i>Clear Cache
                                    </button>
                                    <button type="button" class="btn btn-outline-info" onclick="exportData()">
                                        <i class="fas fa-download me-2"></i>Export Data
                                    </button>
                                    <button type="button" class="btn btn-outline-warning" onclick="backupDatabase()">
                                        <i class="fas fa-database me-2"></i>Backup Database
                                    </button>
                                    <a href="../update_database.php" class="btn btn-outline-success">
                                        <i class="fas fa-sync me-2"></i>Update Database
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
        // Sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.querySelector('.main-content').classList.toggle('expanded');
        });

        // Quick actions
        function clearCache() {
            if (confirm('Clear system cache? This may temporarily slow down the system.')) {
                alert('Cache clearing functionality would be implemented here.');
            }
        }

        function exportData() {
            alert('Data export functionality would be implemented here.');
        }

        function backupDatabase() {
            if (confirm('Create a database backup? This may take a few minutes.')) {
                alert('Database backup functionality would be implemented here.');
            }
        }

        // Auto-hide alerts
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                if (alert.classList.contains('show')) {
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 300);
                }
            });
        }, 5000);
    </script>

    <style>
        .settings-section-title {
            color: #495057;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e9ecef;
        }

        .system-info .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #f8f9fa;
        }

        .system-info .info-item:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 500;
            color: #6c757d;
        }

        .info-value {
            font-weight: 600;
            color: #495057;
        }

        .form-check-input:checked {
            background-color: #28a745;
            border-color: #28a745;
        }
    </style>
</body>
</html>
