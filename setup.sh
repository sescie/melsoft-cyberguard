#!/bin/bash

# ============================================================
#   MELSOFT CyberGuard - Automated Setup Script
# ============================================================

set -e

BOLD="\033[1m"
GREEN="\033[0;32m"
YELLOW="\033[1;33m"
RED="\033[0;31m"
CYAN="\033[0;36m"
NC="\033[0m"

echo ""
echo -e "${BOLD}${CYAN}╔══════════════════════════════════════════╗${NC}"
echo -e "${BOLD}${CYAN}║      MELSOFT CyberGuard — Setup          ║${NC}"
echo -e "${BOLD}${CYAN}╚══════════════════════════════════════════╝${NC}"
echo ""

# ── Step 1: Check PHP ────────────────────────────────────────
echo -e "${BOLD}[1/8] Checking PHP version...${NC}"
if ! command -v php &>/dev/null; then
  echo -e "${RED}✗ PHP is not installed. Please install PHP 8.2+.${NC}"
  exit 1
fi
PHP_VER=$(php -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;")
echo -e "${GREEN}✓ PHP $PHP_VER found.${NC}"

# ── Step 2: Check Composer ───────────────────────────────────
echo -e "${BOLD}[2/8] Checking Composer...${NC}"
if ! command -v composer &>/dev/null; then
  echo -e "${RED}✗ Composer is not installed. Install from https://getcomposer.org${NC}"
  exit 1
fi
echo -e "${GREEN}✓ Composer found.${NC}"

# ── Step 3: Check Node.js ────────────────────────────────────
echo -e "${BOLD}[3/8] Checking Node.js...${NC}"
if ! command -v node &>/dev/null; then
  echo -e "${RED}✗ Node.js is not installed. Please install Node.js 18+.${NC}"
  exit 1
fi
NODE_VER=$(node -v)
echo -e "${GREEN}✓ Node $NODE_VER found.${NC}"

# ── Step 4: Install PHP dependencies ─────────────────────────
echo -e "${BOLD}[4/8] Installing PHP dependencies (composer install)...${NC}"
composer install --no-interaction --prefer-dist --optimize-autoloader
echo -e "${GREEN}✓ PHP dependencies installed.${NC}"

# ── Step 5: Environment setup ────────────────────────────────
echo -e "${BOLD}[5/8] Setting up .env file...${NC}"
if [ ! -f .env ]; then
  cp .env.example .env
  echo -e "${GREEN}✓ .env file created from .env.example.${NC}"
else
  echo -e "${YELLOW}⚠ .env already exists, skipping copy.${NC}"
fi

# Generate app key
php artisan key:generate --ansi
echo -e "${GREEN}✓ Application key generated.${NC}"

# ── Step 6: Database setup ───────────────────────────────────
echo -e "${BOLD}[6/8] Configuring database...${NC}"

DB_CONNECTION=$(grep '^DB_CONNECTION' .env | cut -d '=' -f2 | tr -d '[:space:]')

if [ "$DB_CONNECTION" = "sqlite" ]; then
  DB_FILE=$(grep '^DB_DATABASE' .env | cut -d '=' -f2 | tr -d '[:space:]')
  if [ -z "$DB_FILE" ] || [ "$DB_FILE" = "database/database.sqlite" ]; then
    touch database/database.sqlite
    echo -e "${GREEN}✓ SQLite database file created.${NC}"
  fi
fi

echo -e "Running migrations..."
php artisan migrate --force
echo -e "${GREEN}✓ Database migrated.${NC}"

echo -e "Seeding demo data..."
php artisan db:seed --force
echo -e "${GREEN}✓ Demo data seeded (admin@melsoft.com / password).${NC}"

# ── Step 7: Install Node dependencies & build ────────────────
echo -e "${BOLD}[7/8] Installing Node.js dependencies...${NC}"
npm install
echo -e "${GREEN}✓ Node dependencies installed.${NC}"

echo -e "${BOLD}Building frontend assets...${NC}"
npm run build
echo -e "${GREEN}✓ Frontend assets built.${NC}"

# ── Step 8: Storage link ─────────────────────────────────────
echo -e "${BOLD}[8/8] Creating storage symlink...${NC}"
php artisan storage:link 2>/dev/null || true
echo -e "${GREEN}✓ Storage linked.${NC}"

# ── Done ─────────────────────────────────────────────────────
echo ""
echo -e "${BOLD}${GREEN}╔══════════════════════════════════════════╗${NC}"
echo -e "${BOLD}${GREEN}║        Setup Complete! 🎉                ║${NC}"
echo -e "${BOLD}${GREEN}╚══════════════════════════════════════════╝${NC}"
echo ""
echo -e "${BOLD}To start the development server:${NC}"
echo ""
echo -e "  ${CYAN}php artisan serve${NC}           (Laravel backend)"
echo -e "  ${CYAN}npm run dev${NC}                 (Vite frontend, optional for dev)"
echo ""
echo -e "${BOLD}Then open:${NC} ${CYAN}http://localhost:8000${NC}"
echo ""
echo -e "${BOLD}Login credentials:${NC}"
echo -e "  Email:    ${CYAN}admin@melsoft.com${NC}"
echo -e "  Password: ${CYAN}password${NC}"
echo ""
echo -e "${BOLD}Ingest API token (for enterprise systems):${NC}"
echo -e "  Set ${CYAN}CYBERGUARD_INGEST_TOKEN${NC} in your .env to a secure value."
echo ""
