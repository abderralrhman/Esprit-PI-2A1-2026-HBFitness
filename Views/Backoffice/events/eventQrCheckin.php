<?php
/**
 * Views/Backoffice/events/eventQrCheckin.php
 * Dedicated Events Management QR Check-in Console (Admin only, Events scope only).
 */
declare(strict_types=1);

$returnLinks = [
    [
        'href'  => 'index.php?action=admin_events',
        'label' => tr('Back to events'),
        'icon'  => 'fa-arrow-left',
        'class' => 'btn-hb-outline',
    ],
];
if ($eventId > 0) {
    $returnLinks[] = [
        'href'  => 'index.php?action=admin_event_registrations&id=' . (int)$eventId,
        'label' => tr('View Registrations'),
        'icon'  => 'fa-users',
        'class' => 'btn-hb-outline',
    ];
}

$qrConfig = [
    'action'         => 'admin_event_qr_checkin',
    'param_name'     => 'event_id',
    'scope'          => 'event',
    'selected_id'    => (int)$eventId,
    'items'          => $events,
    'eyebrow'        => tr('Events Management'),
    'heading'        => tr('Event QR Check-in'),
    'subtitle'       => tr('Verify participant QR check-in passes for registered events.'),
    'select_heading' => tr('Select Event'),
    'select_label'   => tr('Event'),
    'roster_heading' => tr('Event Attendance Roster'),
    'empty_message'  => tr('No QR passes have been issued for this event yet.'),
    'return_links'   => $returnLinks,
];

ob_start();
?>
<div class="event-qr-checkin">
    <?php require __DIR__ . '/../shared/qrScanner.php'; ?>
</div>
<?php
$content     = (string)ob_get_clean();
$title       = tr('Event QR Check-in') . ' — ' . tr('HB FITNESS');
$pageHeading = tr('Event QR Check-in');
$currentPage = 'admin_event_qr_checkin';
require __DIR__ . '/../../layout_admin.php';
