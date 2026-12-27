<?php
/**
 * Views/Frontoffice/login.php
 * Login Form (Email + Password + hidden CSRF token)
 * Also renders local-only initial setup when ?action=setup on localhost with 0 admins.
 * Expects: $errors (array), $old (array), $csrfToken (string), $currentPage (string)
 */
ob_start();
$old        = $old ?? [];
$errors     = $errors ?? [];
$isSetup    = ($currentPage ?? 'login') === 'setup';
$needsSetup = $needsSetup ?? false;
?>
<div class="container py-4">
    <div class="hb-card fo-auth-card">
        <div class="text-center mb-4">
            <img src="Views/assets/images/hb-monogram.svg" alt="HB FITNESS" class="mb-2 hb-logo-48">
            <?php if ($isSetup): ?>
                <div class="eyebrow mb-1"><?= tr('Localhost First-Run Setup') ?></div>
                <h1 class="h2 text-uppercase mb-1"><?= tr('Initialize Demo Accounts') ?></h1>
                <p class="text-silver small mb-0"><?= tr('Create your local Administrator (and optional Coach & User accounts) with a securely hashed password.') ?></p>
            <?php else: ?>
                <div class="eyebrow mb-1"><?= tr('Member & Staff Access') ?></div>
                <h1 class="h2 text-uppercase mb-1"><?= tr('Log In') ?></h1>
                <p class="text-silver small mb-0"><?= tr('Sign in with your email address and password, or use your passkey.') ?></p>
            <?php endif; ?>
        </div>

        <?php if (!empty($_GET['registered'])): ?>
            <div class="hb-alert hb-alert-success">
                <i class="fa-solid fa-circle-check mt-1"></i>
                <div><?= tr('Account created successfully! You can now log in below.') ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors)): ?>
            <div class="hb-alert hb-alert-error">
                <i class="fa-solid fa-triangle-exclamation mt-1"></i>
                <div>
                    <?php foreach ($errors as $err): ?>
                        <div><?= htmlspecialchars(tr((string)$err), ENT_QUOTES, 'UTF-8') ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($isSetup): ?>
            <form method="POST" action="index.php?action=setup" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-3">
                    <label for="admin_name" class="hb-label"><?= tr('Administrator Full Name') ?></label>
                    <input type="text" id="admin_name" name="admin_name" class="form-control hb-input"
                           value="<?= htmlspecialchars((string)($old['admin_name'] ?? 'HB Fitness Admin'), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="admin_email" class="hb-label"><?= tr('Administrator Email') ?></label>
                    <input type="email" id="admin_email" name="admin_email" class="form-control hb-input"
                           value="<?= htmlspecialchars((string)($old['admin_email'] ?? 'admin@hbfitess.local'), ENT_QUOTES, 'UTF-8') ?>" required>
                </div>

                <div class="mb-3">
                    <label for="setup_password" class="hb-label"><?= tr('Password (min 8 chars, letters + digits)') ?></label>
                    <input type="password" id="setup_password" name="setup_password" class="form-control hb-input"
                           autocomplete="new-password" required>
                </div>

                <div class="mb-3">
                    <label for="setup_password_confirm" class="hb-label"><?= tr('Confirm Password') ?></label>
                    <input type="password" id="setup_password_confirm" name="setup_password_confirm" class="form-control hb-input"
                           autocomplete="new-password" required>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="seed_sample_users" name="seed_sample_users" value="1" checked>
                    <label class="form-check-label small text-silver" for="seed_sample_users">
                        <?= tr('Also create sample') ?> <strong><?= tr('Coach') ?></strong> (<code><?= tr('coach@hbfitess.local') ?></code>) <?= tr('and') ?> <strong><?= tr('User') ?></strong> (<code><?= tr('user@hbfitess.local') ?></code>) <?= tr('accounts with the same password') ?>
                    </label>
                </div>

                <button type="submit" class="btn btn-hb-primary w-100 py-2">
                    <i class="fa-solid fa-shield-halved me-2"></i><?= tr('Create Hashed Local Accounts') ?>
                </button>
            </form>
        <?php else: ?>
            <form method="POST" action="index.php?action=login" data-validate="true" data-form-type="login" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!empty($returnUrl ?? null)): ?>
                    <input type="hidden" name="return_url" value="<?= htmlspecialchars((string)$returnUrl, ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label for="email" class="hb-label"><?= tr('Email Address') ?></label>
                    <input type="email" id="email" name="email" class="form-control hb-input"
                           placeholder="you@hbfitess.local" autocomplete="email"
                           value="<?= htmlspecialchars((string)($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" required>
                    <div class="field-error"></div>
                </div>

                <div class="mb-4">
                    <label for="password" class="hb-label"><?= tr('Password') ?></label>
                    <div class="input-group">
                        <input type="password" id="password" name="password" class="form-control hb-input"
                               placeholder="<?= htmlspecialchars(tr('Enter your password'), ENT_QUOTES, 'UTF-8') ?>" autocomplete="current-password" required>
                        <button type="button" class="btn btn-hb-dark" data-toggle-password="password" aria-label="<?= htmlspecialchars(tr('Toggle password'), ENT_QUOTES, 'UTF-8') ?>">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                    <div class="field-error"></div>
                </div>

                <button type="submit" class="btn btn-hb-primary w-100 py-2">
                    <i class="fa-solid fa-right-to-bracket me-2"></i><?= tr('Log In') ?>
                </button>
            </form>

                <div class="text-center my-3 small text-silver"><?= tr('or') ?></div>
                <button type="button" class="btn btn-hb-outline w-100 py-2" data-passkey-login
                        data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid fa-fingerprint me-2"></i><?= tr('Sign in with a passkey') ?>
                </button>
                <div class="small mt-2 text-center" role="status" aria-live="polite" data-passkey-status></div>

            <div class="text-center mt-3 small">
                <a href="index.php?action=forgot_password"><?= tr('Forgot password?') ?></a>
            </div>

            <?php if ($needsSetup): ?>
                <div class="mt-3 p-3 rounded-3 small hb-surface-dark-accent">
                    <strong class="text-coral"><i class="fa-solid fa-screwdriver-wrench me-1"></i><?= tr('No admin account yet?') ?></strong>
                    <a href="index.php?action=setup" class="text-white text-decoration-underline ms-1"><?= tr('Run local setup') ?></a>
                </div>
            <?php endif; ?>

            <div class="text-center mt-4 small text-silver">
                <?= tr("Don't have an account yet?") ?> <a href="index.php?action=register" class="fw-bold"><?= tr('Register here') ?></a>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
$title   = ($isSetup ? tr('Local Setup') : tr('Log In')) . ' — HB FITNESS';
require __DIR__ . '/../../layout.php';
