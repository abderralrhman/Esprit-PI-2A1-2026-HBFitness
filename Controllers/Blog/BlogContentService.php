<?php
declare(strict_types=1);

/**
 * Controllers/Blog/BlogContentService.php
 * Reusable Blog helper for:
 *  - Safe server-side Markdown rendering (XSS-proof, zero third-party deps)
 *  - Reading-time estimation & URL slug generation
 *  - Secure cover image upload/cleanup (MIME + getimagesize + random filename)
 *  - Structured interactive block parsing & validation
 *  - CSV formula-injection neutralization
 *  - Future cross-module integration hooks (Nutrition / Workout / Events / Coaching)
 */
class BlogContentService
{
    public const MAX_COVER_BYTES = 3145728; // 3 MB
    public const ALLOWED_MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public static function slugify(string $text, int $maxLen = 180): string
    {
        $slug = strtolower(trim((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $text), '-'));
        if ($slug === '') {
            $slug = 'item';
        }
        return substr($slug, 0, $maxLen);
    }

    public static function estimateReadingTime(string $content): int
    {
        $plain = strip_tags($content);
        $words = str_word_count($plain);
        return max(1, (int)ceil($words / 200));
    }

    /**
     * Neutralizes spreadsheet formula injection (=, +, -, @, tab, CR) in CSV cells.
     */
    public static function csvSafeCell(mixed $value): string
    {
        $str = (string)$value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    /**
     * Server-side XSS-safe Markdown & plain-text renderer.
     * Escapes ALL HTML first via htmlspecialchars(), then transforms ONLY allowlisted
     * Markdown constructs (headings, bold, italic, lists, blockquotes, tables, http/https links).
     */
    public static function renderContent(string $raw, string $format = 'plain'): string
    {
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        if ($format !== 'markdown') {
            return '<p>' . nl2br(htmlspecialchars($raw, ENT_QUOTES, 'UTF-8')) . '</p>';
        }

        $lines = explode("\n", $raw);
        $html  = [];
        $inUl  = false;
        $inOl  = false;
        $inTbl = false;

        $closeLists = static function () use (&$inUl, &$inOl, &$inTbl, &$html): void {
            if ($inUl) { $html[] = '</ul>'; $inUl = false; }
            if ($inOl) { $html[] = '</ol>'; $inOl = false; }
            if ($inTbl) { $html[] = '</tbody></table></div>'; $inTbl = false; }
        };

        $total = count($lines);
        for ($i = 0; $i < $total; $i++) {
            $line = $lines[$i];
            $trimmed = trim($line);

            if ($trimmed === '') {
                $closeLists();
                continue;
            }

            // Simple Markdown pipe table: | Col1 | Col2 |
            if (str_starts_with($trimmed, '|') && str_ends_with($trimmed, '|')) {
                $cells = array_map('trim', explode('|', trim($trimmed, '|')));
                if (!$inTbl) {
                    $closeLists();
                    // Check separator row on next line
                    $nextTrim = isset($lines[$i + 1]) ? trim($lines[$i + 1]) : '';
                    $isHeader = $nextTrim !== '' && preg_match('/^\|[\s:\-\|]+\|$/', $nextTrim);
                    $html[] = '<div class="table-responsive my-3"><table class="hb-table">';
                    if ($isHeader) {
                        $html[] = '<thead><tr>';
                        foreach ($cells as $c) {
                            $html[] = '<th>' . self::renderInline($c) . '</th>';
                        }
                        $html[] = '</tr></thead><tbody>';
                        $i++; // skip separator line
                    } else {
                        $html[] = '<tbody><tr>';
                        foreach ($cells as $c) {
                            $html[] = '<td>' . self::renderInline($c) . '</td>';
                        }
                        $html[] = '</tr>';
                    }
                    $inTbl = true;
                } else {
                    $html[] = '<tr>';
                    foreach ($cells as $c) {
                        $html[] = '<td>' . self::renderInline($c) . '</td>';
                    }
                    $html[] = '</tr>';
                }
                continue;
            } elseif ($inTbl) {
                $closeLists();
            }

            // Headings (#, ##, ###)
            if (preg_match('/^(#{1,3})\s+(.+)$/', $trimmed, $m)) {
                $closeLists();
                $lvl = min(4, strlen($m[1]) + 1); // # -> h2, ## -> h3, ### -> h4 (preserves single h1 on page)
                $html[] = "<h{$lvl} class=\"hb-md-heading mt-4 mb-2\">" . self::renderInline($m[2]) . "</h{$lvl}>";
                continue;
            }

            // Blockquote
            if (preg_match('/^>\s*(.+)$/', $trimmed, $m)) {
                $closeLists();
                $html[] = '<blockquote class="hb-md-quote">' . self::renderInline($m[1]) . '</blockquote>';
                continue;
            }

            // Unordered list
            if (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m)) {
                if ($inOl) { $html[] = '</ol>'; $inOl = false; }
                if (!$inUl) { $html[] = '<ul class="hb-md-list">'; $inUl = true; }
                $html[] = '<li>' . self::renderInline($m[1]) . '</li>';
                continue;
            }

            // Ordered list
            if (preg_match('/^\d+\.\s+(.+)$/', $trimmed, $m)) {
                if ($inUl) { $html[] = '</ul>'; $inUl = false; }
                if (!$inOl) { $html[] = '<ol class="hb-md-list">'; $inOl = true; }
                $html[] = '<li>' . self::renderInline($m[1]) . '</li>';
                continue;
            }

            $closeLists();
            $html[] = '<p>' . self::renderInline($trimmed) . '</p>';
        }

        $closeLists();
        return implode("\n", $html);
    }

