#!/bin/bash

# Native Lamp Stack Management Script
# Requires sudo/root privileges for most operations.

# Colors
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Database Credentials
if [ -f .env ]; then
    export $(cat .env | xargs)
else
    echo -e "${RED}Error: .env file not found! Please copy .env.example to .env and configure it.${NC}"
    exit 1
fi

# Fallback defaults if not in .env (optional, but safer to rely on .env)
DB_USER=${DB_USER:-"student_user"}
DB_PASS=${DB_PASS:-"student_pass123"}
DB_NAME=${DB_NAME:-"student_tracker"}

# Check root
check_root() {
    if [ "$EUID" -ne 0 ]; then
        echo -e "${RED}Please run as root (sudo ./native_scripts.sh)${NC}"
        exit 1
    fi
}

start_services() {
    echo -e "${YELLOW}Starting services...${NC}"
    systemctl start apache2
    systemctl start mysql
    echo -e "${GREEN}Services started.${NC}"
}

stop_services() {
    echo -e "${YELLOW}Stopping services...${NC}"
    systemctl stop apache2
    systemctl stop mysql
    echo -e "${GREEN}Services stopped.${NC}"
}

restart_services() {
    echo -e "${YELLOW}Restarting services...${NC}"
    systemctl restart apache2
    systemctl restart mysql
    echo -e "${GREEN}Services restarted.${NC}"
}

view_logs() {
    echo -e "${YELLOW}Viewing Apache Error Logs (Ctrl+C to exit)...${NC}"
    tail -f /var/log/apache2/error.log
}

access_logs() {
    echo -e "${YELLOW}Viewing Apache Access Logs (Ctrl+C to exit)...${NC}"
    tail -f /var/log/apache2/access.log
}

backup_database() {
    echo -e "${YELLOW}Backing up database...${NC}"
    TIMESTAMP=$(date +%Y%m%d_%H%M%S)
    BACKUP_FILE="backup_${TIMESTAMP}.sql"
    
    mysqldump -u ${DB_USER} -p${DB_PASS} ${DB_NAME} > ${BACKUP_FILE}
    
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}Database backed up to ${BACKUP_FILE}${NC}"
    else
        echo -e "${RED}Backup failed! check credentials.${NC}"
    fi
}

restore_database() {
    echo -e "${YELLOW}Restore Database${NC}"
    read -p "Enter backup file path: " FILE_PATH
    
    if [ ! -f "$FILE_PATH" ]; then
        echo -e "${RED}File not found!${NC}"
        return
    fi
    
    echo -e "${YELLOW}Restoring from $FILE_PATH...${NC}"
    mysql -u ${DB_USER} -p${DB_PASS} ${DB_NAME} < "$FILE_PATH"
    
    if [ $? -eq 0 ]; then
        echo -e "${GREEN}Database restored successfully.${NC}"
    else
        echo -e "${RED}Restore failed!${NC}"
    fi
}

mysql_cli() {
    echo -e "${YELLOW}Entering MySQL CLI...${NC}"
    mysql -u ${DB_USER} -p${DB_PASS} ${DB_NAME}
}

show_menu() {
    echo "================================"
    echo "Native Management Menu"
    echo "================================"
    echo "1. Start Services"
    echo "2. Stop Services"
    echo "3. Restart Services"
    echo "4. View Error Logs"
    echo "5. View Access Logs"
    echo "6. Backup Database"
    echo "7. Restore Database"
    echo "8. MySQL CLI"
    echo "9. Exit"
    echo "================================"
}

# Main
check_root

while true; do
    show_menu
    read -p "Select an option: " choice
    case $choice in
        1) start_services ;;
        2) stop_services ;;
        3) restart_services ;;
        4) view_logs ;;
        5) access_logs ;;
        6) backup_database ;;
        7) restore_database ;;
        8) mysql_cli ;;
        9) exit 0 ;;
        *) echo "Invalid option" ;;
    esac
    echo ""
    read -p "Press Enter to continue..."
done
