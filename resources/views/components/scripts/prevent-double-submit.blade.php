<script>
    (function () {
        if (window.__azraDoubleSubmitGuardInitialized) return;
        window.__azraDoubleSubmitGuardInitialized = true;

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

        window.lockSubmittingForm = function (form) {
            if (!form) return false;
            const method = (form.getAttribute('method') || 'GET').toUpperCase();
            if (method === 'GET' || form.getAttribute('target') === '_blank') {
                return true;
            }
            if (form.dataset.submitting === 'true') {
                return false;
            }
            form.dataset.submitting = 'true';

            getFormSubmitButtons(form).forEach((btn) => {
                if (btn.disabled) return;
                btn.disabled = true;
                btn.dataset.submitLocked = 'true';
                btn.classList.add('opacity-70', 'cursor-not-allowed', 'pointer-events-none');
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

            window.lockSubmittingForm(form);
        });

        window.addEventListener('pageshow', function () {
            document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
                delete form.dataset.submitting;
                delete form.dataset.confirmed;
            });
            document.querySelectorAll('[data-submit-locked="true"]').forEach((btn) => {
                btn.disabled = false;
                delete btn.dataset.submitLocked;
                btn.classList.remove('opacity-70', 'cursor-not-allowed', 'pointer-events-none');
            });
        });
    })();
</script>