    private static function renderInline(string $text): string
    {
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        // Safe links: [label](https://...) or [label](http://...) ONLY
        $escaped = (string)preg_replace_callback(
            '/\[([^\]]+)\]\((https?:\/\/[^\s\)]+)\)/i',
            static function (array $m): string {
                $label = $m[1];
                $url   = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
                if (!filter_var($url, FILTER_VALIDATE_URL)) {
                    return $label;
                }
                $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
                if (!in_array($scheme, ['http', 'https'], true)) {
                    return $label;
                }
                $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
                return '<a href="' . $safeUrl . '" target="_blank" rel="noopener noreferrer" class="text-coral text-decoration-underline">' . $label . '</a>';
            },
            $escaped
        );

        // Bold **text**
        $escaped = (string)preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $escaped);
        // Italic *text*
        $escaped = (string)preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/', '<em>$1</em>', $escaped);
        // Inline code `text`
        $escaped = (string)preg_replace('/`([^`]+)`/', '<code class="hb-md-code">$1</code>', $escaped);

        return $escaped;
    }

    /**
     * Securely validates and stores an uploaded cover image.
     * @return array{filename: ?string, error: ?string}
     */
    public static function handleCoverUpload(array $file): array
    {
        if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['filename' => null, 'error' => null];
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            return ['filename' => null, 'error' => 'Cover image upload failed. Please try again.'];
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['filename' => null, 'error' => 'Invalid uploaded file.'];
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_COVER_BYTES) {
            return ['filename' => null, 'error' => 'Cover image must be smaller than 3 MB.'];
        }

        // Server-side MIME inspection
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = (string)$finfo->file($tmpPath);
        if (!isset(self::ALLOWED_MIME_EXT[$mime])) {
            return ['filename' => null, 'error' => 'Only JPEG, PNG, and WebP cover images are allowed.'];
        }

        // Verify actual image dimensions/header
        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return ['filename' => null, 'error' => 'The uploaded file is not a valid image.'];
        }

        $uploadDir = dirname(__DIR__, 2) . '/Views/assets/uploads/blog';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            return ['filename' => null, 'error' => 'Unable to prepare upload directory.'];
        }

        $ext      = self::ALLOWED_MIME_EXT[$mime];
        $filename = 'cover_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destPath = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return ['filename' => null, 'error' => 'Failed to save cover image on server.'];
        }

        return ['filename' => $filename, 'error' => null];
    }

    public static function deleteCoverFile(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }
        $safe = basename($filename);
        if ($safe !== $filename || str_contains($safe, '..')) {
            return;
        }
        $path = dirname(__DIR__, 2) . '/Views/assets/uploads/blog/' . $safe;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Parses structured interactive blocks submitted from the article form.
     * Supports: tip, checklist, takeaways, quiz, cta.
     * @return array<int, array{block_type:string,title:string,payload_json:string,sort_order:int}>
     */
    public static function parseInteractiveBlocksFromPost(array $post): array
    {
        $blocks = [];
        $order  = 0;

        $tipTitle = trim((string)($post['block_tip_title'] ?? ''));
        $tipBody  = trim((string)($post['block_tip_body'] ?? ''));
        if ($tipBody !== '') {
            $blocks[] = [
                'block_type'   => 'tip',
                'title'        => $tipTitle !== '' ? mb_substr($tipTitle, 0, 160) : 'Coach Pro Tip',
                'payload_json' => json_encode(['body' => mb_substr($tipBody, 0, 1000)], JSON_UNESCAPED_UNICODE),
                'sort_order'   => $order++,
            ];
        }

        $takeawaysRaw = trim((string)($post['block_takeaways'] ?? ''));
        if ($takeawaysRaw !== '') {
            $items = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', $takeawaysRaw)))));
            if (!empty($items)) {
                $blocks[] = [
                    'block_type'   => 'takeaways',
                    'title'        => 'Key Takeaways',
                    'payload_json' => json_encode(['items' => array_slice($items, 0, 10)], JSON_UNESCAPED_UNICODE),
                    'sort_order'   => $order++,
                ];
            }
        }

        $checklistRaw = trim((string)($post['block_checklist'] ?? ''));
        if ($checklistRaw !== '') {
            $items = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', $checklistRaw)))));
            if (!empty($items)) {
                $blocks[] = [
                    'block_type'   => 'checklist',
                    'title'        => trim((string)($post['block_checklist_title'] ?? '')) ?: 'Action Checklist',
                    'payload_json' => json_encode(['items' => array_slice($items, 0, 12)], JSON_UNESCAPED_UNICODE),
                    'sort_order'   => $order++,
                ];
            }
        }

        $quizQ = trim((string)($post['block_quiz_question'] ?? ''));
        $quizOptsRaw = trim((string)($post['block_quiz_options'] ?? ''));
        $quizAns = (int)($post['block_quiz_answer'] ?? 0);
        if ($quizQ !== '' && $quizOptsRaw !== '') {
            $opts = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', $quizOptsRaw)))));
            if (count($opts) >= 2) {
                $correctIdx = max(0, min(count($opts) - 1, $quizAns));
                $blocks[] = [
                    'block_type'   => 'quiz',
                    'title'        => 'Quick Knowledge Check',
                    'payload_json' => json_encode([
                        'question' => mb_substr($quizQ, 0, 240),
                        'options'  => array_slice($opts, 0, 5),
                        'answer'   => $correctIdx,
                    ], JSON_UNESCAPED_UNICODE),
                    'sort_order'   => $order++,
                ];
            }
        }

        $ctaLabel = trim((string)($post['block_cta_label'] ?? ''));
        $ctaTarget = trim((string)($post['block_cta_action'] ?? ''));
        $allowedCtaActions = [
            'articles'       => 'index.php?action=articles',
            'saved_articles' => 'index.php?action=saved_articles',
            'register'       => 'index.php?action=register',
            'profile'        => 'index.php?action=profile',
        ];
        if ($ctaLabel !== '' && isset($allowedCtaActions[$ctaTarget])) {
            $blocks[] = [
                'block_type'   => 'cta',
                'title'        => mb_substr($ctaLabel, 0, 160),
                'payload_json' => json_encode(['url' => $allowedCtaActions[$ctaTarget], 'action' => $ctaTarget], JSON_UNESCAPED_UNICODE),
                'sort_order'   => $order++,
            ];
        }

        return $blocks;
    }

    /**
     * Integration-ready hook for future HB FITNESS modules (Nutrition, Workout, Events, Coaching).
     * Returns only verified available links — never fabricates missing module data or broken URLs.
     */
    public static function getCrossModuleIntegrationStatus(?int $recipeId = null): array
    {
        return [
            'recipe_id'          => $recipeId,
            'nutrition_enabled'  => false, // Enable once Nutrition module is merged into this branch
            'workout_enabled'    => false,
            'events_enabled'     => false,
            'coaching_enabled'   => false,
        ];
    }

    /**
     * Integration point for Coach Verification (Feature 15).
     * Shared `users` table does not yet include an `is_verified` column;
     * returns false until the shared User Management module introduces verification.
     */
    public static function isCoachVerified(int $userId): bool
    {
        return false;
    }
}
