<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect('login.php');
}

// Get dashboard statistics
$stats = [];

// Total users
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$stats['total_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Active users (logged in last 30 days)
$stmt = $pdo->query("SELECT COUNT(*) as active FROM users WHERE updated_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stats['active_users'] = $stmt->fetch(PDO::FETCH_ASSOC)['active'];

// Total products
$stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
$stats['total_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Pending products
$stmt = $pdo->query("SELECT COUNT(*) as pending FROM products WHERE status = 'pending'");
$stats['pending_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];

// Total claims
$stmt = $pdo->query("SELECT COUNT(*) as total FROM warranty_claims");
$stats['total_claims'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Pending claims
$stmt = $pdo->query("SELECT COUNT(*) as pending FROM warranty_claims WHERE status = 'pending'");
$stats['pending_claims'] = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];

// Active warranties
$stmt = $pdo->query("SELECT COUNT(*) as active FROM products WHERE status = 'approved' AND warranty_expiry > CURDATE()");
$stats['active_warranties'] = $stmt->fetch(PDO::FETCH_ASSOC)['active'];

// Expiring warranties (next 30 days)
$stmt = $pdo->query("SELECT COUNT(*) as expiring FROM products WHERE status = 'approved' AND warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
$stats['expiring_warranties'] = $stmt->fetch(PDO::FETCH_ASSOC)['expiring'];

// Recent activities
$recent_users = $pdo->query("SELECT name, email, created_at FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recent_products = $pdo->query("SELECT p.product_name, p.created_at, u.name as user_name FROM products p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
$recent_claims = $pdo->query("SELECT wc.claim_number, wc.created_at, u.name as user_name, p.product_name FROM warranty_claims wc JOIN users u ON wc.user_id = u.id JOIN products p ON wc.product_id = p.id ORDER BY wc.created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

// Monthly data for charts
$monthly_users = $pdo->query("SELECT MONTH(created_at) as month, COUNT(*) as count FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY MONTH(created_at) ORDER BY month")->fetchAll(PDO::FETCH_ASSOC);
$monthly_products = $pdo->query("SELECT MONTH(created_at) as month, COUNT(*) as count FROM products WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY MONTH(created_at) ORDER BY month")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Warranty Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
                    <a class="nav-link active" href="dashboard.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="users.php">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                        <?php if ($stats['active_users'] > 0): ?>
                            <span class="badge bg-primary ms-auto"><?= $stats['active_users'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="products.php">
                        <i class="fas fa-box"></i>
                        <span>Products</span>
                        <?php if ($stats['pending_products'] > 0): ?>
                            <span class="badge bg-warning ms-auto"><?= $stats['pending_products'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="claims.php">
                        <i class="fas fa-file-invoice"></i>
                        <span>Claims</span>
                        <?php if ($stats['pending_claims'] > 0): ?>
                            <span class="badge bg-danger ms-auto"><?= $stats['pending_claims'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="warranties.php">
                        <i class="fas fa-shield-check"></i>
                        <span>Warranties</span>
                        <?php if ($stats['expiring_warranties'] > 0): ?>
                            <span class="badge bg-warning ms-auto"><?= $stats['expiring_warranties'] ?></span>
                        <?php endif; ?>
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
                    <a class="nav-link" href="settings.php">
                        <i class="fas fa-cog"></i>
                        <span>Settings</span>
                    </a>
                </li>
            </ul>
        </nav>
    </div>

    <!-- AI Particles -->
    <div class="ai-particles">
        <div class="ai-particle"></div>
        <div class="ai-particle"></div>
        <div class="ai-particle"></div>
        <div class="ai-particle"></div>
        <div class="ai-particle"></div>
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
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </h1>
                            <p class="page-description">Welcome back! Here's what's happening with your warranty management system.</p>
                        </div>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card stats-card users-card ai-glow">
                            <div class="card-body stat-card-body">
                                <div class="stat-icon">
                                    <i class="fas fa-users"></i>
                                </div>
                                <div class="stat-content">
                                    <h3 class="stat-number"><?= number_format($stats['total_users']) ?></h3>
                                    <p class="stat-label">Total Users</p>
                                    <div class="stat-change">
                                        <i class="fas fa-arrow-up"></i>
                                        <span><?= $stats['active_users'] ?> active this month</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6">
                        <div class="stat-card stat-card-success ai-glow">
                            <div class="stat-card-body">
                                <div class="stat-icon">
                                    <i class="fas fa-box"></i>
                                </div>
                                <div class="stat-content">
                                    <h3 class="stat-number"><?= number_format($stats['total_products']) ?></h3>
                                    <p class="stat-label">Total Products</p>
                                    <div class="stat-change">
                                        <?php if ($stats['pending_products'] > 0): ?>
                                            <i class="fas fa-clock text-warning"></i>
                                            <span><?= $stats['pending_products'] ?> pending approval</span>
                                        <?php else: ?>
                                            <i class="fas fa-check text-success"></i>
                                            <span>All approved</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6">
                        <div class="stat-card stat-card-warning ai-glow">
                            <div class="stat-card-body">
                                <div class="stat-icon">
                                    <i class="fas fa-file-invoice"></i>
                                </div>
                                <div class="stat-content">
                                    <h3 class="stat-number"><?= number_format($stats['total_claims']) ?></h3>
                                    <p class="stat-label">Total Claims</p>
                                    <div class="stat-change">
                                        <?php if ($stats['pending_claims'] > 0): ?>
                                            <i class="fas fa-exclamation-triangle text-danger"></i>
                                            <span><?= $stats['pending_claims'] ?> need attention</span>
                                        <?php else: ?>
                                            <i class="fas fa-check text-success"></i>
                                            <span>All processed</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-xl-3 col-md-6">
                        <div class="stat-card stat-card-info ai-glow">
                            <div class="stat-card-body">
                                <div class="stat-icon">
                                    <i class="fas fa-shield-check"></i>
                                </div>
                                <div class="stat-content">
                                    <h3 class="stat-number"><?= number_format($stats['active_warranties']) ?></h3>
                                    <p class="stat-label">Active Warranties</p>
                                    <div class="stat-change">
                                        <?php if ($stats['expiring_warranties'] > 0): ?>
                                            <i class="fas fa-exclamation-triangle text-warning"></i>
                                            <span><?= $stats['expiring_warranties'] ?> expiring soon</span>
                                        <?php else: ?>
                                            <i class="fas fa-check text-success"></i>
                                            <span>All current</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-8">
                        <div class="card ai-glow">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-line me-2"></i>Growth Overview
                                </h5>
                            </div>
                            <div class="card-body">
                                <canvas id="growthChart" height="100"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-pie me-2"></i>Claims Status
                                </h5>
                            </div>
                            <div class="card-body">
                                <canvas id="claimsChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activities -->
                <div class="row g-4">
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-user-plus me-2"></i>Recent Users
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="activity-list">
                                    <?php foreach ($recent_users as $user): ?>
                                        <div class="activity-item">
                                            <div class="activity-avatar">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div class="activity-content">
                                                <h6 class="activity-title"><?= htmlspecialchars($user['name']) ?></h6>
                                                <p class="activity-description"><?= htmlspecialchars($user['email']) ?></p>
                                                <small class="activity-time"><?= timeAgo($user['created_at']) ?></small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="text-center mt-3">
                                    <a href="users.php" class="btn btn-outline-primary btn-sm">View All Users</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-box me-2"></i>Recent Products
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="activity-list">
                                    <?php foreach ($recent_products as $product): ?>
                                        <div class="activity-item">
                                            <div class="activity-avatar bg-success">
                                                <i class="fas fa-box"></i>
                                            </div>
                                            <div class="activity-content">
                                                <h6 class="activity-title"><?= htmlspecialchars($product['product_name']) ?></h6>
                                                <p class="activity-description">by <?= htmlspecialchars($product['user_name']) ?></p>
                                                <small class="activity-time"><?= timeAgo($product['created_at']) ?></small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="text-center mt-3">
                                    <a href="products.php" class="btn btn-outline-success btn-sm">View All Products</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-file-invoice me-2"></i>Recent Claims
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="activity-list">
                                    <?php foreach ($recent_claims as $claim): ?>
                                        <div class="activity-item">
                                            <div class="activity-avatar bg-warning">
                                                <i class="fas fa-file-invoice"></i>
                                            </div>
                                            <div class="activity-content">
                                                <h6 class="activity-title">#<?= htmlspecialchars($claim['claim_number']) ?></h6>
                                                <p class="activity-description"><?= htmlspecialchars($claim['product_name']) ?> by <?= htmlspecialchars($claim['user_name']) ?></p>
                                                <small class="activity-time"><?= timeAgo($claim['created_at']) ?></small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="text-center mt-3">
                                    <a href="claims.php" class="btn btn-outline-warning btn-sm">View All Claims</a>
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

        // Growth Chart
        const growthCtx = document.getElementById('growthChart').getContext('2d');
        new Chart(growthCtx, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Users',
                    data: <?= json_encode(array_column($monthly_users, 'count')) ?>,
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Products',
                    data: <?= json_encode(array_column($monthly_products, 'count')) ?>,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25, 135, 84, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Claims Status Chart
        const claimsCtx = document.getElementById('claimsChart').getContext('2d');
        new Chart(claimsCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Approved', 'Rejected', 'Completed'],
                datasets: [{
                    data: [<?= $stats['pending_claims'] ?>, 10, 5, 25], // Sample data
                    backgroundColor: [
                        '#ffc107',
                        '#0dcaf0',
                        '#dc3545',
                        '#198754'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
    </script>
</body>
</html>
