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
