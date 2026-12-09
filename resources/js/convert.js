const currencies = [
    { code: 'USD', name: 'US Dollar', kind: 'fiat' },
    { code: 'EUR', name: 'Euro', kind: 'fiat' },
    { code: 'GBP', name: 'British Pound', kind: 'fiat' },
    { code: 'BTC', name: 'Bitcoin', kind: 'crypto' },
    { code: 'ETH', name: 'Ethereum', kind: 'crypto' },
    { code: 'USDC', name: 'USD Coin', kind: 'crypto' },
];

const decimals = {
    USD: 2,
    EUR: 2,
    GBP: 2,
    BTC: 8,
    ETH: 6,
    USDC: 2,
};

const desk = document.querySelector('[data-convert-desk]');

if (desk instanceof HTMLElement) {
    const amountInput = desk.querySelector('[data-convert-amount]');
    const fromSelect = mountPicker(desk.querySelector('[data-convert-from]'));
    const toSelect = mountPicker(desk.querySelector('[data-convert-to]'));
    const output = desk.querySelector('[data-convert-output]');
    const pairLabel = desk.querySelector('[data-convert-pair]');
    const status = desk.querySelector('[data-rate-status]');
    const caption = desk.querySelector('[data-chart-caption]');
    const canvas = desk.querySelector('[data-convert-chart]');
    const toast = document.querySelector('[data-convert-toast]');
    const toastCopy = document.querySelector('[data-convert-toast-copy]');

    let book = readBook(desk.dataset.book);
    let chart = null;
    let toastTimer = 0;

    const quote = () => {
        if (! (amountInput instanceof HTMLInputElement) || ! fromSelect || ! toSelect || ! (output instanceof HTMLElement)) {
            return null;
        }

        const amount = Number(amountInput.value);
        const from = fromSelect.value;
        const to = toSelect.value;
        const fromRate = book.rates[from];
        const toRate = book.rates[to];

        if (! Number.isFinite(amount) || amount < 0 || ! fromRate || ! toRate) {
            output.textContent = '—';

            return null;
        }

        const received = (amount / fromRate) * toRate;
        output.textContent = formatAmount(received, to);
        output.classList.remove('is-fresh');
        void output.offsetWidth;
        output.classList.add('is-fresh');

        if (pairLabel instanceof HTMLElement) {
            const unit = (1 / fromRate) * toRate;
            pairLabel.textContent = `1 ${from} = ${formatAmount(unit, to)} ${to}`;
        }

        return { amount, from, to, received };
    };

    const paintChart = () => {
        if (! (canvas instanceof HTMLCanvasElement) || ! fromSelect || ! toSelect || typeof window.Chart === 'undefined') {
            return;
        }

        const from = fromSelect.value;
        const to = toSelect.value;
        const spot = (1 / book.rates[from]) * book.rates[to];
        const labels = recentDays();
        const values = simulatedPath(from + to, spot);

        if (caption instanceof HTMLElement) {
            caption.textContent = `Simulated 7-day path for ${from}/${to}, last point is the live quote`;
        }

        const pairPill = desk.querySelector('[data-chart-pair-label]');

        if (pairPill instanceof HTMLElement) {
            pairPill.textContent = `${from}/${to}`;
        }

        const context = canvas.getContext('2d');

        if (! context) {
            return;
        }

        const gradient = context.createLinearGradient(0, 0, 0, canvas.parentElement?.clientHeight || 320);
        gradient.addColorStop(0, 'rgba(57, 255, 20, 0.55)');
        gradient.addColorStop(0.45, 'rgba(0, 255, 171, 0.16)');
        gradient.addColorStop(1, 'rgba(0, 255, 171, 0)');

        const tick = {
            color: '#8aa399',
            font: { family: 'Plus Jakarta Sans', size: 11 },
            maxRotation: 0,
        };

        const data = {
            labels,
            datasets: [{
                data: values,
                borderColor: '#39FF14',
                backgroundColor: gradient,
                borderWidth: 2.5,
                fill: true,
                tension: 0.42,
                pointRadius: (context) => (context.dataIndex === values.length - 1 ? 5 : 0),
                pointBackgroundColor: '#39FF14',
                pointBorderColor: '#041910',
                pointBorderWidth: 2,
                pointHoverRadius: 6,
                pointHoverBackgroundColor: '#00FFAB',
            }],
        };

        const options = {
            responsive: true,
            maintainAspectRatio: false,
            layout: {
                padding: { top: 8, right: 8, bottom: 4, left: 4 },
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#041910',
                    borderColor: 'rgba(0, 255, 171, 0.35)',
                    borderWidth: 1,
                    callbacks: {
                        label: (item) => formatAmount(item.parsed.y, to),
                    },
                },
            },
            scales: {
                x: {
                    ticks: { ...tick, padding: 10 },
                    grid: { color: 'rgba(0, 255, 171, 0.1)', drawTicks: false },
                    border: { display: false },
                },
                y: {
                    grace: '14%',
                    afterFit(scale) {
                        scale.width += 22;
                    },
                    ticks: {
                        ...tick,
                        padding: 8,
                        maxTicksLimit: 6,
                        callback: (value) => formatAmount(Number(value), to),
                    },
                    grid: { color: 'rgba(0, 255, 171, 0.1)', drawTicks: false },
                    border: { display: false },
                },
            },
        };

        if (chart) {
            chart.data = data;
            chart.options = options;
            chart.update();

            return;
        }

        chart = new window.Chart(canvas, { type: 'line', data, options });
    };

    const refresh = async () => {
        try {
            const response = await fetch(desk.dataset.ratesUrl ?? '', {
                headers: { Accept: 'application/json' },
            });

            if (! response.ok) {
                throw new Error('Book unavailable');
            }

            book = readBook(JSON.stringify(await response.json()));

            if (status instanceof HTMLElement) {
                status.textContent = book.source === 'coinbase' ? 'Coinbase book · live' : 'Indicative book';
            }
        } catch {
            if (status instanceof HTMLElement) {
                status.textContent = 'Indicative book';
            }
        }

        quote();
        paintChart();
    };

    const showToast = (message) => {
        if (! (toast instanceof HTMLElement) || ! (toastCopy instanceof HTMLElement)) {
            return;
        }

        toastCopy.textContent = message;
        toast.classList.add('is-visible');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 4200);
    };

    const routeOrder = async (verb) => {
        const result = quote();

        if (! result || result.amount === 0) {
            showToast('Enter an amount before routing an order through the Emerald Liquidity Engine.');

            return;
        }

        if (desk.dataset.authenticated !== '1' || verb !== 'Conversion') {
            const sent = formatAmount(result.amount, result.from);
            const received = formatAmount(result.received, result.to);
            showToast(`Order routing through Emerald Liquidity Engine... ${verb} of ${sent} ${result.from} to ${received} ${result.to} successful.`);

            return;
        }

        const custodyAssets = ['BTC', 'ETH', 'USDC'];
        const settlesWithCustody = desk.dataset.custody === '1'
            && (custodyAssets.includes(result.from) || custodyAssets.includes(result.to));

        try {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
            const headers = {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
            };
            const payloadBody = JSON.stringify({
                amount: amountInput instanceof HTMLInputElement ? amountInput.value.trim() : result.amount,
                from: result.from,
                to: result.to,
            });
            const response = settlesWithCustody
                ? await settleCustodyQuote(desk.dataset.quoteUrl ?? '', desk.dataset.settleBase ?? '', headers, payloadBody)
                : await fetch(desk.dataset.convertUrl ?? '', {
                    method: 'POST',
                    headers,
                    body: payloadBody,
                });
            const payload = await response.json();

            if (! response.ok) {
                showToast(payload.message ?? 'The preview book could not record that conversion.');

                return;
            }

            showToast(payload.message ?? 'Preview book updated.');
        } catch {
            showToast('The preview book could not record that conversion.');
        }
    };

    const settleCustodyQuote = async (quoteUrl, settleBase, headers, payloadBody) => {
        const quoted = await fetch(quoteUrl, {
            method: 'POST',
            headers,
            body: payloadBody,
        });

        if (! quoted.ok) {
            return quoted;
        }

        const quote = await quoted.json();

        return fetch(`${settleBase}/${quote.id}/settle`, {
            method: 'POST',
            headers,
            body: JSON.stringify({}),
        });
    };

    amountInput?.addEventListener('input', () => {
        quote();
    });
    fromSelect?.addEventListener('change', () => {
        quote();
        paintChart();
    });
    toSelect?.addEventListener('change', () => {
        quote();
        paintChart();
    });
    desk.querySelector('[data-convert-swap]')?.addEventListener('click', (event) => {
        if (! fromSelect || ! toSelect) {
            return;
        }

        const button = event.currentTarget;

        if (button instanceof HTMLElement) {
            button.classList.remove('swap-spin');
            void button.offsetWidth;
            button.classList.add('swap-spin');
        }

        const next = fromSelect.value;
        fromSelect.value = toSelect.value;
        toSelect.value = next;
        quote();
        paintChart();
    });
    desk.querySelector('[data-convert-execute]')?.addEventListener('click', () => routeOrder('Conversion'));
    desk.querySelector('[data-convert-transfer]')?.addEventListener('click', () => routeOrder('Transfer'));

    if (status instanceof HTMLElement) {
        status.textContent = book.source === 'coinbase' ? 'Coinbase book · live' : 'Indicative book';
    }

    quote();
    paintChart();
    window.setInterval(refresh, 10000);
}

