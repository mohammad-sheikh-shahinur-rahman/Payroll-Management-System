# Payroll Management System

A complete, production-ready Payroll & Salary Slip Management System built with PHP, MySQL, and Bootstrap 5. Features include employee management, salary processing, attendance tracking, leave management, and a Progressive Web App (PWA) interface.

## 🚀 Recent Updates (v2.0.0)

### Security Enhancements
- ✅ **Session Hardening**: Secure session management with regeneration and timeout
- ✅ **CSRF Protection**: All forms protected with CSRF tokens
- ✅ **Input Validation**: Comprehensive input sanitization and validation
- ✅ **SQL Injection Prevention**: Prepared statements throughout
- ✅ **XSS Protection**: Output escaping for all user data
- ✅ **Password Security**: Bcrypt hashing with strength validation
- ✅ **File Upload Security**: MIME type validation and secure storage
- ✅ **Rate Limiting**: Login attempt protection
- ✅ **Security Headers**: CSP, X-Frame-Options, and other security headers

### New Features
- ✅ **Admin Impersonation**: Admins can view system as employees
- ✅ **Enhanced Audit Logs**: Comprehensive activity tracking with filtering
- ✅ **Bulk Operations**: CSV import/export for employees
- ✅ **Advanced Backup System**: Automated database and file backups
- ✅ **Migration System**: Database schema versioning
- ✅ **Environment Configuration**: Centralized configuration management
- ✅ **Testing Suite**: PHPUnit tests for business logic and security
- ✅ **CI/CD Pipeline**: GitHub Actions for automated testing and deployment

### Code Quality
- ✅ **PSR-12 Compliance**: Automated code formatting
- ✅ **Static Analysis**: PHPStan integration for code quality
- ✅ **Dependency Management**: Composer for package management
- ✅ **Documentation**: Comprehensive inline documentation

## 🌟 Features

### Core Features
- **Employee Management**: Add, edit, delete, and view employee records
- **Salary Management**: Generate salary slips with automatic calculations
- **Attendance Tracking**: Check-in/check-out system with time tracking
- **Leave Management**: Request, approve, and track employee leave
- **Admin Dashboard**: Comprehensive analytics and reporting
- **Employee Self-Service**: Employee portal for viewing personal data
- **PDF Generation**: Professional salary slip PDF generation
- **Data Export**: Export data to CSV and Excel formats

### Advanced Features
- **Progressive Web App (PWA)**: Install as mobile app with offline capabilities
- **Responsive Design**: Works perfectly on desktop, tablet, and mobile
- **Real-time Notifications**: System notifications and alerts
- **Audit Logging**: Complete activity tracking
- **Database Backup**: Automated backup system
- **Company Settings**: Customizable company information and branding
- **Multi-user Support**: Role-based access control (Admin/Employee)

### Security Features
- **Password Hashing**: Secure bcrypt password encryption
- **Session Management**: Secure user sessions
- **Input Sanitization**: Protection against XSS attacks
- **SQL Injection Protection**: Prepared statements throughout
- **File Upload Security**: Restricted file uploads

