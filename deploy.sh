#!/bin/bash

# Pourify Water Delivery System - Deployment Script
# Version: 1.0.0

set -e  # Exit on any error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuration
DB_NAME="pourify_db"
DB_USER="root"
DB_PASS=""
APP_DIR=$(pwd)
BASE_URL="http://localhost/pourify-app"

# Logging functions
log_info() {
    echo -e "${BLUE}[INFO]${NC} $1"
}

log_success() {
    echo -e "${GREEN}[SUCCESS]${NC} $1"
}

log_warning() {
    echo -e "${YELLOW}[WARNING]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Print banner
print_banner() {
    echo -e "${BLUE}"
    cat << "BANNER"
    ___                  ___                 
   /   |  ____  ____    /   |  ____  __  __ 
  / /| | / __ \/ __ \  / /| | / __ \/ / / /
 / ___ |/ / / / /_/ / / ___ |/ /_/ / /_/ / 
/_/  |_/_/ /_/\____/ /_/  |_/ .___/\__, /  
                           /_/    /____/   
BANNER
    echo -e "${NC}"
    echo "Water Delivery Management System"
    echo "================================="
    echo ""
}

# Check system requirements
check_requirements() {
    log_info "Checking system requirements..."
    
    # Check PHP
    if ! command -v php &> /dev/null; then
        log_error "PHP is not installed or not in PATH"
        log_info "Please install PHP 8.0 or higher:"
        log_info "Ubuntu/Debian: sudo apt install php php-mysql php-curl php-json"
        log_info "CentOS/RHEL: sudo yum install php php-mysqlnd php-json"
        exit 1
    fi
    
    PHP_VERSION=$(php -r "echo PHP_VERSION;")
    log_success "PHP $PHP_VERSION detected"
    
    # Check MySQL
    if ! command -v mysql &> /dev/null; then
        log_error "MySQL client is not installed or not in PATH"
        log_info "Please install MySQL client:"
        log_info "Ubuntu/Debian: sudo apt install mysql-client"
        log_info "CentOS/RHEL: sudo yum install mysql"
        exit 1
    fi
    
    # Check if MySQL server is running
    if ! mysql -u"$DB_USER" ${DB_PASS:+-p"$DB_PASS"} -e "SELECT 1;" &> /dev/null; then
        log_error "Cannot connect to MySQL server"
        log_info "Please ensure MySQL server is running and accessible"
        exit 1
    fi
    
    log_success "MySQL server is accessible"
    
    # Check for web server
    if command -v apache2 &> /dev/null || command -v nginx &> /dev/null; then
        log_success "Web server detected"
    else
        log_warning "No web server (Apache/Nginx) detected. You'll need to install one for production use."
    fi
    
    # Check for required PHP extensions
    REQUIRED_EXTENSIONS=("pdo_mysql" "json" "session")
    for ext in "${REQUIRED_EXTENSIONS[@]}"; do
        if php -m | grep -i "$ext" &> /dev/null; then
            log_success "PHP extension: $ext"
        else
            log_error "PHP extension $ext is not installed"
            exit 1
        fi
    done
}

# Create database and tables
setup_database() {
    log_info "Setting up database..."
    
    # Create database
    if mysql -u"$DB_USER" ${DB_PASS:+-p"$DB_PASS"} -e "CREATE DATABASE IF NOT EXISTS \`$DB_NAME\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;" 2>/dev/null; then
        log_success "Database '$DB_NAME' created or already exists"
    else
        log_error "Failed to create database '$DB_NAME'"
        exit 1
    fi
    
    # Create tables
    log_info "Creating database tables..."
    
    SQL_FILE="$APP_DIR/database/schema.sql"
    if [ ! -f "$SQL_FILE" ]; then
        log_error "Database schema file not found: $SQL_FILE"
        log_info "Creating database schema file..."
        create_database_schema
    fi
    
    if mysql -u"$DB_USER" ${DB_PASS:+-p"$DB_PASS"} "$DB_NAME" < "$SQL_FILE" 2>/dev/null; then
        log_success "Database tables created successfully"
    else
        log_error "Failed to create database tables"
        exit 1
    fi
}

# Create database schema file if it doesn't exist
create_database_schema() {
    mkdir -p "$APP_DIR/database"
    
    cat > "$APP_DIR/database/schema.sql" << 'EOF'
-- Pourify Database Schema
SET FOREIGN_KEY_CHECKS=0;

-- Users table with role-based access
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    phone VARCHAR(15) UNIQUE NOT NULL,
    user_type ENUM('customer', 'delivery_boy') NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Customer profiles
CREATE TABLE IF NOT EXISTS customer_profiles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    full_name VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    colony VARCHAR(100) NOT NULL,
    expected_consumption ENUM('5-10', '11-20', '20+'),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Delivery boy profiles
CREATE TABLE IF NOT EXISTS delivery_boy_profiles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    full_name VARCHAR(100) NOT NULL,
    colonies JSON,
    filter_plant VARCHAR(100),
    capacity INT,
    is_available BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Filter plants
CREATE TABLE IF NOT EXISTS filter_plants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    colonies_covered JSON
);

-- Orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT,
    delivery_boy_id INT NULL,
    quantity INT NOT NULL,
    filter_plant VARCHAR(100),
    colony VARCHAR(100),
    status ENUM('pending', 'accepted', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    accepted_at TIMESTAMP NULL,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (delivery_boy_id) REFERENCES users(id)
);

-- Notifications table
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    order_id INT,
    type VARCHAR(50),
    title VARCHAR(255),
    message TEXT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert sample filter plants
INSERT IGNORE INTO filter_plants (name, address, colonies_covered) VALUES
('Pure Water Plant - Downtown', '123 Main Street, Downtown', '["Downtown", "City Center", "Business District"]'),
('Aqua Fresh - Northside', '456 North Avenue, Northside', '["Northside", "Green Valley", "Hillside"]'),
('Crystal Clear - East End', '789 East Road, East End', '["East End", "Riverside", "Lakeview"]');

-- Insert sample users (password: 123456 for all)
INSERT IGNORE INTO users (phone, user_type, password_hash) VALUES
('+1234567890', 'customer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('+1234567891', 'delivery_boy', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('+1234567892', 'customer', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Insert sample profiles
INSERT IGNORE INTO customer_profiles (user_id, full_name, address, colony, expected_consumption) VALUES
(1, 'John Smith', '123 Main Street, Apt 4B', 'Downtown', '11-20'),
(3, 'Sarah Johnson', '456 Oak Avenue', 'Northside', '5-10');

INSERT IGNORE INTO delivery_boy_profiles (user_id, full_name, colonies, filter_plant, capacity) VALUES
(2, 'Mike Delivery', '["Downtown", "City Center"]', 'Pure Water Plant - Downtown', 50);

SET FOREIGN_KEY_CHECKS=1;
EOF

    log_success "Database schema file created: $SQL_FILE"
}

# Create configuration file
create_config() {
    log_info "Creating configuration file..."
    
    CONFIG_FILE="$APP_DIR/includes/config.php"
    
    if [ -f "$CONFIG_FILE" ]; then
        log_warning "Configuration file already exists: $CONFIG_FILE"
        read -p "Do you want to overwrite it? (y/N): " -n 1 -r
        echo
        if [[ ! $REPLY =~ ^[Yy]$ ]]; then
            log_info "Skipping configuration file creation"
            return
        fi
    fi
    
    # Get database credentials interactively
    echo
    log_info "Please provide database configuration:"
    read -p "Database host [localhost]: " db_host
    db_host=${db_host:-localhost}
    
    read -p "Database user [root]: " db_user
    db_user=${db_user:-root}
    
    read -s -p "Database password: " db_pass
    echo
    
    read -p "Application base URL [$BASE_URL]: " app_base_url
    app_base_url=${app_base_url:-$BASE_URL}
    
    # Create config file
    cat > "$CONFIG_FILE" << EOF
<?php
// Database configuration
define('DB_HOST', '${db_host}');
define('DB_NAME', '${DB_NAME}');
define('DB_USER', '${db_user}');
define('DB_PASS', '${db_pass}');

// Application settings
define('APP_NAME', 'Pourify Water Delivery');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '${app_base_url}');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
session_start();

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Security headers
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
?>
EOF

    log_success "Configuration file created: $CONFIG_FILE"
}

