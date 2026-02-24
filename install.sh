#!/bin/bash
# Installation Script for CyberSecurity Audit Platform
# Run this script to set up the database and initial configuration

echo "========================================"
echo "CyberSecurity Audit Platform Installer"
echo "========================================"
echo ""

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Check if MySQL is available
if ! command -v mysql &> /dev/null; then
    echo -e "${RED}Error: MySQL is not installed or not in PATH${NC}"
    echo "Please install MySQL and try again."
    exit 1
fi

echo -e "${YELLOW}Database Setup${NC}"
echo ""

# Prompt for database credentials
read -p "MySQL username (default: root): " DB_USER
DB_USER=${DB_USER:-root}
read -sp "MySQL password: " DB_PASS
echo ""
read -p "Database name (default: cybersecurity_audit): " DB_NAME
DB_NAME=${DB_NAME:-cybersecurity_audit}

echo ""
echo "Creating database..."

# Create database and import schema
mysql -u "$DB_USER" -p"$DB_PASS" -e "CREATE DATABASE IF NOT EXISTS $DB_NAME;"
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Database created successfully${NC}"
else
    echo -e "${RED}✗ Failed to create database${NC}"
    exit 1
fi

echo "Importing schema..."
mysql -u "$DB_USER" -p"$DB_PASS" "$DB_NAME" < config/database.sql
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Schema imported successfully${NC}"
else
    echo -e "${RED}✗ Failed to import schema${NC}"
    exit 1
fi

echo ""
echo -e "${YELLOW}Configuration Update${NC}"
echo ""

# Update database configuration
read -p "Update database configuration file? (y/n): " UPDATE_CONFIG
if [ "$UPDATE_CONFIG" = "y" ] || [ "$UPDATE_CONFIG" = "Y" ]; then
    # Create backup
    cp config/database.php config/database.php.bak
    
    # Update config file
    cat > config/database.php << EOF
<?php
/**
 * Database Configuration
 * AI-Assisted Cybersecurity Risk Assessment & Security Audit Platform
 */

return [
    'host' => 'localhost',
    'database' => '$DB_NAME',
    'username' => '$DB_USER',
    'password' => '$DB_PASS',
    'charset' => 'utf8mb4',
    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
];
EOF
    echo -e "${GREEN}✓ Configuration updated${NC}"
fi

echo ""
echo -e "${YELLOW}Directory Permissions${NC}"

# Create uploads directory if it doesn't exist
mkdir -p assets/uploads
chmod 755 assets/uploads
echo -e "${GREEN}✓ Uploads directory created${NC}"

echo ""
echo "========================================"
echo -e "${GREEN}Installation Complete!${NC}"
echo "========================================"
echo ""
echo "Default login credentials:"
echo "  Username: admin"
echo "  Password: Admin@123"
echo ""
echo "Please change the default password after first login!"
echo ""
echo -e "${YELLOW}Next Steps:${NC}"
echo "1. Update config/app.php with your base URL"
echo "2. (Optional) Set OPENAI_API_KEY for AI features"
echo "3. Access the application at http://localhost/mini-project"
echo ""
