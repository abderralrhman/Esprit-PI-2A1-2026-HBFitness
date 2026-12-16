# HB FITNESS

### Train Smart. Eat Well. Reuse More.

- **Academic Year:** 2026â€“2027
- **Institution:** ESPRIT School of Engineering â€“ Tunisia
- **Project Type:** Integrated Web Project (PIDEV 2A)
- **Stack:** PHP 8.1+, MariaDB / MySQL (InnoDB, `utf8mb4`), Apache 2.4+, HTML5, CSS3, JavaScript, Bootstrap 5
- **Architecture:** PHP MVC + OOP + Shared PDO Singleton
- **Localization:** English (LTR) & Arabic (RTL)

---

## 1. Project Overview

**HB FITNESS** is a unified web platform promoting active living, healthy nutrition, structured coaching, community events, and circular-economy sports equipment reuse. All seven functional modules run on a single unified relational database (`hbfitess.sql`, 31 tables, 43 foreign keys), a single shared PDO Singleton (`config/database.php`), and a unified authentication and role-based authorization system (`users`, `roles`, `user_statuses`).

---

## 2. Seven Integrated Modules

1. **User Management & Shared Authentication**
   - Registration, password login (`password_hash`/`password_verify`), session inactivity timeout, CSRF protection, `POST`-only logout, account status enforcement (`active` / `suspended`), multi-device session revocation (`users.auth_version`), role management (`admin`, `coach`, `user`), password reset tokens, and WebAuthn Passkeys.
2. **Blog Management**
   - Articles, categories, tags, threaded & pinned comments, likes, bookmarks, view tracking, featured articles, personalized recommendations, draft/scheduled publishing, cover image uploads, moderation queue, soft-delete Recycle Bin, analytics, CSV/printable reports, safe Markdown toolbar, interactive quiz/checklist/tip blocks, Profile Blog Activity, and dedicated Backoffice detail views.
3. **Nutrition & Healthy Recipes**
   - Recipes with calories and macronutrients, ordered preparation step media (`uploads/recipes/`), category filtering and search, Admin/Coach ownership management, transactional persistence, and safe server-side media cleanup.
4. **Workout Programs**
   - Structured workout plans (`workout_plans`) and exercises (`exercises`) with goal/level filtering, Backoffice plan and exercise CRUD, and shared author attribution.
5. **Marketplace (Atelier Market)**
   - Second-hand sports equipment storefront (`equipment_category`, `listing`, `market_order`, `listing_review`), authenticated and guest reservation checkout with historical buyer snapshots, transactional `FOR UPDATE` double-order protection, authenticated user reviews, and Admin Backoffice CRUD via `api.php`.
6. **Coaching & Training Sessions**
   - In-person and online coaching sessions (`training_session`), coach assignment, capacity-enforced member bookings (`booking`) with transactional locking, cancellation, and Coach/Admin Backoffice management.
7. **Events & Sponsors**
   - Fitness events (`events`), sponsors (`sponsors`), capacity-enforced member registrations (`event_registrations`) with transactional locking, and Admin Backoffice CRUD.

---

## 3. System Requirements

### Required Software
- **PHP:** `>= 8.1` (verified on PHP `8.1.25`)
- **Required PHP Extensions:**
  - `pdo`, `pdo_mysql` (database connectivity)
  - `mbstring` (UTF-8 string validation & localization)
  - `fileinfo` (MIME verification for Blog and Nutrition uploads)
  - `json`, `openssl`, `session` (CSRF, tokens, WebAuthn, API responses)
  - `curl` (optional; required only if enabling the OpenAI Fitness Assistant)
- **Database:** MariaDB `10.4+` or MySQL `8.0+` with `InnoDB` engine and `utf8mb4` support
- **Web Server:** Apache `2.4+` (e.g., XAMPP) with `.htaccess` / `AllowOverride` enabled for upload directory protection
- **Dependency Manager:** Composer `2.x`

---

## 4. Installation Guide (Clean Machine)

### Step 1: Clone the Repository
Place the project inside your web server document root (for example, `htdocs/Esprit-PI-2A1-2026-HBFitness`).

### Step 2: Install PHP Dependencies
Run Composer using the committed `composer.lock` file (do **not** run `composer update`):

```bash
composer install --no-interaction
```

This installs:
- `phpmailer/phpmailer` (`^6.10`) â€” local SMTP password reset delivery
- `lbuchs/webauthn` (`^2.2`) â€” WebAuthn Passkey support

### Step 3: Create the Database and Import Canonical Schema
Create a fresh `utf8mb4` database (choose any database name, e.g., `hbfitess_unified_dev`):

