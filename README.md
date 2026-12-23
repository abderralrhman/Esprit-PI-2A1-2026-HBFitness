# HB FITNESS

### Train Smart. Eat Well. Reuse More.

- **Academic Year:** 2026–2027
- **Institution:** ESPRIT School of Engineering – Tunisia
- **Project Type:** Integrated Web Project (PIDEV 2A)
- **Stack:** PHP 8.1+, MariaDB / MySQL (InnoDB, `utf8mb4`), Apache 2.4+, HTML5, CSS3, JavaScript, Bootstrap 5
- **Architecture:** PHP MVC + OOP + Shared PDO Singleton
- **Localization:** English (LTR) & Arabic (RTL)

---

## 1. Project Overview

**HB FITNESS** is a unified web platform promoting active living, healthy nutrition, structured coaching, community events, and circular-economy sports equipment reuse. All seven functional modules run on a single unified relational database (`hbfitess.sql` base schema: 31 tables, 43 foreign keys; with applied migrations `0002` and `0003`: **37 tables, 54 foreign keys**), a single shared PDO Singleton (`config/database.php`), and a unified authentication and role-based authorization system (`users`, `roles`, `user_statuses`).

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
  - `gd` (required for branded circular Sponsor QR PNG/SVG poster rendering)
  - `curl` (optional; required only if enabling external OpenAI Fitness Assistant integration)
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
- `phpmailer/phpmailer` (`^7.4`, locked `v7.4.1`) — local SMTP password reset delivery
- `lbuchs/webauthn` (`^2.2`, locked `v2.2.0`) — WebAuthn Passkey support
- `bacon/bacon-qr-code` (`^3.1`, locked `v3.1.1`) — Sponsor QR code matrix generation (with transitive `dasprid/enum`)

### Step 3: Create the Database and Import Canonical Schema
Create a fresh `utf8mb4` database (choose any database name, e.g., `hbfitess_db`):

```sql
CREATE DATABASE `hbfitess_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

Import **only** the canonical unified schema `hbfitess.sql`:

```bash
mysql -u root hbfitess_db < hbfitess.sql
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
| `HBFITESS_DB_NAME` | Recommended | `hbfitess_db` | Target unified database name |
| `HBFITESS_DB_USER` | No | `root` | Database username |
| `HBFITESS_DB_PASS` | No | *(empty)* | Database password |

Example directory-scoped Apache configuration (`conf/extra/hbfitness.conf`, included from `httpd.conf`):

```apache
<Directory "/path/to/htdocs/Esprit-PI-2A1-2026-HBFitness">
    AllowOverride All
    SetEnv HBFITESS_DB_HOST "127.0.0.1"
    SetEnv HBFITESS_DB_NAME "hbfitess_db"
    SetEnv HBFITESS_DB_USER "root"
    SetEnv HBFITESS_DB_PASS ""
