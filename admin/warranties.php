<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect('login.php');
}

// Handle warranty actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $product_id = (int)$_POST['product_id'];
        
        switch ($_POST['action']) {
            case 'extend':
                $months = (int)$_POST['extend_months'];
                if ($product_id > 0 && $months > 0) {
                    $stmt = $pdo->prepare("UPDATE products SET warranty_expiry = DATE_ADD(warranty_expiry, INTERVAL ? MONTH) WHERE id = ?");
                    if ($stmt->execute([$months, $product_id])) {
                        $success = "Warranty extended by $months months successfully!";
                    } else {
                        $error = "Failed to extend warranty.";
                    }
                } else {
                    $error = "Invalid warranty extension data.";
                }
                break;
                
            case 'update_expiry':
                $new_expiry = $_POST['new_expiry'];
                if ($product_id > 0 && !empty($new_expiry)) {
                    $stmt = $pdo->prepare("UPDATE products SET warranty_expiry = ? WHERE id = ?");
                    if ($stmt->execute([$new_expiry, $product_id])) {
                        $success = "Warranty expiry date updated successfully!";
                    } else {
                        $error = "Failed to update warranty expiry.";
                    }
                } else {
                    $error = "Invalid warranty expiry data.";
                }
                break;
        }
    }
}

