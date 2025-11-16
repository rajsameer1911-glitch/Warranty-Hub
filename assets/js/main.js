// Main JavaScript file for Warranty Hub

document.addEventListener('DOMContentLoaded', function() {
    // Initialize all components
    initThemeToggle();
    initSmoothScrolling();
    initFormValidation();
    initFileUpload();
    initNotifications();
    initMobileMenu();
    initDataTables();
    initCharts();
    initCounters();
    initScrollAnimations();
});

// Theme Toggle (Dark/Light Mode)
function initThemeToggle() {
    const themeToggle = document.getElementById('themeToggle');
    const currentTheme = localStorage.getItem('theme') || 'light';
    
    document.documentElement.setAttribute('data-theme', currentTheme);
    
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            const currentTheme = document.documentElement.getAttribute('data-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            
            document.documentElement.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            
            // Update icon
            const icon = themeToggle.querySelector('i');
            if (newTheme === 'dark') {
                icon.className = 'fas fa-sun';
            } else {
                icon.className = 'fas fa-moon';
            }
        });
    }
}

// Smooth Scrolling for Navigation Links
function initSmoothScrolling() {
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
}

// Form Validation
function initFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
    
    // Real-time validation
    document.querySelectorAll('input[type="email"]').forEach(input => {
        input.addEventListener('blur', validateEmail);
    });
    
    document.querySelectorAll('input[type="tel"]').forEach(input => {
        input.addEventListener('blur', validateMobile);
    });
    
    document.querySelectorAll('input[type="password"]').forEach(input => {
        input.addEventListener('input', validatePassword);
    });
}

// Email validation
function validateEmail(event) {
    const email = event.target.value;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const feedback = event.target.nextElementSibling;
    
    if (email && !emailRegex.test(email)) {
        event.target.classList.add('is-invalid');
        if (feedback) feedback.textContent = 'Please enter a valid email address.';
    } else {
        event.target.classList.remove('is-invalid');
        event.target.classList.add('is-valid');
    }
}

// Mobile validation
function validateMobile(event) {
    const mobile = event.target.value;
    const mobileRegex = /^[6-9]\d{9}$/;
    const feedback = event.target.nextElementSibling;
    
    if (mobile && !mobileRegex.test(mobile)) {
        event.target.classList.add('is-invalid');
        if (feedback) feedback.textContent = 'Please enter a valid 10-digit mobile number.';
    } else {
        event.target.classList.remove('is-invalid');
        event.target.classList.add('is-valid');
    }
}

// Password validation
function validatePassword(event) {
    const password = event.target.value;
    const feedback = event.target.nextElementSibling;
    let message = '';
    
    if (password.length < 8) {
        message = 'Password must be at least 8 characters long.';
    } else if (!/(?=.*[a-z])/.test(password)) {
        message = 'Password must contain at least one lowercase letter.';
    } else if (!/(?=.*[A-Z])/.test(password)) {
        message = 'Password must contain at least one uppercase letter.';
    } else if (!/(?=.*\d)/.test(password)) {
        message = 'Password must contain at least one number.';
    }
    
    if (message) {
        event.target.classList.add('is-invalid');
        if (feedback) feedback.textContent = message;
    } else {
        event.target.classList.remove('is-invalid');
        event.target.classList.add('is-valid');
    }
}

// File Upload with Drag & Drop
function initFileUpload() {
    const fileUploadAreas = document.querySelectorAll('.file-upload-area');
    
    fileUploadAreas.forEach(area => {
        const input = area.querySelector('input[type="file"]');
        const preview = area.querySelector('.file-preview');
        
        // Click to upload
        area.addEventListener('click', () => input.click());
        
        // Drag & Drop
        area.addEventListener('dragover', (e) => {
            e.preventDefault();
            area.classList.add('dragover');
        });
        
        area.addEventListener('dragleave', () => {
            area.classList.remove('dragover');
        });
        
        area.addEventListener('drop', (e) => {
            e.preventDefault();
            area.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                input.files = files;
                handleFileUpload(files[0], preview);
            }
        });
        
        // File input change
        input.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileUpload(e.target.files[0], preview);
            }
        });
    });
}

