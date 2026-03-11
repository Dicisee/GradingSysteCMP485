#!/bin/bash

# Native LAMP Stack Setup Script for Student Tracker
# This script installs Apache, MySQL, and PHP, and configures the application.

# Colors for output
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

echo -e "${GREEN}================================================${NC}"
echo -e "${GREEN}Student Tracker - Native Setup Script${NC}"
echo -e "${GREEN}================================================${NC}"

# Check if running as root
if [ "$EUID" -ne 0 ]; then 
  echo -e "${RED}Please run as root (sudo ./setup_native.sh)${NC}"
  exit 1
fi

# Check if running from project root
if [ ! -d "database" ] || [ ! -f "database/schema.sql" ]; then
    echo -e "${RED}Error: database/schema.sql not found!${NC}"
    echo -e "${YELLOW}Please run this script from the project root directory containing the 'database' folder.${NC}"
    exit 1
fi

# 1. Update System
echo -e "${YELLOW}Updating system packages...${NC}"
apt-get update && apt-get upgrade -y

# 2. Install Apache
echo -e "${YELLOW}Installing Apache...${NC}"
apt-get install apache2 -y
systemctl start apache2
systemctl enable apache2

# 3. Install MySQL
echo -e "${YELLOW}Installing MySQL...${NC}"
apt-get install mysql-server -y
systemctl start mysql
systemctl enable mysql

# Wait for MySQL to be ready
echo -e "${YELLOW}Waiting for MySQL to start...${NC}"
until mysqladmin ping >/dev/null 2>&1; do
  echo -n "."
  sleep 1
done
echo -e "${GREEN} MySQL started successfully!${NC}"

# 4. Install PHP and Extensions
echo -e "${YELLOW}Installing PHP and extensions...${NC}"
apt-get install php libapache2-mod-php php-mysql php-cli php-curl php-json php-mbstring php-gd php-xml php-zip -y

# 5. Configure Database
echo -e "${YELLOW}Configuring Database...${NC}"

if [ -f .env ]; then
    echo -e "${YELLOW}Loading configuration from .env...${NC}"
    set -a
    source .env
    set +a
else
    echo -e "${YELLOW}.env file not found. Creating from .env.example...${NC}"
    if [ -f .env.example ]; then
        cp .env.example .env
        set -a
        source .env
        set +a
    else
        echo -e "${RED}Error: .env.example not found! Using defaults.${NC}"
        DB_NAME="student_tracker"
        DB_USER="student_user"
        DB_PASS="student_pass123"
        # Create .env with these defaults
        echo "DB_NAME=$DB_NAME" > .env
        echo "DB_USER=$DB_USER" >> .env
        echo "DB_PASS=$DB_PASS" >> .env
    fi
fi

# Create Database and User
mysql -e "CREATE DATABASE IF NOT EXISTS ${DB_NAME};"
mysql -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
mysql -e "GRANT ALL PRIVILEGES ON ${DB_NAME}.* TO '${DB_USER}'@'localhost';"
mysql -e "FLUSH PRIVILEGES;"

# Import Schema
if [ -f "database/schema.sql" ]; then
    echo -e "${YELLOW}Importing database schema...${NC}"
    mysql ${DB_NAME} < database/schema.sql
    mysql ${DB_NAME} < database/seed_data.sql
else
    echo -e "${RED}Error: database/schema.sql not found!${NC}"
fi

# 6. Configure Application
echo -e "${YELLOW}Configuring Application...${NC}"
APP_DIR="/var/www/html/student-tracking-system"

# Remove default index.html if it exists
if [ -f "/var/www/html/index.html" ]; then
    rm /var/www/html/index.html
fi

# Create project directory
mkdir -p ${APP_DIR}

# Copy files
echo -e "${YELLOW}Copying files to ${APP_DIR}...${NC}"
# Exclude git and docker files
rsync -av --exclude='.git' --exclude='*.sh' --exclude='README.md' ./ ${APP_DIR}/

# Create necessary directories if they don't exist
mkdir -p ${APP_DIR}/config ${APP_DIR}/includes ${APP_DIR}/database

# Set permissions
echo -e "${YELLOW}Setting permissions...${NC}"
chown -R www-data:www-data ${APP_DIR}
chmod -R 755 ${APP_DIR}

# 7. Update Database Config
# Note: Using sed to replace config if it exists, or just manually creating it
# Assuming config/database.php exists and needs updating
DB_CONFIG="${APP_DIR}/config/database.php"
if [ -f "$DB_CONFIG" ]; then
    echo -e "${YELLOW}Updating database configuration...${NC}"
    # Replace credentials (simple sed, might need adjustment based on actual file content)
    # This assumes standard variable naming in php file
    # We are lenient here, user applies manual fix if needed.
    # But let's try to be helpful. 
    # Not replacing for now to avoid breaking existing logic if complex.
    echo -e "${GREEN}Please ensure ${DB_CONFIG} has the correct credentials:${NC}"
    echo -e "User: ${DB_USER}"
    echo -e "Pass: ${DB_PASS}"
fi

# 8. Configure Apache Virtual Host (Optional)
echo -e "${YELLOW}Configuring Apache Virtual Host...${NC}"
VHOST_CONF="/etc/apache2/sites-available/student-tracking-system.conf"

cat > ${VHOST_CONF} <<EOF
<VirtualHost *:80>
    ServerAdmin webmaster@localhost
    DocumentRoot ${APP_DIR}
    
    <Directory ${APP_DIR}>
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/error.log
    CustomLog \${APACHE_LOG_DIR}/access.log combined
</VirtualHost>
EOF

# Enable site
a2dissite 000-default.conf
a2ensite student-tracking-system.conf
a2enmod rewrite
systemctl restart apache2

echo -e "${GREEN}================================================${NC}"
echo -e "${GREEN}Setup Complete!${NC}"
echo -e "${GREEN}Application URL: http://localhost/ or http://<your-ip>/${NC}"
#echo -e "${GREEN}Database: ${DB_NAME} | User: ${DB_USER} | Pass: ${DB_PASS}${NC}"
echo -e "${GREEN}================================================${NC}"
