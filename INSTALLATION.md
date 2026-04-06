# Payroll & Salary Slip Management System - Installation Guide

## 🚀 Quick Start

This is a complete Payroll Management System built with PHP, MySQL, and Bootstrap 5. It's fully compatible with cPanel hosting and XAMPP.

## 📋 System Requirements

- **PHP**: 7.4 or higher
- **MySQL**: 5.7 or higher (or MariaDB 10.2+)
- **Web Server**: Apache/Nginx
- **Browser**: Modern browsers (Chrome, Firefox, Safari, Edge)
- **Extensions**: PHP PDO, MySQL, GD (for image processing)

## 🛠️ Installation Steps

### Step 1: Download and Extract

1. Download the project files
2. Extract to your web server directory:
   - **For XAMPP**: `C:\xampp\htdocs\install\`
   - **For cPanel**: Upload to `public_html/install/`

### Step 2: Database Setup

1. **Create Database**:
   - Open phpMyAdmin (XAMPP) or cPanel MySQL Databases
   - Create a new database named `payroll_system`

2. **Import Schema**:
   - Import the `database.sql` file into your database
   - This will create all required tables and sample data

### Step 3: Configure Database Connection

1. Open `includes/db.php`
2. Update the database credentials:

```php
define('DB_HOST', 'localhost');     // Your database host
define('DB_NAME', 'payroll_system'); // Your database name
define('DB_USER', 'your_username');  // Your database username
define('DB_PASS', 'your_password');  // Your database password
```

### Step 4: Set Up File Permissions

Create the uploads directory and set permissions:

```bash
# For Linux/cPanel
mkdir uploads/photos
chmod 755 uploads
chmod 755 uploads/photos

# For Windows/XAMPP
# Create folders manually and ensure write permissions
```

### Step 5: Install domPDF (Optional - for PDF generation)

If you want PDF functionality:

1. Download domPDF from: https://github.com/dompdf/dompdf
2. Extract to `pdf/dompdf/` directory
3. Ensure the directory structure is: `pdf/dompdf/autoload.inc.php`

### Step 6: Access the System

1. Open your browser
2. Navigate to: `http://localhost/install/` (XAMPP) or `https://yourdomain.com/install/` (cPanel)

## 🔐 Default Login Credentials

### Admin Access
- **Username**: `admin`
- **Password**: `admin123`

### Employee Access
- **Username**: `EMP001`
- **Password**: `emp123`

## 📁 Project Structure

```
install/
├── admin/                 # Admin panel files
│   ├── dashboard.php     # Admin dashboard
│   ├── employees.php     # Employee management
│   ├── add-employee.php  # Add new employee
│   ├── salaries.php      # Salary management
│   └── generate-slip.php # Generate salary slips
├── employee/             # Employee portal files
│   ├── dashboard.php     # Employee dashboard
│   └── view-slip.php     # View salary slips
├── assets/               # CSS, JS, images
│   ├── css/style.css     # Custom styles
│   └── js/script.js      # JavaScript functions
├── includes/             # Core files
│   ├── db.php           # Database connection
│   ├── header.php       # Common header
│   └── footer.php       # Common footer
├── pdf/                  # PDF generation
│   ├── generate.php     # PDF generator
│   └── dompdf/          # domPDF library
├── uploads/              # File uploads
│   └── photos/          # Employee photos
├── database.sql          # Database schema
├── login.php            # Login page
├── logout.php           # Logout handler
├── index.php            # Main entry point
└── INSTALLATION.md      # This file
```

## 🎯 Features Overview

### Admin Features
- ✅ Employee Management (Add, Edit, Delete)
- ✅ Salary Management with Auto-calculation
- ✅ Bulk Salary Slip Generation
- ✅ PDF Export with Professional Design
- ✅ Reports and Analytics
- ✅ Audit Trail
- ✅ Export to CSV/Excel

### Employee Features
- ✅ Self-service Portal
- ✅ View Personal Salary History
- ✅ Download Salary Slips
- ✅ Salary Trend Charts
- ✅ Profile Management

### System Features
- ✅ Responsive Design (Mobile-friendly)
- ✅ Role-based Access Control
- ✅ Secure Authentication
- ✅ Professional UI/UX
- ✅ Print-friendly Layouts
- ✅ Email Integration Ready

## 🔧 Configuration Options

### Email Settings (Optional)
To enable email functionality, configure in `includes/db.php`:

```php
// Email configuration
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
```

### Company Information
Update company details in `pdf/generate.php`:

```php
// Company details
$company_name = "Your Company Name";
$company_address = "Your Company Address";
$company_phone = "Your Company Phone";
$company_email = "your-email@company.com";
```

## 🚨 Security Considerations

1. **Change Default Passwords**: Update admin and employee passwords after first login
2. **Database Security**: Use strong database passwords
3. **File Permissions**: Ensure proper file permissions (755 for directories, 644 for files)
4. **HTTPS**: Use HTTPS in production for secure data transmission
5. **Regular Backups**: Backup database and files regularly

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**:
   - Check database credentials in `includes/db.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **PDF Generation Not Working**:
   - Ensure domPDF is properly installed
   - Check PHP memory limit (increase if needed)
   - Verify write permissions on uploads directory

3. **Image Upload Issues**:
   - Check uploads directory permissions
   - Verify PHP upload settings in php.ini
   - Ensure GD extension is enabled

4. **Page Not Found (404)**:
   - Check .htaccess file (if using Apache)
   - Verify file paths and permissions
   - Ensure mod_rewrite is enabled

### PHP Configuration

Add to your `php.ini`:

```ini
upload_max_filesize = 10M
post_max_size = 10M
max_execution_time = 300
memory_limit = 256M
```

## 📞 Support

For technical support or questions:
- Check the documentation
- Review error logs
- Ensure all requirements are met
- Test with default credentials first

## 🔄 Updates

To update the system:
1. Backup your database and files
2. Download the latest version
3. Replace files (except uploads and custom configurations)
4. Run any database migration scripts if provided
5. Test thoroughly

## 📄 License

This project is provided as-is for educational and commercial use.

---

**Happy Payroll Management! 🎉**
