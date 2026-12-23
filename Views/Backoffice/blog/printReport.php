<?php
/**
 * Views/Backoffice/blog/printReport.php — Standalone Print / Save-as-PDF Blog Report
 * Works for both Administrators (full blog report) and Coaches (own-articles report).
 * Supports English (LTR) and Arabic (RTL) via tr() without translating user-generated content.
 */
$isCoach   = ($currentUser['role'] ?? '') === 'coach';
$scopeText = $isCoach
    ? tr('Coach Author Report') . ' — ' . ($currentUser['full_name'] ?? tr('Coach'))
    : tr('Administrator Blog Performance Report (All Authors)');
$rangeText = ($dateFrom !== '' || $dateTo !== '')
    ? tr('Date Range:') . ' ' . ($dateFrom ?: tr('Start')) . ' ' . tr('to') . ' ' . ($dateTo ?: tr('Today'))
    : tr('Date Range: All Time');
$rows      = $rows ?? [];
$kpi       = $analytics['kpi'] ?? null;
$lang      = function_exists('current_language') ? current_language() : 'en';
$dir       = function_exists('current_direction') ? current_direction() : ($lang === 'ar' ? 'rtl' : 'ltr');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($dir, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars(tr('HB FITNESS — Blog Report'), ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/svg+xml" href="Views/assets/images/favicon.svg?v=20261217">
    <link rel="icon" type="image/png" sizes="32x32" href="Views/assets/images/favicon-32x32.png?v=20261217">
    <link rel="shortcut icon" href="Views/assets/images/favicon.ico?v=20261217">
    <style nonce="<?= htmlspecialchars(function_exists('hb_csp_nonce') ? hb_csp_nonce() : '', ENT_QUOTES, 'UTF-8') ?>">
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #111827; background: #fff; margin: 0; padding: 24px; }
        .report-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #E8405E; padding-bottom: 14px; margin-bottom: 20px; gap: 12px; }
        .brand { font-size: 22px; font-weight: 800; letter-spacing: 0.04em; }
        .brand span { color: #E8405E; }
        .meta { font-size: 12px; color: #4b5563; margin-top: 4px; }
        .actions { display: flex; gap: 8px; }
        .btn { padding: 8px 14px; border-radius: 6px; border: 1px solid #d1d5db; background: #f9fafb; color: #111827; cursor: pointer; text-decoration: none; font-size: 13px; font-weight: 600; }
        .btn-primary { background: #E8405E; color: #fff; border-color: #E8405E; }
        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; margin-bottom: 22px; }
        .kpi-box { border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px 12px; background: #f9fafb; }
        .kpi-val { font-size: 20px; font-weight: 700; color: #111827; }
        .kpi-lbl { font-size: 11px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.04em; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th, td { border: 1px solid #e5e7eb; padding: 7px 8px; text-align: start; }
        th { background: #111827; color: #fff; font-weight: 600; }
        tr:nth-child(even) td { background: #f9fafb; }
        .num { text-align: end; }
        .empty-row { text-align: center; color: #6b7280; padding: 18px; }
        .footer { margin-top: 20px; font-size: 11px; color: #6b7280; display: flex; justify-content: space-between; }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="report-header">
        <div>
            <div class="brand">HB <span>FITNESS</span> — <?= htmlspecialchars(tr('Blog Analytics Report'), ENT_QUOTES, 'UTF-8') ?></div>
            <div class="meta"><?= htmlspecialchars($scopeText, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="meta"><?= htmlspecialchars($rangeText, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(tr('Generated'), ENT_QUOTES, 'UTF-8') ?> <?= htmlspecialchars(date('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="actions no-print">
            <button type="button" class="btn btn-primary" data-print-btn="1"><?= htmlspecialchars(tr('Print / Save as PDF'), ENT_QUOTES, 'UTF-8') ?></button>
            <a href="index.php?action=<?= $isCoach ? 'articles&mine=1' : 'admin_blog_analytics' ?>" class="btn"><?= htmlspecialchars(tr('Back'), ENT_QUOTES, 'UTF-8') ?></a>
        </div>
    </div>

    <?php if ($kpi): ?>
        <div class="kpi-grid">
            <div class="kpi-box"><div class="kpi-val"><?= (int)$kpi['total_articles'] ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Active Articles'), ENT_QUOTES, 'UTF-8') ?></div></div>
            <div class="kpi-box"><div class="kpi-val"><?= (int)$kpi['published_articles'] ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Published'), ENT_QUOTES, 'UTF-8') ?></div></div>
            <div class="kpi-box"><div class="kpi-val"><?= (int)$kpi['draft_articles'] ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Drafts'), ENT_QUOTES, 'UTF-8') ?></div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$kpi['total_views']) ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Total Views'), ENT_QUOTES, 'UTF-8') ?></div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$kpi['total_likes']) ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Total Likes'), ENT_QUOTES, 'UTF-8') ?></div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$kpi['total_bookmarks']) ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Bookmarks'), ENT_QUOTES, 'UTF-8') ?></div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$kpi['total_comments']) ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Comments'), ENT_QUOTES, 'UTF-8') ?></div></div>
        </div>
    <?php elseif (!empty($coachStats)): ?>
        <div class="kpi-grid">
            <div class="kpi-box"><div class="kpi-val"><?= (int)$coachStats['total_articles'] ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('My Articles'), ENT_QUOTES, 'UTF-8') ?></div></div>
            <div class="kpi-box"><div class="kpi-val"><?= (int)$coachStats['published_articles'] ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Published'), ENT_QUOTES, 'UTF-8') ?></div></div>
            <div class="kpi-box"><div class="kpi-val"><?= (int)$coachStats['draft_articles'] ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Drafts'), ENT_QUOTES, 'UTF-8') ?></div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$coachStats['total_views']) ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Total Views'), ENT_QUOTES, 'UTF-8') ?></div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$coachStats['total_likes']) ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Total Likes'), ENT_QUOTES, 'UTF-8') ?></div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$coachStats['total_comments']) ?></div><div class="kpi-lbl"><?= htmlspecialchars(tr('Comments'), ENT_QUOTES, 'UTF-8') ?></div></div>
        </div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th><?= htmlspecialchars(tr('Title'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(tr('Category'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(tr('Author'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(tr('Status'), ENT_QUOTES, 'UTF-8') ?></th>
                <th><?= htmlspecialchars(tr('Published'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars(tr('Views'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars(tr('Likes'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars(tr('Saved'), ENT_QUOTES, 'UTF-8') ?></th>
                <th class="num"><?= htmlspecialchars(tr('Comments'), ENT_QUOTES, 'UTF-8') ?></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="10" class="empty-row"><?= htmlspecialchars(tr('No articles found for the selected criteria.'), ENT_QUOTES, 'UTF-8') ?></td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= (int)$r['id'] ?></td>
                        <td><?= htmlspecialchars((string)$r['title'], ENT_QUOTES, 'UTF-8') ?><?= !empty($r['is_featured']) ? ' ★' : '' ?></td>
                        <td><?= htmlspecialchars((string)$r['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$r['author_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars(tr(ucfirst((string)$r['author_role'])), ENT_QUOTES, 'UTF-8') ?>)</td>
                        <td><?= htmlspecialchars(tr(ucfirst((string)$r['status'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(substr((string)$r['published_at'], 0, 16), ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="num"><?= (int)$r['views_count'] ?></td>
                        <td class="num"><?= (int)$r['likes_count'] ?></td>
                        <td class="num"><?= (int)$r['bookmarks_count'] ?></td>
                        <td class="num"><?= (int)$r['comments_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="footer">
        <span><?= htmlspecialchars(tr('HB FITNESS — Academic Blog Module Report'), ENT_QUOTES, 'UTF-8') ?></span>
        <span><?= htmlspecialchars(tr('Total Rows:'), ENT_QUOTES, 'UTF-8') ?> <?= count($rows) ?></span>
    </div>
</body>
</html>