</Directory>
```

Restart Apache after editing Apache configuration.

### Step 5: Provision the First Administrator (CLI Only)
Web-based administrator setup (`index.php?action=setup`) is **disabled by default**. Provision the initial administrator from the command line using `scripts/create_admin.php`:

**Windows (PowerShell):**
```powershell
$env:HBFITESS_DB_NAME = "hbfitess_db"
php scripts/create_admin.php --confirm-db=hbfitess_db --allow-unified --name="Site Admin" --email="admin@example.local"
```

**Linux / macOS:**
```bash
HBFITESS_DB_NAME=hbfitess_db \
php scripts/create_admin.php --confirm-db=hbfitess_db --allow-unified --name="Site Admin" --email="admin@example.local"
```

- The utility prompts interactively for a password without echoing it to the terminal (minimum 8 characters, containing both letters and digits).
- For automated/non-interactive provisioning, supply the password via the `HBFITESS_ADMIN_PASSWORD` environment variable (never pass passwords as CLI arguments).
- By default, `scripts/create_admin.php` enforces concurrency-safe first-administrator-only provisioning (using MariaDB `GET_LOCK`) and refuses to overwrite existing accounts.
- Executing `scripts/create_admin.php` over HTTP is rejected with `403 Forbidden`.

### Step 6: Verify Upload Directories and Script-Execution Protection
Ensure the web server user can write to:
- `Views/assets/uploads/blog/` (Blog cover images — contains `.htaccess` disabling PHP/script execution)
- `uploads/recipes/` (Nutrition step files — contains `.htaccess` disabling PHP/script execution)
- `uploads/sponsors/` (Sponsor images & QR posters — contains `.htaccess` disabling PHP/script execution)

Ensure Apache has `AllowOverride All` (or `AllowOverride FileInfo Options Limit`) so all three `.htaccess` files are enforced and uploaded scripts cannot execute.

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
| **AI Fitness Assistant (Free Local AI)** | `HBFITESS_OLLAMA_URL`, `HBFITESS_OLLAMA_MODEL`, `HBFITESS_AI_TIMEOUT` | Local [Ollama](https://ollama.com/) (`http://127.0.0.1:11434/api/chat`) + `qwen2.5:3b` (Qwen Research License Agreement — non-commercial / academic evaluation, ~1.9 GB, 100% free, no API key/billing) | Falls back gracefully to deterministic local catalog suggestions (`mode: "fallback"`) with verified HB FITNESS links whenever Ollama is stopped or unavailable. |
| **WebAuthn Passkeys** | *(none — uses host/RP ID)* | `lbuchs/webauthn` (`v2.2.0`), `openssl`, HTTPS or `localhost` | Password login remains fully functional; returns `503` JSON if library is unavailable. |
| **Interactive Website Tour** | *(none)* | Built-in client-side JS | Works out of the box in Frontoffice/Backoffice (suppressed automatically on `4xx`/`5xx` error pages). |
| **Arabic / English i18n** | *(none)* | Built-in `includes/i18n.php` | Works out of the box (`?lang=en` / `?lang=ar`, LTR/RTL). |
| **Sponsor QR Posters (Public URL)** | `HBFITESS_PUBLIC_BASE_URL` | PHP `gd` extension + `bacon/bacon-qr-code` (`v3.1.1`) | Defaults safely to the local server URL (`http://localhost/...`). Set `HBFITESS_PUBLIC_BASE_URL` for LAN phone scanning (see below). |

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
mysqldump -u root --single-transaction --routines --triggers hbfitess_db > hbfitess_backup.sql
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
- Verify that Apache enforces `.htaccess` rules in `uploads/recipes/`, `uploads/marketplace/`, `uploads/sponsors/`, and `Views/assets/uploads/blog/` to block script execution (including `.php`, `.phtml`, `.phar`, `.svg`, `.html`, `.js`, and dotfiles).
- `index.php` enforces a **full strict CSS and script `Content-Security-Policy`** (`script-src 'self' 'nonce-...' https://cdn.jsdelivr.net; style-src 'self' 'nonce-...' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src-elem 'self' 'nonce-...' https://fonts.googleapis.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; style-src-attr 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none';`) with **zero `'unsafe-inline'`**, **zero inline `on*=` event handlers**, and **zero inline `style="..."` attributes** (dynamic widths, heights, and category colors are applied via validated CSSOM in `Views/assets/js/main.js` and utility classes in `Views/assets/css/csp_utilities.css`).

