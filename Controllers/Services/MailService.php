<?php
declare(strict_types=1);

/**
 * Controllers/Services/MailService.php
 * Reusable local PHPMailer SMTP transport for HB FITNESS (Mailpit / local SMTP).
 * - Rejects CRLF header injection and invalid recipient addresses.
 * - Uses bounded connect/delivery timeouts and never exposes SMTP credentials or debug output.
 * - Supports both synchronous Password Reset delivery and CLI Email Queue worker delivery.
 */
final class MailService
{
    public const DEFAULT_SMTP_HOST = '127.0.0.1';
    public const DEFAULT_SMTP_PORT = 1025;
    public const DEFAULT_FROM_EMAIL = 'no-reply@hbfitess.local';
    public const DEFAULT_FROM_NAME = 'HB FITNESS';

    private string $host;
    private int $port;
    private string $fromEmail;
    private string $fromName;
    private int $connectTimeout;
    private int $timeLimit;

    public function __construct(
        ?string $host = null,
        ?int $port = null,
        ?string $fromEmail = null,
        int $connectTimeout = 2,
        int $timeLimit = 5
    ) {
        $this->host = trim((string)($host ?? (getenv('HBFITESS_SMTP_HOST') ?: self::DEFAULT_SMTP_HOST)));
        $this->port = (int)($port ?? (getenv('HBFITESS_SMTP_PORT') ?: self::DEFAULT_SMTP_PORT));
        $this->fromEmail = trim((string)($fromEmail ?? (getenv('HBFITESS_MAIL_FROM') ?: self::DEFAULT_FROM_EMAIL)));
        $this->fromName = self::DEFAULT_FROM_NAME;
        $this->connectTimeout = max(1, min(10, $connectTimeout));
        $this->timeLimit = max(1, min(15, $timeLimit));
    }

    public function getHost(): string { return $this->host; }
    public function getPort(): int { return $this->port; }

    /**
     * Bounded non-blocking TCP preflight to detect unreachable local SMTP quickly.
     */
    public function isReachable(int $timeoutMs = 150): bool
    {
        if ($this->host === '' || $this->port < 1 || $this->port > 65535) {
            return false;
        }
        $errno = 0;
        $errstr = '';
        $targetHost = (str_contains($this->host, ':') && !str_starts_with($this->host, '['))
            ? '[' . $this->host . ']'
            : $this->host;
        $sock = @stream_socket_client(
            'tcp://' . $targetHost . ':' . $this->port,
            $errno,
            $errstr,
            0,
            STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT
        );
        if (!is_resource($sock)) {
            return false;
        }
        try {
            stream_set_blocking($sock, false);
            $read = null;
            $write = [$sock];
            $except = [$sock];
            $ready = @stream_select($read, $write, $except, intdiv($timeoutMs, 1000), ($timeoutMs % 1000) * 1000);
            if ($ready === false || $ready === 0 || empty($write) || !empty($except)) {
                return false;
            }
            return @stream_socket_get_name($sock, true) !== false;
        } finally {
            @fclose($sock);
        }
    }

    /**
     * Sends a single UTF-8 plain-text email via PHPMailer SMTP.
     *
     * @return array{ok: bool, permanent: bool, error: string}
     */
    public function sendPlainText(
        string $toEmail,
        string $toName,
        string $subject,
        string $bodyText,
        ?string $stableMessageId = null
    ): array {
        $toEmail = trim($toEmail);
        $toName = trim($toName);
        $subject = trim($subject);

        if ($this->containsHeaderInjection($toEmail) || $this->containsHeaderInjection($toName) || $this->containsHeaderInjection($subject)) {
            return ['ok' => false, 'permanent' => true, 'error' => 'Rejected invalid header characters (CRLF).'];
        }
        if ($toEmail === '' || mb_strlen($toEmail, 'UTF-8') > 150 || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'permanent' => true, 'error' => 'Invalid recipient email address.'];
        }
        if ($subject === '' || trim($bodyText) === '') {
            return ['ok' => false, 'permanent' => true, 'error' => 'Empty subject or message body.'];
        }

        $autoloadPath = dirname(__DIR__, 2) . '/config/vendor/autoload.php';
        if (!is_file($autoloadPath)) {
            error_log('[HB FITNESS MailService] PHPMailer autoload missing.');
            return ['ok' => false, 'permanent' => false, 'error' => 'Mail transport library unavailable.'];
        }
        require_once $autoloadPath;

        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $this->host;
            $mail->Port = $this->port;
            $mail->SMTPAuth = false;
            $mail->SMTPAutoTLS = false;
            $mail->SMTPDebug = 0;
            $mail->Timeout = $this->connectTimeout;
            $smtp = $mail->getSMTPInstance();
            $smtp->Timeout = $this->connectTimeout;
            $smtp->Timelimit = $this->timeLimit;
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($this->fromEmail, $this->fromName);
            $mail->addAddress($toEmail, $toName);
            $mail->Subject = $subject;
            $mail->Body = $bodyText;
            if ($stableMessageId !== null && preg_match('/^[A-Za-z0-9._-]{8,64}$/', $stableMessageId) === 1) {
                $mail->MessageID = '<' . $stableMessageId . '@hbfitess.local>';
            }
            $mail->send();
            return ['ok' => true, 'permanent' => false, 'error' => ''];
        } catch (\PHPMailer\PHPMailer\Exception $e) {
            $raw = $e->getMessage();
            error_log('[HB FITNESS MailService] ' . $raw);
            return [
                'ok' => false,
                'permanent' => $this->isPermanentError($raw),
                'error' => $this->redactError($raw),
            ];
        } catch (Throwable $e) {
            error_log('[HB FITNESS MailService] ' . $e->getMessage());
            return ['ok' => false, 'permanent' => false, 'error' => 'Unexpected mail transport error.'];
        }
    }

    private function containsHeaderInjection(string $value): bool
    {
        return preg_match('/[\r\n\0]/', $value) === 1;
    }

    private function isPermanentError(string $message): bool
    {
        return preg_match('/\b(550|551|552|553|554|Invalid address|You must provide at least one recipient)\b/i', $message) === 1;
    }

    private function redactError(string $message): string
    {
        $clean = preg_replace('/[\r\n]+/', ' ', $message);
        $clean = preg_replace('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', '[redacted-email]', (string)$clean);
        $clean = preg_replace('/token=[A-Za-z0-9_-]+/i', 'token=[redacted]', (string)$clean);
        return mb_substr(trim((string)$clean), 0, 220, 'UTF-8');
    }
}
