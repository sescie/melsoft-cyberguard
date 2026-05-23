# MELSOFT CyberGuard

**Centralized Cybersecurity Monitoring System**

A full-stack, production-ready security event monitoring platform built with Laravel 11 and Vue 3. Aggregate security events from all your enterprise systems into one real-time dashboard.

---

## Features

- **Real-Time Dashboard** — Live statistics, charts, and security event feed
- **Event Ingestion API** — Enterprise systems push events via a secured REST API
- **Threat Detection** — Automatic brute-force, unauthorized access, and lockout detection
- **Alert System** — Severity-tiered alerts (Critical / High / Medium / Low) with one-click resolution
- **IP Monitor** — Track, block, and unblock IP addresses; automatic suspicious IP flagging
- **User Activity** — Per-user event history with risk scoring
- **API Documentation** — Built-in docs page with cURL and PHP examples

---

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | Laravel 11 |
| Database | SQLite (default) / PostgreSQL / MySQL |
| Frontend | Vue 3 + Vite |
| Styling | Tailwind CSS |
| Auth | Laravel Sanctum (session-based) |
| Charts | Chart.js via vue-chartjs |
| State | Pinia |
| Routing | Vue Router 4 |

---

## Quick Start

### Prerequisites

- PHP 8.2+
- Composer
- Node.js 18+
- npm

### 1. Run the setup script

```bash
bash setup.sh
```

The script will:
1. Install PHP dependencies (`composer install`)
2. Copy `.env.example` → `.env` and generate an app key
3. Run database migrations
4. Seed demo data (admin user + sample security events)
5. Install Node.js dependencies
6. Build frontend assets

### 2. Start the server

```bash
php artisan serve
```

Open **http://localhost:8000**

### 3. Log in

| Field | Value |
|---|---|
| Email | `admin@melsoft.com` |
| Password | `password` |

---

## Manual Setup (step by step)

```bash
# Install dependencies
composer install
npm install

# Environment
cp .env.example .env
php artisan key:generate

# SQLite (simplest — no database server needed)
# Default DB_CONNECTION=sqlite is already set in .env.example
touch database/database.sqlite

# OR use PostgreSQL — edit .env:
# DB_CONNECTION=pgsql
# DB_DATABASE=melsoft_cyberguard
# DB_USERNAME=postgres
# DB_PASSWORD=your_password

# Run migrations and seed demo data
php artisan migrate
php artisan db:seed

# Build frontend
npm run build

# Start server
php artisan serve
```

---

## Using the Ingest API

Enterprise systems send security events via HTTP POST:

```bash
curl -X POST http://localhost:8000/api/ingest/event \
  -H "Authorization: Bearer YOUR_INGEST_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "event_type": "failed_login",
    "username": "john.doe",
    "ip_address": "203.0.113.45",
    "source_system": "HR-Portal",
    "location": "New York, US"
  }'
```

Set your ingest token in `.env`:
```
CYBERGUARD_INGEST_TOKEN=your-secure-random-token-here
```

### Supported Event Types

| Value | Description |
|---|---|
| `failed_login` | Failed authentication attempt |
| `successful_login` | Successful authentication |
| `unauthorized_access` | Access denied to a resource |
| `password_reset` | Password reset triggered |
| `account_lockout` | Account locked after too many failures |
| `suspicious_activity` | Any other flagged activity |

---

## Detection Rules

| Rule | Trigger | Severity |
|---|---|---|
| Brute Force | 5+ failed logins from same IP | High / Critical |
| Account Lockout | Any `account_lockout` event | Medium |
| Unauthorized Access | Any `unauthorized_access` event | High |
| Blocked IP Activity | Blocked IP still generating events | Critical |

---

## Project Structure

```
melsoft-cyberguard/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/
│   │   │       ├── EventIngestController.php   # Receive events from enterprise systems
│   │   │       ├── SecurityEventController.php # List/filter events
│   │   │       ├── SecurityAlertController.php # Manage alerts
│   │   │       ├── IpAddressController.php     # Block/unblock IPs
│   │   │       ├── StatsController.php         # Dashboard stats
│   │   │       └── UserActivityController.php  # User activity summary
│   │   └── Middleware/
│   │       └── ValidateIngestToken.php         # Ingest API auth
│   ├── Models/
│   │   ├── SecurityEvent.php
│   │   ├── SecurityAlert.php
│   │   ├── IpAddress.php
│   │   └── User.php
│   └── Providers/
│       └── AppServiceProvider.php
├── config/
│   └── cyberguard.php                          # Detection rule config
├── database/
│   ├── migrations/                             # All database schemas
│   └── seeders/
│       └── DatabaseSeeder.php                  # Demo data
├── resources/
│   ├── css/app.css                             # Tailwind styles
│   └── js/
│       ├── app.js                              # Vue entrypoint
│       ├── router.js                           # Vue Router
│       ├── stores/
│       │   ├── auth.js                         # Pinia auth store
│       │   └── events.js                       # Pinia events store
│       ├── pages/
│       │   ├── LoginPage.vue
│       │   ├── DashboardLayout.vue
│       │   ├── DashboardHome.vue
│       │   ├── EventsPage.vue
│       │   ├── AlertsPage.vue
│       │   ├── IPMonitorPage.vue
│       │   ├── UsersPage.vue
│       │   ├── SettingsPage.vue
│       │   └── ApiDocsPage.vue
│       └── components/
│           ├── NavItem.vue
│           └── StatCard.vue
├── routes/
│   ├── web.php                                 # SPA catch-all
│   ├── api.php                                 # API routes
│   └── auth.php                                # Login/logout
├── setup.sh                                    # One-command setup
└── README.md
```

---

## Available API Endpoints

All endpoints require session authentication (login first) except the ingest endpoint.

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/user` | Current authenticated user |
| `GET` | `/api/stats` | Dashboard statistics |
| `GET` | `/api/events` | List security events (paginated) |
| `GET` | `/api/events/{id}` | Single event detail |
| `GET` | `/api/alerts` | List alerts |
| `PATCH` | `/api/alerts/{id}/resolve` | Resolve an alert |
| `POST` | `/api/alerts/resolve-all` | Resolve all active alerts |
| `GET` | `/api/ip-addresses` | List tracked IPs |
| `POST` | `/api/ip-addresses/block` | Block an IP |
| `POST` | `/api/ip-addresses/unblock` | Unblock an IP |
| `GET` | `/api/users/activity` | User activity summary |
| `POST` | `/api/ingest/event` | **Ingest API** — requires token |
| `POST` | `/login` | Authenticate |
| `POST` | `/logout` | Sign out |

---

## Development Mode

Run frontend with hot-reload alongside the Laravel server:

```bash
# Terminal 1
php artisan serve

# Terminal 2
npm run dev
```

---

## License

MIT © MELSOFT CyberGuard
