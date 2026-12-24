# Project Financial Management System (PFMS)

**Version:** `v0.1.0` (`Phase 1 — Core Foundation`)  
**Stack:** Laravel 12 (PHP 8.3+) · Vue 3 · Inertia.js · Tailwind CSS · MySQL 8.4+ / MariaDB 10.6+

A production-ready unified financial management portal for **Admin** and **Accountant** roles, featuring strict project-level isolation, private attachment storage, immutable audit logging, and in-portal documentation and changelog tracking.

---

## Key Features (Phase 1)

- **Single Unified Portal (`/login`)**: One login entry point for both `admin` and `accountant` roles with rate limiting, active-account enforcement, session regeneration, and CSRF protection.
- **Role-Based Access Control (RBAC)**: Backed `UserRole` enum, `role` and `active` route middleware, and Laravel Policies enforcing HTTP `401` / `403` security boundaries.
- **Project-Isolated Financial Foundation**: Normalized InnoDB schema (`DECIMAL(15,2)` monetary columns) supporting projects, accountant assignments, fund requisitions, approvals, disbursements, expenses, private attachments, additional fund requests, fund returns, settlements, notifications, and immutable audit logs.
- **Private Attachment Storage**: Sensitive receipts and supporting files are stored on the non-public `private` disk (`storage/app/private`) and streamed only to authorized users.
- **In-Portal Documentation & Changelog**: Built-in `/documentation` and `/changelog` (Keep a Changelog + Semantic Versioning `2.0.0`) views inside the authenticated portal.

---

## Local Setup on Windows (Laragon + phpMyAdmin)

### Prerequisites

1. **Laragon** on Windows with:
   - **PHP 8.3+** (`pdo_mysql`, `mysqli`, `pdo_sqlite`, `openssl`, `mbstring`, `fileinfo`, `intl`, `bcmath`, `gd`, `sodium`, `curl`, `xml`; optionally enable `extension=zip` in `php.ini` so Composer extracts dist archives directly).
   - **MySQL 8.4+** or **MariaDB 10.6+**
   - **phpMyAdmin** (optional GUI for database management)
2. **Composer 2.x**
3. **Node.js 20+ / npm 10+**

### Step-by-Step Installation

1. **Start Laragon Services**
   - Open Laragon and click **Start All** to launch Apache/Nginx and MySQL.

2. **Create the MySQL Database (`pfms_db`)**
   - **Via phpMyAdmin**:
     1. Open `http://localhost/phpmyadmin` in your browser (default Laragon username: `root`, empty password).
     2. Click **New** in the left sidebar.
     3. Enter database name `pfms_db`, select collation `utf8mb4_unicode_ci`, and click **Create**.
   - **Or via MySQL CLI (Laragon Terminal / PowerShell)**:
     ```powershell
     mysql -u root -e "CREATE DATABASE IF NOT EXISTS pfms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
     ```

3. **Configure Environment Variables**
   - Ensure `.env` exists (copy `.env.example` to `.env` if needed) and verify the MySQL connection settings:
     ```dotenv
     APP_NAME="Project Financial Management System"
     APP_URL=http://localhost

     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=pfms_db
     DB_USERNAME=root
     DB_PASSWORD=

     SESSION_DRIVER=file
     CACHE_STORE=file
     QUEUE_CONNECTION=sync
     ```

4. **Install Dependencies**
   ```powershell
   composer install
   npm install
   ```
   *(If `zip` is not enabled globally in `php.ini`, you can run `php -d extension=zip composer.phar install`.)*

5. **Generate Application Key (if empty)**
   ```powershell
   php artisan key:generate
   ```

6. **Run Migrations & Seeders** *(available once core schema migrations are in place)*
   ```powershell
   php artisan migrate:fresh --seed
   ```

7. **Build Frontend Assets**
   ```powershell
   npm run build
   ```
   For active frontend hot-reloading during development, run `npm run dev`.

8. **Serve the Application**
   - **Laragon Virtual Host**: Point Laragon's document root to the project's `public/` directory (e.g., `http://pfms.test` or `http://localhost`).
   - **Or Artisan Dev Server**:
     ```powershell
     php artisan serve
     ```
     Then visit `http://127.0.0.1:8000`.

---

## Running Automated Tests

Tests use an isolated in-memory SQLite database configured in `phpunit.xml` so your local MySQL data is never modified during test runs:

```powershell
php artisan test
```

---

## Security Notes

- **Private Files**: Never link `storage/app/private` inside `public/`. All sensitive expense attachments are served through authenticated, policy-checked controller routes with `X-Content-Type-Options: nosniff`.
- **Sessions & CSRF**: State-changing routes require valid CSRF tokens. Login regenerates the session ID, and logout invalidates the session and regenerates the CSRF token.
