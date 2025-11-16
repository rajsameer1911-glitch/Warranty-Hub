<?php
session_start();
require_once '../../config/database.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json');

// Check if admin is logged in
if (!isAdminLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Admin access required']);
    exit();
}

$product_id = (int)($_GET['id'] ?? 0);

if (empty($product_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
    exit();
}

try {
    // Get product details
    $stmt = $pdo->prepare("SELECT p.*, u.name as user_name, u.email as user_email, u.mobile as user_mobile, b.name as brand_name, c.name as category_name FROM products p JOIN users u ON p.user_id = u.id LEFT JOIN brands b ON p.brand_id = b.id LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit();
    }
    
    // Get related claims
    $claims_stmt = $pdo->prepare("SELECT * FROM warranty_claims WHERE product_id = ? ORDER BY created_at DESC");
    $claims_stmt->execute([$product_id]);
    $claims = $claims_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generate HTML for modal
    $warranty_active = isWarrantyActive($product['warranty_expiry']);
    
    $html = '
    <div class="row">
        <div class="col-md-6">
            <div class="product-details">
                <div class="text-center mb-4">
                    <div class="product-icon-large">
                        <i class="fas fa-box fa-3x text-primary"></i>
                    </div>
                    <h4 class="mt-3">' . htmlspecialchars($product['product_name']) . '</h4>
                    <p class="text-muted">' . htmlspecialchars($product['brand_name'] ?? 'Unknown Brand') . '</p>
                </div>
                
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Product ID:</strong></td>
                        <td>' . $product['id'] . '</td>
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
                    <tr>
                        <td><strong>Registered:</strong></td>
                        <td>' . formatDate($product['created_at']) . '</td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="user-info mb-4">
                <h6 class="mb-3">
                    <i class="fas fa-user me-2"></i>Owner Information
                </h6>
                <div class="card bg-light">
                    <div class="card-body">
                        <h6>' . htmlspecialchars($product['user_name']) . '</h6>
                        <p class="mb-1">
                            <i class="fas fa-envelope me-1"></i>' . htmlspecialchars($product['user_email']) . '
                        </p>
                        <p class="mb-0">
                            <i class="fas fa-phone me-1"></i>' . htmlspecialchars($product['user_mobile']) . '
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="claims-history">
                <h6 class="mb-3">
                    <i class="fas fa-file-invoice me-2"></i>Claims History (' . count($claims) . ')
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
