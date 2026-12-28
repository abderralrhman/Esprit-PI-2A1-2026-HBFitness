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

**HB FITNESS** is a unified web platform promoting active living, healthy nutrition, structured coaching, community events, and circular-economy sports equipment reuse. All seven functional modules run on a single unified relational database (base schema: 31 tables, 43 foreign keys; with forward migrations `0002`–`0007`: **39 tables, 55 foreign keys, and 7 recorded migrations**, including restored WebAuthn passkeys), a single shared PDO Singleton (`config/Database.php`), and a unified authentication and role-based authorization system (`users`, `roles`, `user_statuses`).

---

## 2. Seven Integrated Modules

1. **User Management & Shared Authentication**
2. **Blog Management**
   - Articles, categories, tags, threaded & pinned comments, likes, bookmarks, view tracking, featured articles, personalized recommendations, draft/scheduled publishing, cover image uploads, moderation queue, soft-delete Recycle Bin, analytics, CSV/printable reports, safe Markdown toolbar, interactive quiz/checklist/tip blocks, Profile Blog Activity, and dedicated Backoffice detail views.
3. **Nutrition & Healthy Recipes**
   - Recipes with calories and macronutrients, server-side and client-side **macro-calorie consistency validation** (`4 × protein + 4 × carbs + 9 × fat` checked against declared calories within `max(20 kcal, 15%)` tolerance, selectively integrated from teammate commit `89af38eb`), ordered preparation step media (`Views/assets/uploads/recipes/`), category filtering and search, Admin/Coach ownership management, transactional persistence, and safe server-side media cleanup.
4. **Workout Programs**
   - Structured workout plans (`workout_plans`) and exercises (`exercises`) with keyword search (`?q=`), goal/level filtering, Backoffice plan and exercise CRUD, shared author attribution, and cross-module recommendations linking plans to matching Nutrition recipes, available Marketplace equipment, Coaching sessions, and Fitness Blog guides.
5. **Marketplace (Atelier Market)**
   - Second-hand sports equipment storefront (`equipment_category`, `listing`, `listing_image`, `market_order`, `listing_review`), multi-image galleries (up to 5 images per listing), quantity-based stock management (`1..min(stock, 10)`), authenticated and guest reservation checkout with historical buyer and price snapshots, transactional `FOR UPDATE` double-order protection, authenticated user reviews, and Admin Backoffice CRUD via `index.php?action=market_api` (with legacy `api.php` compatibility via `.htaccess` internal rewrite).
6. **Coaching & Training Sessions**
   - In-person and online coaching sessions (`training_session`), coach assignment, capacity-enforced member bookings (`booking`) with transactional locking, cancellation, and Coach/Admin Backoffice management.
7. **Events & Sponsors**
   - Fitness events (`events`), sponsors (`sponsors`), capacity-enforced member registrations (`event_registrations`) with transactional locking, branded circular Sponsor QR posters, single-use QR check-in, and Admin Backoffice CRUD.

### Cross-Module Integration & Shared Services (v1.3.0)
- **Connected Module Panels (`Views/includes/cross_module_panel.php` + `AdvancedFeaturesRepository::getModuleRelatedResources()`):** Every business module detail view connects to real records in other modules using direct foreign keys (`articles.recipe_id`, `articles.author_id = training_session.coach_id`, `listing.category_id`) and deterministic parameterized SQL queries.
- **HB Smart Dashboard & My Journey:** Aggregates real upcoming sessions, events, saved articles, Marketplace orders, active transformation goals, 6-metric 7-day activity, and goal-matched cross-module recommendations.
- **HB Points, Notifications & Green Impact:** Idempotent point awards/reversals, buyer/seller/coach/attendee notifications, and circular reuse metrics (`SUM(quantity)` + unique listings) derived strictly from completed Marketplace orders.
- **AI Fitness Assistant:** Parameterized read-only catalog keyword search across all six modules with local Ollama inference and automatic offline fallback.
- **Passkey Runtime Compatibility:** WebAuthn passkeys activate automatically on secure origins (`https://` or `http://localhost`) when `lbuchs/webauthn` and the `passkey_credentials` table (migration `0007`) are installed; on non-HTTPS LAN/hotspot origins or unmigrated 38-table databases, passkey prompts degrade gracefully while password authentication remains fully active.

---

## 3. System Requirements

### Experimentally Verified Environment
- **Operating System:** Windows 11 (host build `10.0.26300`)
- **PHP:** `8.1.25` (XAMPP)
- **Database Engine:** MariaDB `10.4.32` (`InnoDB`, `utf8mb4`)
- **Web Server:** Apache `2.4.58` (`apache2handler`)
- **Dependency Manager:** Composer `2.11.4`

### Declared Minimum Requirements & Extensions
- **PHP:** `>= 8.1` *(other PHP 8.x versions, Linux, macOS, and MySQL 8.0+ are expected compatible but were not experimentally verified in this release)*
- **Mandatory PHP Extensions:**
  - `pdo`, `pdo_mysql` (database connectivity)
  - `mbstring` (UTF-8 string validation & localization)
  - `fileinfo` (MIME verification for Blog, Nutrition, Marketplace, and Sponsor uploads)
  - `gd` (required for Marketplace image re-encoding and branded circular Sponsor QR PNG/SVG poster rendering)
  - Standard PHP built-ins required by Composer packages: `ctype`, `filter`, `hash`, `iconv`
- **Optional PHP Extension:** `curl` (required for local Ollama AI streaming/inference)
- **Database:** MariaDB `10.4+` (or MySQL `8.0+`) with `InnoDB` and `utf8mb4`
- **Web Server:** Apache `2.4+` with `AllowOverride All` and `<Files ".ht*"> Require all denied </Files>`
- **Dependency Manager:** Composer `2.x`

---

## 4. Installation Guide (Clean Machine — Windows PowerShell)

> **Single Authoritative Fresh-Install Procedure:** Follow Steps 0 through 7 in order. Always clone into a **fresh directory** and create a **new local database**. Never overwrite an existing database, never run `git merge` on outdated team branches, and never use production credentials or SQL dumps.
>
> **Session Variable Notice:** All steps below share consistent PowerShell variables (`$targetDir`, `$dbHost`, `$dbPort`, `$db`, `$appUsr`, `$appPwd`, `$appUrl`). If you open a **new** PowerShell window for a later step, re-define those variables in that window before running commands so CLI scripts never fall back to `config/Database.php` defaults (`hbfitess_db` / `root`).

### Step 0: Prerequisites & Local Services
1. Confirm **Git** and **XAMPP** (PHP `8.1+`, MariaDB `10.4+`, Apache `2.4+`) are installed:
```powershell
git --version
if ($LASTEXITCODE -ne 0) { throw "Git is not installed or not on PATH." }
& "C:\xampp\php\php.exe" -v
if ($LASTEXITCODE -ne 0) { throw "XAMPP PHP not found at C:\xampp\php\php.exe." }
& "C:\xampp\php\php.exe" -m
```
   Verify that `pdo_mysql`, `mbstring`, `fileinfo`, `json`, `openssl`, `session`, `gd`, `ctype`, `filter`, `hash`, and `iconv` appear in the enabled module list (enable missing extensions in `C:\xampp\php\php.ini`).
2. Start **MariaDB** in XAMPP Control Panel **before** running Step 3, and confirm `127.0.0.1:3306` is listening:
```powershell
$tcp = Test-NetConnection -ComputerName 127.0.0.1 -Port 3306 -WarningAction SilentlyContinue
if (-not $tcp.TcpTestSucceeded) { throw "MariaDB is not reachable on 127.0.0.1:3306. Start MariaDB in XAMPP Control Panel first." }
```
3. Do **not** start or restart **Apache** yet — configure the `<Directory>` block and run `httpd.exe -t` in Step 4 first.

