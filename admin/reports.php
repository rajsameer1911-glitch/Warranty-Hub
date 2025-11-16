<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect('login.php');
}

// Get date range from request
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-d'); // Today

// Get report data
$reports = [];

// Users Report
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_users,
        COUNT(CASE WHEN is_verified = 1 THEN 1 END) as active_users,
        COUNT(CASE WHEN created_at >= ? THEN 1 END) as new_users
    FROM users 
    WHERE created_at BETWEEN ? AND ?
");
$stmt->execute([$start_date, $start_date, $end_date]);
$reports['users'] = $stmt->fetch(PDO::FETCH_ASSOC);

// Products Report
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_products,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_products,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_products,
        COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_products
    FROM products 
    WHERE created_at BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$reports['products'] = $stmt->fetch(PDO::FETCH_ASSOC);

// Claims Report
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_claims,
        COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_claims,
        COUNT(CASE WHEN status = 'approved' THEN 1 END) as approved_claims,
        COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_claims,
        COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_claims
    FROM warranty_claims 
    WHERE created_at BETWEEN ? AND ?
");
$stmt->execute([$start_date, $end_date]);
$reports['claims'] = $stmt->fetch(PDO::FETCH_ASSOC);

// Top Categories
$stmt = $pdo->prepare("
    SELECT c.name, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON c.id = p.category_id AND p.created_at BETWEEN ? AND ?
    GROUP BY c.id, c.name
    ORDER BY product_count DESC
    LIMIT 5
");
$stmt->execute([$start_date, $end_date]);
$reports['top_categories'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top Brands
$stmt = $pdo->prepare("
    SELECT b.name, COUNT(p.id) as product_count
    FROM brands b
    LEFT JOIN products p ON b.id = p.brand_id AND p.created_at BETWEEN ? AND ?
    GROUP BY b.id, b.name
    ORDER BY product_count DESC
    LIMIT 5
");
$stmt->execute([$start_date, $end_date]);
$reports['top_brands'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Monthly trends
$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as count
    FROM users 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
");
$stmt->execute();
$reports['user_trends'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        COUNT(*) as count
    FROM products 
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month
");
$stmt->execute();
$reports['product_trends'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin Panel</title>
    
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
                    <a class="nav-link active" href="reports.php">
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
                                <i class="fas fa-chart-bar me-2"></i>Reports & Analytics
                            </h1>
                            <p class="page-description">System performance and usage analytics</p>
                        </div>
                    </div>
                </div>

                <!-- Date Range Filter -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label for="start_date" class="form-label">Start Date</label>
                                <input type="date" class="form-control" id="start_date" name="start_date" value="<?= $start_date ?>">
                            </div>
                            <div class="col-md-4">
                                <label for="end_date" class="form-label">End Date</label>
                                <input type="date" class="form-control" id="end_date" name="end_date" value="<?= $end_date ?>">
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-filter me-2"></i>Apply Filter
                                </button>
                                <button type="button" class="btn btn-outline-secondary ms-2" onclick="exportReport()">
                                    <i class="fas fa-download me-2"></i>Export
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Summary Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="card report-card users-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-subtitle text-muted">Total Users</h6>
                                        <h3 class="card-title"><?= number_format($reports['users']['total_users']) ?></h3>
                                        <small class="text-success">
                                            <i class="fas fa-arrow-up me-1"></i>
                                            <?= $reports['users']['new_users'] ?> new this period
                                        </small>
                                    </div>
                                    <div class="report-icon users-icon">
                                        <i class="fas fa-users"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-md-6">
                        <div class="card report-card products-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-subtitle text-muted">Total Products</h6>
                                        <h3 class="card-title"><?= number_format($reports['products']['total_products']) ?></h3>
                                        <small class="text-info">
                                            <i class="fas fa-check me-1"></i>
                                            <?= $reports['products']['approved_products'] ?> approved
                                        </small>
                                    </div>
                                    <div class="report-icon products-icon">
                                        <i class="fas fa-box"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-md-6">
                        <div class="card report-card claims-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-subtitle text-muted">Total Claims</h6>
                                        <h3 class="card-title"><?= number_format($reports['claims']['total_claims']) ?></h3>
                                        <small class="text-warning">
                                            <i class="fas fa-clock me-1"></i>
                                            <?= $reports['claims']['pending_claims'] ?> pending
                                        </small>
                                    </div>
                                    <div class="report-icon claims-icon">
                                        <i class="fas fa-file-invoice"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-md-6">
                        <div class="card report-card completion-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-subtitle text-muted">Completion Rate</h6>
                                        <h3 class="card-title">
                                            <?php 
                                            $total = $reports['claims']['total_claims'];
                                            $completed = $reports['claims']['completed_claims'];
                                            $rate = $total > 0 ? round(($completed / $total) * 100, 1) : 0;
                                            echo $rate . '%';
                                            ?>
                                        </h3>
                                        <small class="text-success">
                                            <i class="fas fa-check-double me-1"></i>
                                            <?= $reports['claims']['completed_claims'] ?> completed
                                        </small>
                                    </div>
                                    <div class="report-icon completion-icon">
                                        <i class="fas fa-chart-pie"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-line me-2"></i>Growth Trends (Last 12 Months)
                                </h5>
                            </div>
                            <div class="card-body">
                                <canvas id="trendsChart" height="100"></canvas>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-doughnut me-2"></i>Claims Status
                                </h5>
                            </div>
                            <div class="card-body">
                                <canvas id="claimsChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top Categories and Brands -->
                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-tags me-2"></i>Top Categories
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($reports['top_categories'])): ?>
                                    <p class="text-muted text-center py-3">No data available for selected period</p>
                                <?php else: ?>
                                    <?php foreach ($reports['top_categories'] as $category): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div>
                                                <h6 class="mb-0"><?= htmlspecialchars($category['name']) ?></h6>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-primary"><?= $category['product_count'] ?> products</span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-copyright me-2"></i>Top Brands
                                </h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($reports['top_brands'])): ?>
                                    <p class="text-muted text-center py-3">No data available for selected period</p>
                                <?php else: ?>
                                    <?php foreach ($reports['top_brands'] as $brand): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div>
                                                <h6 class="mb-0"><?= htmlspecialchars($brand['name']) ?></h6>
                                            </div>
                                            <div class="text-end">
                                                <span class="badge bg-info"><?= $brand['product_count'] ?> products</span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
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

        // Trends Chart
        const trendsCtx = document.getElementById('trendsChart').getContext('2d');
        const trendsChart = new Chart(trendsCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode(array_column($reports['user_trends'], 'month')) ?>,
                datasets: [{
                    label: 'New Users',
                    data: <?= json_encode(array_column($reports['user_trends'], 'count')) ?>,
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4
                }, {
                    label: 'New Products',
                    data: <?= json_encode(array_column($reports['product_trends'], 'count')) ?>,
                    borderColor: '#764ba2',
                    backgroundColor: 'rgba(118, 75, 162, 0.1)',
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
        const claimsChart = new Chart(claimsCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'Approved', 'Rejected', 'Completed'],
                datasets: [{
                    data: [
                        <?= $reports['claims']['pending_claims'] ?>,
                        <?= $reports['claims']['approved_claims'] ?>,
                        <?= $reports['claims']['rejected_claims'] ?>,
                        <?= $reports['claims']['completed_claims'] ?>
                    ],
                    backgroundColor: [
                        '#ffc107',
                        '#17a2b8',
                        '#dc3545',
                        '#28a745'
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

        // Export function
        function exportReport() {
            alert('Export functionality would be implemented here. This could generate PDF or Excel reports.');
        }
    </script>

    <style>
        .report-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }

        .report-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .report-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .users-icon {
            background: linear-gradient(135deg, #667eea, #764ba2);
        }

        .products-icon {
            background: linear-gradient(135deg, #f093fb, #f5576c);
        }

        .claims-icon {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
        }

        .completion-icon {
            background: linear-gradient(135deg, #43e97b, #38f9d7);
        }

        .card-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .card-subtitle {
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
        }

        #trendsChart {
            height: 300px !important;
        }

        #claimsChart {
            height: 250px !important;
        }
    </style>
</body>
</html>
