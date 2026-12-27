<?php
declare(strict_types=1);

require_once __DIR__ . '/EmailQueue.php';

/**
 * Models/Shared/EmailQueueRepository.php
 * Concurrency-safe database access for `email_queue`.
 * - Explicit schema readiness detection ('ready' | 'absent' | 'partial'); zero runtime DDL.
 * - Transactional outbox-compatible enqueue (reuses caller's active PDO transaction).
 * - Atomic lock-token claiming & ownership-verified status updates.
 * - Stale-lock recovery, expiry handling, payload privacy clearing, and bounded admin retries.
 */
final class EmailQueueRepository
{
    public const MAX_MANUAL_RETRIES = 2;
    public const DEFAULT_MAX_ATTEMPTS = 3;
    public const DEFAULT_LEASE_MINUTES = 5;

    private ?string $schemaState = null;

    public function __construct(private PDO $pdo)
    {
    }

    /**
     * Checks once per request whether `email_queue` exists with ALL required columns & unique key.
     * Returns 'ready', 'absent', or 'partial'.
     */
    public function getSchemaState(): string
    {
        if ($this->schemaState !== null) {
            return $this->schemaState;
        }

        $hasTable = (bool)$this->pdo->query(
            "SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'email_queue' LIMIT 1"
        )->fetchColumn();

        if (!$hasTable) {
            return $this->schemaState = 'absent';
        }

        $requiredCols = [
            'id', 'message_type', 'recipient_email', 'recipient_name', 'locale',
            'subject', 'body_text', 'status', 'attempts', 'max_attempts', 'manual_retries',
            'available_at', 'expires_at', 'locked_at', 'lock_token', 'sent_at',
            'last_error', 'idempotency_key', 'created_at', 'updated_at',
        ];
        $stmt = $this->pdo->query(
            "SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'email_queue'"
        );
        $cols = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));

        foreach ($requiredCols as $req) {
            if (!isset($cols[$req])) {
                return $this->schemaState = 'partial';
            }
        }

        $hasUnique = (bool)$this->pdo->query(
            "SELECT 1 FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'email_queue'
               AND INDEX_NAME = 'uk_email_queue_idempotency' AND NON_UNIQUE = 0 LIMIT 1"
        )->fetchColumn();

        return $this->schemaState = ($hasUnique ? 'ready' : 'partial');
    }

    public function isReady(): bool
    {
        return $this->getSchemaState() === 'ready';
    }

    /**
     * Returns the next monotonic sequence number for a coaching booking confirmation key.
     * Prevents same-second timestamp collisions when a member cancels and legitimately rebooks.
     */
    public function nextCoachingKeySequence(int $bookingId): int
    {
        if (!$this->isReady()) {
            return 1;
        }
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM email_queue WHERE idempotency_key LIKE ?");
        $stmt->execute(['coach_bk_' . $bookingId . '_%']);
        return ((int)$stmt->fetchColumn()) + 1;
    }

    /**
     * Inserts a transactional email job using the caller's active transaction (outbox pattern).
     * Duplicate `idempotency_key` rows are ignored atomically without throwing.
     * Returns true if a new job was inserted, false if deduplicated.
     */
    public function enqueue(
        string $messageType,
        string $recipientEmail,
        ?string $recipientName,
        string $locale,
        string $subject,
        string $bodyText,
        string $idempotencyKey,
        int $maxAttempts = self::DEFAULT_MAX_ATTEMPTS,
        ?string $expiresAt = null
    ): bool {
        if ($this->getSchemaState() !== 'ready') {
            return false;
        }
        $cleanKey = mb_substr(trim($idempotencyKey), 0, 64, 'UTF-8');
        if ($cleanKey === '') {
            throw new InvalidArgumentException('Idempotency key is required.');
        }

        $stmt = $this->pdo->prepare(
            "INSERT IGNORE INTO email_queue (
                message_type, recipient_email, recipient_name, locale,
                subject, body_text, status, attempts, max_attempts, manual_retries,
                available_at, expires_at, idempotency_key
             ) VALUES (?, ?, ?, ?, ?, ?, 'pending', 0, ?, 0, NOW(), ?, ?)"
        );
        $stmt->execute([
            mb_substr($messageType, 0, 40, 'UTF-8'),
            mb_substr(trim($recipientEmail), 0, 150, 'UTF-8'),
            $recipientName !== null ? mb_substr(trim($recipientName), 0, 120, 'UTF-8') : null,
            in_array($locale, ['en', 'ar'], true) ? $locale : 'en',
            mb_substr(trim($subject), 0, 200, 'UTF-8'),
            $bodyText,
            max(1, min(5, $maxAttempts)),
            $expiresAt,
            $cleanKey,
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Marks pending overdue jobs as failed and clears their payload.
     */
    public function expireOverdueJobs(): int
    {
        if (!$this->isReady()) {
            return 0;
        }
        $stmt = $this->pdo->prepare(
            "UPDATE email_queue
             SET status = 'failed',
                 body_text = NULL,
                 locked_at = NULL,
                 lock_token = NULL,
                 last_error = 'Message expired before delivery.'
             WHERE status = 'pending' AND expires_at IS NOT NULL AND expires_at <= NOW()"
        );
        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * Recovers abandoned `processing` jobs older than $leaseMinutes.
     * Exhausted jobs transition to `failed`; remaining jobs return to `pending`.
     */
    public function recoverStaleLocks(int $leaseMinutes = self::DEFAULT_LEASE_MINUTES): int
    {
        if (!$this->isReady()) {
            return 0;
        }
        $mins = max(1, $leaseMinutes);

        $failExhausted = $this->pdo->prepare(
            "UPDATE email_queue
             SET status = 'failed',
                 locked_at = NULL,
                 lock_token = NULL,
                 last_error = 'Worker lease expired after maximum attempts.'
             WHERE status = 'processing'
               AND locked_at IS NOT NULL
               AND locked_at < DATE_SUB(NOW(), INTERVAL ? MINUTE)
               AND attempts >= max_attempts"
        );
        $failExhausted->execute([$mins]);
        $recovered = $failExhausted->rowCount();

        $requeue = $this->pdo->prepare(
            "UPDATE email_queue
             SET status = 'pending',
                 locked_at = NULL,
                 lock_token = NULL,
                 available_at = NOW(),
                 last_error = 'Recovered after stale worker lease.'
             WHERE status = 'processing'
               AND locked_at IS NOT NULL
               AND locked_at < DATE_SUB(NOW(), INTERVAL ? MINUTE)
               AND attempts < max_attempts
               AND (expires_at IS NULL OR expires_at > NOW())"
        );
        $requeue->execute([$mins]);
        $recovered += $requeue->rowCount();

        return $recovered;
    }

    /**
     * Atomically claims the next eligible pending job using a random 32-char lock token.
     * Releases all DB locks immediately before returning so SMTP never holds row locks.
     */
    public function claimNextJob(): ?EmailQueue
    {
        if (!$this->isReady()) {
            return null;
        }
        $lockToken = bin2hex(random_bytes(16));
        $upd = $this->pdo->prepare(
            "UPDATE email_queue
             SET status = 'processing',
                 locked_at = NOW(),
                 lock_token = ?,
                 attempts = attempts + 1
             WHERE status = 'pending'
               AND available_at <= NOW()
               AND (expires_at IS NULL OR expires_at > NOW())
               AND attempts < max_attempts
               AND body_text IS NOT NULL
             ORDER BY available_at ASC, id ASC
             LIMIT 1"
        );
        $upd->execute([$lockToken]);
        if ($upd->rowCount() !== 1) {
            return null;
        }

        $sel = $this->pdo->prepare('SELECT * FROM email_queue WHERE lock_token = ? LIMIT 1');
        $sel->execute([$lockToken]);
        $row = $sel->fetch(PDO::FETCH_ASSOC);
        return $row ? EmailQueue::fromArray($row) : null;
    }

    /**
     * Marks a claimed job as sent ONLY if the caller still owns the lock token.
     * Clears `body_text` immediately on successful delivery for privacy.
     */
    public function markSent(int $id, string $lockToken): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE email_queue
             SET status = 'sent',
                 sent_at = NOW(),
                 locked_at = NULL,
                 lock_token = NULL,
                 last_error = NULL,
                 body_text = NULL
             WHERE id = ? AND status = 'processing' AND lock_token = ?"
        );
        $stmt->execute([$id, $lockToken]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Records a delivery failure ONLY if the caller still owns the lock token.
     * Permanent failures or exhausted attempts transition to `failed`.
     * Transient failures schedule exponential backoff: 60s (after 1st), 120s (after 2nd).
     */
    public function markFailure(
        int $id,
        string $lockToken,
        string $redactedError,
        bool $permanent,
        int $currentAttempts,
        int $maxAttempts
    ): bool {
        $safeError = mb_substr(trim($redactedError), 0, 250, 'UTF-8');
        if ($permanent || $currentAttempts >= $maxAttempts) {
            $stmt = $this->pdo->prepare(
                "UPDATE email_queue
                 SET status = 'failed',
                     locked_at = NULL,
                     lock_token = NULL,
                     last_error = ?
                 WHERE id = ? AND status = 'processing' AND lock_token = ?"
            );
            $stmt->execute([$safeError, $id, $lockToken]);
            return $stmt->rowCount() === 1;
        }

        $delaySeconds = 60 * (int)(2 ** max(0, $currentAttempts - 1)); // 60s, 120s
        $stmt = $this->pdo->prepare(
            "UPDATE email_queue
             SET status = 'pending',
                 locked_at = NULL,
                 lock_token = NULL,
                 available_at = DATE_ADD(NOW(), INTERVAL ? SECOND),
                 last_error = ?
             WHERE id = ? AND status = 'processing' AND lock_token = ?"
        );
        $stmt->execute([$delaySeconds, $safeError, $id, $lockToken]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Safe bounded administrative retry for eligible failed jobs (max 2 manual retries).
     * Never retries sent, processing, expired, or payload-purged jobs.
     */
    public function adminRetryFailedJob(int $id): bool
    {
        if (!$this->isReady() || $id < 1) {
            return false;
        }
        $stmt = $this->pdo->prepare(
            "UPDATE email_queue
             SET status = 'pending',
                 available_at = NOW(),
                 locked_at = NULL,
                 lock_token = NULL,
                 manual_retries = manual_retries + 1,
                 max_attempts = attempts + 1,
                 last_error = NULL
             WHERE id = ?
               AND status = 'failed'
               AND body_text IS NOT NULL
               AND manual_retries < ?
               AND (expires_at IS NULL OR expires_at > NOW())"
        );
        $stmt->execute([$id, self::MAX_MANUAL_RETRIES]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Purges `body_text` on old failed jobs past the retention window while preserving
     * `idempotency_key` metadata to prevent duplicate re-enqueue.
     */
    public function purgeOldFailedPayloads(int $retentionDays = 7): int
    {
        if (!$this->isReady()) {
            return 0;
        }
        $days = max(1, $retentionDays);
        $stmt = $this->pdo->prepare(
            "UPDATE email_queue
             SET body_text = NULL
             WHERE status = 'failed'
               AND body_text IS NOT NULL
               AND updated_at < DATE_SUB(NOW(), INTERVAL ? DAY)"
        );
        $stmt->execute([$days]);
        return $stmt->rowCount();
    }

    public function getCounts(): array
    {
        $counts = ['pending' => 0, 'processing' => 0, 'sent' => 0, 'failed' => 0, 'total' => 0];
        if (!$this->isReady()) {
            return $counts;
        }
        $rows = $this->pdo->query(
            'SELECT status, COUNT(*) AS cnt FROM email_queue GROUP BY status'
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $st = (string)$row['status'];
            $c = (int)$row['cnt'];
            if (isset($counts[$st])) {
                $counts[$st] = $c;
            }
            $counts['total'] += $c;
        }
        return $counts;
    }

    /**
     * Paginated, redacted Admin listing (never exposes body_text or lock_token).
     *
     * @return array{items: list<array<string,mixed>>, total: int, page: int, per_page: int, total_pages: int}
     */
    public function listJobs(?string $statusFilter = null, int $page = 1, int $perPage = 15): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(50, $perPage));
        if (!$this->isReady()) {
            return ['items' => [], 'total' => 0, 'page' => $page, 'per_page' => $perPage, 'total_pages' => 1];
        }

        $where = '';
        $params = [];
        if ($statusFilter !== null && in_array($statusFilter, ['pending', 'processing', 'sent', 'failed'], true)) {
            $where = ' WHERE status = ?';
            $params[] = $statusFilter;
        }

        $cntStmt = $this->pdo->prepare("SELECT COUNT(*) FROM email_queue{$where}");
        $cntStmt->execute($params);
        $total = (int)$cntStmt->fetchColumn();
        $totalPages = max(1, (int)ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT * FROM email_queue{$where} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $items = array_map(
            static fn (array $r): array => EmailQueue::fromArray($r)->toSafeAdminArray(),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Transactional outbox helper: enqueues a localized Marketplace order confirmation
     * on the caller's existing PDO connection/transaction (zero Controller dependencies).
     */
    public function enqueueMarketplaceOrderConfirmation(
        int $orderId,
        string $buyerEmail,
        string $buyerName,
        string $itemTitle,
        int $quantity,
        string $totalPrice,
        string $priceSource = 'checkout',
        string $locale = 'en'
    ): bool {
        if (!$this->isReady()) {
            return false;
        }
        $ref = sprintf('AM-%s-%03d', date('Y'), $orderId);
        $loc = $locale === 'ar' ? 'ar' : 'en';
        if ($loc === 'ar') {
            $subject = "تأكيد حجز طلب السوق #{$ref} — HB FITNESS";
            $body = "مرحبًا {$buyerName}،\n\n"
                . "تم تسجيل طلب الحجز الخاص بك في سوق HB FITNESS بنجاح.\n"
                . "مرجع الطلب: #{$ref}\n"
                . "المنتج: {$itemTitle}\n"
                . "الكمية: {$quantity}\n"
                . "الإجمالي: €{$totalPrice}\n"
                . "الحالة: قيد المعالجة\n\n"
                . "شكرًا لاختيارك HB FITNESS.";
        } else {
            $subject = "Marketplace Reservation Confirmed #{$ref} — HB FITNESS";
            $priceNote = $priceSource === 'legacy_migration' ? ' (legacy listing price)' : '';
            $body = "Hello {$buyerName},\n\n"
                . "Your HB FITNESS Marketplace reservation has been confirmed.\n"
                . "Order Reference: #{$ref}\n"
                . "Equipment: {$itemTitle}\n"
                . "Quantity: {$quantity}\n"
                . "Total: €{$totalPrice}{$priceNote}\n"
                . "Status: To process\n\n"
                . "Thank you for supporting circular-economy fitness with HB FITNESS.";
        }

        return $this->enqueue(
            'marketplace_order_confirmed',
            $buyerEmail,
            $buyerName,
            $loc,
            $subject,
            $body,
            'mkt_ord_' . $orderId,
            self::DEFAULT_MAX_ATTEMPTS,
            date('Y-m-d H:i:s', time() + 86400 * 3)
        );
    }

    /**
     * Transactional outbox helper: enqueues a localized Coaching booking confirmation
     * on the caller's existing PDO connection/transaction (zero Controller dependencies).
     */
    public function enqueueCoachingBookingConfirmation(
        int $bookingId,
        string $bookedAt,
        string $memberEmail,
        string $memberName,
        string $sessionTitle,
        string $startAt,
        string $location,
        string $locale = 'en'
    ): bool {
        if (!$this->isReady()) {
            return false;
        }
        $ref = sprintf('BK-%d', $bookingId);
        $loc = $locale === 'ar' ? 'ar' : 'en';
        if ($loc === 'ar') {
            $subject = "تأكيد حجز جلسة التدريب #{$ref} — HB FITNESS";
            $body = "مرحبًا {$memberName}،\n\n"
                . "تم تأكيد حجزك في جلسة التدريب بنجاح.\n"
                . "مرجع الحجز: #{$ref}\n"
                . "الجلسة: {$sessionTitle}\n"
                . "الموعد: {$startAt}\n"
                . "الموقع: {$location}\n\n"
                . "نتمنى لك جلسة موفقة مع HB FITNESS.";
        } else {
            $subject = "Coaching Session Booking Confirmed #{$ref} — HB FITNESS";
            $body = "Hello {$memberName},\n\n"
                . "Your HB FITNESS coaching session booking is confirmed.\n"
                . "Booking Reference: #{$ref}\n"
                . "Session: {$sessionTitle}\n"
                . "Schedule: {$startAt}\n"
                . "Location: {$location}\n\n"
                . "See you there — HB FITNESS.";
        }

        // Lifecycle-safe key: monotonic per-booking sequence inside the locked booking transaction
        // prevents same-second timestamp collisions on cancel + legitimate rebooking.
        $seq = $this->nextCoachingKeySequence($bookingId);
        $idemKey = 'coach_bk_' . $bookingId . '_seq' . $seq;
        return $this->enqueue(
            'coaching_booking_confirmed',
            $memberEmail,
            $memberName,
            $loc,
            $subject,
            $body,
            $idemKey,
            self::DEFAULT_MAX_ATTEMPTS,
            date('Y-m-d H:i:s', time() + 86400 * 3)
        );
    }

    /**
     * Transactional outbox helper: enqueues a localized Event registration confirmation
     * on the caller's existing PDO connection/transaction (zero Controller dependencies).
     */
    public function enqueueEventRegistrationConfirmation(
        int $registrationId,
        string $memberEmail,
        string $memberName,
        string $eventTitle,
        string $eventDate,
        string $location,
        string $locale = 'en'
    ): bool {
        if (!$this->isReady()) {
            return false;
        }
        $ref = sprintf('EV-%d', $registrationId);
        $loc = $locale === 'ar' ? 'ar' : 'en';
        if ($loc === 'ar') {
            $subject = "تأكيد التسجيل في الفعالية #{$ref} — HB FITNESS";
            $body = "مرحبًا {$memberName}،\n\n"
                . "تم تأكيد تسجيلك في فعالية HB FITNESS بنجاح.\n"
                . "مرجع التسجيل: #{$ref}\n"
                . "الفعالية: {$eventTitle}\n"
                . "التاريخ: {$eventDate}\n"
                . "الموقع: {$location}\n\n"
                . "نرحب بك في مجتمع HB FITNESS.";
        } else {
            $subject = "Event Registration Confirmed #{$ref} — HB FITNESS";
            $body = "Hello {$memberName},\n\n"
                . "Your registration for the HB FITNESS community event is confirmed.\n"
                . "Registration Reference: #{$ref}\n"
                . "Event: {$eventTitle}\n"
                . "Date: {$eventDate}\n"
                . "Location: {$location}\n\n"
                . "Thank you for joining — HB FITNESS.";
        }

        // Event cancellation deletes the row and re-registration creates a new AUTO_INCREMENT id
        return $this->enqueue(
            'event_registration_confirmed',
            $memberEmail,
            $memberName,
            $loc,
            $subject,
            $body,
            'evt_reg_' . $registrationId,
            self::DEFAULT_MAX_ATTEMPTS,
            date('Y-m-d H:i:s', time() + 86400 * 3)
        );
    }
}
