<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to view product details']);
    exit();
}

$product_id = (int)($_GET['id'] ?? 0);

if (empty($product_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit();
}

try {
    // Get product details
    $stmt = $pdo->prepare("SELECT p.*, b.name as brand_name, c.name as category_name FROM products p LEFT JOIN brands b ON p.brand_id = b.id LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ? AND p.user_id = ?");
    $stmt->execute([$product_id, $_SESSION['user_id']]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit();
    }
    
    // Get related claims
    $claims_stmt = $pdo->prepare("SELECT * FROM warranty_claims WHERE product_id = ? ORDER BY created_at DESC LIMIT 5");
    $claims_stmt->execute([$product_id]);
    $claims = $claims_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generate HTML for modal
    $warranty_active = isWarrantyActive($product['warranty_expiry']);
    $days_left = getDaysUntilExpiry($product['warranty_expiry']);
    
    $html = '
    <div class="row">
        <div class="col-md-6">
            <div class="product-details">
                <div class="product-icon-large text-center mb-3">
                    <div class="product-icon-bg">
                        <i class="fas fa-box fa-3x text-primary"></i>
                    </div>
                </div>
                
                <h4 class="text-center mb-4">' . htmlspecialchars($product['product_name']) . '</h4>
                
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Brand:</strong></td>
                        <td>' . htmlspecialchars($product['brand_name'] ?? 'N/A') . '</td>
                    </tr>
                    <tr>
                        <td><strong>Category:</strong></td>
                        <td>' . htmlspecialchars($product['category_name'] ?? 'N/A') . '</td>
                    </tr>
                    <tr>
                        <td><strong>Model:</strong></td>
                        <td>' . htmlspecialchars($product['model']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Serial Number:</strong></td>
                        <td><code>' . htmlspecialchars($product['serial_number']) . '</code></td>
                    </tr>';
    
    if ($product['imei']) {
        $html .= '
                    <tr>
                        <td><strong>IMEI:</strong></td>
                        <td><code>' . htmlspecialchars($product['imei']) . '</code></td>
                    </tr>';
    }
    
    $html .= '
                    <tr>
                        <td><strong>Retailer:</strong></td>
                        <td>' . htmlspecialchars($product['retailer']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Purchase Date:</strong></td>
                        <td>' . formatDate($product['purchase_date']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Warranty Duration:</strong></td>
                        <td>' . $product['warranty_duration_months'] . ' months</td>
                    </tr>
                    <tr>
                        <td><strong>Warranty Expiry:</strong></td>
                        <td class="' . ($warranty_active ? 'text-success' : 'text-danger') . '">' . formatDate($product['warranty_expiry']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td>' . getWarrantyStatusBadge($product['status']) . '</td>
                    </tr>
                </table>';
    
    if ($product['status'] === 'approved' && $warranty_active) {
        $html .= '
                <div class="warranty-progress mt-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted">Warranty Progress</small>
                        <small class="text-muted">' . $days_left . ' days remaining</small>
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-success" style="width: ' . min(100, max(0, (365 - $days_left) / 365 * 100)) . '%"></div>
                    </div>
                </div>';
    }
    
    $html .= '
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="claims-history">
                <h6 class="mb-3">
                    <i class="fas fa-file-invoice me-2"></i>Recent Claims
                </h6>';
    
    if (empty($claims)) {
        $html .= '
                <div class="text-center text-muted py-3">
                    <i class="fas fa-file-invoice fa-2x mb-2"></i>
                    <p>No claims filed for this product</p>
                </div>';
    } else {
        foreach ($claims as $claim) {
            $html .= '
                <div class="claim-item mb-3 p-3 border rounded">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>#' . htmlspecialchars($claim['claim_number']) . '</strong>
                        ' . getClaimStatusBadge($claim['status']) . '
                    </div>
                    <p class="mb-1 small">' . htmlspecialchars(substr($claim['issue_description'], 0, 100)) . '...</p>
                    <small class="text-muted">Filed on ' . formatDate($claim['claim_date']) . '</small>
                </div>';
        }
    }
    
    $html .= '
            </div>
        </div>
    </div>';
    
    if ($product['invoice_file']) {
        $html .= '
    <div class="row mt-4">
        <div class="col-12">
            <div class="text-center">
                <a href="../uploads/invoices/' . htmlspecialchars($product['invoice_file']) . '" target="_blank" class="btn btn-outline-primary">
                    <i class="fas fa-file-pdf me-2"></i>View Invoice
                </a>
            </div>
        </div>
    </div>';
    }
    
    echo json_encode(['success' => true, 'html' => $html]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
?>
