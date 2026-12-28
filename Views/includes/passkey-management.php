<?php
$passkeys = $passkeys ?? [];
$passkeysAvailable = $passkeysAvailable ?? true;
?>
<section class="mt-4 pt-4 hb-border-t"
         data-passkey-management data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <div class="eyebrow mb-1"><?= tr('Windows Hello and Passkeys') ?></div>
    <h2 class="h4 mb-2"><?= tr('Passkey sign-in') ?></h2>
    <?php if (!$passkeysAvailable): ?>
        <p class="small text-silver mb-0">
            <i class="fa-solid fa-circle-info text-coral me-1"></i>
            <?= tr('Passkey enrollment requires a secure HTTPS or localhost origin, the WebAuthn Composer package, and the passkey_credentials table. Standard password authentication remains fully active.') ?>
        </p>
    </section>
    <?php return; endif; ?>
    <p class="small text-silver mb-3"><?= tr('Add a passkey on this device to sign in without entering your password. Your password remains available.') ?></p>

    <?php if (!empty($passkeys)): ?>
        <div class="list-group mb-3">
            <?php foreach ($passkeys as $passkey): ?>
                <div class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 hb-surface-input-dark">
                    <div>
                        <strong><?= htmlspecialchars((string)$passkey['device_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <div class="small text-silver">
                            <?= tr('Added') ?> <?= htmlspecialchars((string)$passkey['created_at'], ENT_QUOTES, 'UTF-8') ?>
                            <?php if (!empty($passkey['last_used_at'])): ?>
                                · <?= tr('Last used') ?> <?= htmlspecialchars((string)$passkey['last_used_at'], ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <button type="button" class="btn btn-hb-outline btn-sm"
                            data-passkey-delete="<?= (int)$passkey['id'] ?>">
                        <i class="fa-solid fa-trash me-1"></i><?= tr('Remove') ?>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="small text-silver mb-3"><?= tr('No passkeys have been added to this account.') ?></p>
    <?php endif; ?>

    <form data-passkey-register class="row g-2 align-items-end">
        <div class="col-md-5">
            <label for="passkey_device_name" class="hb-label"><?= tr('Device name') ?></label>
            <input id="passkey_device_name" name="device_name" class="form-control hb-input"
                   maxlength="80" autocomplete="off" placeholder="<?= htmlspecialchars(tr('e.g. Windows laptop'), ENT_QUOTES, 'UTF-8') ?>" required>
        </div>
        <div class="col-md-5">
            <label for="passkey_current_password" class="hb-label"><?= tr('Confirm your current password') ?></label>
            <input id="passkey_current_password" name="current_password" type="password"
                   class="form-control hb-input" autocomplete="current-password" required>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-hb-primary w-100">
                <i class="fa-solid fa-fingerprint me-1"></i><?= tr('Add passkey') ?>
            </button>
        </div>
    </form>
    <div class="small mt-2" role="status" aria-live="polite" data-passkey-status></div>
</section>
