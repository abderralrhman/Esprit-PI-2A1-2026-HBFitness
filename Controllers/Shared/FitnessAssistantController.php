<?php
declare(strict_types=1);

require_once __DIR__ . '/../../Models/Shared/AdvancedFeaturesRepository.php';
require_once __DIR__ . '/../Services/LocalAiFitnessService.php';

final class FitnessAssistantController
{
    private const MAX_MESSAGE_LENGTH = 2000;
    private const MAX_HISTORY_ITEMS = 16; // 8 user+assistant turns
    private const MAX_HISTORY_MSG_CHARS = 1500;
    private const SESSION_HISTORY_KEY = 'hb_ai_history';

    /**
     * Dispatches all AI Fitness Assistant endpoints.
     */
    public function handleAction(string $action, AuthController $auth): never
    {
        switch ($action) {
            case 'fitness_assistant_stream':
                $this->handleStream($auth);
            case 'fitness_assistant_history':
                $this->handleHistory($auth);
            case 'fitness_assistant_status':
                $this->handleStatus($auth);
            case 'fitness_assistant_warmup':
                $this->handleWarmup($auth);
            case 'fitness_assistant_chat':
            default:
                $this->handle($auth);
        }
    }

    /**
     * E04 — Truthful authenticated availability indicator endpoint (GET).
     * Never exposes internal URLs, filesystem paths, or raw config details.
     */
    public function handleStatus(AuthController $auth): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            $this->respond(['error' => 'Use GET to check availability.'], 405);
        }

        $currentUser = $auth->getCurrentUser();
        if (!$currentUser) {
            $this->respond(['error' => 'Your session has expired. Sign in and try again.'], 401);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $bypass = (string)($_GET['refresh'] ?? '') === '1';
        $localAi = new LocalAiFitnessService();
        $avail = $localAi->checkAvailability($bypass);

        $this->respond([
            'status' => $avail['status'],
            'reachable' => $avail['reachable'],
            'model_installed' => $avail['model_installed'],
            'model_loaded' => $avail['model_loaded'],
            'warming' => $avail['warming'],
        ], 200);
    }

    /**
     * E03 — Bounded, authenticated, CSRF-protected model warm-up endpoint (POST).
     * Releases session lock before warm-up and deduplicates concurrent warm-ups via flock().
     */
    public function handleWarmup(AuthController $auth): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            $this->respond(['error' => 'Use POST to warm up the model.'], 405);
        }

        $currentUser = $auth->getCurrentUser();
        if (!$currentUser) {
            $this->respond(['error' => 'Your session has expired. Sign in and try again.'], 401);
        }

        $payload = json_decode((string)file_get_contents('php://input'), true);
        $csrf = is_array($payload) && isset($payload['csrf_token']) ? (string)$payload['csrf_token'] : null;
        if (!$auth->verifyCsrfToken($csrf)) {
            $this->respond(['error' => 'Your security token expired. Refresh the page and try again.'], 403);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $localAi = new LocalAiFitnessService();
        $res = $localAi->warmUp();

        $this->respond([
            'ok' => $res['ok'],
            'status' => $res['state'],
            'already_loaded' => $res['already_loaded'],
            'already_running' => $res['already_running'],
            'latency_ms' => $res['latency_ms'],
        ], 200);
    }

    /**
     * E02 — Authenticated session-scoped conversation history endpoint (GET read, POST new/clear).
     * Strictly isolated per authenticated user ID; cleared automatically on logout.
     */
    public function handleHistory(AuthController $auth): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        $currentUser = $auth->getCurrentUser();
        if (!$currentUser) {
            $this->respond(['error' => 'Your session has expired. Sign in and try again.'], 401);
        }
        $userId = $currentUser->getId();
        $sessionId = session_id();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if ($method === 'GET') {
            $history = $this->readSessionHistory($userId, $sessionId);
            $this->respond(['history' => $history, 'max_items' => self::MAX_HISTORY_ITEMS], 200);
        }

        if ($method !== 'POST') {
            header('Allow: GET, POST');
            $this->respond(['error' => 'Method not allowed.'], 405);
        }

        $payload = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            $this->respond(['error' => 'The request body must be valid JSON.'], 400);
        }
        if (!$auth->verifyCsrfToken(isset($payload['csrf_token']) ? (string)$payload['csrf_token'] : null)) {
            $this->respond(['error' => 'Your security token expired. Refresh the page and try again.'], 403);
        }

        $op = (string)($payload['op'] ?? 'clear');
        if (!in_array($op, ['new', 'clear'], true)) {
            $this->respond(['error' => 'Invalid history operation.'], 422);
        }

        $this->clearSessionHistory($userId, $sessionId);
        $this->respond(['ok' => true, 'history' => []], 200);
    }

    /**
     * E01 — Real incremental SSE streaming endpoint (POST JSON -> text/event-stream).
     * Releases PHP session lock before Ollama inference, enforces CSRF & atomic per-user rate limit,
     * streams native Ollama chunks, handles pre-content fallback vs post-content interruption cleanly,
     * and persists completed turns to user-isolated session history.
     */
    private function handleStream(AuthController $auth): never
    {
        header('Cache-Control: no-cache, no-store, must-revalidate');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Content-Type: application/json; charset=utf-8');
            header('Allow: POST');
            $this->respond(['error' => 'Use POST to send a message.'], 405);
        }

        $currentUser = $auth->getCurrentUser();
        if (!$currentUser) {
            header('Content-Type: application/json; charset=utf-8');
            $this->respond(['error' => 'Your session has expired. Sign in and try again.'], 401);
        }

        $payload = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            header('Content-Type: application/json; charset=utf-8');
            $this->respond(['error' => 'The request body must be valid JSON.'], 400);
        }
        if (!$auth->verifyCsrfToken(isset($payload['csrf_token']) ? (string)$payload['csrf_token'] : null)) {
            header('Content-Type: application/json; charset=utf-8');
            $this->respond(['error' => 'Your security token expired. Refresh the page and try again.'], 403);
        }

        $message = trim((string)($payload['message'] ?? ''));
        if ($message === '' || mb_strlen($message, 'UTF-8') > self::MAX_MESSAGE_LENGTH) {
            header('Content-Type: application/json; charset=utf-8');
            $this->respond(['error' => 'Write a message up to 2,000 characters.'], 422);
        }

        $userId = $currentUser->getId();
        $sessionId = session_id();
        // Read authoritative server-side user+session-isolated history & generation BEFORE releasing session lock
        $histState = $this->readSessionHistoryState($userId, $sessionId);
        $sessionHistory = $histState['items'];
        $expectedGen = $histState['generation'];

        // Release PHP session file lock before rate limit & long-running AI streaming
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        if (!$this->consumePerUserRateLimit($userId)) {
            header('Content-Type: application/json; charset=utf-8');
            $this->respond(['error' => 'You have reached the chat limit for this minute. Please wait and try again.'], 429);
        }

        $suggestions = $this->findVerifiedCatalogLinks($message);

        // Configure unbuffered SSE stream compatible with Windows XAMPP Apache & PHP 8.1
        header('Content-Type: text/event-stream; charset=utf-8');
        header('X-Accel-Buffering: no');
        @ini_set('zlib.output_compression', '0');
        @ini_set('implicit_flush', '1');
        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        @set_time_limit(90);

        $this->sendSseEvent('meta', [
            'suggestions' => $suggestions,
        ]);

        $localAi = new LocalAiFitnessService();
        $res = $localAi->chatStream($message, $sessionHistory, $suggestions, function (string $delta): void {
            $this->sendSseEvent('delta', ['delta' => $delta]);
        });

        if ($res['aborted']) {
            // Client closed connection / clicked Stop Generating — do not corrupt history
            exit;
        }

        if ($res['ok']) {
            $this->appendSessionTurn($userId, $sessionId, $message, $res['answer'], 'ai', $suggestions, $expectedGen);
            $this->sendSseEvent('done', [
                'mode' => 'ai',
                'provider' => 'ollama',
                'model' => $res['model'],
                'first_token_ms' => $res['first_token_ms'],
                'latency_ms' => $res['latency_ms'],
                'chunks' => $res['chunks'],
                'suggestions' => $suggestions,
            ]);
            exit;
        }

        error_log(sprintf(
            '[HB FITNESS AI Stream] error=%s delivered_any=%s chunks=%d latency=%dms',
            $res['error'],
            $res['delivered_any'] ? '1' : '0',
            $res['chunks'],
            $res['latency_ms']
        ));

        if (!$res['delivered_any']) {
            // Failed BEFORE any content was delivered -> activate deterministic local catalog fallback cleanly
            $fallbackText = $this->buildFallbackText($message, $suggestions);
            $this->appendSessionTurn($userId, $sessionId, $message, $fallbackText, 'fallback', $suggestions, $expectedGen);
            $this->sendSseEvent('fallback', [
                'answer' => $fallbackText,
                'mode' => 'fallback',
                'provider' => 'local_catalog',
                'model' => null,
                'suggestions' => $suggestions,
            ]);
            exit;
        }

        // Failed AFTER partial content was delivered -> mark interrupted explicitly, NEVER concatenate fallback
        $this->sendSseEvent('interrupted', [
            'error' => $res['error'] === 'timeout'
                ? 'The local AI response timed out before finishing.'
                : 'The local AI stream was interrupted before finishing.',
            'retryable' => true,
            'suggestions' => $suggestions,
        ]);
        exit;
    }

    /**
     * Compatible non-streaming POST JSON chat endpoint.
     */
    public function handle(AuthController $auth): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            $this->respond(['error' => 'Use POST to send a message.'], 405);
        }

        $currentUser = $auth->getCurrentUser();
        if (!$currentUser) {
            $this->respond(['error' => 'Your session has expired. Sign in and try again.'], 401);
        }

        $payload = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($payload)) {
            $this->respond(['error' => 'The request body must be valid JSON.'], 400);
        }
        if (!$auth->verifyCsrfToken(isset($payload['csrf_token']) ? (string)$payload['csrf_token'] : null)) {
            $this->respond(['error' => 'Your security token expired. Refresh the page and try again.'], 403);
        }

        $message = trim((string)($payload['message'] ?? ''));
        if ($message === '' || mb_strlen($message, 'UTF-8') > self::MAX_MESSAGE_LENGTH) {
            $this->respond(['error' => 'Write a message up to 2,000 characters.'], 422);
        }

        $userId = $currentUser->getId();
        $sessionId = session_id();
        $sessionHistory = $this->readSessionHistory($userId, $sessionId);

        // Release PHP session file lock before rate-limit check & AI inference so parallel tabs stay responsive
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        if (!$this->consumePerUserRateLimit($userId)) {
            $this->respond(['error' => 'You have reached the chat limit for this minute. Please wait and try again.'], 429);
        }

        $suggestions = $this->findVerifiedCatalogLinks($message);
        // Server-side session history is authoritative; only fall back to sanitized client history if session history is empty
        $history = $sessionHistory !== []
            ? $sessionHistory
            : $this->sanitizeHistory($payload['history'] ?? []);

        // Primary provider: completely free local Ollama inference (zero paid APIs, zero cloud dependency)
        $localAi = new LocalAiFitnessService();
        $aiResult = $localAi->chat($message, $history, $suggestions);
        if ($aiResult['ok']) {
            $this->appendSessionTurn($userId, $sessionId, $message, $aiResult['answer'], 'ai', $suggestions);
            $this->respond([
                'answer' => $aiResult['answer'],
                'mode' => 'ai',
                'provider' => 'ollama',
                'model' => $aiResult['model'],
                'latency_ms' => $aiResult['latency_ms'],
                'suggestions' => $suggestions,
            ], 200);
        }

        error_log(sprintf(
            '[HB FITNESS AI] Local Ollama fallback triggered (model=%s, error=%s, latency=%dms)',
            $aiResult['model'],
            $aiResult['error'],
            $aiResult['latency_ms']
        ));

        $fallbackText = $this->buildFallbackText($message, $suggestions);
        $this->appendSessionTurn($userId, $sessionId, $message, $fallbackText, 'fallback', $suggestions);

        $this->respond([
            'answer' => $fallbackText,
            'mode' => 'fallback',
            'provider' => 'local_catalog',
            'model' => null,
            'suggestions' => $suggestions,
        ], 200);
    }

    private function buildFallbackText(string $message, array $suggestions): string
    {
        $isArabic = (bool)preg_match('/\p{Arabic}/u', $message);
        if ($suggestions !== []) {
            return $isArabic
                ? 'المساعد الذكي المحلي غير متصل حاليًا. إليك روابط موثّقة من دليل HB FITNESS مرتبطة بسؤالك:'
                : 'Local AI model is currently offline. Here are verified HB FITNESS catalog resources matching your question:';
        }
        return $isArabic
            ? 'المساعد الذكي المحلي غير متصل حاليًا. يمكنك تصفح خطط التمارين والوصفات وجلسات التدريب والفعاليات والسوق من القائمة الرئيسية.'
            : 'Local AI model is currently offline. You can explore our Workout Plans, Healthy Recipes, Coaching Sessions, Events, and Marketplace from the main menu.';
    }

    private function sendSseEvent(string $event, array $data): void
    {
        echo "event: {$event}\n";
        echo 'data: ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
        @flush();
    }

    private function historyStorePath(int $userId, string $sessionId): string
    {
        $dbScope = Database::getDatabaseName();
        return rtrim(sys_get_temp_dir(), "\\/")
            . DIRECTORY_SEPARATOR
            . 'hbfitess_ai_hist_'
            . sha1($dbScope . '|' . $sessionId . '|' . $userId)
            . '.json';
    }

    /**
     * Reads strictly user+session-isolated conversation history and monotonic generation token.
     *
     * @return array{items: list<array{role: string, content: string, mode?: string, suggestions?: array}>, generation: int}
     */
    private function readSessionHistoryState(int $userId, string $sessionId): array
    {
        $this->maybeGcExpiredTempFiles();
        if ($userId < 1 || $sessionId === '') {
            return ['items' => [], 'generation' => 0];
        }
        $path = $this->historyStorePath($userId, $sessionId);
        if (!is_file($path)) {
            return ['items' => [], 'generation' => 0];
        }
        // Expire stale session-scoped history files after 2 hours
        if ((time() - (int)@filemtime($path)) > 7200) {
            @unlink($path);
            return ['items' => [], 'generation' => 0];
        }
        $fh = @fopen($path, 'r');
        if ($fh === false) {
            return ['items' => [], 'generation' => 0];
        }
        try {
            if (!flock($fh, LOCK_SH)) {
                return ['items' => [], 'generation' => 0];
            }
            $raw = stream_get_contents($fh);
            $bucket = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            if (!is_array($bucket) || (int)($bucket['user_id'] ?? 0) !== $userId || (string)($bucket['session_id'] ?? '') !== $sessionId) {
                return ['items' => [], 'generation' => 0];
            }
            return [
                'items' => $this->sanitizeHistory($bucket['items'] ?? []),
                'generation' => (int)($bucket['generation'] ?? 0),
            ];
        } finally {
            @flock($fh, LOCK_UN);
            @fclose($fh);
        }
    }

    /**
     * Reads strictly user+session-isolated conversation history from the atomic session-scoped store.
     *
     * @return list<array{role: string, content: string, mode?: string, suggestions?: array}>
     */
    private function readSessionHistory(int $userId, string $sessionId): array
    {
        return $this->readSessionHistoryState($userId, $sessionId)['items'];
    }

    private function clearSessionHistory(int $userId, string $sessionId): void
    {
        if ($userId < 1 || $sessionId === '') {
            return;
        }
        $path = $this->historyStorePath($userId, $sessionId);
        $fh = @fopen($path, 'c+');
        if ($fh === false) {
            @unlink($path);
            return;
        }
        try {
            if (!flock($fh, LOCK_EX)) {
                return;
            }
            rewind($fh);
            $raw = stream_get_contents($fh);
            $bucket = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            $nextGen = (is_array($bucket) ? (int)($bucket['generation'] ?? 0) : 0) + 1;
            $encoded = json_encode([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'generation' => $nextGen,
                'updated_at' => time(),
                'items' => [],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            rewind($fh);
            ftruncate($fh, 0);
            fwrite($fh, (string)$encoded);
            fflush($fh);
        } finally {
            @flock($fh, LOCK_UN);
            @fclose($fh);
        }
    }

    private function isSessionStillActiveForUser(string $sessionId, int $userId): bool
    {
        if ($userId < 1 || $sessionId === '' || !preg_match('/^[A-Za-z0-9,-]{10,128}$/', $sessionId)) {
            return false;
        }
        if (strtolower((string)ini_get('session.save_handler')) !== 'files') {
            return true;
        }
        $savePath = (string)session_save_path();
        if (str_contains($savePath, ';')) {
            $parts = explode(';', $savePath);
            $savePath = (string)end($parts);
        }
        if ($savePath === '') {
            $savePath = sys_get_temp_dir();
        }
        $sessFile = rtrim($savePath, "\\/") . DIRECTORY_SEPARATOR . 'sess_' . $sessionId;
        if (!is_file($sessFile)) {
            return false;
        }
        $raw = @file_get_contents($sessFile);
        if (!is_string($raw) || $raw === '') {
            return false;
        }
        return str_contains($raw, 'user_id|i:' . $userId . ';')
            || str_contains($raw, 'user_id|s:' . strlen((string)$userId) . ':"' . $userId . '";');
    }

    /**
     * Atomically appends a completed conversation turn after streaming or standard inference
     * WITHOUT holding the PHP session lock during inference or requiring post-header session_start().
     * When $expectedGeneration is provided, aborts if the user cleared history while streaming.
     * Also verifies the PHP session is still active for $userId so a late stream can never
     * recreate conversation history after logout.
     */
    private function appendSessionTurn(int $userId, string $sessionId, string $userMsg, string $assistantMsg, string $mode, array $suggestions, ?int $expectedGeneration = null): void
    {
        if ($userId < 1 || $sessionId === '') {
            return;
        }
        if (!$this->isSessionStillActiveForUser($sessionId, $userId)) {
            return;
        }
        $cleanUser = mb_substr(trim($userMsg), 0, self::MAX_HISTORY_MSG_CHARS, 'UTF-8');
        $cleanAssistant = mb_substr(trim($assistantMsg), 0, self::MAX_HISTORY_MSG_CHARS, 'UTF-8');
        if ($cleanUser === '' || $cleanAssistant === '') {
            return;
        }

        $path = $this->historyStorePath($userId, $sessionId);
        $fh = @fopen($path, 'c+');
        if ($fh === false) {
            return;
        }
        try {
            if (!flock($fh, LOCK_EX)) {
                return;
            }
            rewind($fh);
            $raw = stream_get_contents($fh);
            $bucket = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            $currentGen = (
                is_array($bucket)
                && (int)($bucket['user_id'] ?? 0) === $userId
                && (string)($bucket['session_id'] ?? '') === $sessionId
            ) ? (int)($bucket['generation'] ?? 0) : 0;

            if ($expectedGeneration !== null && $currentGen !== $expectedGeneration) {
                // User cleared/reset conversation while this stream was running — do not resurrect stale turns
                return;
            }

            $items = (
                is_array($bucket)
                && (int)($bucket['user_id'] ?? 0) === $userId
                && (string)($bucket['session_id'] ?? '') === $sessionId
                && is_array($bucket['items'] ?? null)
            ) ? $bucket['items'] : [];

            // Prevent immediate duplicate turn insertion
            $count = count($items);
            if (
                $count >= 2
                && ($items[$count - 2]['role'] ?? '') === 'user'
                && ($items[$count - 2]['content'] ?? '') === $cleanUser
                && ($items[$count - 1]['role'] ?? '') === 'assistant'
                && ($items[$count - 1]['content'] ?? '') === $cleanAssistant
            ) {
                return;
            }

            $safeSuggestions = [];
            foreach (array_slice($suggestions, 0, 6) as $s) {
                if (is_array($s) && is_string($s['url'] ?? null) && str_starts_with($s['url'], 'index.php?')) {
                    $safeSuggestions[] = [
                        'title' => mb_substr((string)($s['title'] ?? $s['url']), 0, 120, 'UTF-8'),
                        'url' => (string)$s['url'],
                    ];
                }
            }

            $items[] = ['role' => 'user', 'content' => $cleanUser];
            $items[] = [
                'role' => 'assistant',
                'content' => $cleanAssistant,
                'mode' => $mode === 'ai' ? 'ai' : 'fallback',
                'suggestions' => $safeSuggestions,
            ];

            if (count($items) > self::MAX_HISTORY_ITEMS) {
                $items = array_slice($items, -self::MAX_HISTORY_ITEMS);
            }

            $encoded = json_encode([
                'user_id' => $userId,
                'session_id' => $sessionId,
                'generation' => $currentGen,
                'updated_at' => time(),
                'items' => $items,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            rewind($fh);
            ftruncate($fh, 0);
            fwrite($fh, (string)$encoded);
            fflush($fh);
        } finally {
            @flock($fh, LOCK_UN);
            @fclose($fh);
        }
    }

    /**
     * Probabilistic garbage collection of expired (>2h) AI temp history and rate-limit files
     * so temporary storage never grows unboundedly.
     */
    private function maybeGcExpiredTempFiles(): void
    {
        if (random_int(1, 25) !== 1) {
            return;
        }
        $dir = rtrim(sys_get_temp_dir(), "\\/");
        $cutoff = time() - 7200;
        foreach (['hbfitess_ai_hist_*.json', 'hbfitess_ai_rl_*.json'] as $pattern) {
            $files = @glob($dir . DIRECTORY_SEPARATOR . $pattern);
            if (!is_array($files)) {
                continue;
            }
            foreach (array_slice($files, 0, 50) as $file) {
                $mtime = @filemtime($file);
                if ($mtime !== false && $mtime < $cutoff) {
                    @unlink($file);
                }
            }
        }
    }

    private function sanitizeHistory(mixed $history): array
    {
        if (!is_array($history)) {
            return [];
        }

        $safe = [];
        foreach (array_slice($history, -self::MAX_HISTORY_ITEMS) as $item) {
            if (!is_array($item) || !in_array($item['role'] ?? null, ['user', 'assistant'], true)) {
                continue;
            }
            $content = trim((string)($item['content'] ?? ''));
            if ($content === '') {
                continue;
            }
            $entry = [
                'role' => (string)$item['role'],
                'content' => mb_substr($content, 0, self::MAX_HISTORY_MSG_CHARS, 'UTF-8'),
            ];
            if ($entry['role'] === 'assistant') {
                if (isset($item['mode']) && in_array($item['mode'], ['ai', 'fallback'], true)) {
                    $entry['mode'] = (string)$item['mode'];
                }
                if (is_array($item['suggestions'] ?? null)) {
                    $entry['suggestions'] = $item['suggestions'];
                }
            }
            $safe[] = $entry;
        }
        return $safe;
    }

    private function findVerifiedCatalogLinks(string $message): array
    {
        try {
            $repo = new AdvancedFeaturesRepository(Database::getConnexion());
            $items = $repo->findVerifiedCatalogSuggestions($message);
            if (function_exists('current_language') && current_language() === 'ar' && function_exists('tr_content')) {
                foreach ($items as &$item) {
                    if (is_array($item) && isset($item['title']) && is_string($item['title'])) {
                        $item['title'] = tr_content($item['title'], false);
                    }
                }
                unset($item);
            }
            return $items;
        } catch (Throwable $e) {
            error_log('[FitnessAssistant suggestions] ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Enforces an atomic per-user rate limit across all sessions & concurrent requests
     * using an exclusive flock() file in the system temp directory (zero schema changes).
     */
    private function consumePerUserRateLimit(int $userId): bool
    {
        $maxPerWindow = 12;
        $envWindow = (int)(getenv('HBFITESS_AI_RL_WINDOW') ?: 60);
        $windowSec = ($envWindow >= 2 && $envWindow <= 3600) ? $envWindow : 60;
        $dbScope = Database::getDatabaseName();
        $path = rtrim(sys_get_temp_dir(), "\\/") . DIRECTORY_SEPARATOR . 'hbfitess_ai_rl_' . sha1($dbScope . ':' . $userId) . '.json';

        $fh = @fopen($path, 'c+');
        if ($fh === false) {
            return true;
        }
        try {
            if (!flock($fh, LOCK_EX)) {
                return true;
            }
            rewind($fh);
            $raw = stream_get_contents($fh);
            $now = time();
            $data = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            if (!is_array($data) || ($now - (int)($data['started_at'] ?? 0)) >= $windowSec) {
                $data = ['started_at' => $now, 'count' => 0];
            }
            if ((int)($data['count'] ?? 0) >= $maxPerWindow) {
                return false;
            }
            $data['count'] = (int)$data['count'] + 1;
            rewind($fh);
            ftruncate($fh, 0);
            fwrite($fh, (string)json_encode($data));
            fflush($fh);
            return true;
        } finally {
            @flock($fh, LOCK_UN);
            @fclose($fh);
        }
    }

    private function respond(array $body, int $status = 200): never
    {
        http_response_code($status);
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
