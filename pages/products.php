<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'products.php';
    redirect('login.php');
}

// Get user products with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search and filter parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$brand_filter = isset($_GET['brand']) ? (int)$_GET['brand'] : 0;

// Build query with filters
$where_conditions = ['p.user_id = ?'];
$params = [$_SESSION['user_id']];

if (!empty($search)) {
    $where_conditions[] = '(p.product_name LIKE ? OR p.model LIKE ? OR p.serial_number LIKE ?)';
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($status_filter)) {
    $where_conditions[] = 'p.status = ?';
    $params[] = $status_filter;
}

if ($brand_filter > 0) {
    $where_conditions[] = 'p.brand_id = ?';
    $params[] = $brand_filter;
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get products
$sql = "SELECT p.*, b.name as brand_name, c.name as category_name 
        FROM products p 
        LEFT JOIN brands b ON p.brand_id = b.id 
        LEFT JOIN categories c ON p.category_id = c.id 
        $where_clause 
        ORDER BY p.created_at DESC 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM products p $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_products = $count_stmt->fetchColumn();
$total_pages = ceil($total_products / $limit);

// Get brands for filter
$brands = $pdo->query("SELECT * FROM brands ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Products - Warranty Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
                        <a class="nav-link active" href="products.php">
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
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <!-- Header Section -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center flex-wrap">
                    <div>
                        <h2 class="mb-1">
                            <i class="fas fa-box me-2 text-primary"></i>My Products
                        </h2>
                        <p class="text-muted mb-0">Manage and track your registered products</p>
                    </div>
                    <div>
                        <a href="register-product.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Register New Product
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters and Search -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label for="search" class="form-label">Search Products</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?= htmlspecialchars($search) ?>" 
                                           placeholder="Product name, model, or serial number">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                                    <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="brand" class="form-label">Brand</label>
                                <select class="form-select" id="brand" name="brand">
                                    <option value="">All Brands</option>
                                    <?php foreach ($brands as $brand): ?>
                                        <option value="<?= $brand['id'] ?>" <?= $brand_filter == $brand['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($brand['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                                <a href="products.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Products Grid/List -->
        <?php if (empty($products)): ?>
            <div class="row">
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-box-open fa-4x text-muted mb-4"></i>
                        <h4 class="text-muted">No Products Found</h4>
                        <p class="text-muted mb-4">
                            <?php if (!empty($search) || !empty($status_filter) || $brand_filter > 0): ?>
                                No products match your current filters. Try adjusting your search criteria.
                            <?php else: ?>
                                You haven't registered any products yet. Start by registering your first product.
                            <?php endif; ?>
                        </p>
                        <a href="register-product.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Register Your First Product
                        </a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Products Cards -->
            <div class="row g-4 mb-4">
                <?php foreach ($products as $product): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card product-card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="product-status">
                                    <?= getWarrantyStatusBadge($product['status']) ?>
                                </div>
                                <div class="warranty-indicator">
                                    <?php if ($product['status'] === 'approved'): ?>
                                        <?php if (isWarrantyActive($product['warranty_expiry'])): ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-shield-check me-1"></i>Active
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">
                                                <i class="fas fa-shield-times me-1"></i>Expired
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <div class="product-image mb-3">
                                    <div class="product-icon">
                                        <?php
                                        $category = strtolower($product['category_name'] ?? 'electronics');
                                        $icon = match($category) {
                                            'mobile phones' => 'fas fa-mobile-alt',
                                            'computers' => 'fas fa-laptop',
                                            'appliances' => 'fas fa-blender',
                                            'automotive' => 'fas fa-car',
                                            default => 'fas fa-box'
                                        };
                                        ?>
                                        <i class="<?= $icon ?>"></i>
                                    </div>
                                </div>
                                
                                <h5 class="card-title"><?= htmlspecialchars($product['product_name']) ?></h5>
                                <p class="text-muted mb-2">
                                    <strong>Model:</strong> <?= htmlspecialchars($product['model']) ?>
                                </p>
                                <p class="text-muted mb-2">
                                    <strong>Brand:</strong> <?= htmlspecialchars($product['brand_name'] ?? 'N/A') ?>
                                </p>
                                <p class="text-muted mb-2">
                                    <strong>Serial:</strong> 
                                    <code class="serial-number"><?= htmlspecialchars($product['serial_number']) ?></code>
                                    <button class="btn btn-sm btn-outline-secondary ms-1" onclick="copyToClipboard('<?= htmlspecialchars($product['serial_number']) ?>')">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </p>
                                
                                <?php if ($product['status'] === 'approved'): ?>
                                    <div class="warranty-info mt-3">
                                        <div class="row text-center">
                                            <div class="col-6">
                                                <small class="text-muted">Purchase Date</small>
                                                <div class="fw-bold"><?= formatDate($product['purchase_date']) ?></div>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Warranty Expires</small>
                                                <div class="fw-bold <?= isWarrantyActive($product['warranty_expiry']) ? 'text-success' : 'text-danger' ?>">
                                                    <?= formatDate($product['warranty_expiry']) ?>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <?php if (isWarrantyActive($product['warranty_expiry'])): ?>
                                            <?php $days_left = getDaysUntilExpiry($product['warranty_expiry']); ?>
                                            <div class="progress mt-2" style="height: 6px;">
                                                <?php 
                                                $total_days = (new DateTime($product['warranty_expiry']))->diff(new DateTime($product['purchase_date']))->days;
                                                $progress = max(0, min(100, (($total_days - $days_left) / $total_days) * 100));
                                                $progress_color = $days_left > 30 ? 'bg-success' : ($days_left > 7 ? 'bg-warning' : 'bg-danger');
                                                ?>
                                                <div class="progress-bar <?= $progress_color ?>" style="width: <?= $progress ?>%"></div>
                                            </div>
                                            <small class="text-muted">
                                                <?= $days_left ?> days remaining
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="card-footer bg-transparent">
                                <div class="d-grid gap-2">
                                    <?php if ($product['status'] === 'approved' && isWarrantyActive($product['warranty_expiry'])): ?>
                                        <a href="file-claim.php?product_id=<?= $product['id'] ?>" class="btn btn-warning btn-sm">
                                            <i class="fas fa-file-invoice me-1"></i>File Claim
                                        </a>
                                    <?php endif; ?>
                                    
                                    <div class="btn-group" role="group">
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="viewProduct(<?= $product['id'] ?>)">
                                            <i class="fas fa-eye me-1"></i>View
                                        </button>
                                        <?php if ($product['invoice_file']): ?>
                                            <a href="../uploads/invoices/<?= $product['invoice_file'] ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
                                                <i class="fas fa-file-pdf me-1"></i>Invoice
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="row">
                    <div class="col-12">
                        <nav aria-label="Products pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>&brand=<?= $brand_filter ?>">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>&brand=<?= $brand_filter ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>&brand=<?= $brand_filter ?>">
                                            <i class="fas fa-chevron-right"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Product Details Modal -->
    <div class="modal fade" id="productModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Product Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="productModalBody">
                    <!-- Product details will be loaded here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Bottom Navigation -->
    <div class="bottom-nav d-md-none">
        <nav class="nav">
            <a class="nav-link" href="dashboard.php">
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
            <a class="nav-link active" href="products.php">
                <i class="fas fa-box"></i>
                <span>Products</span>
            </a>
        </nav>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
    
    <script>
        // Copy serial number to clipboard
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                WarrantyHub.showNotification('Serial number copied to clipboard!', 'success');
            }).catch(() => {
                WarrantyHub.showNotification('Failed to copy to clipboard', 'error');
            });
        }
        
        // View product details
        function viewProduct(productId) {
            fetch(`../api/product-details.php?id=${productId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('productModalBody').innerHTML = data.html;
                        new bootstrap.Modal(document.getElementById('productModal')).show();
                    } else {
                        WarrantyHub.showNotification('Failed to load product details', 'error');
                    }
                })
                .catch(error => {
                    WarrantyHub.showNotification('Error loading product details', 'error');
                });
        }
    </script>
</body>
</html>
