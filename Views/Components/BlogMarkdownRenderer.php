<?php
declare(strict_types=1);

/**
 * Views/Components/BlogMarkdownRenderer.php
 * Presentation-layer XSS-safe Markdown & plain-text HTML renderer for Blog articles.
 * Escapes all HTML first via htmlspecialchars(), then transforms only allowlisted
 * Markdown constructs (headings, bold, italic, inline code, lists, blockquotes, tables, http/https links).
 */
final class BlogMarkdownRenderer
{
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
}
