<?php
declare(strict_types=1);

/**
 * Models/QrCheckinRepository.php
 * Secure opaque-token QR Check-in for Event Registrations and Coaching Bookings.
 * - Uses SHA-256 hashed 256-bit random tokens (zero PII, zero sequential IDs).
 * - Enforces scope/entity binding, expiration, cancellation revocation,
 *   staff authorization, and transactional idempotency (FOR UPDATE).
 * - Degrades gracefully when migration 2026_12_13_0003_qr_checkin is not applied.
 */
final class QrCheckinRepository
{
    private ?bool $available = null;

    public function __construct(private PDO $pdo) {}

    public function isAvailable(): bool
    {
        if ($this->available !== null) return $this->available;
        $stmt = $this->pdo->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'qr_checkin_tokens' LIMIT 1");
        return $this->available = ($stmt->fetchColumn() !== false);
    }

    /**
     * Issues (or re-issues) an opaque check-in token for an eligible active participant.
     */
    public function issueToken(string $scope, int $entityId, int $userId): array
    {
        if (!$this->isAvailable()) {
            throw new DomainException('QR Check-in requires the QR database migration (2026_12_13_0003_qr_checkin).');
        }
        if (!in_array($scope, ['event', 'session'], true) || $entityId < 1) {
            throw new DomainException('Invalid check-in scope or target.');
        }

        if ($scope === 'event') {
            $chk = $this->pdo->prepare('
                SELECT e.title, e.event_date AS starts_at, e.location
                FROM event_registrations er
                INNER JOIN events e ON e.id = er.event_id
                WHERE er.event_id = :eid AND er.user_id = :uid
                LIMIT 1
            ');
            $chk->execute(['eid' => $entityId, 'uid' => $userId]);
            $meta = $chk->fetch(PDO::FETCH_ASSOC);
            if (!$meta) {
                throw new DomainException('Active event registration required to generate a check-in pass.');
            }
            $expiresAt = date('Y-m-d H:i:s', strtotime($meta['starts_at']) + 4 * 3600);
        } else {
            $chk = $this->pdo->prepare("
                SELECT ts.title, ts.start_at AS starts_at, ts.location, ts.duration_min
                FROM booking b
                INNER JOIN training_session ts ON ts.id = b.session_id
                WHERE b.session_id = :eid AND b.user_id = :uid AND b.status = 'confirmed'
                LIMIT 1
            ");
            $chk->execute(['eid' => $entityId, 'uid' => $userId]);
            $meta = $chk->fetch(PDO::FETCH_ASSOC);
            if (!$meta) {
                throw new DomainException('Confirmed coaching booking required to generate a check-in pass.');
            }
            $expiresAt = date('Y-m-d H:i:s', strtotime($meta['starts_at']) + ((int)$meta['duration_min'] + 120) * 60);
        }

        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);

        $stmt = $this->pdo->prepare('
            INSERT INTO qr_checkin_tokens (scope, entity_id, user_id, token_hash, expires_at, revoked_at)
            VALUES (:sc, :eid, :uid, :th, :exp, NULL)
            ON DUPLICATE KEY UPDATE
                token_hash = IF(checked_in_at IS NULL, VALUES(token_hash), token_hash),
                expires_at = VALUES(expires_at),
                revoked_at = NULL
        ');
        $stmt->execute(['sc' => $scope, 'eid' => $entityId, 'uid' => $userId, 'th' => $tokenHash, 'exp' => $expiresAt]);

        $rowStmt = $this->pdo->prepare('SELECT checked_in_at FROM qr_checkin_tokens WHERE scope = :sc AND entity_id = :eid AND user_id = :uid LIMIT 1');
        $rowStmt->execute(['sc' => $scope, 'eid' => $entityId, 'uid' => $userId]);
        $checkedInAt = $rowStmt->fetchColumn();

        return [
            'scope'         => $scope,
            'entity_id'     => $entityId,
            'title'         => (string)$meta['title'],
            'starts_at'     => (string)$meta['starts_at'],
            'location'      => (string)$meta['location'],
            'token'         => $rawToken,
            'expires_at'    => $expiresAt,
            'checked_in_at' => $checkedInAt !== false ? $checkedInAt : null,
        ];
    }

    public function revokeToken(string $scope, int $entityId, int $userId): void
    {
        if (!$this->isAvailable()) return;
        $this->pdo->prepare('UPDATE qr_checkin_tokens SET revoked_at = NOW() WHERE scope = :sc AND entity_id = :eid AND user_id = :uid')
            ->execute(['sc' => $scope, 'eid' => $entityId, 'uid' => $userId]);
    }

    /**
     * Transactional staff verification with row lock (FOR UPDATE) preventing duplicate check-ins.
     */
    public function verifyAndCheckIn(string $rawToken, string $expectedScope, int $expectedEntityId, User $staffUser): array
    {
        if (!$this->isAvailable()) {
            throw new DomainException('QR Check-in requires the QR database migration.');
        }
        $cleanToken = trim($rawToken);
        if (!preg_match('/^[a-f0-9]{64}$/i', $cleanToken)) {
            throw new DomainException('Invalid QR check-in token format.');
        }
        if (!in_array($expectedScope, ['event', 'session'], true) || $expectedEntityId < 1) {
            throw new DomainException('Select a valid event or coaching session.');
        }

        // Authorize staff scope: Admin can check in both; Coach can only check in own sessions
        $role = $staffUser->getRoleName();
        if ($role === 'coach') {
            if ($expectedScope !== 'session') {
                throw new DomainException('Only administrators can verify event check-ins.');
            }
            $own = $this->pdo->prepare('SELECT 1 FROM training_session WHERE id = :id AND coach_id = :cid LIMIT 1');
            $own->execute(['id' => $expectedEntityId, 'cid' => $staffUser->getId()]);
            if ($own->fetchColumn() === false) {
                throw new DomainException('You are not authorized to check in participants for this session.');
            }
        } elseif ($role !== 'admin') {
            throw new DomainException('Staff authorization required.');
        }

        $tokenHash = hash('sha256', strtolower($cleanToken));
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('
                SELECT t.*, u.full_name AS participant_name, s.name AS participant_status
                FROM qr_checkin_tokens t
                INNER JOIN users u ON u.id = t.user_id
                INNER JOIN user_statuses s ON s.id = u.status_id
                WHERE t.token_hash = :th
                LIMIT 1 FOR UPDATE
            ');
            $stmt->execute(['th' => $tokenHash]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new DomainException('QR token not recognized.');
            }
            if ($row['scope'] !== $expectedScope || (int)$row['entity_id'] !== $expectedEntityId) {
                throw new DomainException('QR token belongs to a different event or session.');
            }
            if ($row['revoked_at'] !== null) {
                throw new DomainException('This check-in pass was revoked due to cancellation.');
            }
            if (strtotime((string)$row['expires_at']) < time()) {
                throw new DomainException('This check-in pass has expired.');
            }
            if ($row['participant_status'] !== 'active') {
                throw new DomainException('Participant account is suspended and cannot be checked in.');
            }

            // Re-verify underlying booking/registration is still active
            if ($expectedScope === 'event') {
                $rChk = $this->pdo->prepare('SELECT 1 FROM event_registrations WHERE event_id = :eid AND user_id = :uid LIMIT 1');
                $rChk->execute(['eid' => $expectedEntityId, 'uid' => (int)$row['user_id']]);
            } else {
                $rChk = $this->pdo->prepare("SELECT 1 FROM booking WHERE session_id = :eid AND user_id = :uid AND status = 'confirmed' LIMIT 1");
                $rChk->execute(['eid' => $expectedEntityId, 'uid' => (int)$row['user_id']]);
            }
            if ($rChk->fetchColumn() === false) {
                throw new DomainException('Underlying registration or booking is no longer active.');
            }

            if ($row['checked_in_at'] !== null) {
                $this->pdo->commit();
                return [
                    'status' => 'already_checked_in',
                    'participant_name' => (string)$row['participant_name'],
                    'checked_in_at' => (string)$row['checked_in_at'],
                ];
            }

            $now = date('Y-m-d H:i:s');
            $this->pdo->prepare('UPDATE qr_checkin_tokens SET checked_in_at = :now, checked_in_by = :staff WHERE id = :id')
                ->execute(['now' => $now, 'staff' => $staffUser->getId(), 'id' => (int)$row['id']]);
            $this->pdo->commit();

            return [
                'status' => 'checked_in',
                'participant_name' => (string)$row['participant_name'],
                'checked_in_at' => $now,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function listAttendance(string $scope, int $entityId): array
    {
        if (!$this->isAvailable() || !in_array($scope, ['event', 'session'], true) || $entityId < 1) return [];
        $stmt = $this->pdo->prepare('
            SELECT t.id, t.user_id, u.full_name AS participant_name, t.checked_in_at, t.revoked_at,
                   st.full_name AS checked_in_by_name
            FROM qr_checkin_tokens t
            INNER JOIN users u ON u.id = t.user_id
            LEFT JOIN users st ON st.id = t.checked_in_by
            WHERE t.scope = :sc AND t.entity_id = :eid
            ORDER BY t.checked_in_at DESC, u.full_name ASC
        ');
        $stmt->execute(['sc' => $scope, 'eid' => $entityId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listCheckinEvents(int $limit = 30): array
    {
        $stmt = $this->pdo->prepare('SELECT id, title, event_date FROM events ORDER BY event_date DESC LIMIT :lim');
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listCheckinSessions(?int $coachId = null, int $limit = 30): array
    {
        $sql = $coachId === null
            ? 'SELECT id, title, start_at FROM training_session ORDER BY start_at DESC LIMIT :lim'
            : 'SELECT id, title, start_at FROM training_session WHERE coach_id = :cid ORDER BY start_at DESC LIMIT :lim';
        $stmt = $this->pdo->prepare($sql);
        if ($coachId !== null) {
            $stmt->bindValue(':cid', $coachId, PDO::PARAM_INT);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Generates a standards-compliant ISO/IEC 18004 QR Code SVG for the opaque check-in token (zero external APIs).
     */
    public static function renderVisualMatrixSvg(string $token): string
    {
        require_once __DIR__ . '/../../includes/QrCodeEncoder.php';
        return QrCodeEncoder::renderSvg($token, 6, 4);
    }
}