function mountPicker(root) {
    if (! (root instanceof HTMLElement)) {
        return null;
    }

    const initial = currencies.some((currency) => currency.code === root.dataset.initial)
        ? root.dataset.initial
        : 'USD';

    const inset = root.hasAttribute('data-picker-inset');

    root.className = inset ? 'relative shrink-0' : 'relative';
    root.dataset.value = initial;
    root.innerHTML = `
        <button type="button" data-picker-toggle aria-haspopup="listbox" aria-expanded="false" class="${inset
            ? 'flex h-10 items-center gap-1.5 rounded-xl px-2 text-sm font-semibold text-white outline-none transition hover:bg-white/5'
            : 'flex h-14 w-full items-center gap-2 rounded-2xl border border-white/10 bg-black/40 px-3 text-sm font-semibold text-white outline-none transition hover:border-mint/50 focus:border-mint'}">
            <span data-picker-mark class="shrink-0"></span>
            <span data-picker-code class="min-w-0 text-left"></span>
            <svg class="size-3.5 shrink-0 text-silver/60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" /></svg>
        </button>
        <ul data-picker-menu role="listbox" hidden class="currency-menu absolute top-[calc(100%+0.4rem)] right-0 z-30 w-64 overflow-hidden rounded-2xl border border-mint/20 bg-[#07140f]/95 p-1.5 shadow-[0_18px_50px_rgba(0,0,0,0.45)] backdrop-blur"></ul>
    `;

    const toggle = root.querySelector('[data-picker-toggle]');
    const menu = root.querySelector('[data-picker-menu]');
    const mark = root.querySelector('[data-picker-mark]');
    const code = root.querySelector('[data-picker-code]');

    const paint = () => {
        const currency = currencies.find((item) => item.code === root.dataset.value) ?? currencies[0];

        if (mark instanceof HTMLElement) {
            mark.innerHTML = currencyMark(currency.code);
        }

        if (code instanceof HTMLElement) {
            code.textContent = currency.code;
        }

        menu?.querySelectorAll('[data-code]').forEach((option) => {
            const selected = option instanceof HTMLElement && option.dataset.code === currency.code;
            option.classList.toggle('bg-mint/10', selected);
            option.classList.toggle('text-mint', selected);
            option.setAttribute('aria-selected', selected ? 'true' : 'false');
        });
    };

    const close = () => {
        if (! (menu instanceof HTMLElement) || ! (toggle instanceof HTMLButtonElement)) {
            return;
        }

        menu.hidden = true;
        menu.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
    };

    const open = () => {
        document.querySelectorAll('[data-picker-menu]').forEach((other) => {
            if (other !== menu && other instanceof HTMLElement) {
                other.hidden = true;
                other.classList.remove('is-open');
            }
        });

        if (! (menu instanceof HTMLElement) || ! (toggle instanceof HTMLButtonElement)) {
            return;
        }

        menu.hidden = false;
        menu.classList.add('is-open');
        toggle.setAttribute('aria-expanded', 'true');
    };

    currencies.forEach((currency) => {
        const option = document.createElement('li');
        option.dataset.code = currency.code;
        option.setAttribute('role', 'option');
        option.className = 'flex cursor-pointer items-center gap-3 rounded-xl px-2.5 py-2 text-sm text-white transition hover:bg-white/5';
        option.innerHTML = `${currencyMark(currency.code)}<span class="min-w-0"><span class="block font-semibold">${currency.code}</span><span class="block text-xs text-silver/55">${currency.name}</span></span>`;
        option.addEventListener('click', () => {
            root.value = currency.code;
            close();
        });
        menu?.append(option);
    });

    toggle?.addEventListener('click', () => {
        if (menu instanceof HTMLElement && menu.hidden) {
            open();

            return;
        }

        close();
    });

    Object.defineProperty(root, 'value', {
        get() {
            return root.dataset.value ?? 'USD';
        },
        set(next) {
            if (! currencies.some((currency) => currency.code === next)) {
                return;
            }

            root.dataset.value = next;
            paint();
            root.dispatchEvent(new Event('change'));
        },
    });

    paint();

    return root;
}

