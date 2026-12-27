<?php
declare(strict_types=1);

/**
 * Controllers/Commands/process_email_queue.php
 * CLI-only Email Queue Worker for HB FITNESS (Windows XAMPP + Mailpit compatible).
 *
 * Usage:
 *   C:\xampp\php\php.exe Controllers/Commands/process_email_queue.php --limit=20
 *   C:\xampp\php\php.exe Controllers/Commands/process_email_queue.php --watch
 *   C:\xampp\php\php.exe Controllers/Commands/process_email_queue.php --cleanup
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('403 Forbidden: CLI execution only.');
}

$opts = getopt('', ['limit::', 'watch', 'sleep::', 'max-loops::', 'lease::', 'cleanup']);
$limit = isset($opts['limit']) ? (int)$opts['limit'] : 20;
if ($limit < 1 || $limit > 100) {
    fwrite(STDERR, "ERROR: --limit must be an integer between 1 and 100.\n");
    exit(1);
}
$watch = array_key_exists('watch', $opts);
$sleepSec = isset($opts['sleep']) ? (int)$opts['sleep'] : 2;
if ($sleepSec < 1 || $sleepSec > 30) {
    fwrite(STDERR, "ERROR: --sleep must be an integer between 1 and 30 seconds.\n");
    exit(1);
}
$maxLoops = isset($opts['max-loops']) ? (int)$opts['max-loops'] : 0;
if (isset($opts['max-loops']) && ($maxLoops < 1 || $maxLoops > 10000)) {
    fwrite(STDERR, "ERROR: --max-loops must be an integer between 1 and 10000.\n");
    exit(1);
}
$leaseMin = isset($opts['lease']) ? (int)$opts['lease'] : 5;
if ($leaseMin < 2 || $leaseMin > 60) {
    fwrite(STDERR, "ERROR: --lease must be an integer between 2 and 60 minutes.\n");
    exit(1);
}
$doCleanup = array_key_exists('cleanup', $opts);

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../Models/Shared/EmailQueueRepository.php';
require_once __DIR__ . '/../Services/MailService.php';
require_once __DIR__ . '/../Services/EmailQueueService.php';

try {
    $pdo = Database::getConnexion();
} catch (Throwable $e) {
    fwrite(STDERR, "ERROR: Database connection failed.\n");
    exit(1);
}

$repo = new EmailQueueRepository($pdo);
$schemaState = $repo->getSchemaState();
if ($schemaState === 'absent') {
    fwrite(STDERR, "ERROR: email_queue table is absent. Apply migration 2026_12_23_0005_email_queue.sql first.\n");
    exit(2);
}
if ($schemaState === 'partial') {
    fwrite(STDERR, "ERROR: email_queue schema is partially migrated or invalid. Refuse to process.\n");
    exit(3);
}

$mailer = new MailService();
$service = new EmailQueueService($repo, $mailer);

if ($doCleanup) {
    $purged = $repo->purgeOldFailedPayloads(7);
    fwrite(STDOUT, "[HB Email Worker] Cleanup complete: purged_failed_payloads={$purged}\n");
    if (!$watch) {
        exit(0);
    }
}

$stopRequested = false;
if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
    pcntl_async_signals(true);
    pcntl_signal(SIGINT, static function () use (&$stopRequested): void { $stopRequested = true; });
    pcntl_signal(SIGTERM, static function () use (&$stopRequested): void { $stopRequested = true; });
}

$loop = 0;
do {
    $loop++;
    $stats = $service->processBatch($limit, $leaseMin);
    fwrite(STDOUT, sprintf(
        "[HB Email Worker] db=%s claimed=%d sent=%d retried=%d failed=%d recovered=%d expired=%d\n",
        Database::getDatabaseName(),
        $stats['claimed'],
        $stats['sent'],
        $stats['retried'],
        $stats['failed'],
        $stats['recovered'],
        $stats['expired']
    ));

    if (!$watch || $stopRequested || ($maxLoops > 0 && $loop >= $maxLoops)) {
        break;
    }
    if ($stats['claimed'] === 0) {
        sleep($sleepSec);
    }
} while (true);

exit(0);
