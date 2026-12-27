<?php
declare(strict_types=1);

/**
 * Controllers/Shared/LanguageHelper.php
 * Request/session/cookie language preference management and language-switch URL helper.
 * Presentation translation dictionaries live separately in Views/Localization/.
 */

function initialize_language(bool $isHttps): void
{
    $supportedLanguages = ['en', 'ar'];
    $requestedLanguage = $_GET['lang'] ?? null;

    if (is_string($requestedLanguage) && in_array($requestedLanguage, $supportedLanguages, true)) {
        $_SESSION['language'] = $requestedLanguage;
        setcookie('hbfitess_language', $requestedLanguage, [
            'expires' => time() + 31536000,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    $savedLanguage = $_SESSION['language'] ?? $_COOKIE['hbfitess_language'] ?? 'en';
    $_SESSION['language'] = in_array($savedLanguage, $supportedLanguages, true) ? $savedLanguage : 'en';
}

function current_language(): string
{
    return $_SESSION['language'] ?? 'en';
}

function current_direction(): string
{
    return current_language() === 'ar' ? 'rtl' : 'ltr';
}

function language_switch_url(string $language): string
{
    if (!in_array($language, ['en', 'ar'], true)) {
        throw new InvalidArgumentException('Unsupported language.');
    }

    $query = $_GET;
    $query['lang'] = $language;

    return 'index.php?' . http_build_query($query);
}