document.addEventListener('click', (event) => {
    const target = event.target;

    if (target instanceof Element && target.closest('[data-convert-from], [data-convert-to]')) {
        return;
    }

    document.querySelectorAll('[data-picker-menu]').forEach((menu) => {
        if (menu instanceof HTMLElement) {
            menu.hidden = true;
            menu.classList.remove('is-open');
        }
    });
    document.querySelectorAll('[data-picker-toggle]').forEach((toggle) => {
        toggle.setAttribute('aria-expanded', 'false');
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    document.querySelectorAll('[data-picker-menu]').forEach((menu) => {
        if (menu instanceof HTMLElement) {
            menu.hidden = true;
            menu.classList.remove('is-open');
        }
    });
});

function currencyMark(code) {
    if (code === 'USD') {
        return flagUs();
    }

    if (code === 'EUR') {
        return flagEu();
    }

    if (code === 'GBP') {
        return flagGb();
    }

    if (code === 'BTC') {
        return '<span class="inline-flex size-6 items-center justify-center rounded-full bg-amber-400 text-xs font-bold text-black">₿</span>';
    }

    if (code === 'ETH') {
        return '<span class="inline-flex size-6 items-center justify-center rounded-full bg-indigo-400 text-white"><svg class="size-3.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2 5 12.2 12 16l7-3.8L12 2Zm0 15.2L5.2 13.4 12 22l6.8-8.6L12 17.2Z"/></svg></span>';
    }

    return '<span class="inline-flex size-6 items-center justify-center rounded-full bg-emerald-500 text-[11px] font-bold text-white">$</span>';
}

function flagUs() {
    return `<svg class="h-4 w-6 overflow-hidden rounded-[3px] shadow-[0_0_0_1px_rgba(255,255,255,0.18)]" viewBox="0 0 24 16" aria-hidden="true">
        <rect width="24" height="16" fill="#b22234"/>
        <path d="M0 2h24M0 6h24M0 10h24M0 14h24" stroke="#fff" stroke-width="1.3"/>
        <rect width="10" height="8.4" fill="#3c3b6e"/>
    </svg>`;
}

function flagEu() {
    return `<svg class="h-4 w-6 overflow-hidden rounded-[3px] shadow-[0_0_0_1px_rgba(255,255,255,0.18)]" viewBox="0 0 24 16" aria-hidden="true">
        <rect width="24" height="16" fill="#003399"/>
        <g fill="#fc0">
            <circle cx="12" cy="3.1" r="0.7"/><circle cx="14.6" cy="3.8" r="0.7"/><circle cx="16.4" cy="5.8" r="0.7"/>
            <circle cx="16.4" cy="8.4" r="0.7"/><circle cx="14.6" cy="10.4" r="0.7"/><circle cx="12" cy="11.1" r="0.7"/>
            <circle cx="9.4" cy="10.4" r="0.7"/><circle cx="7.6" cy="8.4" r="0.7"/><circle cx="7.6" cy="5.8" r="0.7"/>
            <circle cx="9.4" cy="3.8" r="0.7"/><circle cx="12" cy="7.1" r="0.45"/>
        </g>
    </svg>`;
}

function flagGb() {
    return `<svg class="h-4 w-6 overflow-hidden rounded-[3px] shadow-[0_0_0_1px_rgba(255,255,255,0.18)]" viewBox="0 0 60 40" aria-hidden="true">
        <rect width="60" height="40" fill="#012169"/>
        <path d="M0 0 L60 40 M60 0 L0 40" stroke="#fff" stroke-width="10"/>
        <path d="M0 0 L60 40 M60 0 L0 40" stroke="#C8102E" stroke-width="6"/>
        <path d="M30 0 V40 M0 20 H60" stroke="#fff" stroke-width="16"/>
        <path d="M30 0 V40 M0 20 H60" stroke="#C8102E" stroke-width="9"/>
    </svg>`;
}

function readBook(raw) {
    const fallback = {
        source: 'fallback',
        rates: { USD: 1, EUR: 0.92, GBP: 0.78, BTC: 0.00001485, ETH: 0.00031, USDC: 1 },
    };

    try {
        const parsed = JSON.parse(raw ?? '');

        if (! parsed || typeof parsed.rates !== 'object' || parsed.rates === null) {
            return fallback;
        }

        return {
            source: typeof parsed.source === 'string' ? parsed.source : 'fallback',
            rates: parsed.rates,
        };
    } catch {
        return fallback;
    }
}

function formatAmount(value, currency) {
    const places = decimals[currency] ?? 2;

    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: Math.min(2, places),
        maximumFractionDigits: places,
    }).format(value);
}

function recentDays() {
    const labels = [];
    const today = new Date();

    for (let offset = 6; offset >= 0; offset -= 1) {
        const day = new Date(today);
        day.setDate(today.getDate() - offset);
        labels.push(day.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
    }

    return labels;
}

function simulatedPath(pair, spot) {
    let seed = 0;

    for (const character of pair) {
        seed = (seed * 33 + character.charCodeAt(0)) % 997;
    }

    return Array.from({ length: 7 }, (_, index) => {
        if (index === 6) {
            return spot;
        }

        const wave = Math.sin((seed + index) * 1.35) * 0.018;

        return spot * (0.94 + index * 0.008 + wave);
    });
}
