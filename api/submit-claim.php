<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to submit a claim']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

try {
    $product_id = (int)$_POST['product_id'];
    $issue_description = sanitize($_POST['issue_description']);
    
    // Validation
    if (empty($product_id) || empty($issue_description)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        exit();
    }
    
    // Verify product belongs to user and has active warranty
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND user_id = ? AND status = 'approved' AND warranty_expiry > CURDATE()");
    $stmt->execute([$product_id, $_SESSION['user_id']]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        echo json_encode(['success' => false, 'message' => 'Invalid product or warranty expired']);
        exit();
    }
    
    // Handle file uploads
    $uploaded_files = [];
    if (isset($_FILES['proof_files']) && !empty($_FILES['proof_files']['name'][0])) {
        $upload_dir = '../uploads/claims';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        for ($i = 0; $i < count($_FILES['proof_files']['name']); $i++) {
            if ($_FILES['proof_files']['error'][$i] === UPLOAD_ERR_OK) {
                $file = [
                    'name' => $_FILES['proof_files']['name'][$i],
                    'tmp_name' => $_FILES['proof_files']['tmp_name'][$i],
                    'size' => $_FILES['proof_files']['size'][$i],
                    'error' => $_FILES['proof_files']['error'][$i]
                ];
                
                $upload_result = uploadFile($file, $upload_dir, ['jpg', 'jpeg', 'png', 'pdf']);
                
                if ($upload_result['success']) {
                    $uploaded_files[] = $upload_result['filename'];
                }
            }
        }
    }
    
    // Generate unique claim number
    $claim_number = generateClaimNumber();
    
    // Insert claim
    $stmt = $pdo->prepare("INSERT INTO warranty_claims (user_id, product_id, claim_number, issue_description, proof_files, claim_date) VALUES (?, ?, ?, ?, ?, CURDATE())");
    
    $proof_files_json = !empty($uploaded_files) ? json_encode($uploaded_files) : null;
    
    if ($stmt->execute([$_SESSION['user_id'], $product_id, $claim_number, $issue_description, $proof_files_json])) {
        // Create notification
        createNotification($pdo, $_SESSION['user_id'], 'Claim Submitted', 'Your warranty claim #' . $claim_number . ' has been submitted successfully.');
        
        echo json_encode([
            'success' => true, 
            'message' => 'Claim submitted successfully!',
            'claim_number' => $claim_number
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit claim. Please try again.']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
?>
