<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/Role.php';
require_once __DIR__ . '/UserStatus.php';

/**
 * Models/RoleRepository.php
 * Encapsulates all PDO persistence for roles, user_statuses, and role/status assignments.
 */
final class RoleRepository
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnexion();
    }

    /** @return Role[] */
    public function getAllRoles(): array
    {
        $sql = '
            SELECT r.id, r.name, COUNT(u.id) AS users_count
            FROM roles r
            LEFT JOIN users u ON u.role_id = r.id
            GROUP BY r.id, r.name
            ORDER BY r.id ASC
        ';
        $rows = $this->db->query($sql)->fetchAll();
        return array_map(static fn(array $row): Role => Role::fromArray($row), $rows);
    }

    /** @return UserStatus[] */
    public function getAllStatuses(): array
    {
        $sql = '
            SELECT s.id, s.name, COUNT(u.id) AS users_count
            FROM user_statuses s
            LEFT JOIN users u ON u.status_id = s.id
            GROUP BY s.id, s.name
            ORDER BY s.id ASC
        ';
        $rows = $this->db->query($sql)->fetchAll();
        return array_map(static fn(array $row): UserStatus => UserStatus::fromArray($row), $rows);
    }

    public function roleExists(int $roleId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM roles WHERE id = :id');
        $stmt->execute(['id' => $roleId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function statusExists(int $statusId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM user_statuses WHERE id = :id');
        $stmt->execute(['id' => $statusId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function getRoleNameById(int $roleId): string
    {
        $stmt = $this->db->prepare('SELECT name FROM roles WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $roleId]);
        return (string)($stmt->fetchColumn() ?: '');
    }

    public function getStatusNameById(int $statusId): string
    {
        $stmt = $this->db->prepare('SELECT name FROM user_statuses WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $statusId]);
        return (string)($stmt->fetchColumn() ?: '');
    }

    public function getRoleIdByName(string $name, int $default = 2): int
    {
        $stmt = $this->db->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
        $stmt->execute(['name' => $name]);
        $id = $stmt->fetchColumn();
        return $id ? (int)$id : $default;
    }

    public function getStatusIdByName(string $name, int $default = 1): int
    {
        $stmt = $this->db->prepare('SELECT id FROM user_statuses WHERE name = :name LIMIT 1');
        $stmt->execute(['name' => $name]);
        $id = $stmt->fetchColumn();
        return $id ? (int)$id : $default;
    }

    public function updateUserRoleAndStatus(int $userId, int $roleId, int $statusId, string $roleName, int $currentAdminId): bool
    {
        $upd = $this->db->prepare('
            UPDATE users
            SET role_id = :role_id, status_id = :status_id, auth_version = auth_version + 1
            WHERE id = :id
        ');
        $ok = $upd->execute([
            'role_id'   => $roleId,
            'status_id' => $statusId,
            'id'        => $userId,
        ]);

        if ($ok && $roleName !== 'coach') {
            $colChk = $this->db->query(
                "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'coach_verified_at' LIMIT 1"
            )->fetchColumn();
            if ($colChk !== false) {
                $clr = $this->db->prepare(
                    'UPDATE users SET coach_verified_at = NULL, coach_verified_by = NULL WHERE id = :id AND coach_verified_at IS NOT NULL'
                );
                $clr->execute(['id' => $userId]);
                if ($clr->rowCount() > 0) {
                    $this->db->prepare(
                        "INSERT INTO coach_verification_logs (coach_id, admin_id, action, note) VALUES (:cid, :aid, 'auto_cleared_role_change', 'Role changed away from coach')"
                    )->execute(['cid' => $userId, 'aid' => $currentAdminId]);
                }
            }
        }

        return $ok;
    }
}
