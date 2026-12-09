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
    const statusLabel = board.querySelector('[data-fx-status]');

    const formatChange = (change) => `${change >= 0 ? '+' : '−'}${Math.abs(change).toFixed(2)}%`;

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
            rateLine.textContent = `1 ${from} = ${rate.toLocaleString(undefined, { maximumFractionDigits: 4 })} ${to}`;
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
                element.classList.toggle('text-mint', pair.positive);
                element.classList.toggle('text-rose-400', !pair.positive);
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

    amountInput?.addEventListener('input', convert);
    fromSelect?.addEventListener('change', convert);
    toSelect?.addEventListener('change', convert);
    board.querySelector('[data-fx-swap]')?.addEventListener('click', () => {
        if (!fromSelect || !toSelect) {
            return;
        }

        [fromSelect.value, toSelect.value] = [toSelect.value, fromSelect.value];
        convert();
    });

    convert();
    window.setInterval(refresh, 30000);
}
