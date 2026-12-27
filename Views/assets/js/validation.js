/**
 * Views/assets/js/validation.js
 * Shared accessible client-side form validation for HB FITNESS (EN/AR)
 * Always paired with authoritative PHP server-side validation.
 */
document.addEventListener('DOMContentLoaded', () => {
    const t = (text) => (window.HBFitnessI18n && window.HBFitnessI18n[text]) || text;
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const nameRegex  = /^[\p{L}\s\-'\.]+$/u;
    const phoneRegex = /^\+?[0-9\s\-]{8,20}$/;
    const allowedRecipeExts = new Set(['mp4', 'webm', 'jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf']);
    let errSeq = 0;

    function getErrorEl(input) {
        const container = input.closest('.mb-3, .mb-4, [class*="col-"], .review-form, .checkout-form') || input.parentElement;
        if (!container) return null;
        let errEl = container.querySelector('.field-error[data-for="' + (input.id || input.name) + '"]');
        if (!errEl) {
            errEl = input.parentElement.querySelector(':scope > .field-error');
        }
        if (!errEl && container !== input.parentElement) {
            const direct = container.querySelector(':scope > .field-error');
            if (direct && !direct.dataset.for) errEl = direct;
        }
        if (!errEl) {
            errEl = document.createElement('div');
            errEl.className = 'field-error text-danger small mt-1';
            errEl.setAttribute('role', 'alert');
            errEl.dataset.for = input.id || input.name || ('f' + (++errSeq));
            errEl.id = 'hb-err-' + (++errSeq);
            if (input.parentElement.classList.contains('input-group')) {
                input.parentElement.insertAdjacentElement('afterend', errEl);
            } else {
                input.insertAdjacentElement('afterend', errEl);
            }
        } else if (!errEl.id) {
            errEl.id = 'hb-err-' + (++errSeq);
            errEl.setAttribute('role', 'alert');
        }
        return errEl;
    }

    function setFieldError(input, msg) {
        if (!input) return true;
        const errEl = getErrorEl(input);
        const hasErr = Boolean(msg);
        if (errEl) {
            errEl.textContent = msg || '';
            errEl.style.display = hasErr ? 'block' : '';
        }
        input.classList.toggle('is-invalid', hasErr);
        if (hasErr) {
            input.setAttribute('aria-invalid', 'true');
            if (errEl && errEl.id) {
                input.setAttribute('aria-describedby', errEl.id);
            }
        } else {
            input.removeAttribute('aria-invalid');
            if (errEl && errEl.id && input.getAttribute('aria-describedby') === errEl.id) {
                input.removeAttribute('aria-describedby');
            }
        }
        return !hasErr;
    }

    function attachClearOnInput(form) {
        form.querySelectorAll('input, select, textarea').forEach((el) => {
            const evt = (el.tagName === 'SELECT' || el.type === 'file' || el.type === 'checkbox') ? 'change' : 'input';
            el.addEventListener(evt, () => {
                if (el.classList.contains('is-invalid')) {
                    setFieldError(el, '');
                }
            });
        });
    }

    function protectDoubleSubmit(form) {
        let clickedBtn = null;
        form.querySelectorAll('button[type="submit"], input[type="submit"], button:not([type])').forEach((btn) => {
            btn.addEventListener('click', () => { clickedBtn = btn; });
        });
        return () => {
            if (form.dataset.hbSubmitting === '1') {
                return false;
            }
            form.dataset.hbSubmitting = '1';
            if (clickedBtn && clickedBtn.name) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = clickedBtn.name;
                hidden.value = clickedBtn.value;
                form.appendChild(hidden);
            }
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((b) => {
                b.disabled = true;
            });
            return true;
        };
    }

    // Password strength meter
    document.querySelectorAll('[data-strength-bar]').forEach((pwdInput) => {
        const bar = document.getElementById(pwdInput.getAttribute('data-strength-bar'));
        const lbl = document.getElementById(pwdInput.getAttribute('data-strength-label'));
        if (!bar) return;

        pwdInput.addEventListener('input', () => {
            const v = pwdInput.value;
            let score = 0;
            if (v.length >= 8) score++;
            if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
            if (/[0-9]/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v)) score++;

            const levels = [
                ['0%', '#27272a', ''],
                ['25%', '#E8405E', t('Weak')],
                ['50%', '#f59e0b', t('Fair')],
                ['75%', '#B4B4B4', t('Good')],
                ['100%', '#10b981', t('Strong')]
            ];
            const [w, color, text] = levels[v ? Math.max(score, 1) : 0];
            bar.style.width = w;
            bar.style.backgroundColor = color;
            if (lbl) lbl.textContent = text ? `${t('Password strength:')} ${text}` : '';
        });
    });

    // 1. User Management forms: data-validate="true"
    document.querySelectorAll('form[data-validate="true"]').forEach((form) => {
        attachClearOnInput(form);
        const lockSubmit = protectDoubleSubmit(form);

        form.addEventListener('submit', (e) => {
            let firstInvalid = null;
            const check = (el, msg) => {
                const ok = setFieldError(el, msg);
                if (!ok && !firstInvalid) firstInvalid = el;
                return ok;
            };

            const fullName = form.querySelector('[name="full_name"]');
            if (fullName) {
                const v = fullName.value.trim();
                const chars = [...v].length;
                check(fullName, (chars >= 3 && chars <= 120 && nameRegex.test(v))
                    ? '' : t('Full name must contain only letters and spaces (3–120 characters).'));
            }

            const email = form.querySelector('[name="email"]');
            if (email) {
                const v = email.value.trim();
                check(email, (v !== '' && v.length <= 150 && emailRegex.test(v))
                    ? '' : t('Please enter a valid email address.'));
            }

            const phone = form.querySelector('[name="phone"]');
            if (phone) {
                const v = phone.value.trim();
                check(phone, (v === '' || phoneRegex.test(v))
                    ? '' : t('Phone must contain 8 to 20 digits.'));
            }

            const password = form.querySelector('[name="password"], [name="new_password"]');
            if (password) {
                const isRequired = password.hasAttribute('required');
                const v = password.value;
                const isLogin = form.dataset.formType === 'login';
                let msg = '';
                if (isLogin) {
                    if (v === '') msg = t('Password is required.');
                } else if (isRequired || v !== '') {
                    if (v.length < 8 || !/[A-Za-z]/.test(v) || !/[0-9]/.test(v)) {
                        msg = t('Password must be at least 8 characters and include letters and digits.');
                    }
                }
                check(password, msg);

                const confirm = form.querySelector('[name="password_confirm"], [name="new_password_confirm"]');
                if (confirm && (isRequired || v !== '')) {
                    check(confirm, confirm.value === v ? '' : t('Passwords do not match.'));
                }
            }

            // Profile sensitive change check: require current_password if email changed or new_password filled
            const currentPwd = form.querySelector('[name="current_password"]');
            if (currentPwd) {
                const origEmail = (form.dataset.originalEmail || '').trim().toLowerCase();
                const curEmail = email ? email.value.trim().toLowerCase() : '';
                const newPwdVal = password ? password.value : '';
                const emailChanged = origEmail !== '' && curEmail !== '' && curEmail !== origEmail;
                if ((emailChanged || newPwdVal !== '') && currentPwd.value === '') {
                    check(currentPwd, t('Please enter your current password to confirm email or password changes.'));
                } else {
                    check(currentPwd, '');
                }
            }

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus();
                return;
            }
            if (!lockSubmit()) e.preventDefault();
        });
    });

    // 2. Module-specific forms: data-validate-form="..."
    document.querySelectorAll('form[data-validate-form]').forEach((form) => {
        const kind = form.dataset.validateForm;
        attachClearOnInput(form);
        const lockSubmit = protectDoubleSubmit(form);

        form.addEventListener('submit', (e) => {
            let firstInvalid = null;
            const check = (el, msg) => {
                if (!el) return true;
                const ok = setFieldError(el, msg);
                if (!ok && !firstInvalid) firstInvalid = el;
                return ok;
            };
            const intInRange = (el, min, max, msg) => {
                if (!el) return true;
                const raw = el.value.trim();
                const valid = /^\d+$/.test(raw) && Number(raw) >= min && Number(raw) <= max;
                return check(el, valid ? '' : msg);
            };
            const floatInRange = (el, min, max, msg) => {
                if (!el) return true;
                const raw = el.value.trim().replace(',', '.');
                const num = Number(raw);
                const valid = raw !== '' && Number.isFinite(num) && num >= min && num <= max;
                return check(el, valid ? '' : msg);
            };

            if (kind === 'recipe') {
                const title = form.querySelector('[name="title"]');
                const tLen = [...(title?.value.trim() || '')].length;
                check(title, (tLen >= 3 && tLen <= 150) ? '' : t('Recipe title must be between 3 and 150 characters.'));

                const cat = form.querySelector('[name="category"]');
                check(cat, (cat && cat.value.trim() !== '') ? '' : t('Please choose a valid category.'));

                const desc = form.querySelector('[name="description"]');
                const dLen = [...(desc?.value.trim() || '')].length;
                check(desc, (dLen >= 5 && dLen <= 2000) ? '' : t('Description must be between 5 and 2000 characters.'));

                intInRange(form.querySelector('[name="prep_minutes"]'), 1, 1440, t('Prep time must be between 1 and 1440 minutes.'));
                intInRange(form.querySelector('[name="servings"]'), 1, 100, t('Servings must be between 1 and 100.'));
                const calEl = form.querySelector('[name="calories"]');
                const proEl = form.querySelector('[name="protein_g"]');
                const carbEl = form.querySelector('[name="carbs_g"]');
                const fatEl = form.querySelector('[name="fat_g"]');
                const calOk = intInRange(calEl, 0, 10000, t('Calories must be between 0 and 10000.'));
                const proOk = floatInRange(proEl, 0, 1000, t('Protein must be between 0 and 1000 g.'));
                const carbOk = floatInRange(carbEl, 0, 1000, t('Carbs must be between 0 and 1000 g.'));
                const fatOk = floatInRange(fatEl, 0, 1000, t('Fat must be between 0 and 1000 g.'));
                if (calOk && proOk && carbOk && fatOk && calEl && proEl && carbEl && fatEl) {
                    const cal = Number(calEl.value.trim());
                    const p = Number(proEl.value.trim().replace(',', '.'));
                    const c = Number(carbEl.value.trim().replace(',', '.'));
                    const f = Number(fatEl.value.trim().replace(',', '.'));
                    const estimated = (4 * p) + (4 * c) + (9 * f);
                    const tolerance = Math.max(20, estimated * 0.15);
                    if (Math.abs(cal - estimated) > (tolerance + 1e-9)) {
                        const msg = t('Calories should be close to the macro estimate of about %d kcal (protein × 4 + carbs × 4 + fat × 9).')
                            .replace('%d', String(Math.round(estimated)));
                        check(calEl, msg);
                    }
                }

                const filesInput = form.querySelector('[name="step_files[]"]');
                if (filesInput && filesInput.files && filesInput.files.length > 0) {
                    let fMsg = '';
                    if (filesInput.files.length > 10) {
                        fMsg = t('You can upload at most 10 files at a time.');
                    } else {
                        for (const f of filesInput.files) {
                            const ext = (f.name.split('.').pop() || '').toLowerCase();
                            if (!allowedRecipeExts.has(ext)) {
                                fMsg = t('Unsupported file type. Allowed: mp4, webm, jpg, png, webp, gif, pdf.');
                                break;
                            }
                            if (f.size > 20 * 1024 * 1024) {
                                fMsg = t('Each file must be 20 MB or smaller.');
                                break;
                            }
                        }
                    }
                    check(filesInput, fMsg);
                }
            } else if (kind === 'recipe_step') {
                const fileInput = form.querySelector('[name="step_file"]');
                let fMsg = '';
                if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
                    fMsg = (fileInput && fileInput.getAttribute('data-msg-required')) || t('Please select a replacement file.');
                } else {
                    const f = fileInput.files[0];
                    const ext = (f.name.split('.').pop() || '').toLowerCase();
                    if (!allowedRecipeExts.has(ext)) {
                        fMsg = fileInput.getAttribute('data-msg-ext') || t('Unsupported file type. Allowed: mp4, webm, jpg, png, webp, gif, pdf.');
                    } else if (f.size > 20 * 1024 * 1024) {
                        fMsg = fileInput.getAttribute('data-msg-size') || t('Each file must be 20 MB or smaller.');
                    }
                }
                check(fileInput, fMsg);
            } else if (kind === 'workout_plan') {
                const title = form.querySelector('[name="title"]');
                const tLen = [...(title?.value.trim() || '')].length;
                check(title, (tLen >= 3 && tLen <= 150) ? '' : t('Plan title must be between 3 and 150 characters.'));
                check(form.querySelector('[name="level"]'), form.querySelector('[name="level"]')?.value ? '' : t('Please select a difficulty level.'));
                check(form.querySelector('[name="goal"]'), form.querySelector('[name="goal"]')?.value ? '' : t('Please select a fitness goal.'));
                intInRange(form.querySelector('[name="duration_weeks"]'), 1, 52, t('Duration must be between 1 and 52 weeks.'));
            } else if (kind === 'workout_exercise') {
                const name = form.querySelector('[name="name"]');
                const nLen = [...(name?.value.trim() || '')].length;
                check(name, (nLen >= 2 && nLen <= 150) ? '' : t('Exercise name must be between 2 and 150 characters.'));
                const mg = form.querySelector('[name="muscle_group"]');
                const mLen = [...(mg?.value.trim() || '')].length;
                check(mg, (mLen >= 2 && mLen <= 80) ? '' : t('Muscle group must be between 2 and 80 characters.'));
                intInRange(form.querySelector('[name="sets"]'), 1, 30, t('Sets must be between 1 and 30.'));
                const reps = form.querySelector('[name="reps"]');
                const rVal = reps?.value.trim() || '';
                check(reps, (rVal.length >= 1 && rVal.length <= 7 && /^[0-9]+(-[0-9]+)?$/.test(rVal))
                    ? '' : t('Enter reps as a number or range (e.g. 10 or 8-12).'));
                intInRange(form.querySelector('[name="rest_seconds"]'), 0, 900, t('Rest must be between 0 and 900 seconds.'));
                const video = form.querySelector('[name="video_url"]');
                if (video && video.value.trim() !== '') {
                    const vUrl = video.value.trim();
                    check(video, (/^https:\/\/.+/i.test(vUrl) && vUrl.length <= 500)
                        ? '' : t('Video URL must be a valid HTTPS link (max 500 characters).'));
                }
            } else if (kind === 'market_checkout') {
                const bName = form.querySelector('[name="buyer_name"]');
                const bnLen = [...(bName?.value.trim() || '')].length;
                check(bName, (bnLen >= 1 && bnLen <= 120) ? '' : t('Buyer name must be between 1 and 120 characters.'));
                const bEmail = form.querySelector('[name="buyer_email"]');
                const beVal = bEmail?.value.trim() || '';
                check(bEmail, (beVal !== '' && beVal.length <= 150 && emailRegex.test(beVal))
                    ? '' : t('Please enter a valid email address.'));
            } else if (kind === 'market_review') {
                const rating = form.querySelector('[name="rating"]');
                const rNum = Number(rating?.value || 0);
                check(rating, (Number.isInteger(rNum) && rNum >= 1 && rNum <= 5) ? '' : t('Please choose a rating from 1 to 5 stars.'));
                const comment = form.querySelector('[name="comment"]');
                const cLen = [...(comment?.value.trim() || '')].length;
                check(comment, (cLen >= 3 && cLen <= 1000) ? '' : t('Review must be between 3 and 1000 characters.'));
            } else if (kind === 'coaching_session') {
                const title = form.querySelector('[name="title"]');
                const tLen = [...(title?.value.trim() || '')].length;
                check(title, (tLen >= 1 && tLen <= 120) ? '' : t('Enter a session title (1–120 characters).'));
                const mode = form.querySelector('[name="mode"]');
                check(mode, ['in-person', 'online'].includes(mode?.value || '') ? '' : t('Choose a valid session mode.'));
                intInRange(form.querySelector('[name="duration_min"]'), 15, 300, t('Duration must be between 15 and 300 minutes.'));
                const startAt = form.querySelector('[name="start_at"]');
                if (startAt) {
                    const sv = startAt.value.trim();
                    let sMsg = '';
                    if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(sv)) {
                        sMsg = t('Choose a valid start date and time.');
                    } else if (new Date(sv).getTime() <= Date.now()) {
                        sMsg = t('The session must start in the future.');
                    }
                    check(startAt, sMsg);
                }
                intInRange(form.querySelector('[name="max_participants"]'), 1, 100, t('Capacity must be between 1 and 100.'));
                const loc = form.querySelector('[name="location"]');
                const lLen = [...(loc?.value.trim() || '')].length;
                check(loc, (lLen >= 1 && lLen <= 150) ? '' : t('Enter a location or meeting link (1–150 characters).'));
                const coach = form.querySelector('[name="coach_id"]');
                check(coach, (Number(coach?.value || 0) >= 1) ? '' : t('Choose an active coach or administrator.'));
            } else if (kind === 'journey_goal') {
                const title = form.querySelector('[name="title"]');
                const tLen = [...(title?.value.trim() || '')].length;
                check(title, (tLen >= 3 && tLen <= 150) ? '' : t('Goal title must be between 3 and 150 characters.'));
                const tVal = form.querySelector('[name="target_value"]');
                if (tVal && tVal.value.trim() !== '') {
                    floatInRange(tVal, 0, 100000, t('Target value must be between 0 and 100000.'));
                }
            } else if (kind === 'journey_entry') {
                const dt = form.querySelector('[name="entry_date"]');
                check(dt, /^\d{4}-\d{2}-\d{2}$/.test(dt?.value.trim() || '') ? '' : t('Enter a valid entry date.'));
                const note = form.querySelector('[name="note"]');
                const nLen = [...(note?.value.trim() || '')].length;
                check(note, (nLen >= 2 && nLen <= 500) ? '' : t('Progress note must be between 2 and 500 characters.'));
                const pVal = form.querySelector('[name="progress_value"]');
                if (pVal && pVal.value.trim() !== '') {
                    floatInRange(pVal, 0, 100000, t('Progress value must be between 0 and 100000.'));
                }
            } else if (kind === 'role_assignment') {
                const rSel = form.querySelector('[name="role_id"]');
                const sSel = form.querySelector('[name="status_id"]');
                check(rSel, (Number(rSel?.value || 0) >= 1) ? '' : t('Please select a valid role.'));
                check(sSel, (Number(sSel?.value || 0) >= 1) ? '' : t('Please select a valid status.'));
            } else if (kind === 'event') {
                const title = form.querySelector('[name="title"]');
                const tLen = [...(title?.value.trim() || '')].length;
                check(title, (tLen >= 1 && tLen <= 180) ? '' : t('Fill in this field.'));
                const loc = form.querySelector('[name="location"]');
                const lLen = [...(loc?.value.trim() || '')].length;
                check(loc, (lLen >= 1 && lLen <= 180) ? '' : t('Fill in this field.'));
                const dt = form.querySelector('[name="event_date"]');
                const dateValue = dt?.value.trim() || '';
                let dateMessage = '';
                if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(dateValue)) {
                    dateMessage = t('Choose a valid start date and time.');
                } else if (new Date(dateValue).getTime() <= Date.now()) {
                    dateMessage = t('The event must start in the future.');
                }
                check(dt, dateMessage);
                intInRange(form.querySelector('[name="capacity"]'), 1, 10000, t('Enter a whole number from 1 to 4294967295.'));
                const desc = form.querySelector('[name="description"]');
                const description = desc?.value.trim() || '';
                let descriptionMessage = '';
                if (description === '') {
                    descriptionMessage = t('Fill in this field.');
                } else if (new TextEncoder().encode(description).length > 65535) {
                    descriptionMessage = t('Use at most 65,535 bytes.');
                }
                check(desc, descriptionMessage);
            } else if (kind === 'sponsor') {
                const name = form.querySelector('[name="name"]');
                const nLen = [...(name?.value.trim() || '')].length;
                check(name, (nLen >= 1 && nLen <= 150) ? '' : t('Fill in this field.'));
                const em = form.querySelector('[name="contact_email"]');
                if (em && em.value.trim() !== '') {
                    check(em, emailRegex.test(em.value.trim()) ? '' : t('Please enter a valid email address.'));
                }
                const web = form.querySelector('[name="website"]');
                if (web && web.value.trim() !== '') {
                    check(web, /^https?:\/\/.+/i.test(web.value.trim()) ? '' : t('Enter an HTTP or HTTPS URL.'));
                }
            } else if (kind === 'market_listing') {
                const title = form.querySelector('[name="title"]');
                const tLen = [...(title?.value.trim() || '')].length;
                check(title, (tLen >= 1 && tLen <= 150) ? '' : t('Fill in this field.'));
                floatInRange(form.querySelector('[name="price"]'), 0.01, 50000, t('Fill in this field.'));
            } else if (kind === 'market_category') {
                const name = form.querySelector('[name="name"]');
                const nLen = [...(name?.value.trim() || '')].length;
                check(name, (nLen >= 1 && nLen <= 80) ? '' : t('Fill in this field.'));
            } else if (kind === 'booking_reschedule') {
                const targetSel = form.querySelector('[name="to_session_id"]');
                const fromInput = form.querySelector('[name="from_session_id"]');
                const toVal = targetSel ? targetSel.value.trim() : '';
                const fromVal = fromInput ? fromInput.value.trim() : '';
                const valid = /^\d+$/.test(toVal) && Number(toVal) > 0 && toVal !== fromVal;
                check(targetSel, valid ? '' : t('Fill in this field.'));
            }

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus();
                return;
            }
            if (!lockSubmit()) e.preventDefault();
        });
    });

    // 3. Localized confirmation dialogs & CSP-safe delegated UI actions
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const msg = t(form.dataset.confirm || 'Are you sure?');
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    document.querySelectorAll('select[data-auto-submit="1"]').forEach((sel) => {
        sel.addEventListener('change', () => {
            if (sel.form) sel.form.submit();
        });
    });

    document.querySelectorAll('[data-print-btn="1"]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });

    document.querySelectorAll('[data-select-all-target]').forEach((master) => {
        master.addEventListener('click', () => {
            const selector = master.getAttribute('data-select-all-target');
            if (!selector) return;
            document.querySelectorAll(selector).forEach((cb) => { cb.checked = master.checked; });
        });
    });

    document.querySelectorAll('[data-append-hidden]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const name = btn.getAttribute('data-append-hidden');
            const val = btn.getAttribute('data-append-value') || '1';
            if (btn.form && name && !btn.form.querySelector(`input[name="${name}"]`)) {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = name;
                inp.value = val;
                btn.form.appendChild(inp);
            }
        });
    });

    // 4. Unsaved-changes guard when jumping from Edit Recipe to Edit Step
    const recipeEditForm = document.querySelector('form[data-validate-form="recipe"]');
    if (recipeEditForm) {
        let recipeDirty = false;
        recipeEditForm.addEventListener('input', () => { recipeDirty = true; });
        recipeEditForm.addEventListener('change', () => { recipeDirty = true; });
        document.querySelectorAll('a[data-unsaved-guard="recipe"]').forEach((link) => {
            link.addEventListener('click', (e) => {
                if (recipeDirty) {
                    const msg = link.getAttribute('data-unsaved-message') || t('You have unsaved recipe changes. Leave without saving to edit this step?');
                    if (!window.confirm(msg)) {
                        e.preventDefault();
                    }
                }
            });
        });
    }
});