```sql
CREATE DATABASE `hbfitess_unified_dev`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Import **only** the canonical unified schema `hbfitess.sql`:

```bash
mysql -u root hbfitess_unified_dev < hbfitess.sql
```

This creates:
- **31 tables** and **43 foreign keys**
- Seeded lookup records (`roles`: `admin`, `user`, `coach`; `user_statuses`: `active`, `suspended`; default blog taxonomy and marketplace categories)
- `schema_migrations` version `2026_12_13_0001_unified_canonical_schema`
- **Zero default user accounts** (no hardcoded credentials)

> **Note:** All 7 modules share the single canonical schema in `hbfitess.sql` plus the additive migrations in `migrations/`. Legacy per-module SQL files have been retired.

### Step 4: Configure Environment Variables
`config/database.php` reads the following environment variables (recommended via a directory-scoped Apache `<Directory>` config or `.htaccess` / virtual host):

| Variable | Required | Default | Description |
| --- | --- | --- | --- |
| `HBFITESS_DB_HOST` | No | `localhost` | MariaDB/MySQL host |
| `HBFITESS_DB_PORT` | No | *(standard 3306)* | MariaDB/MySQL port |
| `HBFITESS_DB_NAME` | Recommended | `hbfitess_unified_dev` | Target unified database name |
| `HBFITESS_DB_USER` | No | `root` | Database username |
| `HBFITESS_DB_PASS` | No | *(empty)* | Database password |

Example directory-scoped Apache configuration (`conf/extra/hbfitness.conf`, included from `httpd.conf`):

```apache
<Directory "/path/to/htdocs/Esprit-PI-2A1-2026-HBFitness">
    AllowOverride All
    SetEnv HBFITESS_DB_HOST "127.0.0.1"
    SetEnv HBFITESS_DB_NAME "hbfitess_unified_dev"
    SetEnv HBFITESS_DB_USER "root"
    SetEnv HBFITESS_DB_PASS ""
</Directory>
```

Restart Apache after editing Apache configuration.

### Step 5: Provision the First Administrator (CLI Only)
Web-based administrator setup (`index.php?action=setup`) is **disabled by default**. Provision the initial administrator from the command line using `scripts/create_admin.php`:

**Windows (PowerShell):**
```powershell
$env:HBFITESS_DB_NAME = "hbfitess_unified_dev"
php scripts/create_admin.php --confirm-db=hbfitess_unified_dev --allow-unified --name="Site Admin" --email="admin@example.local"
```

**Linux / macOS:**
```bash
HBFITESS_DB_NAME=hbfitess_unified_dev \
php scripts/create_admin.php --confirm-db=hbfitess_unified_dev --allow-unified --name="Site Admin" --email="admin@example.local"
```

- The utility prompts interactively for a password without echoing it to the terminal (minimum 8 characters, containing both letters and digits).
- For automated/non-interactive provisioning, supply the password via the `HBFITESS_ADMIN_PASSWORD` environment variable (never pass passwords as CLI arguments).
- By default, `scripts/create_admin.php` enforces concurrency-safe first-administrator-only provisioning (using MariaDB `GET_LOCK`) and refuses to overwrite existing accounts.
- Executing `scripts/create_admin.php` over HTTP is rejected with `403 Forbidden`.

### Step 6: Verify Upload Directories and Script-Execution Protection
Ensure the web server user can write to:
- `Views/assets/uploads/blog/` (Blog cover images â€” contains `.htaccess` disabling PHP/script execution)
- `uploads/recipes/` (Nutrition step files â€” contains `.htaccess` disabling PHP/script execution)

Ensure Apache has `AllowOverride All` (or `AllowOverride FileInfo Options Limit`) so both `.htaccess` files are enforced and uploaded scripts cannot execute.

### Step 7: Start the Application
Start Apache and MariaDB (e.g., via XAMPP Control Panel), then open:

- **Frontoffice:** `http://localhost/Esprit-PI-2A1-2026-HBFitness/index.php`
- **Login:** `http://localhost/Esprit-PI-2A1-2026-HBFitness/index.php?action=login`
- **Backoffice (Admin login required):** `http://localhost/Esprit-PI-2A1-2026-HBFitness/index.php?action=admin_dashboard`

---

## 5. Optional Services Configuration

All seven core modules work without configuring any external paid service. Optional services degrade gracefully when unconfigured:

