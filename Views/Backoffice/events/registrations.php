<?php
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
ob_start();
?>
<div class="hb-card">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <h1 class="h4 mb-0"><?= tr('Participants for') ?> <?= $escape($event->getTitle()) ?></h1>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-hb-primary btn-sm" href="index.php?action=admin_event_qr_checkin&amp;event_id=<?= (int)$event->getId() ?>">
                <i class="fa-solid fa-qrcode me-1"></i><?= tr('Event QR Check-in') ?>
            </a>
            <a class="btn btn-hb-dark btn-sm" href="index.php?action=admin_events"><?= tr('Back to events') ?></a>
        </div>
    </div>
    <?php if ($participants === []): ?>
        <p class="mb-0"><?= tr('This event has no registrations.') ?></p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-dark align-middle">
                <thead>
                    <tr><th scope="col"><?= tr('Participant') ?></th><th scope="col"><?= tr('User ID') ?></th><th scope="col"><?= tr('Registered at') ?></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($participants as $entry): ?>
                        <?php $registration = $entry['registration']; ?>
                        <tr>
                            <td><?= $escape($entry['userName'] ?? 'Deleted account') ?></td>
                            <td><?= $registration->getUserId() ?></td>
                            <td><?= $escape($registration->getRegisteredAt() ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
$content = (string) ob_get_clean();
$pageHeading = 'Event participants';
$title = $pageHeading . ' — HB FITNESS';
require __DIR__ . '/../../layout_admin.php';
