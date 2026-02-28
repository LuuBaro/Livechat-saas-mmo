#!/bin/bash

# Live Chat SaaS - Automated Setup Script
# This script automates the entire setup process

set -e  # Exit on error

echo "========================================="
echo "  Live Chat SaaS - Automated Setup"
echo "========================================="
echo ""

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Function to print colored output
print_success() {
    echo -e "${GREEN}✓ $1${NC}"
}

print_error() {
    echo -e "${RED}✗ $1${NC}"
}

print_info() {
    echo -e "${YELLOW}ℹ $1${NC}"
}

# Check if PostgreSQL is installed
print_info "Checking PostgreSQL installation..."
if ! command -v psql &> /dev/null; then
    print_error "PostgreSQL is not installed!"
    echo "Please install PostgreSQL first:"
    echo "  Ubuntu/Debian: sudo apt install postgresql postgresql-contrib"
    echo "  macOS: brew install postgresql"
    exit 1
fi
print_success "PostgreSQL is installed"

# Check if Python is installed
print_info "Checking Python installation..."
if ! command -v python3 &> /dev/null; then
    print_error "Python 3 is not installed!"
    exit 1
fi
print_success "Python 3 is installed"

# Step 1: Database Setup
echo ""
echo "========================================="
echo "Step 1: Setting up PostgreSQL Database"
echo "========================================="

read -p "Enter PostgreSQL username (default: postgres): " DB_USER
DB_USER=${DB_USER:-postgres}

read -sp "Enter PostgreSQL password: " DB_PASSWORD
echo ""

read -p "Enter database name (default: livechat_saas): " DB_NAME
DB_NAME=${DB_NAME:-livechat_saas}

print_info "Creating database..."
PGPASSWORD=$DB_PASSWORD psql -U $DB_USER -h localhost -c "CREATE DATABASE $DB_NAME;" 2>/dev/null || print_info "Database already exists"

print_info "Importing database schema..."
PGPASSWORD=$DB_PASSWORD psql -U $DB_USER -h localhost -d $DB_NAME -f database_complete.sql > /dev/null 2>&1
print_success "Database schema imported successfully"

# Step 2: Backend Setup
echo ""
echo "========================================="
echo "Step 2: Setting up Python Backend"
echo "========================================="

cd backend

# Create virtual environment if it doesn't exist
if [ ! -d "venv" ]; then
    print_info "Creating Python virtual environment..."
    python3 -m venv venv
    print_success "Virtual environment created"
fi

# Activate virtual environment
print_info "Activating virtual environment..."
source venv/bin/activate

# Install dependencies
print_info "Installing Python dependencies..."
pip install -q -r requirements.txt
print_success "Dependencies installed"

# Create .env file
if [ ! -f ".env" ]; then
    print_info "Creating .env file..."
    cp .env.example .env
    
    # Update .env with user's database credentials
    sed -i "s/DB_USER=.*/DB_USER=$DB_USER/" .env
    sed -i "s/DB_PASSWORD=.*/DB_PASSWORD=$DB_PASSWORD/" .env
    sed -i "s/DB_NAME=.*/DB_NAME=$DB_NAME/" .env
    
    # Generate random secret key
    SECRET_KEY=$(python3 -c "import secrets; print(secrets.token_urlsafe(32))")
    sed -i "s/SECRET_KEY=.*/SECRET_KEY=$SECRET_KEY/" .env
    
    print_success ".env file created and configured"
else
    print_info ".env file already exists"
fi

# Create necessary directories
mkdir -p uploads logs
print_success "Backend setup complete"

cd ..

# Step 3: Frontend Setup
echo ""
echo "========================================="
echo "Step 3: Setting up PHP Frontend"
echo "========================================="

cd frontend

# Update database config
if [ -f "config/database.php" ]; then
    print_info "Updating PHP database configuration..."
    sed -i "s/define('DB_USER', '.*');/define('DB_USER', '$DB_USER');/" config/database.php
    sed -i "s/define('DB_PASSWORD', '.*');/define('DB_PASSWORD', '$DB_PASSWORD');/" config/database.php
    sed -i "s/define('DB_NAME', '.*');/define('DB_NAME', '$DB_NAME');/" config/database.php
    print_success "PHP configuration updated"
fi

cd ..

# Final Summary
echo ""
echo "========================================="
echo "  Setup Complete! 🎉"
echo "========================================="
echo ""
print_success "Database: $DB_NAME created and populated"
print_success "Backend: Configured and ready"
print_success "Frontend: Configured and ready"
echo ""
echo "Default Accounts:"
echo "  Admin:  admin@livechat.com / Admin@123"
echo "  Owner:  owner1@company.com / Owner@123"
echo "  Agent:  agent1@genzfashion.com / Agent@123"
echo ""
echo "Next Steps:"
echo "  1. Start Backend:  cd backend && source venv/bin/activate && python main.py"
echo "  2. Start Frontend: cd frontend && php -S localhost:8080"
echo "  3. Open Browser:   http://localhost:8080/login.php"
echo ""
echo "API Documentation: http://localhost:8000/docs"
echo "========================================="
