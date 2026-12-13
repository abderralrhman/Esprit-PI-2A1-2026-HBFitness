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
        return $this->pdo->query(
            'SELECT u.id, u.full_name
             FROM users u JOIN roles r ON r.id=u.role_id
             WHERE r.name IN (\'coach\', \'admin\') AND u.status_id=1
             ORDER BY u.full_name'
        )->fetchAll();
    }

    public function book(int $sessionId, int $userId): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('SELECT max_participants, start_at FROM training_session WHERE id=? FOR UPDATE');
            $stmt->execute([$sessionId]);
            $session = $stmt->fetch();
            if (!$session) throw new DomainException('This session no longer exists.');
            if (strtotime((string)$session['start_at']) <= time()) throw new DomainException('This session has already started.');

            $exists = $this->pdo->prepare(
                'SELECT id, status FROM booking WHERE session_id=? AND user_id=?'
            );
            $exists->execute([$sessionId, $userId]);
            $booking = $exists->fetch();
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
                $update = $this->pdo->prepare(
                    'UPDATE booking SET status=\'confirmed\', booked_at=CURRENT_TIMESTAMP WHERE id=?'
                );
                $update->execute([(int)$booking['id']]);
            } else {
                $insert = $this->pdo->prepare(
                    'INSERT INTO booking (session_id, user_id, status, booked_at) VALUES (?, ?, \'confirmed\', CURRENT_TIMESTAMP)'
                );
                $insert->execute([$sessionId, $userId]);
            }
            $this->pdo->commit();
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $error;
        }
    }

    public function cancel(int $sessionId, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE booking b
             INNER JOIN training_session ts ON ts.id = b.session_id
             SET b.status = 'cancelled'
             WHERE b.session_id = ? AND b.user_id = ? AND b.status = 'confirmed' AND ts.start_at > NOW()"
        );
        $stmt->execute([$sessionId, $userId]);
        return $stmt->rowCount() === 1;
    }

    public function bookingsForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT b.*, ts.title AS session_title, ts.start_at, ts.location,
                    u.full_name AS coach_name
             FROM booking b
             JOIN training_session ts ON ts.id=b.session_id
             JOIN users u ON u.id=ts.coach_id
             WHERE b.user_id=? AND b.status=\'confirmed\'
             ORDER BY ts.start_at ASC'
        );
        $stmt->execute([$userId]);
        return array_map([Booking::class, 'fromArray'], $stmt->fetchAll());
    }

    public function bookingsForSession(int $sessionId): array
    {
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
