# Deployment Runbook - Payroll Management System v2.0.0

This runbook provides step-by-step instructions for deploying the Payroll Management System to production environments.

## 🚀 Pre-Deployment Checklist

### Environment Requirements
- [ ] **Server**: Ubuntu 20.04+ / CentOS 8+ / Debian 11+
- [ ] **PHP**: 8.0 or higher
- [ ] **MySQL**: 5.7 or higher
- [ ] **Web Server**: Apache 2.4+ or Nginx
- [ ] **SSL Certificate**: Let's Encrypt or commercial certificate
- [ ] **Domain**: Configured and pointing to server
- [ ] **DNS**: Properly configured

### Server Preparation
- [ ] **System Updates**: `sudo apt update && sudo apt upgrade -y`
- [ ] **Firewall**: Configure UFW or iptables
- [ ] **SSH Security**: Key-based authentication only
- [ ] **User Setup**: Create dedicated user for application
- [ ] **Directory Structure**: Set up application directories

## 📦 Deployment Methods

### Method 1: Manual Deployment

#### Step 1: Server Setup
```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install required packages
sudo apt install -y apache2 mysql-server php8.0 php8.0-mysql php8.0-mbstring php8.0-xml php8.0-curl php8.0-gd php8.0-zip php8.0-opcache composer git unzip

# Enable Apache modules
sudo a2enmod rewrite ssl headers

# Restart Apache
sudo systemctl restart apache2
```

#### Step 2: Database Setup
```bash
# Secure MySQL installation
sudo mysql_secure_installation

# Create database and user
sudo mysql -u root -p
```

```sql
CREATE DATABASE payroll_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'payroll_user'@'localhost' IDENTIFIED BY 'strong_password_here';
GRANT ALL PRIVILEGES ON payroll_system.* TO 'payroll_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

#### Step 3: Application Deployment
```bash
# Create application directory
sudo mkdir -p /var/www/payroll-system
sudo chown $USER:$USER /var/www/payroll-system

# Clone or upload application
cd /var/www/payroll-system
git clone https://github.com/yourusername/payroll-system.git .

# Install dependencies
composer install --no-dev --optimize-autoloader

# Set up environment
cp .env.example .env
nano .env  # Configure with production settings
```

#### Step 4: Configure Environment
```bash
# Edit .env file with production settings
DB_HOST=localhost
DB_NAME=payroll_system
DB_USER=payroll_user
DB_PASS=strong_password_here

APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

# Security settings
SESSION_LIFETIME=3600
CSRF_TOKEN_LIFETIME=3600
PASSWORD_MIN_LENGTH=8
LOGIN_MAX_ATTEMPTS=5
LOGIN_LOCKOUT_TIME=900
```

#### Step 5: Database Migration
```bash
# Run database setup
php setup-database.php

# Run migrations
php migrate.php migrate

# Verify migration status
php migrate.php status
```

#### Step 6: File Permissions
```bash
# Set proper permissions
sudo chown -R www-data:www-data /var/www/payroll-system
sudo chmod -R 755 /var/www/payroll-system
sudo chmod -R 775 /var/www/payroll-system/uploads
sudo chmod -R 775 /var/www/payroll-system/backups
sudo chmod -R 775 /var/www/payroll-system/cache
sudo chmod -R 775 /var/www/payroll-system/temp
sudo chmod 660 /var/www/payroll-system/.env
```

#### Step 7: Apache Configuration
```bash
# Create virtual host
sudo nano /etc/apache2/sites-available/payroll-system.conf
```

```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com
    DocumentRoot /var/www/payroll-system
    
    <Directory /var/www/payroll-system>
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/payroll-error.log
    CustomLog ${APACHE_LOG_DIR}/payroll-access.log combined
</VirtualHost>
```

```bash
# Enable site and restart Apache
sudo a2ensite payroll-system.conf
sudo systemctl restart apache2
```

#### Step 8: SSL Certificate (Let's Encrypt)
```bash
# Install Certbot
sudo apt install -y certbot python3-certbot-apache

