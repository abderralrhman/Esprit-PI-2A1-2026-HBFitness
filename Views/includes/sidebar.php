<?php
/**
 * Views/includes/sidebar.php
 * Reusable Backoffice TailAdmin-Style Collapsible Accordion Sidebar
 * Expects: $currentPage (string), $currentUser (User|array)
 *
 * Future module teams (Nutrition, Workout, Events & Sponsors, Marketplace, Coaching)
 * can add a new accordion group simply by appending an entry to $boNavGroups below.
 */
$currentPage = $currentPage ?? 'admin_dashboard';
$boActive    = static fn(string $key): string => $currentPage === $key ? 'active' : '';

$sideUserName     = 'Administrator';
$sideUserInitials = 'AD';
if (is_object($currentUser) && method_exists($currentUser, 'getFullName')) {
    $sideUserName     = (string)$currentUser->getFullName();
    $sideUserInitials = method_exists($currentUser, 'getInitials')
        ? (string)$currentUser->getInitials()
        : strtoupper(mb_substr($sideUserName, 0, 2));
} elseif (is_array($currentUser)) {
    $sideUserName = (string)($currentUser['full_name'] ?? 'Administrator');
    $parts        = preg_split('/\s+/', trim($sideUserName)) ?: [];
    $initials     = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    $sideUserInitials = $initials !== '' ? $initials : 'AD';
}

