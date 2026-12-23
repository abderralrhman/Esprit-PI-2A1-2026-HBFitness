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
    const stopButton = root.querySelector('[data-assistant-stop]');
    const messages = root.querySelector('[data-assistant-messages]');
    const error = root.querySelector('[data-assistant-error]');
    const newButton = root.querySelector('[data-assistant-new]');
    const clearButton = root.querySelector('[data-assistant-clear]');
    const statusIcon = root.querySelector('[data-assistant-status-icon]');
    const statusText = root.querySelector('[data-assistant-status-text]');

    const initialMessages = Array.from(messages.childNodes, (node) => node.cloneNode(true));
    let history = [];
    let isGenerating = false;
    let activeAbortController = null;
    let historyLoaded = false;
    let lastKnownStatus = 'checking';
    let lastStatusFetchTs = 0;

    function setStatus(state) {
        lastKnownStatus = state;
        if (!statusIcon || !statusText) return;
        const map = {
            checking:    { cls: 'fa-solid fa-circle-notch fa-spin hb-assistant-status-icon is-checking', text: root.dataset.labelStatusChecking },
            available:   { cls: 'fa-solid fa-circle-check hb-assistant-status-icon is-available',        text: root.dataset.labelStatusAvailable },
            warming:     { cls: 'fa-solid fa-fire-flame-curved fa-beat-fade hb-assistant-status-icon is-warming', text: root.dataset.labelStatusWarming },
            generating:  { cls: 'fa-solid fa-bolt fa-fade hb-assistant-status-icon is-generating',       text: root.dataset.labelStatusGenerating },
            fallback:    { cls: 'fa-solid fa-book-open hb-assistant-status-icon is-fallback',            text: root.dataset.labelStatusFallback },
            unavailable: { cls: 'fa-solid fa-triangle-exclamation hb-assistant-status-icon is-off',      text: root.dataset.labelStatusUnavailable },
        };
        const cfg = map[state] || map.fallback;
        statusIcon.className = cfg.cls;
        statusText.textContent = cfg.text || state;
    }

    function appendSuggestions(container, items) {
        if (!Array.isArray(items) || items.length === 0) return;
        const list = document.createElement('div');
        list.className = 'mt-2 d-flex flex-column gap-1';
        items.forEach((item) => {
            if (item && typeof item.url === 'string' && item.url.startsWith('index.php?')) {
                const link = document.createElement('a');
                link.href = item.url;
                link.className = 'small text-coral text-decoration-underline';
                link.textContent = '→ ' + String(item.title || item.url);
                list.appendChild(link);
            }
        });
        if (list.childElementCount > 0) container.appendChild(list);
    }

    function addMessage(role, content, meta) {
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

        if (meta && role === 'assistant') {
            appendAttributionAndLinks(body, meta);
        }

        article.append(icon, body);
        messages.append(article);
        messages.scrollTop = messages.scrollHeight;
        return { article, body, paragraph };
    }

    function appendAttributionAndLinks(msgBody, meta) {
        const badge = document.createElement('div');
        badge.className = 'small text-silver mt-1 hb-assistant-attribution';
        if (meta.mode === 'ai') {
            badge.textContent = meta.model ? `Local AI · ${String(meta.model)}` : (root.dataset.labelStatusAvailable || 'Local AI');
        } else if (meta.mode === 'fallback') {
            badge.textContent = root.dataset.labelStatusFallback || 'Local Catalog Fallback';
        } else if (meta.mode === 'stopped') {
            badge.textContent = root.dataset.labelStopped || 'Generation stopped by user.';
        } else if (meta.mode === 'interrupted') {
            badge.textContent = meta.note || root.dataset.labelInterrupted || 'Response interrupted before completion.';
        }
        if (badge.textContent) {
            msgBody.appendChild(badge);
        }
        if (Array.isArray(meta.suggestions) && meta.suggestions.length > 0) {
            appendSuggestions(msgBody, meta.suggestions);
        }
        if (meta.retryPrompt) {
            const retryBtn = document.createElement('button');
            retryBtn.type = 'button';
            retryBtn.className = 'btn btn-hb-outline btn-sm mt-2 hb-assistant-retry';
            retryBtn.textContent = root.dataset.labelRetry || 'Retry';
            retryBtn.addEventListener('click', () => {
                if (!isGenerating) {
                    sendMessage(meta.retryPrompt);
                }
            });
            msgBody.appendChild(retryBtn);
        }
    }

    async function refreshAvailability(triggerWarmupIfCold) {
        const now = Date.now();
        if (!triggerWarmupIfCold && now - lastStatusFetchTs < 6000) return;
        lastStatusFetchTs = now;
        if (!isGenerating) setStatus('checking');

        try {
            const resp = await fetch(root.dataset.statusUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
            });
            if (!resp.ok) {
                if (!isGenerating) setStatus('fallback');
                return;
            }
            const data = await resp.json();
            if (!isGenerating) {
                setStatus(data.status || 'fallback');
            }

            // E03: Trigger one bounded non-blocking warm-up when Ollama is reachable & model installed but unloaded
            if (
                triggerWarmupIfCold &&
                data.reachable &&
                data.model_installed &&
                !data.model_loaded &&
                !data.warming
            ) {
                const warmKey = `hb_ai_warmed_${root.dataset.userId || '0'}`;
                const lastWarm = Number(sessionStorage.getItem(warmKey) || '0');
                if (now - lastWarm > 480000) { // at most once every 8 minutes per browser tab
                    sessionStorage.setItem(warmKey, String(now));
                    triggerWarmup();
                }
            }
        } catch {
            if (!isGenerating) setStatus('fallback');
        }
    }

    async function triggerWarmup() {
        if (!isGenerating) setStatus('warming');
        try {
            const resp = await fetch(root.dataset.warmupUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ csrf_token: root.dataset.csrfToken }),
            });
            if (resp.ok) {
                const data = await resp.json();
                if (!isGenerating) setStatus(data.status || 'available');
            } else if (!isGenerating) {
                setStatus('fallback');
            }
        } catch {
            if (!isGenerating) setStatus('fallback');
        }
    }

    async function loadSessionHistory() {
        if (historyLoaded) return;
        historyLoaded = true;
        try {
            const resp = await fetch(root.dataset.historyUrl, {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
            });
            if (!resp.ok) return;
            const data = await resp.json();
            if (Array.isArray(data.history) && data.history.length > 0) {
                history = data.history.slice(-16);
                root.querySelector('[data-assistant-suggestions]')?.remove();
                history.forEach((turn) => {
                    if (turn && (turn.role === 'user' || turn.role === 'assistant') && turn.content) {
                        addMessage(turn.role, String(turn.content), turn.role === 'assistant' ? {
                            mode: turn.mode || 'ai',
                            suggestions: Array.isArray(turn.suggestions) ? turn.suggestions : [],
                        } : null);
                    }
                });
            }
        } catch {
            // Non-fatal: fresh conversation UI remains ready
        }
    }

    async function resetConversation(op) {
        if (activeAbortController) {
            activeAbortController.abort();
            activeAbortController = null;
        }
        history = [];
        messages.replaceChildren(...initialMessages.map((node) => node.cloneNode(true)));
        error.hidden = true;
        error.textContent = '';
        input.value = '';
        try {
            await fetch(root.dataset.historyUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ csrf_token: root.dataset.csrfToken, op }),
            });
        } catch {
            // UI already reset cleanly
        }
        input.focus();
    }

    function openPanel() {
        panel.hidden = false;
        panel.setAttribute('aria-hidden', 'false');
        launcher.setAttribute('aria-expanded', 'true');
        loadSessionHistory();
        refreshAvailability(true);
        input.focus();
    }

    function closePanel() {
        panel.hidden = true;
        panel.setAttribute('aria-hidden', 'true');
        launcher.setAttribute('aria-expanded', 'false');
        launcher.focus();
    }

    async function sendMessage(value) {
        const message = value.trim();
        if (!message || isGenerating) return;

        error.hidden = true;
        error.textContent = '';
        root.querySelector('[data-assistant-suggestions]')?.remove();

        addMessage('user', message);
        input.value = '';
        isGenerating = true;
        sendButton.disabled = true;
        sendLabel.textContent = root.dataset.labelThinking;
        if (stopButton) stopButton.hidden = false;
        const prevStatus = lastKnownStatus;
        setStatus('generating');

        const botNode = addMessage('assistant', '');
        botNode.paragraph.textContent = '…';
        let receivedAnyDelta = false;
        let accumulatedText = '';
        let metaSuggestions = [];
        let finalized = false;

        activeAbortController = new AbortController();

        try {
            const response = await fetch(root.dataset.streamUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'text/event-stream, application/json' },
                signal: activeAbortController.signal,
                body: JSON.stringify({
                    csrf_token: root.dataset.csrfToken,
                    message,
                }),
            });

            const contentType = (response.headers.get('Content-Type') || '').toLowerCase();

            // Handle non-200 JSON errors (CSRF, rate limit, validation, auth)
            if (!response.ok || contentType.includes('application/json')) {
                const jsonErr = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw new Error(jsonErr.error || root.dataset.labelNetworkError);
                }
                // Compatible JSON response fallback
                botNode.paragraph.textContent = String(jsonErr.answer || '');
                appendAttributionAndLinks(botNode.body, {
                    mode: jsonErr.mode || 'fallback',
                    model: jsonErr.model,
                    suggestions: jsonErr.suggestions || [],
                });
                history.push({ role: 'user', content: message }, { role: 'assistant', content: String(jsonErr.answer || '') });
                history = history.slice(-16);
                setStatus(jsonErr.mode === 'ai' ? 'available' : 'fallback');
                finalized = true;
                return;
            }

            if (!response.body || typeof response.body.getReader !== 'function') {
                throw new Error(root.dataset.labelNetworkError);
            }

            const reader = response.body.getReader();
            const decoder = new TextDecoder('utf-8');
            let sseBuffer = '';

            const processSseBlock = (block) => {
                let eventName = 'message';
                const dataLines = [];
                block.split(/\r?\n/).forEach((line) => {
                    if (line.startsWith('event:')) {
                        eventName = line.slice(6).trim();
                    } else if (line.startsWith('data:')) {
                        dataLines.push(line.slice(5).trim());
                    }
                });
                if (dataLines.length === 0) return;
                let parsed = null;
                try {
                    parsed = JSON.parse(dataLines.join('\n'));
                } catch {
                    return;
                }

                if (eventName === 'meta') {
                    if (Array.isArray(parsed.suggestions)) {
                        metaSuggestions = parsed.suggestions;
                    }
                } else if (eventName === 'delta') {
                    const chunk = typeof parsed.delta === 'string' ? parsed.delta : '';
                    if (chunk !== '') {
                        if (!receivedAnyDelta) {
                            botNode.paragraph.textContent = '';
                            receivedAnyDelta = true;
                        }
                        accumulatedText += chunk;
                        // Strictly textContent — never innerHTML
                        botNode.paragraph.textContent = accumulatedText;
                        messages.scrollTop = messages.scrollHeight;
                    }
                } else if (eventName === 'done') {
                    if (!receivedAnyDelta) {
                        botNode.paragraph.textContent = accumulatedText;
                    }
                    appendAttributionAndLinks(botNode.body, {
                        mode: 'ai',
                        model: parsed.model || 'local',
                        suggestions: Array.isArray(parsed.suggestions) ? parsed.suggestions : metaSuggestions,
                    });
                    history.push({ role: 'user', content: message }, { role: 'assistant', content: accumulatedText });
                    history = history.slice(-16);
                    setStatus('available');
                    finalized = true;
                } else if (eventName === 'fallback') {
                    // Only fires when provider failed BEFORE any delta was sent
                    const fbText = String(parsed.answer || '');
                    botNode.paragraph.textContent = fbText;
                    appendAttributionAndLinks(botNode.body, {
                        mode: 'fallback',
                        suggestions: Array.isArray(parsed.suggestions) ? parsed.suggestions : metaSuggestions,
                    });
                    history.push({ role: 'user', content: message }, { role: 'assistant', content: fbText });
                    history = history.slice(-16);
                    setStatus('fallback');
                    finalized = true;
                } else if (eventName === 'interrupted') {
                    // Failed AFTER partial content -> keep partial text, mark interrupted, offer Retry (never concatenate fallback)
                    appendAttributionAndLinks(botNode.body, {
                        mode: 'interrupted',
                        note: String(parsed.error || root.dataset.labelInterrupted),
                        suggestions: Array.isArray(parsed.suggestions) ? parsed.suggestions : metaSuggestions,
                        retryPrompt: message,
                    });
                    setStatus('fallback');
                    finalized = true;
                }
            };

            while (true) {
                const { value: bytes, done } = await reader.read();
                if (bytes) {
                    sseBuffer += decoder.decode(bytes, { stream: true });
                    let sepIndex;
                    while ((sepIndex = sseBuffer.indexOf('\n\n')) !== -1) {
                        const rawBlock = sseBuffer.slice(0, sepIndex).trim();
                        sseBuffer = sseBuffer.slice(sepIndex + 2);
                        if (rawBlock !== '') processSseBlock(rawBlock);
                    }
                }
                if (done) {
                    sseBuffer += decoder.decode();
                    const tail = sseBuffer.trim();
                    if (tail !== '') processSseBlock(tail);
                    break;
                }
            }

            if (!finalized) {
                if (receivedAnyDelta) {
                    appendAttributionAndLinks(botNode.body, {
                        mode: 'interrupted',
                        note: root.dataset.labelInterrupted,
                        suggestions: metaSuggestions,
                        retryPrompt: message,
                    });
                } else {
                    botNode.article.remove();
                    error.textContent = root.dataset.labelNetworkError;
                    error.hidden = false;
                }
                setStatus(prevStatus === 'generating' ? 'fallback' : prevStatus);
            }
        } catch (requestError) {
            if (requestError && requestError.name === 'AbortError') {
                if (receivedAnyDelta) {
                    appendAttributionAndLinks(botNode.body, {
                        mode: 'stopped',
                        suggestions: metaSuggestions,
                        retryPrompt: message,
                    });
                } else {
                    botNode.paragraph.remove();
                    appendAttributionAndLinks(botNode.body, { mode: 'stopped', retryPrompt: message });
                }
                setStatus(prevStatus === 'generating' ? 'available' : prevStatus);
            } else {
                if (receivedAnyDelta) {
                    appendAttributionAndLinks(botNode.body, {
                        mode: 'interrupted',
                        note: (requestError && requestError.message) || root.dataset.labelInterrupted,
                        suggestions: metaSuggestions,
                        retryPrompt: message,
                    });
                } else {
                    botNode.article.remove();
                    error.textContent = (requestError && requestError.message) || root.dataset.labelNetworkError;
                    error.hidden = false;
                }
                setStatus('fallback');
            }
        } finally {
            isGenerating = false;
            activeAbortController = null;
            sendButton.disabled = false;
            sendLabel.textContent = root.dataset.labelSend;
            if (stopButton) stopButton.hidden = true;
            messages.scrollTop = messages.scrollHeight;
            if (!panel.hidden) input.focus();
        }
    }

    launcher.addEventListener('click', () => {
        if (panel.hidden) openPanel();
        else closePanel();
    });
    closeButton.addEventListener('click', closePanel);

    if (newButton) {
        newButton.addEventListener('click', () => resetConversation('new'));
    }
    if (clearButton) {
        clearButton.addEventListener('click', () => resetConversation('clear'));
    }
    if (stopButton) {
        stopButton.addEventListener('click', () => {
            if (activeAbortController) {
                activeAbortController.abort();
            }
        });
    }

    messages.addEventListener('click', (event) => {
        const promptButton = event.target.closest('[data-assistant-prompt]');
        if (promptButton && !isGenerating) {
            sendMessage(promptButton.dataset.assistantPrompt || '');
        }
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