# Obtain SSL certificate
sudo certbot --apache -d yourdomain.com -d www.yourdomain.com

# Test auto-renewal
sudo certbot renew --dry-run
```

### Method 2: Docker Deployment

#### Step 1: Install Docker
```bash
# Install Docker and Docker Compose
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
sudo usermod -aG docker $USER

# Install Docker Compose
sudo curl -L "https://github.com/docker/compose/releases/download/v2.20.0/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
sudo chmod +x /usr/local/bin/docker-compose
```

#### Step 2: Create Docker Compose File
```yaml
# docker-compose.yml
version: '3.8'

services:
  web:
    image: php:8.0-apache
    container_name: payroll-web
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./:/var/www/html
      - ./docker/apache.conf:/etc/apache2/sites-available/000-default.conf
    depends_on:
      - db
    environment:
      - DB_HOST=db
      - DB_NAME=payroll_system
      - DB_USER=payroll_user
      - DB_PASS=strong_password_here

  db:
    image: mysql:8.0
    container_name: payroll-db
    environment:
      MYSQL_DATABASE: payroll_system
      MYSQL_USER: payroll_user
      MYSQL_PASSWORD: strong_password_here
      MYSQL_ROOT_PASSWORD: root_password_here
    volumes:
      - mysql_data:/var/lib/mysql
      - ./docker/init.sql:/docker-entrypoint-initdb.d/init.sql

  phpmyadmin:
    image: phpmyadmin/phpmyadmin
    container_name: payroll-phpmyadmin
    ports:
      - "8080:80"
    environment:
      PMA_HOST: db
      PMA_USER: payroll_user
      PMA_PASSWORD: strong_password_here
    depends_on:
      - db

volumes:
  mysql_data:
```

#### Step 3: Deploy with Docker
```bash
# Build and start containers
docker-compose up -d

# Install dependencies
docker-compose exec web composer install --no-dev --optimize-autoloader

# Run migrations
docker-compose exec web php migrate.php migrate
```

## 🔧 Post-Deployment Configuration

### Security Hardening
```bash
# Configure PHP settings
sudo nano /etc/php/8.0/apache2/php.ini
```

```ini
# Security settings
expose_php = Off
display_errors = Off
log_errors = On
error_log = /var/log/php_errors.log
max_execution_time = 30
memory_limit = 256M
upload_max_filesize = 10M
post_max_size = 10M
session.cookie_httponly = 1
session.cookie_secure = 1
session.use_strict_mode = 1
```

### Performance Optimization
```bash
# Enable OPcache
sudo nano /etc/php/8.0/apache2/conf.d/10-opcache.ini
```

```ini
opcache.enable=1
opcache.memory_consumption=128
opcache.interned_strings_buffer=8
opcache.max_accelerated_files=4000
opcache.revalidate_freq=2
opcache.fast_shutdown=1
```

### Backup Configuration
```bash
# Create backup script
sudo nano /usr/local/bin/backup-payroll.sh
```

```bash
#!/bin/bash
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/payroll-system"
DB_BACKUP="$BACKUP_DIR/db_backup_$DATE.sql"
FILES_BACKUP="$BACKUP_DIR/files_backup_$DATE.tar.gz"

# Create backup directory
mkdir -p $BACKUP_DIR

# Database backup
mysqldump -u payroll_user -p'strong_password_here' payroll_system > $DB_BACKUP

# Files backup
tar -czf $FILES_BACKUP /var/www/payroll-system/uploads /var/www/payroll-system/backups

# Keep only last 7 days of backups
find $BACKUP_DIR -name "*.sql" -mtime +7 -delete
find $BACKUP_DIR -name "*.tar.gz" -mtime +7 -delete

