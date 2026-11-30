<?php
/**
 * Views/Frontoffice/profile.php
 * Unified Authenticated User Profile & Inline Editor (Admin / Coach / User)
 * Expects: $currentUser (User), $errors (array), $old (array), $csrfToken (string), $isEditing (bool)
 */
$errors    = $errors ?? [];
$isEditing = !empty($isEditing);
$old       = $old ?? [
    'full_name' => $currentUser->getFullName(),
    'email'     => $currentUser->getEmail(),
    'phone'     => $currentUser->getPhone() ?? '',
];
$csrfToken = $csrfToken ?? '';

$savedFullName = $currentUser->getFullName();
$savedEmail    = $currentUser->getEmail();
$savedPhone    = $currentUser->getPhone() ?? '';

ob_start();
?>
<style>
    .hb-profile-panel {
        transition: opacity 0.2s ease, transform 0.2s ease;
    }
    .hb-profile-panel.hb-panel-hidden {
        display: none;
    }
</style>

<div class="container py-4">
    <div class="hb-card mx-auto" style="max-width:780px;">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-4 mb-4" style="border-bottom:1px solid var(--hb-border);">
            <div class="d-flex align-items-center gap-3">
                <div class="hb-avatar hb-avatar-lg"><?= htmlspecialchars($currentUser->getInitials(), ENT_QUOTES, 'UTF-8') ?></div>
                <div>
                    <div class="eyebrow mb-1">Personal Profile</div>
                    <h1 class="h2 profile-user-name mb-1"><?= htmlspecialchars($savedFullName, ENT_QUOTES, 'UTF-8') ?></h1>
                    <div class="d-flex gap-2 flex-wrap">
                        <span class="hb-badge hb-badge-<?= htmlspecialchars($currentUser->getRoleName(), ENT_QUOTES, 'UTF-8') ?>">
                            Role: <?= htmlspecialchars($currentUser->getRoleName(), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="hb-badge hb-badge-<?= htmlspecialchars($currentUser->getStatusName(), ENT_QUOTES, 'UTF-8') ?>">
                            Status: <?= htmlspecialchars($currentUser->getStatusName(), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                </div>
            </div>
            <button type="button" id="hbEditProfileBtn"
                    class="btn btn-hb-primary<?= $isEditing ? ' d-none' : '' ?>">
                <i class="fa-solid fa-user-pen me-1"></i> Edit Profile
            </button>
        </div>

        <!-- Profile Information Display Mode -->
        <div id="hbProfileDisplay" class="hb-profile-panel<?= $isEditing ? ' hb-panel-hidden' : '' ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                        <div class="eyebrow mb-1">Email Address</div>
                        <div class="fw-bold"><?= htmlspecialchars($savedEmail, ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                        <div class="eyebrow mb-1">Phone Number</div>
                        <div class="fw-bold"><?= htmlspecialchars($savedPhone !== '' ? $savedPhone : 'Not provided', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                        <div class="eyebrow mb-1">Created At</div>
                        <div class="fw-bold"><?= htmlspecialchars($currentUser->getCreatedAt(), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3" style="background:#0D0D10;border:1px solid var(--hb-border);">
                        <div class="eyebrow mb-1">Last Updated</div>
                        <div class="fw-bold"><?= htmlspecialchars($currentUser->getUpdatedAt(), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Inline Profile Edit Mode -->
        <div id="hbProfileEditWrap" class="hb-profile-panel<?= $isEditing ? '' : ' hb-panel-hidden' ?>">
            <?php if (!empty($errors)): ?>
                <div class="hb-alert hb-alert-error mb-3">
                    <i class="fa-solid fa-triangle-exclamation mt-1"></i>
                    <div>
                        <?php foreach ($errors as $err): ?>
                            <div><?= htmlspecialchars((string)$err, ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=profile" id="hbInlineProfileForm" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-3">
                    <label for="full_name" class="hb-label">Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control hb-input"
                           data-saved-value="<?= htmlspecialchars($savedFullName, ENT_QUOTES, 'UTF-8') ?>"
                           value="<?= htmlspecialchars((string)($old['full_name'] ?? $savedFullName), ENT_QUOTES, 'UTF-8') ?>" required>
                    <div class="field-error"></div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="email" class="hb-label">Email Address</label>
                        <input type="email" id="email" name="email" class="form-control hb-input"
                               data-saved-value="<?= htmlspecialchars($savedEmail, ENT_QUOTES, 'UTF-8') ?>"
                               value="<?= htmlspecialchars((string)($old['email'] ?? $savedEmail), ENT_QUOTES, 'UTF-8') ?>" required>
                        <div class="field-error"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="hb-label">Phone Number</label>
                        <input type="text" id="phone" name="phone" class="form-control hb-input"
                               placeholder="+216 55 000 000"
                               data-saved-value="<?= htmlspecialchars($savedPhone, ENT_QUOTES, 'UTF-8') ?>"
                               value="<?= htmlspecialchars((string)($old['phone'] ?? $savedPhone), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="field-error"></div>
                    </div>
                </div>

                <hr class="my-4" style="border-color:var(--hb-border);">
                <div class="eyebrow mb-3">Change Password (Optional)</div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="new_password" class="hb-label">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-control hb-input"
                               placeholder="Leave blank to keep current" autocomplete="new-password">
                        <div class="field-error"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="new_password_confirm" class="hb-label">Confirm New Password</label>
                        <input type="password" id="new_password_confirm" name="new_password_confirm" class="form-control hb-input"
                               placeholder="Repeat new password" autocomplete="new-password">
                        <div class="field-error"></div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="button" id="hbCancelEditBtn" class="btn btn-hb-dark">Cancel</button>
                    <button type="submit" class="btn btn-hb-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-4 pt-3" style="border-top:1px solid var(--hb-border);">
            <?php if ($currentUser->getRoleName() === 'admin'): ?>
                <a href="index.php?action=admin_dashboard" class="btn btn-hb-dark">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
                </a>
            <?php else: ?>
                <a href="index.php?action=home" class="btn btn-hb-dark">
                    <i class="fa-solid fa-arrow-left me-1"></i> Back to Home
                </a>
            <?php endif; ?>
            <a href="index.php?action=logout" class="btn btn-hb-outline">
                <i class="fa-solid fa-right-from-bracket me-1"></i> Logout
            </a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const editBtn     = document.getElementById('hbEditProfileBtn');
    const cancelBtn   = document.getElementById('hbCancelEditBtn');
    const displayPane = document.getElementById('hbProfileDisplay');
    const editPane    = document.getElementById('hbProfileEditWrap');
    const form        = document.getElementById('hbInlineProfileForm');

    if (!editBtn || !cancelBtn || !displayPane || !editPane || !form) return;

    function openEditMode() {
        displayPane.classList.add('hb-panel-hidden');
        editPane.classList.remove('hb-panel-hidden');
        editBtn.classList.add('d-none');
        const nameInput = form.querySelector('#full_name');
        if (nameInput) nameInput.focus();
    }

    function closeEditMode() {
        // Restore saved values and clear any unsaved changes / validation errors
        form.querySelectorAll('[data-saved-value]').forEach((input) => {
            input.value = input.getAttribute('data-saved-value') || '';
        });
        const pwd = form.querySelector('#new_password');
        const pwdConfirm = form.querySelector('#new_password_confirm');
        if (pwd) pwd.value = '';
        if (pwdConfirm) pwdConfirm.value = '';

        form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
        form.querySelectorAll('.field-error').forEach((el) => { el.textContent = ''; });

        const serverAlert = editPane.querySelector('.hb-alert-error');
        if (serverAlert) serverAlert.remove();

        editPane.classList.add('hb-panel-hidden');
        displayPane.classList.remove('hb-panel-hidden');
        editBtn.classList.remove('d-none');

        if (window.location.search.includes('edit=')) {
            window.history.replaceState({}, '', 'index.php?action=profile');
        }
    }

    editBtn.addEventListener('click', openEditMode);
    cancelBtn.addEventListener('click', closeEditMode);
});
</script>
<?php
$content = (string)ob_get_clean();
$title   = 'My Profile — HB FITNESS';
require __DIR__ . '/../layout.php';