### Step 1: Fresh Clone from GitHub
```powershell
$targetDir = "C:\xampp\htdocs\HBFitness-Clean"
$appUrl    = "http://localhost/HBFitness-Clean"

if (Test-Path -LiteralPath $targetDir) {
    throw "STOP: Target directory '$targetDir' already exists. Remove it manually or choose a new folder name."
}

git clone --branch main --single-branch https://github.com/abderralrhman/Esprit-PI-2A1-2026-HBFitness.git $targetDir
if ($LASTEXITCODE -ne 0) { throw "Git clone failed (exit $LASTEXITCODE)." }

$installedHead = git -C $targetDir rev-parse HEAD
if ($LASTEXITCODE -ne 0) { throw "Failed to read installed HEAD (exit $LASTEXITCODE)." }
$installedTree = git -C $targetDir rev-parse "HEAD^{tree}"
if ($LASTEXITCODE -ne 0) { throw "Failed to read installed tree (exit $LASTEXITCODE)." }
Write-Host "Installed HEAD: $installedHead"
Write-Host "Installed Tree: $installedTree"
```

> **Release Verification:** The verified application-code baseline is commit `41673eb902a0440246b518b4420f2921395c6f95` (tree `1beff7ddb9b66ce5a4647f416b4a68f7e4f86122`). Later documentation-only commits on `main` advance `HEAD` without altering application code; when reporting your installation to the project leader, share the output of `git -C $targetDir rev-parse HEAD`.

### Step 2: Install Locked PHP Dependencies (Do NOT Run `composer update`)
- **Option A — Existing Composer installation:**
```powershell
composer install --no-interaction --working-dir="$targetDir"
if ($LASTEXITCODE -ne 0) { throw "Composer install failed (exit $LASTEXITCODE)." }
composer check-platform-reqs --working-dir="$targetDir"
if ($LASTEXITCODE -ne 0) { throw "Composer platform check failed (exit $LASTEXITCODE)." }
```
- **Option B — Temporary official Composer installer with SHA-384 verification** (does not install globally or modify Windows `PATH`):
```powershell
$php = "C:\xampp\php\php.exe"
$tmpComp = Join-Path $env:TEMP ("hb_composer_" + [Guid]::NewGuid().ToString("N").Substring(0, 8))
New-Item -ItemType Directory -Force -Path $tmpComp | Out-Null
try {
    $sigRaw = (Invoke-WebRequest -Uri "https://composer.github.io/installer.sig" -UseBasicParsing).Content
    $expectedSig = if ($sigRaw -is [byte[]]) { [System.Text.Encoding]::UTF8.GetString($sigRaw).Trim().ToLower() } else { ([string]$sigRaw).Trim().ToLower() }
    Invoke-WebRequest -Uri "https://getcomposer.org/installer" -OutFile "$tmpComp\composer-setup.php" -UseBasicParsing
    $actualSig = (Get-FileHash "$tmpComp\composer-setup.php" -Algorithm SHA384).Hash.ToLower()
    if ($actualSig -ne $expectedSig) { throw "Composer installer SHA-384 mismatch." }
    & $php "$tmpComp\composer-setup.php" --install-dir="$tmpComp" --filename="composer.phar" --quiet
    if ($LASTEXITCODE -ne 0) { throw "Composer PHAR generation failed." }
    & $php "$tmpComp\composer.phar" install --no-interaction --working-dir="$targetDir"
    if ($LASTEXITCODE -ne 0) { throw "Composer install failed." }
    & $php "$tmpComp\composer.phar" check-platform-reqs --working-dir="$targetDir"
    if ($LASTEXITCODE -ne 0) { throw "Composer platform check failed." }
} finally {
    Remove-Item -Recurse -Force $tmpComp -ErrorAction SilentlyContinue
}
```

This installs four locked packages from `composer.lock`:
- `phpmailer/phpmailer` (`^7.4`, locked `v7.4.1`) — local SMTP delivery
- `lbuchs/webauthn` (`^2.2`, locked `v2.2.0`) — WebAuthn passkey registration and authentication
- `bacon/bacon-qr-code` (`^3.1`, locked `v3.1.1`) — Sponsor QR rendering (with transitive `dasprid/enum 1.0.7`)

### Step 3: Safe Local Database Provisioning, Canonical Schema (`0001`–`0007`), Fail-Closed Verification & Privilege Reduction
Provision a **new local database** and a **dedicated application account** without passing any password on `mysql.exe` command-line arguments:
- Temporary DDL privileges (`CREATE, ALTER, INDEX, REFERENCES, DROP`) are granted **only** for importing `config/hbfitess.sql` and applicable forward migrations, then **revoked immediately** after schema verification passes so the runtime account retains only `SELECT, INSERT, UPDATE, DELETE, LOCK TABLES, CREATE TEMPORARY TABLES` (MariaDB `GET_LOCK`/`RELEASE_LOCK` used by `Controllers/Commands/create_admin.php` requires only standard connection `USAGE` privilege).
- Works with **both** default passwordless XAMPP `root` (leave the `root` prompt empty) and password-protected `root` (type your `root` password when prompted).

```powershell
$mysql  = "C:\xampp\mysql\bin\mysql.exe"
$dbHost = "127.0.0.1"
$dbPort = "3306"
$db     = "hbfitess_local_dev"
$appUsr = "hb_local_app_user"

# Replace the placeholder below with a strong alphanumeric password (min 12 chars, letters + digits, no quotes/semicolons):
$appPwd = "<ChooseStrongAlphanumericPassword1>"

$protectedDbs = @(
  'hbfitess_db','hbfitess_unified_dev','hbfitess_team_preview','hb_fitness_team_preview',
  'mysql','information_schema','performance_schema','phpmyadmin','sys','test'
)
if ($db -notmatch '^[A-Za-z0-9_]{3,64}$' -or $protectedDbs -contains $db.ToLower()) {
    throw "Refused: invalid or protected database name '$db'."
}
if ($appUsr -notmatch '^[A-Za-z0-9_]{3,32}$' -or $appUsr.ToLower() -eq 'root') {
    throw "Refused: invalid or privileged database username '$appUsr'."
}
if ($appPwd -match '^<.*>$' -or $appPwd.Length -lt 12 -or $appPwd -notmatch '[A-Za-z]' -or $appPwd -notmatch '[0-9]' -or $appPwd -notmatch '^[A-Za-z0-9_@#%\-\+\.=]+$') {
    throw "Refused: set a strong local password (min 12 chars, letters + digits, no placeholder brackets or SQL/shell metacharacters)."
}

# Prompt securely for local MariaDB root password (press Enter if XAMPP root has no password):
$rootSec = Read-Host "MariaDB root password (press Enter if empty)" -AsSecureString
$rootBstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($rootSec)
$rootPwd = [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($rootBstr)
[System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($rootBstr)

$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
$tmpDir = Join-Path $env:TEMP ("hb_dbprov_" + [Guid]::NewGuid().ToString("N").Substring(0, 8))
New-Item -ItemType Directory -Force -Path $tmpDir | Out-Null
icacls $tmpDir /inheritance:r /grant:r "$($env:USERNAME):(OI)(CI)(F)" | Out-Null

$rootCnf = Join-Path $tmpDir "root.cnf"
$appCnf  = Join-Path $tmpDir "app.cnf"
$provSql = Join-Path $tmpDir "provision.sql"
$revSql  = Join-Path $tmpDir "revoke_ddl.sql"

$rootLines = @("[client]", "user=root", "host=$dbHost", "port=$dbPort")
if (-not [string]::IsNullOrEmpty($rootPwd)) { $rootLines += "password=$rootPwd" }
[System.IO.File]::WriteAllText($rootCnf, ($rootLines -join "`n") + "`n", $utf8NoBom)
[System.IO.File]::WriteAllText($appCnf, "[client]`nuser=$appUsr`npassword=$appPwd`nhost=$dbHost`nport=$dbPort`n", $utf8NoBom)
$rootPwd = $null

