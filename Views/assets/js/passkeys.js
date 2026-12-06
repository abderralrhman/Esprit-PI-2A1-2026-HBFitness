document.addEventListener('DOMContentLoaded', () => {
    const loginButton = document.querySelector('[data-passkey-login]');
    if (loginButton) {
        loginButton.addEventListener('click', () => signInWithPasskey(loginButton));
    }

    document.querySelectorAll('[data-passkey-management]').forEach((manager) => {
        const registrationForm = manager.querySelector('[data-passkey-register]');
        registrationForm?.addEventListener('submit', (event) => {
            event.preventDefault();
            registerPasskey(manager, registrationForm, registrationForm.querySelector('button[type="submit"]'));
        });

        manager.querySelectorAll('[data-passkey-delete]').forEach((button) => {
            button.addEventListener('click', () => removePasskey(manager, button));
        });

        const onboardingButton = manager.querySelector('[data-passkey-enroll]');
        onboardingButton?.addEventListener('click', () => registerPasskey(manager, null, onboardingButton));

        const cancelButton = manager.querySelector('[data-passkey-cancel]');
        cancelButton?.addEventListener('click', () => cancelPasskeyOnboarding(manager, cancelButton));
    });

    const onboardingPrompt = document.querySelector('[data-passkey-onboarding]');
    if (onboardingPrompt && window.bootstrap?.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(onboardingPrompt).show();
    }
});

async function signInWithPasskey(button) {
    const status = document.querySelector('[data-passkey-status]');
    button.disabled = true;
    try {
        assertPasskeySupport();
        const options = await passkeyRequest('passkey_login_options', {
            csrf_token: button.dataset.csrfToken
        });
        const credential = await navigator.credentials.get({
            publicKey: decodeRequestOptions(options.publicKey)
        });
        if (!credential) throw new Error('Passkey sign-in was cancelled.');

        const result = await passkeyRequest('passkey_login_verify', {
            csrf_token: button.dataset.csrfToken,
            id: credential.id,
            response: {
                clientDataJSON: encodeBuffer(credential.response.clientDataJSON),
                authenticatorData: encodeBuffer(credential.response.authenticatorData),
                signature: encodeBuffer(credential.response.signature),
                userHandle: credential.response.userHandle
                    ? encodeBuffer(credential.response.userHandle)
                    : ''
            }
        });
        window.location.assign(result.redirect);
    } catch (error) {
        showPasskeyStatus(status, error);
    } finally {
        button.disabled = false;
    }
}

async function registerPasskey(manager, form, submit) {
    const status = manager.querySelector('[data-passkey-status]');
    const formData = form ? new FormData(form) : null;
    const cancelButton = manager.querySelector('[data-passkey-cancel]');
    submit.disabled = true;
    if (cancelButton) cancelButton.disabled = true;
    try {
        assertPasskeySupport();
        const csrfToken = manager.dataset.csrfToken;
        const request = { csrf_token: csrfToken };
        if (manager.matches('[data-passkey-onboarding]')) {
            request.onboarding = true;
        } else {
            request.device_name = formData.get('device_name');
            request.current_password = formData.get('current_password');
        }
        const options = await passkeyRequest('passkey_register_options', request);
        const credential = await navigator.credentials.create({
            publicKey: decodeCreationOptions(options.publicKey)
        });
        if (!credential) throw new Error('Passkey setup was cancelled.');

        await passkeyRequest('passkey_register_verify', {
            csrf_token: csrfToken,
            id: credential.id,
            response: {
                clientDataJSON: encodeBuffer(credential.response.clientDataJSON),
                attestationObject: encodeBuffer(credential.response.attestationObject)
            }
        });
        window.location.reload();
    } catch (error) {
        showPasskeyStatus(status, error);
    } finally {
        submit.disabled = false;
        if (form) form.querySelector('[name="current_password"]').value = '';
        if (cancelButton) cancelButton.disabled = false;
    }
}

async function cancelPasskeyOnboarding(manager, button) {
    button.disabled = true;
    try {
        await passkeyRequest('passkey_onboarding_cancel', {
            csrf_token: manager.dataset.csrfToken
        });
        window.bootstrap.Modal.getOrCreateInstance(manager).hide();
    } catch (error) {
        showPasskeyStatus(manager.querySelector('[data-passkey-status]'), error);
    } finally {
        button.disabled = false;
    }
}

async function removePasskey(manager, button) {
    const password = window.prompt(translatePasskey('Enter your current password to remove this passkey.'));
    if (password === null) return;

    button.disabled = true;
    try {
        await passkeyRequest('passkey_delete', {
            csrf_token: manager.dataset.csrfToken,
            credential_id: button.dataset.passkeyDelete,
            current_password: password
        });
        window.location.reload();
    } catch (error) {
        showPasskeyStatus(manager.querySelector('[data-passkey-status]'), error);
    } finally {
        button.disabled = false;
    }
}

function assertPasskeySupport() {
    if (!window.PublicKeyCredential || !navigator.credentials) {
        throw new Error('This browser does not support passkeys.');
    }
}

function decodeCreationOptions(options) {
    const decoded = decodeRequestOptions(options);
    decoded.user.id = decodeBuffer(options.user.id);
    decoded.excludeCredentials = (options.excludeCredentials || []).map(decodeCredentialDescriptor);
    return decoded;
}

function decodeRequestOptions(options) {
    return {
        ...options,
        challenge: decodeBuffer(options.challenge),
        allowCredentials: (options.allowCredentials || []).map(decodeCredentialDescriptor)
    };
}

function decodeCredentialDescriptor(credential) {
    return { ...credential, id: decodeBuffer(credential.id) };
}

function decodeBuffer(value) {
    const normalized = value.replace(/-/g, '+').replace(/_/g, '/');
    const binary = window.atob(normalized + '='.repeat((4 - normalized.length % 4) % 4));
    return Uint8Array.from(binary, (character) => character.charCodeAt(0)).buffer;
}

function encodeBuffer(buffer) {
    const bytes = new Uint8Array(buffer);
    let binary = '';
    bytes.forEach((byte) => { binary += String.fromCharCode(byte); });
    return window.btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/g, '');
}

async function passkeyRequest(action, body) {
    const response = await fetch(`index.php?action=${encodeURIComponent(action)}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body)
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || 'Passkey request could not be completed.');
    return result;
}

function showPasskeyStatus(element, error) {
    if (element) {
        element.textContent = translatePasskey(error?.message || 'Passkey request could not be completed.');
        element.classList.add('text-danger');
    }
}

function translatePasskey(message) {
    return window.HBFitnessI18n?.[message] || message;
}
