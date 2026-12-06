document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-fitness-assistant]');
    if (!root) return;

    const panel = root.querySelector('[data-assistant-panel]');
    const launcher = root.querySelector('[data-assistant-toggle]');
    const closeButton = root.querySelector('[data-assistant-close]');
    const form = root.querySelector('[data-assistant-form]');
    const input = root.querySelector('[data-assistant-input]');
    const sendButton = root.querySelector('[data-assistant-send]');
    const sendLabel = sendButton.querySelector('span');
    const messages = root.querySelector('[data-assistant-messages]');
    const error = root.querySelector('[data-assistant-error]');
    const clearButton = root.querySelector('[data-assistant-clear]');
    const initialMessages = Array.from(messages.childNodes, (node) => node.cloneNode(true));
    let history = [];

    function openPanel() {
        panel.hidden = false;
        panel.setAttribute('aria-hidden', 'false');
        launcher.setAttribute('aria-expanded', 'true');
        input.focus();
    }

    function closePanel() {
        panel.hidden = true;
        panel.setAttribute('aria-hidden', 'true');
        launcher.setAttribute('aria-expanded', 'false');
        launcher.focus();
    }

    function addMessage(role, content) {
        const article = document.createElement('article');
        article.className = `hb-assistant-message ${role === 'user' ? 'hb-assistant-message-user' : 'hb-assistant-message-bot'}`;

        const icon = document.createElement('span');
        icon.className = 'hb-assistant-message-icon';
        icon.setAttribute('aria-hidden', 'true');
        const iconElement = document.createElement('i');
        iconElement.className = role === 'user' ? 'fa-solid fa-user' : 'fa-solid fa-wand-magic-sparkles';
        icon.append(iconElement);

        const body = document.createElement('div');
        body.className = 'hb-assistant-message-body';
        const name = document.createElement('strong');
        name.textContent = role === 'user' ? root.dataset.labelYou : root.dataset.labelAssistant;
        const paragraph = document.createElement('p');
        paragraph.textContent = content;
        body.append(name, paragraph);
        article.append(icon, body);
        messages.append(article);
        messages.scrollTop = messages.scrollHeight;
        return paragraph;
    }

    async function sendMessage(value) {
        const message = value.trim();
        if (!message || sendButton.disabled) return;
        error.hidden = true;
        error.textContent = '';
        root.querySelector('[data-assistant-suggestions]')?.remove();
        addMessage('user', message);
        history.push({ role: 'user', content: message });
        input.value = '';
        sendButton.disabled = true;
        sendLabel.textContent = root.dataset.labelThinking;
        const pending = addMessage('assistant', '…');

        try {
            const response = await fetch(root.dataset.chatUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({
                    csrf_token: root.dataset.csrfToken,
                    message,
                    history: history.slice(0, -1).slice(-10)
                })
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.error || 'The assistant could not reply. Please try again.');

            pending.textContent = result.answer;
            history.push({ role: 'assistant', content: result.answer });
            history = history.slice(-10);
        } catch (requestError) {
            pending.closest('.hb-assistant-message').remove();
            history.pop();
            error.textContent = requestError.message || root.dataset.labelNetworkError;
            error.hidden = false;
        } finally {
            sendButton.disabled = false;
            sendLabel.textContent = root.dataset.labelSend;
            if (!panel.hidden) input.focus();
        }
    }

    launcher.addEventListener('click', () => {
        if (panel.hidden) openPanel();
        else closePanel();
    });
    closeButton.addEventListener('click', closePanel);
    clearButton.addEventListener('click', () => {
        history = [];
        messages.replaceChildren(...initialMessages.map((node) => node.cloneNode(true)));
        error.hidden = true;
        error.textContent = '';
        input.value = '';
        input.focus();
    });

    messages.addEventListener('click', (event) => {
        const promptButton = event.target.closest('[data-assistant-prompt]');
        if (promptButton) sendMessage(promptButton.dataset.assistantPrompt || '');
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        sendMessage(input.value);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !panel.hidden) closePanel();
    });
});