### Local Free AI Setup (Ollama + `qwen2.5:3b`)
- **Cost & Licensing:** 100% free local inference via Ollama with `qwen2.5:3b` (**Qwen Research License Agreement** — royalty-free for research and academic evaluation; non-commercial; ~1.9 GB download, no billing account or cloud API key).
- **Recommended Hardware:** 8 GB+ RAM (16 GB recommended) and ~3 GB free disk space; runs on CPU or GPU (accelerated automatically on NVIDIA GPUs with ≥4 GB VRAM; observed ~2.2 GB VRAM on RTX 3060 Laptop GPU).
- **Install & Start:** Install Ollama, then run `ollama pull qwen2.5:3b` and `ollama serve` (listens locally on `http://127.0.0.1:11434`). PHP never spawns Ollama via shell commands.
- **Environment Overrides (Optional):** `HBFITESS_OLLAMA_URL` (loopback-only default `http://127.0.0.1:11434/api/chat`), `HBFITESS_OLLAMA_MODEL` (`qwen2.5:3b`), `HBFITESS_AI_TIMEOUT` (`25` seconds default, up to `60` seconds).
- **Real-Time Streaming (`E01`):** Authenticated `POST index.php?action=fitness_assistant_stream` streams incremental UTF-8 chunks via Server-Sent Events (`text/event-stream`) directly from Ollama's native NDJSON stream, with **Stop Generating** cancellation, **Retry** on interrupted streams, safe `textContent`-only rendering, and PHP session-lock release (`session_write_close()`) prior to inference. A compatible non-streaming `POST index.php?action=fitness_assistant_chat` endpoint is retained.
- **Conversation History (`E02`):** Bounded, user- and session-isolated history (up to `16` messages / `8` turns, `1,500` chars/message, `6,000`-char model context budget) persists across normal page navigation without database schema changes, supports **New Conversation** and **Clear Conversation**, and is invalidated on logout. Cross-device persistent DB chat history is deferred pending separate approval.
- **Warm-up & Truthful Availability (`E03`, `E04`):** Opening the widget checks `GET index.php?action=fitness_assistant_status` (bounded 8-second cache, loopback-only) and displays truthful accessible states (`Checking availability...`, `Local AI available`, `Model warming up...`, `Generating response...`, `Local Catalog Fallback`, `Temporarily unavailable`). If Ollama is reachable with an unloaded model, a single lock-deduplicated `POST index.php?action=fitness_assistant_warmup` preloads the model without blocking page rendering.
- **Context-Aware Suggestions (`E05`):** Deterministic EN/AR suggested questions cover all 6 modules (Blog, Nutrition, Workout, Marketplace, Coaching, Events) and prioritize the active page without triggering unsolicited AI calls.
- **Rate Limiting & Fallback:** Enforces an atomic cross-session per-user rate limit (`12` requests/minute). If Ollama is unreachable before any streamed content is delivered, the assistant serves verified HB FITNESS catalog links (`mode: "fallback"`). If a stream is interrupted after partial output, it is explicitly marked interrupted with a **Retry** button rather than concatenating fallback text.
- **Known Limitations:** `qwen2.5:3b` is a compact 3B local model under a non-commercial research license; while catalog grounding, medical safety disclaimers, and indirect prompt-injection sanitization are enforced, complete elimination of LLM hallucinations or prompt-injection attempts cannot be guaranteed.