## 🚀 Quick Start

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Composer
- Web server (Apache/Nginx)

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd payroll-system
   ```

2. **Install dependencies**
   ```bash
   composer install
   ```

3. **Configure environment**
   ```bash
   cp .env.example .env
   # Edit .env with your database and application settings
   ```

4. **Set up the database**
   ```bash
   # Option 1: Use the setup script
   php setup-database.php
   
   # Option 2: Manual setup
   mysql -u root -p < database.sql
   php migrate.php migrate
   ```

5. **Set permissions**
   ```bash
   chmod 755 uploads/
   chmod 755 backups/
   chmod 755 cache/
   chmod 755 temp/
   ```

6. **Access the System**
   - Open your browser and navigate to the project URL
   - Login with default credentials:
     - **Admin**: `admin` / `admin123`
     - **Employee**: `employee1` / `employee123`

### Development Setup

1. **Install development dependencies**
   ```bash
   composer install --dev
   ```

2. **Run code quality checks**
   ```bash
   composer lint          # PHP-CS-Fixer
   composer stan          # PHPStan static analysis
   composer test          # PHPUnit tests
   composer test:security # Security tests only
   ```

3. **Database migrations**
   ```bash
   php migrate.php status    # Check migration status
   php migrate.php migrate   # Run pending migrations
   php migrate.php rollback  # Rollback last migration
   ```

## 📁 Project Structure

```
payroll-system/
├── admin/                 # Admin panel files
│   ├── dashboard.php     # Admin dashboard
│   ├── employees.php     # Employee management
│   ├── attendance.php    # Attendance management
│   ├── leave-management.php # Leave management
│   ├── generate-slip.php # Salary slip generation
│   └── ...
├── employee/             # Employee portal files
│   ├── dashboard.php     # Employee dashboard
│   ├── profile.php       # Employee profile
│   └── ...
├── includes/             # Core system files
│   ├── db.php           # Database connection
│   ├── functions.php    # Utility functions
│   ├── header.php       # Common header
│   └── footer.php       # Common footer
├── assets/              # Static assets
│   ├── css/            # Stylesheets
│   ├── js/             # JavaScript files
│   ├── icons/          # PWA icons
│   └── uploads/        # File uploads
├── manifest.json        # PWA manifest
├── sw.js               # Service worker
├── offline.html        # Offline page
├── login.php           # Login page
├── register.php        # Employee registration
└── setup-database.php  # Database setup script
```

## 🔧 Configuration

### Environment Configuration
The system uses environment variables for configuration. Copy `.env.example` to `.env` and configure:

```bash
# Database Configuration
DB_HOST=localhost
DB_NAME=payroll_system
DB_USER=root
DB_PASS=

# Application Settings
APP_NAME="Payroll Management System"
APP_URL=http://localhost
APP_ENV=development
APP_DEBUG=true

# Security Settings
SESSION_LIFETIME=3600
CSRF_TOKEN_LIFETIME=3600
PASSWORD_MIN_LENGTH=8
LOGIN_MAX_ATTEMPTS=5
LOGIN_LOCKOUT_TIME=900

# File Upload Settings
MAX_FILE_SIZE=5242880
ALLOWED_EXTENSIONS=jpg,jpeg,png,pdf,doc,docx
UPLOAD_PATH=uploads/

