# Warranty Hub Management System

A comprehensive online warranty management system built with PHP, MySQL, and Bootstrap. This system allows users to register products, track warranties, file claims, and manage their warranty portfolio efficiently.

## 🚀 Features

### User Features
- **Authentication System**: Secure signup/login with OTP verification
- **Product Registration**: Register products with invoice upload and QR/barcode scanning
- **Warranty Tracking**: Monitor warranty status and expiry dates
- **Claim Management**: File and track warranty claims
- **Dashboard**: Comprehensive overview of warranties and claims
- **Responsive Design**: Mobile-first design with dark/light mode
- **Notifications**: Real-time alerts and reminders

### Admin Features
- **Product Management**: Approve/reject product registrations
- **Claim Processing**: Manage warranty claims and status updates
- **User Management**: View and manage user accounts
- **Reports & Analytics**: Comprehensive reporting dashboard
- **System Settings**: Configure system parameters and notifications

## 🛠️ Tech Stack

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5, Font Awesome
- **Backend**: PHP 8.0+, MySQL 8.0+
- **Libraries**: 
  - Chart.js for analytics
  - QuaggaJS for barcode scanning
  - PHPMailer for email notifications
- **Server**: Apache/Nginx with mod_rewrite

## 📋 Requirements

- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache/Nginx web server
- mod_rewrite enabled
- GD extension for image processing
- cURL extension for external API calls
- OpenSSL extension for secure communications

## 🚀 Installation

### 1. Clone/Download the Project
```bash
git clone <repository-url>
# or download and extract the ZIP file
```

### 2. Database Setup
1. Create a new MySQL database named `warranty_hub`
2. Import the database schema:
```bash
mysql -u username -p warranty_hub < config/setup.sql
```

### 3. Configuration
1. Update database credentials in `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'warranty_hub');
```

### 4. File Permissions
Set appropriate permissions for upload directories:
```bash
chmod 755 uploads/
chmod 755 uploads/invoices/
```

### 5. Web Server Configuration

#### Apache (.htaccess)
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]
```

#### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

## 🔧 Configuration

### Email Settings
Configure email settings in `includes/functions.php` for notifications:
```php
// Update sendEmail function with your SMTP settings
```

### File Upload Limits
Adjust file upload limits in `php.ini`:
```ini
upload_max_filesize = 5M
post_max_size = 5M
max_file_uploads = 20
```

## 👥 Default Accounts

### Admin Account
- **Username**: admin
- **Email**: admin@warrantyhub.com
- **Password**: password (change immediately)

### Test User Account
Create through the registration process or directly in the database.

## 📁 Project Structure

```
warranty_hub/
├── assets/
│   ├── css/
│   │   └── style.css
│   ├── js/
│   │   └── main.js
│   └── images/
├── config/
│   ├── database.php
│   └── setup.sql
├── includes/
│   └── functions.php
├── pages/
│   ├── landing.php
│   ├── login.php
│   ├── register.php
│   ├── dashboard.php
│   └── ...
├── uploads/
│   └── invoices/
├── admin/
│   └── ...
├── api/
│   └── ...
├── index.php
└── README.md
```

## 🔐 Security Features

- **Password Hashing**: Using PHP's password_hash() with bcrypt
- **SQL Injection Protection**: Prepared statements throughout
- **XSS Protection**: Input sanitization and output escaping
- **CSRF Protection**: Token-based form protection
- **File Upload Security**: Type and size validation
- **Session Security**: Secure session configuration

## 📱 Mobile Features

- **Responsive Design**: Mobile-first approach
- **Bottom Navigation**: Native app-like navigation
- **Touch Optimized**: Touch-friendly interface
- **Camera Integration**: QR/barcode scanning
- **Offline Support**: Progressive Web App features

## 🔧 API Endpoints

### User APIs
- `POST /api/auth/login` - User login
- `POST /api/auth/register` - User registration
- `GET /api/products` - Get user products
- `POST /api/products` - Register new product
- `GET /api/claims` - Get user claims
- `POST /api/claims` - File new claim

### Admin APIs
- `GET /api/admin/products` - Get all products
- `PUT /api/admin/products/{id}` - Update product status
- `GET /api/admin/claims` - Get all claims
- `PUT /api/admin/claims/{id}` - Update claim status

## 🚀 Deployment

### Production Checklist
- [ ] Update database credentials
- [ ] Set secure session configuration
- [ ] Configure email settings
- [ ] Set up SSL certificate
- [ ] Configure backup strategy
- [ ] Set up monitoring and logging
- [ ] Update file permissions
- [ ] Configure cron jobs for notifications

### Environment Variables
Create a `.env` file for production:
```env
DB_HOST=localhost
DB_USER=prod_user
DB_PASS=secure_password
DB_NAME=warranty_hub
MAIL_HOST=smtp.example.com
MAIL_USER=noreply@example.com
MAIL_PASS=mail_password
```

## 🔄 Maintenance

### Regular Tasks
- Database backups
- Log file rotation
- Security updates
- Performance monitoring
- User data cleanup

### Monitoring
- Server resource usage
- Database performance
- Error logs
- User activity logs

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📄 License

This project is licensed under the MIT License - see the LICENSE file for details.

## 🆘 Support

For support and questions:
- Email: support@warrantyhub.com
- Documentation: [Link to docs]
- Issues: [Link to issue tracker]

## 🔄 Updates

### Version 1.0.0
- Initial release with core features
- User registration and authentication
- Product registration and warranty tracking
- Basic claim management
- Admin dashboard

### Planned Features
- Mobile app (React Native)
- Advanced analytics
- Integration with manufacturer APIs
- Bulk product import
- Advanced reporting
- Multi-language support

---

**Built with ❤️ for better warranty management**
