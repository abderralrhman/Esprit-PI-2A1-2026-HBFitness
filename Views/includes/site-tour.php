<?php
if (http_response_code() >= 400) {
    return;
}
$siteTourUser = $currentUser ?? null;
$siteTourRole = is_object($siteTourUser) && method_exists($siteTourUser, 'getRoleName')
    ? (string)$siteTourUser->getRoleName()
    : '';
$siteTourUserId = is_object($siteTourUser) && method_exists($siteTourUser, 'getId')
    ? (int)$siteTourUser->getId()
    : 0;
$siteTourSteps = [];

$frontOfficeSteps = [
    ['front-marketplace', 'Marketplace', 'Browse products and manage your sustainable fitness shopping.'],
    ['front-blog', 'Blog', 'Read fitness articles and join the community discussion.'],
    ['front-workouts', 'Workout Programs', 'Explore plans and find a routine that fits your goals.'],
    ['front-recipes', 'Nutrition & Recipes', 'Discover recipes and practical nutrition information.'],
    ['front-sessions', 'Coaching Sessions', 'Browse sessions and manage your coaching bookings.'],
    ['front-events', 'Events', 'Explore upcoming events and register to participate.'],
    ['assistant-bubble', 'AI Fitness Assistant', 'Open the chat bubble for practical training, recovery, and nutrition ideas.'],
];

if (($isAdminLayout ?? false) && $siteTourRole === 'admin') {
    $siteTourSteps = [
        ['admin-dashboard', 'Dashboard', 'Start here for an overview of your HB FITNESS administration workspace.'],
        ['assistant-bubble', 'AI Fitness Assistant', 'Open the chat bubble for practical training, recovery, and nutrition ideas.'],
        ['admin-users', 'User Management', 'Create accounts and manage user roles and statuses.'],
        ['admin-workouts', 'Workout Programs', 'Manage workout plans and browse available programs.'],
        ['admin-recipes', 'Nutrition & Recipes', 'Manage recipes and explore the nutrition library.'],
        ['admin-marketplace', 'Marketplace', 'Manage marketplace listings and open the storefront.'],
        ['admin-blog', 'Blog Management', 'Publish articles and moderate community comments.'],
        ['admin-events', 'Events & Sponsors', 'Manage events, registrations, and sponsors.'],
        ['coach-sessions', 'Coaching Sessions', 'Manage coaching sessions and their bookings.'],
        ['backoffice-profile', 'Your Profile', 'Open your account profile and settings.'],
        ['backoffice-language', 'Language', 'Switch the interface between English and Arabic.'],
    ];
} elseif (($isAdminLayout ?? false) && $siteTourRole === 'coach') {
    $siteTourSteps = [
        ['coach-sessions', 'Coaching Sessions', 'Open the sessions section to manage your coaching schedule.'],
        ['assistant-bubble', 'AI Fitness Assistant', 'Open the chat bubble for practical training, recovery, and nutrition ideas.'],
        ['coach-manage-sessions', 'Manage Sessions', 'Create sessions and manage sessions assigned to you.'],
        ['coach-manage-recipes', 'Manage Recipes', 'Create and maintain recipes for your clients.'],
        ['backoffice-profile', 'Your Profile', 'Open your account profile and settings.'],
        ['backoffice-language', 'Language', 'Switch the interface between English and Arabic.'],
    ];
} elseif (in_array($siteTourRole, ['user', 'coach', 'admin'], true)) {
    $siteTourSteps = $frontOfficeSteps;
    if ($siteTourRole === 'coach') {
        $siteTourSteps[] = ['front-coach-sessions', 'Manage Sessions', 'Go to your coaching console to manage sessions.'];
        $siteTourSteps[] = ['front-coach-recipes', 'Manage Recipes', 'Go to your coaching console to manage recipes.'];
    }
    if ($siteTourRole !== 'admin') {
        $siteTourSteps[] = ['front-profile', 'Profile', 'View your account details and settings.'];
    }
    $siteTourSteps[] = ['front-language', 'Language', 'Switch the interface between English and Arabic.'];
    $siteTourSteps = array_map(
        static fn(array $step): array => [
            'selector' => '[data-tour-target="' . $step[0] . '"]',
            'title' => tr($step[1]),
            'description' => tr($step[2]),
        ],
        $siteTourSteps
    );
}

if ($siteTourSteps !== [] && ($isAdminLayout ?? false)) {
    $siteTourSteps = array_map(
        static fn(array $step): array => [
            'selector' => '[data-tour-target="' . $step[0] . '"]',
            'title' => tr($step[1]),
            'description' => tr($step[2]),
        ],
        $siteTourSteps
    );
}
?>
<?php if ($siteTourUserId > 0 && $siteTourSteps !== []): ?>
    <div data-site-tour
         data-tour-user-id="<?= $siteTourUserId ?>"
         data-tour-role="<?= htmlspecialchars($siteTourRole, ENT_QUOTES, 'UTF-8') ?>"
         data-tour-layout="<?= ($isAdminLayout ?? false) ? 'backoffice' : 'frontoffice' ?>"
         data-tour-title="<?= htmlspecialchars(tr('Website tour'), ENT_QUOTES, 'UTF-8') ?>"
         data-tour-skip="<?= htmlspecialchars(tr('Skip tour'), ENT_QUOTES, 'UTF-8') ?>"
         data-tour-back="<?= htmlspecialchars(tr('Back'), ENT_QUOTES, 'UTF-8') ?>"
         data-tour-next="<?= htmlspecialchars(tr('Next'), ENT_QUOTES, 'UTF-8') ?>"
         data-tour-finish="<?= htmlspecialchars(tr('Finish'), ENT_QUOTES, 'UTF-8') ?>"
         data-tour-step="<?= htmlspecialchars(tr('Step'), ENT_QUOTES, 'UTF-8') ?>"
         data-tour-of="<?= htmlspecialchars(tr('of'), ENT_QUOTES, 'UTF-8') ?>"
         data-tour-steps="<?= htmlspecialchars(json_encode($siteTourSteps, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8') ?>"
         hidden></div>
<?php endif; ?>
