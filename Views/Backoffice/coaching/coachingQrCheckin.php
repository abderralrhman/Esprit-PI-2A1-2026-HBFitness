<?php
/**
 * Views/Backoffice/coaching/coachingQrCheckin.php
 * Dedicated Coaching Management QR Check-in Console (Admin & owning Coach, Coaching Sessions scope only).
 */
declare(strict_types=1);

$sessionsAction = $isAdmin ? 'admin_sessions' : 'coach_sessions';
$bookingsAction = $isAdmin ? 'admin_session_bookings' : 'coach_session_bookings';

$returnLinks = [
    [
        'href'  => 'index.php?action=' . $sessionsAction,
        'label' => tr('Back to Sessions'),
        'icon'  => 'fa-arrow-left',
        'class' => 'btn-hb-outline',
    ],
];
if ($sessionId > 0) {
    $returnLinks[] = [
        'href'  => 'index.php?action=' . $bookingsAction . '&id=' . (int)$sessionId,
        'label' => tr('View Bookings'),
        'icon'  => 'fa-users',
        'class' => 'btn-hb-outline',
    ];
}

$qrConfig = [
    'action'         => 'admin_coaching_qr_checkin',
    'param_name'     => 'session_id',
    'scope'          => 'session',
    'selected_id'    => (int)$sessionId,
    'items'          => $sessions,
    'eyebrow'        => tr('Coaching Sessions'),
    'heading'        => tr('Coaching QR Check-in'),
    'subtitle'       => tr('Verify participant QR check-in passes for confirmed coaching sessions.'),
    'select_heading' => tr('Select Coaching Session'),
    'select_label'   => tr('Coaching Session'),
    'roster_heading' => tr('Coaching Attendance Roster'),
    'empty_message'  => tr('No QR passes have been issued for this session yet.'),
    'return_links'   => $returnLinks,
];

ob_start();
require __DIR__ . '/../shared/qrScanner.php';
$content     = (string)ob_get_clean();
$title       = tr('Coaching QR Check-in') . ' — ' . tr('HB FITNESS');
$pageHeading = tr('Coaching QR Check-in');
$currentPage = 'admin_coaching_qr_checkin';
require __DIR__ . '/../../layout_admin.php';