echo "Backup completed: $DATE"
```

```bash
# Make executable and add to cron
sudo chmod +x /usr/local/bin/backup-payroll.sh
sudo crontab -e
# Add: 0 2 * * * /usr/local/bin/backup-payroll.sh
```

## 📊 Monitoring Setup

### Log Monitoring
```bash
# Configure log rotation
sudo nano /etc/logrotate.d/payroll-system
```

```
/var/log/payroll-*.log {
    daily
    missingok
    rotate 52
    compress
    delaycompress
    notifempty
    create 644 www-data www-data
}
```

### Health Check Script
```bash
# Create health check
sudo nano /usr/local/bin/health-check.sh
```

```bash
#!/bin/bash
URL="https://yourdomain.com/health.php"
RESPONSE=$(curl -s -o /dev/null -w "%{http_code}" $URL)

if [ $RESPONSE -ne 200 ]; then
    echo "Health check failed: $RESPONSE" | mail -s "Payroll System Alert" admin@yourdomain.com
fi
```

## 🔄 Update Procedures

### Application Updates
```bash
# Create update script
sudo nano /usr/local/bin/update-payroll.sh
```

```bash
#!/bin/bash
cd /var/www/payroll-system

# Backup before update
/usr/local/bin/backup-payroll.sh

# Pull latest changes
git pull origin main

# Install dependencies
composer install --no-dev --optimize-autoloader

# Run migrations
php migrate.php migrate

# Clear cache
rm -rf cache/*

# Restart services
sudo systemctl restart apache2

echo "Update completed successfully"
```

### Database Updates
```bash
# Run migrations
php migrate.php migrate

# Verify migration status
php migrate.php status

# Rollback if needed
php migrate.php rollback
```

## 🚨 Troubleshooting

### Common Issues

#### Database Connection Issues
```bash
# Check MySQL status
sudo systemctl status mysql

# Check connection
mysql -u payroll_user -p payroll_system

# Check logs
sudo tail -f /var/log/mysql/error.log
```

#### Apache Issues
```bash
# Check Apache status
sudo systemctl status apache2

# Check configuration
sudo apache2ctl configtest

# Check logs
sudo tail -f /var/log/apache2/error.log
```

#### PHP Issues
```bash
# Check PHP version
php -v

# Check PHP modules
php -m

# Check PHP logs
sudo tail -f /var/log/php_errors.log
```

### Performance Issues
```bash
# Check server resources
htop
df -h
free -h

# Check Apache performance
sudo apache2ctl -M
sudo apache2ctl -S
```

## 📋 Verification Checklist

### Post-Deployment Tests
- [ ] **Application Access**: Can access login page
- [ ] **Database Connection**: All database operations work
- [ ] **File Uploads**: Can upload employee photos
- [ ] **PDF Generation**: Salary slips generate correctly
- [ ] **Email Functionality**: Notifications work (if configured)
- [ ] **SSL Certificate**: HTTPS works correctly
- [ ] **Backup System**: Automated backups run successfully
- [ ] **Performance**: Response times under 2 seconds
- [ ] **Security**: All security features working

### Security Verification
- [ ] **CSRF Protection**: Forms include CSRF tokens
- [ ] **SQL Injection**: Prepared statements used
- [ ] **XSS Protection**: Output properly escaped
- [ ] **File Upload Security**: Only allowed file types
- [ ] **Session Security**: Secure session configuration
- [ ] **Password Security**: Strong password requirements

## 📞 Support Information

### Emergency Contacts
- **System Administrator**: admin@yourdomain.com
- **Database Administrator**: dba@yourdomain.com
- **Security Team**: security@yourdomain.com

### Documentation
- **User Manual**: /docs/user-manual.pdf
- **Admin Guide**: /docs/admin-guide.pdf
- **API Documentation**: /docs/api.html

### Monitoring Tools
- **Server Monitoring**: htop, iotop, netstat
- **Application Monitoring**: Custom health checks
- **Database Monitoring**: MySQL slow query log
- **Security Monitoring**: Fail2ban, audit logs

---

**Note**: This runbook should be updated with your specific domain names, passwords, and configuration details before use in production.
