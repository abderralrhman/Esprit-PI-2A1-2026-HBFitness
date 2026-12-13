/* ============================================================================
 * HB FITNESS — Blog Module Interactive Helpers (blog.js)
 * Pure Vanilla JS: AJAX Like/Bookmark/Comment-Like, Share, Reading Progress,
 * Markdown Toolbar + Live Preview + Undo/Redo, Cover Preview, Interactive Quiz.
 * ============================================================================ */

const hbBlogTr = (key) => (window.HBFitnessI18n && Object.prototype.hasOwnProperty.call(window.HBFitnessI18n, key))
    ? window.HBFitnessI18n[key]
    : key;

document.addEventListener('DOMContentLoaded', () => {
    initCharCounters();
    initSmoothScroll();
    initReadingProgress();
    initAjaxEngagement();
    initShareButtons();
    initReplyAndReportToggles();
    initInteractiveQuizzesAndChecklists();
    initMarkdownEditor();
    initCoverImagePreview();
    initBlogFormValidation();
    initDoubleSubmitGuard();
    initProfileBlogActivity();
});

function initCharCounters() {
    document.querySelectorAll('textarea[data-max-chars]').forEach((textarea) => {
        const max = parseInt(textarea.getAttribute('data-max-chars') || '1000', 10);
        const counterId = textarea.getAttribute('data-counter-target');
        const counter = counterId ? document.getElementById(counterId) : null;
        if (!counter) return;

        const update = () => {
            const len = textarea.value.trim().length;
            counter.textContent = `${len} / ${max} ${hbBlogTr('characters')}`;
            counter.classList.remove('near-limit', 'over-limit');
            if (len > max) counter.classList.add('over-limit');
            else if (len > max * 0.85) counter.classList.add('near-limit');
        };
        update();
        textarea.addEventListener('input', update);
    });
}

function initSmoothScroll() {
    document.querySelectorAll('[data-scroll-to]').forEach((btn) => {
        btn.addEventListener('click', (e) => {
            const sel = btn.getAttribute('data-scroll-to');
            const target = sel ? document.querySelector(sel) : null;
            if (target) {
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                const input = target.querySelector('textarea');
                if (input) setTimeout(() => input.focus(), 350);
            }
        });
    });
}

function initReadingProgress() {
    const bar = document.getElementById('hb-reading-progress');
    const reader = document.querySelector('.hb-article-reader');
    if (!bar || !reader) return;

    const onScroll = () => {
        const rect = reader.getBoundingClientRect();
        const total = Math.max(1, reader.offsetHeight - window.innerHeight * 0.5);
        const passed = Math.max(0, -rect.top);
        const pct = Math.min(100, Math.round((passed / total) * 100));
        bar.style.width = `${pct}%`;
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}

function showBlogToast(message, isError = false) {
    let toast = document.getElementById('hb-blog-toast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'hb-blog-toast';
        toast.style.cssText = 'position:fixed;bottom:1.25rem;inset-inline-end:1.25rem;z-index:1100;padding:0.75rem 1.15rem;border-radius:10px;font-size:0.88rem;font-weight:600;box-shadow:0 12px 30px rgba(0,0,0,0.45);transition:opacity 0.25s ease;';
        document.body.appendChild(toast);
    }
    toast.style.background = isError ? '#910329' : '#1A1A1D';
    toast.style.border = `1px solid ${isError ? '#E8405E' : '#10B981'}`;
    toast.style.color = '#FFFFFF';
    toast.textContent = message;
    toast.style.opacity = '1';
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => { toast.style.opacity = '0'; }, 3000);
}