### Marketplace Enhancements — Phase 3B (`E06` Multi-Image Gallery & `E07` Stock Management)
- **Current Activation Status:** **Activated on canonical `hbfitess_db` (`2026_12_23_0004_marketplace_images_stock`)** alongside all `24/24` product-specific Marketplace demonstration images (`15` Nano Banana `gemini-nano-banana-3` + `9` ChatGPT Image Generation, `800×800` progressive JPEG, quality 82, metadata stripped) deployed under `uploads/marketplace/` (portable sources tracked in `Views/assets/images/demo/marketplace/`). Legacy pre-migration mode remains supported for fresh or non-migrated environments.
- **Multiple Equipment Images (`E06`):** Dedicated `listing_image` child table (`Listing 1:N ListingImage`, OOP entity `Models/Marketplace/ListingImage.php`), enforcing up to **5 images per listing**, deterministic `sort_order`, and automatic primary-image selection/reassignment. Listings without images fall back cleanly to the category emblem.
- **Upload Security (`uploads/marketplace/`):** Admin-only, CSRF-protected uploads via `Services/MarketplaceImageService.php` restricted to JPEG, PNG, and WebP (`finfo_file` + `getimagesize` + GD decode/re-encode stripping EXIF/metadata and rejecting SVG/polyglots/corrupted files), max **5 MB/image**, max **15 MB/request**, max **4096×4096 px** / **16 MP**, `random_bytes(16)` filenames, `realpath()` containment, reference-counted cleanup, and hardened `uploads/marketplace/.htaccess` blocking script execution (verified HTTP `403` under Apache).
- **Original Demonstration Imagery Provenance:** Six original first-party studio equipment images (`Views/assets/images/demo/marketplace/{strength,yoga,cardio,recovery,accessories,outdoor}_equipment.jpg`, `800×800` JPEG, zero manufacturer logos) were generated via the authorized Nano Banana image-generation tool for academic demonstration seeding (`scripts/seed_academic_demo.php`) and are explicitly distinct from authentic seller photographs.
- **Quantity-Based Inventory & Idempotency (`E07`):**
  - `listing.stock_quantity` (`INT UNSIGNED`, `0..10000`) with distinct `'unavailable'` manual disable status (cancellations never auto-reactivate a manually `'unavailable'` listing).
  - Purchase quantity strictly bounded to **`1 <= quantity <= min(stock_quantity, 10)`** (integer only); authoritative totals computed server-side in integer minor units (cents) and persisted on `market_order` (`unit_price_snapshot`, `total_price_snapshot`).
  - **Historical Price Provenance:** New checkout orders record `price_source = 'checkout'` and `stock_deducted = 1` (immutable even if `listing.price` changes later). Migrated legacy orders record `price_source = 'legacy_migration'` (migration-time reference from current `listing.price`, not verified original checkout price) and `stock_deducted = 0` (cancelling ambiguous legacy orders does not manufacture stock).
  - **Lifecycle & Concurrency:** Consistent lock ordering (`listing` -> `market_order` `FOR UPDATE`) with bounded deadlock retry; DB-unique `market_order.idempotency_key` prevents duplicate checkout orders/double deductions; buyer/admin pending cancellation restores stock exactly once (`stock_restored = 1`); shipped-order cancellation does not auto-restore inventory because physical return is not tracked; completed orders are immutable.
- **Migration & Rollback Procedure:**
  - **Backup first:** `mysqldump -u root --single-transaction --routines --triggers <db> > backup_before_0004.sql`.
  - **Fresh install:** Apply `hbfitess.sql` -> `migrations/2026_12_13_0002_phase8_advanced_features.sql` -> `migrations/2026_12_13_0003_qr_checkin.sql` -> `migrations/2026_12_23_0004_marketplace_images_stock.sql`.
  - **Existing install upgrade:** Apply `migrations/2026_12_23_0004_marketplace_images_stock.sql` (note: MariaDB DDL implicitly commits each stage).
  - **Rollback restriction:** `migrations/2026_12_23_0004_marketplace_images_stock_rollback.sql` is ONLY safe immediately after migration before any new images, multi-unit orders, checkout price snapshots, or `'unavailable'` statuses exist. After real usage, restore from a verified backup or use forward recovery.

