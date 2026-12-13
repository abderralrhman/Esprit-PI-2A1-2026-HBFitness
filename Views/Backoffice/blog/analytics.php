<?php
/**
 * Views/Backoffice/blog/analytics.php — Advanced Blog Analytics & Reporting
 * Real SQL-aggregated KPIs, pure CSS/SVG charts (no external CDN), top articles,
 * coach/author performance, and CSV / Printable PDF-ready exports.
 */
$title       = tr('Blog Analytics & Reports — HB FITNESS Backoffice');
$pageHeading = tr($pageHeading ?? 'Blog Analytics & Reports');
$kpi         = $analytics['kpi'] ?? [];
$topArticles = $analytics['top_articles'] ?? [];
$byCategory  = $analytics['by_category'] ?? [];
$viewsByDay  = $analytics['views_by_day'] ?? [];
$authorPerf  = $analytics['author_performance'] ?? [];
$dateFrom    = $dateFrom ?? '';
$dateTo      = $dateTo ?? '';

$exportQuery = http_build_query(array_filter(['from' => $dateFrom, 'to' => $dateTo]));
$exportSuffix = $exportQuery !== '' ? '&' . $exportQuery : '';

$maxCat   = 1;
foreach ($byCategory as $bc) { $maxCat = max($maxCat, (int)$bc['cnt']); }
$maxDay   = 1;
foreach ($viewsByDay as $vd) { $maxDay = max($maxDay, (int)$vd['cnt']); }
$totalLifecycle = max(1, (int)($kpi['published_articles'] ?? 0) + (int)($kpi['draft_articles'] ?? 0) + (int)($kpi['scheduled_articles'] ?? 0));
ob_start();
?>
<!-- Filter & Export Toolbar -->
<div class="hb-card p-3 mb-4">
    <form method="GET" action="index.php" class="row g-2 align-items-end">
        <input type="hidden" name="action" value="admin_blog_analytics">
        <div class="col-6 col-md-3">
            <label class="form-label small text-silver mb-1"><?= tr('From Date') ?></label>
            <input type="date" name="from" class="form-control hb-input" value="<?= htmlspecialchars($dateFrom, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small text-silver mb-1"><?= tr('To Date') ?></label>
            <input type="date" name="to" class="form-control hb-input" value="<?= htmlspecialchars($dateTo, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-hb-primary btn-sm flex-grow-1">
                <i class="fa-solid fa-filter me-1"></i><?= tr('Apply Range') ?>
            </button>
            <?php if ($dateFrom !== '' || $dateTo !== ''): ?>
                <a href="index.php?action=admin_blog_analytics" class="btn btn-hb-outline btn-sm" title="<?= htmlspecialchars(tr('Reset Range'), ENT_QUOTES, 'UTF-8') ?>"><i class="fa-solid fa-xmark"></i></a>
            <?php endif; ?>
        </div>
        <div class="col-md-3 d-flex gap-2 justify-content-md-end">
            <a href="index.php?action=export_blog_csv<?= htmlspecialchars($exportSuffix, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-hb-outline btn-sm">
                <i class="fa-solid fa-file-csv me-1"></i><?= tr('Export CSV') ?>
            </a>
            <a href="index.php?action=print_blog_report<?= htmlspecialchars($exportSuffix, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-hb-primary btn-sm">
                <i class="fa-solid fa-print me-1"></i><?= tr('Print / PDF') ?>
            </a>
        </div>
    </form>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hb-card p-3 h-100">
            <div class="small text-muted-hb mb-1"><?= tr('Total Active') ?></div>
            <div class="h3 mb-0 fw-bold text-white"><?= (int)($kpi['total_articles'] ?? 0) ?></div>
            <div class="small text-silver mt-1"><?= (int)($kpi['published_articles'] ?? 0) ?> <?= tr('Published') ?> · <?= (int)($kpi['draft_articles'] ?? 0) ?> <?= tr('Draft') ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hb-card p-3 h-100">
            <div class="small text-muted-hb mb-1"><?= tr('Total Views') ?></div>
            <div class="h3 mb-0 fw-bold text-white"><?= number_format((int)($kpi['total_views'] ?? 0)) ?></div>
            <div class="small text-silver mt-1"><?= tr('Deduplicated') ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hb-card p-3 h-100">
            <div class="small text-muted-hb mb-1"><?= tr('Article Likes') ?></div>
            <div class="h3 mb-0 fw-bold text-coral"><?= number_format((int)($kpi['total_likes'] ?? 0)) ?></div>
            <div class="small text-silver mt-1"><?= tr('Unique user likes') ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hb-card p-3 h-100">
            <div class="small text-muted-hb mb-1"><?= tr('Bookmarks') ?></div>
            <div class="h3 mb-0 fw-bold" style="color:#38bdf8;"><?= number_format((int)($kpi['total_bookmarks'] ?? 0)) ?></div>
            <div class="small text-silver mt-1"><?= tr('Saved reads') ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hb-card p-3 h-100">
            <div class="small text-muted-hb mb-1"><?= tr('Comments') ?></div>
            <div class="h3 mb-0 fw-bold text-white"><?= number_format((int)($kpi['total_comments'] ?? 0)) ?></div>
            <div class="small text-silver mt-1"><?= (int)($kpi['open_reports'] ?? 0) ?> <?= tr('Open Reports') ?></div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-xl-2">
        <div class="hb-card p-3 h-100">
            <div class="small text-muted-hb mb-1"><?= tr('Scheduled / Trash') ?></div>
            <div class="h3 mb-0 fw-bold text-warning"><?= (int)($kpi['scheduled_articles'] ?? 0) ?> / <?= (int)($kpi['trashed_articles'] ?? 0) ?></div>
            <div class="small text-silver mt-1"><?= (int)($kpi['featured_articles'] ?? 0) ?> <?= tr('Featured') ?></div>
        </div>
    </div>
