<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    redirect('login.php');
}

// Handle claim actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $claim_id = (int)$_POST['claim_id'];
        $admin_remarks = isset($_POST['admin_remarks']) ? sanitize($_POST['admin_remarks']) : '';
        
        switch ($_POST['action']) {
            case 'approve':
                $stmt = $pdo->prepare("UPDATE warranty_claims SET status = 'approved', admin_remarks = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$admin_remarks, $claim_id]);
                $success = "Claim approved successfully!";
                break;
                
            case 'reject':
                $stmt = $pdo->prepare("UPDATE warranty_claims SET status = 'rejected', admin_remarks = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$admin_remarks, $claim_id]);
                $success = "Claim rejected successfully!";
                break;
                
            case 'complete':
                $service_report = isset($_POST['service_report']) ? sanitize($_POST['service_report']) : '';
                $stmt = $pdo->prepare("UPDATE warranty_claims SET status = 'completed', admin_remarks = ?, service_report = ?, resolution_date = CURDATE(), updated_at = NOW() WHERE id = ?");
                $stmt->execute([$admin_remarks, $service_report, $claim_id]);
                $success = "Claim marked as completed!";
                break;
                
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM warranty_claims WHERE id = ?");
                $stmt->execute([$claim_id]);
                $success = "Claim deleted successfully!";
                break;
        }
    }
}

// Get claims with pagination and search
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';

