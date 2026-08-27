# TaskPulse CRM & WordPress Automated Logging Engine

[![Laravel 11](https://img.shields.io/badge/Laravel-11.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Vue 3](https://img.shields.io/badge/Vue.js-3.x-4FC08D?style=for-the-badge&logo=vuedotjs&logoColor=white)](https://vuejs.org)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.x-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![WordPress](https://img.shields.io/badge/WordPress-Plugin-21759B?style=for-the-badge&logo=wordpress&logoColor=white)](https://wordpress.org)
[![Laravel Reverb](https://img.shields.io/badge/Laravel_Reverb-Realtime-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com/docs/11.x/reverb)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg?style=for-the-badge)](https://opensource.org/licenses/MIT)

**TaskPulse CRM** is an enterprise-grade, high-concurrency Task Management and Operational Incident Logging Engine tailored for mission-critical web applications and WordPress ecosystems.

It seamlessly unifies interactive **Kanban Board Workflows** with an **Asynchronous Webhook Ingestion Pipeline** that captures live operational events, content updates, and uncaught PHP exceptions with 0ms frontend latency.

---

## 🏛️ Architecture & Data Flow

```mermaid
sequenceDiagram
    autonumber
    actor Visitor as Website Visitor / Editor
    participant WP as WordPress (wp-task-logger)
    participant CRM_API as Laravel API (/api/v1/webhooks)
    participant Queue as Redis / Database Queue
    participant Reverb as Laravel Reverb (WebSockets)
    participant SPA as Vue 3 Kanban Dashboard
    actor Team as CRM Team Member

    Visitor->>WP: Performs action / encounters runtime exception
    Note over WP: Asynchronous non-blocking HTTP dispatch (0ms visitor impact)
    WP-->>CRM_API: POST payload + HMAC-SHA256 signature + timestamp
    CRM_API->>CRM_API: Verify HMAC-SHA256 & replay attack defense (drift <= 300s)
    CRM_API-->>WP: HTTP 202 Accepted (Immediate return)
    CRM_API->>Queue: Dispatch ProcessWordPressWebhookJob

    Queue->>Queue: Deduplicate & auto-classify (Error vs Auto-Log)
    Queue->>Reverb: Broadcast TaskUpdatedEvent
    Reverb-->>SPA: Live WebSocket push (Board auto-updates)

    Team->>SPA: Drags task to "Done" / Resolves issue
    SPA->>CRM_API: PATCH /api/v1/tasks/{id}/status (status: done)
    CRM_API->>Queue: Dispatch SyncTaskStatusToWordPressJob
    Queue-->>WP: POST /wp-json/wp-task-logger/v1/task-status (Signed callback)
    Note over WP: Flushes WP Object / Page Caches & updates post meta
```

---

## ✨ Key Features

- **⚡ 202 Non-Blocking Ingestion Pipeline:** Ingests external WordPress events and runtime exceptions, immediately acknowledging requests with `HTTP 202 Accepted` to eliminate web request blocking.
- **🛡️ Replay Attack & Signature Defense:** All incoming webhooks are validated using cryptographic `HMAC-SHA256` signatures and dynamic timestamp verification (strictly discarding requests older than 300 seconds).
- **🔄 Live Multi-User Kanban Sync:** Fully reactive Vue 3 Kanban board powered by **Laravel Reverb WebSockets** with instant status transitions, drag-and-drop orchestration, and multi-user broadcast synchronicity.
- **🔍 Intelligent Deduplication & Stack Trace Visualizer:** Groups duplicate exceptions within active triage cycles and presents formatted stack traces with expandable file frames and request metadata.
- **🧹 Automated Retention Engine:** Automated scheduler (`tasks:prune-logs`) purges legacy operational logs older than 180 days in chunks to maintain optimal query performance.
- **🔌 Companion WordPress Plugin:** Drop-in WordPress plugin (`plugins/wp-task-logger`) with connection diagnostics, human-initiated event observers, and one-click team member synchronization.

---

## 📂 Repository Structure

```
taskpulse-crm/
├── app/
│   ├── Console/Commands/       # Data retention & daily digest schedulers
│   ├── Events/                 # Real-time WebSocket broadcast events
│   ├── Http/Controllers/       # API and Authentication controllers
│   ├── Http/Middleware/        # HMAC-SHA256 & Replay attack middleware
│   ├── Jobs/                   # Asynchronous queue workers & 2-way sync
│   ├── Models/                 # Task and User Eloquent models
│   └── Notifications/          # Critical alert email notifications
├── config/                     # Application, queue, reverb, & mail configurations
├── database/                   # Migrations, seeders, and factories
├── plugins/
│   └── wp-task-logger/         # Production-ready WordPress companion plugin
│       ├── wp-task-logger.php
│       ├── includes/           # Dispatcher, Error Handler, Event Tracker, Webhook Receiver
│       └── admin/              # WordPress Admin settings & connection diagnostics
├── resources/
│   ├── js/                     # Vue 3 SPA application and components
│   └── views/                  # Blade entry templates & authentication views
├── routes/                     # API, web, and console routes
├── tests/                      # Automated unit and feature test suites
├── docker-compose.yml          # Containerized setup (PHP 8.3, Nginx, MySQL, Redis)
└── README.md
```

---

## 🚀 Setup & Installation Guide

### Prerequisites
- **PHP:** >= 8.2 (extensions: `pdo_mysql`, `mbstring`, `bcmath`, `curl`, `redis`)
- **Composer:** >= 2.x
- **Node.js:** >= 18.x & NPM
- **MySQL / MariaDB:** >= 8.0

### 1. Backend Installation & Migration

```bash
# 1. Clone repository and install dependencies
composer install --optimize-autoloader --no-dev
npm install

# 2. Environment Configuration
cp .env.example .env
php artisan key:generate

# 3. Configure your database credentials in .env and run migrations
php artisan migrate --seed

# 4. Build Frontend Assets
npm run build
```

### 2. Running Queue Workers & Real-Time Server

```bash
# Start the background asynchronous queue worker
php artisan queue:work --tries=3 --backoff=5,30,120

# Start the Laravel Reverb WebSocket server
php artisan reverb:start --port=8080
```

### 3. WordPress Plugin Installation

1. Copy the `plugins/wp-task-logger` directory into your WordPress site's plugin folder:
   ```bash
   cp -r plugins/wp-task-logger /var/www/html/wp-content/plugins/
   ```
2. In WordPress Admin, navigate to **Plugins** and activate **TaskPulse WP Task Logger**.
3. Navigate to **Settings > TaskPulse CRM Logger**:
   - **CRM API Base URL:** `https://crm.example.com/api/v1`
   - **Sanctum Bearer Token / Webhook Secret:** Enter your configured `WP_WEBHOOK_SECRET`.
   - Click **Save CRM Settings**.
4. Click **Send Test Webhook Ping** to verify connectivity, then click **Sync Users to CRM Now** to populate team members.

---

## 🧪 Testing

Run the automated test suite:

```bash
php artisan test
```

---

## 📄 License

This project is open-source software licensed under the [MIT License](LICENSE).