// Get warranties with pagination and search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(p.product_name LIKE ? OR p.serial_number LIKE ? OR u.name LIKE ? OR b.name LIKE ?)";
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($status)) {
    if ($status === 'active') {
        $where_conditions[] = "p.warranty_expiry > CURDATE()";
    } elseif ($status === 'expired') {
        $where_conditions[] = "p.warranty_expiry <= CURDATE()";
    } elseif ($status === 'expiring_soon') {
        $where_conditions[] = "p.warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    }
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get warranties
$sql = "SELECT p.*, u.name as user_name, u.email as user_email, 
        b.name as brand_name, c.name as category_name,
        DATEDIFF(p.warranty_expiry, CURDATE()) as days_remaining
        FROM products p 
        JOIN users u ON p.user_id = u.id 
        LEFT JOIN brands b ON p.brand_id = b.id 
        LEFT JOIN categories c ON p.category_id = c.id 
        $where_clause 
        ORDER BY p.warranty_expiry ASC 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$warranties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count
$count_sql = "SELECT COUNT(*) FROM products p JOIN users u ON p.user_id = u.id LEFT JOIN brands b ON p.brand_id = b.id $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_warranties = $count_stmt->fetchColumn();
$total_pages = ceil($total_warranties / $limit);

// Get summary statistics
$stats = [];
$stats['total'] = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'approved'")->fetchColumn();
$stats['active'] = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'approved' AND warranty_expiry > CURDATE()")->fetchColumn();
$stats['expired'] = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'approved' AND warranty_expiry <= CURDATE()")->fetchColumn();
$stats['expiring_soon'] = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'approved' AND warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warranties Management - Admin Panel</title>
    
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
                    <a class="nav-link active" href="warranties.php">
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
                                <i class="fas fa-shield-check me-2"></i>Warranties Management
                            </h1>
                            <p class="page-description">Monitor and manage product warranties</p>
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

                <!-- Summary Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="card warranty-stat-card total-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-2">Total Warranties</h6>
                                        <h3 class="mb-0"><?= number_format($stats['total']) ?></h3>
                                    </div>
                                    <div class="stat-icon total-icon">
                                        <i class="fas fa-shield-alt"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-md-6">
                        <div class="card warranty-stat-card active-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-2">Active Warranties</h6>
                                        <h3 class="mb-0 text-success"><?= number_format($stats['active']) ?></h3>
                                    </div>
                                    <div class="stat-icon active-icon">
                                        <i class="fas fa-shield-check"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-md-6">
                        <div class="card warranty-stat-card expiring-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-2">Expiring Soon</h6>
                                        <h3 class="mb-0 text-warning"><?= number_format($stats['expiring_soon']) ?></h3>
                                        <small class="text-muted">Next 30 days</small>
                                    </div>
                                    <div class="stat-icon expiring-icon">
                                        <i class="fas fa-exclamation-triangle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-3 col-md-6">
                        <div class="card warranty-stat-card expired-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="text-muted mb-2">Expired</h6>
                                        <h3 class="mb-0 text-danger"><?= number_format($stats['expired']) ?></h3>
                                    </div>
                                    <div class="stat-icon expired-icon">
                                        <i class="fas fa-times-circle"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-5">
                                <label for="search" class="form-label">Search Warranties</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?= htmlspecialchars($search) ?>" 
                                           placeholder="Product name, serial number, user, or brand">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="status" class="form-label">Warranty Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Warranties</option>
                                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                                    <option value="expiring_soon" <?= $status === 'expiring_soon' ? 'selected' : '' ?>>Expiring Soon</option>
                                    <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Expired</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                                <a href="warranties.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Warranties Table -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Owner</th>
                                        <th>Brand</th>
                                        <th>Purchase Date</th>
                                        <th>Warranty Expiry</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($warranties as $warranty): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <h6 class="mb-0"><?= htmlspecialchars($warranty['product_name']) ?></h6>
                                                    <small class="text-muted"><?= htmlspecialchars($warranty['model']) ?></small>
                                                    <br><small class="text-muted">SN: <?= htmlspecialchars($warranty['serial_number']) ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <div>
                                                    <h6 class="mb-0"><?= htmlspecialchars($warranty['user_name']) ?></h6>
                                                    <small class="text-muted"><?= htmlspecialchars($warranty['user_email']) ?></small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?= htmlspecialchars($warranty['brand_name'] ?? 'Unknown') ?></span>
                                            </td>
                                            <td><?= formatDate($warranty['purchase_date']) ?></td>
                                            <td>
                                                <div>
                                                    <?= formatDate($warranty['warranty_expiry']) ?>
                                                    <?php if ($warranty['days_remaining'] > 0): ?>
                                                        <br><small class="text-success"><?= $warranty['days_remaining'] ?> days left</small>
                                                    <?php elseif ($warranty['days_remaining'] >= -30): ?>
                                                        <br><small class="text-warning">Recently expired</small>
                                                    <?php else: ?>
                                                        <br><small class="text-danger">Expired</small>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($warranty['days_remaining'] > 30): ?>
                                                    <span class="badge bg-success">Active</span>
                                                <?php elseif ($warranty['days_remaining'] > 0): ?>
                                                    <span class="badge bg-warning">Expiring Soon</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Expired</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                                            onclick="extendWarranty(<?= $warranty['id'] ?>, '<?= htmlspecialchars($warranty['product_name']) ?>')">
                                                        <i class="fas fa-plus me-1"></i>Extend
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-info" 
                                                            onclick="updateExpiry(<?= $warranty['id'] ?>, '<?= htmlspecialchars($warranty['product_name']) ?>', '<?= $warranty['warranty_expiry'] ?>')">
                                                        <i class="fas fa-calendar me-1"></i>Update
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <?php if (empty($warranties)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-shield-alt fa-3x text-muted mb-3"></i>
                                    <h5 class="text-muted">No warranties found</h5>
                                    <p class="text-muted">Try adjusting your search criteria</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Warranties pagination" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Extend Warranty Modal -->
    <div class="modal fade" id="extendWarrantyModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Extend Warranty</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="extend">
                        <input type="hidden" name="product_id" id="extendProductId">
                        
                        <div class="mb-3">
                            <label class="form-label">Product</label>
                            <p class="form-control-plaintext" id="extendProductName"></p>
                        </div>
                        
                        <div class="mb-3">
                            <label for="extend_months" class="form-label">Extend by (months)</label>
                            <input type="number" class="form-control" id="extend_months" name="extend_months" 
                                   min="1" max="60" value="12" required>
                            <div class="form-text">Number of months to extend the warranty</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Extend Warranty</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Update Expiry Modal -->
    <div class="modal fade" id="updateExpiryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Warranty Expiry</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_expiry">
                        <input type="hidden" name="product_id" id="updateProductId">
                        
                        <div class="mb-3">
                            <label class="form-label">Product</label>
                            <p class="form-control-plaintext" id="updateProductName"></p>
                        </div>
                        
                        <div class="mb-3">
                            <label for="new_expiry" class="form-label">New Expiry Date</label>
                            <input type="date" class="form-control" id="new_expiry" name="new_expiry" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Expiry</button>
                    </div>
                </form>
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

        // Extend warranty
        function extendWarranty(productId, productName) {
            document.getElementById('extendProductId').value = productId;
            document.getElementById('extendProductName').textContent = productName;
            new bootstrap.Modal(document.getElementById('extendWarrantyModal')).show();
        }

        // Update expiry
        function updateExpiry(productId, productName, currentExpiry) {
            document.getElementById('updateProductId').value = productId;
            document.getElementById('updateProductName').textContent = productName;
            document.getElementById('new_expiry').value = currentExpiry;
            new bootstrap.Modal(document.getElementById('updateExpiryModal')).show();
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
        .warranty-stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
        }

        .warranty-stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: white;
        }

        .total-icon {
            background: linear-gradient(135deg, #667eea, #764ba2);
        }

        .active-icon {
            background: linear-gradient(135deg, #56ab2f, #a8e6cf);
        }

        .expiring-icon {
            background: linear-gradient(135deg, #f7971e, #ffd200);
        }

        .expired-icon {
            background: linear-gradient(135deg, #ff416c, #ff4b2b);
        }

        .table th {
            border-top: none;
            font-weight: 600;
            color: #495057;
            background-color: #f8f9fa;
        }

        .table td {
            vertical-align: middle;
        }

        .btn-group .btn {
            border-radius: 0;
        }

        .btn-group .btn:first-child {
            border-radius: 0.375rem 0 0 0.375rem;
        }

        .btn-group .btn:last-child {
            border-radius: 0 0.375rem 0.375rem 0;
        }
    </style>
</body>
</html>