try {
    # Exact existence checks (no wildcard LIKE, no silent account reuse via CREATE USER IF NOT EXISTS):
    $dbExists = & $mysql "--defaults-extra-file=$rootCnf" -N -B -e "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '$db';"
    if ($LASTEXITCODE -ne 0) { throw "MariaDB connection failed (exit $LASTEXITCODE)." }
    if (-not [string]::IsNullOrWhiteSpace($dbExists)) { throw "STOP: Database '$db' already exists. Choose a new database name." }

    $usrExists = & $mysql "--defaults-extra-file=$rootCnf" -N -B -e "SELECT User FROM mysql.user WHERE User = '$appUsr' AND Host IN ('127.0.0.1','localhost');"
    if ($LASTEXITCODE -ne 0) { throw "MariaDB user check failed (exit $LASTEXITCODE)." }
    if (-not [string]::IsNullOrWhiteSpace($usrExists)) { throw "STOP: Database user '$appUsr' already exists. Choose a unique username." }

    # Write provisioning SQL to a user-restricted temporary file (never pass $appPwd on mysql.exe CLI arguments):
    $provContent = @"
CREATE DATABASE ``$db`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '$appUsr'@'127.0.0.1' IDENTIFIED BY '$appPwd';
CREATE USER '$appUsr'@'localhost' IDENTIFIED BY '$appPwd';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES, DROP, LOCK TABLES, CREATE TEMPORARY TABLES ON ``$db``.* TO '$appUsr'@'127.0.0.1';
GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES, DROP, LOCK TABLES, CREATE TEMPORARY TABLES ON ``$db``.* TO '$appUsr'@'localhost';
FLUSH PRIVILEGES;
"@
    [System.IO.File]::WriteAllText($provSql, $provContent, $utf8NoBom)
    Get-Content -Raw -Encoding UTF8 $provSql | & $mysql "--defaults-extra-file=$rootCnf" --default-character-set=utf8mb4
    if ($LASTEXITCODE -ne 0) { throw "Database or user creation failed (exit $LASTEXITCODE)." }

    # Import the single canonical installation SQL file (consolidates schema + migrations 0001–0007):
    $sqlFile = "$targetDir\config\hbfitess.sql"
    if (-not (Test-Path -LiteralPath $sqlFile)) { throw "Missing required SQL file: $sqlFile" }
    Get-Content -Raw -Encoding UTF8 $sqlFile | & $mysql "--defaults-extra-file=$appCnf" --default-character-set=utf8mb4 $db
    if ($LASTEXITCODE -ne 0) { throw "SQL import failed on '$sqlFile' (exit $LASTEXITCODE)." }

    # Fail-closed schema verification (exact DB, 39 tables, 55 FKs, 7 migrations, and all 7 version IDs):
    $summary = & $mysql "--defaults-extra-file=$appCnf" -N -B $db -e "SELECT DATABASE(), (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$db'), (SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema='$db' AND constraint_type='FOREIGN KEY'), (SELECT COUNT(*) FROM schema_migrations);"
    if ($LASTEXITCODE -ne 0) { throw "Schema summary query failed (exit $LASTEXITCODE)." }
    $parts = ($summary.Trim() -split "`t")
    if ($parts.Count -ne 4 -or $parts[0] -ne $db -or [int]$parts[1] -ne 39 -or [int]$parts[2] -ne 55 -or [int]$parts[3] -ne 7) {
        throw "FAIL-CLOSED: Unexpected schema state '$summary' (expected: $db, 39 tables, 55 FKs, 7 migrations)."
    }

    $requiredVersions = @(
      '2026_12_13_0001_unified_canonical_schema',
      '2026_12_13_0002_phase8_advanced_features',
      '2026_12_13_0003_qr_checkin',
      '2026_12_23_0004_marketplace_images_stock',
      '2026_12_23_0005_email_queue',
      '2026_12_27_0006_drop_obsolete_passkey_table',
      '2026_12_27_0007_restore_passkey_credentials'
    )
    $actualVersions = @(& $mysql "--defaults-extra-file=$appCnf" -N -B $db -e "SELECT version FROM schema_migrations ORDER BY version;")
    if ($LASTEXITCODE -ne 0) { throw "Migration version check failed (exit $LASTEXITCODE)." }
    foreach ($ver in $requiredVersions) {
        if ($actualVersions -notcontains $ver) { throw "FAIL-CLOSED: Missing required migration version '$ver'." }
    }

    # Privilege reduction: revoke temporary installation DDL privileges so runtime app runs with least privilege:
    $revContent = @"
REVOKE CREATE, ALTER, INDEX, REFERENCES, DROP ON ``$db``.* FROM '$appUsr'@'127.0.0.1';
REVOKE CREATE, ALTER, INDEX, REFERENCES, DROP ON ``$db``.* FROM '$appUsr'@'localhost';
FLUSH PRIVILEGES;
"@
    [System.IO.File]::WriteAllText($revSql, $revContent, $utf8NoBom)
    Get-Content -Raw -Encoding UTF8 $revSql | & $mysql "--defaults-extra-file=$rootCnf" --default-character-set=utf8mb4
    if ($LASTEXITCODE -ne 0) { throw "Privilege reduction failed (exit $LASTEXITCODE)." }

    Write-Host "PASS: Database '$db' verified (39 tables, 55 FKs, 7 migrations) and '$appUsr' reduced to runtime privileges."
} finally {
    Remove-Item -Recurse -Force $tmpDir -ErrorAction SilentlyContinue
}
```

> **Partial Provisioning Failure Recovery:** If an error occurs midway through Step 3, this script intentionally does **not** auto-delete databases or users. Inspect the error message, confirm the partially created database/user name matches your intended new local name (never a protected database), and drop/retry manually only after verifying the exact name.

### Step 4: Configure Apache Runtime Environment & Hidden-File Protection
PowerShell environment variables apply **only to CLI scripts** (`create_admin.php`, `seed_academic_demo.php`, `process_email_queue.php`). An Apache service started via XAMPP Control Panel reads its own directory-scoped `SetEnv` configuration.

| Variable | Required | Default | Description |
| --- | --- | --- | --- |
| `HBFITESS_DB_HOST` | No | `localhost` | MariaDB/MySQL host |
| `HBFITESS_DB_PORT` | No | *(standard 3306)* | MariaDB/MySQL port |
| `HBFITESS_DB_NAME` | Recommended | `hbfitess_db` | Target unified database name |
| `HBFITESS_DB_USER` | Recommended | `root` | Dedicated restricted database username |
| `HBFITESS_DB_PASS` | Recommended | *(empty)* | Database password *(plaintext on disk in local Apache config — keep outside Git/web root and restrict OS file ACLs)* |

1. Back up `C:\xampp\apache\conf\httpd.conf` before editing (for example, `Copy-Item C:\xampp\apache\conf\httpd.conf C:\xampp\apache\conf\httpd.conf.bak`).
2. Add the following directory-scoped configuration block (or included `.conf` file) matching your `$targetDir`, `$dbHost`, `$dbPort`, `$db`, `$appUsr`, and `$appPwd`:

```apache
<Files ".ht*">
    Require all denied
</Files>

<Directory "C:/xampp/htdocs/HBFitness-Clean">
    Options -Indexes +FollowSymLinks
    AllowOverride All
    Require local
    SetEnv HBFITESS_DB_HOST "127.0.0.1"
    SetEnv HBFITESS_DB_PORT "3306"
    SetEnv HBFITESS_DB_NAME "hbfitess_local_dev"
    SetEnv HBFITESS_DB_USER "hb_local_app_user"
    SetEnv HBFITESS_DB_PASS "<ChooseStrongAlphanumericPassword1>"
