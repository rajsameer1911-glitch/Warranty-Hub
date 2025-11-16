<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'warranty-claims.php';
    redirect('login.php');
}

// Get user claims with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search and filter parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';

// Build query with filters
$where_conditions = ['wc.user_id = ?'];
$params = [$_SESSION['user_id']];

if (!empty($search)) {
    $where_conditions[] = '(wc.claim_number LIKE ? OR p.product_name LIKE ? OR wc.issue_description LIKE ?)';
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($status_filter)) {
    $where_conditions[] = 'wc.status = ?';
    $params[] = $status_filter;
}

$where_clause = 'WHERE ' . implode(' AND ', $where_conditions);

// Get claims
$sql = "SELECT wc.*, p.product_name, p.model, p.serial_number, b.name as brand_name 
        FROM warranty_claims wc 
        JOIN products p ON wc.product_id = p.id 
        LEFT JOIN brands b ON p.brand_id = b.id 
        $where_clause 
        ORDER BY wc.created_at DESC 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$claims = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count for pagination
$count_sql = "SELECT COUNT(*) FROM warranty_claims wc JOIN products p ON wc.product_id = p.id $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_claims = $count_stmt->fetchColumn();
$total_pages = ceil($total_claims / $limit);

// Get user's active products for new claims
$active_products = $pdo->prepare("SELECT p.*, b.name as brand_name FROM products p LEFT JOIN brands b ON p.brand_id = b.id WHERE p.user_id = ? AND p.status = 'approved' AND p.warranty_expiry > CURDATE() ORDER BY p.product_name");
$active_products->execute([$_SESSION['user_id']]);
$products_for_claim = $active_products->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warranty Claims - Warranty Hub</title>
    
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
                        <a class="nav-link active" href="warranty-claims.php">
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
                            <i class="fas fa-file-invoice me-2 text-primary"></i>Warranty Claims
                        </h2>
                        <p class="text-muted mb-0">Track and manage your warranty claims</p>
                    </div>
                    <div>
                        <?php if (!empty($products_for_claim)): ?>
                            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#newClaimModal">
                                <i class="fas fa-plus me-2"></i>File New Claim
                            </button>
                        <?php else: ?>
                            <button class="btn btn-secondary" disabled title="No active warranties available">
                                <i class="fas fa-plus me-2"></i>File New Claim
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="row g-3 mb-4">
            <?php
            $stats_sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                FROM warranty_claims WHERE user_id = ?";
            $stats_stmt = $pdo->prepare($stats_sql);
            $stats_stmt->execute([$_SESSION['user_id']]);
            $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
            ?>
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <h4 class="mb-0"><?= $stats['total'] ?></h4>
                                <p class="mb-0">Total Claims</p>
                            </div>
                            <div class="ms-3">
                                <i class="fas fa-file-invoice fa-2x opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <h4 class="mb-0"><?= $stats['pending'] ?></h4>
                                <p class="mb-0">Pending</p>
                            </div>
                            <div class="ms-3">
                                <i class="fas fa-clock fa-2x opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <h4 class="mb-0"><?= $stats['approved'] ?></h4>
                                <p class="mb-0">Approved</p>
                            </div>
                            <div class="ms-3">
                                <i class="fas fa-check-circle fa-2x opacity-75"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex align-items-center">
                            <div class="flex-grow-1">
                                <h4 class="mb-0"><?= $stats['completed'] ?></h4>
                                <p class="mb-0">Completed</p>
                            </div>
                            <div class="ms-3">
                                <i class="fas fa-trophy fa-2x opacity-75"></i>
                            </div>
                        </div>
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
                            <div class="col-md-6">
                                <label for="search" class="form-label">Search Claims</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?= htmlspecialchars($search) ?>" 
                                           placeholder="Claim number, product name, or description">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="approved" <?= $status_filter === 'approved' ? 'selected' : '' ?>>Approved</option>
                                    <option value="rejected" <?= $status_filter === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                    <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                                <a href="warranty-claims.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Claims List -->
        <?php if (empty($claims)): ?>
            <div class="row">
                <div class="col-12">
                    <div class="text-center py-5">
                        <i class="fas fa-file-invoice fa-4x text-muted mb-4"></i>
                        <h4 class="text-muted">No Claims Found</h4>
                        <p class="text-muted mb-4">
                            <?php if (!empty($search) || !empty($status_filter)): ?>
                                No claims match your current filters. Try adjusting your search criteria.
                            <?php else: ?>
                                You haven't filed any warranty claims yet.
                            <?php endif; ?>
                        </p>
                        <?php if (!empty($products_for_claim)): ?>
                            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#newClaimModal">
                                <i class="fas fa-plus me-2"></i>File Your First Claim
                            </button>
                        <?php else: ?>
                            <p class="text-muted">You need active warranties to file claims.</p>
                            <a href="register-product.php" class="btn btn-primary">
                                <i class="fas fa-plus me-2"></i>Register a Product
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Claims Cards -->
            <div class="row g-4 mb-4">
                <?php foreach ($claims as $claim): ?>
                    <div class="col-lg-6 col-xl-4">
                        <div class="card claim-card h-100">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="claim-number">
                                    <strong>#<?= htmlspecialchars($claim['claim_number']) ?></strong>
                                </div>
                                <div class="claim-status">
                                    <?= getClaimStatusBadge($claim['status']) ?>
                                </div>
                            </div>
                            
                            <div class="card-body">
                                <h6 class="card-title"><?= htmlspecialchars($claim['product_name']) ?></h6>
                                <p class="text-muted mb-2">
                                    <small>
                                        <strong>Brand:</strong> <?= htmlspecialchars($claim['brand_name'] ?? 'N/A') ?><br>
                                        <strong>Model:</strong> <?= htmlspecialchars($claim['model']) ?><br>
                                        <strong>Serial:</strong> <?= htmlspecialchars($claim['serial_number']) ?>
                                    </small>
                                </p>
                                
                                <div class="issue-description">
                                    <strong>Issue:</strong>
                                    <p class="text-muted small">
                                        <?= nl2br(htmlspecialchars(substr($claim['issue_description'], 0, 100))) ?>
                                        <?= strlen($claim['issue_description']) > 100 ? '...' : '' ?>
                                    </p>
                                </div>
                                
                                <div class="claim-timeline">
                                    <div class="row text-center">
                                        <div class="col-6">
                                            <small class="text-muted">Filed On</small>
                                            <div class="fw-bold small"><?= formatDate($claim['claim_date']) ?></div>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted">
                                                <?= $claim['resolution_date'] ? 'Resolved On' : 'Status' ?>
                                            </small>
                                            <div class="fw-bold small">
                                                <?= $claim['resolution_date'] ? formatDate($claim['resolution_date']) : ucfirst($claim['status']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <?php if ($claim['admin_remarks']): ?>
                                    <div class="admin-remarks mt-3">
                                        <small class="text-muted"><strong>Admin Notes:</strong></small>
                                        <p class="small text-muted mb-0">
                                            <?= nl2br(htmlspecialchars($claim['admin_remarks'])) ?>
                                        </p>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="card-footer bg-transparent">
                                <div class="d-grid gap-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="viewClaim(<?= $claim['id'] ?>)">
                                        <i class="fas fa-eye me-1"></i>View Details
                                    </button>
                                    
                                    <?php if ($claim['proof_files']): ?>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="viewProofFiles('<?= htmlspecialchars($claim['proof_files']) ?>')">
                                            <i class="fas fa-paperclip me-1"></i>View Attachments
                                        </button>
                                    <?php endif; ?>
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
                        <nav aria-label="Claims pagination">
                            <ul class="pagination justify-content-center">
                                <?php if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>">
                                            <i class="fas fa-chevron-left"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>">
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

    <!-- New Claim Modal -->
    <div class="modal fade" id="newClaimModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2"></i>File New Warranty Claim
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="newClaimForm" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="product_id" class="form-label">Select Product *</label>
                                <select class="form-select" id="product_id" name="product_id" required>
                                    <option value="">Choose a product...</option>
                                    <?php foreach ($products_for_claim as $product): ?>
                                        <option value="<?= $product['id'] ?>">
                                            <?= htmlspecialchars($product['product_name']) ?> - 
                                            <?= htmlspecialchars($product['model']) ?> 
                                            (<?= htmlspecialchars($product['brand_name'] ?? 'Unknown') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="col-12">
                                <label for="issue_description" class="form-label">Issue Description *</label>
                                <textarea class="form-control" id="issue_description" name="issue_description" 
                                          rows="4" placeholder="Describe the issue you're experiencing with the product..." required></textarea>
                            </div>
                            
                            <div class="col-12">
                                <label for="proof_files" class="form-label">Upload Proof/Evidence</label>
                                <div class="file-upload-area" id="claimFileUploadArea">
                                    <input type="file" class="d-none" id="proof_files" name="proof_files[]" 
                                           accept=".jpg,.jpeg,.png,.pdf" multiple>
                                    <div class="text-center">
                                        <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                                        <p class="mb-1">Click to upload or drag and drop</p>
                                        <small class="text-muted">JPG, PNG, PDF (Max 5MB each, up to 5 files)</small>
                                    </div>
                                    <div class="file-preview mt-2"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-paper-plane me-2"></i>Submit Claim
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Claim Details Modal -->
    <div class="modal fade" id="claimModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Claim Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="claimModalBody">
                    <!-- Claim details will be loaded here -->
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
            <a class="nav-link active" href="warranty-claims.php">
                <i class="fas fa-file-invoice"></i>
                <span>Claims</span>
            </a>
            <a class="nav-link" href="products.php">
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
        // Initialize file upload for claims
        initFileUpload();
        
        // Submit new claim
        document.getElementById('newClaimForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('button[type="submit"]');
            const originalText = submitBtn.innerHTML;
            
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Submitting...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('../api/submit-claim.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    WarrantyHub.showNotification('Claim submitted successfully!', 'success');
                    bootstrap.Modal.getInstance(document.getElementById('newClaimModal')).hide();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    WarrantyHub.showNotification(result.message || 'Failed to submit claim', 'error');
                }
            } catch (error) {
                WarrantyHub.showNotification('Error submitting claim', 'error');
            } finally {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }
        });
        
        // View claim details
        function viewClaim(claimId) {
            fetch(`../api/claim-details.php?id=${claimId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('claimModalBody').innerHTML = data.html;
                        new bootstrap.Modal(document.getElementById('claimModal')).show();
                    } else {
                        WarrantyHub.showNotification('Failed to load claim details', 'error');
                    }
                })
                .catch(error => {
                    WarrantyHub.showNotification('Error loading claim details', 'error');
                });
        }
        
        // View proof files
        function viewProofFiles(files) {
            try {
                const fileList = JSON.parse(files);
                let html = '<div class="row g-2">';
                
                fileList.forEach(file => {
                    const isImage = /\.(jpg|jpeg|png|gif)$/i.test(file);
                    html += `<div class="col-md-6">`;
                    
                    if (isImage) {
                        html += `<img src="../uploads/claims/${file}" class="img-fluid rounded" alt="Proof">`;
                    } else {
                        html += `<a href="../uploads/claims/${file}" target="_blank" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-file-pdf me-2"></i>${file}
                                </a>`;
                    }
                    
                    html += `</div>`;
                });
                
                html += '</div>';
                
                document.getElementById('claimModalBody').innerHTML = html;
                new bootstrap.Modal(document.getElementById('claimModal')).show();
            } catch (error) {
                WarrantyHub.showNotification('Error viewing attachments', 'error');
            }
        }
    </script>
</body>
</html>
