# HR Management System - Backup & Restore Guide

## Overview

This document covers backup and restore procedures for the HR Management System, including database backups, file backups, and disaster recovery procedures.

## What Needs to Be Backed Up

### 1. Database (Critical)

The MySQL/MariaDB database contains all application data:
- Users, roles, permissions
- Tracks, memberships, staff assignments
- Sessions, attendance records
- Adjustments (bonuses/minuses)
- Warning requests and warnings
- Termination requests
- Meetings and attendees
- Audit logs
- Evidence attachments metadata

### 2. File Uploads (Critical)

Evidence attachments are stored in `storage/app` (outside the public directory). These must be backed up.

### 3. Configuration (Important)

- `.env` file (contains database credentials, mail settings, encryption keys)
- `config/` directory (if customized)

### 4. Source Code (Version Controlled)

The application code is in Git. You can redeploy from the repository, but you will lose:
- Uploaded evidence files
- Database data
- `.env` configuration

## Backup Procedures

### Option 1: Full System Backup (Recommended)

Create a comprehensive backup script:

```bash
#!/bin/bash
# backup_hrms.sh
set -e

BACKUP_DIR="/backups/hrms"
DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_FILE="hrms_backup_${DATE}"

# Create backup directory
mkdir -p "$BACKUP_DIR"

# 1. Database Backup
echo "Backing up database..."
mysqldump -u root hr_system > "$BACKUP_DIR/database.sql"

# Optional: Compress database
gzip "$BACKUP_DIR/database.sql"

# 2. File Uploads Backup
echo "Backing up file uploads..."
tar -czf "$BACKUP_DIR/storage.tar.gz" -C /var/www/hr-system storage/app

# 3. Configuration Backup
echo "Backing up configuration..."
tar -czf "$BACKUP_DIR/config.tar.gz" -C /var/www/hr-system .env config/

# 4. Create archive
tar -czf "${BACKUP_FILE}.tar.gz" -C "$BACKUP_DIR" database.sql.gz storage.tar.gz config.tar.gz

# 5. Clean up temporary files
rm -rf "$BACKUP_DIR"

echo "Backup complete: ${BACKUP_FILE}.tar.gz"
```

### Option 2: Database-Only Backup

For frequent backups (e.g., hourly):

```bash
#!/bin/bash
mysqldump -u root hr_system | gzip > "/backups/hrms/db_$(date +%Y%m%d_%H%M%S).sql.gz"
```

### Option 3: Automated with Cron (Linux)

Add to crontab (`crontab -e`):

```bash
# Daily full backup at 2:00 AM
0 2 * * * /path/to/backup_hrms.sh

# Hourly database backup
0 * * * * mysqldump -u root hr_system | gzip > /backups/hrms/db_hourly_$(date +%Y%m%d_%H%M).sql.gz

# Daily retention cleanup (keep 30 days)
0 3 * * * find /backups/hrms -name "*.tar.gz" -mtime +30 -delete
0 4 * * * find /backups/hrms -name "db_*.sql.gz" -mtime +7 -delete
```

### Windows (XAMPP) Backup

Create a batch file `backup_hrms.bat`:

```batch
@echo off
set BACKUP_DIR=C:\Backups\HRMS
set DATE=%DATE:~10,4%%DATE:~4,2%%DATE:~7,2%_%TIME:~0,2%%TIME:~3,2%%TIME:~6,2%
set BACKUP_FILE=hrms_backup_%DATE%

mkdir "%BACKUP_DIR%"

:: Database backup
"C:\xampp\mysql\bin\mysqldump.exe" -u root hr_system > "%BACKUP_DIR%\database.sql"

:: File uploads backup
"C:\Program Files\7-Zip\7z.exe" a "%BACKUP_DIR%\storage.zip" "C:\xampp\htdocs\HR System\storage\app\*"

:: Configuration backup
"C:\Program Files\7-Zip\7z.exe" a "%BACKUP_DIR%\config.zip" "C:\xampp\htdocs\HR System\.env" "C:\xampp\htdocs\HR System\config\*"

:: Create final archive
"C:\Program Files\7-Zip\7z.exe" a "%BACKUP_DIR%\%BACKUP_FILE%.zip" "%BACKUP_DIR%\database.sql" "%BACKUP_DIR%\storage.zip" "%BACKUP_DIR%\config.zip"

:: Clean up
del "%BACKUP_DIR%\database.sql"
del "%BACKUP_DIR%\storage.zip"
del "%BACKUP_DIR%\config.zip"

echo Backup complete: %BACKUP_FILE%.zip
```

Schedule with Windows Task Scheduler to run daily.

## Restore Procedures

### Full System Restore

#### Step 1: Prepare the Environment

1. Install the HRMS application code from Git:
   ```bash
   git clone <repository-url>
   cd "HR System"
   composer install --no-dev -o
   ```

2. Create the database:
   ```bash
   mysql -u root -e "CREATE DATABASE hr_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```

#### Step 2: Restore Database

```bash
mysql -u root hr_system < database.sql
```

