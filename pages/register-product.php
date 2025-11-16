<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'register-product.php';
    redirect('login.php');
}

$error = '';
$success = '';

// Get brands and categories for dropdowns
$brands = $pdo->query("SELECT * FROM brands ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_name = sanitize($_POST['product_name']);
    $brand_id = (int)$_POST['brand_id'];
    $category_id = (int)$_POST['category_id'];
    $model = sanitize($_POST['model']);
    $serial_number = sanitize($_POST['serial_number']);
    $imei = sanitize($_POST['imei']);
    $purchase_date = $_POST['purchase_date'];
    $retailer = sanitize($_POST['retailer']);
    $warranty_duration = (int)$_POST['warranty_duration'];
    
    // Validation
    if (empty($product_name) || empty($model) || empty($serial_number) || empty($purchase_date) || empty($retailer)) {
        $error = 'Please fill in all required fields.';
    } elseif (strtotime($purchase_date) > time()) {
        $error = 'Purchase date cannot be in the future.';
    } elseif ($warranty_duration < 1 || $warranty_duration > 120) {
        $error = 'Warranty duration must be between 1 and 120 months.';
    } else {
        // Check if serial number already exists for this brand
        $stmt = $pdo->prepare("SELECT id FROM products WHERE serial_number = ? AND brand_id = ?");
        $stmt->execute([$serial_number, $brand_id]);
        
        if ($stmt->fetch()) {
            $error = 'A product with this serial number is already registered for this brand.';
        } else {
            // Handle file upload
            $invoice_file = null;
            if (isset($_FILES['invoice']) && $_FILES['invoice']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../uploads/invoices';
                $upload_result = uploadFile($_FILES['invoice'], $upload_dir, ['jpg', 'jpeg', 'png', 'pdf']);
                
                if ($upload_result['success']) {
                    $invoice_file = $upload_result['filename'];
                } else {
                    $error = $upload_result['message'];
                }
            }
            
            if (!$error) {
                // Calculate warranty expiry
                $warranty_expiry = calculateWarrantyExpiry($purchase_date, $warranty_duration);
                
                // Insert product
                $stmt = $pdo->prepare("INSERT INTO products (user_id, product_name, brand_id, category_id, model, serial_number, imei, purchase_date, retailer, invoice_file, warranty_duration_months, warranty_expiry) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                if ($stmt->execute([$_SESSION['user_id'], $product_name, $brand_id ?: null, $category_id ?: null, $model, $serial_number, $imei, $purchase_date, $retailer, $invoice_file, $warranty_duration, $warranty_expiry])) {
                    // Create notification
                    createNotification($pdo, $_SESSION['user_id'], 'Product Registered', 'Your product "' . $product_name . '" has been registered and is pending approval.');
                    
                    $success = 'Product registered successfully! It will be reviewed and approved within 1-2 business days.';
                    
                    // Clear form data
                    $_POST = [];
                } else {
                    $error = 'Failed to register product. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Product - Warranty Hub</title>
    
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
                        <a class="nav-link active" href="register-product.php">
                            <i class="fas fa-plus me-1"></i>Register Product
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">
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

    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow">
                    <div class="card-header text-center">
                        <h3 class="mb-0">
                            <i class="fas fa-plus-circle me-2"></i>Register New Product
                        </h3>
                        <p class="text-muted mb-0">Add your product to start warranty tracking</p>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle me-2"></i><?= $success ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                            <div class="row">
                                <!-- Product Information -->
                                <div class="col-md-6">
                                    <h5 class="mb-3"><i class="fas fa-info-circle me-2"></i>Product Information</h5>
                                    
                                    <div class="mb-3">
                                        <label for="product_name" class="form-label">Product Name *</label>
                                        <input type="text" class="form-control" id="product_name" name="product_name" 
                                               value="<?= htmlspecialchars($_POST['product_name'] ?? '') ?>" 
                                               placeholder="e.g., iPhone 14 Pro" required>
                                        <div class="invalid-feedback">Please enter the product name.</div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="brand_id" class="form-label">Brand</label>
                                                <select class="form-select" id="brand_id" name="brand_id">
                                                    <option value="">Select Brand</option>
                                                    <?php foreach ($brands as $brand): ?>
                                                        <option value="<?= $brand['id'] ?>" 
                                                                <?= (isset($_POST['brand_id']) && $_POST['brand_id'] == $brand['id']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($brand['name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label for="category_id" class="form-label">Category</label>
                                                <select class="form-select" id="category_id" name="category_id">
                                                    <option value="">Select Category</option>
                                                    <?php foreach ($categories as $category): ?>
                                                        <option value="<?= $category['id'] ?>" 
                                                                <?= (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($category['name']) ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="model" class="form-label">Model *</label>
                                        <input type="text" class="form-control" id="model" name="model" 
                                               value="<?= htmlspecialchars($_POST['model'] ?? '') ?>" 
                                               placeholder="e.g., A2894" required>
                                        <div class="invalid-feedback">Please enter the model number.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="serial_number" class="form-label">Serial Number *</label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="serial_number" name="serial_number" 
                                                   value="<?= htmlspecialchars($_POST['serial_number'] ?? '') ?>" 
                                                   placeholder="Enter or scan serial number" required>
                                            <button class="btn btn-outline-secondary" type="button" id="scanBarcode">
                                                <i class="fas fa-qrcode"></i>
                                            </button>
                                        </div>
                                        <div class="invalid-feedback">Please enter the serial number.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="imei" class="form-label">IMEI (for mobile devices)</label>
                                        <input type="text" class="form-control" id="imei" name="imei" 
                                               value="<?= htmlspecialchars($_POST['imei'] ?? '') ?>" 
                                               placeholder="15-digit IMEI number" maxlength="15">
                                    </div>
                                </div>
                                
                                <!-- Purchase Information -->
                                <div class="col-md-6">
                                    <h5 class="mb-3"><i class="fas fa-shopping-cart me-2"></i>Purchase Information</h5>
                                    
                                    <div class="mb-3">
                                        <label for="purchase_date" class="form-label">Purchase Date *</label>
                                        <input type="date" class="form-control" id="purchase_date" name="purchase_date" 
                                               value="<?= $_POST['purchase_date'] ?? '' ?>" 
                                               max="<?= date('Y-m-d') ?>" required>
                                        <div class="invalid-feedback">Please enter the purchase date.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="retailer" class="form-label">Retailer/Store *</label>
                                        <input type="text" class="form-control" id="retailer" name="retailer" 
                                               value="<?= htmlspecialchars($_POST['retailer'] ?? '') ?>" 
                                               placeholder="e.g., Amazon, Best Buy" required>
                                        <div class="invalid-feedback">Please enter the retailer name.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="warranty_duration" class="form-label">Warranty Duration (months) *</label>
                                        <select class="form-select" id="warranty_duration" name="warranty_duration" required>
                                            <option value="">Select Duration</option>
                                            <option value="6" <?= (isset($_POST['warranty_duration']) && $_POST['warranty_duration'] == '6') ? 'selected' : '' ?>>6 months</option>
                                            <option value="12" <?= (isset($_POST['warranty_duration']) && $_POST['warranty_duration'] == '12') ? 'selected' : '' ?>>1 year</option>
                                            <option value="24" <?= (isset($_POST['warranty_duration']) && $_POST['warranty_duration'] == '24') ? 'selected' : '' ?>>2 years</option>
                                            <option value="36" <?= (isset($_POST['warranty_duration']) && $_POST['warranty_duration'] == '36') ? 'selected' : '' ?>>3 years</option>
                                            <option value="60" <?= (isset($_POST['warranty_duration']) && $_POST['warranty_duration'] == '60') ? 'selected' : '' ?>>5 years</option>
                                        </select>
                                        <div class="invalid-feedback">Please select warranty duration.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="invoice" class="form-label">Upload Invoice/Receipt</label>
                                        <div class="file-upload-area" id="fileUploadArea">
                                            <input type="file" class="d-none" id="invoice" name="invoice" 
                                                   accept=".jpg,.jpeg,.png,.pdf">
                                            <div class="text-center">
                                                <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                                                <p class="mb-1">Click to upload or drag and drop</p>
                                                <small class="text-muted">JPG, PNG, PDF (Max 5MB)</small>
                                            </div>
                                            <div class="file-preview mt-2"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <hr class="my-4">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="alert alert-info">
                                        <i class="fas fa-info-circle me-2"></i>
                                        <strong>Note:</strong> Your product registration will be reviewed by our team within 1-2 business days.
                                    </div>
                                </div>
                                <div class="col-md-6 text-md-end">
                                    <button type="button" class="btn btn-secondary me-2" onclick="history.back()">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </button>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Register Product
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- QR Scanner Modal -->
    <div class="modal fade" id="scannerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Scan Barcode/QR Code</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="scanner" style="width: 100%; height: 300px;"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="stopScan">Close</button>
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
            <a class="nav-link active" href="register-product.php">
                <i class="fas fa-plus"></i>
                <span>Register</span>
            </a>
            <a class="nav-link" href="warranty-claims.php">
                <i class="fas fa-file-invoice"></i>
                <span>Claims</span>
            </a>
            <a class="nav-link" href="profile.php">
                <i class="fas fa-user"></i>
                <span>Profile</span>
            </a>
        </nav>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- QuaggaJS for barcode scanning -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/quagga/0.12.1/quagga.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
    
    <script>
        // Initialize barcode scanner
        document.getElementById('scanBarcode').addEventListener('click', function() {
            const modal = new bootstrap.Modal(document.getElementById('scannerModal'));
            modal.show();
            
            // Initialize QuaggaJS when modal is shown
            document.getElementById('scannerModal').addEventListener('shown.bs.modal', function() {
                Quagga.init({
                    inputStream: {
                        name: "Live",
                        type: "LiveStream",
                        target: document.querySelector('#scanner'),
                        constraints: {
                            width: 480,
                            height: 320,
                            facingMode: "environment"
                        }
                    },
                    decoder: {
                        readers: [
                            "code_128_reader",
                            "ean_reader",
                            "ean_8_reader",
                            "code_39_reader",
                            "code_39_vin_reader",
                            "codabar_reader",
                            "upc_reader",
                            "upc_e_reader"
                        ]
                    }
                }, function(err) {
                    if (err) {
                        console.log(err);
                        WarrantyHub.showNotification('Camera access denied or not available', 'error');
                        return;
                    }
                    Quagga.start();
                });
                
                // Handle barcode detection
                Quagga.onDetected(function(data) {
                    const code = data.codeResult.code;
                    document.getElementById('serial_number').value = code;
                    Quagga.stop();
                    modal.hide();
                    WarrantyHub.showNotification('Barcode scanned successfully!', 'success');
                });
            });
            
            // Stop scanner when modal is hidden
            document.getElementById('scannerModal').addEventListener('hidden.bs.modal', function() {
                Quagga.stop();
            });
        });
        
        // Auto-populate warranty duration based on brand selection
        document.getElementById('brand_id').addEventListener('change', function() {
            const brandId = this.value;
            if (brandId) {
                // You can add AJAX call here to get brand-specific warranty duration
                // For now, we'll use default values
                const warrantySelect = document.getElementById('warranty_duration');
                if (!warrantySelect.value) {
                    warrantySelect.value = '12'; // Default to 1 year
                }
            }
        });
        
        // IMEI validation for mobile devices
        document.getElementById('imei').addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').substring(0, 15);
        });
        
        // Calculate warranty expiry date preview
        function updateWarrantyPreview() {
            const purchaseDate = document.getElementById('purchase_date').value;
            const duration = document.getElementById('warranty_duration').value;
            
            if (purchaseDate && duration) {
                const purchase = new Date(purchaseDate);
                const expiry = new Date(purchase.setMonth(purchase.getMonth() + parseInt(duration)));
                
                const previewElement = document.getElementById('warrantyPreview');
                if (previewElement) {
                    previewElement.textContent = 'Warranty expires on: ' + expiry.toLocaleDateString();
                }
            }
        }
        
        document.getElementById('purchase_date').addEventListener('change', updateWarrantyPreview);
        document.getElementById('warranty_duration').addEventListener('change', updateWarrantyPreview);
    </script>
</body>
</html>
