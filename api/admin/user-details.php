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

$user_id = (int)($_GET['id'] ?? 0);

if (empty($user_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit();
}

try {
    // Get user details
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit();
    }
    
    // Get user's products
    $products_stmt = $pdo->prepare("SELECT p.*, b.name as brand_name, c.name as category_name FROM products p LEFT JOIN brands b ON p.brand_id = b.id LEFT JOIN categories c ON p.category_id = c.id WHERE p.user_id = ? ORDER BY p.created_at DESC LIMIT 10");
    $products_stmt->execute([$user_id]);
    $products = $products_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get user's claims
    $claims_stmt = $pdo->prepare("SELECT wc.*, p.product_name FROM warranty_claims wc JOIN products p ON wc.product_id = p.id WHERE wc.user_id = ? ORDER BY wc.created_at DESC LIMIT 10");
    $claims_stmt->execute([$user_id]);
    $claims = $claims_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generate HTML for modal
    $html = '
    <div class="row">
        <div class="col-md-6">
            <div class="user-profile">
                <div class="text-center mb-4">
                    <div class="user-avatar-large">
                        <i class="fas fa-user fa-3x"></i>
                    </div>
                    <h4 class="mt-3">' . htmlspecialchars($user['name']) . '</h4>
                    <p class="text-muted">' . htmlspecialchars($user['email']) . '</p>
                </div>
                
                <table class="table table-borderless">
                    <tr>
                        <td><strong>User ID:</strong></td>
                        <td>' . $user['id'] . '</td>
                    </tr>
                    <tr>
                        <td><strong>Mobile:</strong></td>
                        <td>' . htmlspecialchars($user['mobile']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td>' . ($user['is_verified'] ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-warning">Inactive</span>') . '</td>
                    </tr>
                    <tr>
                        <td><strong>Joined:</strong></td>
                        <td>' . formatDate($user['created_at']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Last Updated:</strong></td>
                        <td>' . timeAgo($user['updated_at']) . '</td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="user-activity">
                <h6 class="mb-3">
                    <i class="fas fa-box me-2"></i>Recent Products (' . count($products) . ')
                </h6>';
    
    if (empty($products)) {
        $html .= '<p class="text-muted">No products registered</p>';
    } else {
        foreach ($products as $product) {
            $html .= '
                <div class="activity-item mb-2 p-2 border rounded">
                    <h6 class="mb-1">' . htmlspecialchars($product['product_name']) . '</h6>
                    <small class="text-muted">' . htmlspecialchars($product['brand_name'] ?? 'Unknown') . ' - ' . htmlspecialchars($product['model']) . '</small>
                    <div class="mt-1">
                        <span class="badge bg-' . ($product['status'] === 'approved' ? 'success' : ($product['status'] === 'pending' ? 'warning' : 'danger')) . '">' . ucfirst($product['status']) . '</span>
                    </div>
                </div>';
        }
    }
    
    $html .= '
                <h6 class="mb-3 mt-4">
                    <i class="fas fa-file-invoice me-2"></i>Recent Claims (' . count($claims) . ')
                </h6>';
    
    if (empty($claims)) {
        $html .= '<p class="text-muted">No claims filed</p>';
    } else {
        foreach ($claims as $claim) {
            $html .= '
                <div class="activity-item mb-2 p-2 border rounded">
                    <h6 class="mb-1">#' . htmlspecialchars($claim['claim_number']) . '</h6>
                    <small class="text-muted">' . htmlspecialchars($claim['product_name']) . '</small>
                    <div class="mt-1">
                        <span class="badge bg-' . ($claim['status'] === 'completed' ? 'success' : ($claim['status'] === 'pending' ? 'warning' : 'info')) . '">' . ucfirst($claim['status']) . '</span>
                    </div>
                </div>';
        }
    }
    
    $html .= '
            </div>
        </div>
    </div>';
    
    echo json_encode(['success' => true, 'html' => $html]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
?>