If the backup was compressed:
```bash
gunzip -c database.sql.gz | mysql -u root hr_system
```

#### Step 3: Restore File Uploads

```bash
tar -xzf storage.tar.gz -C /var/www/hr-system
```

Or on Windows:
```batch
"C:\Program Files\7-Zip\7z.exe" x storage.zip -o"C:\xampp\htdocs\HR System\storage\app\"
```

#### Step 4: Restore Configuration

```bash
tar -xzf config.tar.gz -C /var/www/hr-system
```

Or on Windows:
```batch
"C:\Program Files\7-Zip\7z.exe" x config.zip -o"C:\xampp\htdocs\HR System\"
```

#### Step 5: Set Permissions

```bash
chmod -R 775 storage bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod 640 .env
chown root:www-data .env
```

#### Step 6: Generate Application Key (if missing)

```bash
php artisan key:generate
```

#### Step 7: Verify

```bash
php artisan migrate --status
vendor/bin/phpunit
```

Then access the application and verify data integrity.

## Retention Policy

### Recommended Retention Schedule

| Backup Type | Frequency | Retention |
|-------------|-----------|-----------|
| Full system | Daily | 30 days |
| Database only | Hourly | 7 days |
| Weekly full | Weekly | 12 weeks |
| Monthly full | Monthly | 12 months |

### Automated Cleanup

Add cleanup to your backup script or cron:

```bash
# Keep daily backups for 30 days
find /backups/hrms -name "*.tar.gz" -mtime +30 -delete

# Keep hourly DB backups for 7 days
find /backups/hrms -name "db_*.sql.gz" -mtime +7 -delete

# Keep weekly backups for 12 weeks
find /backups/weekly -name "*.tar.gz" -mtime +84 -delete

# Keep monthly backups for 12 months
find /backups/monthly -name "*.tar.gz" -mtime +365 -delete
```

## Disaster Recovery Scenarios

### Scenario 1: Database Corruption

1. Stop the application (put in maintenance mode):
   ```bash
   php artisan down
   ```

2. Restore database from the most recent backup:
   ```bash
   mysql -u root hr_system < database_backup.sql
   ```

3. Bring application back online:
   ```bash
   php artisan up
   ```

4. Verify data integrity by checking key tables:
   ```sql
   SELECT COUNT(*) FROM users;
   SELECT COUNT(*) FROM sessions;
   SELECT COUNT(*) FROM attendances;
   ```

### Scenario 2: Complete Server Loss

1. Provision a new server with the same OS and software stack
2. Install the HRMS application from Git
3. Restore database from the most recent backup
4. Restore file uploads from the most recent backup
5. Restore `.env` configuration
6. Run `php artisan key:generate` if the key was not backed up
7. Update DNS to point to the new server
8. Test all critical functions

### Scenario 3: Accidental Data Deletion

If data was accidentally deleted or modified:

1. Identify when the deletion occurred
2. Restore the database to a point before the deletion
3. Export the missing data
4. Import the missing data into the current database
5. Verify data integrity

### Scenario 4: Lost `.env` File

If `.env` is lost:

1. Create a new `.env` from `.env.example`
2. Generate a new application key:
   ```bash
   php artisan key:generate
   ```
3. Re-enter database credentials, mail settings, and other configuration
4. Note: All existing encrypted data (if any) will be unreadable with a new key

## Verification Checklist

After any restore operation, verify:

- [ ] Application loads without errors
- [ ] Login works with existing credentials
- [ ] All user accounts are present
- [ ] All tracks are present
- [ ] Sessions and attendance records are intact
- [ ] Adjustments (bonuses/minuses) are present
- [ ] Warning requests and warnings are intact
- [ ] Termination requests are intact
- [ ] Audit logs are present
- [ ] Evidence attachments are accessible
- [ ] Email functionality works (test password reset)

## Monitoring Backup Health

### Daily Verification Script

```bash
#!/bin/bash
# verify_backup.sh

BACKUP_FILE="/backups/hrms/latest.tar.gz"

if [ ! -f "$BACKUP_FILE" ]; then
    echo "ERROR: Backup file not found!" | mail -s "HRMS Backup Failed" admin@example.com
    exit 1
fi

# Verify backup integrity
tar -tzf "$BACKUP_FILE" > /dev/null 2>&1

if [ $? -eq 0 ]; then
    echo "Backup verification passed"
else
    echo "ERROR: Backup file is corrupted!" | mail -s "HRMS Backup Corrupted" admin@example.com
    exit 1
fi
```

### Test Restore Procedure

Test restores monthly:

1. Restore backup to a staging server
2. Run the full test suite:
   ```bash
   vendor/bin/phpunit
   ```
3. Verify critical user journeys:
   - Login/logout
   - User management
   - Session creation and attendance recording
   - Warning/termination request workflow
   - Audit log viewing

## Emergency Contacts

| Role | Name | Contact |
|------|------|---------|
| System Administrator | | |
| Database Administrator | | |
| Application Developer | | |
| Vendor Support | | |
