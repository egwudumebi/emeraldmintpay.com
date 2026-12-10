const board = document.querySelector('[data-fx-board]');

if (board) {
    const initial = board.querySelector('[data-fx-initial]');
    let state = initial ? JSON.parse(initial.textContent) : { pairs: [] };

    const endpoint = board.dataset.fxEndpoint;
    const amountInput = board.querySelector('[data-fx-amount]');
    const fromSelect = board.querySelector('[data-fx-from]');
    const toSelect = board.querySelector('[data-fx-to]');
    const result = board.querySelector('[data-fx-result]');
    const rateLine = board.querySelector('[data-fx-rate-line]');
    const inverseLine = board.querySelector('[data-fx-inverse-line]');
    const statusLabel = board.querySelector('[data-fx-status]');

    const formatChange = (change) => `${change >= 0 ? '▲' : '▼'} ${Math.abs(change).toFixed(2)}%`;
    const formatRate = (rate) => rate.toLocaleString(undefined, { maximumFractionDigits: rate >= 100 ? 2 : 4 });

    /** Units of each currency per one US dollar, derived from the board's pairs. */
    const perDollar = () => {
        const units = { USD: 1 };

        state.pairs.forEach((pair) => {
            if (pair.base === 'USD') {
                units[pair.quote] = pair.rate;
            } else if (pair.quote === 'USD') {
                units[pair.base] = 1 / pair.rate;
            }
        });

        return units;
    };

    const convert = () => {
        if (!amountInput || !fromSelect || !toSelect || !result) {
            return;
        }

        const units = perDollar();
        const from = fromSelect.value;
        const to = toSelect.value;
        const amount = Number.parseFloat(amountInput.value);

        if (!units[from] || !units[to] || Number.isNaN(amount)) {
            result.textContent = '—';
            return;
        }

        const rate = units[to] / units[from];
        const formatter = new Intl.NumberFormat(undefined, { style: 'currency', currency: to });

        result.textContent = formatter.format(amount * rate);

        if (rateLine) {
            rateLine.textContent = `1 ${from} = ${formatRate(rate)} ${to}`;
        }

        if (inverseLine) {
            inverseLine.textContent = `1 ${to} = ${formatRate(1 / rate)} ${from}`;
        }
    };

    const flash = (element, direction) => {
        element.classList.remove('is-up', 'is-down');

        if (direction === 0) {
            return;
        }

        element.classList.add(direction > 0 ? 'is-up' : 'is-down');
        window.setTimeout(() => element.classList.remove('is-up', 'is-down'), 1400);
    };

    const render = (next) => {
        const previous = Object.fromEntries(state.pairs.map((pair) => [pair.pair, pair.rate]));

        next.pairs.forEach((pair) => {
            const direction = previous[pair.pair] === undefined ? 0 : Math.sign(pair.rate - previous[pair.pair]);

            document.querySelectorAll(`[data-fx-rate="${pair.pair}"], [data-fx-tile="${pair.pair}"]`).forEach((element) => {
                element.textContent = pair.display;
                flash(element, direction);
            });

            document.querySelectorAll(`[data-fx-change="${pair.pair}"]`).forEach((element) => {
                element.textContent = formatChange(pair.change);
                element.classList.toggle('bg-[#10B981]/12', pair.positive);
                element.classList.toggle('text-[#34D399]', pair.positive);
                element.classList.toggle('bg-rose-500/12', !pair.positive);
                element.classList.toggle('text-rose-300', !pair.positive);
            });

            document.querySelectorAll(`[data-fx-tile-change="${pair.pair}"]`).forEach((element) => {
                element.textContent = `${pair.positive ? '▲' : '▼'} ${Math.abs(pair.change).toFixed(2)}% today`;
            });
        });

        if (statusLabel) {
            const time = new Date(next.quoted_at);
            const label = next.source === 'live' ? 'Live' : 'Indicative';
            statusLabel.textContent = `${label} · updated ${time.toISOString().slice(11, 19)} UTC`;
        }

        state = next;
        convert();
    };

    const refresh = async () => {
        if (document.hidden || !endpoint) {
            return;
        }

        try {
            const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });

            if (response.ok) {
                render(await response.json());
            }
        } catch {
            // Keep the last board on a network blip; the next poll will retry.
        }
    };

    /** Mirror a hidden <select> onto its flag picker button and listbox. */
    const syncPicker = (select) => {
        const picker = select?.closest('[data-fx-picker]');

        if (!picker) {
            return;
        }

        const code = select.value;
        const option = picker.querySelector(`[data-fx-picker-option="${code}"]`);
        const flag = option?.querySelector('[data-fx-option-flag]');

        picker.querySelector('[data-fx-picker-code]').textContent = code;

        if (flag) {
            picker.querySelector('[data-fx-picker-flag]').innerHTML = flag.innerHTML;
        }

        picker.querySelectorAll('[data-fx-picker-option]').forEach((choice) => {
            const selected = choice.dataset.fxPickerOption === code;
            choice.setAttribute('aria-selected', selected ? 'true' : 'false');
            choice.classList.toggle('bg-white/[0.06]', selected);
        });
    };

    const closePickers = (except = null) => {
        board.querySelectorAll('[data-fx-picker]').forEach((picker) => {
            if (picker === except) {
                return;
            }

            picker.querySelector('[data-fx-picker-menu]')?.classList.add('hidden');
            picker.querySelector('[data-fx-picker-toggle]')?.setAttribute('aria-expanded', 'false');
        });
    };

    const choose = (select, code) => {
        if (!select || select.value === code) {
            return;
        }

        select.value = code;
        syncPicker(select);
        convert();
    };

    board.querySelectorAll('[data-fx-picker]').forEach((picker) => {
        const select = picker.querySelector('select');
        const toggle = picker.querySelector('[data-fx-picker-toggle]');
        const menu = picker.querySelector('[data-fx-picker-menu]');

        toggle?.addEventListener('click', () => {
            const opening = menu.classList.contains('hidden');
            closePickers(picker);
            menu.classList.toggle('hidden', !opening);
            toggle.setAttribute('aria-expanded', opening ? 'true' : 'false');
        });

        picker.querySelectorAll('[data-fx-picker-option]').forEach((choice) => {
            choice.addEventListener('click', () => {
                choose(select, choice.dataset.fxPickerOption);
                closePickers();
            });
        });

        select?.addEventListener('change', () => {
            syncPicker(select);
            convert();
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-fx-picker]')) {
            closePickers();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closePickers();
        }
    });

    board.querySelectorAll('[data-fx-pick]').forEach((row) => {
        row.addEventListener('click', () => {
            const [base, quote] = row.dataset.fxPick.split(':');
            choose(fromSelect, base);
            choose(toSelect, quote);
            board.querySelector('[data-fx-converter]')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    });

    amountInput?.addEventListener('input', convert);
    board.querySelector('[data-fx-swap]')?.addEventListener('click', () => {
        if (!fromSelect || !toSelect) {
            return;
        }

        [fromSelect.value, toSelect.value] = [toSelect.value, fromSelect.value];
        syncPicker(fromSelect);
        syncPicker(toSelect);
        convert();
    });

    convert();
    window.setInterval(refresh, 30000);
}

const revealables = document.querySelectorAll('[data-reveal]');

if (revealables.length > 0) {
    if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        revealables.forEach((element) => element.classList.add('is-revealed'));
    } else {
        document.documentElement.classList.add('reveal-ready');

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });

        revealables.forEach((element) => observer.observe(element));
    }
}