</Directory>
```

3. Validate Apache syntax before starting/restarting Apache:
```powershell
& "C:\xampp\apache\bin\httpd.exe" -t
if ($LASTEXITCODE -ne 0) { throw "Apache configuration syntax error (exit $LASTEXITCODE)." }
```
4. Start (or restart) **Apache** in XAMPP Control Panel.
5. **Security Disclosure:** Local Apache `SetEnv` files store `HBFITESS_DB_PASS` in plaintext on disk. Keep the Apache config outside the Git repository and web root, and restrict file permissions to administrators and the Apache service account.

> **Verify Apache DB Identity:** After starting Apache, confirm that `$appUrl/index.php` (`http://localhost/HBFitness-Clean/index.php`) loads without HTTP `503` and that your newly provisioned admin account from Step 5 logs in (proving Apache resolved to your new local database).

### Step 5: Provision the First Administrator & Optional Academic Demo Seeder (CLI Only)
Web-based administrator setup (`index.php?action=setup`) is **disabled by default**. Provision the initial administrator from the command line using `Controllers/Commands/create_admin.php`:

**Windows (PowerShell):**
```powershell
# Re-define $targetDir, $dbHost, $dbPort, $db, $appUsr, $appPwd first if running in a new terminal.
$env:HBFITESS_DB_HOST = $dbHost
$env:HBFITESS_DB_PORT = $dbPort
$env:HBFITESS_DB_NAME = $db
$env:HBFITESS_DB_USER = $appUsr
$env:HBFITESS_DB_PASS = $appPwd
$env:HBFITESS_ADMIN_PASSWORD = "<ChooseAdminPassword1>"
$env:HBFITESS_DEMO_PASSWORD  = "<ChooseDemoPassword1>"

try {
    & "C:\xampp\php\php.exe" "$targetDir\Controllers\Commands\create_admin.php" --confirm-db=$db --name="Local Admin" --email="admin@local.test"
    if ($LASTEXITCODE -ne 0) { throw "Admin provisioning failed (exit $LASTEXITCODE)." }

    # Optional idempotent academic demo dataset (seeds sample records + 24 Marketplace primary images + Recipe #8 step image):
    & "C:\xampp\php\php.exe" "$targetDir\Controllers\Commands\seed_academic_demo.php" --confirm-db=$db
    if ($LASTEXITCODE -ne 0) { throw "Demo seeding failed (exit $LASTEXITCODE)." }
} finally {
    Remove-Item Env:HBFITESS_ADMIN_PASSWORD,Env:HBFITESS_DEMO_PASSWORD -ErrorAction SilentlyContinue
}
```

- **`--name` Format Restriction:** Must be **3 to 120 characters** containing only **letters, spaces, hyphens, apostrophes, and periods** (**no digits**).
- **Password Policy:** Minimum 8 characters containing both letters and digits; supply interactively or via `HBFITESS_ADMIN_PASSWORD` (never pass passwords as CLI arguments).
- By default, `Controllers/Commands/create_admin.php` enforces concurrency-safe first-administrator-only provisioning (using MariaDB `GET_LOCK`) and refuses to overwrite existing accounts. Executing it over HTTP returns `403 Forbidden`.

### Step 6: Verify Writable Upload Directories & Script-Execution Protection
Ensure these four upload directories exist (without overwriting their tracked `.htaccess` files) and are writable by the Apache process:
- `Views/assets/uploads/blog/` (Blog cover images — contains `.htaccess`)
- `Views/assets/uploads/recipes/` (Nutrition step files — contains `.htaccess`)
- `Views/assets/uploads/marketplace/` (Marketplace equipment gallery images — contains `.htaccess`)
- `Views/assets/uploads/sponsors/` (Sponsor logos & QR posters — contains `.htaccess`)

Ensure Apache has `AllowOverride All` and `<Files ".ht*"> Require all denied </Files>` so all four directories return HTTP `403` for directory listings, `.htaccess` direct access, and uploaded `.php` files while serving legitimate images (`200`).

### Step 6b: Recreate Local-Only `.gitignore` on Fresh Clones (Untracked)
`.gitignore` is intentionally kept **local-only** (not tracked on GitHub). Immediately after cloning and before running `composer install` or staging changes, recreate the local `.gitignore` and exclude it via `.git/info/exclude` so dependencies (`config/vendor/`), secrets (`.env`, `config/local.php`), logs, private dumps, and runtime uploads are never accidentally committed:

```powershell
Set-Location $targetDir
@'
# Environment & local secrets
.env
.env.local
config/local.php

# IDE & OS files
.vscode/
.idea/
.DS_Store
Thumbs.db

# Logs & temporary files
*.log
*.tmp
/config/vendor/
node_modules/
Views/assets/uploads/*
!Views/assets/uploads/blog/
Views/assets/uploads/blog/*
!Views/assets/uploads/blog/.htaccess
!Views/assets/uploads/recipes/
Views/assets/uploads/recipes/*
!Views/assets/uploads/recipes/.htaccess
!Views/assets/uploads/marketplace/
Views/assets/uploads/marketplace/*
!Views/assets/uploads/marketplace/.htaccess
!Views/assets/uploads/sponsors/
Views/assets/uploads/sponsors/*
!Views/assets/uploads/sponsors/.htaccess
'@ | Set-Content -Path "$targetDir\.gitignore" -Encoding UTF8

# Keep the local .gitignore itself untracked:
if (-not (Select-String -Path "$targetDir\.git\info\exclude" -Pattern '^/\.gitignore$' -Quiet)) {
    Add-Content -Path "$targetDir\.git\info\exclude" -Value "`n/.gitignore"
}

# Verify exclusions before any git add/commit:
git status -sb
git ls-files .gitignore
git check-ignore -v .gitignore config/vendor/ .env config/local.php Views/assets/uploads/recipes/test.jpg
```

Expected verification result: `git ls-files .gitignore` prints nothing, `git status -sb` stays clean (no `config/vendor/`, `.env`, or uploaded media listed), and `git check-ignore -v` confirms each path is ignored.

### Step 7: Open the Application & Optional Email Queue Worker
Open the application in your browser (using `$appUrl = "http://localhost/HBFitness-Clean"`):

- **Frontoffice:** `http://localhost/HBFitness-Clean/index.php`
- **Login:** `http://localhost/HBFitness-Clean/index.php?action=login`
- **Backoffice (Admin login required):** `http://localhost/HBFitness-Clean/index.php?action=admin_dashboard`

**Running the Optional Email Queue Worker Safely (New PowerShell Terminal):**
When starting the worker in a new terminal, explicitly set `$targetDir`, all five `HBFITESS_DB_*` variables, and `HBFITESS_SMTP_*` so the worker targets your intended local database and local SMTP catcher (never `hbfitess_db` / `root`):
```powershell
$targetDir = "C:\xampp\htdocs\HBFitness-Clean"
$env:HBFITESS_DB_HOST   = "127.0.0.1"
$env:HBFITESS_DB_PORT   = "3306"
$env:HBFITESS_DB_NAME   = "hbfitess_local_dev"
$env:HBFITESS_DB_USER   = "hb_local_app_user"
$env:HBFITESS_DB_PASS   = "<ChooseStrongAlphanumericPassword1>"
$env:HBFITESS_SMTP_HOST = "127.0.0.1"
$env:HBFITESS_SMTP_PORT = "1025"

if ([string]::IsNullOrWhiteSpace($env:HBFITESS_DB_NAME) -or $env:HBFITESS_DB_NAME -eq "hbfitess_db") {
    throw "STOP: Set HBFITESS_DB_NAME to your local database before starting the email queue worker."
}

Set-Location $targetDir
# Single-batch execution (default when --watch is omitted; do NOT pass --once):
& "C:\xampp\php\php.exe" Controllers/Commands/process_email_queue.php --limit=20
if ($LASTEXITCODE -ne 0) { throw "Email queue worker failed (exit $LASTEXITCODE)." }

# Optional continuous watch mode (press Ctrl+C to stop cleanly):
# & "C:\xampp\php\php.exe" Controllers/Commands/process_email_queue.php --watch --sleep=2
# Optional purge of failed payloads older than 7 days:
# & "C:\xampp\php\php.exe" Controllers/Commands/process_email_queue.php --cleanup
```