### Email Queue & Full Strict CSS CSP — Phase 3C (`E08` & `E09`)
- **Current Activation Status:** **Activated on canonical `hbfitess_db` (`2026_12_23_0005_email_queue`)**, bringing the unified database to **39 tables, 55 foreign keys, and 5 registered migrations (`0001–0005`)**. Legacy pre-migration mode remains supported when `email_queue` is absent.
- **MariaDB Database-Backed Email Queue (`E08`):**
  - **Hybrid Password Reset Policy:** Password reset emails remain **100% synchronous** via `Services/MailService.php` (never persisted to `email_queue`), preserving the 150 ms SMTP preflight, 200 ms monotonic response padding, CSRF, rate limiting, and single-use SHA-256 30-minute tokens.
  - **Transactional Outbox (`Marketplace`, `Coaching`, `Events`):** Order confirmations (`mkt_ord_{id}`), coaching booking confirmations (`coach_bk_{id}_seq{N}`, preventing same-second rebooking collisions), and event registration confirmations (`evt_reg_{id}`) are enqueued atomically inside each module's existing PDO transaction (`Models/Shared/EmailQueueRepository.php` + `Services/EmailQueueService.php`) with EN/AR plain-text templates, CRLF header-injection blocking, and DB-unique `idempotency_key`.
  - **CLI Worker (`scripts/process_email_queue.php`):** CLI-only (returns HTTP `403` if accessed via web). Enforces strict argument bounds (`--limit=1..100`, `--sleep=1..30`, `--lease=2..60` minutes, `--max-loops=1..10000`, optional `--watch`, `--cleanup`). Uses atomic lock-token claiming (`claimed_by`/`locked_at`/`lock_token`), stale-lock recovery (providing **at-least-once** delivery; a crash after SMTP acceptance and before `markSent()` can cause a duplicate delivery upon lease recovery), ownership-verified completion, exponential backoff (`60s` / `120s`, max 3 automatic attempts), and expiry handling.
  - **Privacy & Retention Policy:** `body_text` is purged to `NULL` immediately upon `sent` or `expired` status; failed job payloads are retained for **7 days** (for bounded Admin retry) and purged via `--cleanup` (`purgeOldFailedPayloads(7)`), preserving `idempotency_key` and non-sensitive audit metadata. Purged or expired jobs cannot be manually retried.
  - **Backoffice Admin Dashboard (`index.php?action=admin_email_queue`):** Admin-only with CSRF-protected POST-only safe manual retry (`admin_email_queue_retry`, max 2 manual retries), masked recipient emails, redacted error summaries, and zero body/token exposure.
  - **Migration & Rollback:** Apply `migrations/2026_12_23_0005_email_queue.sql` after backing up; `migrations/2026_12_23_0005_email_queue_rollback.sql` blocks rollback via `SIGNAL SQLSTATE '45000'` if any `email_queue` row exists (immediate pre-use rollback guard only).
- **Full Strict CSS CSP (`E09`) & Sponsors Upload Hardening:**
  - Enforces `style-src-attr 'none'` across all Frontoffice and Backoffice routes with zero `'unsafe-inline'`, zero inline `style="..."` attributes, and zero `style.cssText` assignments (`Views/assets/css/csp_utilities.css` + validated CSSOM in `Views/assets/js/main.js`).
  - Hardened `uploads/sponsors/.htaccess` matches `uploads/marketplace/.htaccess` (blocking `.php`, `.phtml`, `.phar`, `.svg`, `.html`, `.js`, dotfiles, directory listing, and CGI execution) with explicit `.gitignore` portability exceptions (`!/uploads/sponsors/`, `/uploads/sponsors/*`, `!/uploads/sponsors/.htaccess`).

---

## 9. MVC Architecture & Code-Location Map

All Models/Repositories, Controllers, Frontoffice Views, and Backoffice Views follow a strict, uniform module-based directory layout (`User`, `Blog`, `Nutrition`, `Workout`, `Marketplace`, `Coaching`, `Events`, `Shared`), with zero direct SQL in Controllers, Views, Routers, or authentication adapters:

