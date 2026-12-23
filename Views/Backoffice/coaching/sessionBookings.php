<?php
ob_start();
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <div class="eyebrow mb-1"><?= tr('Session bookings') ?></div>
        <h1 class="h3 text-uppercase mb-0"><?= htmlspecialchars($session->getTitle(), ENT_QUOTES, 'UTF-8') ?></h1>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="index.php?action=admin_coaching_qr_checkin&session_id=<?= (int)$session->getId() ?>" class="btn btn-hb-primary btn-sm">
            <i class="fa-solid fa-qrcode me-1"></i><?= tr('Coaching QR Check-in') ?>
        </a>
        <a href="index.php?action=<?= $currentUser->getRoleName() === 'admin' ? 'admin_sessions' : 'coach_sessions' ?>" class="btn btn-hb-outline btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i><?= tr('Back to Sessions') ?>
        </a>
    </div>
</div>

<div class="hb-card">
    <!-- Show every booking record for the selected session, including its current status. -->
    <div class="table-responsive">
        <table class="hb-table">
            <thead><tr><th><?= tr('Member') ?></th><th><?= tr('Status') ?></th><th><?= tr('Booked At') ?></th><th><?= tr('Action') ?></th></tr></thead>
            <tbody>
            <?php $delAction = $currentUser->getRoleName() === 'admin' ? 'admin_delete_booking' : 'coach_delete_booking'; ?>
            <?php foreach ($bookings as $booking): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($booking->getUserName(), ENT_QUOTES, 'UTF-8') ?></strong></td>
                    <td><span class="hb-badge <?= $booking->getStatus() === 'confirmed' ? 'hb-badge-active' : 'hb-badge-suspended' ?>"><?= htmlspecialchars(tr(ucfirst($booking->getStatus())), ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><?= htmlspecialchars($booking->getBookedAt(), ENT_QUOTES, 'UTF-8') ?></td>
                    <td>
                        <?php if ($booking->getStatus() === 'cancelled'): ?>
                            <form method="post" action="index.php?action=<?= $delAction ?>" class="d-inline" data-confirm="Delete this cancelled booking?">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="booking_id" value="<?= (int)$booking->getId() ?>">
                                <input type="hidden" name="session_id" value="<?= (int)$session->getId() ?>">
                                <button type="submit" class="btn btn-hb-danger btn-sm"><i class="fa-solid fa-trash me-1"></i><?= tr('Delete') ?></button>
                            </form>
                        <?php else: ?>
                            <span class="small text-silver">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (empty($bookings)): ?>
                <tr><td colspan="4" class="text-center text-silver py-4"><?= tr('No bookings yet.') ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
$title = 'Session Bookings — HB FITNESS';
$pageHeading = 'Session Bookings';
require __DIR__ . '/../../layout_admin.php';