---

## 5. Optional Services Configuration

All seven core modules work without configuring any external paid service. Optional services degrade gracefully when unconfigured:

| Optional Service | Environment Variables | Default / Dependency | Behavior When Unconfigured |
| --- | --- | --- | --- |
| **Local SMTP Catcher (Mailpit)** | `HBFITESS_SMTP_HOST`, `HBFITESS_SMTP_PORT`, `HBFITESS_MAIL_FROM` | `127.0.0.1:1025`, `no-reply@hbfitess.local`, Mailpit Web UI `http://127.0.0.1:8025/` + `phpmailer/phpmailer` | Localhost-only, no external SMTP credentials. **Password reset emails are sent synchronously** via `Controllers/Services/MailService.php` (never queued; failures are logged internally, token is cleaned up, and a uniform non-enumerating response is returned). **Transactional emails** (Marketplace orders, Coaching bookings, Event registrations) are stored in `email_queue` and retried safely by `Controllers/Commands/process_email_queue.php`. |
| **AI Fitness Assistant (Free Local AI)** | `HBFITESS_OLLAMA_URL`, `HBFITESS_OLLAMA_MODEL`, `HBFITESS_AI_TIMEOUT` | Local [Ollama](https://ollama.com/) (`http://127.0.0.1:11434/api/chat`) + `qwen2.5:3b` (Qwen Research License Agreement — non-commercial / academic evaluation, ~1.9 GB, 100% free, no API key/billing) | Falls back gracefully to deterministic local catalog suggestions (`mode: "fallback"`) with verified HB FITNESS links whenever Ollama is stopped or unavailable. |
| **Interactive Website Tour** | *(none)* | Built-in client-side JS | Works out of the box in Frontoffice/Backoffice (suppressed automatically on `4xx`/`5xx` error pages). |
| **Arabic / English i18n** | *(none)* | Built-in `Controllers/Shared/LanguageHelper.php` + `Views/Localization/i18n.php` | Works out of the box (`?lang=en` / `?lang=ar`, LTR/RTL). |
| **Sponsor QR Posters (Public URL)** | `HBFITESS_PUBLIC_BASE_URL` | PHP `gd` extension + `bacon/bacon-qr-code` (`v3.1.1`) | Defaults safely to the local server URL (`http://localhost/...`). Set `HBFITESS_PUBLIC_BASE_URL` and a scoped Apache LAN rule for phone scanning (see below). |

### Optional Local Mailpit Setup (Windows)
1. Download the official Windows release archive (`mailpit-windows-amd64.zip`) from `https://github.com/axllent/mailpit/releases` and extract `mailpit.exe` to a local tools folder outside the repository (e.g., `C:\Users\<YourUser>\Tools\mailpit\mailpit.exe`).
2. Start Mailpit bound strictly to loopback (`127.0.0.1`):
```powershell
& "$env:USERPROFILE\Tools\mailpit\mailpit.exe" --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025
```
3. Open `http://127.0.0.1:8025/` in your browser to inspect captured **synchronous** password-reset emails and **queued** transactional emails (Marketplace, Coaching, Events). Press `Ctrl+C` in the Mailpit terminal to stop it.

### Sponsor QR Posters & LAN Phone Scanning (`HBFITESS_PUBLIC_BASE_URL`)
- **Default (`localhost`):** When `HBFITESS_PUBLIC_BASE_URL` is unset, Sponsor QR posters generate URLs derived safely from the local Apache server configuration (`SERVER_NAME`, `SERVER_PORT`, and installation path — never trusting `HTTP_HOST` or `X-Forwarded-*` headers). A `localhost` URL is reachable only from the same machine.
- **Apache `Require local` & Scoped LAN Access:** The default `<Directory>` block in Step 4 enforces `Require local`, which **blocks** phones and other LAN devices by design. Setting `HBFITESS_PUBLIC_BASE_URL` alone changes the URL encoded in the QR poster, **not** Apache's network access policy.
- **Temporary LAN Phone Testing:** To test scanning a Sponsor QR poster from a phone on the same trusted local Wi-Fi/LAN, temporarily replace `Require local` with a narrowly scoped subnet rule (replacing `192.168.1.0/24` and `<LAN_IP>` with your actual local subnet and IP — never use `Require all granted` on untrusted networks), run `httpd.exe -t`, and restart Apache:

```apache
<Directory "C:/xampp/htdocs/HBFitness-Clean">
    Options -Indexes +FollowSymLinks
    AllowOverride All
    Require local
    Require ip 192.168.1.0/24
    SetEnv HBFITESS_PUBLIC_BASE_URL "http://<LAN_IP>/HBFitness-Clean"
</Directory>
```

- Only valid `http://` or `https://` URLs without embedded credentials are accepted; invalid values are ignored and logged internally. Revert to `Require local` and remove `HBFITESS_PUBLIC_BASE_URL` when LAN testing is complete. Do not commit machine-specific Apache configuration.

---

## 6. Database Backup & Recovery (Windows PowerShell)

Always store backups **outside** the web root and Git repository, use native `--result-file` (avoid PowerShell `>` redirection, which writes UTF-16LE and corrupts SQL dumps), and pass credentials via a user-restricted `--defaults-extra-file` (never via CLI arguments).

### Create a Verified Consistent Backup
```powershell
$mysqldump = "C:\xampp\mysql\bin\mysqldump.exe"
$dbHost    = "127.0.0.1"
$dbPort    = "3306"
$db        = "hbfitess_local_dev"
$appUsr    = "hb_local_app_user"
$appPwd    = "<ChooseStrongAlphanumericPassword1>"

$backupDir  = Join-Path $env:USERPROFILE "hb_backups"
New-Item -ItemType Directory -Force -Path $backupDir | Out-Null
$stamp      = Get-Date -Format "yyyyMMdd_HHmmss"
$backupFile = Join-Path $backupDir ("${db}_${stamp}.sql")

$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
$tmpDir = Join-Path $env:TEMP ("hb_bkp_" + [Guid]::NewGuid().ToString("N").Substring(0, 8))
New-Item -ItemType Directory -Force -Path $tmpDir | Out-Null
icacls $tmpDir /inheritance:r /grant:r "$($env:USERNAME):(OI)(CI)(F)" | Out-Null
$appCnf = Join-Path $tmpDir "app.cnf"
[System.IO.File]::WriteAllText($appCnf, "[client]`nuser=$appUsr`npassword=$appPwd`nhost=$dbHost`nport=$dbPort`n", $utf8NoBom)

try {
    & $mysqldump "--defaults-extra-file=$appCnf" --single-transaction --routines --triggers --default-character-set=utf8mb4 "--result-file=$backupFile" $db
    if ($LASTEXITCODE -ne 0) { throw "mysqldump failed (exit $LASTEXITCODE)." }
    if (-not (Test-Path -LiteralPath $backupFile) -or (Get-Item -LiteralPath $backupFile).Length -le 0) {
        throw "Backup file is missing or empty: $backupFile"
    }
    Write-Host "Backup verified: $backupFile ($((Get-Item -LiteralPath $backupFile).Length) bytes)"
} finally {
    Remove-Item -Recurse -Force $tmpDir -ErrorAction SilentlyContinue
}
```

### Restore Into a Newly Created Disposable Database Only
```powershell
$mysql     = "C:\xampp\mysql\bin\mysql.exe"
$dbHost    = "127.0.0.1"
$dbPort    = "3306"
$restoreDb = "hbfitess_restore_test"
# $backupFile = "C:\Users\<YourUser>\hb_backups\hbfitess_local_dev_YYYYMMDD_HHMMSS.sql"

$protectedDbs = @(
  'hbfitess_db','hbfitess_unified_dev','hbfitess_team_preview','hb_fitness_team_preview',
  'mysql','information_schema','performance_schema','phpmyadmin','sys','test'
)
if ($restoreDb -notmatch '^[A-Za-z0-9_]{3,64}$' -or $protectedDbs -contains $restoreDb.ToLower()) {
    throw "Refused: invalid or protected restore database name '$restoreDb'."
}
if (-not (Test-Path -LiteralPath $backupFile) -or (Get-Item -LiteralPath $backupFile).Length -le 0) {
    throw "Backup file not found or empty: $backupFile"
}

$rootSec = Read-Host "MariaDB root password (press Enter if empty)" -AsSecureString
$rootBstr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($rootSec)
$rootPwd = [System.Runtime.InteropServices.Marshal]::PtrToStringAuto($rootBstr)
[System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($rootBstr)

$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
$tmpDir = Join-Path $env:TEMP ("hb_rst_" + [Guid]::NewGuid().ToString("N").Substring(0, 8))
New-Item -ItemType Directory -Force -Path $tmpDir | Out-Null
icacls $tmpDir /inheritance:r /grant:r "$($env:USERNAME):(OI)(CI)(F)" | Out-Null
$rootCnf = Join-Path $tmpDir "root.cnf"
$rootLines = @("[client]", "user=root", "host=$dbHost", "port=$dbPort")
if (-not [string]::IsNullOrEmpty($rootPwd)) { $rootLines += "password=$rootPwd" }
[System.IO.File]::WriteAllText($rootCnf, ($rootLines -join "`n") + "`n", $utf8NoBom)
$rootPwd = $null

try {
    $exists = & $mysql "--defaults-extra-file=$rootCnf" -N -B -e "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '$restoreDb';"
    if ($LASTEXITCODE -ne 0) { throw "MariaDB connection failed (exit $LASTEXITCODE)." }
    if (-not [string]::IsNullOrWhiteSpace($exists)) { throw "STOP: Target restore database '$restoreDb' already exists." }

    & $mysql "--defaults-extra-file=$rootCnf" -e "CREATE DATABASE ``$restoreDb`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    if ($LASTEXITCODE -ne 0) { throw "Failed to create '$restoreDb' (exit $LASTEXITCODE)." }

    Get-Content -Raw -Encoding UTF8 $backupFile | & $mysql "--defaults-extra-file=$rootCnf" --default-character-set=utf8mb4 $restoreDb
    if ($LASTEXITCODE -ne 0) { throw "Restore import failed (exit $LASTEXITCODE)." }

    $verify = & $mysql "--defaults-extra-file=$rootCnf" -N -B $restoreDb -e "SELECT DATABASE(), (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='$restoreDb'), (SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema='$restoreDb' AND constraint_type='FOREIGN KEY'), (SELECT COUNT(*) FROM schema_migrations);"
    if ($LASTEXITCODE -ne 0) { throw "Restore verification failed (exit $LASTEXITCODE)." }
    Write-Host "Restored DB verified: $verify"
} finally {
    Remove-Item -Recurse -Force $tmpDir -ErrorAction SilentlyContinue
}
```

---

## 7. Common Installation Errors & Troubleshooting

- **HTTP `503 Service Unavailable` ("Database schema version is missing or incompatible"):**
  - Verify `HBFITESS_DB_NAME` points to a database initialized with canonical `config/hbfitess.sql` containing `schema_migrations` version `2026_12_13_0001_unified_canonical_schema` and all required tables.
- **HTTP `503` on database connection failure:**
  - Confirm MariaDB/MySQL is running and `HBFITESS_DB_HOST`, `HBFITESS_DB_PORT`, `HBFITESS_DB_USER`, `HBFITESS_DB_PASS`, and `HBFITESS_DB_NAME` are valid.
- **Uploads rejected with "File verification service is unavailable":**
  - Enable `extension=fileinfo` in `php.ini` and restart Apache.
- **Composer autoload missing (`config/vendor/autoload.php`):**
  - Run `composer install --no-interaction --working-dir="$targetDir"` from Step 2.

---

## 8. Production Security Considerations

- Use a dedicated least-privilege MySQL user (never `root` with an empty password); revoke temporary DDL privileges (`CREATE, ALTER, INDEX, REFERENCES, DROP`) after migrations as shown in Step 3.
- Keep `display_errors = Off` in `php.ini` (also enforced in `index.php`).
- Keep `HBFITESS_ALLOW_WEB_SETUP` unset (disabled).
- Store database backups, Apache credential snippets, `.env` files, and logs outside the public web root and Git repository.
- Verify that Apache enforces `.htaccess` rules in `Views/assets/uploads/recipes/`, `Views/assets/uploads/marketplace/`, `Views/assets/uploads/sponsors/`, and `Views/assets/uploads/blog/` to block script execution (including `.php`, `.phtml`, `.phar`, `.svg`, `.html`, `.js`, and dotfiles).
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
- **Historical & Fresh-Install Status:** Activated on the project leader's unified `hbfitess_db` (`2026_12_23_0004_marketplace_images_stock`) alongside `24/24` product-specific Marketplace demonstration images (`15` Nano Banana `gemini-nano-banana-3` + `9` ChatGPT Image Generation, `800×800` progressive JPEG, quality 82, metadata stripped) deployed under `Views/assets/uploads/marketplace/` (portable sources tracked in `Views/assets/images/demo/marketplace/`). Fresh teammate installations activate `0004` automatically in Section 4, Step 3. Legacy pre-migration mode remains supported for non-migrated environments.
- **Multiple Equipment Images (`E06`):** Dedicated `listing_image` child table (`Listing 1:N ListingImage`, OOP entity `Models/Marketplace/ListingImage.php`), enforcing up to **5 images per listing**, deterministic `sort_order`, and automatic primary-image selection/reassignment. Listings without images fall back cleanly to the category emblem.
- **Upload Security (`Views/assets/uploads/marketplace/`):** Admin-only, CSRF-protected uploads via `Controllers/Services/MarketplaceImageService.php` restricted to JPEG, PNG, and WebP (`finfo_file` + `getimagesize` + GD decode/re-encode stripping EXIF/metadata and rejecting SVG/polyglots/corrupted files), max **5 MB/image**, max **15 MB/request**, max **4096×4096 px** / **16 MP**, `random_bytes(16)` filenames, `realpath()` containment, reference-counted cleanup, and hardened `Views/assets/uploads/marketplace/.htaccess` blocking script execution (verified HTTP `403` under Apache).
- **Original Demonstration Imagery Provenance:** Six original first-party studio equipment images (`Views/assets/images/demo/marketplace/{strength,yoga,cardio,recovery,accessories,outdoor}_equipment.jpg`, `800×800` JPEG, zero manufacturer logos) plus 24 product-specific demonstration images (`listing_01_...` through `listing_24_...`) are tracked for academic demonstration seeding (`Controllers/Commands/seed_academic_demo.php`) and are explicitly distinct from authentic seller photographs.
- **Quantity-Based Inventory & Idempotency (`E07`):**
  - `listing.stock_quantity` (`INT UNSIGNED`, `0..10000`) with distinct `'unavailable'` manual disable status (cancellations never auto-reactivate a manually `'unavailable'` listing).
  - Purchase quantity strictly bounded to **`1 <= quantity <= min(stock_quantity, 10)`** (integer only); authoritative totals computed server-side in integer minor units (cents) and persisted on `market_order` (`unit_price_snapshot`, `total_price_snapshot`).
  - **Historical Price Provenance:** New checkout orders record `price_source = 'checkout'` and `stock_deducted = 1` (immutable even if `listing.price` changes later). Migrated legacy orders record `price_source = 'legacy_migration'` (migration-time reference from current `listing.price`, not verified original checkout price) and `stock_deducted = 0` (cancelling ambiguous legacy orders does not manufacture stock).
  - **Lifecycle & Concurrency:** Consistent lock ordering (`listing` -> `market_order` `FOR UPDATE`) with bounded deadlock retry; DB-unique `market_order.idempotency_key` prevents duplicate checkout orders/double deductions; buyer/admin pending cancellation restores stock exactly once (`stock_restored = 1`); shipped-order cancellation does not auto-restore inventory because physical return is not tracked; completed orders are immutable.
- **Canonical Installation:** Fresh installations import the single consolidated `config/hbfitess.sql` (Section 4, Step 3), which includes all current schema features (`39` tables, `55` FKs, `7` recorded migrations). Existing databases that already applied `0006` must apply migration `0007` with a database administrator account to restore passkey storage. Always create a verified backup (Section 6) before making any schema changes on an existing database.

### Email Queue & Full Strict CSS CSP — Phase 3C (`E08` & `E09`)
- **Historical & Fresh-Install Status:** Consolidated into `config/hbfitess.sql` (`2026_12_23_0005_email_queue` + `2026_12_27_0006_drop_obsolete_passkey_table` + `2026_12_27_0007_restore_passkey_credentials`), bringing the unified database to **39 tables, 55 foreign keys, and 7 registered migrations (`0001–0007`)**. Fresh installations activate the full schema through the single `config/hbfitess.sql` import in Section 4, Step 3.
- **MariaDB Database-Backed Email Queue (`E08`):**
  - **Hybrid Password Reset Policy:** Password reset emails remain **100% synchronous** via `Controllers/Services/MailService.php` (never persisted to `email_queue`), preserving the 150 ms SMTP preflight, 200 ms monotonic response padding, CSRF, rate limiting, and single-use SHA-256 30-minute tokens.
  - **Transactional Outbox (`Marketplace`, `Coaching`, `Events`):** Order confirmations (`mkt_ord_{id}`), coaching booking confirmations (`coach_bk_{id}_seq{N}`, preventing same-second rebooking collisions), and event registration confirmations (`evt_reg_{id}`) are enqueued atomically inside each module's existing PDO transaction via `Models/Shared/EmailQueueRepository.php` (zero Model-to-Controller dependencies; worker delivery orchestrated by `Controllers/Services/EmailQueueService.php` + `MailService.php`) with EN/AR plain-text templates, CRLF header-injection blocking, and DB-unique `idempotency_key`.
  - **CLI Worker (`Controllers/Commands/process_email_queue.php`):** CLI-only (returns HTTP `403` if accessed via web). Enforces strict argument bounds (`--limit=1..100`, `--sleep=1..30`, `--lease=2..60` minutes, `--max-loops=1..10000`, optional `--watch`, `--cleanup`). Uses atomic lock-token claiming (`claimed_by`/`locked_at`/`lock_token`), stale-lock recovery (providing **at-least-once** delivery; a crash after SMTP acceptance and before `markSent()` can cause a duplicate delivery upon lease recovery), ownership-verified completion, exponential backoff (`60s` / `120s`, max 3 automatic attempts), and expiry handling.
  - **Privacy & Retention Policy:** `body_text` is purged to `NULL` immediately upon `sent` or `expired` status; failed job payloads are retained for **7 days** (for bounded Admin retry) and purged via `--cleanup` (`purgeOldFailedPayloads(7)`), preserving `idempotency_key` and non-sensitive audit metadata. Purged or expired jobs cannot be manually retried.
  - **Backoffice Admin Dashboard (`index.php?action=admin_email_queue`):** Admin-only with CSRF-protected POST-only safe manual retry (`admin_email_queue_retry`, max 2 manual retries), masked recipient emails, redacted error summaries, and zero body/token exposure.
- **Full Strict CSS CSP (`E09`) & Sponsors Upload Hardening:**
  - Enforces `style-src-attr 'none'` across all Frontoffice and Backoffice routes with zero `'unsafe-inline'`, zero inline `style="..."` attributes, and zero `style.cssText` assignments (`Views/assets/css/csp_utilities.css` + validated CSSOM in `Views/assets/js/main.js`).
  - Hardened `Views/assets/uploads/sponsors/.htaccess` matches `Views/assets/uploads/marketplace/.htaccess` (blocking `.php`, `.phtml`, `.phar`, `.svg`, `.html`, `.js`, dotfiles, directory listing, and CGI execution) with explicit `.gitignore` portability exceptions (`!/uploads/sponsors/`, `/uploads/sponsors/*`, `!/uploads/sponsors/.htaccess`).

---

## 9. MVC Architecture & Code-Location Map

All Models/Repositories, Controllers, Frontoffice Views, and Backoffice Views follow a strict, uniform module-based directory layout (`User`, `Blog`, `Nutrition`, `Workout`, `Marketplace`, `Coaching`, `Events`, `Shared`), with zero direct SQL in Controllers, Views, Routers, or authentication adapters:

- **Single Public Front Controller & Thin Router:** `index.php` (delegating to `Controllers/Shared/Router.php` for security headers, session/inactivity lifecycle, localization, global fail-safe exception handling, and dispatching all web and JSON API routes—including Marketplace `action=market_api` to `Controllers/Marketplace/ApiController.php`, with legacy `api.php` URL compatibility via `.htaccess` internal rewrite).
- **Centralized Database Layer (Single Canonical PDO Singleton):** `config/Database.php` (`Database::getConnexion()`, validates `schema_migrations` version and core tables; zero runtime DDL, zero duplicated connections).
- **Supporting Directories:** Four-directory academic MVC layout: `config/` (`Database.php`, consolidated `hbfitess.sql`, `vendor/` via Composer `vendor-dir`, `.htaccess`), `Controllers/` (`Services/`, `Commands/`, `Shared/{HttpHelper,LanguageHelper}.php`), `Models/` (domain entities, repositories, `Blog/BlogContentService.php`, `Shared/QrCodeEncoder.php`), and `Views/` (`Localization/`, `Components/`, `assets/uploads/`).
- **Module Responsibilities & Standardized Locations:**
  - **Blog (`Blog`):** `Models/Blog/{Article,Comment,Category,Tag}.php` + `Models/Blog/{Article,Comment,CategoryTag,Engagement}Repository.php`, `Models/Blog/BlogContentService.php` (domain helpers), `Views/Components/BlogMarkdownRenderer.php` (XSS-safe HTML renderer), `Controllers/Blog/{Article,Comment,CategoryTag,Engagement}Controller.php` + `BlogAuthAdapter.php`, `Views/Frontoffice/blog/*` (includes role-aware Frontoffice Article CRUD `fo_create_article`/`fo_update_article`/`fo_delete_article` + Comment CRUD), `Views/Backoffice/blog/*`, `Views/assets/js/blog.js`.
  - **Nutrition (`Nutrition`):** `Models/Nutrition/{Recipe,RecipeStep,RecipeRepository}.php` (transactional recipe + step persistence, macro-calorie consistency validation `4P + 4C + 9F` within `max(20 kcal, 15%)`, macro energy split & dietary profile calculation, interactive serving scaler, in-place step media editing, safe media cleanup, `LEFT JOIN` step counts, zero runtime DDL), `Controllers/Nutrition/RecipeController.php`, `Views/Frontoffice/nutrition/*` (includes role-aware Frontoffice Recipe & RecipeStep CRUD `fo_create_recipe`/`fo_edit_recipe`/`fo_edit_recipe_step`/`fo_delete_recipe`), `Views/Backoffice/nutrition/*`, `Views/assets/js/nutrition-validation.js`.
  - **Workout (`Workout`):** `Models/Workout/{WorkoutPlan,Exercise,WorkoutRepository}.php` (`LEFT JOIN` exercise volume/duration summary & `INNER JOIN` plan titles), `Controllers/Workout/WorkoutController.php`, `Views/Frontoffice/workout/workouts.php` (includes role-aware Frontoffice Plan & Exercise CRUD), `Views/Backoffice/workout/workouts.php`.
  - **Marketplace (`Marketplace`):** `Models/Marketplace/{EquipmentCategory,Listing,ListingImage,ListingReview,MarketOrder,MarketplaceRepository}.php` (`SELECT ... FOR UPDATE` checkout locking, historical buyer and price snapshots, and transactional buyer cancellation of eligible pending orders), `Controllers/Marketplace/{Page,Api}Controller.php`, `Views/Frontoffice/marketplace/store.php` (includes Checkout, Review CRUD, and Admin Frontoffice Listing CRUD), `Views/Backoffice/marketplace/dashboard.php`, `Views/assets/js/marketplace.js`.
  - **Coaching (`Coaching`):** `Models/Coaching/{TrainingSession,Booking,SessionRepository}.php` (`SELECT ... FOR UPDATE` booking capacity lock, deadlock-free atomic booking rescheduling, `ON DELETE RESTRICT`, Frontoffice TrainingSession CRUD + Booking reschedule/cancel/re-confirm, Backoffice safe deletion of non-checked-in cancelled bookings), `Controllers/Coaching/SessionController.php`, `Views/Frontoffice/coaching/{sessions,bookings}.php`, `Views/Backoffice/coaching/{sessions,sessionBookings}.php`.
  - **Events & Sponsors (`Events`):** `Models/Events/{Event,EventRegistration,Sponsor,EventModuleTransaction}.php` + `Models/Events/{Event,EventRegistration,Sponsor}Repository.php`, `Controllers/Services/SponsorQrCodeService.php, `Views/Components/{HbCircularPngRenderer,HbCircularSvgRenderer}.php`` (requires PHP `gd` extension), `Controllers/Events/{EventController,SponsorController,EventModuleRequest}.php`, `Views/Frontoffice/events/*` (includes Admin Frontoffice Event CRUD + Member Registration/Cancellation), `Views/Backoffice/events/*`, `Views/assets/{css,js}/events-sponsors-admin.*`.
  - **Shared Platform Features & QR Attendance (`Shared`):** `Models/Shared/{AdvancedFeatures,EmailQueue,QrCheckin}Repository.php`, `Controllers/Services/{LocalAiFitnessService,EmailQueueService,MailService}.php`, `Controllers/Shared/{AdvancedFeatures,EmailQueue,QrCheckin,FitnessAssistant}Controller.php`, `Views/Frontoffice/shared/*`, `Views/Backoffice/shared/*`, `Views/assets/{css,js}/accessibility.*`, `Views/assets/js/{qr-scanner.js,vendor/jsQR.js}`.

---

## 10. Consolidated Schema Reference (`0001`–`0007`), QR Check-in, and Academic Demo Kit

> **Single Canonical SQL File:** Fresh installations import only **`config/hbfitess.sql`** (Section 4, Step 3), which consolidates the base schema (`0001`) and all historical migrations (`0002`–`0007`) into one file (`39` tables, `55` FKs, `7` recorded migrations). Existing installations that already applied `0006` should apply `config/migrations/2026_12_27_0007_restore_passkey_credentials.sql` once using a database account with DDL privileges. The integrated workspace runs on `hbfitess_db` (`39` tables, `55` FKs, `7` registered migrations); teammates performing a fresh install use their own local database (e.g., `hbfitess_local_dev`) and `http://localhost/HBFitness-Clean/`.

### Migration `0002` — Phase 8 Advanced Features
- **Version ID:** `2026_12_13_0002_phase8_advanced_features`
- **Features Activated:** `HB Points` (cycle-aware transactional net-balance policy: legitimate rebooking/re-registration restores at most 1 eligible reward without inflating totals), `HB Transformation Journey` (private-by-default goals & progress entries with inline editing), `Verified Coach Workflow`, and `Notification Center` (including Blog comment reply notifications).

### Migration `0003` — Event & Coaching QR Check-in
- **Version ID:** `2026_12_13_0003_qr_checkin`
- **Features Activated:** Adds `qr_checkin_tokens` for Event Registration (`?action=my_qr_ticket&scope=event&id=...`) and Coaching Booking (`?action=my_qr_ticket&scope=session&id=...`) check-in passes:
  - **QR Generation (`Models/Shared/QrCodeEncoder.php`):** Pure-PHP ISO/IEC 18004 QR Code encoder (Byte mode, ECC Level M, Versions 1–6) rendering inline SVG locally with zero external APIs or paid dependencies.
  - **Browser Camera & Image Scanner (`Views/assets/js/qr-scanner.js` + `Views/assets/js/vendor/jsQR.js`):** Performs 100% local in-browser decoding via bundled Apache-2.0 `jsQR` (see `Views/assets/js/vendor/jsQR.LICENSE.txt`; zero frames uploaded externally). Provides **Start Scanner** / **Stop Scanner**, rear-camera preference (`facingMode: environment`), camera selector, local QR image-file decoding, and manual/handheld barcode-wedge fallback. Camera access requires a secure context (`https://` or `http://localhost`).
  - **Security Rules:** Opaque 256-bit random tokens stored as SHA-256 hashes (zero PII), strict 64-hex token parsing (never navigates to arbitrary URLs), scope/entity binding, expiry, immediate cancellation revocation, Admin/owning-Coach authorization, POST + CSRF enforcement, and transactional `FOR UPDATE` single-use idempotency.

### Migrations `0004`–`0007` — Marketplace Images/Stock, Email Queue, Passkey Cleanup & Restoration
- **Version IDs:** `2026_12_23_0004_marketplace_images_stock`, `2026_12_23_0005_email_queue`, `2026_12_27_0006_drop_obsolete_passkey_table`, and `2026_12_27_0007_restore_passkey_credentials` (final unified schema: `39` tables, `55` FKs, `7` recorded migrations).
- Migration `0007` restores WebAuthn passkey storage, login, and enrollment after `0006` removed the obsolete table. New accounts are offered passkey enrollment after their first password login; passkeys can also be managed from the profile page.

### Optional Academic Demo Kit Seeder (Local/Disposable Databases Only)
Use the same `$targetDir` and `HBFITESS_DB_*` variables established in Section 4, Step 5 (`Controllers/Commands/seed_academic_demo.php`):
- Automatically copies the tracked original wrap photo (`Views/assets/images/demo/recipe_08_step_33_wrap.jpg`) into `Views/assets/uploads/recipes/recipe_08_step_33_wrap.jpg` and attaches it to the seeded `Turkey & Avocado Whole-Grain Wrap` recipe, plus seeds all 24 Marketplace demonstration listings with their tracked product-specific primary images, so teammates reproduce the full visual dataset on fresh installations without tracking ignored user uploads.

> **Deferred Items & Known Limitations:** Real local Ollama inference requires installing Ollama and pulling `qwen2.5:3b` (~1.9 GB) locally under the non-commercial Qwen Research License Agreement; when Ollama is not running, the deterministic local catalog fallback operates automatically with zero external API calls. Both `script-src` and `style-src` / `style-src-elem` / `style-src-attr 'none'` are strictly enforced with zero `'unsafe-inline'`. Branded circular Sponsor QR PNG/SVG generation requires PHP's `gd` extension (`extension=gd` in `php.ini`). Email Queue provides at-least-once delivery semantics (crash after SMTP acceptance prior to DB commit may resend on lease recovery). Physical webcam QR scanning and LAN smartphone Sponsor QR scanning require local physical hardware. Passkey enrollment and sign-in require a WebAuthn-capable browser on `localhost` or a secure HTTPS origin. All database access uses the single canonical PDO Singleton (`config/Database.php`) with single-file schema installation via `config/hbfitess.sql` (consolidating `0001`–`0007`: `39` tables, `55` FKs, `7` recorded migrations).