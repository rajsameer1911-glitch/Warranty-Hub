<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Warranty Hub - Manage Your Product Warranties</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="#">
                <i class="fas fa-shield-alt me-2"></i>Warranty Hub
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#features">Features</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#faq">FAQ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#contact">Contact</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-shield me-1"></i>Admin
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../admin/portal.php">
                                <i class="fas fa-shield-alt me-2"></i>Admin Portal
                            </a></li>
                            <li><a class="dropdown-item" href="../admin/login.php">
                                <i class="fas fa-sign-in-alt me-2"></i>Admin Login
                            </a></li>
                            <li><a class="dropdown-item" href="../admin/signup.php">
                                <i class="fas fa-user-plus me-2"></i>Create Admin Account
                            </a></li>
                        </ul>
                    </li>
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">Dashboard</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-outline-light ms-2" href="register.php">Sign Up</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero-section">
        <!-- Animated Background Elements -->
        <div class="hero-bg-elements">
            <div class="floating-element element-1"><i class="fas fa-shield-alt"></i></div>
            <div class="floating-element element-2"><i class="fas fa-mobile-alt"></i></div>
            <div class="floating-element element-3"><i class="fas fa-laptop"></i></div>
            <div class="floating-element element-4"><i class="fas fa-tv"></i></div>
            <div class="floating-element element-5"><i class="fas fa-car"></i></div>
            <div class="floating-element element-6"><i class="fas fa-home"></i></div>
        </div>
        
        <div class="container">
            <div class="row align-items-center min-vh-100">
                <div class="col-lg-6">
                    <div class="hero-content fade-in">
                        <div class="hero-badge mb-3">
                            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill">
                                <i class="fas fa-star me-2"></i>Trusted by 10,000+ Users
                            </span>
                        </div>
                        <h1 class="display-3 fw-bold text-white mb-4 typing-effect">
                            Never Lose Track of Your <span class="text-warning gradient-text">Warranties</span> Again
                        </h1>
                        <p class="lead text-white-75 mb-4 slide-up">
                            🛡️ Secure, organize, and manage all your product warranties in one place.<br>
                            ⏰ Get timely reminders and file claims effortlessly.<br>
                            📱 Access anywhere, anytime with our mobile-friendly platform.
                        </p>
                        
                        <!-- Feature Highlights -->
                        <div class="hero-features mb-4">
                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="feature-highlight">
                                        <i class="fas fa-qrcode text-warning"></i>
                                        <span>QR Scanner</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="feature-highlight">
                                        <i class="fas fa-bell text-warning"></i>
                                        <span>Smart Alerts</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="feature-highlight">
                                        <i class="fas fa-cloud text-warning"></i>
                                        <span>Cloud Storage</span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="feature-highlight">
                                        <i class="fas fa-headset text-warning"></i>
                                        <span>24/7 Support</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="hero-buttons">
                            <?php if (isLoggedIn()): ?>
                                <a href="register-product.php" class="btn btn-warning btn-lg me-3 pulse-btn">
                                    <i class="fas fa-plus me-2"></i>Register Product
                                </a>
                                <a href="dashboard.php" class="btn btn-outline-light btn-lg">
                                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                                </a>
                            <?php else: ?>
                                <a href="register.php" class="btn btn-warning btn-lg me-3 pulse-btn">
                                    <i class="fas fa-user-plus me-2"></i>Get Started Free
                                </a>
                                <a href="login.php" class="btn btn-outline-light btn-lg">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login
                                </a>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Trust Indicators -->
                        <div class="trust-indicators mt-4">
                            <small class="text-white-50">
                                <i class="fas fa-check-circle text-success me-1"></i>Free Forever
                                <i class="fas fa-check-circle text-success me-1 ms-3"></i>No Credit Card Required
                                <i class="fas fa-check-circle text-success me-1 ms-3"></i>Instant Setup
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="hero-image text-center">
                        <!-- 3D Warranty Card Mockup -->
                        <div class="warranty-card-3d">
                            <div class="warranty-card front">
                                <div class="card-header">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>Warranty Hub</span>
                                </div>
                                <div class="card-body">
                                    <h5>iPhone 14 Pro</h5>
                                    <p class="serial">SN: ABC123XYZ789</p>
                                    <div class="warranty-status active">
                                        <span class="status-dot"></span>
                                        <span>Active Warranty</span>
                                    </div>
                                    <div class="expiry-date">
                                        Expires: Dec 2025
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <div class="qr-code">
                                        <div class="qr-pattern"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Floating Product Icons -->
                        <div class="floating-products">
                            <div class="product-icon icon-1"><i class="fas fa-mobile-alt"></i></div>
                            <div class="product-icon icon-2"><i class="fas fa-laptop"></i></div>
                            <div class="product-icon icon-3"><i class="fas fa-tv"></i></div>
                            <div class="product-icon icon-4"><i class="fas fa-headphones"></i></div>
                            <div class="product-icon icon-5"><i class="fas fa-camera"></i></div>
                            <div class="product-icon icon-6"><i class="fas fa-gamepad"></i></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Scroll Indicator -->
        <div class="scroll-indicator">
            <div class="scroll-arrow">
                <i class="fas fa-chevron-down"></i>
            </div>
            <span>Scroll to explore</span>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center mb-5">
                    <h2 class="display-5 fw-bold">Why Choose Warranty Hub?</h2>
                    <p class="lead text-muted">Everything you need to manage your product warranties efficiently</p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4>Secure Storage</h4>
                        <p>Your warranty documents are stored securely with enterprise-grade encryption and backup.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <h4>Smart Reminders</h4>
                        <p>Get notified before your warranties expire so you never miss important deadlines.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h4>Mobile Friendly</h4>
                        <p>Access your warranties anywhere, anytime with our responsive mobile-first design.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-qrcode"></i>
                        </div>
                        <h4>QR Code Scanner</h4>
                        <p>Quickly register products by scanning QR codes or barcodes with your camera.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-file-invoice"></i>
                        </div>
                        <h4>Easy Claims</h4>
                        <p>File warranty claims with just a few clicks and track their status in real-time.</p>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="feature-card h-100">
                        <div class="feature-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h4>24/7 Support</h4>
                        <p>Get help when you need it with our dedicated customer support team.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-5 bg-primary text-white position-relative overflow-hidden">
        <div class="stats-bg-pattern"></div>
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3 mb-4">
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <h3 class="display-4 fw-bold counter" data-target="10000">0</h3>
                        <p class="mb-0">Products Registered</p>
                        <small class="text-white-50">And growing every day</small>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h3 class="display-4 fw-bold counter" data-target="5000">0</h3>
                        <p class="mb-0">Happy Users</p>
                        <small class="text-white-50">Worldwide community</small>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3 class="display-4 fw-bold">98<span class="counter" data-target="98">0</span>%</h3>
                        <p class="mb-0">Success Rate</p>
                        <small class="text-white-50">Claims processed</small>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h3 class="display-4 fw-bold">24/7</h3>
                        <p class="mb-0">Support Available</p>
                        <small class="text-white-50">Always here to help</small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center mb-5">
                    <h2 class="display-5 fw-bold">What Our Users Say</h2>
                    <p class="lead text-muted">Join thousands of satisfied customers who trust Warranty Hub</p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <div class="testimonial-content">
                            <div class="stars mb-3">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <p class="mb-4">"Warranty Hub saved me when my laptop needed repair. I had all my warranty info right at my fingertips. The claim process was so smooth!"</p>
                            <div class="testimonial-author">
                                <div class="author-avatar">
                                    <img src="https://images.unsplash.com/photo-1494790108755-2616b612b786?w=60&h=60&fit=crop&crop=face" alt="Sarah Johnson" class="rounded-circle">
                                </div>
                                <div class="author-info">
                                    <h6 class="mb-0">Sarah Johnson</h6>
                                    <small class="text-muted">Software Engineer</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <div class="testimonial-content">
                            <div class="stars mb-3">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <p class="mb-4">"As a small business owner, keeping track of all our equipment warranties was a nightmare. Warranty Hub made it incredibly easy and organized."</p>
                            <div class="testimonial-author">
                                <div class="author-avatar">
                                    <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=60&h=60&fit=crop&crop=face" alt="Mike Chen" class="rounded-circle">
                                </div>
                                <div class="author-info">
                                    <h6 class="mb-0">Mike Chen</h6>
                                    <small class="text-muted">Business Owner</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="testimonial-card">
                        <div class="testimonial-content">
                            <div class="stars mb-3">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <p class="mb-4">"The mobile app is fantastic! I can scan QR codes and register products instantly. The reminder notifications are a lifesaver."</p>
                            <div class="testimonial-author">
                                <div class="author-avatar">
                                    <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=60&h=60&fit=crop&crop=face" alt="Emily Davis" class="rounded-circle">
                                </div>
                                <div class="author-info">
                                    <h6 class="mb-0">Emily Davis</h6>
                                    <small class="text-muted">Marketing Manager</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section id="faq" class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="text-center mb-5">
                        <h2 class="display-5 fw-bold">Frequently Asked Questions</h2>
                        <p class="lead text-muted">Find answers to common questions about Warranty Hub</p>
                    </div>
                    
                    <div class="accordion" id="faqAccordion">
                        <?php
                        // Fetch FAQs from database
                        $stmt = $pdo->query("SELECT * FROM faqs WHERE is_active = 1 ORDER BY sort_order, id LIMIT 6");
                        $faqs = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        foreach ($faqs as $index => $faq):
                        ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button <?= $index > 0 ? 'collapsed' : '' ?>" type="button" 
                                        data-bs-toggle="collapse" data-bs-target="#faq<?= $faq['id'] ?>">
                                    <?= htmlspecialchars($faq['question']) ?>
                                </button>
                            </h2>
                            <div id="faq<?= $faq['id'] ?>" class="accordion-collapse collapse <?= $index === 0 ? 'show' : '' ?>" 
                                 data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    <?= htmlspecialchars($faq['answer']) ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-5 bg-light">
        <div class="container">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <h2 class="display-5 fw-bold mb-4">Get in Touch</h2>
                    <p class="lead text-muted mb-5">Have questions? We're here to help you manage your warranties better.</p>
                    
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="contact-item">
                                <i class="fas fa-envelope fa-2x text-primary mb-3"></i>
                                <h5>Email Us</h5>
                                <p>support@warrantyhub.com</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="contact-item">
                                <i class="fas fa-phone fa-2x text-primary mb-3"></i>
                                <h5>Call Us</h5>
                                <p>+91 9876543210</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="contact-item">
                                <i class="fas fa-comments fa-2x text-primary mb-3"></i>
                                <h5>Live Chat</h5>
                                <p>Available 24/7</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-5">
                        <a href="contact.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-paper-plane me-2"></i>Contact Support
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-shield-alt me-2"></i>Warranty Hub</h5>
                    <p class="text-muted">Your trusted partner for warranty management. Keep your products protected and claims hassle-free.</p>
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 mb-4">
                    <h6>Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="#home" class="text-muted">Home</a></li>
                        <li><a href="#features" class="text-muted">Features</a></li>
                        <li><a href="#faq" class="text-muted">FAQ</a></li>
                        <li><a href="contact.php" class="text-muted">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 mb-4">
                    <h6>Services</h6>
                    <ul class="list-unstyled">
                        <li><a href="register-product.php" class="text-muted">Register Product</a></li>
                        <li><a href="warranty-claims.php" class="text-muted">File Claim</a></li>
                        <li><a href="support.php" class="text-muted">Support</a></li>
                    </ul>
                </div>
                <div class="col-lg-2 mb-4">
                    <h6>Account</h6>
                    <ul class="list-unstyled">
                        <?php if (isLoggedIn()): ?>
                            <li><a href="dashboard.php" class="text-muted">Dashboard</a></li>
                            <li><a href="profile.php" class="text-muted">Profile</a></li>
                            <li><a href="logout.php" class="text-muted">Logout</a></li>
                        <?php else: ?>
                            <li><a href="login.php" class="text-muted">Login</a></li>
                            <li><a href="register.php" class="text-muted">Sign Up</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="col-lg-2 mb-4">
                    <h6>Legal</h6>
                    <ul class="list-unstyled">
                        <li><a href="#" class="text-muted">Privacy Policy</a></li>
                        <li><a href="#" class="text-muted">Terms of Service</a></li>
                        <li><a href="#" class="text-muted">Cookie Policy</a></li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0 text-muted">&copy; 2024 Warranty Hub. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0 text-muted">Made with <i class="fas fa-heart text-danger"></i> for better warranty management</p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
</body>
</html>
