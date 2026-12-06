<?php
$assistantWidgetUser = $currentUser ?? null;
if (is_object($assistantWidgetUser) && method_exists($assistantWidgetUser, 'getId') && $assistantWidgetUser->getId() > 0):
    $assistantWidgetEscape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    $assistantWidgetConfigured = trim((string)(getenv('OPENAI_API_KEY') ?: '')) !== '' && function_exists('curl_init');
    $assistantWidgetCsrf = isset($authController) && $authController instanceof AuthController
        ? $authController->getCsrfToken()
        : '';
?>
    <div class="hb-assistant-widget" data-fitness-assistant
         data-csrf-token="<?= $assistantWidgetEscape($assistantWidgetCsrf) ?>"
         data-configured="<?= $assistantWidgetConfigured ? '1' : '0' ?>"
         data-label-you="<?= $assistantWidgetEscape(tr('You')) ?>"
         data-label-assistant="<?= $assistantWidgetEscape(tr('HB Fitness Assistant')) ?>"
         data-label-thinking="<?= $assistantWidgetEscape(tr('Thinking...')) ?>"
         data-label-send="<?= $assistantWidgetEscape(tr('Send')) ?>"
         data-label-network-error="<?= $assistantWidgetEscape(tr('A connection error occurred. Please try again.')) ?>"
         data-chat-url="index.php?action=fitness_assistant_chat">
        <section class="hb-assistant-panel hb-card" id="hb-assistant-panel" data-assistant-panel role="dialog"
                 aria-labelledby="hb-assistant-title" aria-hidden="true" hidden>
            <header class="hb-assistant-chat-header">
                <div>
                    <strong id="hb-assistant-title"><?= tr('HB Fitness Assistant') ?></strong>
                    <span><i class="hb-assistant-status-dot<?= $assistantWidgetConfigured ? '' : ' is-off' ?>"></i><?= $assistantWidgetConfigured ? tr('Ready to help') : tr('Setup required') ?></span>
                </div>
                <div class="hb-assistant-header-actions">
                    <button type="button" class="hb-assistant-clear" data-assistant-clear><?= tr('New chat') ?></button>
                    <button type="button" class="hb-assistant-close" data-assistant-close aria-label="<?= $assistantWidgetEscape(tr('Close chat')) ?>"><i class="fa-solid fa-xmark"></i></button>
                </div>
            </header>

            <?php if (!$assistantWidgetConfigured): ?>
                <div class="hb-assistant-setup" role="status">
                    <i class="fa-solid fa-plug-circle-exclamation"></i>
                    <p class="mb-0"><?= tr('Set OPENAI_API_KEY and enable PHP cURL on the server to enable chat. The key stays on the server.') ?></p>
                </div>
            <?php endif; ?>

            <div class="hb-assistant-messages" data-assistant-messages role="log" aria-live="polite" aria-relevant="additions">
                <article class="hb-assistant-message hb-assistant-message-bot">
                    <span class="hb-assistant-message-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></span>
                    <div class="hb-assistant-message-body">
                        <strong><?= tr('HB Fitness Assistant') ?></strong>
                        <p><?= tr('Hi! Tell me what you are working toward, and I can help you plan a practical next step.') ?></p>
                    </div>
                </article>
                <div class="hb-assistant-suggestions" data-assistant-suggestions>
                    <button type="button" data-assistant-prompt="<?= $assistantWidgetEscape(tr('Create a simple 3-day beginner strength plan.')) ?>"><?= tr('Build a beginner plan') ?></button>
                    <button type="button" data-assistant-prompt="<?= $assistantWidgetEscape(tr('Suggest a quick, balanced post-workout meal.')) ?>"><?= tr('Post-workout meal ideas') ?></button>
                    <button type="button" data-assistant-prompt="<?= $assistantWidgetEscape(tr('How can I make my workouts easier to stick with?')) ?>"><?= tr('Build a consistent routine') ?></button>
                </div>
            </div>

            <p class="hb-assistant-error" data-assistant-error role="alert" hidden></p>
            <form class="hb-assistant-composer" data-assistant-form>
                <label class="visually-hidden" for="assistant-widget-message"><?= tr('Your message') ?></label>
                <textarea id="assistant-widget-message" name="message" rows="2" maxlength="2000"
                          placeholder="<?= $assistantWidgetEscape(tr('Ask about training, recovery, or nutrition...')) ?>"
                          data-assistant-input required></textarea>
                <button type="submit" class="btn btn-hb-primary" data-assistant-send aria-label="<?= $assistantWidgetEscape(tr('Send')) ?>">
                    <span><?= tr('Send') ?></span><i class="fa-solid fa-paper-plane ms-1"></i>
                </button>
            </form>
            <p class="hb-assistant-privacy mb-0"><?= tr('Messages are sent to OpenAI to generate replies. Avoid sharing sensitive health or personal information.') ?></p>
        </section>

        <button type="button" class="hb-assistant-launcher" data-assistant-toggle
                data-tour-target="assistant-bubble" aria-controls="hb-assistant-panel"
                aria-expanded="false" aria-label="<?= $assistantWidgetEscape(tr('Open AI Fitness Assistant')) ?>">
            <i class="fa-solid fa-message"></i>
            <span><?= tr('AI Fitness Assistant') ?></span>
        </button>
    </div>
<?php endif; ?>
