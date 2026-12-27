<?php
declare(strict_types=1);

/**
 * Views/Localization/i18n_content.php
 * Lossless dynamic content localization layer for HB FITNESS.
 * - In English ('en'): returns original English database content untouched.
 * - In Arabic ('ar'): returns natural Modern Standard Arabic from the curated
 *   catalog (Views/Localization/i18n_content_ar.php) or static tr() dictionary.
 * - Never overwrites English database content.
 * - For unknown real user-generated English text without an Arabic version,
 *   returns an explicit Arabic fallback notice when $allowFallbackNotice = true.
 */

const HB_ARABIC_UNAVAILABLE_NOTICE = 'النسخة العربية غير متوفرة حالياً لهذا المحتوى.';

function hb_has_arabic(string $text): bool
{
    return (bool)preg_match('/\p{Arabic}/u', $text);
}

function hb_has_latin(string $text): bool
{
    return (bool)preg_match('/[A-Za-z]/', $text);
}

/**
 * Normalize line endings and outer whitespace for reliable catalog lookup.
 */
function hb_normalize_lookup(string $text): string
{
    return trim(str_replace(["\r\n", "\r"], "\n", $text));
}

/**
 * Load the complete Arabic dynamic content dictionary once per request.
 * @return array{content: array<string, string>, names: array<string, string>}
 */
function hb_arabic_content_catalog(): array
{
    static $catalog = null;
    if ($catalog === null) {
        $file = __DIR__ . '/i18n_content_ar.php';
        $loaded = is_file($file) ? require $file : [];
        $catalog = [
            'content' => is_array($loaded['content'] ?? null) ? $loaded['content'] : [],
            'names'   => is_array($loaded['names'] ?? null) ? $loaded['names'] : [],
        ];
    }
    return $catalog;
}

/**
 * Translate dynamic database content when Arabic is active.
 * Preserves English content verbatim when English is active.
 */
function tr_content(?string $text, bool $allowFallbackNotice = true): string
{
    $raw = (string)($text ?? '');
    if ($raw === '' || current_language() !== 'ar') {
        return $raw;
    }

    $norm = hb_normalize_lookup($raw);
    if ($norm === '' || hb_has_arabic($norm) || !hb_has_latin($norm)) {
        return $raw;
    }

    $catalog = hb_arabic_content_catalog()['content'];
    if (isset($catalog[$norm])) {
        return $catalog[$norm];
    }

    // Check static UI dictionary (categories, statuses, roles, levels, goals, etc.)
    if (function_exists('tr')) {
        $staticTr = tr($norm);
        if ($staticTr !== $norm) {
            return $staticTr;
        }
    }

    // Dynamic pattern matchers for parameterized messages (HB Points, notifications, etc.)
    if (preg_match('/^([+-]\d+)\s+pts:\s*(.+)$/u', $norm, $m)) {
        $reasonAr = tr_content($m[2], false);
        return $m[1] . ' نقطة: ' . $reasonAr;
    }
    if (preg_match('/^(.+?)\s+replied to your comment on\s+"?(.+?)"?\.?$/u', $norm, $m)) {
        return 'ردّ ' . tr_name($m[1]) . ' على تعليقك في مقال «' . tr_content($m[2], false) . '».';
    }
    if (preg_match('/^Your order for\s+(.+?)\s+is awaiting seller confirmation\.?$/u', $norm, $m)) {
        return 'طلبك لمنتج «' . tr_content($m[1], false) . '» بانتظار تأكيد البائع.';
    }
    if (preg_match('/^Your\s+(.+?)\s+order is complete\.\s*Leave a review!$/u', $norm, $m)) {
        return 'اكتمل طلبك لمنتج «' . tr_content($m[1], false) . '». اترك تقييمك الآن!';
    }
    if (preg_match('/^Your\s+(.+?)\s+order is complete\s*\(\+(\d+)\s*HB Points\)\.?$/u', $norm, $m)) {
        return 'اكتمل طلبك لمنتج «' . tr_content($m[1], false) . '» (+' . $m[2] . ' نقطة إتش بي).';
    }
    if (preg_match('/^Your\s+(.+?)\s+order is complete\.?$/u', $norm, $m)) {
        return 'اكتمل طلبك لمنتج «' . tr_content($m[1], false) . '».';
    }
    if (preg_match('/^Your\s+(.+?)\s+is on its way\.?$/u', $norm, $m)) {
        return 'منتج «' . tr_content($m[1], false) . '» في طريقه إليك.';
    }
    if (preg_match('/^Your\s+(.+?)\s+has been shipped\.?$/u', $norm, $m)) {
        return 'تم شحن طلبك لمنتج «' . tr_content($m[1], false) . '».';
    }
    if (preg_match('/^Your spot in\s+(.+?)\s+is confirmed\.?$/u', $norm, $m)) {
        return 'تم تأكيد مقعدك في جلسة «' . tr_content($m[1], false) . '».';
    }
    if (preg_match('/^Your seat in\s+(.+?)\s+is reserved\.?$/u', $norm, $m)) {
        return 'تم حجز مقعدك في جلسة «' . tr_content($m[1], false) . '».';
    }
    if (preg_match('/^You are booked for\s+(.+?)\.?$/u', $norm, $m)) {
        return 'تم تأكيد حجزك في جلسة «' . tr_content($m[1], false) . '».';
    }
    if (preg_match('/^Your booking for\s+(.+?)\s+has been cancelled\.?$/u', $norm, $m)) {
        return 'تم إلغاء حجزك في جلسة «' . tr_content($m[1], false) . '».';
    }
    if (preg_match('/^You are registered for\s+(.+?)\.?$/u', $norm, $m)) {
        return 'تم تسجيلك بنجاح في «' . tr_content($m[1], false) . '».';
    }
    if (preg_match('/^Your QR(?: check-in)? pass for\s+(.+?)\s+is ready(?: to view)?\.?$/u', $norm, $m)) {
        return 'بطاقة الدخول عبر رمز QR لفعالية «' . tr_content($m[1], false) . '» جاهزة للعرض.';
    }

    // Explicit Arabic fallback for unknown real user-generated English content
    if ($allowFallbackNotice) {
        return HB_ARABIC_UNAVAILABLE_NOTICE;
    }

    return $raw;
}

