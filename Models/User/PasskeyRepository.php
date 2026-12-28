<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/Database.php';

/**
 * Models/PasskeyRepository.php
 * Encapsulates all PDO persistence for WebAuthn passkey_credentials.
 */
final class PasskeyRepository
{
    private PDO $db;
    private ?bool $tableAvailable = null;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnexion();
    }

    public function isTableAvailable(): bool
    {
        if ($this->tableAvailable !== null) {
            return $this->tableAvailable;
        }
        try {
            $stmt = $this->db->query(
                "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'passkey_credentials' LIMIT 1"
            );
            $this->tableAvailable = ($stmt !== false && $stmt->fetchColumn() !== false);
        } catch (Throwable) {
            $this->tableAvailable = false;
        }
        return $this->tableAvailable;
    }

    /** @return array<int, array<string, mixed>> */
    public function listForUser(int $userId): array
    {
        if (!$this->isTableAvailable()) {
            return [];
        }
        $statement = $this->db->prepare(
            'SELECT id, device_name, created_at, last_used_at
             FROM passkey_credentials WHERE user_id = :user_id ORDER BY created_at DESC'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function hasPasskeys(int $userId): bool
    {
        if (!$this->isTableAvailable()) {
            return false;
        }
        $statement = $this->db->prepare(
            'SELECT 1 FROM passkey_credentials WHERE user_id = :user_id LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        return (bool)$statement->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function listCredentialsForUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT credential_id, user_handle FROM passkey_credentials WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function create(
        int $userId,
        string $credentialId,
        string $publicKey,
        int $signatureCounter,
        string $userHandle,
        string $deviceName
    ): void {
        $statement = $this->db->prepare(
            'INSERT INTO passkey_credentials
                (user_id, credential_id, public_key, signature_counter, user_handle, device_name)
             VALUES (:user_id, :credential_id, :public_key, :signature_counter, :user_handle, :device_name)'
        );
        $statement->execute([
            'user_id'           => $userId,
            'credential_id'     => $credentialId,
            'public_key'        => $publicKey,
            'signature_counter' => $signatureCounter,
            'user_handle'       => $userHandle,
            'device_name'       => $deviceName,
        ]);
    }

    public function countAll(): int
    {
        if (!$this->isTableAvailable()) {
            return 0;
        }
        return (int)$this->db->query('SELECT COUNT(*) FROM passkey_credentials')->fetchColumn();
    }

    public function findActiveByCredentialId(string $credentialId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT c.*, u.id AS account_id
             FROM passkey_credentials c
             INNER JOIN users u ON u.id = c.user_id
             INNER JOIN user_statuses s ON s.id = u.status_id AND s.name = :active_status
             WHERE c.credential_id = :credential_id LIMIT 1'
        );
        $statement->execute([
            'active_status' => 'active',
            'credential_id' => $credentialId,
        ]);
        $row = $statement->fetch();
        return $row ?: null;
    }

    public function updateUsageCounter(int $id, int $counter): void
    {
        $update = $this->db->prepare(
            'UPDATE passkey_credentials SET signature_counter = :counter, last_used_at = CURRENT_TIMESTAMP
             WHERE id = :id'
        );
        $update->execute([
            'counter' => $counter,
            'id'      => $id,
        ]);
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $statement = $this->db->prepare(
            'DELETE FROM passkey_credentials WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute(['id' => $id, 'user_id' => $userId]);
        return $statement->rowCount() === 1;
    }
}
