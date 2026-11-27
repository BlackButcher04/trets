(() => {
    'use strict';

    // Dismiss flash messages.
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-dismiss]');

        if (!trigger) {
            return;
        }

        const alert = trigger.closest('.alert');

        if (alert) {
            alert.remove();
        }
    });

    // Create-ticket: only show issue types that belong to the chosen system.
    const systemSelect = document.querySelector('[data-system-select]');
    const issueSelect = document.querySelector('[data-issue-select]');

    if (systemSelect && issueSelect) {
        const options = Array.from(issueSelect.querySelectorAll('option[data-system]'));

        const applyFilter = () => {
            const system = systemSelect.value;

            options.forEach((option) => {
                const visible = system !== '' && option.dataset.system === system;
                option.hidden = !visible;
                option.disabled = !visible;
            });

            const selected = issueSelect.selectedOptions[0];

            if (selected && selected.disabled) {
                issueSelect.value = '';
            }
        };

        systemSelect.addEventListener('change', applyFilter);
        applyFilter();
    }

    // Technician queue: Available / Mine tabs.
    const tabsRoot = document.querySelector('[data-tabs]');

    if (tabsRoot) {
        const buttons = Array.from(tabsRoot.querySelectorAll('[data-tab]'));
        const panels = Array.from(document.querySelectorAll('[data-panel]'));

        const show = (name) => {
            buttons.forEach((button) => {
                button.classList.toggle('is-active', button.dataset.tab === name);
            });

            panels.forEach((panel) => {
                panel.hidden = panel.dataset.panel !== name;
            });
        };

        buttons.forEach((button) => {
            button.addEventListener('click', () => show(button.dataset.tab));
        });

        const active = buttons.find((button) => button.classList.contains('is-active'));

        if (active) {
            show(active.dataset.tab);
        }
    }

    // Client-side form validation: required fields, email format, max length.
    const fieldLabel = (field) => {
        const label = field.closest('.field')?.querySelector(':scope > span');

        if (label && label.textContent.trim() !== '') {
            const text = label.textContent.trim();

            return text.charAt(0) + text.slice(1).toLowerCase();
        }

        return field.name || 'This field';
    };

    const clearFieldError = (field) => {
        const wrapper = field.closest('.field');

        if (!wrapper) {
            return;
        }

        wrapper.classList.remove('field--error');
        field.removeAttribute('aria-invalid');
        field.removeAttribute('aria-describedby');
        wrapper.querySelector('.field__error')?.remove();
    };

    const showFieldError = (field, message) => {
        const wrapper = field.closest('.field');

        if (!wrapper) {
            return;
        }

        wrapper.classList.add('field--error');
        field.setAttribute('aria-invalid', 'true');

        let error = wrapper.querySelector('.field__error');

        if (!error) {
            error = document.createElement('p');
            error.className = 'field__error';
            error.id = 'error-' + (field.name || 'field');
            wrapper.appendChild(error);
        }

        error.textContent = message;
        field.setAttribute('aria-describedby', error.id);
    };

    const validateField = (field) => {
        const value = (field.value ?? '').trim();

        if (field.required && value === '') {
            return fieldLabel(field) + ' is required.';
        }

        if (field.type === 'email' && value !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            return 'Enter a valid email address.';
        }

        if (field.maxLength > 0 && value.length > field.maxLength) {
            return 'Use at most ' + field.maxLength + ' characters.';
        }

        return null;
    };

    document.querySelectorAll('form').forEach((form) => {
        if (form.hasAttribute('data-skip-validation')) {
            return;
        }

        const fields = () => Array.from(
            form.querySelectorAll('input, select, textarea')
        ).filter((field) => !field.disabled && field.type !== 'hidden' && field.type !== 'submit');

        form.addEventListener('submit', (event) => {
            let firstInvalid = null;

            fields().forEach((field) => {
                clearFieldError(field);

                const message = validateField(field);

                if (message) {
                    showFieldError(field, message);

                    if (firstInvalid === null) {
                        firstInvalid = field;
                    }
                }
            });

            if (firstInvalid !== null) {
                event.preventDefault();
                firstInvalid.focus({ preventScroll: true });
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        form.addEventListener('input', (event) => {
            if (event.target.matches('input, select, textarea')) {
                clearFieldError(event.target);
            }
        });

        form.addEventListener('change', (event) => {
            if (event.target.matches('select')) {
                clearFieldError(event.target);
            }
        });
    });

    // Sidebar drawer on small screens.
    const menuToggle = document.querySelector('[data-menu-toggle]');
    const sidebar = document.getElementById('sidebar');

    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('is-open');
        });

        document.addEventListener('click', (event) => {
            if (!sidebar.classList.contains('is-open')) {
                return;
            }

            if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
                sidebar.classList.remove('is-open');
            }
        });
    }
})();