// Handle file upload preview
function handleFileUpload(file, preview) {
    const maxSize = 5 * 1024 * 1024; // 5MB
    const allowedTypes = ['image/jpeg', 'image/png', 'application/pdf'];
    
    if (file.size > maxSize) {
        showNotification('File size must be less than 5MB', 'error');
        return;
    }
    
    if (!allowedTypes.includes(file.type)) {
        showNotification('Only JPG, PNG, and PDF files are allowed', 'error');
        return;
    }
    
    if (preview) {
        preview.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-file-${file.type.includes('pdf') ? 'pdf' : 'image'} me-2"></i>
                <span>${file.name}</span>
                <small class="text-muted ms-2">(${formatFileSize(file.size)})</small>
            </div>
        `;
    }
    
    showNotification('File uploaded successfully', 'success');
}

// Format file size
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

// Notifications
function initNotifications() {
    // Auto-hide alerts after 5 seconds
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
}

// Show notification
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.opacity = '0';
        setTimeout(() => notification.remove(), 300);
    }, 5000);
}

// Mobile Menu
function initMobileMenu() {
    const mobileMenuToggle = document.querySelector('.navbar-toggler');
    const mobileMenu = document.querySelector('.navbar-collapse');
    
    if (mobileMenuToggle && mobileMenu) {
        mobileMenuToggle.addEventListener('click', () => {
            mobileMenu.classList.toggle('show');
        });
        
        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!mobileMenu.contains(e.target) && !mobileMenuToggle.contains(e.target)) {
                mobileMenu.classList.remove('show');
            }
        });
    }
}

// Initialize DataTables
function initDataTables() {
    if (typeof $ !== 'undefined' && $.fn.DataTable) {
        $('.data-table').DataTable({
            responsive: true,
            pageLength: 10,
            language: {
                search: "Search:",
                lengthMenu: "Show _MENU_ entries",
                info: "Showing _START_ to _END_ of _TOTAL_ entries",
                paginate: {
                    first: "First",
                    last: "Last",
                    next: "Next",
                    previous: "Previous"
                }
            }
        });
    }
}

// Initialize Charts
function initCharts() {
    // Warranty Status Chart
    const warrantyChart = document.getElementById('warrantyChart');
    if (warrantyChart && typeof Chart !== 'undefined') {
        new Chart(warrantyChart, {
            type: 'doughnut',
            data: {
                labels: ['Active', 'Expired', 'Pending'],
                datasets: [{
                    data: [65, 25, 10],
                    backgroundColor: ['#198754', '#dc3545', '#ffc107'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
    
    // Claims Chart
    const claimsChart = document.getElementById('claimsChart');
    if (claimsChart && typeof Chart !== 'undefined') {
        new Chart(claimsChart, {
            type: 'line',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Claims Filed',
                    data: [12, 19, 8, 15, 22, 18],
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
}

// QR Code Scanner (using QuaggaJS)
function initQRScanner() {
    const scannerModal = document.getElementById('scannerModal');
    const startScanBtn = document.getElementById('startScan');
    const stopScanBtn = document.getElementById('stopScan');
    
    if (startScanBtn && typeof Quagga !== 'undefined') {
        startScanBtn.addEventListener('click', () => {
            Quagga.init({
                inputStream: {
                    name: "Live",
                    type: "LiveStream",
                    target: document.querySelector('#scanner')
                },
                decoder: {
                    readers: ["code_128_reader", "ean_reader", "ean_8_reader", "code_39_reader"]
                }
            }, (err) => {
                if (err) {
                    console.log(err);
                    return;
                }
                Quagga.start();
            });
            
            Quagga.onDetected((data) => {
                const code = data.codeResult.code;
                document.getElementById('serial_number').value = code;
                Quagga.stop();
                bootstrap.Modal.getInstance(scannerModal).hide();
                showNotification('Barcode scanned successfully!', 'success');
            });
        });
        
        stopScanBtn.addEventListener('click', () => {
            Quagga.stop();
        });
    }
}

// AJAX Form Submission
function submitForm(formId, successCallback) {
    const form = document.getElementById(formId);
    if (!form) return;
    
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        
        // Show loading state
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
        submitBtn.disabled = true;
        
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData
            });
            
            const result = await response.json();
            
            if (result.success) {
                showNotification(result.message, 'success');
                if (successCallback) successCallback(result);
            } else {
                showNotification(result.message, 'error');
            }
        } catch (error) {
            showNotification('An error occurred. Please try again.', 'error');
        } finally {
            // Restore button state
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });
}

// Auto-refresh notifications
function refreshNotifications() {
    fetch('api/notifications.php')
        .then(response => response.json())
        .then(data => {
            const badge = document.querySelector('.notification-badge');
            if (badge && data.unread_count > 0) {
                badge.textContent = data.unread_count;
                badge.style.display = 'inline';
            } else if (badge) {
                badge.style.display = 'none';
            }
        })
        .catch(error => console.log('Error fetching notifications:', error));
}

// Search functionality
function initSearch() {
    const searchInput = document.getElementById('searchInput');
    const searchResults = document.getElementById('searchResults');
    
    if (searchInput && searchResults) {
        let searchTimeout;
        
        searchInput.addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            const query = e.target.value.trim();
            
            if (query.length < 2) {
                searchResults.innerHTML = '';
                return;
            }
            
            searchTimeout = setTimeout(() => {
                performSearch(query);
            }, 300);
        });
    }
}

// Perform search
async function performSearch(query) {
    try {
        const response = await fetch(`api/search.php?q=${encodeURIComponent(query)}`);
        const results = await response.json();
        
        const searchResults = document.getElementById('searchResults');
        if (results.length > 0) {
            searchResults.innerHTML = results.map(item => `
                <div class="search-result-item p-2 border-bottom">
                    <a href="${item.url}" class="text-decoration-none">
                        <strong>${item.title}</strong>
                        <p class="mb-0 text-muted small">${item.description}</p>
                    </a>
                </div>
            `).join('');
        } else {
            searchResults.innerHTML = '<div class="p-2 text-muted">No results found</div>';
        }
    } catch (error) {
        console.log('Search error:', error);
    }
}

// Warranty expiry reminder
function checkWarrantyExpiry() {
    fetch('api/warranty-check.php')
        .then(response => response.json())
        .then(data => {
            if (data.expiring_soon && data.expiring_soon.length > 0) {
                const count = data.expiring_soon.length;
                showNotification(
                    `You have ${count} warranty(ies) expiring within 30 days. Check your dashboard for details.`,
                    'warning'
                );
            }
        })
        .catch(error => console.log('Error checking warranty expiry:', error));
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    // Refresh notifications every 5 minutes
    if (document.querySelector('.notification-badge')) {
        refreshNotifications();
        setInterval(refreshNotifications, 300000);
    }
    
    // Check warranty expiry on dashboard
    if (window.location.pathname.includes('dashboard')) {
        checkWarrantyExpiry();
    }
    
    // Initialize search
    initSearch();
    
    // Initialize QR scanner if available
    if (document.getElementById('startScan')) {
        initQRScanner();
    }
});

// Utility functions
const Utils = {
    // Format currency
    formatCurrency: (amount) => {
        return new Intl.NumberFormat('en-IN', {
            style: 'currency',
            currency: 'INR'
        }).format(amount);
    },
    
    // Format date
    formatDate: (date, options = {}) => {
        return new Intl.DateTimeFormat('en-IN', {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            ...options
        }).format(new Date(date));
    },
    
    // Debounce function
    debounce: (func, wait) => {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    },
    
    // Copy to clipboard
    copyToClipboard: async (text) => {
        try {
            await navigator.clipboard.writeText(text);
            showNotification('Copied to clipboard!', 'success');
        } catch (err) {
            console.error('Failed to copy: ', err);
            showNotification('Failed to copy to clipboard', 'error');
        }
    }
};

// Animated Counters
function initCounters() {
    const counters = document.querySelectorAll('.counter');
    const observerOptions = {
        threshold: 0.5,
        rootMargin: '0px 0px -50px 0px'
    };

    const counterObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateCounter(entry.target);
                counterObserver.unobserve(entry.target);
            }
        });
    }, observerOptions);

    counters.forEach(counter => {
        counterObserver.observe(counter);
    });
}

function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-target'));
    const duration = 2000; // 2 seconds
    const increment = target / (duration / 16); // 60fps
    let current = 0;

    const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
            current = target;
            clearInterval(timer);
        }
        element.textContent = Math.floor(current).toLocaleString();
    }, 16);
}

// Scroll Animations
function initScrollAnimations() {
    const animatedElements = document.querySelectorAll('.feature-card, .testimonial-card, .stat-item');
    
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const scrollObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateY(0)';
            }
        });
    }, observerOptions);

    animatedElements.forEach(element => {
        element.style.opacity = '0';
        element.style.transform = 'translateY(50px)';
        element.style.transition = 'all 0.6s ease-out';
        scrollObserver.observe(element);
    });
}

// Parallax Effect for Hero Section
function initParallaxEffect() {
    const heroSection = document.querySelector('.hero-section');
    const floatingElements = document.querySelectorAll('.floating-element');
    
    if (heroSection) {
        window.addEventListener('scroll', () => {
            const scrolled = window.pageYOffset;
            const rate = scrolled * -0.5;
            
            floatingElements.forEach((element, index) => {
                const speed = 0.5 + (index * 0.1);
                element.style.transform = `translateY(${scrolled * speed}px)`;
            });
        });
    }
}

// Initialize parallax on load
if (document.querySelector('.hero-section')) {
    initParallaxEffect();
}

// Export for use in other files
window.WarrantyHub = {
    showNotification,
    submitForm,
    Utils,
    initCounters,
    initScrollAnimations
};
