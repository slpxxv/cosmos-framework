(() => {
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
    const changed = () => document.dispatchEvent(new Event('cosmos:sync'));

    // A table wider than the screen is scrolled with the keyboard too
    const syncScrollable = () =>
        $$('.grid__scroll').forEach((area) => {
            if (area.scrollWidth > area.clientWidth) area.tabIndex = 0;
            else area.removeAttribute('tabindex');
        });
    window.addEventListener('resize', syncScrollable);
    syncScrollable();

    const menuButton = $('[data-menu-button]');
    if (menuButton) {
        const shell = $('.shell');
        const narrow = window.matchMedia('(max-width: 960px)');
        const setMenu = (open) => {
            shell.classList.toggle('is-menu-open', open);
            $('.shell__page', shell).inert = open;
            menuButton.setAttribute('aria-expanded', String(open));
        };
        menuButton.addEventListener('click', () => setMenu(menuButton.getAttribute('aria-expanded') !== 'true'));
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || !shell.classList.contains('is-menu-open')) return;
            setMenu(false);
            menuButton.focus();
        });
        narrow.addEventListener('change', () => setMenu(false));
        $$('.menu__toggle').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const open = toggle.closest('.menu__section').classList.toggle('is-open');
                toggle.setAttribute('aria-expanded', String(open));
            });
        });
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-dismiss]');
        if (button) button.parentElement.remove();
    });

    const dialog = $('#confirm-dialog');
    let confirmed = null;
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-confirm]');
        if (!trigger || !dialog || trigger === confirmed) {
            confirmed = null;
            return;
        }
        event.preventDefault();
        $('[data-confirm-text]', dialog).textContent = trigger.dataset.confirm;
        dialog.showModal();
        dialog.addEventListener(
            'close',
            () => {
                if (dialog.returnValue !== 'ok') return;
                confirmed = trigger;
                trigger.click();
            },
            { once: true },
        );
    });

    const palette = $('#palette');
    if (palette) {
        const input = $('[data-palette-input]', palette);
        const list = $('[data-palette-list]', palette);
        const empty = $('[data-palette-empty]', palette);
        const entries = $$('[data-palette]').map((link) => ({
            label: link.textContent.trim(),
            context: link.dataset.palette,
            href: link.href,
        }));
        let selected = 0;

        const render = () => {
            const query = input.value.trim().toLowerCase();
            const matches = entries.filter((e) => `${e.context} ${e.label}`.toLowerCase().includes(query));
            selected = Math.min(selected, Math.max(matches.length - 1, 0));
            list.replaceChildren(
                ...matches.map((entry, index) => {
                    const li = document.createElement('li');
                    const a = Object.assign(document.createElement('a'), {
                        href: entry.href,
                        textContent: entry.label,
                    });
                    a.setAttribute('role', 'option');
                    a.setAttribute('aria-selected', String(index === selected));
                    if (entry.context)
                        a.append(Object.assign(document.createElement('small'), { textContent: entry.context }));
                    li.append(a);
                    return li;
                }),
            );
            empty.hidden = matches.length > 0;
        };
        const open = () => {
            input.value = '';
            selected = 0;
            render();
            palette.showModal();
            input.focus();
        };

        $$('[data-palette-open]').forEach((button) => {
            button.addEventListener('click', open);
        });
        document.addEventListener('keydown', (event) => {
            if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                palette.open ? palette.close() : open();
            }
        });
        input.addEventListener('input', () => {
            selected = 0;
            render();
        });
        input.addEventListener('keydown', (event) => {
            const options = $$('a', list);
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                selected =
                    (selected + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % Math.max(options.length, 1);
                options.forEach((a, i) => {
                    a.setAttribute('aria-selected', String(i === selected));
                });
                options[selected]?.scrollIntoView({ block: 'nearest' });
            }
            if (event.key === 'Enter' && options[selected]) window.location = options[selected].href;
        });
        palette.addEventListener('click', (event) => {
            if (event.target === palette) palette.close();
        });
    }

    $$('[data-collapsible]').forEach((section) => {
        const key = `cosmos.collapse.${section.dataset.collapsible}`;
        const toggle = $('[data-collapsible-toggle]', section);
        const stored = localStorage.getItem(key);
        if (stored !== null) section.classList.toggle('is-collapsed', stored === '1');
        toggle?.setAttribute('aria-expanded', String(!section.classList.contains('is-collapsed')));
        toggle?.addEventListener('click', () => {
            const collapsed = section.classList.toggle('is-collapsed');
            toggle.setAttribute('aria-expanded', String(!collapsed));
            localStorage.setItem(key, collapsed ? '1' : '0');
        });
    });

    const syncInherit = () =>
        $$('[data-inherit]').forEach((checkbox) => {
            $$(`[data-inherit-target="${checkbox.dataset.inherit}"]`).forEach((input) => {
                input.disabled = checkbox.checked;
            });
        });

    const fieldValue = (id) => {
        const input = document.getElementById(id);
        if (!input) return null;
        return input.type === 'checkbox' ? (input.checked ? '1' : '0') : input.value;
    };
    const syncDepends = () =>
        $$('[data-depends]').forEach((row) => {
            const rules = JSON.parse(row.dataset.depends);
            row.hidden = !Object.entries(rules).every(([id, values]) =>
                [].concat(values).map(String).includes(fieldValue(id)),
            );
        });

    document.addEventListener('change', changed);
    document.addEventListener('cosmos:sync', () => {
        syncInherit();
        syncDepends();
    });
    changed();

    const bar = $('[data-unsaved-bar]');
    $$('form[data-unsaved-guard]').forEach((form) => {
        const snapshot = () => new URLSearchParams(new FormData(form)).toString();
        let initial = snapshot();
        let submitting = false;
        // A form sent back with errors holds values that were never saved
        const pending = form.hasAttribute('data-unsaved-pending');
        const dirty = () => !submitting && (pending || snapshot() !== initial);
        const update = () => {
            if (bar) bar.hidden = !dirty();
        };

        form.addEventListener('input', update);
        form.addEventListener('change', () => setTimeout(update));
        form.addEventListener('submit', () => {
            submitting = true;
            update();
        });
        $('[data-unsaved-save]', bar)?.addEventListener('click', () => form.requestSubmit());
        $('[data-unsaved-discard]', bar)?.addEventListener('click', () => {
            if (pending) {
                submitting = true;
                window.location.replace(window.location.href);
                return;
            }
            form.reset();
            changed();
            initial = snapshot();
            update();
        });
        update();
        window.addEventListener('beforeunload', (event) => {
            if (dirty()) event.preventDefault();
        });
    });

    // Ctrl/⌘ S saves the form of the page, with the save button of the heading when it has one
    document.addEventListener('keydown', (event) => {
        if (!(event.metaKey || event.ctrlKey) || event.key.toLowerCase() !== 's') return;
        const form = $('form[data-unsaved-guard]');
        if (!form) return;
        event.preventDefault();
        if (event.repeat || $('dialog[open]')) return;
        const button = $(`.heading__actions button[type="submit"][form="${form.id}"]:not([name])`);
        if (button) button.click();
        else form.requestSubmit();
    });

    document.addEventListener('click', (event) => {
        const row = event.target.closest('tr[data-href]');
        if (row && !event.target.closest('a, button, input, select, label')) window.location = row.dataset.href;
    });
    document.addEventListener('change', (event) => {
        if (event.target.matches('[data-autosubmit]')) event.target.form?.requestSubmit();
    });

    document.addEventListener('change', (event) => {
        const master = event.target.closest('[data-check-all]');
        if (!master) return;
        master.form.querySelectorAll(`input[type=checkbox][name="${master.dataset.checkAll}"]`).forEach((box) => {
            box.checked = master.checked;
        });
    });

    $$('[data-tree]').forEach((tree) => {
        tree.addEventListener('change', (event) => {
            const box = event.target;
            if (box.type !== 'checkbox') return;
            $$('ul input[type=checkbox]', box.closest('li')).forEach((child) => {
                child.checked = box.checked;
            });
            if (box.checked) {
                let li = box.closest('li').parentElement.closest('li');
                while (li) {
                    $(':scope > label input', li).checked = true;
                    li = li.parentElement.closest('li');
                }
            }
        });
    });
})();
