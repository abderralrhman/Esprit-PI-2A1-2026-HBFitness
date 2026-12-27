<?php
declare(strict_types=1);

/**
 * Controllers/Commands/create_admin.php
 * Safe CLI-only utility to provision an initial Administrator account on a fresh
 * HB FITNESS installation using the canonical unified schema.
 *
 * Usage:
 *   set HBFITESS_DB_NAME=my_fresh_db
 *   C:\xampp\php\php.exe Controllers/Commands/create_admin.php --confirm-db=my_fresh_db --name="HB Admin" --email="admin@example.local"
 *   (Reads password interactively or via STDIN/HBFITESS_ADMIN_PASSWORD env var; never hardcodes passwords.)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('This setup utility can only be executed from the command line.');
}

$options = getopt('', ['confirm-db:', 'name:', 'email:', 'allow-unified', 'allow-additional']);
$targetDb = trim((string)(getenv('HBFITESS_DB_NAME') ?: ''));
$confirmDb = trim((string)($options['confirm-db'] ?? ''));
$fullName = trim((string)($options['name'] ?? ''));
$email = trim((string)($options['email'] ?? ''));
$allowUnified = array_key_exists('allow-unified', $options);
$allowAdditional = array_key_exists('allow-additional', $options);

$protectedDbs = ['hbfitess_team_preview', 'hb_fitness_team_preview', 'hbfitess_unified_dev', 'mysql', 'information_schema', 'performance_schema', 'phpmyadmin'];
if (!$allowUnified) {
    $protectedDbs[] = 'hbfitess_db';
}

if ($targetDb === '') {
    fwrite(STDERR, "ERROR: HBFITESS_DB_NAME environment variable must be explicitly set.\n");
    exit(1);
}
if ($confirmDb !== $targetDb) {
    fwrite(STDERR, "ERROR: Target database confirmation failed. Pass --confirm-db={$targetDb}.\n");
    exit(1);
}
if (in_array(strtolower($targetDb), $protectedDbs, true)) {
    fwrite(STDERR, "ERROR: Refusing to run against protected database '{$targetDb}'.\n");
    exit(1);
}

if ($fullName === '' || mb_strlen($fullName) < 3 || mb_strlen($fullName) > 120 || !preg_match('/^[\p{L}\s\-\'\.]+$/u', $fullName)) {
    fwrite(STDERR, "ERROR: --name must be 3 to 120 characters (letters, spaces, hyphens, apostrophes, periods).\n");
    exit(1);
}
if ($email === '' || mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "ERROR: --email must be a valid email address (max 150 characters).\n");
    exit(1);
}

// Obtain password securely from environment variable or no-echo interactive prompt (never from CLI argv)
$password = getenv('HBFITESS_ADMIN_PASSWORD');
if ($password === false || $password === '') {
    if (function_exists('stream_isatty') && stream_isatty(STDIN)) {
        fwrite(STDOUT, "Enter administrator password (min 8 chars, letters + digits): ");
        if (DIRECTORY_SEPARATOR === '\\') {
            $cmd = 'powershell -NoProfile -Command "$p = Read-Host -AsSecureString; [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($p))"';
            $password = rtrim((string)shell_exec($cmd), "\r\n");
            fwrite(STDOUT, PHP_EOL);
        } else {
            shell_exec('stty -echo');
            $password = rtrim((string)fgets(STDIN), "\r\n");
            shell_exec('stty echo');
            fwrite(STDOUT, PHP_EOL);
        }
    } else {
        $password = rtrim((string)fgets(STDIN), "\r\n");
    }
}
if (mb_strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
    fwrite(STDERR, "ERROR: Password must be at least 8 characters and include both letters and digits.\n");
    exit(1);
}

require_once __DIR__ . '/../../config/Database.php';

try {
    $pdo = Database::getConnexion();
    $connectedDb = Database::getDatabaseName();
    if ($connectedDb !== $targetDb) {
        fwrite(STDERR, "ERROR: Connected database '{$connectedDb}' does not match target '{$targetDb}'.\n");
        exit(1);
    }

    $lockName = 'hbfitess_create_admin_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $connectedDb);
    $lockStmt = $pdo->prepare('SELECT GET_LOCK(:lock_name, 10)');
    $lockStmt->execute(['lock_name' => $lockName]);
    if ((int)$lockStmt->fetchColumn() !== 1) {
        fwrite(STDERR, "ERROR: Could not acquire administrator provisioning lock.\n");
        exit(1);
    }

    try {
        $adminRoleId = $pdo->query("SELECT id FROM roles WHERE name = 'admin' LIMIT 1")->fetchColumn();
        $activeStatusId = $pdo->query("SELECT id FROM user_statuses WHERE name = 'active' LIMIT 1")->fetchColumn();
        if ($adminRoleId === false || $activeStatusId === false) {
            fwrite(STDERR, "ERROR: Required 'admin' role or 'active' status is missing. Import canonical hbfitess.sql first.\n");
            exit(1);
        }

        // Enforce first-administrator-only provisioning by default (concurrency-safe under GET_LOCK)
        if (!$allowAdditional) {
            $adminCountStmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE role_id = :admin_role_id');
            $adminCountStmt->execute(['admin_role_id' => (int)$adminRoleId]);
            if ((int)$adminCountStmt->fetchColumn() > 0) {
                fwrite(STDERR, "ERROR: An administrator account already exists in '{$connectedDb}'. Initial provisioning is complete.\n");
                exit(1);
            }
        }

        // Refuse to overwrite existing accounts
        $dup = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(:email) LIMIT 1');
        $dup->execute(['email' => $email]);
        if ($dup->fetchColumn() !== false) {
            fwrite(STDERR, "ERROR: An account with this email already exists. Refusing to overwrite.\n");
            exit(1);
        }

        $ins = $pdo->prepare('
            INSERT INTO users (full_name, email, password_hash, phone, role_id, status_id, auth_version)
            VALUES (:full_name, :email, :password_hash, NULL, :role_id, :status_id, 1)
        ');
        try {
            $ins->execute([
                'full_name'     => $fullName,
                'email'         => $email,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role_id'       => (int)$adminRoleId,
                'status_id'     => (int)$activeStatusId,
            ]);
        } catch (PDOException $dupErr) {
            if ($dupErr->getCode() === '23000' || (int)($dupErr->errorInfo[1] ?? 0) === 1062) {
                fwrite(STDERR, "ERROR: An account with this email already exists (concurrent insert blocked).\n");
                exit(1);
            }
            throw $dupErr;
        }
        $newId = (int)$pdo->lastInsertId();
    } finally {
        $rel = $pdo->prepare('SELECT RELEASE_LOCK(:lock_name)');
        $rel->execute(['lock_name' => $lockName]);
    }

    fwrite(STDOUT, "SUCCESS: Administrator account created (id={$newId}, db={$connectedDb}, role=admin, status=active, auth_version=1).\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "ERROR: Failed to provision administrator account: " . $e->getMessage() . "\n");
    exit(1);
}
