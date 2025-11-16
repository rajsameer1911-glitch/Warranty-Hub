<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to view claim details']);
    exit();
}

$claim_id = (int)($_GET['id'] ?? 0);

if (empty($claim_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid claim ID']);
    exit();
}

try {
    // Get claim details
    $stmt = $pdo->prepare("
        SELECT wc.*, p.product_name, p.model, p.serial_number, p.warranty_expiry, b.name as brand_name 
        FROM warranty_claims wc 
        JOIN products p ON wc.product_id = p.id 
        LEFT JOIN brands b ON p.brand_id = b.id 
        WHERE wc.id = ? AND wc.user_id = ?
    ");
    $stmt->execute([$claim_id, $_SESSION['user_id']]);
    $claim = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$claim) {
        echo json_encode(['success' => false, 'message' => 'Claim not found']);
        exit();
    }
    
    // Generate HTML for modal
    $status_color = match($claim['status']) {
        'pending' => 'warning',
        'approved' => 'info',
        'rejected' => 'danger',
        'completed' => 'success',
        default => 'secondary'
    };
    
    $html = '
    <div class="claim-details">
        <div class="row mb-4">
            <div class="col-md-6">
                <h5>Claim Information</h5>
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Claim Number:</strong></td>
                        <td><code>' . htmlspecialchars($claim['claim_number']) . '</code></td>
                    </tr>
                    <tr>
                        <td><strong>Status:</strong></td>
                        <td>' . getClaimStatusBadge($claim['status']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Filed Date:</strong></td>
                        <td>' . formatDate($claim['claim_date']) . '</td>
                    </tr>';
    
    if ($claim['resolution_date']) {
        $html .= '
                    <tr>
                        <td><strong>Resolution Date:</strong></td>
                        <td>' . formatDate($claim['resolution_date']) . '</td>
                    </tr>';
    }
    
    $html .= '
                </table>
            </div>
            
            <div class="col-md-6">
                <h5>Product Information</h5>
                <table class="table table-borderless">
                    <tr>
                        <td><strong>Product:</strong></td>
                        <td>' . htmlspecialchars($claim['product_name']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Brand:</strong></td>
                        <td>' . htmlspecialchars($claim['brand_name'] ?? 'N/A') . '</td>
                    </tr>
                    <tr>
                        <td><strong>Model:</strong></td>
                        <td>' . htmlspecialchars($claim['model']) . '</td>
                    </tr>
                    <tr>
                        <td><strong>Serial Number:</strong></td>
                        <td><code>' . htmlspecialchars($claim['serial_number']) . '</code></td>
                    </tr>
                    <tr>
                        <td><strong>Warranty Expiry:</strong></td>
                        <td>' . formatDate($claim['warranty_expiry']) . '</td>
                    </tr>
                </table>
            </div>
        </div>
        
        <div class="row mb-4">
            <div class="col-12">
                <h5>Issue Description</h5>
                <div class="p-3 bg-light rounded">
                    ' . nl2br(htmlspecialchars($claim['issue_description'])) . '
                </div>
            </div>
        </div>';
    
    // Show proof files if any
    if ($claim['proof_files']) {
        $files = json_decode($claim['proof_files'], true);
        if ($files && is_array($files)) {
            $html .= '
        <div class="row mb-4">
            <div class="col-12">
                <h5>Attached Files</h5>
                <div class="row g-3">';
            
            foreach ($files as $file) {
                $is_image = preg_match('/\.(jpg|jpeg|png|gif)$/i', $file);
                
                if ($is_image) {
                    $html .= '
                    <div class="col-md-4">
                        <div class="card">
                            <img src="../uploads/claims/' . htmlspecialchars($file) . '" class="card-img-top" alt="Proof" style="height: 200px; object-fit: cover;">
                            <div class="card-body p-2">
                                <small class="text-muted">' . htmlspecialchars($file) . '</small>
                            </div>
                        </div>
                    </div>';
                } else {
                    $html .= '
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-file-pdf fa-3x text-danger mb-2"></i>
                                <p class="card-text small">' . htmlspecialchars($file) . '</p>
                                <a href="../uploads/claims/' . htmlspecialchars($file) . '" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download me-1"></i>Download
                                </a>
                            </div>
                        </div>
                    </div>';
                }
            }
            
            $html .= '
                </div>
            </div>
        </div>';
        }
    }
    
    // Show admin remarks if any
    if ($claim['admin_remarks']) {
        $html .= '
        <div class="row mb-4">
            <div class="col-12">
                <h5>Admin Response</h5>
                <div class="alert alert-' . $status_color . '">
                    <i class="fas fa-user-shield me-2"></i>
                    ' . nl2br(htmlspecialchars($claim['admin_remarks'])) . '
                </div>
            </div>
        </div>';
    }
    
    // Show service report if any
    if ($claim['service_report']) {
        $html .= '
        <div class="row mb-4">
            <div class="col-12">
                <h5>Service Report</h5>
                <div class="alert alert-info">
                    <i class="fas fa-tools me-2"></i>
                    ' . nl2br(htmlspecialchars($claim['service_report'])) . '
                </div>
            </div>
        </div>';
    }
    
    // Claim timeline
    $html .= '
        <div class="row">
            <div class="col-12">
                <h5>Claim Timeline</h5>
                <div class="timeline">
                    <div class="timeline-item active">
                        <div class="timeline-marker bg-primary"></div>
                        <div class="timeline-content">
                            <h6>Claim Filed</h6>
                            <p class="text-muted mb-0">' . formatDate($claim['claim_date']) . '</p>
                        </div>
                    </div>';
    
    if ($claim['status'] !== 'pending') {
        $html .= '
                    <div class="timeline-item active">
                        <div class="timeline-marker bg-' . $status_color . '"></div>
                        <div class="timeline-content">
                            <h6>Status Updated</h6>
                            <p class="text-muted mb-0">Claim ' . ucfirst($claim['status']) . '</p>
                        </div>
                    </div>';
    }
    
    if ($claim['resolution_date']) {
        $html .= '
                    <div class="timeline-item active">
                        <div class="timeline-marker bg-success"></div>
                        <div class="timeline-content">
                            <h6>Resolved</h6>
                            <p class="text-muted mb-0">' . formatDate($claim['resolution_date']) . '</p>
                        </div>
                    </div>';
    }
    
    $html .= '
                </div>
            </div>
        </div>
    </div>';
    
    echo json_encode(['success' => true, 'html' => $html]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
?>