$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(wc.claim_number LIKE ? OR p.product_name LIKE ? OR u.name LIKE ? OR wc.issue_description LIKE ?)";
    $search_param = '%' . $search . '%';
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($status)) {
    $where_conditions[] = "wc.status = ?";
    $params[] = $status;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get claims
$sql = "SELECT wc.*, u.name as user_name, u.email as user_email, 
        p.product_name, p.model, p.serial_number, b.name as brand_name
        FROM warranty_claims wc 
        JOIN users u ON wc.user_id = u.id 
        JOIN products p ON wc.product_id = p.id 
        LEFT JOIN brands b ON p.brand_id = b.id 
        $where_clause 
        ORDER BY wc.created_at DESC 
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$claims = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total count
$count_sql = "SELECT COUNT(*) FROM warranty_claims wc JOIN users u ON wc.user_id = u.id JOIN products p ON wc.product_id = p.id $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_claims = $count_stmt->fetchColumn();
$total_pages = ceil($total_claims / $limit);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Claims Management - Admin Panel</title>
    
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
                    <a class="nav-link active" href="claims.php">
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
                                <i class="fas fa-file-invoice me-2"></i>Claims Management
                            </h1>
                            <p class="page-description">Review and process warranty claims</p>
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

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-6">
                                <label for="search" class="form-label">Search Claims</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                                    <input type="text" class="form-control" id="search" name="search" 
                                           value="<?= htmlspecialchars($search) ?>" 
                                           placeholder="Claim number, product, user, or description">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="status" class="form-label">Status</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="">All Status</option>
                                    <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
                                    <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                    <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="fas fa-filter me-1"></i>Filter
                                </button>
                                <a href="claims.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i>Clear
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Claims Grid -->
                <div class="row g-4">
                    <?php foreach ($claims as $claim): ?>
                        <div class="col-lg-6 col-xl-4">
                            <div class="card claim-admin-card h-100">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <div class="claim-number">
                                        <strong>#<?= htmlspecialchars($claim['claim_number']) ?></strong>
                                    </div>
                                    <div class="claim-status">
                                        <?php
                                        $status_class = match($claim['status']) {
                                            'pending' => 'warning',
                                            'approved' => 'info',
                                            'rejected' => 'danger',
                                            'completed' => 'success',
                                            default => 'secondary'
                                        };
                                        ?>
                                        <span class="badge bg-<?= $status_class ?>">
                                            <?= ucfirst($claim['status']) ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="card-body">
                                    <div class="product-info mb-3">
                                        <h6 class="card-title"><?= htmlspecialchars($claim['product_name']) ?></h6>
                                        <p class="text-muted mb-2">
                                            <strong>Brand:</strong> <?= htmlspecialchars($claim['brand_name'] ?? 'N/A') ?><br>
                                            <strong>Model:</strong> <?= htmlspecialchars($claim['model']) ?><br>
                                            <strong>Serial:</strong> <?= htmlspecialchars($claim['serial_number']) ?>
                                        </p>
                                    </div>
                                    
                                    <div class="user-info mb-3">
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar me-2">
                                                <i class="fas fa-user"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0"><?= htmlspecialchars($claim['user_name']) ?></h6>
                                                <small class="text-muted"><?= htmlspecialchars($claim['user_email']) ?></small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="issue-description mb-3">
                                        <strong>Issue:</strong>
                                        <p class="text-muted small">
                                            <?= nl2br(htmlspecialchars(substr($claim['issue_description'], 0, 150))) ?>
                                            <?= strlen($claim['issue_description']) > 150 ? '...' : '' ?>
                                        </p>
                                    </div>
                                    
                                    <div class="claim-dates">
                                        <div class="row text-center">
                                            <div class="col-6">
                                                <small class="text-muted">Filed On</small>
                                                <div class="fw-bold small"><?= formatDate($claim['claim_date']) ?></div>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">
                                                    <?= $claim['resolution_date'] ? 'Resolved' : 'Updated' ?>
                                                </small>
                                                <div class="fw-bold small">
                                                    <?= $claim['resolution_date'] ? formatDate($claim['resolution_date']) : timeAgo($claim['updated_at']) ?>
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
                                        <button type="button" class="btn btn-outline-primary btn-sm" 
                                                onclick="viewClaim(<?= $claim['id'] ?>)">
                                            <i class="fas fa-eye me-1"></i>View Details
                                        </button>
                                        
                                        <?php if ($claim['status'] === 'pending'): ?>
                                            <div class="btn-group" role="group">
                                                <button type="button" class="btn btn-success btn-sm" 
                                                        onclick="processClaim(<?= $claim['id'] ?>, 'approve')">
                                                    <i class="fas fa-check me-1"></i>Approve
                                                </button>
                                                <button type="button" class="btn btn-danger btn-sm" 
                                                        onclick="processClaim(<?= $claim['id'] ?>, 'reject')">
                                                    <i class="fas fa-times me-1"></i>Reject
                                                </button>
                                            </div>
                                        <?php elseif ($claim['status'] === 'approved'): ?>
                                            <button type="button" class="btn btn-info btn-sm" 
                                                    onclick="processClaim(<?= $claim['id'] ?>, 'complete')">
                                                <i class="fas fa-check-double me-1"></i>Mark Complete
                                            </button>
                                        <?php endif; ?>
                                        
                                        <button type="button" class="btn btn-outline-danger btn-sm" 
                                                onclick="deleteClaim(<?= $claim['id'] ?>)">
                                            <i class="fas fa-trash me-1"></i>Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Claims pagination" class="mt-4">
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

    <!-- Process Claim Modal -->
    <div class="modal fade" id="processClaimModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="processClaimTitle">Process Claim</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="processClaimForm" method="POST">
                    <div class="modal-body">
                        <input type="hidden" id="processClaimId" name="claim_id">
                        <input type="hidden" id="processClaimAction" name="action">
                        
                        <div class="mb-3">
                            <label for="admin_remarks" class="form-label">Admin Remarks</label>
                            <textarea class="form-control" id="admin_remarks" name="admin_remarks" 
                                      rows="3" placeholder="Enter your remarks or notes..."></textarea>
                        </div>
                        
                        <div class="mb-3" id="serviceReportDiv" style="display: none;">
                            <label for="service_report" class="form-label">Service Report</label>
                            <textarea class="form-control" id="service_report" name="service_report" 
                                      rows="3" placeholder="Enter service report details..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" id="processClaimBtn">Process</button>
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

        // View claim details
        function viewClaim(claimId) {
            fetch(`../api/admin/claim-details.php?id=${claimId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('claimModalBody').innerHTML = data.html;
                        new bootstrap.Modal(document.getElementById('claimModal')).show();
                    } else {
                        alert('Failed to load claim details');
                    }
                })
                .catch(error => {
                    alert('Error loading claim details');
                });
        }

        // Process claim
        function processClaim(claimId, action) {
            const modal = new bootstrap.Modal(document.getElementById('processClaimModal'));
            const titleMap = {
                'approve': 'Approve Claim',
                'reject': 'Reject Claim',
                'complete': 'Complete Claim'
            };
            
            document.getElementById('processClaimTitle').textContent = titleMap[action];
            document.getElementById('processClaimId').value = claimId;
            document.getElementById('processClaimAction').value = action;
            document.getElementById('processClaimBtn').textContent = titleMap[action];
            
            // Show service report field for complete action
            const serviceReportDiv = document.getElementById('serviceReportDiv');
            if (action === 'complete') {
                serviceReportDiv.style.display = 'block';
            } else {
                serviceReportDiv.style.display = 'none';
            }
            
            modal.show();
        }

        // Delete claim
        function deleteClaim(claimId) {
            if (confirm('Delete this claim? This action cannot be undone!')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="claim_id" value="${claimId}">
                    <input type="hidden" name="action" value="delete">
                `;
                document.body.appendChild(form);
                form.submit();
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
</body>
</html>