# Set file permissions
set_permissions() {
    log_info "Setting file permissions..."
    
    # Make directories writable if needed
    chmod 755 "$APP_DIR"
    chmod 755 "$APP_DIR/includes"
    chmod 755 "$APP_DIR/assets"
    chmod 755 "$APP_DIR/api"
    
    # Config file should be readable but not writable by web server
    chmod 644 "$APP_DIR/includes/config.php"
    
    # Make sure cache and upload directories are writable (if they exist)
    if [ -d "$APP_DIR/cache" ]; then
        chmod 755 "$APP_DIR/cache"
    fi
    if [ -d "$APP_DIR/uploads" ]; then
        chmod 755 "$APP_DIR/uploads"
    fi
    
    log_success "File permissions set"
}

# Create .htaccess file for Apache
create_htaccess() {
    log_info "Creating .htaccess file for Apache..."
    
    cat > "$APP_DIR/.htaccess" << 'EOF'
# Apache configuration for AquaDrop
RewriteEngine On

# Security headers
Header always set X-Content-Type-Options nosniff
Header always set X-Frame-Options DENY
Header always set X-XSS-Protection "1; mode=block"

# Prevent access to sensitive files
<Files "*.php">
    Order Allow,Deny
    Deny from all
</Files>

<Files "index.php">
    Order Allow,Deny
    Allow from all
</Files>

<Files "config.php">
    Order Allow,Deny
    Deny from all
</Files>

# Rewrite rules for clean URLs
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [QSA,L]

# Gzip compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/plain
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/xml
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE application/xml
    AddOutputFilterByType DEFLATE application/xhtml+xml
    AddOutputFilterByType DEFLATE application/rss+xml
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/x-javascript
</IfModule>

# Cache control
<IfModule mod_expires.c>
    ExpiresActive On
    ExpiresByType image/jpg "access plus 1 month"
    ExpiresByType image/jpeg "access plus 1 month"
    ExpiresByType image/gif "access plus 1 month"
    ExpiresByType image/png "access plus 1 month"
    ExpiresByType text/css "access plus 1 month"
    ExpiresByType application/pdf "access plus 1 month"
    ExpiresByType text/javascript "access plus 1 month"
    ExpiresByType text/html "access plus 600 seconds"
</IfModule>
EOF

    log_success ".htaccess file created"
}

