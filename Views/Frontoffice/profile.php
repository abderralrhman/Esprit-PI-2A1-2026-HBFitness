<?php
/**
 * Views/Frontoffice/profile.php
 * Authenticated User Profile View
 * Expects: $currentUser (User)
 */
ob_start();
?>
<div class="container py-4">
    <div class="hb-card mx-auto" style="max-width:780px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-4 mb-4" style="border-bottom:1px solid var(--hb-border);">
            <div class="d-flex align-items-center gap-3">
                <div class="hb-avatar hb-avatar-lg"><?= htmlspecialchars($currentUser->getInitials(), ENT_QUOTES, 'UTF-8') ?></div>
                <div>
                    <div class="eyebrow mb-1"><?= tr('Personal Profile') ?></div>
                    <h1 class="h2 text-uppercase mb-1"><?= htmlspecialchars($currentUser->getFullName(), ENT_QUOTES, 'UTF-8') ?></h1>
                    <div class="d-flex gap-2 flex-wrap">
                        <?php if ($currentUser->getRoleName() === 'admin'): ?>
                            <span class="hb-badge hb-badge-admin">
                                <?= tr('Role:') ?> <?= htmlspecialchars(tr($currentUser->getRoleName()), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                        <span class="hb-badge hb-badge-<?= htmlspecialchars($currentUser->getStatusName(), ENT_QUOTES, 'UTF-8') ?>">
                            <?= tr('Status:') ?> <?= htmlspecialchars(tr($currentUser->getStatusName()), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                </div>
            </div>
            <a href="index.php?action=edit_profile" class="btn btn-hb-primary">
                <i class="fa-solid fa-user-pen me-1"></i> <?= tr('Edit Profile') ?>
            </a>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                    <div class="eyebrow mb-1"><?= tr('Email Address') ?></div>
                    <div class="fw-bold"><?= htmlspecialchars($currentUser->getEmail(), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                    <div class="eyebrow mb-1"><?= tr('Phone Number') ?></div>
                    <div class="fw-bold"><?= htmlspecialchars($currentUser->getPhone() ?? 'Not provided', ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                    <div class="eyebrow mb-1"><?= tr('Created At') ?></div>
                    <div class="fw-bold"><?= htmlspecialchars($currentUser->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                    <div class="eyebrow mb-1"><?= tr('Last Updated') ?></div>
                    <div class="fw-bold"><?= htmlspecialchars($currentUser->getUpdatedAt(), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-4 pt-3" style="border-top:1px solid var(--hb-border);">
            <a href="index.php?action=logout" class="btn btn-hb-outline">
                <i class="fa-solid fa-right-from-bracket me-1"></i> <?= tr('Logout') ?>
            </a>
        </div>
        <?php require __DIR__ . '/../includes/passkey-management.php'; ?>
    </div>
    <?php
    $profileAction = 'profile';
    require __DIR__ . '/blog/profileActivity.php';
    ?>
</div>
<?php
$content = (string)ob_get_clean();
$title   = 'My Profile — HB FITNESS';
require __DIR__ . '/../layout.php';