function initAjaxEngagement() {
    document.querySelectorAll('[data-ajax-action]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (btn.disabled) return;
            const action = btn.getAttribute('data-ajax-action');
            const csrf = btn.getAttribute('data-csrf') || '';
            const articleId = btn.getAttribute('data-article-id');
            const commentId = btn.getAttribute('data-comment-id');

            btn.disabled = true;
            try {
                const body = new URLSearchParams();
                body.set('csrf_token', csrf);
                if (articleId) body.set('article_id', articleId);
                if (commentId) body.set('comment_id', commentId);

                const res = await fetch(`index.php?action=${encodeURIComponent(action)}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-Token': csrf
                    },
                    body: body.toString()
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    showBlogToast(data.error || hbBlogTr('Action could not be completed.'), true);
                    return;
                }
                const countEl = btn.querySelector('.hb-engage-count');
                if (countEl && typeof data.count !== 'undefined') {
                    countEl.textContent = String(data.count);
                }
                const active = Boolean(data.liked ?? data.bookmarked);
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                if (action === 'ajax_toggle_bookmark') {
                    const lbl = btn.querySelector('.hb-engage-label');
                    if (lbl) lbl.textContent = active ? hbBlogTr('Saved') : hbBlogTr('Save');
                    showBlogToast(active ? hbBlogTr('Added to Saved Articles.') : hbBlogTr('Removed from Saved Articles.'));
                }
            } catch (err) {
                showBlogToast(hbBlogTr('Network error. Please try again.'), true);
            } finally {
                btn.disabled = false;
            }
        });
    });
}

function initShareButtons() {
    document.querySelectorAll('[data-share-url]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const url = btn.getAttribute('data-share-url') || window.location.href;
            try {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    await navigator.clipboard.writeText(url);
                    showBlogToast(hbBlogTr('Article link copied to clipboard!'));
                } else {
                    window.prompt(hbBlogTr('Copy article link:'), url);
                }
            } catch {
                window.prompt(hbBlogTr('Copy article link:'), url);
            }
        });
    });
}

function initReplyAndReportToggles() {
    document.querySelectorAll('[data-toggle-panel]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.getAttribute('data-toggle-panel');
            const panel = id ? document.getElementById(id) : null;
            if (!panel) return;
            panel.classList.toggle('d-none');
            const input = panel.querySelector('textarea, select');
            if (!panel.classList.contains('d-none') && input) {
                input.focus();
            }
        });
    });
}

function initInteractiveQuizzesAndChecklists() {
    document.querySelectorAll('.hb-quiz-block').forEach((quiz) => {
        const answerIdx = parseInt(quiz.getAttribute('data-answer') || '0', 10);
        const feedback = quiz.querySelector('.hb-quiz-feedback');
        const options = quiz.querySelectorAll('.hb-quiz-option');
        options.forEach((opt, idx) => {
            opt.addEventListener('click', () => {
                options.forEach((o) => o.classList.remove('is-correct', 'is-wrong'));
                const isCorrect = idx === answerIdx;
                opt.classList.add(isCorrect ? 'is-correct' : 'is-wrong');
                if (!isCorrect && options[answerIdx]) {
                    options[answerIdx].classList.add('is-correct');
                }
                if (feedback) {
                    feedback.textContent = isCorrect
                        ? hbBlogTr('Correct! Great fitness knowledge.')
                        : hbBlogTr('Not quite — the correct answer is highlighted in green.');
                    feedback.classList.remove('d-none');
                }
            });
        });
    });

    // Interactive checklist progress indicator
    document.querySelectorAll('.hb-checklist-block').forEach((block) => {
        const boxes = block.querySelectorAll('input[type="checkbox"]');
        const badge = block.querySelector('.hb-checklist-progress');
        const refresh = () => {
            const done = Array.from(boxes).filter((b) => b.checked).length;
            if (badge) badge.textContent = `${done} / ${boxes.length} ${hbBlogTr('completed')}`;
        };
        boxes.forEach((b) => b.addEventListener('change', refresh));
        refresh();
    });
}

function initMarkdownEditor() {
    const textarea = document.getElementById('article-content');
    const toolbar = document.getElementById('hb-md-toolbar');
    if (!textarea || !toolbar) return;

    const history = [textarea.value];
    let historyIdx = 0;

    const pushHistory = () => {
        if (history[historyIdx] !== textarea.value) {
            history.splice(historyIdx + 1);
            history.push(textarea.value);
            historyIdx = history.length - 1;
        }
    };

    const previewPane = document.getElementById('hb-md-live-preview');
    const readTimeEl = document.getElementById('hb-editor-readtime');

    const escapeHtml = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const renderSafePreview = () => {
        const text = textarea.value;
        const words = text.trim() ? text.trim().split(/\s+/).length : 0;
        const mins = Math.max(1, Math.ceil(words / 200));
        if (readTimeEl) readTimeEl.textContent = `~${mins} ${hbBlogTr('min read')} · ${words} ${hbBlogTr('words')}`;

        if (!previewPane) return;
        const lines = text.replace(/\r/g, '').split('\n');
        const out = lines.map((line) => {
            const t = line.trim();
            if (!t) return '';
            let esc = escapeHtml(t)
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .replace(/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/g, '<em>$1</em>')
                .replace(/`([^`]+)`/g, '<code class="hb-md-code">$1</code>');
            if (/^###\s+/.test(t)) return `<h4>${esc.replace(/^###\s+/, '')}</h4>`;
            if (/^##\s+/.test(t))  return `<h3>${esc.replace(/^##\s+/, '')}</h3>`;
            if (/^#\s+/.test(t))   return `<h2>${esc.replace(/^#\s+/, '')}</h2>`;
            if (/^>\s+/.test(t))   return `<blockquote class="hb-md-quote">${esc.replace(/^&gt;\s+/, '')}</blockquote>`;
            if (/^[-*]\s+/.test(t)) return `<div>&bull; ${esc.replace(/^[-*]\s+/, '')}</div>`;
            return `<p class="mb-2">${esc}</p>`;
        }).join('');
        previewPane.innerHTML = out || `<p class="text-muted-hb mb-0">${escapeHtml(hbBlogTr('Live preview will appear here as you type...'))}</p>`;
    };

    const wrapSelection = (before, after, placeholder) => {
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const selected = textarea.value.substring(start, end) || placeholder;
        textarea.value = textarea.value.substring(0, start) + before + selected + after + textarea.value.substring(end);
        textarea.focus();
        textarea.selectionStart = start + before.length;
        textarea.selectionEnd = start + before.length + selected.length;
        pushHistory();
        renderSafePreview();
        textarea.dispatchEvent(new Event('input'));
    };

    toolbar.querySelectorAll('[data-md-cmd]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const cmd = btn.getAttribute('data-md-cmd');
            if (cmd === 'h2') wrapSelection('\n## ', '\n', 'Section Heading');
            else if (cmd === 'h3') wrapSelection('\n### ', '\n', 'Subheading');
            else if (cmd === 'bold') wrapSelection('**', '**', 'bold text');
            else if (cmd === 'italic') wrapSelection('*', '*', 'italic text');
            else if (cmd === 'ul') wrapSelection('\n- ', '\n- ', 'List item');
            else if (cmd === 'ol') wrapSelection('\n1. ', '\n2. ', 'First step');
            else if (cmd === 'quote') wrapSelection('\n> ', '\n', 'Key coaching insight');
            else if (cmd === 'link') wrapSelection('[', '](https://example.com)', 'link text');
            else if (cmd === 'table') wrapSelection('\n| Exercise | Sets | Reps |\n| --- | --- | --- |\n| Squat | 4 | 8 |\n', '', '');
            else if (cmd === 'undo' && historyIdx > 0) {
                historyIdx--;
                textarea.value = history[historyIdx];
                renderSafePreview();
            } else if (cmd === 'redo' && historyIdx < history.length - 1) {
                historyIdx++;
                textarea.value = history[historyIdx];
                renderSafePreview();
            }
        });
    });

    textarea.addEventListener('input', () => {
        pushHistory();
        renderSafePreview();
    });
    renderSafePreview();
}

function initCoverImagePreview() {
    const input = document.getElementById('article-cover-input');
    const preview = document.getElementById('hb-cover-preview');
    if (!input || !preview) return;

    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            showBlogToast(hbBlogTr('Please select a JPEG, PNG, or WebP image.'), true);
            input.value = '';
            return;
        }
        if (file.size > 3 * 1024 * 1024) {
            showBlogToast(hbBlogTr('Image must be smaller than 3 MB.'), true);
            input.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            if (e.target && typeof e.target.result === 'string') {
                preview.src = e.target.result;
                preview.classList.remove('d-none');
            }
        };
        reader.readAsDataURL(file);
    });
}

