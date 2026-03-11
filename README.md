# Student Tracking System - Installation Guide

This is a student tracking system that allows universities to track student academic standings and enrollments. It is a web application that uses PHP, MySQL, and Apache to store and retrieve data. 

## Quick Start

### Way 1: Install and Deploy

When we run the setup script, it will install all the required dependencies like php, mysql, apache and set up the database tables with the seed data.

```bash
sudo chmod +x setup_native.sh
sudo ./setup_native.sh
```

and then,

```bash
sudo chmod +x native_scripts.sh
sudo ./native_scripts.sh
```

Here we have to choose the option 1 to start the services. It will automatically start the apache and mysql services.


## Way 2: Manual / Native Deployment(not recommended)

If you prefer to run the application directly on your server (LAMP stack), follow these steps.

### 1. Transfer Code to Server
Before running the setup script, you need to get the code onto your server.

**Option A: Git (Recommended)**

If your code is hosted on GitHub/GitLab:
1. Connect to your EC2 instance.
2. Install Git: `sudo apt update && sudo apt install git -y`
3. Clone your repository:

   ```bash
   git clone https://github.com/your-username/student-tracking-system.git
   cd student-tracking-system
   ```

**Option B: SCP (Direct Upload)**

Upload files from your local machine to EC2:

```bash
# Run this on your LOCAL machine
scp -i "your-key.pem" -r /path/to/student-tracking-system ubuntu@your-ec2-ip:~/
```

### 2. Automated Native Setup
Once the files are on the server and you are in the project directory:

```bash
chmod +x setup_native.sh
sudo ./setup_native.sh
```

```bash
chmod +x native_scripts.sh
sudo ./native_scripts.sh
```

Here we have to choose the option 1 to start the services. It will automatically start the apache and mysql services.

### Legacy Manual Setup Guide

Prerequisites:
- AWS EC2 instance (Ubuntu 24.04 or Amazon Linux)
- SSH access via PuTTY
- Root or sudo privileges

## Step 1: Connect to EC2 Instance
1. Open PuTTY
2. Enter your EC2 public IP address
3. Load your .ppk/.pem key file
4. Connect to the instance

## Step 2: Install LAMP Stack
```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install Apache
sudo apt install apache2 -y
sudo systemctl start apache2
sudo systemctl enable apache2

# Install MySQL
sudo apt install mysql-server -y
sudo mysql_secure_installation

# Install PHP
sudo apt install php libapache2-mod-php php-mysql php-cli php-curl php-json -y

# Restart Apache
sudo systemctl restart apache2
```

## Step 3: Configure MySQL
```bash
# Login to MySQL
sudo mysql -u root -p

# Create database (run if not exists)
CREATE DATABASE IF NOT EXISTS student_tracker;

# Create Root User (for remote access if needed)
CREATE USER 'root'@'%' IDENTIFIED BY 'rootpassword123';
GRANT ALL PRIVILEGES ON *.* TO 'root'@'%' WITH GRANT OPTION;
FLUSH PRIVILEGES;

# Create Application User
CREATE USER 'student_user'@'%' IDENTIFIED BY 'student_pass123';
GRANT ALL PRIVILEGES ON student_tracker.* TO 'student_user'@'%';
FLUSH PRIVILEGES;

# Exit MySQL
exit
```

## Step 4: Deploy Application Files
```bash
# Navigate to your project directory (if not already there)
# cd student-tracking-system

# Copy project files to correct location
sudo mkdir -p /var/www/html/student-tracking-system
sudo cp -r * /var/www/html/student-tracking-system/

# Create configuration directory if missing (should be copied)
# sudo mkdir -p /var/www/html/student-tracking-system/config 

# Set permissions
sudo chown -R www-data:www-data /var/www/html/student-tracking-system
sudo chmod -R 755 /var/www/html/student-tracking-system
```

## Step 5: Configure Database Connection
Edit config/database.php and update:
- $username = "student_user"
- $password = "student_pass123"

## Step 6: Import Database Schema & Seed Data
```bash
# Import Schema
sudo mysql -u root -p student_tracker < database/schema.sql

# Import Seed Data
sudo mysql -u root -p student_tracker < database/seed_data.sql
```

## Step 7: Configure Apache (Optional - Virtual Host)
```bash
sudo nano /etc/apache2/sites-available/student-tracking-system.conf
```

Add:
```apache
<VirtualHost *:80>
    ServerAdmin admin@yourdomain.com
    DocumentRoot /var/www/html/student-tracking-system
    
    <Directory /var/www/html/student-tracking-system>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog ${APACHE_LOG_DIR}/error.log
    CustomLog ${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
```

Enable site:
```bash
sudo a2dissite 000-default.conf
sudo a2ensite student-tracking-system.conf
sudo a2enmod rewrite
sudo systemctl restart apache2
```

## Step 8: Access the Application
Open browser: http://your-ec2-public-ip/

Default login:
- Email: admin@university.edu
- Password: admin123

## Security Recommendations
1. Change default admin password immediately
2. Configure firewall (ufw)
3. Set up regular backups
4. Update system regularly

## File Structure
```
student-tracking-system/
├── config/
│   └── database.php
├── includes/
│   ├── auth.php
│   ├── header.php
│   └── footer.php
├── database/
│   └── schema.sql
│   └── seed_data.sql
├── index.php
├── login.php
├── logout.php
├── dashboard.php
├── students.php
├── student_details.php
├── courses.php
├── enrollments.php
└── reports.php
└── setup_native.sh  # this is for the project setup
└── native_scripts.sh # this is for project run and monitoring
```

## Troubleshooting

- **Can't connect to MySQL**: Check credentials in `.env` file
- **Permission denied**: Run `sudo chmod -R 755` on the directory
- **Page not found**: Check Apache configuration and restart service
- **Session errors**: Ensure `/var/lib/php/sessions` has correct permissions

## Support

For issues, check Apache error logs:
```bash
sudo tail -f /var/log/apache2/error.log
```