- **Front Controller & Thin Router:** `index.php` (292 lines — handles security headers, session/inactivity lifecycle, localization, global fail-safe exception handling, and dispatches all routes to their MVC Controllers), `api.php` (Marketplace JSON API entry point delegating to `Controllers/Marketplace/ApiController.php`).
- **Centralized Database Layer (Single Canonical PDO Singleton):** `config/database.php` (`Database::getConnexion()`, validates `schema_migrations` version and core tables; zero runtime DDL, zero duplicated connections).
- **Supporting Directories:** `Services/` (`BlogContentService.php`, `EmailQueueService.php`, `HbCircularPngRenderer.php`, `HbCircularSvgRenderer.php`, `LocalAiFitnessService.php`, `MailService.php`, `MarketplaceImageService.php`, `SponsorQrCodeService.php`), `includes/` (`i18n.php`, `HttpHelper.php`, `QrCodeEncoder.php`), `migrations/` (additive SQL migrations + rollbacks), `scripts/` (`create_admin.php`, `process_email_queue.php`, `seed_academic_demo.php`), `vendor/` (Composer dependencies).
- **Module Responsibilities & Standardized Locations:**
  - **User Management (`User`):** `Models/User/{User,Role,UserStatus}.php` + `Models/User/{User,Role,Passkey}Repository.php`, `Controllers/User/{Auth,User,Role,Passkey}Controller.php`, `Views/Frontoffice/user/*`, `Views/Backoffice/user/*`.
  - **Blog (`Blog`):** `Models/Blog/{Article,Comment,Category,Tag}.php` + `Models/Blog/{Article,Comment,CategoryTag,Engagement}Repository.php`, `Services/BlogContentService.php`, `Controllers/Blog/{Article,Comment,CategoryTag,Engagement}Controller.php` + `BlogAuthAdapter.php`, `Views/Frontoffice/blog/*` (includes role-aware Frontoffice Article CRUD `fo_create_article`/`fo_update_article`/`fo_delete_article` + Comment CRUD), `Views/Backoffice/blog/*`, `Views/assets/js/blog.js`.
  - **Nutrition (`Nutrition`):** `Models/Nutrition/{Recipe,RecipeStep,RecipeRepository}.php` (transactional recipe + step persistence, macro energy split & dietary profile calculation, interactive serving scaler, in-place step media editing, safe media cleanup, `LEFT JOIN` step counts, zero runtime DDL), `Controllers/Nutrition/RecipeController.php`, `Views/Frontoffice/nutrition/*` (includes role-aware Frontoffice Recipe & RecipeStep CRUD `fo_create_recipe`/`fo_edit_recipe`/`fo_edit_recipe_step`/`fo_delete_recipe`), `Views/Backoffice/nutrition/*`.
  - **Workout (`Workout`):** `Models/Workout/{WorkoutPlan,Exercise,WorkoutRepository}.php` (`LEFT JOIN` exercise volume/duration summary & `INNER JOIN` plan titles), `Controllers/Workout/WorkoutController.php`, `Views/Frontoffice/workout/workouts.php` (includes role-aware Frontoffice Plan & Exercise CRUD), `Views/Backoffice/workout/workouts.php`.
  - **Marketplace (`Marketplace`):** `Models/Marketplace/{EquipmentCategory,Listing,ListingReview,MarketOrder,MarketplaceRepository}.php` (`SELECT ... FOR UPDATE` checkout locking, historical buyer snapshots, and transactional buyer cancellation of eligible pending orders), `Controllers/Marketplace/{Page,Api}Controller.php`, `Views/Frontoffice/marketplace/store.php` (includes Checkout, Review CRUD, and Admin Frontoffice Listing CRUD), `Views/Backoffice/marketplace/dashboard.php`, `Views/assets/js/marketplace.js`, `api.php`.
  - **Coaching (`Coaching`):** `Models/Coaching/{TrainingSession,Booking,SessionRepository}.php` (`SELECT ... FOR UPDATE` booking capacity lock, deadlock-free atomic booking rescheduling, `ON DELETE RESTRICT`, Frontoffice TrainingSession CRUD + Booking reschedule/cancel/re-confirm, Backoffice safe deletion of non-checked-in cancelled bookings), `Controllers/Coaching/SessionController.php`, `Views/Frontoffice/coaching/{sessions,bookings}.php`, `Views/Backoffice/coaching/{sessions,sessionBookings}.php`.
  - **Events & Sponsors (`Events`):** `Models/Events/{Event,EventRegistration,Sponsor,EventModuleTransaction}.php` + `Models/Events/{Event,EventRegistration,Sponsor}Repository.php`, `Services/{SponsorQrCodeService,HbCircularPngRenderer,HbCircularSvgRenderer}.php` (requires PHP `gd` extension), `Controllers/Events/{EventController,SponsorController,EventModuleRequest}.php`, `Views/Frontoffice/events/*` (includes Admin Frontoffice Event CRUD + Member Registration/Cancellation), `Views/Backoffice/events/*`, `Views/assets/{css,js}/events-sponsors-admin.*`.
  - **Shared Platform Features & QR Attendance (`Shared`):** `Models/Shared/{AdvancedFeatures,QrCheckin}Repository.php`, `Services/LocalAiFitnessService.php`, `Controllers/Shared/{AdvancedFeatures,QrCheckin,FitnessAssistant}Controller.php`, `Views/Frontoffice/shared/*`, `Views/Backoffice/shared/*`, `Views/assets/{css,js}/accessibility.*`, `Views/assets/js/{qr-scanner.js,vendor/jsQR.js}`.