function initDoubleSubmitGuard() {
    document.querySelectorAll('form[method="POST"], form[method="post"]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (e.defaultPrevented) return;
            if (form.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            setTimeout(() => { form.dataset.submitting = '0'; }, 4000);
        });
    });
}

function initBlogFormValidation() {
    const ALLOWED_COVER_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    const MAX_COVER_BYTES = 3 * 1024 * 1024;
    const VALID_REPORT_REASONS = ['spam', 'harassment', 'misinformation', 'off_topic', 'inappropriate'];
    const POS_INT_RE = /^[1-9]\d*$/;
    const HEX_COLOR_RE = /^#[0-9A-Fa-f]{6}$/;
    const TITLE_LETTERS_RE = /\p{L}{2,}/u;
    const CONTENT_LETTERS_RE = /\p{L}{5,}/u;
    const COMMENT_MEANINGFUL_RE = /[\p{L}0-9]{2,}/u;

    function getOrCreateErrorEl(input) {
        if (!input || !input.parentElement) return null;
        let errEl = input.parentElement.querySelector(':scope > .field-error');
        if (!errEl && input.closest('.mb-3, .mb-2, .col-md-5, .col-md-6, .col-md-8, .col-md-4')) {
            const box = input.closest('.mb-3, .mb-2, .col-md-5, .col-md-6, .col-md-8, .col-md-4');
            errEl = box.querySelector('.field-error[data-for="' + (input.name || '') + '"]') || box.querySelector(':scope > .field-error');
        }
        if (!errEl) {
            errEl = document.createElement('div');
            errEl.className = 'field-error';
            errEl.setAttribute('role', 'alert');
            if (input.name) errEl.setAttribute('data-for', input.name);
            input.insertAdjacentElement('afterend', errEl);
        }
        return errEl;
    }

    function setFieldError(input, message) {
        if (!input) return true;
        const errEl = getOrCreateErrorEl(input);
        if (errEl) errEl.textContent = message || '';
        input.classList.toggle('is-invalid', Boolean(message));
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
        return !message;
    }

    function attachClearOnEdit(form) {
        form.querySelectorAll('input, textarea, select').forEach((el) => {
            const evt = (el.tagName === 'SELECT' || el.type === 'file' || el.type === 'checkbox') ? 'change' : 'input';
            el.addEventListener(evt, () => {
                if (el.classList.contains('is-invalid')) {
                    setFieldError(el, '');
                }
            });
        });
    }

    function validateArticleForm(form, submitter) {
        let firstInvalid = null;
        const record = (input, msg) => {
            if (!setFieldError(input, msg) && !firstInvalid) firstInvalid = input;
        };

        const action = (submitter && submitter.name === 'publish_action' && submitter.value)
            ? submitter.value
            : 'published';
        const isDraft = action === 'draft';

        // 1. Title (matches ArticleController::validateArticleInput)
        const titleEl = form.querySelector('[name="title"]');
        if (titleEl) {
            const title = titleEl.value.trim();
            let msg = '';
            if (isDraft) {
                if (title === '' || title.length < 3 || title.length > 200) {
                    msg = hbBlogTr('Draft title is required (3 to 200 characters).');
                }
            } else {
                if (title === '' || title.length < 5 || title.length > 200) {
                    msg = hbBlogTr('Article title is required and must be between 5 and 200 characters.');
                } else if (!TITLE_LETTERS_RE.test(title)) {
                    msg = hbBlogTr('Article title must contain meaningful text.');
                }
            }
            record(titleEl, msg);
        }

        // 2. Content (matches ArticleController::validateArticleInput)
        const contentEl = form.querySelector('[name="content"]');
        if (contentEl) {
            const content = contentEl.value.trim();
            let msg = '';
            if (isDraft) {
                if (content.length > 15000) {
                    msg = hbBlogTr('Article content cannot exceed 15,000 characters.');
                }
            } else {
                if (content === '' || content.length < 20 || content.length > 15000) {
                    msg = hbBlogTr('Article content is required and must be between 20 and 15,000 characters.');
                } else if (!CONTENT_LETTERS_RE.test(content)) {
                    msg = hbBlogTr('Article content must contain meaningful text.');
                }
            }
            record(contentEl, msg);
        }

        // 3. Optional category_id format
        const catEl = form.querySelector('[name="category_id"]');
        if (catEl) {
            const v = catEl.value.trim();
            record(catEl, (v !== '' && !POS_INT_RE.test(v)) ? hbBlogTr('Selected category is invalid.') : '');
        }

        // 4. Optional tag_ids[] format
        const tagInputs = Array.from(form.querySelectorAll('input[name="tag_ids[]"]:checked'));
        const badTag = tagInputs.find((t) => !POS_INT_RE.test(t.value.trim()));
        if (badTag) {
            record(badTag, hbBlogTr('Invalid tag selection.'));
        }

        // 5. Optional recipe_id positive integer
        const recipeEl = form.querySelector('[name="recipe_id"]');
        if (recipeEl) {
            const v = recipeEl.value.trim();
            record(recipeEl, (v !== '' && !POS_INT_RE.test(v)) ? hbBlogTr('Optional Recipe ID must be a positive integer.') : '');
        }

        // 6. Scheduled publication date (only when scheduling)
        const schedEl = form.querySelector('[name="scheduled_at"]');
        if (schedEl) {
            let msg = '';
            if (action === 'scheduled') {
                const raw = schedEl.value.trim();
                const parsed = raw ? Date.parse(raw) : NaN;
                if (!raw || Number.isNaN(parsed)) {
                    msg = hbBlogTr('Please provide a valid future publication date and time.');
                } else if (parsed <= Date.now() + 30000) {
                    msg = hbBlogTr('Scheduled publication date and time must be in the future.');
                }
            }
            record(schedEl, msg);
        }

        // 7. Cover image MIME & size
        const coverEl = form.querySelector('[name="cover_image"]');
        if (coverEl && coverEl.files && coverEl.files[0]) {
            const file = coverEl.files[0];
            let msg = '';
            if (!ALLOWED_COVER_TYPES.includes(file.type)) {
                msg = hbBlogTr('Only JPEG, PNG, and WebP cover images are allowed.');
            } else if (file.size <= 0 || file.size > MAX_COVER_BYTES) {
                msg = hbBlogTr('Cover image must be smaller than 3 MB.');
            }
            record(coverEl, msg);
        } else if (coverEl) {
            setFieldError(coverEl, '');
        }

        // Clean up any stale redirect_preview hidden input if validation fails
        if (firstInvalid) {
            form.querySelectorAll('input[name="redirect_preview"]').forEach((el) => el.remove());
        }
        return firstInvalid;
    }

    function validateCommentForm(form) {
        const contentEl = form.querySelector('[name="content"]');
        if (!contentEl) return null;
        const val = contentEl.value.trim();
        let msg = '';
        if (val === '' || val.length < 3 || val.length > 2000) {
            msg = hbBlogTr('Comment content is required and must be between 3 and 2,000 characters.');
        } else if (!COMMENT_MEANINGFUL_RE.test(val)) {
            msg = hbBlogTr('Comment must contain meaningful text.');
        }
        return setFieldError(contentEl, msg) ? null : contentEl;
    }

    function validateReportForm(form) {
        let firstInvalid = null;
        const reasonEl = form.querySelector('[name="reason"]');
        if (reasonEl) {
            const v = reasonEl.value.trim();
            if (!setFieldError(reasonEl, VALID_REPORT_REASONS.includes(v) ? '' : hbBlogTr('Please select a valid report reason.')) && !firstInvalid) {
                firstInvalid = reasonEl;
            }
        }
        const detailsEl = form.querySelector('[name="details"]');
        if (detailsEl) {
            const v = detailsEl.value.trim();
            if (!setFieldError(detailsEl, v.length <= 500 ? '' : hbBlogTr('Report details cannot exceed 500 characters.')) && !firstInvalid) {
                firstInvalid = detailsEl;
            }
        }
        return firstInvalid;
    }

    function validateCategoryForm(form) {
        let firstInvalid = null;
        const nameEl = form.querySelector('[name="name"]');
        if (nameEl) {
            const v = nameEl.value.trim();
            const msg = (v === '' || v.length < 2 || v.length > 80)
                ? hbBlogTr('Category name must be between 2 and 80 characters.')
                : '';
            if (!setFieldError(nameEl, msg) && !firstInvalid) firstInvalid = nameEl;
        }
        const descEl = form.querySelector('[name="description"]');
        if (descEl) {
            const v = descEl.value.trim();
            if (!setFieldError(descEl, v.length <= 255 ? '' : hbBlogTr('Description cannot exceed 255 characters.')) && !firstInvalid) {
                firstInvalid = descEl;
            }
        }
        const colorEl = form.querySelector('[name="color"]');
        if (colorEl && colorEl.value.trim() !== '') {
            if (!setFieldError(colorEl, HEX_COLOR_RE.test(colorEl.value.trim()) ? '' : hbBlogTr('Please choose a valid hex color.')) && !firstInvalid) {
                firstInvalid = colorEl;
            }
        }
        return firstInvalid;
    }

    function validateTagForm(form) {
        const nameEl = form.querySelector('[name="name"]');
        if (!nameEl) return null;
        const v = nameEl.value.trim();
        const msg = (v === '' || v.length < 2 || v.length > 60)
            ? hbBlogTr('Tag name must be between 2 and 60 characters.')
            : '';
        return setFieldError(nameEl, msg) ? null : nameEl;
    }

    document.querySelectorAll('form[data-validate="article"], form[data-validate="comment"], form[data-validate="report"], form[data-validate="category"], form[data-validate="tag"]').forEach((form) => {
        let lastSubmitter = null;
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
            btn.addEventListener('click', () => { lastSubmitter = btn; });
        });
        attachClearOnEdit(form);

        form.addEventListener('submit', (e) => {
            const type = form.getAttribute('data-validate');
            const submitter = e.submitter || lastSubmitter;
            let firstInvalid = null;

            if (type === 'article') firstInvalid = validateArticleForm(form, submitter);
            else if (type === 'comment') firstInvalid = validateCommentForm(form);
            else if (type === 'report') firstInvalid = validateReportForm(form);
            else if (type === 'category') firstInvalid = validateCategoryForm(form);
            else if (type === 'tag') firstInvalid = validateTagForm(form);

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus();
            }
        });
    });
}

