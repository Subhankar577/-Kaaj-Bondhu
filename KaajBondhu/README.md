# KaajBondhu — AI-Powered Local Problem Solving & Worker Connection Platform

> **"Find Solutions. Connect Locally. Work Together."**  
> *Everyday Problems? Find the Right Solution and the Right Person.*

---

## 1. Project Overview

**KaajBondhu** is a production-ready, shared-hosting-friendly web platform built for rural blocks, villages, and small towns—piloted for **Debra and nearby villages, Paschim Medinipur, West Bengal, India**, and architected to scale across districts and states in India.

It unites two connected journeys:
1. **Ask AI for a Solution (`ai-assistant.php`)** — Residents describe everyday repair or household problems in simple English or Bengali (and optionally attach a problem photograph). The server-side OpenAI integration provides cautious initial guidance, enforces strict electrical/gas/structural/water safety precautions, maps the issue to a validated database service category, and offers a one-click handoff to matching local workers.
2. **Find a Worker Directly (`find-worker.php`)** — Residents search genuine database worker profiles by service category, village, post office, block, town, district, 6-digit PIN code, expected daily wage, experience, and **confirmed date/time availability**, then contact workers according to each worker's chosen privacy level.

---

## 2. Required Software

- **PHP:** 8.1 or newer (tested on PHP 8.4) with extensions:
  - `pdo_mysql`
  - `mbstring`
  - `curl`
  - `fileinfo`
  - `gd` (optional/recommended)
- **Database:** MySQL 8.0+ or MariaDB 10.6+ (`utf8mb4_unicode_ci`)
- **Web Server:** Apache 2.4+ or LiteSpeed (standard on Hostinger shared hosting) with `.htaccess` / `mod_rewrite` support
- **Node.js:** **Not required** in production or build steps (pure HTML5, CSS3, Vanilla JS, Fetch API, and Core PHP).

---

## 3. Installation

1. Extract `KaajBondhu-MVP.zip` (or clone the repository).
2. Upload the contents of the `KaajBondhu/` folder into your web root (e.g. `public_html/` on Hostinger, or a subdirectory such as `public_html/kaajbondhu/`—base URLs auto-detect cleanly).
3. Ensure upload & log directories are writable by PHP:
   ```bash
   chmod 755 uploads uploads/worker-photos uploads/problem-images logs
   ```

---

## 4. Database Setup (phpMyAdmin or CLI)

### Option A: phpMyAdmin (Hostinger / cPanel)
1. Create a MySQL database (e.g. `u123456789_kaajbondhu`) and database user in hPanel → **Databases → Management**.
2. Open **phpMyAdmin**, select your newly created database, and click the **Import** tab.
3. Choose `database/schema.sql` (note: if your hosting prefixes database names, remove or comment out the `CREATE DATABASE` / `USE kaajbondhu_db;` lines at the top of `schema.sql` so tables import directly into your selected database) and click **Import**.
4. *(Optional — Competition Demo Only)* To load clearly labelled fictional demonstration profiles (`is_demo = 1`), import `database/demo-data.sql`. **Never import `demo-data.sql` on a live public production database.**

### Option B: Command Line
```bash
mysql -u root -p < database/schema.sql
# Optional competition demo records:
mysql -u root -p kaajbondhu_db < database/demo-data.sql
```

---

## 5. Configuration

KaajBondhu supports **three secure credential methods** (in priority order):

1. **Environment Variables (Recommended where available):**
   ```bash
   export KB_DB_HOST="localhost"
   export KB_DB_NAME="kaajbondhu_db"
   export KB_DB_USER="your_db_user"
   export KB_DB_PASS="your_strong_db_password"
   ```
2. **External Secrets File Outside `public_html/` (Recommended on Hostinger Shared Hosting):**
   Create a file one level *above* your web root named `kaajbondhu-secrets.php` (e.g. `/home/u123456789/kaajbondhu-secrets.php` when the site is in `/home/u123456789/public_html/`):
   ```php
   <?php
   return [
       'db_host' => 'localhost',
       'db_name' => 'u123456789_kaajbondhu',
       'db_user' => 'u123456789_kbuser',
       'db_pass' => 'YourStrongDatabasePassword',
   ];
   ```
3. **Protected `config/database.php`:**
   Copy `config/database.example.php` to `config/database.php` and set fallback values. Direct HTTP access to `config/` is blocked (`403 Forbidden`) by both root `.htaccess` and `config/.htaccess`.

---

## 6. Initial Administrator Setup

Public registration (`register.php` and `become-worker.php`) **never** creates administrator accounts, and no default admin credentials are hardcoded.

### Method A: CLI Provisioning Script (SSH / Local Terminal)
```bash
php database/create-admin.php "Admin Name" "9876543210" "admin@yourdomain.in" "StrongPass123"
```
*(Note: `database/create-admin.php` checks `PHP_SAPI === 'cli'` and is blocked over HTTP.)*

### Method B: phpMyAdmin (Shared Hosting without SSH)
1. Generate a bcrypt password hash locally using PHP:
   ```bash
   php -r 'echo password_hash("YourStrongAdminPass123", PASSWORD_DEFAULT) . PHP_EOL;'
   ```
2. Run this SQL in phpMyAdmin under your database:
   ```sql
   INSERT INTO users (name, mobile, email, password_hash, role, status)
   VALUES ('Platform Admin', '9876543210', 'admin@yourdomain.in', '$2y$12$PASTE_GENERATED_HASH_HERE', 'admin', 'active');
   ```