| Optional Service | Environment Variables | Default / Dependency | Behavior When Unconfigured |
| --- | --- | --- | --- |
| **Local Password Reset Email** | `HBFITESS_SMTP_HOST`, `HBFITESS_SMTP_PORT`, `HBFITESS_MAIL_FROM` | `127.0.0.1:1025`, `no-reply@hbfitess.local`, local SMTP catcher (Mailpit Web UI `http://127.0.0.1:8025/`) + `phpmailer/phpmailer` | Localhost-only, no external SMTP credentials; logs delivery failure internally, cleans up token, and returns a uniform non-enumerating response. |
| **AI Fitness Assistant** | `OPENAI_API_KEY`, `OPENAI_MODEL` | `gpt-4.1-mini`, PHP `curl` extension | Returns HTTP `503` JSON notice asking to configure `OPENAI_API_KEY`; never makes unapproved requests. |
| **WebAuthn Passkeys** | *(none â€” uses host/RP ID)* | `lbuchs/webauthn`, `openssl`, HTTPS or `localhost` | Password login remains fully functional; returns `503` JSON if library is unavailable. |
| **Interactive Website Tour** | *(none)* | Built-in client-side JS | Works out of the box in Frontoffice/Backoffice. |
| **Arabic / English i18n** | *(none)* | Built-in `includes/i18n.php` | Works out of the box (`?lang=en` / `?lang=ar`, LTR/RTL). |
| **Sponsor QR Posters (Public URL)** | `HBFITESS_PUBLIC_BASE_URL` | PHP `gd` extension + `endroid/qr-code` | Defaults safely to the local server URL (`http://localhost/...`). Set `HBFITESS_PUBLIC_BASE_URL` for LAN phone scanning (see below). |

### Sponsor QR Posters & LAN Phone Scanning (`HBFITESS_PUBLIC_BASE_URL`)

- **Default (`localhost`):** When `HBFITESS_PUBLIC_BASE_URL` is unset, Sponsor QR posters generate URLs derived safely from the local Apache server configuration (`SERVER_NAME`, `SERVER_PORT`, and installation path — never trusting `HTTP_HOST` or `X-Forwarded-*` headers). A `localhost` URL is reachable only from the same machine.
- **Scanning from a Phone on the Same LAN:** To let another device (such as a phone) open the Sponsor public profile after scanning a QR poster, both devices must be connected to the same reachable local network, and the demonstration machine should configure `HBFITESS_PUBLIC_BASE_URL` in its local, untracked Apache `<Directory>` configuration using its current LAN address or hostname (for example):

```apache
<Directory "/path/to/htdocs/Esprit-PI-2A1-2026-HBFitness">
    SetEnv HBFITESS_PUBLIC_BASE_URL "http://<LAN_IP>/Esprit-PI-2A1-2026-HBFitness"
</Directory>
```

- Only valid `http://` or `https://` URLs without embedded credentials are accepted; invalid values are ignored and logged internally. Do not commit machine-specific Apache configuration or expose the local development server publicly.

---

## 6. Database Backup & Recovery

**Create a consistent backup (store outside the web root and Git repository):**
```bash
mysqldump -u root --single-transaction --routines --triggers hbfitess_unified_dev > hbfitess_backup.sql
```

**Restore into a fresh database:**
```bash
mysql -u root -e "CREATE DATABASE hbfitess_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root hbfitess_restore < hbfitess_backup.sql
```

---

## 7. Common Installation Errors & Troubleshooting

- **HTTP `503 Service Unavailable` ("Database schema version is missing or incompatible"):**
  - Verify `HBFITESS_DB_NAME` points to a database initialized with canonical `hbfitess.sql` containing `schema_migrations` version `2026_12_13_0001_unified_canonical_schema` and all required tables.
- **HTTP `503` on database connection failure:**
  - Confirm MariaDB/MySQL is running and `HBFITESS_DB_HOST`, `HBFITESS_DB_USER`, `HBFITESS_DB_PASS`, and `HBFITESS_DB_NAME` are valid.
- **Uploads rejected with "File verification service is unavailable":**
  - Enable `extension=fileinfo` in `php.ini` and restart Apache.
- **Composer autoload missing (`vendor/autoload.php`):**
  - Run `composer install --no-interaction` from the project root.
- **Passkeys unavailable over LAN IP:**
  - WebAuthn requires `https://` or `http://localhost` (secure context). Use `localhost` for local testing.

---

## 8. Production Security Considerations

- Use a dedicated least-privilege MySQL user (never `root` with an empty password).
- Serve the application exclusively over HTTPS so `session.cookie_secure` and WebAuthn secure contexts are active.
- Keep `display_errors = Off` in `php.ini` (also enforced in `index.php`).
- Keep `HBFITESS_ALLOW_WEB_SETUP` unset (disabled).
- Store database backups, `.env` files, and logs outside the public web root.
- Verify that Apache enforces `.htaccess` rules in `uploads/recipes/` and `Views/assets/uploads/blog/` to block script execution.