function initProfileBlogActivity() {
    const section = document.getElementById('hbProfileBlogActivity');
    if (!section) return;

    // Tab switching
    const tabs = section.querySelectorAll('[data-activity-tab]');
    const panels = section.querySelectorAll('[data-activity-panel]');
    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.getAttribute('data-activity-tab');
            tabs.forEach((t) => {
                const active = t.getAttribute('data-activity-tab') === target;
                t.classList.toggle('is-active', active);
                t.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            panels.forEach((p) => {
                p.hidden = p.getAttribute('data-activity-panel') !== target;
            });
        });
    });

    // AJAX Unlike & Remove from Saved
    section.querySelectorAll('[data-profile-activity-remove]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            if (btn.disabled) return;
            const kind = btn.getAttribute('data-profile-activity-remove'); // 'like' or 'bookmark'
            const articleId = btn.getAttribute('data-article-id') || '0';
            const csrf = btn.getAttribute('data-csrf') || '';
            const endpoint = kind === 'like' ? 'ajax_toggle_like' : 'ajax_toggle_bookmark';

            btn.disabled = true;
            try {
                const form = new FormData();
                form.append('csrf_token', csrf);
                form.append('article_id', articleId);

                const res = await fetch(`index.php?action=${encodeURIComponent(endpoint)}`, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': csrf },
                    body: form,
                    credentials: 'same-origin',
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    showBlogToast(data.error || hbBlogTr('Action could not be completed.'), true);
                    btn.disabled = false;
                    return;
                }

                const card = btn.closest('[data-activity-card]');
                if (card) {
                    card.style.transition = 'opacity 0.2s ease, transform 0.2s ease';
                    card.style.opacity = '0';
                    card.style.transform = 'scale(0.97)';
                    setTimeout(() => {
                        card.remove();
                        const gridId = kind === 'like' ? 'hbLikedGrid' : 'hbSavedGrid';
                        const emptyId = kind === 'like' ? 'hbLikedEmpty' : 'hbSavedEmpty';
                        const grid = document.getElementById(gridId);
                        const empty = document.getElementById(emptyId);
                        if (grid && grid.querySelectorAll('[data-activity-card]').length === 0) {
                            grid.hidden = true;
                            if (empty) empty.hidden = false;
                        }
                    }, 200);
                }

                // Update summary & tab counters
                const countId = kind === 'like' ? 'hb-profile-liked-count' : 'hb-profile-saved-count';
                const badgeId = kind === 'like' ? 'hb-tab-liked-badge' : 'hb-tab-saved-badge';
                const countEl = document.getElementById(countId);
                const badgeEl = document.getElementById(badgeId);
                const nextVal = Math.max(0, parseInt((countEl ? countEl.textContent : '1') || '1', 10) - 1);
                if (countEl) countEl.textContent = String(nextVal);
                if (badgeEl) badgeEl.textContent = String(nextVal);

                showBlogToast(kind === 'like' ? hbBlogTr('Removed from Liked Articles.') : hbBlogTr('Removed from Saved Articles.'));
            } catch {
                showBlogToast(hbBlogTr('Network error. Please try again.'), true);
                btn.disabled = false;
            }
        });
    });
}
