<?php
/**
 * Views/Backoffice/blog/createArticle.php — Enhanced Article Publisher (Admin & Coach)
 * Features: Markdown Toolbar + Live Preview + Undo/Redo, Cover Image Upload + Preview,
 * Category & Tag Selection, Interactive Blocks, Draft / Schedule / Publish Now / Save & Preview.
 * Uses layout_admin.php for Admin and layout.php for Coach.
 */
$isAdmin      = ($currentUser['role'] ?? '') === 'admin';
$title        = tr('Publish Article — HB FITNESS Blog');
$pageHeading  = tr('Publish New Article');
$returnTo     = ($returnTo ?? '') === 'profile_articles' ? 'profile_articles' : '';
$cancelAction = $returnTo === 'profile_articles'
    ? 'profile&tab=articles#hbProfileBlogActivity'
    : ($isAdmin ? 'admin_articles' : 'articles&mine=1');
$backLabel    = $returnTo === 'profile_articles' ? tr('Back to My Articles') : tr('Back to Articles');
$selectedTags = $old['tag_ids'] ?? [];
ob_start();
?>
<div class="<?= $isAdmin ? '' : 'container py-5' ?>">
    <div class="mx-auto" style="max-width: 960px;">
        <div class="mb-3">
            <a href="index.php?action=<?= $cancelAction ?>" class="btn btn-hb-outline btn-sm">
                <i class="fa-solid fa-arrow-left me-1"></i><?= $backLabel ?>
            </a>
        </div>

        <div class="hb-card">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <div>
                    <span class="text-coral small fw-bold text-uppercase" style="letter-spacing:0.1em;"><?= tr('Article Authoring') ?></span>
                    <h1 class="h3 mb-0 mt-1"><?= tr('Create Fitness Article') ?></h1>
                </div>
                <span class="hb-badge <?= $isAdmin ? 'hb-badge-admin' : 'hb-badge-coach' ?>">
                    <i class="fa-solid <?= $isAdmin ? 'fa-shield-halved' : 'fa-medal' ?>"></i>
                    <?= tr('Author:') ?> <?= htmlspecialchars($currentUser['full_name'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="hb-alert hb-alert-error mb-4" role="alert">
                    <i class="fa-solid fa-triangle-exclamation mt-1"></i>
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars(tr((string)$err), ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="index.php?action=create_article" enctype="multipart/form-data" data-validate="article" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="content_format" value="markdown">
                <?php if ($returnTo === 'profile_articles'): ?>
                    <input type="hidden" name="return_to" value="profile_articles">
                <?php endif; ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label for="article-title" class="hb-label"><?= tr('Article Title') ?> <span class="text-coral">*</span></label>
                        <input type="text" id="article-title" name="title" class="form-control hb-input"
                               placeholder="<?= htmlspecialchars(tr('e.g. Progressive Overload: Building Lean Muscle Safely'), ENT_QUOTES, 'UTF-8') ?>"
                               value="<?= htmlspecialchars((string)($old['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                               maxlength="200" required>
                    </div>
                    <div class="col-md-4">
                        <label for="article-category" class="hb-label"><?= tr('Category') ?></label>
                        <select id="article-category" name="category_id" class="form-select hb-input">
                            <option value=""><?= tr('Uncategorized') ?></option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat->getId() ?>" <?= ((string)($old['category_id'] ?? '') === (string)$cat->getId()) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat->getName(), ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Tags Selection (M:N) -->
                <?php if (!empty($tags)): ?>
                <div class="mb-3">
                    <label class="hb-label"><?= tr('Tags (Select multiple)') ?></label>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($tags as $tg): ?>
                            <label class="hb-tag-chip" style="cursor:pointer;">
                                <input type="checkbox" name="tag_ids[]" value="<?= $tg->getId() ?>"
                                       <?= in_array($tg->getId(), $selectedTags, true) ? 'checked' : '' ?>
                                       class="form-check-input mt-0">
                                <span>#<?= htmlspecialchars($tg->getName(), ENT_QUOTES, 'UTF-8') ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Cover Image Upload + Live Preview (Feature 08) -->
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="article-cover-input" class="hb-label"><?= tr('Cover Image (JPEG, PNG, WebP · Max 3 MB)') ?></label>
                        <input type="file" id="article-cover-input" name="cover_image" class="form-control hb-input" accept="image/jpeg,image/png,image/webp">
                        <img id="hb-cover-preview" src="" alt="<?= htmlspecialchars(tr('Cover preview'), ENT_QUOTES, 'UTF-8') ?>" class="img-fluid rounded-3 mt-2 d-none" style="max-height:150px;border:1px solid var(--hb-border);">
                    </div>
                    <div class="col-md-6">
                        <label for="article-cover-alt" class="hb-label"><?= tr('Cover Image Alt Text (Accessibility)') ?></label>
                        <input type="text" id="article-cover-alt" name="cover_alt" class="form-control hb-input"
                               placeholder="<?= htmlspecialchars(tr('Describe the cover image for screen readers'), ENT_QUOTES, 'UTF-8') ?>"
                               value="<?= htmlspecialchars((string)($old['cover_alt'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" maxlength="255">
                    </div>
                </div>

                <!-- Safe Markdown Toolbar + Content + Live Preview (Feature 14) -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="article-content" class="hb-label mb-0"><?= tr('Article Content (Safe Markdown)') ?> <span class="text-coral">*</span></label>
                        <span id="hb-editor-readtime" class="small text-silver">~1 <?= tr('min read') ?></span>
                    </div>
                    <div id="hb-md-toolbar" class="hb-md-toolbar" role="toolbar" aria-label="Markdown formatting">
                        <button type="button" data-md-cmd="h2" title="Heading 2">H2</button>
                        <button type="button" data-md-cmd="h3" title="Heading 3">H3</button>
                        <button type="button" data-md-cmd="bold" title="Bold"><strong>B</strong></button>
                        <button type="button" data-md-cmd="italic" title="Italic"><em>I</em></button>
                        <button type="button" data-md-cmd="ul" title="Bullet List"><i class="fa-solid fa-list-ul"></i></button>
                        <button type="button" data-md-cmd="ol" title="Numbered List"><i class="fa-solid fa-list-ol"></i></button>
                        <button type="button" data-md-cmd="quote" title="Blockquote"><i class="fa-solid fa-quote-left"></i></button>
                        <button type="button" data-md-cmd="link" title="Safe HTTPS Link"><i class="fa-solid fa-link"></i></button>
                        <button type="button" data-md-cmd="table" title="Markdown Table"><i class="fa-solid fa-table"></i></button>
                        <button type="button" data-md-cmd="undo" title="Undo"><i class="fa-solid fa-rotate-left"></i></button>
                        <button type="button" data-md-cmd="redo" title="Redo"><i class="fa-solid fa-rotate-right"></i></button>
                    </div>
                    <textarea id="article-content" name="content" rows="10"
                              class="form-control hb-textarea"
                              style="border-top-left-radius:0;border-top-right-radius:0;"
                              data-max-chars="15000" data-counter-target="article-char-counter"
                              placeholder="<?= htmlspecialchars(tr('Write your training, nutrition, or recovery guide using Markdown...'), ENT_QUOTES, 'UTF-8') ?>"
                              required><?= htmlspecialchars((string)($old['content'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                    <div class="d-flex justify-content-between mt-1">
                        <span class="small text-muted-hb"><?= tr('HTML/JS tags are automatically escaped on the server.') ?></span>
                        <span id="article-char-counter" class="hb-char-counter">0 / 15000 <?= tr('characters') ?></span>
                    </div>
                </div>

                <details class="mb-4 p-3 rounded-3" style="background:#0d0d10;border:1px solid var(--hb-border);">
                    <summary class="fw-semibold text-white" style="cursor:pointer;"><i class="fa-regular fa-eye text-coral me-2"></i><?= tr('Live Content Preview') ?></summary>
                    <div id="hb-md-live-preview" class="mt-3 text-silver small"></div>
                </details>

                <!-- Optional Structured Interactive Blocks (Feature 16) -->
                <details class="mb-4 p-3 rounded-3" style="background:#0d0d10;border:1px solid var(--hb-border);">
                    <summary class="fw-semibold text-white" style="cursor:pointer;"><i class="fa-solid fa-wand-magic-sparkles text-coral me-2"></i><?= tr('Interactive Article Blocks (Optional: Tip, Takeaways, Checklist, Quiz, CTA)') ?></summary>
                    <div class="row g-3 mt-2">
                        <div class="col-md-6">
                            <label class="hb-label"><?= tr('Expandable Tip Title') ?></label>
                            <input type="text" name="block_tip_title" class="form-control hb-input mb-2" placeholder="<?= htmlspecialchars(tr('e.g. Coach Form Cue'), ENT_QUOTES, 'UTF-8') ?>">
                            <textarea name="block_tip_body" rows="2" class="form-control hb-textarea" placeholder="<?= htmlspecialchars(tr('Tip content...'), ENT_QUOTES, 'UTF-8') ?>"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="hb-label"><?= tr('Key Takeaways (one per line)') ?></label>
                            <textarea name="block_takeaways" rows="4" class="form-control hb-textarea" placeholder="Progressive overload requires tracking&#10;Sleep 7-9 hours for recovery"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="hb-label"><?= tr('Interactive Checklist (one item per line)') ?></label>
                            <input type="text" name="block_checklist_title" class="form-control hb-input mb-2" placeholder="<?= htmlspecialchars(tr('Warm-up Checklist'), ENT_QUOTES, 'UTF-8') ?>">
                            <textarea name="block_checklist" rows="3" class="form-control hb-textarea" placeholder="5 min light cardio&#10;Dynamic hip openers"></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="hb-label"><?= tr('Quick Quiz (question + options one per line)') ?></label>
                            <input type="text" name="block_quiz_question" class="form-control hb-input mb-2" placeholder="<?= htmlspecialchars(tr('Question...'), ENT_QUOTES, 'UTF-8') ?>">
                            <textarea name="block_quiz_options" rows="2" class="form-control hb-textarea mb-2" placeholder="Option A&#10;Option B&#10;Option C"></textarea>
                            <input type="number" name="block_quiz_answer" min="0" max="4" value="0" class="form-control hb-input" placeholder="<?= htmlspecialchars(tr('Correct option index (0 = first)'), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                </details>

                <!-- Publication Controls: Schedule, Recipe ID, Featured (Admin) -->
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="article-scheduled" class="hb-label"><?= tr('Schedule Publication (Optional)') ?></label>
                        <input type="datetime-local" id="article-scheduled" name="scheduled_at" class="form-control hb-input"
                               value="<?= htmlspecialchars((string)($old['scheduled_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="col-md-4">
                        <label for="article-recipe" class="hb-label"><?= tr('Linked Recipe (Optional)') ?></label>
                        <select id="article-recipe" name="recipe_id" class="form-select hb-input">
                            <option value=""><?= tr('No linked recipe') ?></option>
                            <?php foreach (($availableRecipes ?? []) as $rec): ?>
                                <option value="<?= (int)$rec['id'] ?>" <?= (string)($old['recipe_id'] ?? '') === (string)$rec['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string)$rec['title'], ENT_QUOTES, 'UTF-8') ?> (<?= (int)$rec['calories'] ?> <?= tr('kcal') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="col-md-4 d-flex align-items-end">
                        <label class="d-flex align-items-center gap-2 text-white mb-2" style="cursor:pointer;">
                            <input type="checkbox" name="is_featured" value="1" class="form-check-input mt-0" <?= !empty($old['is_featured']) ? 'checked' : '' ?>>
                            <span><i class="fa-solid fa-star text-warning me-1"></i><?= tr('Mark as Featured') ?></span>
                        </label>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="publish_action" value="published" class="btn btn-hb-primary">
                        <i class="fa-solid fa-paper-plane me-1"></i><?= tr('Publish Now') ?>
                    </button>
                    <button type="submit" name="publish_action" value="draft" class="btn btn-hb-outline">
                        <i class="fa-regular fa-floppy-disk me-1"></i><?= tr('Save as Draft') ?>
                    </button>
                    <button type="submit" name="publish_action" value="scheduled" class="btn btn-hb-outline">
                        <i class="fa-regular fa-clock me-1"></i><?= tr('Schedule Publication') ?>
                    </button>
                    <button type="submit" name="publish_action" value="draft" onclick="this.form.insertAdjacentHTML('beforeend','<input type=hidden name=redirect_preview value=1>')" class="btn btn-hb-dark">
                        <i class="fa-regular fa-eye me-1"></i><?= tr('Save & Preview') ?>
                    </button>
                    <a href="index.php?action=<?= $cancelAction ?>" class="btn btn-hb-dark ms-auto"><?= tr('Cancel') ?></a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php
$content = (string)ob_get_clean();
require __DIR__ . ($isAdmin ? '/../../layout_admin.php' : '/../../layout.php');