$boNavGroups = [
    [
        'id'    => 'user_management',
        'label' => 'User Management',
        'icon'  => 'fa-users-gear',
        'items' => [
            ['key' => 'admin_users',       'href' => 'index.php?action=admin_users',       'icon' => 'fa-users',       'label' => 'All Users'],
            ['key' => 'admin_create_user', 'href' => 'index.php?action=admin_create_user', 'icon' => 'fa-user-plus',   'label' => 'Create User'],
            ['key' => 'admin_roles',       'href' => 'index.php?action=admin_roles',       'icon' => 'fa-user-shield', 'label' => 'Roles & Statuses'],
        ],
    ],
    [
        'id'    => 'blog_management',
        'label' => 'Blog Management',
        'icon'  => 'fa-newspaper',
        'items' => [
            ['key' => 'admin_blog_dashboard', 'href' => 'index.php?action=admin_blog_dashboard', 'icon' => 'fa-gauge-high',         'label' => 'Blog Overview'],
            ['key' => 'admin_articles',       'href' => 'index.php?action=admin_articles',       'icon' => 'fa-newspaper',          'label' => 'All Articles'],
            ['key' => 'admin_create_article', 'href' => 'index.php?action=create_article',       'icon' => 'fa-pen-nib',            'label' => 'New Article'],
            ['key' => 'admin_blog_taxonomy',  'href' => 'index.php?action=admin_blog_taxonomy',  'icon' => 'fa-tags',               'label' => 'Categories & Tags'],
            ['key' => 'admin_comments',       'href' => 'index.php?action=admin_comments',       'icon' => 'fa-comments',           'label' => 'Moderate Comments'],
            ['key' => 'admin_blog_analytics', 'href' => 'index.php?action=admin_blog_analytics', 'icon' => 'fa-chart-column',       'label' => 'Analytics & Reports'],
            ['key' => 'admin_blog_trash',     'href' => 'index.php?action=admin_blog_trash',     'icon' => 'fa-trash-can-arrow-up', 'label' => 'Trash / Recycle Bin'],
            ['key' => 'public_blog',          'href' => 'index.php?action=blog',                 'icon' => 'fa-globe',              'label' => 'View Public Blog'],
        ],
    ],
];
?>
<aside class="bo-sidebar" id="boSidebar" aria-label="Backoffice Navigation">
    <div class="bo-sidebar-brand">
        <img src="Views/assets/images/hb-monogram.svg" alt="HB FITNESS" style="height:36px;width:auto;">
        <div>
            <div class="font-heading fw-bold" style="font-size:1.15rem;line-height:1;">
                <span class="text-silver">HB</span> <span class="text-coral">ADMIN</span>
            </div>
            <small class="eyebrow" style="font-size:0.6rem;">Backoffice Console</small>
        </div>
    </div>

    <nav class="bo-sidebar-nav" id="boSidebarNav">
        <div class="bo-nav-label">Overview</div>
        <a href="index.php?action=admin_dashboard" class="bo-nav-link <?= $boActive('admin_dashboard') ?>">
            <i class="fa-solid fa-chart-line"></i> Dashboard
        </a>

        <div class="bo-nav-label">Management</div>
        <div class="bo-acc-list" data-bo-accordion>
            <?php foreach ($boNavGroups as $group): ?>
                <?php
                $groupId       = $group['id'];
                $isActiveGroup = false;
                foreach ($group['items'] as $item) {
                    if ($currentPage === $item['key']) {
                        $isActiveGroup = true;
                        break;
                    }
                }
                ?>
                <div class="bo-acc-group<?= $isActiveGroup ? ' is-open' : '' ?>"
                     data-bo-acc-group="<?= htmlspecialchars($groupId, ENT_QUOTES, 'UTF-8') ?>"
                     data-has-active="<?= $isActiveGroup ? '1' : '0' ?>">
                    <button type="button"
                            class="bo-acc-trigger<?= $isActiveGroup ? ' has-active' : '' ?>"
                            id="boAccBtn-<?= htmlspecialchars($groupId, ENT_QUOTES, 'UTF-8') ?>"
                            aria-expanded="<?= $isActiveGroup ? 'true' : 'false' ?>"
                            aria-controls="boAccPanel-<?= htmlspecialchars($groupId, ENT_QUOTES, 'UTF-8') ?>">
                        <span class="bo-acc-title">
                            <i class="fa-solid <?= htmlspecialchars($group['icon'], ENT_QUOTES, 'UTF-8') ?> bo-acc-icon" aria-hidden="true"></i>
                            <span><?= htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8') ?></span>
                        </span>
                        <i class="fa-solid fa-chevron-down bo-acc-chevron" aria-hidden="true"></i>
                    </button>
                    <div class="bo-acc-panel"
                         id="boAccPanel-<?= htmlspecialchars($groupId, ENT_QUOTES, 'UTF-8') ?>"
                         role="region"
                         aria-labelledby="boAccBtn-<?= htmlspecialchars($groupId, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="bo-acc-inner">
                            <?php foreach ($group['items'] as $item): ?>
                                <a href="<?= htmlspecialchars($item['href'], ENT_QUOTES, 'UTF-8') ?>"
                                   class="bo-nav-link bo-nav-sublink <?= $boActive($item['key']) ?>">
                                    <i class="fa-solid <?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>" aria-hidden="true"></i>
                                    <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="bo-nav-label">Navigation</div>
        <a href="index.php?action=home" class="bo-nav-link">
            <i class="fa-solid fa-arrow-up-right-from-square"></i> Frontoffice View
        </a>
        <a href="index.php?action=profile" class="bo-nav-link">
            <i class="fa-solid fa-id-card"></i> My Profile
        </a>
    </nav>

    <div class="bo-sidebar-footer">
        <div class="d-flex align-items-center gap-2 mb-2">
            <div class="hb-avatar" style="width:36px;height:36px;font-size:0.85rem;">
                <?= htmlspecialchars($sideUserInitials, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="overflow-hidden">
                <div class="fw-bold text-truncate sidebar-user-name" style="font-size:0.86rem;">
                    <?= htmlspecialchars($sideUserName, ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div class="eyebrow" style="font-size:0.65rem;">Administrator</div>
            </div>
        </div>
        <a href="index.php?action=logout" class="btn btn-hb-outline btn-sm w-100">
            <i class="fa-solid fa-right-from-bracket me-1"></i> Sign Out
        </a>
    </div>
</aside>
