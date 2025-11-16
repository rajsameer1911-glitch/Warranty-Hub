/**
 * Premium Dashboard JavaScript
 * Enhanced animations and interactions
 */

class PremiumDashboard {
    constructor() {
        this.init();
    }

    init() {
        this.setupAnimations();
        this.setupCounters();
        this.setupInteractions();
        this.setupParticles();
        this.setupScrollEffects();
    }

    // Animated counters with easing
    setupCounters() {
        const counters = document.querySelectorAll('.stat-number[data-count]');
        
        const animateCounter = (element, target, duration = 2000) => {
            let start = 0;
            const startTime = performance.now();
            
            const easeOutCubic = t => 1 - Math.pow(1 - t, 3);
            
            const updateCounter = (currentTime) => {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const easedProgress = easeOutCubic(progress);
                
                const current = Math.floor(easedProgress * target);
                element.textContent = current.toLocaleString();
                
                if (progress < 1) {
                    requestAnimationFrame(updateCounter);
                } else {
                    element.textContent = target.toLocaleString();
                    element.classList.add('counter-complete');
                }
            };
            
            requestAnimationFrame(updateCounter);
        };

        // Intersection Observer for triggering animations
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting && !entry.target.classList.contains('animated')) {
                    const target = parseInt(entry.target.dataset.count);
                    animateCounter(entry.target, target);
                    entry.target.classList.add('animated');
                }
            });
        }, { threshold: 0.5 });

        counters.forEach(counter => observer.observe(counter));
    }

    // Setup card animations
    setupAnimations() {
        // Stagger card animations
        const cards = document.querySelectorAll('.stat-card, .premium-table-container, .recent-claims, .action-card');
        cards.forEach((card, index) => {
            card.style.animationDelay = `${index * 0.1}s`;
            card.classList.add('fade-in-up');
        });

        // Add hover effects to interactive elements
        this.addHoverEffects();
    }

    // Enhanced hover effects
    addHoverEffects() {
        // Stat cards
        const statCards = document.querySelectorAll('.stat-card');
        statCards.forEach(card => {
            card.addEventListener('mouseenter', () => {
                card.style.transform = 'translateY(-12px) scale(1.02)';
                card.style.boxShadow = '0 25px 50px -12px rgba(0, 0, 0, 0.25)';
            });
            
            card.addEventListener('mouseleave', () => {
                card.style.transform = '';
                card.style.boxShadow = '';
            });
        });

        // Action cards
        const actionCards = document.querySelectorAll('.action-card');
        actionCards.forEach(card => {
            card.addEventListener('mouseenter', () => {
                const icon = card.querySelector('.action-icon');
                icon.style.transform = 'scale(1.1) rotate(5deg)';
            });
            
            card.addEventListener('mouseleave', () => {
                const icon = card.querySelector('.action-icon');
                icon.style.transform = '';
            });
        });

        // Table rows
        const tableRows = document.querySelectorAll('.premium-table tbody tr');
        tableRows.forEach(row => {
            row.addEventListener('mouseenter', () => {
                row.style.transform = 'scale(1.01)';
                row.style.zIndex = '10';
            });
            
            row.addEventListener('mouseleave', () => {
                row.style.transform = '';
                row.style.zIndex = '';
            });
        });
    }

    // Interactive elements
    setupInteractions() {
        // Notification button
        const notificationBtn = document.querySelector('.notification-btn');
        if (notificationBtn) {
            notificationBtn.addEventListener('click', this.showNotifications.bind(this));
        }

        // User dropdown
        const userDropdown = document.querySelector('.user-dropdown');
        if (userDropdown) {
            userDropdown.addEventListener('click', this.toggleUserMenu.bind(this));
        }

        // Search functionality
        this.setupSearch();
        
        // Keyboard shortcuts
        this.setupKeyboardShortcuts();
    }

    // Floating particles effect
    setupParticles() {
        const particleContainer = document.createElement('div');
        particleContainer.className = 'floating-particles';
        particleContainer.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: -1;
            overflow: hidden;
        `;
        
        document.body.appendChild(particleContainer);

        // Create particles
        for (let i = 0; i < 20; i++) {
            const particle = document.createElement('div');
            particle.className = 'particle';
            particle.style.cssText = `
                position: absolute;
                width: ${Math.random() * 4 + 2}px;
                height: ${Math.random() * 4 + 2}px;
                background: rgba(255, 255, 255, ${Math.random() * 0.5 + 0.2});
                border-radius: 50%;
                animation: float ${Math.random() * 10 + 10}s linear infinite;
                left: ${Math.random() * 100}%;
                top: ${Math.random() * 100}%;
                animation-delay: ${Math.random() * 10}s;
            `;
            
            particleContainer.appendChild(particle);
        }

        // Add CSS animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes float {
                0% { transform: translateY(0px) rotate(0deg); opacity: 0; }
                10% { opacity: 1; }
                90% { opacity: 1; }
                100% { transform: translateY(-100vh) rotate(360deg); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }

    // Scroll-based effects
    setupScrollEffects() {
        let ticking = false;
        
        const updateScrollEffects = () => {
            const scrollY = window.scrollY;
            const navbar = document.querySelector('.premium-navbar');
            
            // Navbar blur effect
            if (navbar) {
                const blur = Math.min(scrollY / 100 * 20, 20);
                navbar.style.backdropFilter = `blur(${blur}px)`;
                navbar.style.background = `rgba(255, 255, 255, ${Math.min(scrollY / 100 * 0.1, 0.2)})`;
            }
            
            // Parallax effect for hero section
            const hero = document.querySelector('.hero-section');
            if (hero) {
                hero.style.transform = `translateY(${scrollY * 0.5}px)`;
            }
            
            ticking = false;
        };
        
        const requestScrollUpdate = () => {
            if (!ticking) {
                requestAnimationFrame(updateScrollEffects);
                ticking = true;
            }
        };
        
        window.addEventListener('scroll', requestScrollUpdate);
    }

    // Notification system
    showNotifications() {
        const notifications = [
            { type: 'info', message: 'Your warranty for iPhone 13 expires in 15 days', time: '2 min ago' },
            { type: 'success', message: 'Warranty claim approved for MacBook Pro', time: '1 hour ago' },
            { type: 'warning', message: 'Please update your profile information', time: '3 hours ago' }
        ];

        this.createNotificationPanel(notifications);
    }

    createNotificationPanel(notifications) {
        // Remove existing panel
        const existing = document.querySelector('.notification-panel');
        if (existing) existing.remove();

        const panel = document.createElement('div');
        panel.className = 'notification-panel';
        panel.style.cssText = `
            position: fixed;
            top: 80px;
            right: 20px;
            width: 350px;
            max-height: 400px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 16px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            overflow: hidden;
            animation: slideInRight 0.3s ease-out;
        `;

        const header = document.createElement('div');
        header.innerHTML = `
            <div style="padding: 20px; border-bottom: 1px solid rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center;">
                <h6 style="margin: 0; font-weight: 600;">Notifications</h6>
                <button onclick="this.closest('.notification-panel').remove()" style="background: none; border: none; font-size: 18px; cursor: pointer;">&times;</button>
            </div>
        `;

        const content = document.createElement('div');
        content.style.padding = '10px';

        notifications.forEach(notification => {
            const item = document.createElement('div');
            item.style.cssText = `
                padding: 15px;
                margin: 5px 0;
                border-radius: 12px;
                background: rgba(255, 255, 255, 0.7);
                border-left: 4px solid ${this.getNotificationColor(notification.type)};
                transition: all 0.3s ease;
                cursor: pointer;
            `;
            
            item.innerHTML = `
                <div style="font-size: 14px; margin-bottom: 5px;">${notification.message}</div>
                <div style="font-size: 12px; color: #666;">${notification.time}</div>
            `;
            
            item.addEventListener('mouseenter', () => {
                item.style.background = 'rgba(255, 255, 255, 0.9)';
                item.style.transform = 'translateX(-5px)';
            });
            
            item.addEventListener('mouseleave', () => {
                item.style.background = 'rgba(255, 255, 255, 0.7)';
                item.style.transform = '';
            });
            
            content.appendChild(item);
        });

        panel.appendChild(header);
        panel.appendChild(content);
        document.body.appendChild(panel);

        // Auto-hide after 10 seconds
        setTimeout(() => {
            if (panel.parentNode) {
                panel.style.animation = 'slideOutRight 0.3s ease-in forwards';
                setTimeout(() => panel.remove(), 300);
            }
        }, 10000);

        // Add CSS animations
        if (!document.querySelector('#notification-animations')) {
            const style = document.createElement('style');
            style.id = 'notification-animations';
            style.textContent = `
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                @keyframes slideOutRight {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
            `;
            document.head.appendChild(style);
        }
    }

    getNotificationColor(type) {
        const colors = {
            info: '#3b82f6',
            success: '#10b981',
            warning: '#f59e0b',
            error: '#ef4444'
        };
        return colors[type] || colors.info;
    }

    // Search functionality
    setupSearch() {
        // Add search functionality for tables
        const searchInputs = document.querySelectorAll('.search-input');
        searchInputs.forEach(input => {
            input.addEventListener('input', this.handleSearch.bind(this));
        });
    }

    handleSearch(event) {
        const query = event.target.value.toLowerCase();
        const table = event.target.closest('.premium-table-container').querySelector('tbody');
        const rows = table.querySelectorAll('tr');

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const isVisible = text.includes(query);
            row.style.display = isVisible ? '' : 'none';
            
            if (isVisible && query) {
                row.style.background = 'rgba(59, 130, 246, 0.1)';
            } else {
                row.style.background = '';
            }
        });
    }

    // Keyboard shortcuts
    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (event) => {
            // Ctrl/Cmd + K for search
            if ((event.ctrlKey || event.metaKey) && event.key === 'k') {
                event.preventDefault();
                const searchInput = document.querySelector('.search-input');
                if (searchInput) searchInput.focus();
            }
            
            // Ctrl/Cmd + N for new product
            if ((event.ctrlKey || event.metaKey) && event.key === 'n') {
                event.preventDefault();
                window.location.href = 'register-product.php';
            }
            
            // Escape to close panels
            if (event.key === 'Escape') {
                const panel = document.querySelector('.notification-panel');
                if (panel) panel.remove();
            }
        });
    }

    // User menu toggle
    toggleUserMenu() {
        const dropdown = document.querySelector('.dropdown-menu');
        if (dropdown) {
            dropdown.classList.toggle('show');
        }
    }

    // Utility function for smooth transitions
    smoothTransition(element, properties, duration = 300) {
        return new Promise(resolve => {
            element.style.transition = `all ${duration}ms cubic-bezier(0.4, 0, 0.2, 1)`;
            
            Object.keys(properties).forEach(prop => {
                element.style[prop] = properties[prop];
            });
            
            setTimeout(() => {
                element.style.transition = '';
                resolve();
            }, duration);
        });
    }

    // Performance monitoring
    monitorPerformance() {
        if ('performance' in window) {
            window.addEventListener('load', () => {
                setTimeout(() => {
                    const perfData = performance.getEntriesByType('navigation')[0];
                    console.log('Page Load Time:', perfData.loadEventEnd - perfData.loadEventStart, 'ms');
                }, 0);
            });
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new PremiumDashboard();
});

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = PremiumDashboard;
}
