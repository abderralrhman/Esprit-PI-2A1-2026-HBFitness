<?php
declare(strict_types=1);
ob_start();
$escape = static fn (mixed $v): string => htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <div class="eyebrow mb-1"><?= tr('System Operations') ?></div>
        <h2 class="h4 text-uppercase mb-0"><?= tr('Transactional Email Queue') ?></h2>
    </div>
    <a href="index.php?action=admin_dashboard" class="btn btn-hb-outline btn-sm">
        <i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i><?= tr('Back to Dashboard') ?>
    </a>
</div>

<?php if ($schemaState === 'absent'): ?>
    <div class="alert alert-warning" role="status">
        <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>
        <?= tr('Email queue migration 2026_12_23_0005_email_queue has not been activated on this database yet. Transactional emails remain disabled while synchronous password reset continues normally.') ?>
    </div>
<?php elseif ($schemaState === 'partial'): ?>
    <div class="alert alert-danger" role="alert">
        <i class="fa-solid fa-triangle-exclamation me-1" aria-hidden="true"></i>
        <?= tr('Email queue schema is partially migrated or invalid. Complete migration 2026_12_23_0005 before enabling queue processing.') ?>
    </div>
<?php else: ?>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="hb-card text-center">
                <div class="small text-silver text-uppercase"><?= tr('Pending') ?></div>
                <div class="h3 mb-0 mt-1"><?= (int)$counts['pending'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hb-card text-center">
                <div class="small text-silver text-uppercase"><?= tr('Processing') ?></div>
                <div class="h3 mb-0 mt-1"><?= (int)$counts['processing'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hb-card text-center">
                <div class="small text-silver text-uppercase"><?= tr('Sent') ?></div>
                <div class="h3 mb-0 mt-1 text-success"><?= (int)$counts['sent'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="hb-card text-center">
                <div class="small text-silver text-uppercase"><?= tr('Failed') ?></div>
                <div class="h3 mb-0 mt-1 text-coral"><?= (int)$counts['failed'] ?></div>
            </div>
        </div>
    </div>

    <div class="hb-card mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div class="d-flex flex-wrap gap-2" role="navigation" aria-label="<?= $escape(tr('Filter email queue by status')) ?>">
                <?php foreach (['' => 'All', 'pending' => 'Pending', 'processing' => 'Processing', 'sent' => 'Sent', 'failed' => 'Failed'] as $k => $lbl): ?>
                    <a href="index.php?action=admin_email_queue<?= $k !== '' ? '&amp;status=' . $escape($k) : '' ?>"
                       class="btn btn-sm <?= $statusFilter === $k ? 'btn-hb-primary' : 'btn-hb-outline' ?>">
                        <?= tr($lbl) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <span class="small text-silver"><?= tr('Message bodies are never displayed here; password reset remains synchronous.') ?></span>
        </div>

        <div class="table-responsive">
            <table class="hb-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= tr('Type') ?></th>
                        <th><?= tr('Recipient') ?></th>
                        <th><?= tr('Status') ?></th>
                        <th><?= tr('Attempts') ?></th>
                        <th><?= tr('Created') ?></th>
                        <th><?= tr('Next Retry / Sent') ?></th>
                        <th><?= tr('Error Summary') ?></th>
                        <th><?= tr('Action') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($listing['items'])): ?>
                        <tr><td colspan="9" class="text-center text-silver py-4"><?= tr('No email queue jobs found.') ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($listing['items'] as $job): ?>
                            <tr>
                                <td>#<?= (int)$job['id'] ?></td>
                                <td><span class="small"><?= $escape($job['messageType']) ?></span></td>
                                <td><code><?= $escape($job['recipientMasked']) ?></code></td>
                                <td>
                                    <span class="hb-badge <?= $job['status'] === 'sent' ? 'hb-badge-active' : ($job['status'] === 'failed' ? 'hb-badge-suspended' : 'hb-badge-coach') ?>">
                                        <?= $escape(tr(ucfirst((string)$job['status']))) ?>
                                    </span>
                                </td>
                                <td><?= (int)$job['attempts'] ?>/<?= (int)$job['maxAttempts'] ?></td>
                                <td class="small"><?= $escape((string)$job['createdAt']) ?></td>
                                <td class="small"><?= $escape((string)($job['sentAt'] ?: $job['availableAt'])) ?></td>
                                <td class="small text-silver"><?= $escape((string)($job['lastError'] ?? '—')) ?></td>
                                <td>
                                    <?php if (!empty($job['canRetry'])): ?>
                                        <form method="post" action="index.php?action=admin_email_queue_retry" class="d-inline" data-confirm="Queue this failed email for retry?">
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                            <input type="hidden" name="job_id" value="<?= (int)$job['id'] ?>">
                                            <button type="submit" class="btn btn-hb-outline btn-sm py-0 px-2"><?= tr('Retry') ?></button>
                                        </form>
                                    <?php else: ?>
                                        <span class="small text-silver">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if (($listing['total_pages'] ?? 1) > 1): ?>
            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="small text-silver"><?= tr('Page') ?> <?= (int)$listing['page'] ?> / <?= (int)$listing['total_pages'] ?></span>
                <div class="d-flex gap-2">
                    <?php if ($listing['page'] > 1): ?>
                        <a class="btn btn-hb-outline btn-sm" href="index.php?action=admin_email_queue<?= $statusFilter !== '' ? '&amp;status=' . $escape($statusFilter) : '' ?>&amp;p=<?= (int)$listing['page'] - 1 ?>"><?= tr('Previous') ?></a>
                    <?php endif; ?>
                    <?php if ($listing['page'] < $listing['total_pages']): ?>
                        <a class="btn btn-hb-outline btn-sm" href="index.php?action=admin_email_queue<?= $statusFilter !== '' ? '&amp;status=' . $escape($statusFilter) : '' ?>&amp;p=<?= (int)$listing['page'] + 1 ?>"><?= tr('Next') ?></a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php
$content = (string)ob_get_clean();
require __DIR__ . '/../../layout_admin.php';
