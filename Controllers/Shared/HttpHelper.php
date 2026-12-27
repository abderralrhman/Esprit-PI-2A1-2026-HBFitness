<?php
declare(strict_types=1);

/**
 * Controllers/Shared/HttpHelper.php
 * Lightweight shared HTTP guards for the HB FITNESS front controller.
 */
final class HttpHelper
{
    /**
     * Enforces HTTP POST for state-changing routes, returning HTTP 405 with Allow: POST.
     */
    public static function requirePost(): void
    {
        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            header('Content-Type: text/plain; charset=utf-8');
            echo '405 Method Not Allowed';
            exit;
        }
    }

    /**
     * Returns an allowlisted action name to prevent open redirects.
     */
    public static function safeReturnAction(string $candidate, array $allowlist, string $fallback): string
    {
        return in_array($candidate, $allowlist, true) ? $candidate : $fallback;
    }
}