---

## 10. Activated Migrations (`0002`–`0005`), QR Check-in, Passkeys, and Academic Demo Kit

The active local unified database (`hbfitess_db`) runs the **39-table, 55-foreign-key** schema (`hbfitess.sql` + `0002` + `0003` + `0004` + `0005`).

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
- Automatically copies the tracked original wrap photo (`Views/assets/images/demo/recipe_08_step_33_wrap.jpg`) into `uploads/recipes/recipe_08_step_33_wrap.jpg` and attaches it to the seeded `Turkey & Avocado Whole-Grain Wrap` recipe so teammates reproduce the corrected recipe image on fresh installations without tracking ignored user uploads.

### WebAuthn / Windows Hello Passkeys
- Requires `https://` or `http://localhost` (raw IP addresses such as `127.0.0.1` are rejected by WebAuthn RP ID validation).
- Verified end-to-end (registration, login, session regeneration, suspension revocation, step-up credential deletion, and password login compatibility) using a Chrome DevTools Protocol CTAP2 virtual platform authenticator.
- **Manual Windows Hello Hardware Walkthrough:** Sign in at `http://localhost/Esprit-PI-2A1-2026-HBFitness/index.php?action=login` -> open **Profile -> Passkeys** -> enter device name + current password -> complete the Windows Hello biometric/PIN prompt -> sign out -> test **Sign in with a passkey** -> remove test credential.

> **Deferred Items & Known Limitations:** Real local Ollama inference requires installing Ollama and pulling `qwen2.5:3b` (~1.9 GB) locally under the non-commercial Qwen Research License Agreement; when Ollama is not running, the deterministic local catalog fallback operates automatically with zero external API calls. Both `script-src` and `style-src` / `style-src-elem` / `style-src-attr 'none'` are strictly enforced with zero `'unsafe-inline'`. Branded circular Sponsor QR PNG/SVG generation requires PHP's `gd` extension (`extension=gd` in `php.ini`). Migrations `0004` (Marketplace multi-image & stock, with `24/24` deployed product-specific demonstration images) and `0005` (Email Queue) are both activated on canonical `hbfitess_db` (`39` tables, `55` FKs, `5` registered migrations). Email Queue provides at-least-once delivery semantics (crash after SMTP acceptance prior to DB commit may resend on lease recovery). Physical webcam QR scanning, LAN smartphone Sponsor QR scanning, and Windows Hello biometric authentication require local physical hardware (owner-verified PASS). All database access uses the single canonical PDO Singleton (`config/database.php`) with schema installation via `hbfitess.sql` and additive migrations (`migrations/`).
