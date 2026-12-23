<?php
$assistantWidgetUser = $currentUser ?? null;
if (is_object($assistantWidgetUser) && method_exists($assistantWidgetUser, 'getId') && $assistantWidgetUser->getId() > 0):
    $assistantWidgetEscape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    $assistantWidgetCsrf = '';
    if (isset($authController) && $authController instanceof AuthController) {
        $assistantWidgetCsrf = $authController->getCsrfToken();
    } elseif (!empty($csrfToken) && is_string($csrfToken)) {
        $assistantWidgetCsrf = $csrfToken;
    } elseif (function_exists('hb_csrf_token') && hb_csrf_token() !== '') {
        $assistantWidgetCsrf = hb_csrf_token();
    }

    // E05 — Deterministic context-aware suggested questions covering all 6 student modules (EN & AR via tr())
    $assistantRouteAction = strtolower(trim((string)($_GET['action'] ?? '')));
    $assistantRoutePage   = strtolower(trim((string)($_GET['page'] ?? '')));
    $assistantActiveMod   = 'general';
    if (str_contains($assistantRouteAction, 'article') || str_contains($assistantRouteAction, 'blog') || str_contains($assistantRouteAction, 'comment')) {
        $assistantActiveMod = 'blog';
    } elseif (str_contains($assistantRouteAction, 'recipe')) {
        $assistantActiveMod = 'nutrition';
    } elseif (str_contains($assistantRouteAction, 'workout')) {
        $assistantActiveMod = 'workout';
    } elseif ($assistantRoutePage === 'store' || str_contains($assistantRouteAction, 'store') || str_contains($assistantRouteAction, 'market')) {
        $assistantActiveMod = 'marketplace';
    } elseif (str_contains($assistantRouteAction, 'session') || str_contains($assistantRouteAction, 'booking')) {
        $assistantActiveMod = 'coaching';
    } elseif (str_contains($assistantRouteAction, 'event') || str_contains($assistantRouteAction, 'sponsor')) {
        $assistantActiveMod = 'events';
    }

    $assistantModuleSuggestions = [
        'workout' => [
            'label'  => tr('Beginner workout plan'),
            'prompt' => tr('Recommend a beginner-friendly workout plan available on HB FITNESS.'),
        ],
        'nutrition' => [
            'label'  => tr('High-protein recipes'),
            'prompt' => tr('Suggest healthy high-protein recipes available on HB FITNESS.'),
        ],
        'coaching' => [
            'label'  => tr('Book coaching session'),
            'prompt' => tr('How can I book or reschedule a coaching session on HB FITNESS?'),
        ],
        'events' => [
            'label'  => tr('Upcoming events'),
            'prompt' => tr('What community fitness events and sponsors can I explore on HB FITNESS?'),
        ],
        'marketplace' => [
            'label'  => tr('Second-hand gear'),
            'prompt' => tr('How can I find second-hand sports equipment on the HB FITNESS Marketplace?'),
        ],
        'blog' => [
            'label'  => tr('Fitness blog guides'),
            'prompt' => tr('What helpful fitness and wellness articles can I read on the HB FITNESS Blog?'),
        ],
    ];

    // Order suggestions so the current page's module appears first while keeping all 6 modules accessible
    $assistantOrderedSuggestions = [];
    if ($assistantActiveMod !== 'general' && isset($assistantModuleSuggestions[$assistantActiveMod])) {
        $assistantOrderedSuggestions[$assistantActiveMod] = $assistantModuleSuggestions[$assistantActiveMod];
    }
    foreach ($assistantModuleSuggestions as $modKey => $modItem) {
        if (!isset($assistantOrderedSuggestions[$modKey])) {
            $assistantOrderedSuggestions[$modKey] = $modItem;
        }
    }
