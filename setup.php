<?php
// Simple setup script for Warranty Hub
require_once 'config/database.php';
require_once 'includes/functions.php';

$setup_complete = false;
$error = '';
$success = '';

// Check if setup is needed
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users");
    $user_count = $stmt->fetchColumn();
    
    if ($user_count > 0) {
        $setup_complete = true;
    }
} catch (PDOException $e) {
    // Database tables don't exist, need setup
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup'])) {
    try {
        // Read and execute SQL setup file
        $sql = file_get_contents('config/setup.sql');
        
        // Split SQL into individual statements
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        // Create a test user for easy login
        $testPassword = hashPassword('password123');
        $stmt = $pdo->prepare("INSERT INTO users (name, email, mobile, password, is_verified) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute(['Test User', 'test@warrantyhub.com', '9876543210', $testPassword]);
        
        $success = 'Database setup completed successfully! You can now login with:<br>Email: test@warrantyhub.com<br>Password: password123';
        $setup_complete = true;
        
    } catch (PDOException $e) {
        $error = 'Setup failed: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warranty Hub Setup</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow-lg border-0">
                    <div class="card-header text-center py-4 bg-primary text-white">
                        <h3 class="mb-0">
                            <i class="fas fa-shield-alt me-2"></i>Warranty Hub Setup
                        </h3>
                        <p class="mb-0">Initialize your warranty management system</p>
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
                        
                        <?php if (!$setup_complete): ?>
                            <div class="text-center mb-4">
                                <i class="fas fa-database fa-3x text-primary mb-3"></i>
                                <h5>Database Setup Required</h5>
                                <p class="text-muted">Click the button below to set up your database and create sample data.</p>
                            </div>
                            
                            <form method="POST">
                                <button type="submit" name="setup" class="btn btn-primary w-100 py-3">
                                    <i class="fas fa-play me-2"></i>Setup Database & Create Test User
                                </button>
                            </form>
                            
                            <div class="mt-4">
                                <h6>What this setup will do:</h6>
                                <ul class="list-unstyled">
                                    <li><i class="fas fa-check text-success me-2"></i>Create all database tables</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Insert sample data (brands, categories, FAQs)</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Create admin account (admin/password)</li>
                                    <li><i class="fas fa-check text-success me-2"></i>Create test user account for easy login</li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <div class="text-center">
                                <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                <h5>Setup Complete!</h5>
                                <p class="text-muted mb-4">Your Warranty Hub is ready to use.</p>
                                
                                <div class="row g-3">
                                    <div class="col-6">
                                        <a href="pages/login.php" class="btn btn-primary w-100">
                                            <i class="fas fa-sign-in-alt me-2"></i>User Login
                                        </a>
                                    </div>
                                    <div class="col-6">
                                        <a href="admin/login.php" class="btn btn-secondary w-100">
                                            <i class="fas fa-user-shield me-2"></i>Admin Login
                                        </a>
                                    </div>
                                </div>
                                
                                <div class="mt-4">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h6>Test Accounts:</h6>
                                            <div class="row">
                                                <div class="col-6">
                                                    <strong>User Account:</strong><br>
                                                    Email: test@warrantyhub.com<br>
                                                    Password: password123
                                                </div>
                                                <div class="col-6">
                                                    <strong>Admin Account:</strong><br>
                                                    Username: admin<br>
                                                    Password: password
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
