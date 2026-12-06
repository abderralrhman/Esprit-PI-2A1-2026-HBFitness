<?php
/**
 * Views/Backoffice/blog/printReport.php — Standalone Print / Save-as-PDF Blog Report
 * Works for both Administrators (full blog report) and Coaches (own-articles report).
 * Contains zero private user credentials or email addresses.
 */
$isCoach   = ($currentUser['role'] ?? '') === 'coach';
$scopeText = $isCoach
    ? 'Coach Author Report — ' . ($currentUser['full_name'] ?? 'Coach')
    : 'Administrator Blog Performance Report (All Authors)';
$rangeText = ($dateFrom !== '' || $dateTo !== '')
    ? 'Date Range: ' . ($dateFrom ?: 'Start') . ' to ' . ($dateTo ?: 'Today')
    : 'Date Range: All Time';
$rows      = $rows ?? [];
$kpi       = $analytics['kpi'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HB FITNESS — Blog Report</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; color: #111827; background: #fff; margin: 0; padding: 24px; }
        .report-header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 3px solid #E8405E; padding-bottom: 14px; margin-bottom: 20px; }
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
        th, td { border: 1px solid #e5e7eb; padding: 7px 8px; text-align: left; }
        th { background: #111827; color: #fff; font-weight: 600; }
        tr:nth-child(even) td { background: #f9fafb; }
        .num { text-align: right; }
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
            <div class="brand">HB <span>FITNESS</span> — Blog Analytics Report</div>
            <div class="meta"><?= htmlspecialchars($scopeText, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="meta"><?= htmlspecialchars($rangeText, ENT_QUOTES, 'UTF-8') ?> · Generated <?= htmlspecialchars(date('Y-m-d H:i'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="actions no-print">
            <button type="button" class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
            <a href="index.php?action=<?= $isCoach ? 'articles&mine=1' : 'admin_blog_analytics' ?>" class="btn">Back</a>
        </div>
    </div>

    <?php if ($kpi): ?>
        <div class="kpi-grid">
            <div class="kpi-box"><div class="kpi-val"><?= (int)$kpi['total_articles'] ?></div><div class="kpi-lbl">Active Articles</div></div>
            <div class="kpi-box"><div class="kpi-val"><?= (int)$kpi['published_articles'] ?></div><div class="kpi-lbl">Published</div></div>
            <div class="kpi-box"><div class="kpi-val"><?= (int)$kpi['draft_articles'] ?></div><div class="kpi-lbl">Drafts</div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$kpi['total_views']) ?></div><div class="kpi-lbl">Total Views</div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$kpi['total_likes']) ?></div><div class="kpi-lbl">Total Likes</div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$kpi['total_bookmarks']) ?></div><div class="kpi-lbl">Bookmarks</div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$kpi['total_comments']) ?></div><div class="kpi-lbl">Comments</div></div>
        </div>
    <?php elseif (!empty($coachStats)): ?>
        <div class="kpi-grid">
            <div class="kpi-box"><div class="kpi-val"><?= (int)$coachStats['total_articles'] ?></div><div class="kpi-lbl">My Articles</div></div>
            <div class="kpi-box"><div class="kpi-val"><?= (int)$coachStats['published_articles'] ?></div><div class="kpi-lbl">Published</div></div>
            <div class="kpi-box"><div class="kpi-val"><?= (int)$coachStats['draft_articles'] ?></div><div class="kpi-lbl">Drafts</div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$coachStats['total_views']) ?></div><div class="kpi-lbl">Total Views</div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$coachStats['total_likes']) ?></div><div class="kpi-lbl">Total Likes</div></div>
            <div class="kpi-box"><div class="kpi-val"><?= number_format((int)$coachStats['total_comments']) ?></div><div class="kpi-lbl">Comments</div></div>
        </div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Title</th>
                <th>Category</th>
                <th>Author</th>
                <th>Status</th>
                <th>Published</th>
                <th class="num">Views</th>
                <th class="num">Likes</th>
                <th class="num">Saved</th>
                <th class="num">Comments</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="10" style="text-align:center;color:#6b7280;padding:18px;">No articles found for the selected criteria.</td></tr>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= (int)$r['id'] ?></td>
                        <td><?= htmlspecialchars((string)$r['title'], ENT_QUOTES, 'UTF-8') ?><?= !empty($r['is_featured']) ? ' ★' : '' ?></td>
                        <td><?= htmlspecialchars((string)$r['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$r['author_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string)$r['author_role'], ENT_QUOTES, 'UTF-8') ?>)</td>
                        <td><?= htmlspecialchars(ucfirst((string)$r['status']), ENT_QUOTES, 'UTF-8') ?></td>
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
        <span>HB FITNESS — Academic Blog Module Report</span>
        <span>Total Rows: <?= count($rows) ?></span>
    </div>
</body>
</html>