?>
    <div class="hb-assistant-widget" data-fitness-assistant
         data-csrf-token="<?= $assistantWidgetEscape($assistantWidgetCsrf) ?>"
         data-user-id="<?= (int)$assistantWidgetUser->getId() ?>"
         data-active-module="<?= $assistantWidgetEscape($assistantActiveMod) ?>"
         data-label-you="<?= $assistantWidgetEscape(tr('You')) ?>"
         data-label-assistant="<?= $assistantWidgetEscape(tr('HB Fitness Assistant')) ?>"
         data-label-thinking="<?= $assistantWidgetEscape(tr('Generating...')) ?>"
         data-label-send="<?= $assistantWidgetEscape(tr('Send')) ?>"
         data-label-stop="<?= $assistantWidgetEscape(tr('Stop Generating')) ?>"
         data-label-retry="<?= $assistantWidgetEscape(tr('Retry')) ?>"
         data-label-stopped="<?= $assistantWidgetEscape(tr('Generation stopped by user.')) ?>"
         data-label-interrupted="<?= $assistantWidgetEscape(tr('Response interrupted before completion.')) ?>"
         data-label-network-error="<?= $assistantWidgetEscape(tr('A connection error occurred. Please try again.')) ?>"
         data-label-status-checking="<?= $assistantWidgetEscape(tr('Checking availability...')) ?>"
         data-label-status-available="<?= $assistantWidgetEscape(tr('Local AI available')) ?>"
         data-label-status-warming="<?= $assistantWidgetEscape(tr('Model warming up...')) ?>"
         data-label-status-generating="<?= $assistantWidgetEscape(tr('Generating response...')) ?>"
         data-label-status-fallback="<?= $assistantWidgetEscape(tr('Local Catalog Fallback')) ?>"
         data-label-status-unavailable="<?= $assistantWidgetEscape(tr('Temporarily unavailable')) ?>"
         data-chat-url="index.php?action=fitness_assistant_chat"
         data-stream-url="index.php?action=fitness_assistant_stream"
         data-history-url="index.php?action=fitness_assistant_history"
         data-status-url="index.php?action=fitness_assistant_status"
         data-warmup-url="index.php?action=fitness_assistant_warmup">
        <section class="hb-assistant-panel hb-card" id="hb-assistant-panel" data-assistant-panel role="dialog"
                 aria-labelledby="hb-assistant-title" aria-hidden="true" hidden>
            <header class="hb-assistant-chat-header">
                <div class="hb-assistant-header-title">
                    <strong id="hb-assistant-title"><?= tr('HB Fitness Assistant') ?></strong>
                    <span class="hb-assistant-status" data-assistant-status role="status" aria-live="polite">
                        <i class="fa-solid fa-circle-notch fa-spin hb-assistant-status-icon is-checking" data-assistant-status-icon aria-hidden="true"></i>
                        <span data-assistant-status-text><?= tr('Checking availability...') ?></span>
                    </span>
                </div>
                <div class="hb-assistant-header-actions">
                    <button type="button" class="hb-assistant-clear" data-assistant-new title="<?= $assistantWidgetEscape(tr('New Conversation')) ?>">
                        <i class="fa-solid fa-plus me-1" aria-hidden="true"></i><?= tr('New') ?>
                    </button>
                    <button type="button" class="hb-assistant-clear" data-assistant-clear title="<?= $assistantWidgetEscape(tr('Clear Conversation')) ?>">
                        <i class="fa-solid fa-trash-can me-1" aria-hidden="true"></i><?= tr('Clear') ?>
                    </button>
                    <button type="button" class="hb-assistant-close" data-assistant-close aria-label="<?= $assistantWidgetEscape(tr('Close chat')) ?>">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
            </header>

            <div class="hb-assistant-messages" data-assistant-messages role="log" aria-live="polite" aria-relevant="additions">
                <article class="hb-assistant-message hb-assistant-message-bot" data-assistant-welcome>
                    <span class="hb-assistant-message-icon" aria-hidden="true"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                    <div class="hb-assistant-message-body">
                        <strong><?= tr('HB Fitness Assistant') ?></strong>
                        <p><?= tr('Hi! Tell me what you are working toward, and I can help you plan a practical next step.') ?></p>
                    </div>
                </article>
                <div class="hb-assistant-suggestions" data-assistant-suggestions aria-label="<?= $assistantWidgetEscape(tr('Suggested questions')) ?>">
                    <?php foreach ($assistantOrderedSuggestions as $modKey => $modItem): ?>
                        <button type="button"
                                class="hb-assistant-suggestion-btn<?= $modKey === $assistantActiveMod ? ' is-context' : '' ?>"
                                data-assistant-prompt="<?= $assistantWidgetEscape($modItem['prompt']) ?>">
                            <?= $assistantWidgetEscape($modItem['label']) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <p class="hb-assistant-error" data-assistant-error role="alert" hidden></p>
            <form class="hb-assistant-composer" data-assistant-form>
                <label class="visually-hidden" for="assistant-widget-message"><?= tr('Your message') ?></label>
                <textarea id="assistant-widget-message" name="message" rows="2" maxlength="2000"
                          placeholder="<?= $assistantWidgetEscape(tr('Ask about training, recovery, or nutrition...')) ?>"
                          data-assistant-input required></textarea>
                <div class="hb-assistant-composer-actions">
                    <button type="button" class="btn btn-hb-outline btn-sm hb-assistant-stop" data-assistant-stop hidden
                            aria-label="<?= $assistantWidgetEscape(tr('Stop Generating')) ?>">
                        <i class="fa-solid fa-square me-1" aria-hidden="true"></i><span><?= tr('Stop Generating') ?></span>
                    </button>
                    <button type="submit" class="btn btn-hb-primary" data-assistant-send aria-label="<?= $assistantWidgetEscape(tr('Send')) ?>">
                        <span><?= tr('Send') ?></span><i class="fa-solid fa-paper-plane ms-1" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
            <p class="hb-assistant-privacy mb-0"><?= tr('Runs locally using Ollama or the HB FITNESS catalog fallback. Avoid sharing sensitive health or personal information.') ?></p>
        </section>

        <button type="button" class="hb-assistant-launcher" data-assistant-toggle
                data-tour-target="assistant-bubble" aria-controls="hb-assistant-panel"
                aria-expanded="false" aria-label="<?= $assistantWidgetEscape(tr('Open AI Fitness Assistant')) ?>">
            <i class="fa-solid fa-message" aria-hidden="true"></i>
            <span><?= tr('AI Fitness Assistant') ?></span>
        </button>
    </div>
<?php endif; ?>