3. Log in at `/login.php` to access `/admin/dashboard.php`.

---

## 7. AI API Configuration

1. Copy `config/ai-config.example.php` to `config/ai-config.php` (or set environment variables `KB_AI_API_KEY` and `KB_AI_MODEL`):
   ```php
   <?php
   return [
       'enabled' => true,
       'api_key' => getenv('KB_AI_API_KEY') ?: 'sk-proj-YOUR_OPENAI_KEY',
       'model' => getenv('KB_AI_MODEL') ?: 'gpt-4o-mini',
       'endpoint' => 'https://api.openai.com/v1/chat/completions',
       'timeout_seconds' => 30,
       'max_input_length' => 2000,
       'max_output_tokens' => 700,
       'requests_per_hour' => 20,
       'vision_enabled' => true,
   ];
   ```
2. **When `api_key` is empty:** The entire platform remains 100% operational. `ai-assistant.php` displays a transparent configuration notice, never pretends an AI answer was generated, still surfaces deterministic safety alerts (gas/electrical/structural/water), and links users to matching worker categories.
3. **API Key Security:** The OpenAI key stays strictly server-side in PHP (`api/ai-chat.php`) and is never sent to browser HTML or JavaScript.

---

## 8. Local Testing & Demo Mode

### Run Locally with PHP Built-in Server
```bash
KB_DB_HOST=localhost KB_DB_NAME=kaajbondhu_db KB_DB_USER=kaajbondhu KB_DB_PASS='YourPass' \
php -S 0.0.0.0:8080 router.php
```
Open `http://localhost:8080`.

### Switching Between Live Mode & Competition Demo Mode
- **Live Mode (`demo_mode = 0`, default):** Only real registered workers (`is_demo = 0`) appear on the homepage and search pages. If no workers are available today, clean empty states are shown.
- **Competition Demo Mode (`demo_mode = 1`):** Toggleable in **Admin → Settings** after importing `database/demo-data.sql`. Displays a site-wide yellow banner and labels every demo card and profile with:  
  `Fictional Demo Profile – Not a Real Service Provider`  
  Demo profiles cannot be verified as real workers (`admin/workers.php` blocks verifying `is_demo = 1` records) and never expose dialable phone numbers.
  - Demo accounts password (for local competition demo only): `Demo@1234` (mobiles `9000000001` user, `9000000002`–`9000000007` workers).

---

## 9. Hostinger Shared Hosting Deployment Guide

1. **PHP Version:** In Hostinger **hPanel → Advanced → PHP Configuration**, select **PHP 8.2** or **PHP 8.3** (8.1+ supported) and ensure `pdo_mysql`, `mbstring`, `curl`, and `fileinfo` are enabled.
2. **SSL / HTTPS:** In **hPanel → Security → SSL**, activate the free Lifetime SSL certificate and enable **Force HTTPS** so session cookies automatically use the `Secure` attribute.
3. **Database Creation & Import:** Create your MySQL database in **hPanel → Databases**, open **phpMyAdmin**, and import `database/schema.sql` (without `demo-data.sql` for live launch).
4. **Upload Files:** Upload the contents of `KaajBondhu/` into `public_html/` via File Manager or SFTP:
   - Keep `.htaccess`, `config/.htaccess`, `database/.htaccess`, `includes/.htaccess`, `logs/.htaccess`, and `uploads/.htaccess` intact.
   - Delete `router.php` on production Apache/LiteSpeed if desired (it is only used by `php -S` locally and returns `403` if requested directly).
5. **Secrets Outside Web Root:** Place `/home/<your_hostinger_user>/kaajbondhu-secrets.php` above `public_html/` with your DB credentials, and set your OpenAI key in `config/ai-config.php`.
6. **Permissions:**
   - Directories: `755` (`uploads/`, `uploads/worker-photos/`, `uploads/problem-images/`, `logs/`)
   - PHP/CSS/JS files: `644`
7. **Production Security Checklist:**
   - [ ] `demo_mode` is set to `0` in Admin → Settings (and `demo-data.sql` is not imported).
   - [ ] HTTPS is forced across the domain.
   - [ ] Verify `/config/database.php`, `/database/schema.sql`, and `/logs/` return `403 Forbidden`.
   - [ ] Verify `display_errors` is `Off` in PHP settings.
   - [ ] Create your real administrator account using a strong unique password.

---

## 10. Troubleshooting

| Issue | Solution |
|---|---|
| **"Database connection failed"** | Verify `KB_DB_*` environment variables, `../kaajbondhu-secrets.php`, or `config/database.php`, and confirm `database/schema.sql` was imported. |
| **Worker does not appear under "Available Today"** | By design, profile creation does not assume daily availability. Log into the Worker Dashboard → **Daily Availability** and save today's date as *Available* or *Partially Available*. |
| **"AI Configuration Notice" shown on AI page** | Add a valid OpenAI API key in `config/ai-config.php` or `KB_AI_API_KEY` and verify outbound HTTPS (`curl`) is enabled on your host. |
| **Image upload rejected** | Ensure the file is a genuine JPG, PNG, or WebP under 2 MB (`finfo` inspects real MIME bytes) and `uploads/` has `755` permissions. |
| **419 Session expired / invalid security token** | Refresh the page and ensure cookies are enabled and disk/session storage on the host is not full. |
