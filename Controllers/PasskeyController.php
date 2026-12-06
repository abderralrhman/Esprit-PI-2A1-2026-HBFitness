<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../Models/User.php';

use lbuchs\WebAuthn\WebAuthn;
use lbuchs\WebAuthn\WebAuthnException;

final class PasskeyRequestException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 400)
    {
        parent::__construct($message);
    }
}

final class PasskeyController
{
    private PDO $db;
    private string $rpId;
    private string $origin;

    public function __construct(private AuthController $auth)
    {
        $this->db = Database::getConnexion();
    }

    public function handle(string $action): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new PasskeyRequestException('Only POST requests are accepted.', 405);
            }
            $request = $this->readRequest();
            if (!$this->auth->verifyCsrfToken($request['csrf_token'] ?? null)) {
                throw new PasskeyRequestException('Invalid security token. Please refresh the page and try again.', 403);
            }
            if ($action === 'passkey_onboarding_cancel') {
                $this->requireCurrentUser();
                $this->clearOnboardingAuthorization();
                $this->respond(['success' => true]);
            }

            $this->configureRelyingParty();
            $this->ensureCredentialTable();

            switch ($action) {
                case 'passkey_register_options':
                    $this->registrationOptions($request);
                    return;
                case 'passkey_register_verify':
                    $this->verifyRegistration($request);
                    return;
                case 'passkey_login_options':
                    $this->loginOptions();
                    return;
                case 'passkey_login_verify':
                    $this->verifyLogin($request);
                    return;
                case 'passkey_delete':
                    $this->deleteCredential($request);
                    return;
                default:
                    throw new PasskeyRequestException('Passkey action not found.', 404);
            }
        } catch (PasskeyRequestException $error) {
            $this->respond(['error' => $error->getMessage()], $error->status);
        } catch (WebAuthnException | JsonException | InvalidArgumentException $error) {
            error_log('[HB FITNESS Passkey] ' . $error->getMessage());
            $this->respond(['error' => 'Passkey verification failed. Please try again.'], 400);
        } catch (Throwable $error) {
            error_log('[HB FITNESS Passkey] ' . get_class($error) . ': ' . $error->getMessage());
            $this->respond(['error' => 'Passkey request could not be completed. Please try again.'], 500);
        }
    }

    /** @return array<string, mixed> */
    public function listForUser(int $userId): array
    {
        $this->ensureCredentialTable();
        $statement = $this->db->prepare(
            'SELECT id, device_name, created_at, last_used_at
             FROM passkey_credentials WHERE user_id = :user_id ORDER BY created_at DESC'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function hasPasskeys(int $userId): bool
    {
        $this->ensureCredentialTable();
        $statement = $this->db->prepare(
            'SELECT 1 FROM passkey_credentials WHERE user_id = :user_id LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        return (bool)$statement->fetchColumn();
    }

    private function registrationOptions(array $request): void
    {
        $user = $this->requireCurrentUser();
        $onboarding = ($request['onboarding'] ?? false) === true;
        if ($onboarding) {
            if ((int)($_SESSION['passkey_onboarding_user_id'] ?? 0) !== $user->getId()
                || (int)($_SESSION['passkey_onboarding_expires_at'] ?? 0) < time()
            ) {
                throw new PasskeyRequestException('This passkey setup prompt has expired. Please sign in again.', 403);
            }
        } else {
            $password = (string)($request['current_password'] ?? '');
            if ($password === '' || !password_verify($password, $user->getPasswordHash())) {
                throw new PasskeyRequestException('Your current password is incorrect.', 403);
            }
        }

        $statement = $this->db->prepare(
            'SELECT credential_id, user_handle FROM passkey_credentials WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $user->getId()]);
        $credentials = $statement->fetchAll();
        $deviceName = $onboarding
            ? 'Passkey ' . (count($credentials) + 1)
            : trim((string)($request['device_name'] ?? ''));
        if (!$onboarding && ($deviceName === '' || mb_strlen($deviceName) > 80 || preg_match('/[\p{C}]/u', $deviceName))) {
            throw new PasskeyRequestException('Enter a device name of 1 to 80 characters.');
        }
        $userHandle = $credentials
            ? $this->base64UrlDecode((string)$credentials[0]['user_handle'])
            : random_bytes(32);

        $webauthn = $this->newWebAuthn();
        $arguments = $webauthn->getCreateArgs(
            $userHandle,
            $user->getEmail(),
            $user->getFullName(),
            300,
            true,
            'required',
            false,
            array_map(
                fn(array $credential): string => $this->base64UrlDecode((string)$credential['credential_id']),
                $credentials
            )
        );

        $this->saveChallenge('registration', $webauthn, [
            'user_id' => $user->getId(),
            'user_handle' => $this->base64UrlEncode($userHandle),
            'device_name' => $deviceName,
            'onboarding' => $onboarding,
        ]);
        $this->respond(['publicKey' => $arguments->publicKey]);
    }

    private function verifyRegistration(array $request): void
    {
        $user = $this->requireCurrentUser();
        $challenge = $this->consumeChallenge('registration', $user->getId());
        if (!empty($challenge['onboarding'])
            && ((int)($_SESSION['passkey_onboarding_user_id'] ?? 0) !== $user->getId()
                || (int)($_SESSION['passkey_onboarding_expires_at'] ?? 0) < time())
        ) {
            throw new PasskeyRequestException('This passkey setup prompt has expired. Please sign in again.', 403);
        }
        $clientData = $this->decodeClientData($request, 'webauthn.create');
        $response = $request['response'] ?? null;
        if (!is_array($response)) {
            throw new PasskeyRequestException('The authenticator returned an invalid response.');
        }

        $attestationObject = $this->decodeField($response, 'attestationObject');
        $webauthn = $this->newWebAuthn();
        $credential = $webauthn->processCreate(
            $clientData,
            $attestationObject,
            $challenge['challenge'],
            true,
            true,
            false
        );
        if (!isset($request['id'])
            || !is_string($request['id'])
            || !hash_equals((string)$request['id'], $this->base64UrlEncode($credential->credentialId))
        ) {
            throw new PasskeyRequestException('The authenticator returned an invalid response.');
        }

        $statement = $this->db->prepare(
            'INSERT INTO passkey_credentials
                (user_id, credential_id, public_key, signature_counter, user_handle, device_name)
             VALUES (:user_id, :credential_id, :public_key, :signature_counter, :user_handle, :device_name)'
        );
        $statement->execute([
            'user_id' => $user->getId(),
            'credential_id' => $this->base64UrlEncode($credential->credentialId),
            'public_key' => $credential->credentialPublicKey,
            'signature_counter' => $credential->signatureCounter ?? 0,
            'user_handle' => $challenge['user_handle'],
            'device_name' => $challenge['device_name'],
        ]);
        $this->clearOnboardingAuthorization();
        $this->respond(['success' => true]);
    }

    private function loginOptions(): void
    {
        if (AuthController::isAuthenticated()) {
            throw new PasskeyRequestException('Please log out before using passkey sign-in.', 409);
        }
        $remaining = $this->auth->getLoginLockRemaining();
        if ($remaining > 0) {
            throw new PasskeyRequestException('Too many failed login attempts.', 429);
        }
        if ((int)$this->db->query('SELECT COUNT(*) FROM passkey_credentials')->fetchColumn() === 0) {
            throw new PasskeyRequestException('No passkeys are registered yet. Sign in with your password first.');
        }

        $webauthn = $this->newWebAuthn();
        $arguments = $webauthn->getGetArgs([], 300, true, true, true, true, true, 'required');
        $this->saveChallenge('login', $webauthn);
        $this->respond(['publicKey' => $arguments->publicKey]);
    }

    private function verifyLogin(array $request): void
    {
        if (AuthController::isAuthenticated()) {
            throw new PasskeyRequestException('Please log out before using passkey sign-in.', 409);
        }
        $remaining = $this->auth->getLoginLockRemaining();
        if ($remaining > 0) {
            throw new PasskeyRequestException('Too many failed login attempts.', 429);
        }

        try {
            $challenge = $this->consumeChallenge('login');
            $clientData = $this->decodeClientData($request, 'webauthn.get');
            $credentialId = $this->base64UrlEncode($this->base64UrlDecode((string)($request['id'] ?? '')));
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
            $credential = $statement->fetch();
            if (!$credential) {
                throw new PasskeyRequestException('Passkey sign-in failed. Try again or use your password.', 401);
            }

            $response = $request['response'] ?? null;
            if (!is_array($response)) {
                throw new PasskeyRequestException('Passkey sign-in failed. Try again or use your password.', 401);
            }
            $userHandle = $this->decodeField($response, 'userHandle');
            if ($userHandle === '' || !hash_equals(
                $this->base64UrlDecode((string)$credential['user_handle']),
                $userHandle
            )) {
                throw new PasskeyRequestException('Passkey sign-in failed. Try again or use your password.', 401);
            }

            $webauthn = $this->newWebAuthn();
            $webauthn->processGet(
                $clientData,
                $this->decodeField($response, 'authenticatorData'),
                $this->decodeField($response, 'signature'),
                (string)$credential['public_key'],
                $challenge['challenge'],
                (int)$credential['signature_counter'],
                true
            );

            $user = $this->auth->findById((int)$credential['account_id']);
            if (!$user || $user->getStatusName() !== 'active') {
                throw new PasskeyRequestException('This account is currently unavailable. Please contact an administrator.', 401);
            }

            $newCounter = $webauthn->getSignatureCounter();
            $update = $this->db->prepare(
                'UPDATE passkey_credentials SET signature_counter = :counter, last_used_at = CURRENT_TIMESTAMP
                 WHERE id = :id'
            );
            $update->execute([
                'counter' => max((int)$credential['signature_counter'], $newCounter ?? 0),
                'id' => (int)$credential['id'],
            ]);
            $this->auth->establishUserSession($user);
            $this->respond([
                'success' => true,
                'redirect' => $user->getRoleName() === 'admin'
                    ? 'index.php?action=admin_dashboard'
                    : 'index.php?action=profile',
            ]);
        } catch (PasskeyRequestException $error) {
            if ($error->status === 401) {
                $locked = $this->auth->recordLoginFailure();
                if ($locked) {
                    throw new PasskeyRequestException(
                        'Too many failed login attempts. Login locked for 60 seconds.',
                        429
                    );
                }
            }
            throw $error;
        } catch (WebAuthnException | InvalidArgumentException $error) {
            $locked = $this->auth->recordLoginFailure();
            error_log('[HB FITNESS Passkey Login] ' . $error->getMessage());
            throw new PasskeyRequestException(
                $locked
                    ? 'Too many failed login attempts. Login locked for 60 seconds.'
                    : 'Passkey sign-in failed. Try again or use your password.',
                $locked ? 429 : 401
            );
        }
    }

    private function deleteCredential(array $request): void
    {
        $user = $this->requireCurrentUser();
        if (!password_verify((string)($request['current_password'] ?? ''), $user->getPasswordHash())) {
            throw new PasskeyRequestException('Your current password is incorrect.', 403);
        }
        $credentialId = filter_var($request['credential_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$credentialId || $credentialId < 1) {
            throw new PasskeyRequestException('Select a valid passkey.');
        }

        $statement = $this->db->prepare(
            'DELETE FROM passkey_credentials WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute(['id' => $credentialId, 'user_id' => $user->getId()]);
        if ($statement->rowCount() !== 1) {
            throw new PasskeyRequestException('That passkey could not be found.', 404);
        }
        $this->respond(['success' => true]);
    }

    private function requireCurrentUser(): User
    {
        $user = $this->auth->getCurrentUser();
        if (!$user) {
            throw new PasskeyRequestException('Please sign in again to manage passkeys.', 401);
        }
        return $user;
    }

    /** @return array<string, mixed> */
    private function readRequest(): array
    {
        $raw = file_get_contents('php://input');
        $request = json_decode($raw === false ? '' : $raw, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($request)) {
            throw new PasskeyRequestException('The request body must be a JSON object.');
        }
        return $request;
    }

    /** @param array<string, mixed> $request */
    private function decodeClientData(array $request, string $expectedType): string
    {
        $response = $request['response'] ?? null;
        if (!is_array($response)) {
            throw new PasskeyRequestException('The authenticator returned an invalid response.');
        }
        $clientData = $this->decodeField($response, 'clientDataJSON');
        $data = json_decode($clientData, false, 16, JSON_THROW_ON_ERROR);
        if (!is_object($data) || ($data->type ?? null) !== $expectedType || ($data->origin ?? null) !== $this->origin) {
            throw new PasskeyRequestException('The authenticator response origin is invalid.', 401);
        }
        return $clientData;
    }

    /** @param array<string, mixed> $source */
    private function decodeField(array $source, string $field): string
    {
        $value = $source[$field] ?? null;
        if (!is_string($value) || $value === '') {
            throw new PasskeyRequestException('The authenticator returned an incomplete response.');
        }
        return $this->base64UrlDecode($value);
    }

    private function saveChallenge(string $type, WebAuthn $webauthn, array $metadata = []): void
    {
        $_SESSION['passkey_challenge'] = array_merge($metadata, [
            'type' => $type,
            'challenge' => $webauthn->getChallenge()->getBinaryString(),
            'expires_at' => time() + 300,
        ]);
    }

    /** @return array<string, mixed> */
    private function consumeChallenge(string $type, ?int $userId = null): array
    {
        $challenge = $_SESSION['passkey_challenge'] ?? null;
        unset($_SESSION['passkey_challenge']);
        if (!is_array($challenge)
            || ($challenge['type'] ?? null) !== $type
            || (int)($challenge['expires_at'] ?? 0) < time()
            || ($userId !== null && (int)($challenge['user_id'] ?? 0) !== $userId)
        ) {
            throw new PasskeyRequestException('This passkey request expired. Please start again.', 401);
        }
        return $challenge;
    }

    private function clearOnboardingAuthorization(): void
    {
        unset(
            $_SESSION['show_passkey_setup_prompt'],
            $_SESSION['passkey_onboarding_user_id'],
            $_SESSION['passkey_onboarding_expires_at']
        );
        $challenge = $_SESSION['passkey_challenge'] ?? null;
        if (is_array($challenge)
            && ($challenge['type'] ?? null) === 'registration'
            && !empty($challenge['onboarding'])
        ) {
            unset($_SESSION['passkey_challenge']);
        }
    }

    private function newWebAuthn(): WebAuthn
    {
        $autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';
        if (!is_file($autoloadPath)) {
            throw new RuntimeException('Composer dependencies are missing. Run composer install.');
        }
        require_once $autoloadPath;
        return new WebAuthn('HB FITNESS', $this->rpId, ['none'], true);
    }

    private function configureRelyingParty(): void
    {
        $hostHeader = (string)($_SERVER['HTTP_HOST'] ?? '');
        $host = strtolower((string)parse_url('//' . $hostHeader, PHP_URL_HOST));
        $isLocal = in_array($host, ['localhost', '127.0.0.1', '[::1]', '::1'], true);
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int)($_SERVER['SERVER_PORT'] ?? 80) === 443;

        $configuredRpId = trim((string)(getenv('HBFITESS_WEBAUTHN_RP_ID') ?: ''));
        $configuredOrigin = trim((string)(getenv('HBFITESS_WEBAUTHN_ORIGIN') ?: ''));
        if (!$isLocal && (!$secure || $configuredRpId === '' || $configuredOrigin === '')) {
            throw new RuntimeException('Production passkeys require HTTPS and explicit WebAuthn RP ID and origin settings.');
        }
        if ($host === '' || !preg_match('/^[a-z0-9.\-\[\]:]+$/D', $hostHeader)) {
            throw new RuntimeException('The request host is invalid for WebAuthn.');
        }

        $this->rpId = $configuredRpId !== '' ? $configuredRpId : $host;
        $this->origin = $configuredOrigin !== ''
            ? $configuredOrigin
            : (($secure ? 'https' : 'http') . '://' . $hostHeader);
        $parsedOrigin = parse_url($this->origin);
        if (!is_array($parsedOrigin)
            || !isset($parsedOrigin['scheme'], $parsedOrigin['host'])
            || !in_array($parsedOrigin['scheme'], $isLocal ? ['http', 'https'] : ['https'], true)
            || isset($parsedOrigin['user'])
            || isset($parsedOrigin['pass'])
            || isset($parsedOrigin['path'])
            || isset($parsedOrigin['query'])
            || isset($parsedOrigin['fragment'])
            || strtolower((string)$parsedOrigin['host']) !== strtolower($this->rpId)
        ) {
            throw new RuntimeException('The configured WebAuthn origin is invalid.');
        }
        if (!preg_match('/^(?:[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?|localhost|\\[[0-9a-f:]+\\])$/iD', $this->rpId)) {
            throw new RuntimeException('The configured WebAuthn RP ID is invalid.');
        }
        $currentOrigin = ($secure ? 'https' : 'http') . '://' . $hostHeader;
        if ($currentOrigin !== $this->origin) {
            throw new RuntimeException('The request origin does not match the configured WebAuthn origin.');
        }
    }

    private function ensureCredentialTable(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS passkey_credentials (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT UNSIGNED NOT NULL,
                credential_id VARCHAR(1400) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                public_key TEXT NOT NULL,
                signature_counter INT UNSIGNED NOT NULL DEFAULT 0,
                user_handle VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
                device_name VARCHAR(80) NOT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                last_used_at TIMESTAMP NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uk_passkey_credential_id (credential_id),
                KEY idx_passkey_user_id (user_id),
                CONSTRAINT fk_passkey_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        if ($value === '' || !preg_match('/^[A-Za-z0-9_-]+$/D', $value)) {
            throw new InvalidArgumentException('Invalid base64url value.');
        }
        $decoded = base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);
        if ($decoded === false) {
            throw new InvalidArgumentException('Invalid base64url value.');
        }
        return $decoded;
    }

    private function respond(array $body, int $status = 200): never
    {
        http_response_code($status);
        echo json_encode($body, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        exit;
    }
}
