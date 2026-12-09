import 'flag-icons/css/flag-icons.min.css';

const flag = (code) => {
    const span = document.createElement('span');
    span.className = code ? `fi fi-${code} fis shrink-0 rounded-full ring-1 ring-white/15` : 'shrink-0 rounded-full bg-white/10 ring-1 ring-white/15';
    Object.assign(span.style, { width: '1.5rem', height: '1.5rem', backgroundSize: 'cover', display: 'inline-block' });
    span.setAttribute('aria-hidden', 'true');

    return span;
};

const enhance = (root, index) => {
    const select = root.querySelector('[data-country-native]');

    if (!select) {
        return;
    }

    const options = Array.from(select.options)
        .filter((option) => option.value !== '')
        .map((option) => ({ value: option.value, code: option.dataset.code ?? '' }));
    const placeholder = select.options[0]?.textContent ?? 'Select a country';
    const listId = `${select.id}-list`;
    const invalid = select.getAttribute('aria-invalid') === 'true';

    const wrapper = document.createElement('div');
    wrapper.className = 'relative mt-2';
    wrapper.innerHTML = `
        <button type="button" aria-haspopup="listbox" aria-expanded="false" aria-controls="${listId}"
            class="flex h-12 w-full items-center gap-3 rounded-2xl border bg-white/5 px-3.5 text-left text-sm outline-none transition focus:border-mint focus:ring-4 focus:ring-mint/15 ${invalid ? 'border-red-400' : 'border-white/15'}">
            <span data-flag></span>
            <span data-label class="min-w-0 flex-1 truncate"></span>
            <svg class="size-4 shrink-0 text-silver/55" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
        </button>
        <div data-panel hidden class="absolute top-[calc(100%+0.45rem)] right-0 left-0 z-40 rounded-2xl border border-mint/25 bg-[#07140f] p-2 shadow-[0_18px_50px_rgba(0,0,0,0.6)]">
            <div class="relative">
                <svg class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-silver/45" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" /></svg>
                <input type="text" role="combobox" aria-autocomplete="list" aria-expanded="true" aria-controls="${listId}" aria-label="Search countries" placeholder="Search countries" autocomplete="off"
                    class="h-10 w-full rounded-xl border border-white/10 bg-white/5 pr-3 pl-9 text-sm text-white outline-none placeholder:text-white/35 focus:border-mint/60">
            </div>
            <ul id="${listId}" role="listbox" class="mt-2 max-h-64 overflow-y-auto overscroll-contain"></ul>
            <p data-empty hidden class="px-3 py-4 text-center text-sm text-silver/50">No country matches that search.</p>
        </div>`;

    select.classList.add('sr-only');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');
    root.insertBefore(wrapper, select.nextSibling);

    const button = wrapper.querySelector('button');
    root.querySelector('label')?.addEventListener('click', (event) => {
        event.preventDefault();
        button.focus();
    });

    const panel = wrapper.querySelector('[data-panel]');
    const search = wrapper.querySelector('input');
    const list = wrapper.querySelector('ul');
    const empty = wrapper.querySelector('[data-empty]');
    let visible = [];
    let active = -1;

    const render = () => {
        const current = options.find((option) => option.value === select.value);
        wrapper.querySelector('[data-flag]').replaceChildren(flag(current?.code));
        const label = wrapper.querySelector('[data-label]');
        label.textContent = current?.value ?? placeholder;
        label.classList.toggle('text-white', Boolean(current));
        label.classList.toggle('text-white/40', !current);
    };

    const highlight = (position) => {
        active = position;
        list.querySelectorAll('[role="option"]').forEach((item, itemIndex) => {
            const isActive = itemIndex === position;
            item.classList.toggle('bg-white/[0.07]', isActive);

            if (isActive) {
                search.setAttribute('aria-activedescendant', item.id);
                item.scrollIntoView({ block: 'nearest' });
            }
        });
    };

    const filter = () => {
        const term = search.value.trim().toLowerCase();
        const rank = (option) => {
            const name = option.value.toLowerCase();

            if (!term || name.startsWith(term) || option.code === term) {
                return 0;
            }

            if (name.split(/[\s(,-]+/).some((word) => word.startsWith(term))) {
                return 1;
            }

            return name.includes(term) ? 2 : 3;
        };
        visible = options
            .map((option) => ({ option, score: rank(option) }))
            .filter(({ score }) => score < 3)
            .sort((a, b) => a.score - b.score)
            .map(({ option }) => option);
        list.replaceChildren(
            ...visible.map((option, position) => {
                const item = document.createElement('li');
                item.id = `country-${index}-${option.code}`;
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(option.value === select.value));
                item.className = `flex cursor-pointer items-center gap-3 rounded-xl px-3 py-2 text-sm transition hover:bg-white/[0.07] ${option.value === select.value ? 'text-mint' : 'text-white'}`;
                const name = document.createElement('span');
                name.className = 'min-w-0 flex-1 truncate';
                name.textContent = option.value;
                item.append(flag(option.code), name);
                item.addEventListener('mousedown', (event) => event.preventDefault());
                item.addEventListener('click', () => choose(option.value));
                item.addEventListener('mousemove', () => active !== position && highlight(position));

                return item;
            }),
        );
        empty.hidden = visible.length > 0;
        highlight(visible.length ? Math.max(0, visible.findIndex((option) => option.value === select.value)) : -1);
    };

    const open = () => {
        panel.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        search.value = '';
        filter();
        search.focus();
    };

    const close = (refocus = true) => {
        if (panel.hidden) {
            return;
        }

        panel.hidden = true;
        button.setAttribute('aria-expanded', 'false');

        if (refocus) {
            button.focus();
        }
    };

    const choose = (value) => {
        select.value = value;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        render();
        close();
    };

    button.addEventListener('click', () => (panel.hidden ? open() : close()));
    button.addEventListener('keydown', (event) => {
        if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(event.key)) {
            event.preventDefault();
            open();
        } else if (event.key.length === 1 && /\S/.test(event.key)) {
            open();
        }
    });
    search.addEventListener('input', filter);
    search.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            highlight(Math.min(active + 1, visible.length - 1));
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            highlight(Math.max(active - 1, 0));
        } else if (event.key === 'Enter') {
            event.preventDefault();

            if (visible[active]) {
                choose(visible[active].value);
            }
        } else if (event.key === 'Escape') {
            event.preventDefault();
            close();
        } else if (event.key === 'Tab') {
            close(false);
        }
    });
    document.addEventListener('click', (event) => {
        if (!wrapper.contains(event.target)) {
            close(false);
        }
    });

    render();
};

document.querySelectorAll('[data-country-select]').forEach(enhance);
