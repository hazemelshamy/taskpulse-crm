# TaskPulse WP Task Logger (WordPress Plugin)

A custom, lightweight, production-ready WordPress companion plugin designed to stream operational events and uncaught PHP exceptions asynchronously to the **TaskPulse CRM** system with zero frontend latency.

---

## 🚀 Key Features

1. **Non-Blocking Webhook Pipeline:** Uses asynchronous, non-blocking HTTP requests (`blocking => false`) so website visitors experience 0ms overhead during content publishing or checkout operations.
2. **Automated Error & Exception Catching:** Intercepts unhandled PHP `Throwable` exceptions, shutdown fatal errors, and `wp_die()` triggers with complete stack traces, request context, and deduplication throttling (15-minute cooldown).
3. **Comprehensive Action Tracking:** Automatically records human-initiated changes (Post/Page/CPT saves, status transitions, trashing/restoration, navigation menu updates, term taxonomies, media uploads, and Elementor editor saves).
4. **Two-Way Resolution Callback:** Exposes a secure REST API endpoint (`/wp-json/wp-task-logger/v1/task-status`) that updates post metadata and purges page/object caches (WP Super Cache, W3 Total Cache, WP Rocket, LiteSpeed) when tasks are resolved in the CRM.
5. **Team Member Synchronization:** One-click sync and real-time profile hooks that propagate WordPress authors and administrators to the CRM as assignable team members.
6. **Security & Replay Attack Defense:** Signs all outgoing and verifies incoming payloads via HMAC-SHA256 with timestamp validation (5-minute max drift tolerance).

---

## 🛠️ Installation & Setup

1. Copy the `plugins/wp-task-logger` directory to your WordPress `wp-content/plugins/` directory:
   ```bash
   cp -r plugins/wp-task-logger /path/to/wordpress/wp-content/plugins/
   ```
2. Log in to your WordPress Admin dashboard and navigate to **Plugins > Installed Plugins**.
3. Locate **TaskPulse WP Task Logger** and click **Activate**.
4. Go to **Settings > TaskPulse CRM Logger**:
   - Set **CRM API Base URL** (e.g. `https://crm.example.com/api/v1`).
   - Set **Sanctum Bearer Token / Webhook Secret** (matching `WP_WEBHOOK_SECRET` in your Laravel `.env`).
   - Click **Save CRM Settings**.
5. Click **Send Test Webhook Ping** to verify network connectivity.
6. Click **Sync Users to CRM Now** to export your team members to the CRM board.
