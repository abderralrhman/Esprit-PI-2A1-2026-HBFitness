<?php
declare(strict_types=1);

require_once __DIR__ . '/TrainingSession.php';
require_once __DIR__ . '/Booking.php';

final class SessionRepository
{
    public function __construct(private PDO $pdo)
    {
        // Schema is managed canonically by hbfitess.sql; no per-request DDL.
    }

    public function upcoming(): array
    {
        // Fetch future sessions with the coach name and number of confirmed places for each one.
        $rows = $this->pdo->query(
            'SELECT ts.*, u.full_name AS coach_name,
                    (SELECT COUNT(*) FROM booking b WHERE b.session_id = ts.id AND b.status = \'confirmed\') AS confirmed_count
             FROM training_session ts
             JOIN users u ON u.id = ts.coach_id
             WHERE ts.start_at >= NOW()
             ORDER BY ts.start_at ASC'
        )->fetchAll();

        return array_map(static function (array $row): array {
            $session = TrainingSession::fromArray($row);
            return ['session' => $session, 'confirmed_count' => (int)($row['confirmed_count'] ?? 0)];
        }, $rows);
    }

    public function allSessions(?int $coachId = null): array
    {
        // Admins can request every session; a coach can pass an ID to see only their sessions.
        $sql = 'SELECT ts.*, u.full_name AS coach_name
                FROM training_session ts
                JOIN users u ON u.id = ts.coach_id';
        $params = [];
        if ($coachId !== null) {
            $sql .= ' WHERE ts.coach_id = ?';
            $params[] = $coachId;
        }
        $sql .= ' ORDER BY ts.start_at DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return array_map([TrainingSession::class, 'fromArray'], $stmt->fetchAll());
    }

    public function find(int $id): ?TrainingSession
    {
        // Return one session with its coach's name, or null when the ID does not exist.
        $stmt = $this->pdo->prepare(
            'SELECT ts.*, u.full_name AS coach_name
             FROM training_session ts JOIN users u ON u.id = ts.coach_id
             WHERE ts.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? TrainingSession::fromArray($row) : null;
    }

    public function create(array $data): int
    {
        // Insert the validated session fields and return the new row's ID.
        $stmt = $this->pdo->prepare(
            'INSERT INTO training_session (title, mode, start_at, duration_min, max_participants, location, coach_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['title'], $data['mode'], $data['start_at'], $data['duration_min'],
            $data['max_participants'], $data['location'], $data['coach_id']
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function isEligibleCoach(int $coachId): bool
    {
        if ($coachId < 1) {
            return false;
        }
        $stmt = $this->pdo->prepare(
            "SELECT 1
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             INNER JOIN user_statuses s ON s.id = u.status_id
             WHERE u.id = ? AND r.name IN ('coach', 'admin') AND s.name = 'active'
             LIMIT 1"
        );
        $stmt->execute([$coachId]);
        return (bool)$stmt->fetchColumn();
    }

    public function update(int $id, array $data): bool
    {
        // Replace the editable fields for an existing session with transactional capacity validation.
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT id FROM training_session WHERE id=? FOR UPDATE');
            $lock->execute([$id]);
            if (!$lock->fetch()) {
                $this->pdo->rollBack();
                return false;
            }
            $confirmedStmt = $this->pdo->prepare("SELECT COUNT(*) FROM booking WHERE session_id=? AND status='confirmed'");
            $confirmedStmt->execute([$id]);
            $confirmedCount = (int)$confirmedStmt->fetchColumn();
            if ((int)$data['max_participants'] < $confirmedCount) {
                throw new DomainException("Capacity cannot be lower than the number of confirmed bookings ({$confirmedCount}).");
            }

            $stmt = $this->pdo->prepare(
                'UPDATE training_session
                 SET title=?, mode=?, start_at=?, duration_min=?, max_participants=?, location=?, coach_id=?
                 WHERE id=?'
            );
            $stmt->execute([
                $data['title'], $data['mode'], $data['start_at'], $data['duration_min'],
                $data['max_participants'], $data['location'], $data['coach_id'], $id
            ]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function delete(int $id): bool
    {
        // Delete one session; restricted by foreign key when existing bookings are present.
        try {
            $stmt = $this->pdo->prepare('DELETE FROM training_session WHERE id=?');
            $stmt->execute([$id]);
            return $stmt->rowCount() === 1;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000' || (int)($e->errorInfo[1] ?? 0) === 1451) {
                throw new DomainException('This session cannot be deleted because it has existing bookings.');
            }
            throw $e;
        }
    }

    public function coaches(): array
    {
        // Only active coaches and admins can be assigned to a session.
        return $this->pdo->query(
            'SELECT u.id, u.full_name
             FROM users u JOIN roles r ON r.id=u.role_id
             WHERE r.name IN (\'coach\', \'admin\') AND u.status_id=1
             ORDER BY u.full_name'
        )->fetchAll();
    }

    public function book(int $sessionId, int $userId): void
    {
        // Keep the capacity check and booking write in one transaction so concurrent requests cannot overbook.
        $this->pdo->beginTransaction();
        try {
            // Lock the session row while checking its start time and available capacity.
            $stmt = $this->pdo->prepare('SELECT title, location, max_participants, start_at FROM training_session WHERE id=? FOR UPDATE');
            $stmt->execute([$sessionId]);
            $session = $stmt->fetch();
            if (!$session) throw new DomainException('This session no longer exists.');
            if (strtotime((string)$session['start_at']) <= time()) throw new DomainException('This session has already started.');

            $exists = $this->pdo->prepare(
                'SELECT id, status FROM booking WHERE session_id=? AND user_id=?'
            );
            $exists->execute([$sessionId, $userId]);
            $booking = $exists->fetch();
            // A cancelled booking can be reactivated, but an already confirmed one is a duplicate.
            if ($booking && $booking['status'] === 'confirmed') {
                throw new DomainException('You already have a place in this session.');
            }

            $count = $this->pdo->prepare(
                'SELECT COUNT(*) FROM booking WHERE session_id=? AND status=\'confirmed\''
            );
            $count->execute([$sessionId]);
            if ((int)$count->fetchColumn() >= (int)$session['max_participants']) {
                throw new DomainException('This session is full.');
            }

            if ($booking) {
                // Reuse the existing unique session/member row when restoring a cancelled booking.
                $bookingId = (int)$booking['id'];
                $update = $this->pdo->prepare(
                    'UPDATE booking SET status=\'confirmed\', booked_at=CURRENT_TIMESTAMP WHERE id=?'
                );
                $update->execute([$bookingId]);
            } else {
                // Create a new confirmed booking when the member has never booked this session.
                $insert = $this->pdo->prepare(
                    'INSERT INTO booking (session_id, user_id, status, booked_at) VALUES (?, ?, \'confirmed\', CURRENT_TIMESTAMP)'
                );
                $insert->execute([$sessionId, $userId]);
                $bookingId = (int)$this->pdo->lastInsertId();
            }

            // Transactional outbox: enqueue coaching confirmation email inside the same transaction
            require_once __DIR__ . '/../Shared/EmailQueueRepository.php';
            require_once __DIR__ . '/../../Services/EmailQueueService.php';
            $eqRepo = new EmailQueueRepository($this->pdo);
            if ($eqRepo->isReady()) {
                $uStmt = $this->pdo->prepare('SELECT email, full_name FROM users WHERE id = ? LIMIT 1');
                $uStmt->execute([$userId]);
                $uRow = $uStmt->fetch();
                $bStmt = $this->pdo->prepare('SELECT booked_at FROM booking WHERE id = ? LIMIT 1');
                $bStmt->execute([$bookingId]);
                $bookedAt = (string)($bStmt->fetchColumn() ?: date('Y-m-d H:i:s'));
                if ($uRow && !empty($uRow['email'])) {
                    $locale = function_exists('current_language') ? current_language() : 'en';
                    (new EmailQueueService($eqRepo))->enqueueCoachingBookingConfirmation(
                        $bookingId,
                        $bookedAt,
                        (string)$uRow['email'],
                        (string)$uRow['full_name'],
                        (string)$session['title'],
                        (string)$session['start_at'],
                        (string)$session['location'],
                        $locale
                    );
                }
            }

            $this->pdo->commit();
        } catch (Throwable $error) {
            // Undo partial work on any validation or database error, then let the caller handle the error.
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
    }

    public function cancel(int $sessionId, int $userId): bool
    {
        // Only an active booking is cancellable; true means one row changed.
        $stmt = $this->pdo->prepare(
            "UPDATE booking b
             INNER JOIN training_session ts ON ts.id = b.session_id
             SET b.status = 'cancelled'
             WHERE b.session_id = ? AND b.user_id = ? AND b.status = 'confirmed' AND ts.start_at > NOW()"
        );
        $stmt->execute([$sessionId, $userId]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Atomically reschedules a member's confirmed upcoming booking to another upcoming session.
     * Locks both session rows in deterministic ID order to prevent deadlocks and overbooking,
     * and protects bookings that have already been checked in via QR attendance.
     */
    public function reschedule(int $fromSessionId, int $toSessionId, int $userId): void
    {
        if ($fromSessionId < 1 || $toSessionId < 1 || $fromSessionId === $toSessionId) {
            throw new DomainException('Choose a different upcoming session to reschedule to.');
        }

        $firstId = min($fromSessionId, $toSessionId);
        $secondId = max($fromSessionId, $toSessionId);

        $this->pdo->beginTransaction();
        try {
            $lockStmt = $this->pdo->prepare(
                'SELECT id, max_participants, start_at FROM training_session WHERE id IN (?, ?) ORDER BY id ASC FOR UPDATE'
            );
            $lockStmt->execute([$firstId, $secondId]);
            $lockedRows = [];
            foreach ($lockStmt->fetchAll() as $row) {
                $lockedRows[(int)$row['id']] = $row;
            }

            if (!isset($lockedRows[$fromSessionId]) || !isset($lockedRows[$toSessionId])) {
                throw new DomainException('One of the selected sessions no longer exists.');
            }
            if (strtotime((string)$lockedRows[$fromSessionId]['start_at']) <= time()) {
                throw new DomainException('Past or in-progress bookings cannot be rescheduled.');
            }
            if (strtotime((string)$lockedRows[$toSessionId]['start_at']) <= time()) {
                throw new DomainException('The target session has already started.');
            }

            $srcStmt = $this->pdo->prepare(
                "SELECT id, status FROM booking WHERE session_id = ? AND user_id = ? FOR UPDATE"
            );
            $srcStmt->execute([$fromSessionId, $userId]);
            $srcBooking = $srcStmt->fetch();
            if (!$srcBooking || $srcBooking['status'] !== 'confirmed') {
                throw new DomainException('No active confirmed booking was found to reschedule.');
            }

            try {
                $qrStmt = $this->pdo->prepare(
                    "SELECT 1 FROM qr_checkin_tokens
                     WHERE scope = 'session' AND entity_id = ? AND user_id = ? AND checked_in_at IS NOT NULL
                     LIMIT 1"
                );
                $qrStmt->execute([$fromSessionId, $userId]);
                if ($qrStmt->fetchColumn() !== false) {
                    throw new DomainException('This booking has already been checked in and cannot be rescheduled.');
                }
            } catch (PDOException $e) {
                if ($e->getCode() !== '42S02') {
                    throw $e;
                }
            }

            $dstStmt = $this->pdo->prepare(
                'SELECT id, status FROM booking WHERE session_id = ? AND user_id = ? FOR UPDATE'
            );
            $dstStmt->execute([$toSessionId, $userId]);
            $dstBooking = $dstStmt->fetch();
            if ($dstBooking && $dstBooking['status'] === 'confirmed') {
                throw new DomainException('You already have a confirmed place in the selected session.');
            }

            $cntStmt = $this->pdo->prepare(
                "SELECT COUNT(*) FROM booking WHERE session_id = ? AND status = 'confirmed'"
            );
            $cntStmt->execute([$toSessionId]);
            if ((int)$cntStmt->fetchColumn() >= (int)$lockedRows[$toSessionId]['max_participants']) {
                throw new DomainException('The selected target session is full.');
            }

            $this->pdo->prepare("UPDATE booking SET status = 'cancelled' WHERE id = ?")
                ->execute([(int)$srcBooking['id']]);

            if ($dstBooking) {
                $this->pdo->prepare(
                    "UPDATE booking SET status = 'confirmed', booked_at = CURRENT_TIMESTAMP WHERE id = ?"
                )->execute([(int)$dstBooking['id']]);
            } else {
                $this->pdo->prepare(
                    "INSERT INTO booking (session_id, user_id, status, booked_at) VALUES (?, ?, 'confirmed', CURRENT_TIMESTAMP)"
                )->execute([$toSessionId, $userId]);
            }

            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }

    public function bookingsForUser(int $userId): array
    {
        // Load a member's confirmed bookings plus upcoming cancelled bookings eligible for re-confirmation.
        $stmt = $this->pdo->prepare(
            "SELECT b.*, ts.title AS session_title, ts.start_at, ts.location,
                    u.full_name AS coach_name
             FROM booking b
             JOIN training_session ts ON ts.id=b.session_id
             JOIN users u ON u.id=ts.coach_id
             WHERE b.user_id=? AND (b.status='confirmed' OR (b.status='cancelled' AND ts.start_at > NOW()))
             ORDER BY ts.start_at ASC"
        );
        $stmt->execute([$userId]);
        return array_map([Booking::class, 'fromArray'], $stmt->fetchAll());
    }

    /**
     * Safely deletes a cancelled booking that has NO checked-in QR attendance history.
     * Active confirmed bookings and historically checked-in attendance records are strictly protected.
     */
    public function deleteCancelledBooking(int $bookingId, ?int $coachId = null): bool
    {
        $sql = "DELETE b FROM booking b
                INNER JOIN training_session ts ON ts.id = b.session_id
                WHERE b.id = :bid AND b.status = 'cancelled'
                  AND NOT EXISTS (
                      SELECT 1 FROM qr_checkin_tokens t
                      WHERE t.scope = 'session' AND t.entity_id = b.session_id
                        AND t.user_id = b.user_id AND t.checked_in_at IS NOT NULL
                  )";
        $params = ['bid' => $bookingId];
        if ($coachId !== null) {
            $sql .= ' AND ts.coach_id = :cid';
            $params['cid'] = $coachId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() === 1;
    }

    public function bookingsForSession(int $sessionId): array
    {
        // Include both coach and member names so the management page can list attendees.
        $stmt = $this->pdo->prepare(
            'SELECT b.*, ts.title AS session_title, ts.start_at, ts.location,
                    coach.full_name AS coach_name, member.full_name AS user_name
             FROM booking b
             JOIN training_session ts ON ts.id=b.session_id
             JOIN users coach ON coach.id=ts.coach_id
             JOIN users member ON member.id=b.user_id
             WHERE b.session_id=?
             ORDER BY b.booked_at DESC'
        );
        $stmt->execute([$sessionId]);
        return array_map([Booking::class, 'fromArray'], $stmt->fetchAll());
    }

    public function stats(?int $coachId = null): array
    {
        // Count sessions and confirmed bookings overall, or only for one coach when an ID is supplied.
        $where = $coachId === null ? '' : ' WHERE ts.coach_id=?';
        $params = $coachId === null ? [] : [$coachId];
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(DISTINCT ts.id) AS session_count,
                    COALESCE(SUM(b.status=\'confirmed\'), 0) AS booking_count
             FROM training_session ts
             LEFT JOIN booking b ON b.session_id=ts.id
             ' . $where
        );
        $stmt->execute($params);
        return $stmt->fetch() ?: ['session_count' => 0, 'booking_count' => 0];
    }
}
