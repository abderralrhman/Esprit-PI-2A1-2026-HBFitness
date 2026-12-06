<?php if (!empty($_SESSION['show_passkey_setup_prompt']) && !empty($_SESSION['user_id'])): ?>
    <?php unset($_SESSION['show_passkey_setup_prompt']); ?>
    <div class="modal fade" tabindex="-1" aria-labelledby="passkeyPromptTitle" aria-hidden="true"
         data-bs-backdrop="static" data-bs-keyboard="false"
         data-passkey-onboarding data-passkey-management
         data-csrf-token="<?= htmlspecialchars((string)($_SESSION['csrf_token'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background:#141418;color:var(--hb-text);border:1px solid var(--hb-border-accent);">
                <div class="modal-header" style="border-color:var(--hb-border);">
                    <div>
                        <div class="eyebrow mb-1"><?= tr('Windows Hello and Passkeys') ?></div>
                        <h2 class="modal-title h4 mb-0" id="passkeyPromptTitle"><?= tr('Add a passkey for faster sign-in?') ?></h2>
                    </div>
                </div>
                <div class="modal-body">
                    <p class="small text-silver mb-0"><?= tr('You do not have a passkey on this account yet. Add one with Windows Hello or another device authenticator. You can keep using your password.') ?></p>
                    <div class="small mt-2" role="status" aria-live="polite" data-passkey-status></div>
                </div>
                <div class="modal-footer" style="border-color:var(--hb-border);">
                    <button type="button" class="btn btn-hb-primary" data-passkey-enroll>
                        <i class="fa-solid fa-fingerprint me-1"></i><?= tr('Add passkey') ?>
                    </button>
                    <button type="button" class="btn btn-hb-outline" data-passkey-cancel><?= tr('Cancel') ?></button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
