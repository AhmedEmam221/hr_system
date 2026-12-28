# HR Management System - Deployment Guide

## Overview

This document covers production deployment of the HR Management System, including environment configuration, security hardening, and process management.

## Pre-Deployment Checklist

- [ ] SSL certificate configured (Let's Encrypt or commercial CA)
- [ ] SMTP server configured for outgoing email
- [ ] Database backed up before deployment
- [ ] Environment variables secured (no secrets in version control)
- [ ] File permissions set correctly
- [ ] Application key generated

## Environment Configuration

### Production `.env` Settings

```env
APP_NAME="HR Management System"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://hrms.yourdomain.com

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hr_system
DB_USERNAME=hrms_user
DB_PASSWORD=strong_database_password

BROADCAST_DRIVER=log
CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=redis

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=smtp.yourdomain.com
MAIL_PORT=587
MAIL_USERNAME=smtp-user@yourdomain.com
MAIL_PASSWORD=smtp-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="HR Management System"

SESSION_DRIVER=redis
SESSION_LIFETIME=120
```

### Security-Related Settings

```env
# Force HTTPS
APP_URL=https://hrms.yourdomain.com

# Session security
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax

# CSRF protection is enabled by default in Laravel
```

## Web Server Configuration

### Apache with mod_ssl

```apache
<VirtualHost *:443>
    DocumentRoot "C:/xampp/htdocs/HR System/public"
    ServerName hrms.yourdomain.com

    SSLEngine on
    SSLCertificateFile /path/to/hrms.yourdomain.com.crt
    SSLCertificateKeyFile /path/to/hrms.yourdomain.com.key
    SSLCertificateChainFile /path/to/ca-bundle.crt

    <Directory "C:/xampp/htdocs/HR System/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    # Security headers
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options DENY
    Header always set X-XSS-Protection "1; mode=block"
    Header always set Referrer-Policy "strict-origin-when-cross-origin"
    Header always set Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; img-src 'self' data:; connect-src 'self';"
</VirtualHost>
```

### Nginx with SSL

```nginx
server {
    listen 443 ssl http2;
    server_name hrms.yourdomain.com;
    root /var/www/hr-system/public;

    ssl_certificate /path/to/hrms.yourdomain.com.crt;
    ssl_certificate_key /path/to/hrms.yourdomain.com.key;
    ssl_trusted_certificate /path/to/ca-bundle.crt;

    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES256-GCM-SHA384;
    ssl_prefer_server_ciphers off;

    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.0-fpm.sock;
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    # Security headers
    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options DENY;
    add_header X-XSS-Protection "1; mode=block";
    add_header Referrer-Policy "strict-origin-when-cross-origin";
    add_header Content-Security-Policy "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; img-src 'self' data:; connect-src 'self';";
}
```

## File Permissions

### Linux (Production)

```bash
# Set ownership
sudo chown -R www-data:www-data /var/www/hr-system
sudo chown -R www-data:www-data /var/www/hr-system/storage
sudo chown -R www-data:www-data /var/www/hr-system/bootstrap/cache

# Set permissions
sudo chmod -R 755 /var/www/hr-system
sudo chmod -R 775 /var/www/hr-system/storage
sudo chmod -R 775 /var/www/hr-system/bootstrap/cache

# Make .env readable only by root and web server
sudo chmod 640 /var/www/hr-system/.env
sudo chown root:www-data /var/www/hr-system/.env
```

### Windows (XAMPP)

Ensure the `storage` and `bootstrap/cache` directories are writable by the Apache service account.

## Queue Configuration (Optional)

For production, configure a queue worker to handle email notifications:

```bash
# Install supervisor
sudo apt install supervisor

# Create supervisor config at /etc/supervisor/conf.d/hrms-worker.conf
[program:hrms-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/hr-system/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/hr-system/storage/logs/worker.log
```

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start hrms-worker:*
```

## Scheduled Tasks

Laravel does not have scheduled tasks by default, but if you add any:

```bash
# Add to crontab
* * * * * cd /var/www/hr-system && php artisan schedule:run >> /dev/null 2>&1
```

## Security Hardening

### 1. Disable Debug Mode

Never run with `APP_DEBUG=true` in production:

```env
APP_DEBUG=false
```

### 2. Protect Sensitive Files

Ensure `.env` is not accessible via the web:

**Apache** (handled by `.htaccess` in public directory):
```
<FilesMatch "^\.env">
    Order allow,deny
    Deny from all
</FilesMatch>
```

**Nginx**:
```nginx
location ~ /\.env {
    deny all;
}
```

### 3. Disable Directory Listing

**Apache**:
```
Options -Indexes
```

**Nginx**:
```nginx
autoindex off;
```

### 4. Restrict Access to Storage

Ensure `storage/app` is not directly accessible via the web. Files are stored outside the public directory by default.

### 5. Database User Privileges

Create a dedicated database user with limited privileges:

```sql
CREATE USER 'hrms_user'@'localhost' IDENTIFIED BY 'strong_password';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, DROP, INDEX, ALTER, REFERENCES ON hr_system.* TO 'hrms_user'@'localhost';
FLUSH PRIVILEGES;
```

### 6. Enable HTTPS Redirect

Force all traffic to HTTPS:

**Apache**:
```apache
<VirtualHost *:80>
    ServerName hrms.yourdomain.com
    Redirect permanent / https://hrms.yourdomain.com/
</VirtualHost>
```

**Nginx**:
```nginx
server {
    listen 80;
    server_name hrms.yourdomain.com;
    return 301 https://$server_name$request_uri;
}
```

## Process Management

### Using Supervisor (Linux)

```bash
# Start all processes
sudo supervisorctl start all

# Check status
sudo supervisorctl status

# Restart after code changes
sudo supervisorctl restart hrms-worker:*
```

### Using Windows Service (XAMPP)

Use the XAMPP Control Panel to start/stop Apache and MySQL services.

## Backup Before Deployment

Always backup the database before deploying changes:

```bash
mysqldump -u root hr_system > hr_system_backup_$(date +%Y%m%d_%H%M%S).sql
```

## Rollback Procedure

If a deployment fails:

1. Restore the database from backup:
   ```bash
   mysql -u root hr_system < hr_system_backup_YYYYMMDD_HHMMSS.sql
   ```

2. Roll back code:
   ```bash
   git checkout <previous-commit>
   composer install --no-dev -o
   php artisan migrate --force  # Only if migrations were not part of the failure
   ```

3. Restart web server and queue workers.

## Monitoring

### Log Files

- Application: `storage/logs/laravel.log`
- Web server: Check Apache/Nginx error logs
- Queue workers: `storage/logs/worker.log`

### Health Check

Create a simple health check endpoint or monitor the `/dashboard` page for availability.

## Support

For deployment issues, check:
1. `storage/logs/laravel.log` for application errors
2. Web server error logs
3. Database connection settings in `.env`
4. File permissions on `storage` and `bootstrap/cache`
