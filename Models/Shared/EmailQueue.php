<?php
declare(strict_types=1);

/**
 * Models/Shared/EmailQueue.php
 * Encapsulated domain entity for a transactional `email_queue` job.
 */
final class EmailQueue
{
    public function __construct(
        private int $id,
        private string $messageType,
        private string $recipientEmail,
        private ?string $recipientName,
        private string $locale,
        private string $subject,
        private ?string $bodyText,
        private string $status,
        private int $attempts,
        private int $maxAttempts,
        private int $manualRetries,
        private string $availableAt,
        private ?string $expiresAt,
        private ?string $lockedAt,
        private ?string $lockToken,
        private ?string $sentAt,
        private ?string $lastError,
        private string $idempotencyKey,
        private string $createdAt,
        private string $updatedAt
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            (int)($row['id'] ?? 0),
            (string)($row['message_type'] ?? ''),
            (string)($row['recipient_email'] ?? ''),
            isset($row['recipient_name']) && $row['recipient_name'] !== '' ? (string)$row['recipient_name'] : null,
            (string)($row['locale'] ?? 'en'),
            (string)($row['subject'] ?? ''),
            array_key_exists('body_text', $row) && $row['body_text'] !== null ? (string)$row['body_text'] : null,
            (string)($row['status'] ?? 'pending'),
            (int)($row['attempts'] ?? 0),
            (int)($row['max_attempts'] ?? 3),
            (int)($row['manual_retries'] ?? 0),
            (string)($row['available_at'] ?? ''),
            isset($row['expires_at']) && $row['expires_at'] !== '' ? (string)$row['expires_at'] : null,
            isset($row['locked_at']) && $row['locked_at'] !== '' ? (string)$row['locked_at'] : null,
            isset($row['lock_token']) && $row['lock_token'] !== '' ? (string)$row['lock_token'] : null,
            isset($row['sent_at']) && $row['sent_at'] !== '' ? (string)$row['sent_at'] : null,
            isset($row['last_error']) && $row['last_error'] !== '' ? (string)$row['last_error'] : null,
            (string)($row['idempotency_key'] ?? ''),
            (string)($row['created_at'] ?? ''),
            (string)($row['updated_at'] ?? '')
        );
    }

    public function getId(): int { return $this->id; }
    public function getMessageType(): string { return $this->messageType; }
    public function getRecipientEmail(): string { return $this->recipientEmail; }
    public function getRecipientName(): ?string { return $this->recipientName; }
    public function getLocale(): string { return $this->locale; }
    public function getSubject(): string { return $this->subject; }
    public function getBodyText(): ?string { return $this->bodyText; }
    public function getStatus(): string { return $this->status; }
    public function getAttempts(): int { return $this->attempts; }
    public function getMaxAttempts(): int { return $this->maxAttempts; }
    public function getManualRetries(): int { return $this->manualRetries; }
    public function getAvailableAt(): string { return $this->availableAt; }
    public function getExpiresAt(): ?string { return $this->expiresAt; }
    public function getLockedAt(): ?string { return $this->lockedAt; }
    public function getLockToken(): ?string { return $this->lockToken; }
    public function getSentAt(): ?string { return $this->sentAt; }
    public function getLastError(): ?string { return $this->lastError; }
    public function getIdempotencyKey(): string { return $this->idempotencyKey; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }

    public function canAdminRetry(): bool
    {
        if ($this->status !== 'failed' || $this->bodyText === null || $this->manualRetries >= 2) {
            return false;
        }
        if ($this->expiresAt !== null && strtotime($this->expiresAt) <= time()) {
            return false;
        }
        return true;
    }

    public function getMaskedRecipient(): string
    {
        $parts = explode('@', $this->recipientEmail, 2);
        if (count($parts) !== 2) {
            return '***';
        }
        $local = $parts[0];
        $domain = $parts[1];
        $prefix = mb_strlen($local, 'UTF-8') > 2 ? mb_substr($local, 0, 2, 'UTF-8') : mb_substr($local, 0, 1, 'UTF-8');
        return $prefix . '***@' . $domain;
    }

    /**
     * Safe redacted representation for Admin dashboard (never includes body_text or lock_token).
     */
    public function toSafeAdminArray(): array
    {
        return [
            'id' => $this->id,
            'messageType' => $this->messageType,
            'recipientMasked' => $this->getMaskedRecipient(),
            'locale' => $this->locale,
            'subject' => $this->subject,
            'status' => $this->status,
            'attempts' => $this->attempts,
            'maxAttempts' => $this->maxAttempts,
            'manualRetries' => $this->manualRetries,
            'availableAt' => $this->availableAt,
            'expiresAt' => $this->expiresAt,
            'sentAt' => $this->sentAt,
            'lastError' => $this->lastError,
            'createdAt' => $this->createdAt,
            'canRetry' => $this->canAdminRetry(),
            'hasPayload' => $this->bodyText !== null,
        ];
    }
}