# Test the installation
test_installation() {
    log_info "Testing installation..."
    
    # Test PHP syntax
    if ! php -l "$APP_DIR/includes/config.php" > /dev/null; then
        log_error "PHP syntax error in config.php"
        exit 1
    fi
    
    # Test database connection
    if ! mysql -u"$DB_USER" ${DB_PASS:+-p"$DB_PASS"} "$DB_NAME" -e "SELECT COUNT(*) FROM users;" &> /dev/null; then
        log_error "Database connection test failed"
        exit 1
    fi
    
    log_success "Installation tests passed"
}

# Display completion message
show_completion() {
    echo
    echo -e "${GREEN}"
    echo "╔══════════════════════════════════════════════════════════════╗"
    echo "║                   DEPLOYMENT COMPLETED!                     ║"
    echo "╠══════════════════════════════════════════════════════════════╣"
    echo "║                                                              ║"
    echo "║  Pourify has been successfully deployed!                    ║"
    echo "║                                                              ║"
    echo "║  Next steps:                                                ║"
    echo "║   1. Ensure your web server is configured properly          ║"
    echo "║   2. Point your web server to: $APP_DIR    ║"
    echo "║   3. Access the application in your browser                 ║"
    echo "║                                                              ║"
    echo "║  Default test accounts:                                     ║"
    echo "║    Customer:    +1234567890 / 123456                        ║"
    echo "║    Delivery Boy: +1234567891 / 123456                       ║"
    echo "║                                                              ║"
    echo "║  Support: Contact your system administrator                 ║"
    echo "║                                                              ║"
    echo "╚══════════════════════════════════════════════════════════════╝"
    echo -e "${NC}"
    echo
}

# Main deployment function
main() {
    print_banner
    
    log_info "Starting Pourify deployment..."
    log_info "Application directory: $APP_DIR"
    
    # Check if running as root
    if [ "$EUID" -eq 0 ]; then
        log_warning "Running as root user. This is not recommended for security reasons."
        read -p "Continue anyway? (y/N): " -n 1 -r
        echo
        if [[ ! $REPLY =~ ^[Yy]$ ]]; then
            log_info "Deployment cancelled"
            exit 0
        fi
    fi
    
    # Check requirements
    check_requirements
    
    # Get database password if not set
    if [ -z "$DB_PASS" ]; then
        read -s -p "Enter MySQL root password (leave empty if no password): " DB_PASS
        echo
    fi
    
    # Execute deployment steps
    setup_database
    create_config
    set_permissions
    create_htaccess
    test_installation
    
    # Show completion message
    show_completion
}

# Help function
show_help() {
    echo "Usage: $0 [OPTIONS]"
    echo
    echo "Deploy Pourify Water Delivery Management System"
    echo
    echo "OPTIONS:"
    echo "  -h, --help          Show this help message"
    echo "  -d, --db-name NAME  Set database name (default: pourify_db)"
    echo "  -u, --db-user USER  Set database user (default: root)"
    echo "  -p, --db-pass PASS  Set database password"
    echo "  --url URL           Set application base URL"
    echo "  --no-interactive    Run without user interaction"
    echo
    echo "EXAMPLES:"
    echo "  $0                          # Interactive deployment"
    echo "  $0 --db-user myuser --db-pass mypass  # Non-interactive"
    echo "  $0 --help                   # Show this help"
}

# Parse command line arguments
while [[ $# -gt 0 ]]; do
    case $1 in
        -h|--help)
            show_help
            exit 0
            ;;
        -d|--db-name)
            DB_NAME="$2"
            shift 2
            ;;
        -u|--db-user)
            DB_USER="$2"
            shift 2
            ;;
        -p|--db-pass)
            DB_PASS="$2"
            shift 2
            ;;
        --url)
            BASE_URL="$2"
            shift 2
            ;;
        --no-interactive)
            NO_INTERACTIVE=1
            shift
            ;;
        *)
            log_error "Unknown option: $1"
            show_help
            exit 1
            ;;
    esac
done

# Run main function
main "$@"