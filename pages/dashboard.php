<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'dashboard.php';
    redirect('login.php');
}

// Redirect to premium dashboard
redirect('premium-dashboard.php');

$user = getUserById($pdo, $_SESSION['user_id']);

// Get dashboard statistics
$stats = [];

// Total products
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Active warranties
$stmt = $pdo->prepare("SELECT COUNT(*) as active FROM products WHERE user_id = ? AND status = 'approved' AND warranty_expiry > CURDATE()");
$stmt->execute([$_SESSION['user_id']]);
$stats['active_warranties'] = $stmt->fetch(PDO::FETCH_ASSOC)['active'];

// Total claims
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM warranty_claims WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total_claims'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Expiring soon (within 30 days)
$stmt = $pdo->prepare("SELECT COUNT(*) as expiring FROM products WHERE user_id = ? AND status = 'approved' AND warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
$stmt->execute([$_SESSION['user_id']]);
$stats['expiring_soon'] = $stmt->fetch(PDO::FETCH_ASSOC)['expiring'];

// Recent products
$stmt = $pdo->prepare("SELECT p.*, b.name as brand_name FROM products p LEFT JOIN brands b ON p.brand_id = b.id WHERE p.user_id = ? ORDER BY p.created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recent_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent claims
$stmt = $pdo->prepare("SELECT wc.*, p.product_name FROM warranty_claims wc JOIN products p ON wc.product_id = p.id WHERE wc.user_id = ? ORDER BY wc.created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recent_claims = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Warranty Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- AI Graphics -->
    <div class="ai-graphics">
        <div class="ai-particle"></div>
        <div class="ai-particle"></div>
        <div class="ai-particle"></div>
        <div class="ai-particle"></div>
        <div class="ai-particle"></div>
        <div class="ai-particle"></div>
        <div class="ai-circuit"></div>
        <div class="ai-circuit"></div>
        <div class="ai-circuit"></div>
    </div>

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
                        <a class="nav-link active" href="dashboard.php">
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
                        <a class="nav-link dropdown-toggle position-relative" href="#" id="notificationDropdown" 
                           role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-bell"></i>
                            <?php if (count($notifications) > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge">
                                    <?= count($notifications) ?>
                                </span>
                            <?php endif; ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" style="width: 300px;">
                            <li><h6 class="dropdown-header">Notifications</h6></li>
                            <?php if (empty($notifications)): ?>
                                <li><span class="dropdown-item-text text-muted">No new notifications</span></li>
                            <?php else: ?>
                                <?php foreach ($notifications as $notification): ?>
                                    <li>
                                        <a class="dropdown-item" href="#">
                                            <strong><?= htmlspecialchars($notification['title']) ?></strong>
                                            <p class="mb-0 text-muted small"><?= htmlspecialchars($notification['message']) ?></p>
                                            <small class="text-muted"><?= formatDate($notification['created_at']) ?></small>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-center" href="notifications.php">View All</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>
                    
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($user['name']) ?>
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
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Welcome Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="mb-1">Welcome back, <?= htmlspecialchars($user['name']) ?>!</h2>
                        <p class="text-muted mb-0">Here's what's happening with your warranties today.</p>
                    </div>
                    <div>
                        <a href="register-product.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Register New Product
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-card">
                    <div class="d-flex align-items-center">
                        <div class="card-icon bg-primary">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0"><?= $stats['total_products'] ?></h3>
                            <p class="text-muted mb-0">Total Products</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-card">
                    <div class="d-flex align-items-center">
                        <div class="card-icon bg-success">
                            <i class="fas fa-shield-check"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0"><?= $stats['active_warranties'] ?></h3>
                            <p class="text-muted mb-0">Active Warranties</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-card">
                    <div class="d-flex align-items-center">
                        <div class="card-icon bg-info">
                            <i class="fas fa-file-invoice"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0"><?= $stats['total_claims'] ?></h3>
                            <p class="text-muted mb-0">Total Claims</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="dashboard-card">
                    <div class="d-flex align-items-center">
                        <div class="card-icon bg-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="ms-3">
                            <h3 class="mb-0"><?= $stats['expiring_soon'] ?></h3>
                            <p class="text-muted mb-0">Expiring Soon</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Recent Products -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recent Products</h5>
                        <a href="products.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_products)): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-box fa-3x text-muted mb-3"></i>
                                <h6 class="text-muted">No products registered yet</h6>
                                <a href="register-product.php" class="btn btn-primary">Register Your First Product</a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Product</th>
                                            <th>Brand</th>
                                            <th>Serial Number</th>
                                            <th>Warranty Status</th>
                                            <th>Expiry</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_products as $product): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= htmlspecialchars($product['product_name']) ?></strong>
                                                    <br><small class="text-muted"><?= htmlspecialchars($product['model']) ?></small>
                                                </td>
                                                <td><?= htmlspecialchars($product['brand_name'] ?? 'N/A') ?></td>
                                                <td><code><?= htmlspecialchars($product['serial_number']) ?></code></td>
                                                <td><?= getWarrantyStatusBadge($product['status']) ?></td>
                                                <td>
                                                    <?= formatDate($product['warranty_expiry']) ?>
                                                    <?php if (isWarrantyActive($product['warranty_expiry'])): ?>
                                                        <br><small class="text-success">
                                                            <?= getDaysUntilExpiry($product['warranty_expiry']) ?> days left
                                                        </small>
                                                    <?php else: ?>
                                                        <br><small class="text-danger">Expired</small>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Claims & Quick Actions -->
            <div class="col-lg-4">
                <!-- Recent Claims -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recent Claims</h5>
                        <a href="warranty-claims.php" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_claims)): ?>
                            <div class="text-center py-3">
                                <i class="fas fa-file-invoice fa-2x text-muted mb-2"></i>
                                <p class="text-muted mb-0">No claims filed yet</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_claims as $claim): ?>
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1"><?= htmlspecialchars($claim['product_name']) ?></h6>
                                        <small class="text-muted">Claim #<?= htmlspecialchars($claim['claim_number']) ?></small>
                                    </div>
                                    <div>
                                        <?= getClaimStatusBadge($claim['status']) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="register-product.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Register Product
                            </a>
                            <a href="warranty-claims.php" class="btn btn-outline-primary">
                                <i class="fas fa-file-invoice me-2"></i>File Claim
                            </a>
                            <a href="support.php" class="btn btn-outline-secondary">
                                <i class="fas fa-headset me-2"></i>Contact Support
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <div class="bottom-nav d-md-none">
        <nav class="nav">
            <a class="nav-link active" href="dashboard.php">
                <i class="fas fa-home"></i>
                <span>Home</span>
            </a>
            <a class="nav-link" href="register-product.php">
                <i class="fas fa-plus"></i>
                <span>Register</span>
            </a>
            <a class="nav-link" href="warranty-claims.php">
                <i class="fas fa-file-invoice"></i>
                <span>Claims</span>
            </a>
            <a class="nav-link" href="profile.php">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </nav>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
    
    <script>
        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-refresh notifications
            setInterval(refreshNotifications, 300000); // 5 minutes
            
            // Check for warranty expiry alerts
            checkWarrantyExpiry();
        });
    </script>
</body>
</html>
