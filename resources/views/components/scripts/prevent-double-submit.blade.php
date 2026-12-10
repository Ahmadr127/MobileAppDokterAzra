<script>
    (function () {
        if (window.__azraDoubleSubmitGuardInitialized) return;
        window.__azraDoubleSubmitGuardInitialized = true;

        const spinnerSvg = '<svg class="w-4 h-4 animate-spin shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>';

        function getFormSubmitButtons(form) {
            const buttons = new Set(
                form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]')
            );
            if (form.id) {
                document.querySelectorAll(`[form="${CSS.escape(form.id)}"]`).forEach((el) => {
                    if (el.matches('button[type="submit"], button:not([type]), input[type="submit"]')) {
                        buttons.add(el);
                    }
                });
            }
            return Array.from(buttons);
        }

        function applyLoadingToButton(btn) {
            if (btn.tagName === 'INPUT') {
                if (!btn.dataset.originalValue) {
                    btn.dataset.originalValue = btn.value;
                }
                btn.value = 'Memproses...';
                return;
            }

            if (!btn.dataset.originalHtml) {
                btn.dataset.originalHtml = btn.innerHTML;
            }

            const hasText = (btn.textContent || '').trim() !== '';
            if (hasText) {
                btn.innerHTML = `<span class="inline-flex items-center justify-center gap-1.5">${spinnerSvg}<span>Memproses...</span></span>`;
            } else {
                btn.innerHTML = spinnerSvg;
            }
        }

        window.lockSubmittingForm = function (form, submitter) {
            if (!form) return false;
            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET' || form.getAttribute('target') === '_blank') {
                return true;
            }
            if (form.dataset.submitting === 'true') {
                return false;
            }
            form.dataset.submitting = 'true';

            const buttons = getFormSubmitButtons(form);
            const targetBtn = submitter && buttons.includes(submitter) ? submitter : (buttons.length === 1 ? buttons[0] : null);

            buttons.forEach((btn) => {
                if (btn.disabled) return;
                btn.disabled = true;
                btn.dataset.submitLocked = 'true';
                btn.classList.add('opacity-75', 'cursor-not-allowed', 'pointer-events-none');
                if (!targetBtn || btn === targetBtn) {
                    applyLoadingToButton(btn);
                }
            });

            return true;
        };

        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (!form || form.tagName !== 'FORM') return;

            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET' || form.getAttribute('target') === '_blank') return;

            if (form.dataset.submitting === 'true') {
                e.preventDefault();
                return;
            }

            if (form.hasAttribute('data-confirm') && form.dataset.confirmed !== 'true') {
                return;
            }

            if (form.checkValidity && !form.checkValidity()) {
                return;
            }

            window.lockSubmittingForm(form, e.submitter || null);
        });

        window.addEventListener('pageshow', function () {
            document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
                delete form.dataset.submitting;
                delete form.dataset.confirmed;
            });
            document.querySelectorAll('[data-submit-locked="true"]').forEach((btn) => {
                btn.disabled = false;
                delete btn.dataset.submitLocked;
                btn.classList.remove('opacity-75', 'cursor-not-allowed', 'pointer-events-none');
                if (btn.tagName === 'INPUT' && btn.dataset.originalValue) {
                    btn.value = btn.dataset.originalValue;
                    delete btn.dataset.originalValue;
                } else if (btn.dataset.originalHtml) {
                    btn.innerHTML = btn.dataset.originalHtml;
                    delete btn.dataset.originalHtml;
                }
            });
        });
    })();
</script>