# Email Settings (for notifications)
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USERNAME=your-email@gmail.com
SMTP_PASSWORD=your-app-password
```

### Database Configuration (Legacy)
For backward compatibility, you can still edit `includes/db.php` directly:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'payroll_system');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### Company Settings
Access Admin Panel → Settings to configure:
- Company name and contact information
- Logo and branding
- PWA settings
- System preferences

### PWA Configuration
The system includes a Progressive Web App with:
- Custom app icons
- Offline functionality
- Install prompts
- Background sync
- Push notifications

## 📊 System Requirements

### Server Requirements
- **PHP**: 8.0 or higher
- **MySQL**: 5.7 or higher
- **Web Server**: Apache 2.4+ or Nginx
- **Composer**: For dependency management
- **PHP Extensions**: 
  - PDO MySQL
  - GD (for image processing)
  - ZIP (for backups)
  - JSON
  - mbstring
  - OpenSSL (for security features)
  - cURL (for external API calls)

### Browser Support
- Chrome 60+
- Firefox 55+
- Safari 11+
- Edge 79+

## 🔐 Security

### Default Credentials
**Change these immediately after installation:**

- **Admin Account**: `admin` / `admin123`
- **Employee Account**: `EMP001` / `emp123`

### Security Best Practices
1. Change default passwords immediately
2. Use HTTPS in production
3. Regular database backups
4. Keep PHP and MySQL updated
5. Monitor audit logs regularly
6. Enable CSRF protection on all forms
7. Use prepared statements for all database queries
8. Validate and sanitize all user inputs
9. Set secure session configuration
10. Implement rate limiting for login attempts

## 📈 Usage Guide

### For Administrators

1. **Dashboard Overview**
   - View system statistics
   - Monitor recent activities
   - Access quick actions

2. **Employee Management**
   - Add new employees
   - Edit employee information
   - Manage employee status

3. **Salary Management**
   - Generate salary slips
   - View salary history
   - Export salary data

4. **Attendance Management**
   - Track employee attendance
   - View attendance reports
   - Manage check-in/check-out

5. **Leave Management**
   - Approve/reject leave requests
   - View leave history
   - Manage leave balances

### For Employees

1. **Employee Dashboard**
   - View personal information
   - Check attendance history
   - View salary slips

2. **Leave Requests**
   - Submit leave applications
   - Track request status
   - View leave balance

3. **Profile Management**
   - Update personal information
   - Change password
   - View employment details

## 🛠️ Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Verify database credentials in `includes/db.php`
   - Ensure MySQL service is running
   - Check database permissions

2. **PWA Not Working**
   - Ensure HTTPS is enabled (required for PWA)
   - Check if service worker is registered
   - Verify manifest.json is accessible

3. **PDF Generation Issues**
   - Install required PHP extensions (GD, ZIP)
   - Check write permissions for temp directory
   - Verify domPDF library is properly installed

4. **Upload Issues**
   - Check file upload permissions
   - Verify upload directory exists and is writable
   - Check PHP upload limits in php.ini

### Error Logs
- Check PHP error logs for detailed error messages
- Review audit_log table for system activity
- Monitor browser console for JavaScript errors

## 🔄 Updates and Maintenance

### Regular Maintenance
1. **Database Backups**: Use the built-in backup system
2. **Log Rotation**: Monitor and clean old log files
3. **Security Updates**: Keep PHP and dependencies updated
4. **Performance Monitoring**: Monitor system performance

### Backup System
The system includes automated backup functionality:
- Database backups
- File system backups
- Backup scheduling
- Restore capabilities

## 📞 Support

### Getting Help
1. Check the troubleshooting section above
2. Review the audit logs for error details
3. Check browser console for JavaScript errors
4. Verify system requirements are met

### System Information
- **Version**: 2.0.0
- **Last Updated**: January 2025
- **Compatibility**: PHP 8.0+, MySQL 5.7+
- **License**: MIT License

## 👨‍💻 About the Developer

**Payroll Management System** is developed and maintained by **Mohammad Sheikh Shahinur Rahman**.

- 🌐 **Website**: [https://shahinurrahman.com/](https://shahinurrahman.com/)
- 📧 **Email**: contact@shahinurrahman.com
- 💼 **LinkedIn**: [shahinur-rahman](https://linkedin.com/in/shahinur-rahman)
- 🐙 **GitHub**: Professional developer specializing in full-stack PHP applications

### About This Project

This Payroll Management System is a complete, production-ready solution designed for organizations of all sizes. It combines modern web technologies with enterprise-grade security and reliability.

**Key Contributions:**
- Complete payroll processing and salary management
- Advanced PDF generation with A4 formatting and company branding
- Comprehensive reporting and analytics
- Progressive Web App (PWA) support
- Enterprise-grade security features
- Unit testing and code quality standards

## 🎯 Production Deployment

### Before Going Live
1. Change all default passwords
2. Configure HTTPS
3. Set up proper database backups
4. Configure error logging
5. Test all functionality thoroughly
6. Set up monitoring and alerts

### Performance Optimization
1. Enable PHP OPcache
2. Configure MySQL query cache
3. Use CDN for static assets
4. Implement proper caching strategies
5. Optimize database queries

---

**Note**: This system is designed for production use and includes comprehensive security features. Always follow security best practices and keep the system updated.
#   P a y r o l l - M a n a g e m e n t - S y s t e m  
 