---

## 9. MVC Architecture & Code-Location Map

All Models/Repositories, Controllers, Frontoffice Views, and Backoffice Views follow a strict, uniform module-based directory layout (`User`, `Blog`, `Nutrition`, `Workout`, `Marketplace`, `Coaching`, `Events`, `Shared`), with zero direct SQL in Controllers, Views, Routers, or authentication adapters:

- **Front Controller & Thin Router:** `index.php` (292 lines — handles security headers, session/inactivity lifecycle, localization, global fail-safe exception handling, and dispatches all routes to their MVC Controllers), `api.php` (Marketplace JSON API entry point delegating to `Controllers/Marketplace/ApiController.php`).
- **Centralized Database Layer (Single Canonical PDO Singleton):** `config/database.php` (`Database::getConnexion()`, validates `schema_migrations` version and core tables; zero runtime DDL, zero duplicated connections).
- **Supporting Directories:** `Services/` (branded Sponsor QR rendering services), `includes/` (`i18n.php`, `HttpHelper.php`, `QrCodeEncoder.php`), `migrations/` (additive SQL migrations + rollbacks), `scripts/` (`create_admin.php`, `seed_academic_demo.php`), `vendor/` (Composer dependencies).
- **Module Responsibilities & Standardized Locations:**
  - **User Management (`User`):** `Models/User/{User,Role,UserStatus}.php` + `Models/User/{User,Role,Passkey}Repository.php`, `Controllers/User/{Auth,User,Role,Passkey}Controller.php`, `Views/Frontoffice/user/*`, `Views/Backoffice/user/*`.
  - **Blog (`Blog`):** `Models/Blog/{Article,Comment,Category,Tag}.php` + `Models/Blog/{Article,Comment,CategoryTag,Engagement}Repository.php`, `Controllers/Blog/{Article,Comment,CategoryTag,Engagement}Controller.php` + `BlogAuthAdapter.php` + `BlogContentService.php`, `Views/Frontoffice/blog/*`, `Views/Backoffice/blog/*`, `Views/assets/js/blog.js`.
  - **Nutrition (`Nutrition`):** `Models/Nutrition/RecipeRepository.php` (transactional recipe + step persistence/delete, zero runtime DDL), `Controllers/Nutrition/RecipeController.php`, `Views/Frontoffice/nutrition/*`, `Views/Backoffice/nutrition/*`.
  - **Workout (`Workout`):** `Models/Workout/{WorkoutPlan,Exercise,WorkoutRepository}.php`, `Controllers/Workout/WorkoutController.php`, `Views/Frontoffice/workout/workouts.php`, `Views/Backoffice/workout/workouts.php`.
  - **Marketplace (`Marketplace`):** `Models/Marketplace/MarketplaceRepository.php` (`SELECT ... FOR UPDATE` checkout locking & order snapshots), `Controllers/Marketplace/{Page,Api}Controller.php`, `Views/Frontoffice/marketplace/store.php`, `Views/Backoffice/marketplace/dashboard.php`, `Views/assets/js/marketplace.js`, `api.php`.
  - **Coaching (`Coaching`):** `Models/Coaching/{TrainingSession,Booking,SessionRepository}.php` (`SELECT ... FOR UPDATE` booking capacity lock, `ON DELETE RESTRICT`), `Controllers/Coaching/SessionController.php`, `Views/Frontoffice/coaching/{sessions,bookings}.php`, `Views/Backoffice/coaching/{sessions,sessionBookings}.php`.
  - **Events & Sponsors (`Events`):** `Models/Events/{Event,EventRegistration,Sponsor,EventModuleTransaction}.php` + `Models/Events/{Event,EventRegistration,Sponsor}Repository.php`, `Services/{SponsorQrCodeService,HbCircularPngRenderer,HbCircularSvgRenderer}.php` (requires PHP `gd` extension), `Controllers/Events/{EventController,SponsorController,EventModuleRequest}.php`, `Views/Frontoffice/events/*`, `Views/Backoffice/events/*`, `Views/assets/{css,js}/events-sponsors-admin.*`.
  - **Shared Platform Features & QR Attendance (`Shared`):** `Models/Shared/{AdvancedFeatures,QrCheckin}Repository.php`, `Controllers/Shared/{AdvancedFeatures,QrCheckin,FitnessAssistant}Controller.php`, `Views/Frontoffice/shared/*`, `Views/Backoffice/shared/*`, `Views/assets/{css,js}/accessibility.*`, `Views/assets/js/{qr-scanner.js,vendor/jsQR.js}`.

