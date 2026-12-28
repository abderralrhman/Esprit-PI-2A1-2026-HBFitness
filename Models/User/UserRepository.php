<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/User.php';

/**
 * Models/UserRepository.php
 * Encapsulates all PDO persistence for users, password_reset_tokens, and cross-module user statistics.
 */
final class UserRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnexion();
    }

    public function findById(int $id): ?User
    {
        if ($id <= 0) {
            return null;
        }
        $sql = '
            SELECT u.*, r.name AS role_name, s.name AS status_name
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            INNER JOIN user_statuses s ON u.status_id = s.id
            WHERE u.id = :id
            LIMIT 1
        ';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? User::fromArray($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $sql = '
            SELECT u.*, r.name AS role_name, s.name AS status_name
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            INNER JOIN user_statuses s ON u.status_id = s.id
            WHERE u.email = :email
            LIMIT 1
        ';
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ? User::fromArray($row) : null;
    }

    public function findLiveAuthRow(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT u.id, u.full_name, u.auth_version,
                   COALESCE(r.name, 'user') AS role_name,
                   COALESCE(s.name, 'active') AS status_name
            FROM users u
            LEFT JOIN roles r ON r.id = u.role_id
            LEFT JOIN user_statuses s ON s.id = u.status_id
            WHERE u.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findCredentialsById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT email, password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsById(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return (bool)$stmt->fetch();
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null && $excludeId > 0) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = :email AND id <> :id');
            $stmt->execute(['email' => $email, 'id' => $excludeId]);
            return (int)$stmt->fetchColumn() > 0;
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /** @return User[] */
    public function getAllUsers(string $search = '', ?int $roleId = null, ?int $statusId = null): array
    {
        $sql = '
            SELECT u.id, u.full_name, u.email, u.phone, u.role_id, u.status_id,
                   u.created_at, u.updated_at,
                   r.name AS role_name,
                   s.name AS status_name
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            INNER JOIN user_statuses s ON u.status_id = s.id
            WHERE 1 = 1
        ';
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $sql .= ' AND (u.full_name LIKE :search_name OR u.email LIKE :search_email)';
            $params['search_name']  = '%' . $search . '%';
            $params['search_email'] = '%' . $search . '%';
        }
        if ($roleId !== null && $roleId > 0) {
            $sql .= ' AND u.role_id = :role_id';
            $params['role_id'] = $roleId;
        }
        if ($statusId !== null && $statusId > 0) {
            $sql .= ' AND u.status_id = :status_id';
            $params['status_id'] = $statusId;
        }

        $sql .= ' ORDER BY u.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map(static fn(array $row): User => User::fromArray($row), $rows);
    }

    public function getStats(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total_users,
                SUM(CASE WHEN r.name = 'admin' THEN 1 ELSE 0 END) AS total_admins,
                SUM(CASE WHEN r.name = 'coach' THEN 1 ELSE 0 END) AS total_coaches,
                SUM(CASE WHEN r.name = 'user' THEN 1 ELSE 0 END) AS total_regular,
                SUM(CASE WHEN s.name = 'active' THEN 1 ELSE 0 END) AS total_active,
                SUM(CASE WHEN s.name = 'suspended' THEN 1 ELSE 0 END) AS total_suspended
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            INNER JOIN user_statuses s ON u.status_id = s.id
        ";
        $row = $this->db->query($sql)->fetch() ?: [];
        return [
            'total_users'     => (int)($row['total_users'] ?? 0),
            'total_admins'    => (int)($row['total_admins'] ?? 0),
            'total_coaches'   => (int)($row['total_coaches'] ?? 0),
            'total_regular'   => (int)($row['total_regular'] ?? 0),
            'total_active'    => (int)($row['total_active'] ?? 0),
            'total_suspended' => (int)($row['total_suspended'] ?? 0),
        ];
    }

    public function getAuthVersion(int $id): ?int
    {
        $stmt = $this->db->prepare('SELECT auth_version FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (int)$val : null;
    }

    public function hasAnyAdmin(): bool
    {
        $stmt = $this->db->query("
            SELECT COUNT(*)
            FROM users u
            INNER JOIN roles r ON u.role_id = r.id
            WHERE r.name = 'admin'
        ");
        return (int)$stmt->fetchColumn() > 0;
    }

    public function create(
        string $fullName,
        string $email,
        string $passwordHash,
        ?string $phone,
        int $roleId,
        int $statusId
    ): bool {
        $stmt = $this->db->prepare('
            INSERT INTO users (full_name, email, password_hash, phone, role_id, status_id)
            VALUES (:full_name, :email, :password_hash, :phone, :role_id, :status_id)
        ');
        return $stmt->execute([
            'full_name'     => $fullName,
            'email'         => $email,
            'password_hash' => $passwordHash,
            'phone'         => $phone,
            'role_id'       => $roleId,
            'status_id'     => $statusId,
        ]);
    }

    public function updateByAdmin(
        int $id,
        string $fullName,
        string $email,
        ?string $passwordHash,
        ?string $phone,
        int $roleId,
        int $statusId,
        bool $bumpAuthVersion
    ): bool {
        $authVersionSql = $bumpAuthVersion ? ', auth_version = auth_version + 1' : '';
        if ($passwordHash !== null) {
            $stmt = $this->db->prepare("
                UPDATE users
                SET full_name = :full_name,
                    email = :email,
                    password_hash = :password_hash,
                    phone = :phone,
                    role_id = :role_id,
                    status_id = :status_id{$authVersionSql}
                WHERE id = :id
            ");
            return $stmt->execute([
                'full_name'     => $fullName,
                'email'         => $email,
                'password_hash' => $passwordHash,
                'phone'         => $phone,
                'role_id'       => $roleId,
                'status_id'     => $statusId,
                'id'            => $id,
            ]);
        }

        $stmt = $this->db->prepare("
            UPDATE users
            SET full_name = :full_name,
                email = :email,
                phone = :phone,
                role_id = :role_id,
                status_id = :status_id{$authVersionSql}
            WHERE id = :id
        ");
        return $stmt->execute([
            'full_name' => $fullName,
            'email'     => $email,
            'phone'     => $phone,
            'role_id'   => $roleId,
            'status_id' => $statusId,
            'id'        => $id,
        ]);
    }

    /**
     * Atomically updates the user's own profile, revokes reset tokens on sensitive changes,
     * and returns ['ok' => bool, 'auth_version' => ?int].
     */
    public function updateOwnProfileTransaction(
        int $userId,
        string $fullName,
        string $email,
        ?string $phone,
        ?string $newPasswordHash,
        bool $securitySensitive
    ): array {
        $this->db->beginTransaction();
        try {
            if ($newPasswordHash !== null) {
                $stmt = $this->db->prepare('
                    UPDATE users
                    SET full_name = :full_name, email = :email, phone = :phone,
                        password_hash = :password_hash, auth_version = auth_version + 1
                    WHERE id = :id
                ');
                $ok = $stmt->execute([
                    'full_name'     => $fullName,
                    'email'         => $email,
                    'phone'         => $phone,
                    'password_hash' => $newPasswordHash,
                    'id'            => $userId,
                ]);
            } else {
                $authBumpSql = $securitySensitive ? ', auth_version = auth_version + 1' : '';
                $stmt = $this->db->prepare("
                    UPDATE users
                    SET full_name = :full_name, email = :email, phone = :phone{$authBumpSql}
                    WHERE id = :id
                ");
                $ok = $stmt->execute([
                    'full_name' => $fullName,
                    'email'     => $email,
                    'phone'     => $phone,
                    'id'        => $userId,
                ]);
            }

            $newAuthVersion = null;
            if ($ok && $securitySensitive) {
                $this->deletePasswordResetTokensForUser($userId);
                $newAuthVersion = $this->getAuthVersion($userId);
            }

            $this->db->commit();
            return ['ok' => $ok, 'auth_version' => $newAuthVersion];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteById(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $ok = $stmt->execute(['id' => $id]);
        return $ok && $stmt->rowCount() > 0;
    }

    // =========================================================================
    // PASSWORD RESET TOKENS
    // =========================================================================
    public function pruneExpiredPasswordResetTokens(): void
    {
        $this->db->exec('DELETE FROM password_reset_tokens WHERE expires_at <= CURRENT_TIMESTAMP');
    }

    public function replacePasswordResetToken(int $userId, string $tokenHash, string $expiresAt): void
    {
        $this->deletePasswordResetTokensForUser($userId);
        $stmt = $this->db->prepare('
            INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
            VALUES (:user_id, :token_hash, :expires_at)
        ');
        $stmt->execute([
            'user_id'    => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
        ]);
    }

    public function deletePasswordResetTokensForUser(int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM password_reset_tokens WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
    }

    public function isPasswordResetTokenValid(string $tokenHash): bool
    {
        $stmt = $this->db->prepare('
            SELECT id
            FROM password_reset_tokens
            WHERE token_hash = :token_hash AND expires_at > CURRENT_TIMESTAMP
            LIMIT 1
        ');
        $stmt->execute(['token_hash' => $tokenHash]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Atomically locks & consumes a single-use password reset token, updates the password hash,
     * bumps auth_version to revoke active sessions, and deletes all reset tokens for the user.
     */
    public function consumePasswordResetTokenAndUpdatePassword(string $tokenHash, string $newPasswordHash): bool
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('
                SELECT user_id
                FROM password_reset_tokens
                WHERE token_hash = :token_hash AND expires_at > CURRENT_TIMESTAMP
                LIMIT 1
                FOR UPDATE
            ');
            $stmt->execute(['token_hash' => $tokenHash]);
            $userId = $stmt->fetchColumn();
            if (!$userId) {
                $this->db->rollBack();
                return false;
            }

            $upd = $this->db->prepare('
                UPDATE users
                SET password_hash = :password_hash, auth_version = auth_version + 1
                WHERE id = :id
            ');
            $upd->execute([
                'password_hash' => $newPasswordHash,
                'id'            => (int)$userId,
            ]);

            $this->deletePasswordResetTokensForUser((int)$userId);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // =========================================================================
    // CROSS-MODULE USER & PLATFORM SUMMARIES
    // =========================================================================
    public function getUserCrossModuleSummary(int $userId): array
    {
        $stmt = $this->db->prepare('
            SELECT
                (SELECT COUNT(*) FROM articles WHERE author_id = :u1 AND deleted_at IS NULL) AS articles,
                (SELECT COUNT(*) FROM recipes WHERE author_id = :u2) AS recipes,
                (SELECT COUNT(*) FROM booking WHERE user_id = :u3 AND status = "confirmed") AS bookings,
                (SELECT COUNT(*) FROM event_registrations WHERE user_id = :u4) AS event_registrations,
                (SELECT COUNT(*) FROM market_order WHERE buyer_id = :u5) AS market_orders,
                (SELECT COALESCE(SUM(points_delta), 0) FROM hb_points_ledger WHERE user_id = :u6) AS hb_points
        ');
        $stmt->execute([
            'u1' => $userId,
            'u2' => $userId,
            'u3' => $userId,
            'u4' => $userId,
            'u5' => $userId,
            'u6' => $userId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'articles'            => (int)($row['articles'] ?? 0),
            'recipes'             => (int)($row['recipes'] ?? 0),
            'bookings'            => (int)($row['bookings'] ?? 0),
            'event_registrations' => (int)($row['event_registrations'] ?? 0),
            'market_orders'       => (int)($row['market_orders'] ?? 0),
            'hb_points'           => (int)($row['hb_points'] ?? 0),
        ];
    }

    public function getRecentEventRegistrations(int $userId, int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            'SELECT er.event_id, e.title, e.event_date
             FROM event_registrations er
             INNER JOIN events e ON e.id = er.event_id
             WHERE er.user_id = :uid
             ORDER BY e.event_date DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPlatformOverviewStats(): array
    {
        $row = $this->db->query("
            SELECT
                (SELECT COUNT(*) FROM articles WHERE status = 'published' AND deleted_at IS NULL) AS published_articles,
                (SELECT COUNT(*) FROM articles WHERE status = 'draft' AND deleted_at IS NULL) AS draft_articles,
                (SELECT COUNT(*) FROM recipes) AS recipes,
                (SELECT COUNT(*) FROM workout_plans) AS workout_plans,
                (SELECT COUNT(*) FROM listing WHERE status = 'available') AS available_listings,
                (SELECT COUNT(*) FROM market_order WHERE status = 'pending') AS pending_orders,
                (SELECT COUNT(*) FROM training_session WHERE start_at > NOW()) AS upcoming_sessions,
                (SELECT COUNT(*) FROM booking WHERE status = 'confirmed') AS confirmed_bookings,
                (SELECT COUNT(*) FROM events WHERE event_date > NOW()) AS upcoming_events,
                (SELECT COUNT(*) FROM event_registrations) AS event_registrations
        ")->fetch(PDO::FETCH_ASSOC) ?: [];

        return array_map('intval', $row);
    }
}
