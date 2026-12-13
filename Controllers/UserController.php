<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/AuthController.php';

/**
 * Controllers/UserController.php
 * Complete User CRUD with Prepared PDO Statements, SQL JOINs, Validation & CSRF
 */
class UserController
{
    private PDO $db;
    private AuthController $auth;

    public function __construct(?AuthController $auth = null)
    {
        $this->db   = Database::getConnexion();
        $this->auth = $auth ?? new AuthController();
    }

    // =========================================================================
    // READ (with explicit JOIN on roles & user_statuses + Search & Filters)
    // =========================================================================

    /**
     * @return User[]
     */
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

    public function getUserById(int $id): ?User
    {
        if ($id <= 0) {
            return null;
        }
        $sql = '
            SELECT u.id, u.full_name, u.email, u.phone, u.role_id, u.status_id,
                   u.created_at, u.updated_at,
                   r.name AS role_name,
                   s.name AS status_name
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

    /**
     * Aggregated user statistics for Backoffice dashboard (via JOIN)
     */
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

    // =========================================================================
    // VALIDATION HELPERS
    // =========================================================================
    private function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId !== null && $excludeId > 0) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = :email AND id <> :id');
            $stmt->execute(['email' => $email, 'id' => $excludeId]);
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
            $stmt->execute(['email' => $email]);
        }
        return (int)$stmt->fetchColumn() > 0;
    }

    private function roleExists(int $roleId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM roles WHERE id = :id');
        $stmt->execute(['id' => $roleId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function statusExists(int $statusId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM user_statuses WHERE id = :id');
        $stmt->execute(['id' => $statusId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function getRoleNameById(int $roleId): string
    {
        $stmt = $this->db->prepare('SELECT name FROM roles WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $roleId]);
        return (string)($stmt->fetchColumn() ?: '');
    }

    private function getStatusNameById(int $statusId): string
    {
        $stmt = $this->db->prepare('SELECT name FROM user_statuses WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $statusId]);
        return (string)($stmt->fetchColumn() ?: '');
    }

    // =========================================================================
    // CREATE (Admin)
    // =========================================================================
    public function createUser(array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $fullName = trim((string)($post['full_name'] ?? ''));
        $email    = trim((string)($post['email'] ?? ''));
        $password = (string)($post['password'] ?? '');
        $phone    = trim((string)($post['phone'] ?? ''));
        $roleId   = (int)($post['role_id'] ?? 0);
        $statusId = (int)($post['status_id'] ?? 0);

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) < 3 || mb_strlen($fullName) > 120 || !preg_match('/^[\p{L}\s\-\'\.]+$/u', $fullName)) {
            $errors[] = 'Full name must contain only letters and spaces (3 to 120 characters).';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif ($this->emailExists($email)) {
            $errors[] = 'This email address is already registered.';
        }
        if (mb_strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must be at least 8 characters and contain both letters and digits.';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9\s\-]{8,20}$/', $phone)) {
            $errors[] = 'Phone number must contain 8 to 20 digits.';
        }
        if (!$this->roleExists($roleId)) {
            $errors[] = 'Please select a valid role.';
        }
        if (!$this->statusExists($statusId)) {
            $errors[] = 'Please select a valid account status.';
        }

        if (!empty($errors)) {
            return $errors;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare('
            INSERT INTO users (full_name, email, password_hash, phone, role_id, status_id)
            VALUES (:full_name, :email, :password_hash, :phone, :role_id, :status_id)
        ');
        $ok = $stmt->execute([
            'full_name'     => $fullName,
            'email'         => $email,
            'password_hash' => $hash,
            'phone'         => $phone !== '' ? $phone : null,
            'role_id'       => $roleId,
            'status_id'     => $statusId,
        ]);

        return $ok ? [] : ['Failed to create user account.'];
    }

    // =========================================================================
    // UPDATE (Admin)
    // =========================================================================
    public function updateUser(int $id, array $post, int $currentAdminId): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $existing = $this->getUserById($id);
        if (!$existing) {
            return ['User account not found.'];
        }

        $fullName = trim((string)($post['full_name'] ?? ''));
        $email    = trim((string)($post['email'] ?? ''));
        $password = (string)($post['password'] ?? '');
        $phone    = trim((string)($post['phone'] ?? ''));
        $roleId   = (int)($post['role_id'] ?? 0);
        $statusId = (int)($post['status_id'] ?? 0);

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) < 3 || mb_strlen($fullName) > 120 || !preg_match('/^[\p{L}\s\-\'\.]+$/u', $fullName)) {
            $errors[] = 'Full name must contain only letters and spaces (3 to 120 characters).';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif ($this->emailExists($email, $id)) {
            $errors[] = 'Another account already uses this email address.';
        }
        if ($password !== '' && (mb_strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password))) {
            $errors[] = 'New password must be at least 8 characters and contain both letters and digits.';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9\s\-]{8,20}$/', $phone)) {
            $errors[] = 'Phone number must contain 8 to 20 digits.';
        }
        if (!$this->roleExists($roleId)) {
            $errors[] = 'Please select a valid role.';
        }
        if (!$this->statusExists($statusId)) {
            $errors[] = 'Please select a valid account status.';
        }

        // Prevent admin from locking themselves out
        if ($id === $currentAdminId) {
            if ($this->getRoleNameById($roleId) !== 'admin') {
                $errors[] = 'You cannot remove your own administrator role.';
            }
            if ($this->getStatusNameById($statusId) !== 'active') {
                $errors[] = 'You cannot suspend your own administrator account.';
            }
        }

        if (!empty($errors)) {
            return $errors;
        }

        $shouldBumpAuthVersion = $password !== ''
            || $roleId !== $existing->getRoleId()
            || $statusId !== $existing->getStatusId()
            || strtolower($email) !== strtolower($existing->getEmail());

        $authVersionSql = $shouldBumpAuthVersion ? ', auth_version = auth_version + 1' : '';

        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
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
            $ok = $stmt->execute([
                'full_name'     => $fullName,
                'email'         => $email,
                'password_hash' => $hash,
                'phone'         => $phone !== '' ? $phone : null,
                'role_id'       => $roleId,
                'status_id'     => $statusId,
                'id'            => $id,
            ]);
        } else {
            $stmt = $this->db->prepare("
                UPDATE users
                SET full_name = :full_name,
                    email = :email,
                    phone = :phone,
                    role_id = :role_id,
                    status_id = :status_id{$authVersionSql}
                WHERE id = :id
            ");
            $ok = $stmt->execute([
                'full_name' => $fullName,
                'email'     => $email,
                'phone'     => $phone !== '' ? $phone : null,
                'role_id'   => $roleId,
                'status_id' => $statusId,
                'id'        => $id,
            ]);
        }

        if ($ok && $shouldBumpAuthVersion && $id === $currentAdminId && session_status() === PHP_SESSION_ACTIVE) {
            $verStmt = $this->db->prepare('SELECT auth_version FROM users WHERE id = :id LIMIT 1');
            $verStmt->execute(['id' => $id]);
            $newVer = $verStmt->fetchColumn();
            if ($newVer !== false) {
                session_regenerate_id(true);
                $_SESSION['auth_version'] = (int)$newVer;
            }
        }

        return $ok ? [] : ['Failed to update user account.'];
    }

    // =========================================================================
    // DELETE (Admin, CSRF-protected POST, self-delete protected)
    // =========================================================================
    public function deleteUser(int $id, int $currentAdminId, ?string $csrfToken): array
    {
        if (!$this->auth->verifyCsrfToken($csrfToken)) {
            return ['Invalid security token. Please try again.'];
        }
        if ($id <= 0) {
            return ['Invalid user ID.'];
        }
        if ($id === $currentAdminId) {
            return ['You cannot delete your own administrator account while logged in.'];
        }
        $existing = $this->getUserById($id);
        if (!$existing) {
            return ['User account not found.'];
        }

        try {
            $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
            $ok   = $stmt->execute(['id' => $id]);
            return ($ok && $stmt->rowCount() > 0) ? [] : ['Failed to delete user account.'];
        } catch (PDOException $e) {
            error_log('[UserController::deleteUser] ' . $e->getMessage());
            $sqlState = (string)$e->getCode();
            $driverCode = (int)($e->errorInfo[1] ?? 0);
            if ($sqlState === '23000' || $driverCode === 1451) {
                return ['This user cannot be deleted because they have associated records (such as coaching sessions or moderation logs). Consider suspending the account instead to preserve data integrity.'];
            }
            return ['Unable to delete this user account due to a database error.'];
        }
    }

    // =========================================================================
    // FRONTOFFICE: UPDATE OWN PROFILE (User / Coach / Admin)
    // =========================================================================
    public function updateOwnProfile(int $userId, array $post): array
    {
        if (!$this->auth->verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['Invalid security token. Please try again.'];
        }

        $credStmt = $this->db->prepare('SELECT email, password_hash FROM users WHERE id = :id LIMIT 1');
        $credStmt->execute(['id' => $userId]);
        $existingCred = $credStmt->fetch();
        if (!$existingCred) {
            return ['User account not found.'];
        }

        $fullName        = trim((string)($post['full_name'] ?? ''));
        $email           = trim((string)($post['email'] ?? ''));
        $phone           = trim((string)($post['phone'] ?? ''));
        $currentPassword = (string)($post['current_password'] ?? '');
        $newPassword     = (string)($post['new_password'] ?? '');
        $confirmPassword = (string)($post['new_password_confirm'] ?? '');

        $emailChanged    = strtolower($email) !== strtolower((string)$existingCred['email']);
        $passwordChanged = $newPassword !== '';

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) < 3 || mb_strlen($fullName) > 120 || !preg_match('/^[\p{L}\s\-\'\.]+$/u', $fullName)) {
            $errors[] = 'Full name must contain only letters and spaces (3 to 120 characters).';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        } elseif ($this->emailExists($email, $userId)) {
            $errors[] = 'This email address is already in use by another account.';
        }
        if ($phone !== '' && !preg_match('/^\+?[0-9\s\-]{8,20}$/', $phone)) {
            $errors[] = 'Phone number must contain 8 to 20 digits.';
        }
        if ($emailChanged || $passwordChanged) {
            if ($currentPassword === '') {
                $errors[] = 'Current password is required to change your email address or password.';
            } elseif (!password_verify($currentPassword, (string)$existingCred['password_hash'])) {
                $errors[] = 'Your current password is incorrect.';
            }
        }
        if ($passwordChanged) {
            if (mb_strlen($newPassword) < 8 || !preg_match('/[A-Za-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
                $errors[] = 'New password must be at least 8 characters and include letters and digits.';
            }
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'New password confirmation does not match.';
            }
        }

        if (!empty($errors)) {
            return $errors;
        }

        $securitySensitive = $passwordChanged || $emailChanged;
        try {
            $this->db->beginTransaction();
            if ($passwordChanged) {
                $stmt = $this->db->prepare('
                    UPDATE users
                    SET full_name = :full_name, email = :email, phone = :phone,
                        password_hash = :password_hash, auth_version = auth_version + 1
                    WHERE id = :id
                ');
                $ok = $stmt->execute([
                    'full_name'     => $fullName,
                    'email'         => $email,
                    'phone'         => $phone !== '' ? $phone : null,
                    'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                    'id'            => $userId,
                ]);
            } else {
                $authBumpSql = $emailChanged ? ', auth_version = auth_version + 1' : '';
                $stmt = $this->db->prepare("
                    UPDATE users
                    SET full_name = :full_name, email = :email, phone = :phone{$authBumpSql}
                    WHERE id = :id
                ");
                $ok = $stmt->execute([
                    'full_name' => $fullName,
                    'email'     => $email,
                    'phone'     => $phone !== '' ? $phone : null,
                    'id'        => $userId,
                ]);
            }

            if ($ok && $securitySensitive) {
                $delTok = $this->db->prepare('DELETE FROM password_reset_tokens WHERE user_id = :id');
                $delTok->execute(['id' => $userId]);
            }

            $newAuthVersion = null;
            if ($ok && $securitySensitive) {
                $verStmt = $this->db->prepare('SELECT auth_version FROM users WHERE id = :id LIMIT 1');
                $verStmt->execute(['id' => $userId]);
                $verVal = $verStmt->fetchColumn();
                if ($verVal !== false) {
                    $newAuthVersion = (int)$verVal;
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[UserController::updateOwnProfile] ' . $e->getMessage());
            return ['Unable to update your profile. Please try again.'];
        }

        if ($ok && $securitySensitive && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            if ($newAuthVersion !== null) {
                $_SESSION['auth_version'] = $newAuthVersion;
            }
        }

        return $ok ? [] : ['Unable to update your profile. Please try again.'];
    }

    /**
     * Read-only cross-module activity counts for a specific user (used in Backoffice User Details).
     */
    public function getUserCrossModuleSummary(int $userId): array
    {
        $stmt = $this->db->prepare('
            SELECT
                (SELECT COUNT(*) FROM articles WHERE author_id = :u1 AND deleted_at IS NULL) AS articles,
                (SELECT COUNT(*) FROM recipes WHERE author_id = :u2) AS recipes,
                (SELECT COUNT(*) FROM booking WHERE user_id = :u3 AND status = "confirmed") AS bookings,
                (SELECT COUNT(*) FROM event_registrations WHERE user_id = :u4) AS event_registrations,
                (SELECT COUNT(*) FROM market_order WHERE buyer_id = :u5) AS market_orders
        ');
        $stmt->execute([
            'u1' => $userId,
            'u2' => $userId,
            'u3' => $userId,
            'u4' => $userId,
            'u5' => $userId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'articles' => (int)($row['articles'] ?? 0),
            'recipes' => (int)($row['recipes'] ?? 0),
            'bookings' => (int)($row['bookings'] ?? 0),
            'event_registrations' => (int)($row['event_registrations'] ?? 0),
            'market_orders' => (int)($row['market_orders'] ?? 0),
        ];
    }

    /**
     * Aggregate 7-module platform statistics for the unified Admin Backoffice Dashboard.
     */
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