---

## 10. Activated Migrations (`0002` & `0003`), QR Check-in, Passkeys, and Academic Demo Kit

The active local unified database (`hbfitess_unified_dev`) runs the **37-table, 54-foreign-key** schema (`hbfitess.sql` + `0002` + `0003`).

### Migration `0002` — Phase 8 Advanced Features (31 -> 36 tables, 43 -> 52 FKs)
Applied (`2026_12_13_0002_phase8_advanced_features`). Activates `HB Points` (cycle-aware transactional net-balance policy: legitimate rebooking/re-registration restores at most 1 eligible reward without inflating totals), `HB Transformation Journey` (private-by-default goals & progress entries with inline editing), `Verified Coach Workflow`, and `Notification Center` (including Blog comment reply notifications):

```bash
mysql -u root my_db < migrations/2026_12_13_0002_phase8_advanced_features.sql
# Rollback (restores 31 tables / 43 FKs):
mysql -u root my_db < migrations/2026_12_13_0002_phase8_advanced_features_rollback.sql
```

### Migration `0003` — Event & Coaching QR Check-in (36 -> 37 tables, 52 -> 54 FKs)
Applied (`2026_12_13_0003_qr_checkin`). Adds `qr_checkin_tokens` for Event Registration (`?action=my_qr_ticket&scope=event&id=...`) and Coaching Booking (`?action=my_qr_ticket&scope=session&id=...`) check-in passes:
- **QR Generation (`includes/QrCodeEncoder.php`):** Pure-PHP ISO/IEC 18004 QR Code encoder (Byte mode, ECC Level M, Versions 1–6) rendering inline SVG locally with zero external APIs or paid dependencies.
- **Browser Camera & Image Scanner (`Views/assets/js/qr-scanner.js` + `Views/assets/js/vendor/jsQR.js`):** Performs 100% local in-browser decoding via bundled Apache-2.0 `jsQR` (see `Views/assets/js/vendor/jsQR.LICENSE.txt`; zero frames uploaded externally). Provides **Start Scanner** / **Stop Scanner**, rear-camera preference (`facingMode: environment`), camera selector, local QR image-file decoding, and manual/handheld barcode-wedge fallback. Camera access requires a secure context (`https://` or `http://localhost`).
- **Security Rules:** Opaque 256-bit random tokens stored as SHA-256 hashes (zero PII), strict 64-hex token parsing (never navigates to arbitrary URLs), scope/entity binding, expiry, immediate cancellation revocation, Admin/owning-Coach authorization, POST + CSRF enforcement, and transactional `FOR UPDATE` single-use idempotency.

```bash
mysql -u root my_db < migrations/2026_12_13_0003_qr_checkin.sql
# Rollback (restores 36 tables / 52 FKs):
mysql -u root my_db < migrations/2026_12_13_0003_qr_checkin_rollback.sql
```

### Optional Academic Demo Kit Seeder (Disposable Databases Only)
```powershell
$env:HBFITESS_DB_NAME = "my_disposable_db"
$env:HBFITESS_DEMO_PASSWORD = "ChooseStrongDemoPassword1!"
php scripts/seed_academic_demo.php --confirm-db=my_disposable_db
```

### WebAuthn / Windows Hello Passkeys
- Requires `https://` or `http://localhost` (raw IP addresses such as `127.0.0.1` are rejected by WebAuthn RP ID validation).
- Verified end-to-end (registration, login, session regeneration, suspension revocation, step-up credential deletion, and password login compatibility) using a Chrome DevTools Protocol CTAP2 virtual platform authenticator.
- **Manual Windows Hello Hardware Walkthrough:** Sign in at `http://localhost/Esprit-PI-2A1-2026-HBFitness/index.php?action=login` -> open **Profile -> Passkeys** -> enter device name + current password -> complete the Windows Hello biometric/PIN prompt -> sign out -> test **Sign in with a passkey** -> remove test credential.

> **Deferred Items & Known Limitations:** The AI Fitness Assistant remains deferred (`OPENAI_API_KEY` not configured; zero external API calls). Branded circular Sponsor QR PNG/SVG generation requires PHP's `gd` extension (`extension=gd` in `php.ini`). Physical webcam QR scanning and physical Windows Hello biometric prompt require interactive local hardware verification. Dedicated per-step recipe editing remains a known Nutrition UI limitation. All database access uses the single canonical PDO Singleton (`config/database.php`) with schema installation via `hbfitess.sql` and additive migrations (`migrations/`).
