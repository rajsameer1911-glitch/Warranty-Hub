<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['redirect_after_login'] = 'dashboard.php';
    redirect('login.php');
}

$user = getUserById($pdo, $_SESSION['user_id']);

// Get dashboard statistics
$stats = [];

// Total products
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM products WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total_products'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Active warranties
$stmt = $pdo->prepare("SELECT COUNT(*) as active FROM products WHERE user_id = ? AND status = 'approved' AND warranty_expiry > CURDATE()");
$stmt->execute([$_SESSION['user_id']]);
$stats['active_warranties'] = $stmt->fetch(PDO::FETCH_ASSOC)['active'];

// Total claims
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM warranty_claims WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$stats['total_claims'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Expiring soon (within 30 days)
$stmt = $pdo->prepare("SELECT COUNT(*) as expiring FROM products WHERE user_id = ? AND status = 'approved' AND warranty_expiry BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)");
$stmt->execute([$_SESSION['user_id']]);
$stats['expiring_soon'] = $stmt->fetch(PDO::FETCH_ASSOC)['expiring'];

// Recent products
$stmt = $pdo->prepare("SELECT p.*, b.name as brand_name FROM products p LEFT JOIN brands b ON p.brand_id = b.id WHERE p.user_id = ? ORDER BY p.created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recent_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent claims
$stmt = $pdo->prepare("SELECT wc.*, p.product_name FROM warranty_claims wc JOIN products p ON wc.product_id = p.id WHERE wc.user_id = ? ORDER BY wc.created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recent_claims = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate trends (mock data for demo)
$trends = [
    'products' => '+12%',
    'warranties' => '+8%', 
    'claims' => '-5%',
    'expiring' => '+15%'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Dashboard - Warranty Hub</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Premium Dashboard CSS -->
    <link href="../assets/css/premium-dashboard.css" rel="stylesheet">
</head>
<body>
    <!-- Premium Navbar -->
    <nav class="premium-navbar">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between w-100">
                <!-- Mobile Menu Toggle -->
                <button class="mobile-nav-toggle" onclick="toggleMobileNav()">
                    <i class="fas fa-bars"></i>
                </button>
                
                <!-- Logo -->
                <a href="#" class="navbar-brand">
                    <i class="fas fa-shield-alt"></i>
                    Warranty Hub
                </a>
                
                <!-- Navigation Links -->
                <div class="navbar-nav d-none d-lg-flex">
                    <a href="premium-dashboard.php" class="nav-link active">
                        <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                    </a>
                    <a href="register-product.php" class="nav-link">
                        <i class="fas fa-plus me-1"></i>Register Product
                    </a>
                    <a href="products.php" class="nav-link">
                        <i class="fas fa-box me-1"></i>My Products
                    </a>
                    <a href="warranty-claims.php" class="nav-link">
                        <i class="fas fa-file-invoice me-1"></i>Claims
                    </a>
                </div>
                
                <!-- User Section -->
                <div class="navbar-user">
                    <button class="notification-btn">
                        <i class="fas fa-bell"></i>
                        <span class="notification-badge"></span>
                    </button>
                    
                    <div class="user-dropdown" data-bs-toggle="dropdown">
                        <div class="user-avatar">
                            <?= strtoupper(substr($user['name'], 0, 1)) ?>
                        </div>
                        <div class="user-info d-none d-md-block">
                            <p class="user-name"><?= htmlspecialchars($user['name']) ?></p>
                            <p class="user-role">Premium User</p>
                        </div>
                        <i class="fas fa-chevron-down ms-2"></i>
                    </div>
                    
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

    <!-- Mobile Navigation -->
    <div class="mobile-nav-overlay" onclick="closeMobileNav()"></div>
    <div class="mobile-nav" id="mobileNav">
        <div class="mobile-nav-header">
            <a href="#" class="navbar-brand" style="color: var(--text-primary);">
                <i class="fas fa-shield-alt"></i>
                Warranty Hub
            </a>
            <button class="mobile-nav-close" onclick="closeMobileNav()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <ul class="mobile-nav-links">
            <li>
                <a href="premium-dashboard.php" class="active">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
            </li>
            <li>
                <a href="register-product.php">
                    <i class="fas fa-plus"></i>
                    Register Product
                </a>
            </li>
            <li>
                <a href="products.php">
                    <i class="fas fa-box"></i>
                    My Products
                </a>
            </li>
            <li>
                <a href="warranty-claims.php">
                    <i class="fas fa-file-invoice"></i>
                    Claims
                </a>
            </li>
            <li>
                <a href="profile.php">
                    <i class="fas fa-user"></i>
                    Profile
                </a>
            </li>
            <li>
                <a href="settings.php">
                    <i class="fas fa-cog"></i>
                    Settings
                </a>
            </li>
            <li>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Hero Section -->
        <div class="hero-section">
            <div class="hero-content">
                <h1 class="hero-title">Welcome back, <?= htmlspecialchars($user['name']) ?>!</h1>
                <p class="hero-subtitle">Here's what's happening with your warranties today.</p>
            </div>
            <div class="hero-illustration">
                <i class="fas fa-chart-line"></i>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <!-- Total Products -->
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon primary">
                        <i class="fas fa-box"></i>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i>
                        <?= $trends['products'] ?>
                    </div>
                </div>
                <div class="stat-number" data-count="<?= $stats['total_products'] ?>">0</div>
                <p class="stat-label">Total Products</p>
                <p class="stat-description">Products registered in your account</p>
            </div>

            <!-- Active Warranties -->
            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon success">
                        <i class="fas fa-shield-check"></i>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i>
                        <?= $trends['warranties'] ?>
                    </div>
                </div>
                <div class="stat-number" data-count="<?= $stats['active_warranties'] ?>">0</div>
                <p class="stat-label">Active Warranties</p>
                <p class="stat-description">Currently valid warranty coverage</p>
            </div>

            <!-- Total Claims -->
            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon warning">
                        <i class="fas fa-file-invoice"></i>
                    </div>
                    <div class="stat-trend down">
                        <i class="fas fa-arrow-down"></i>
                        <?= $trends['claims'] ?>
                    </div>
                </div>
                <div class="stat-number" data-count="<?= $stats['total_claims'] ?>">0</div>
                <p class="stat-label">Total Claims</p>
                <p class="stat-description">Warranty claims submitted</p>
            </div>

            <!-- Expiring Soon -->
            <div class="stat-card danger">
                <div class="stat-header">
                    <div class="stat-icon danger">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <div class="stat-trend up">
                        <i class="fas fa-arrow-up"></i>
                        <?= $trends['expiring'] ?>
                    </div>
                </div>
                <div class="stat-number" data-count="<?= $stats['expiring_soon'] ?>">0</div>
                <p class="stat-label">Expiring Soon</p>
                <p class="stat-description">Warranties expiring within 30 days</p>
            </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Recent Products Table -->
            <div class="premium-table-container">
                <div class="table-header">
                    <h3 class="table-title">Recent Products</h3>
                    <div class="table-actions">
                        <a href="products.php" class="btn btn-outline-light btn-sm">
                            <i class="fas fa-eye me-1"></i>View All
                        </a>
                    </div>
                </div>
                
                <?php if (empty($recent_products)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-box-open fa-3x text-white-50 mb-3"></i>
                        <h5 class="text-white">No Products Yet</h5>
                        <p class="text-white-50">Start by registering your first product</p>
                        <a href="register-product.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Register Product
                        </a>
                    </div>
                <?php else: ?>
                    <table class="premium-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Brand</th>
                                <th>Status</th>
                                <th>Warranty</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_products as $product): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="product-icon me-3">
                                                <i class="fas fa-box text-primary"></i>
                                            </div>
                                            <div>
                                                <div class="fw-semibold"><?= htmlspecialchars($product['product_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($product['serial_number']) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($product['brand_name'] ?? 'Unknown') ?></td>
                                    <td>
                                        <?php
                                        $status = $product['status'];
                                        $badge_class = 'pending';
                                        if ($status === 'approved') $badge_class = 'active';
                                        elseif ($status === 'rejected') $badge_class = 'expired';
                                        ?>
                                        <span class="status-badge <?= $badge_class ?>">
                                            <i class="fas fa-circle"></i>
                                            <?= ucfirst($status) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($product['warranty_expiry']): ?>
                                            <?= formatDate($product['warranty_expiry']) ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not set</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="product-details.php?id=<?= $product['id'] ?>" class="btn btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="edit-product.php?id=<?= $product['id'] ?>" class="btn btn-outline-secondary">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Recent Claims -->
            <div class="recent-claims">
                <h3 class="section-title">Recent Claims</h3>
                
                <?php if (empty($recent_claims)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-file-invoice fa-2x text-white-50 mb-3"></i>
                        <h6 class="text-white">No Claims Yet</h6>
                        <p class="text-white-50 small">Your warranty claims will appear here</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($recent_claims as $claim): ?>
                        <div class="claim-card <?= strtolower($claim['status']) ?>">
                            <div class="claim-header">
                                <h6 class="claim-title"><?= htmlspecialchars($claim['product_name']) ?></h6>
                                <span class="claim-date"><?= timeAgo($claim['created_at']) ?></span>
                            </div>
                            <p class="claim-description"><?= htmlspecialchars($claim['issue_description']) ?></p>
                            <div class="d-flex align-items-center justify-content-between">
                                <span class="status-badge <?= strtolower($claim['status']) ?>">
                                    <?= ucfirst($claim['status']) ?>
                                </span>
                                <a href="claim-details.php?id=<?= $claim['id'] ?>" class="btn btn-sm btn-outline-primary">
                                    View Details
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <div class="text-center mt-3">
                    <a href="warranty-claims.php" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-list me-1"></i>View All Claims
                    </a>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="register-product.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-plus"></i>
                </div>
                <h4 class="action-title">Register Product</h4>
                <p class="action-description">Add a new product to your warranty portfolio</p>
            </a>

            <a href="warranty-claims.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-file-medical"></i>
                </div>
                <h4 class="action-title">File Claim</h4>
                <p class="action-description">Submit a warranty claim for your products</p>
            </a>

            <a href="products.php" class="action-card">
                <div class="action-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h4 class="action-title">View Products</h4>
                <p class="action-description">Browse and manage all your registered products</p>
            </a>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Premium Dashboard JS -->
    <script src="../assets/js/premium-dashboard.js"></script>
    
    <!-- Counter Animation Script -->
    <script>
        // Animated Counter
        function animateCounter(element, target, duration = 2000) {
            let start = 0;
            const increment = target / (duration / 16);
            
            function updateCounter() {
                start += increment;
                if (start < target) {
                    element.textContent = Math.floor(start);
                    requestAnimationFrame(updateCounter);
                } else {
                    element.textContent = target;
                }
            }
            
            updateCounter();
        }

        // Initialize counters when page loads
        document.addEventListener('DOMContentLoaded', function() {
            const counters = document.querySelectorAll('.stat-number[data-count]');
            
            // Intersection Observer for triggering animations
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const target = parseInt(entry.target.dataset.count);
                        animateCounter(entry.target, target);
                        observer.unobserve(entry.target);
                    }
                });
            });

            counters.forEach(counter => {
                observer.observe(counter);
            });

            // Add loading animation to cards
            const cards = document.querySelectorAll('.stat-card, .premium-table-container, .recent-claims, .action-card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });
        });

        // Mobile menu toggle
        function toggleMobileMenu() {
            const nav = document.querySelector('.navbar-nav');
            nav.classList.toggle('show');
        }

        // Notification click handler
        document.querySelector('.notification-btn').addEventListener('click', function() {
            // Add notification handling logic here
            console.log('Notifications clicked');
        });

        // Add smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Add page transition effects
        window.addEventListener('beforeunload', function() {
            document.body.style.opacity = '0';
            document.body.style.transform = 'translateY(-20px)';
        });

        // Mobile Navigation Functions
        function toggleMobileNav() {
            const nav = document.getElementById('mobileNav');
            const overlay = document.querySelector('.mobile-nav-overlay');
            
            nav.classList.toggle('open');
            overlay.classList.toggle('open');
            
            // Prevent body scroll when menu is open
            document.body.style.overflow = nav.classList.contains('open') ? 'hidden' : '';
        }

        function closeMobileNav() {
            const nav = document.getElementById('mobileNav');
            const overlay = document.querySelector('.mobile-nav-overlay');
            
            nav.classList.remove('open');
            overlay.classList.remove('open');
            document.body.style.overflow = '';
        }

        // Close mobile nav when clicking on a link
        document.querySelectorAll('.mobile-nav-links a').forEach(link => {
            link.addEventListener('click', closeMobileNav);
        });

        // Close mobile nav on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeMobileNav();
            }
        });
    </script>
</body>
</html>