/**
 * Translate full article/markdown content first, strip markdown syntax, and build a clean excerpt.
 */
function tr_excerpt(?string $content, int $maxLength = 140): string
{
    $translated = tr_content($content, true);
    $plain = preg_replace('/[#*_`>\-\[\]()]+/u', ' ', $translated);
    $plain = trim((string)preg_replace('/\s+/u', ' ', (string)$plain));
    if (mb_strlen($plain, 'UTF-8') <= $maxLength) {
        return $plain;
    }
    return rtrim(mb_substr($plain, 0, $maxLength, 'UTF-8')) . '…';
}

/**
 * Translate synthetic author, coach, and seller display names in Arabic mode.
 * Preserves unknown real user names gracefully without inventing replacements.
 */
function tr_name(?string $name): string
{
    $raw = trim((string)($name ?? ''));
    if ($raw === '' || current_language() !== 'ar' || hb_has_arabic($raw)) {
        return $raw;
    }

    $names = hb_arabic_content_catalog()['names'];
    if (isset($names[$raw])) {
        return $names[$raw];
    }

    // Strip "(Synthetic)" suffix cleanly if present
    $clean = trim(preg_replace('/\s*\(Synthetic\)\s*$/i', '', $raw) ?? $raw);
    if (isset($names[$clean])) {
        return $names[$clean];
    }

    // Handle "Coach <Name>" prefix
    if (preg_match('/^Coach\s+(.+)$/i', $clean, $m)) {
        return 'المدرب ' . tr_name($m[1]);
    }

    return $raw;
}

/**
 * Localize interactive article block payloads (tip, checklist, quiz, takeaways, cta).
 * @param array<string, mixed> $payload
 * @return array<string, mixed>
 */
function tr_block_payload(string $blockType, array $payload): array
{
    if (current_language() !== 'ar') {
        return $payload;
    }

    if (isset($payload['body']) && is_string($payload['body'])) {
        $payload['body'] = tr_content($payload['body']);
    }
    if (isset($payload['question']) && is_string($payload['question'])) {
        $payload['question'] = tr_content($payload['question']);
    }
    if (isset($payload['explanation']) && is_string($payload['explanation'])) {
        $payload['explanation'] = tr_content($payload['explanation']);
    }
    if (isset($payload['button_text']) && is_string($payload['button_text'])) {
        $payload['button_text'] = tr_content($payload['button_text'], false);
    }
    if (isset($payload['items']) && is_array($payload['items'])) {
        $payload['items'] = array_map(
            static fn ($item) => is_string($item) ? tr_content($item) : $item,
            $payload['items']
        );
    }
    if (isset($payload['options']) && is_array($payload['options'])) {
        $payload['options'] = array_map(
            static fn ($opt) => is_string($opt) ? tr_content($opt) : $opt,
            $payload['options']
        );
    }

    return $payload;
}