</div>

<!-- Visual Charts Row -->
<div class="row g-4 mb-4">
    <!-- Daily Views Trend (Last 14 Days) -->
    <div class="col-lg-6">
        <div class="hb-card h-100">
            <h3 class="h5 mb-3"><i class="fa-solid fa-chart-line me-2 text-coral"></i><?= tr('Daily Article Views (Last 14 Days)') ?></h3>
            <?php if (empty($viewsByDay)): ?>
                <p class="small text-muted-hb mb-0"><?= tr('No view events recorded in the last 14 days yet. Open public articles to generate live trend data.') ?></p>
            <?php else: ?>
                <div class="d-flex align-items-end gap-2" style="height:170px;padding-top:1rem;">
                    <?php foreach ($viewsByDay as $vd): ?>
                        <?php $hPct = max(8, round(((int)$vd['cnt'] / $maxDay) * 100)); ?>
                        <div class="flex-grow-1 d-flex flex-column align-items-center h-100 justify-content-end" title="<?= htmlspecialchars((string)$vd['day_label'], ENT_QUOTES, 'UTF-8') ?>: <?= (int)$vd['cnt'] ?> views">
                            <span class="small text-silver mb-1" style="font-size:0.7rem;"><?= (int)$vd['cnt'] ?></span>
                            <div style="width:100%;max-width:34px;height:<?= $hPct ?>%;background:linear-gradient(180deg,#E8405E,#9f1239);border-radius:6px 6px 2px 2px;"></div>
                            <span class="small text-muted-hb mt-1" style="font-size:0.65rem;"><?= htmlspecialchars(substr((string)$vd['day_label'], 5), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Category Distribution + Publication Status -->
    <div class="col-lg-6">
        <div class="hb-card h-100">
            <h3 class="h5 mb-3"><i class="fa-solid fa-chart-bar me-2 text-coral"></i><?= tr('Articles by Category & Status') ?></h3>
            <div class="mb-4">
                <?php foreach ($byCategory as $bc): ?>
                    <?php $pct = round(((int)$bc['cnt'] / $maxCat) * 100); ?>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small mb-1">
                            <span class="text-white"><?= htmlspecialchars((string)$bc['name'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="text-muted-hb"><?= (int)$bc['cnt'] ?></span>
                        </div>
                        <div class="hb-bar-track">
                            <div class="hb-bar-fill" style="width:<?= $pct ?>%;background:<?= htmlspecialchars((string)($bc['color'] ?: '#E8405E'), ENT_QUOTES, 'UTF-8') ?>;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="pt-3 border-top" style="border-color:var(--hb-border) !important;">
                <div class="small text-muted-hb mb-2"><?= tr('Lifecycle Distribution') ?></div>
                <?php
                $pubPct = round(((int)($kpi['published_articles'] ?? 0) / $totalLifecycle) * 100);
                $drfPct = round(((int)($kpi['draft_articles'] ?? 0) / $totalLifecycle) * 100);
                $schPct = round(((int)($kpi['scheduled_articles'] ?? 0) / $totalLifecycle) * 100);
                ?>
                <div class="d-flex rounded-pill overflow-hidden mb-2" style="height:10px;background:rgba(255,255,255,0.08);">
                    <div style="width:<?= $pubPct ?>%;background:#22c55e;" title="Published <?= $pubPct ?>%"></div>
                    <div style="width:<?= $drfPct ?>%;background:#f59e0b;" title="Draft <?= $drfPct ?>%"></div>
                    <div style="width:<?= $schPct ?>%;background:#38bdf8;" title="Scheduled <?= $schPct ?>%"></div>
                </div>
                <div class="d-flex flex-wrap gap-3 small text-silver">
                    <span><i class="fa-solid fa-circle text-success me-1"></i>Published (<?= (int)($kpi['published_articles'] ?? 0) ?>)</span>
                    <span><i class="fa-solid fa-circle text-warning me-1"></i>Draft (<?= (int)($kpi['draft_articles'] ?? 0) ?>)</span>
                    <span><i class="fa-solid fa-circle text-info me-1"></i>Scheduled (<?= (int)($kpi['scheduled_articles'] ?? 0) ?>)</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Top Performing Articles & Author Performance -->
<div class="row g-4">
    <div class="col-lg-7">
        <div class="hb-card h-100">
            <h3 class="h5 mb-3"><i class="fa-solid fa-trophy me-2 text-warning"></i><?= tr('Top Performing Articles') ?></h3>
            <?php if (empty($topArticles)): ?>
                <p class="small text-muted-hb mb-0"><?= tr('No published articles available yet.') ?></p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="hb-table">
                        <thead>
                            <tr>
                                <th><?= tr('Article') ?></th>
                                <th><?= tr('Category') ?></th>
                                <th class="text-end"><?= tr('Views') ?></th>
                                <th class="text-end"><?= tr('Likes') ?></th>
                                <th class="text-end"><?= tr('Saved') ?></th>
                                <th class="text-end"><?= tr('Comments') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($topArticles as $ta): ?>
                                <tr>
                                    <td>
                                        <a href="index.php?action=admin_article_details&id=<?= (int)$ta['id'] ?>&return_to=admin_blog_analytics" class="text-white fw-semibold d-block">
                                            <?= htmlspecialchars(mb_strimwidth((string)$ta['title'], 0, 42, '...'), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <span class="small text-muted-hb">By <?= htmlspecialchars((string)$ta['author_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td class="small text-silver"><?= htmlspecialchars((string)$ta['category_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="text-end small"><?= (int)$ta['views_count'] ?></td>
                                    <td class="text-end small text-coral"><?= (int)$ta['likes_count'] ?></td>
                                    <td class="text-end small"><?= (int)$ta['bookmarks_count'] ?></td>
                                    <td class="text-end small"><?= (int)$ta['comments_count'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="hb-card h-100">
            <h3 class="h5 mb-3"><i class="fa-solid fa-medal me-2 text-coral"></i><?= tr('Coach & Author Performance') ?></h3>
            <?php if (empty($authorPerf)): ?>
                <p class="small text-muted-hb mb-0"><?= tr('No author activity yet.') ?></p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="hb-table">
                        <thead>
                            <tr>
                                <th><?= tr('Author') ?></th>
                                <th class="text-end"><?= tr('Articles') ?></th>
                                <th class="text-end"><?= tr('Views') ?></th>
                                <th class="text-end"><?= tr('Likes') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($authorPerf as $ap): ?>
                                <tr>
                                    <td>
                                        <a href="index.php?action=admin_articles&author_id=<?= (int)$ap['id'] ?>" class="text-white fw-semibold d-block">
                                            <?= htmlspecialchars((string)$ap['full_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <span class="hb-badge <?= $ap['role_name'] === 'admin' ? 'hb-badge-admin' : 'hb-badge-coach' ?>">
                                            <?= htmlspecialchars((string)$ap['role_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="text-end small fw-bold"><?= (int)$ap['articles_count'] ?></td>
                                    <td class="text-end small"><?= (int)$ap['total_views'] ?></td>
                                    <td class="text-end small text-coral"><?= (int)$ap['total_likes'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
