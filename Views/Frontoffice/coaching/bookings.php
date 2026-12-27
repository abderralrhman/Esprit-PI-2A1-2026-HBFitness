<?php
ob_start();
?>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <div class="eyebrow mb-1"><?= tr('My schedule') ?></div>
            <h1 class="h2 text-uppercase mb-0"><?= tr('My Bookings') ?></h1>
        </div>
        <a href="index.php?action=sessions" class="btn btn-hb-outline"><i class="fa-solid fa-arrow-left me-1"></i><?= tr('Browse Sessions') ?></a>
    </div>
    <div class="hb-card">
        <div class="table-responsive">
            <table class="hb-table">
                <thead><tr><th><?= tr('Session') ?></th><th><?= tr('Date & Time') ?></th><th><?= tr('Location') ?></th><th><?= tr('Coach') ?></th><th><?= tr('Status') ?></th><th><?= tr('Action') ?></th></tr></thead>
                <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars(tr_content($booking->getSessionTitle()), ENT_QUOTES, 'UTF-8') ?></strong></td>
                        <td><?= htmlspecialchars(date('M j, Y H:i', strtotime($booking->getStartAt())), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(tr_content($booking->getLocation(), false), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars(tr_name($booking->getCoachName()), ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <span class="hb-badge <?= $booking->getStatus() === 'confirmed' ? 'hb-badge-active' : 'hb-badge-suspended' ?>">
                                <?= htmlspecialchars(tr(ucfirst($booking->getStatus())), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                <?php if ($booking->getStatus() === 'confirmed'): ?>
                                    <a href="index.php?action=my_qr_ticket&amp;scope=session&amp;id=<?= $booking->getSessionId() ?>" class="btn btn-hb-outline btn-sm">
                                        <i class="fa-solid fa-qrcode me-1"></i><?= tr('My QR Pass') ?>
                                    </a>
                                    <?php
                                    $rescheduleTargets = [];
                                    if (strtotime($booking->getStartAt()) > time() && !empty($upcomingSessions)) {
                                        foreach ($upcomingSessions as $upItem) {
                                            $upSess = $upItem['session'];
                                            $upBooked = (int)($upItem['confirmed_count'] ?? 0);
                                            if ($upSess->getId() !== $booking->getSessionId() && $upBooked < $upSess->getMaxParticipants()) {
                                                $rescheduleTargets[] = $upSess;
                                            }
                                        }
                                    }
                                    ?>
                                    <?php if (!empty($rescheduleTargets)): ?>
                                        <form method="post" action="index.php?action=reschedule_booking" class="d-inline-flex align-items-center gap-1 flex-wrap" data-validate-form="booking_reschedule" novalidate>
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="from_session_id" value="<?= $booking->getSessionId() ?>">
                                            <select name="to_session_id" class="form-select form-select-sm hb-mw-190" aria-label="<?= htmlspecialchars(tr('Reschedule to session'), ENT_QUOTES, 'UTF-8') ?>" required>
                                                <option value=""><?= tr('Move to session...') ?></option>
                                                <?php foreach ($rescheduleTargets as $targetSession): ?>
                                                    <option value="<?= $targetSession->getId() ?>">
                                                        <?= htmlspecialchars(tr_content($targetSession->getTitle()) . ' (' . date('M j H:i', strtotime($targetSession->getStartAt())) . ')', ENT_QUOTES, 'UTF-8') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button class="btn btn-hb-outline btn-sm" type="submit"><i class="fa-solid fa-calendar-day me-1"></i><?= tr('Reschedule') ?></button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" action="index.php?action=cancel_booking" class="d-inline" data-confirm="Cancel this booking?">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="session_id" value="<?= $booking->getSessionId() ?>">
                                        <button class="btn btn-hb-danger btn-sm"><i class="fa-solid fa-xmark me-1"></i><?= tr('Cancel') ?></button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="index.php?action=book_session" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="session_id" value="<?= $booking->getSessionId() ?>">
                                        <button class="btn btn-hb-primary btn-sm"><i class="fa-solid fa-rotate-right me-1"></i><?= tr('Re-confirm') ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($bookings)): ?>
                    <tr><td colspan="6" class="text-center text-silver py-4"><?= tr('You have no confirmed bookings.') ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
$title = 'My Bookings — HB FITNESS';
require __DIR__ . '/../../layout.php';
