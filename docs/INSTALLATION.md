# HR Management System - Installation Guide

## Overview

This document covers the installation of the HR Management System (HRMS) on a local development environment using XAMPP (Apache, MySQL/MariaDB, PHP).

## System Requirements

- **PHP**: 8.0+
- **Composer**: 2.0+
- **Database**: MySQL 5.7+ or MariaDB 10.2+
- **Node.js**: 14+ (for asset compilation, optional)
- **Web Server**: Apache with mod_rewrite or Nginx

## Step 1: Install Dependencies

### PHP & Composer

Ensure PHP 8.0+ is installed with the following extensions:
- bcmath, ctype, curl, dom, fileinfo, filter, gd, iconv, intl, json, mbstring, openssl, pdo, pdo_mysql, tokenizer, xml, zip, zlib

Install Composer from https://getcomposer.org/

### Node.js (Optional)

Install Node.js 14+ from https://nodejs.org/ (only needed for frontend asset compilation)

## Step 2: Clone the Repository

```bash
git clone <repository-url>
cd "HR System"
```

## Step 3: Install PHP Dependencies

```bash
composer install --no-dev -o
```

For development (includes PHPUnit and testing tools):

```bash
composer install
```

## Step 4: Configure Environment

Copy the example environment file:

```bash
copy .env.example .env
```

Edit `.env` and configure the following:

```env
APP_NAME="HR Management System"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hr_system
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@example.com
MAIL_FROM_NAME="HR Management System"
```

**Important:** Never commit `.env` to version control. It contains sensitive configuration.

## Step 5: Generate Application Key

```bash
php artisan key:generate
```

## Step 6: Run Migrations and Seeders

```bash
php artisan migrate --seed
```

This will:
1. Create all database tables
2. Seed 10 roles (BOD, Campus Director, Vice Campus Director, Technical High Board, Operational High Board, Technical Board / Instructor, Operational Board / Manager, Operational Board / Vice Manager, HR Manager, HR Member)
3. Seed 18 permissions
4. Seed 14 tracks (Back-End, C++, Competition, Cybersecurity, Database, Events Management, Flutter, Front-End, HR, Marketing, Media and Photography, Network, Software Testing, UI/UX)

## Step 7: Create the First Administrator

After seeding, no user accounts exist. Create the first administrator account using the bootstrap command:

```bash
php artisan hr:bootstrap --name="Administrator" --email="admin@example.com" --password="SecurePassword123"
```

**Security Notes:**
- The first account is created with the **BOD** (Board of Directors) role, which has full access to all system features.
- The password is never logged or displayed again after creation.
- After the first account exists, web registration is disabled. Additional accounts must be created through the administrative UI by users with `manage_users` and `assign_roles` permissions.

Alternatively, use the interactive mode:

```bash
php artisan hr:bootstrap
```

You will be prompted for name, email, and password.

## Step 8: Configure Web Server

### Apache (XAMPP)

Create a virtual host in `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    DocumentRoot "C:/xampp/htdocs/HR System/public"
    ServerName hrms.local
    <Directory "C:/xampp/htdocs/HR System/public">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add to `C:\Windows\System32\drivers\etc\hosts`:

```
127.0.0.1 hrms.local
```

Restart Apache via XAMPP Control Panel.

### Nginx

```nginx
server {
    listen 80;
    server_name hrms.local;
    root /var/www/hr-system/public;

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
}
```

## Step 9: Verify Installation

1. Open your browser and navigate to `http://hrms.local/login` (or your configured URL)
2. Log in with the administrator credentials created during bootstrap
3. You should see the dashboard with role-appropriate statistics and navigation

## Step 10: Run Tests (Optional)

To verify the installation:

```bash
vendor/bin/phpunit
```

Expected: 83 tests, 257 assertions, all passing.

## Troubleshooting

### Permission Errors

Ensure the `storage` and `bootstrap/cache` directories are writable by the web server:

```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache  # Linux
```

### Migration Failures

If migrations fail due to foreign key constraints, ensure foreign key checks are enabled:

```bash
php artisan migrate:fresh --seed
```

### Mail Not Working

Reset password emails are sent via the configured mail driver. In development, set `MAIL_MAILER=log` to write emails to `storage/logs/laravel.log` instead of sending actual emails.

## Next Steps

After installation:
1. Log in as the BOD administrator
2. Create additional user accounts via the Users administration page
3. Assign roles and track memberships to users
4. Create sessions and record attendance
5. Configure email settings for production notifications
