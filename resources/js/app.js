const nav = document.querySelector('[data-site-nav]');
const toggle = document.querySelector('[data-nav-toggle]');
const panel = document.querySelector('[data-nav-panel]');

if (nav) {
    const syncNav = () => {
        nav.classList.toggle('is-scrolled', window.scrollY > 12);
    };

    syncNav();
    window.addEventListener('scroll', syncNav, { passive: true });
}

if (toggle instanceof HTMLButtonElement && panel instanceof HTMLElement) {
    toggle.addEventListener('click', () => {
        const isOpen = toggle.getAttribute('aria-expanded') === 'true';

        toggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        panel.classList.toggle('hidden', isOpen);
    });

    panel.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            toggle.setAttribute('aria-expanded', 'false');
            panel.classList.add('hidden');
        });
    });
}

const menus = [...document.querySelectorAll('[data-menu]')];

const closeMenus = (except = null) => {
    menus.forEach((menu) => {
        if (menu === except) {
            return;
        }

        menu.classList.remove('is-open');
        menu.querySelector('[data-menu-button]')?.setAttribute('aria-expanded', 'false');
    });
};

menus.forEach((menu) => {
    const button = menu.querySelector('[data-menu-button]');
    const items = () => [...menu.querySelectorAll('[role="menuitem"]')];

    button?.addEventListener('click', (event) => {
        event.stopPropagation();
        const open = ! menu.classList.contains('is-open');
        closeMenus(menu);
        menu.classList.toggle('is-open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    menu.addEventListener('keydown', (event) => {
        const list = items();
        const index = list.indexOf(document.activeElement);

        if (event.key === 'Escape') {
            closeMenus();
            button?.focus();
        } else if (event.key === 'ArrowDown' && list.length) {
            event.preventDefault();

            if (! menu.classList.contains('is-open')) {
                button?.click();
            }

            list[(index + 1) % list.length].focus();
        } else if (event.key === 'ArrowUp' && list.length) {
            event.preventDefault();
            list[(index - 1 + list.length) % list.length].focus();
        }
    });
});

document.addEventListener('click', (event) => {
    if (! (event.target instanceof Element) || ! event.target.closest('[data-menu-panel]')) {
        closeMenus();
    }
});

const deskToggle = document.querySelector('[data-desk-toggle]');
const deskPanel = document.querySelector('[data-desk-panel]');
const deskBackdrop = document.querySelector('[data-desk-backdrop]');

if (deskToggle instanceof HTMLButtonElement && deskPanel instanceof HTMLElement) {
    const setDeskOpen = (open) => {
        deskPanel.classList.toggle('is-open', open);
        deskToggle.setAttribute('aria-expanded', open ? 'true' : 'false');

        if (deskBackdrop instanceof HTMLElement) {
            deskBackdrop.classList.toggle('hidden', ! open);
        }
    };

    deskToggle.addEventListener('click', () => {
        setDeskOpen(deskToggle.getAttribute('aria-expanded') !== 'true');
    });

    deskBackdrop?.addEventListener('click', () => {
        setDeskOpen(false);
    });

    deskPanel.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            setDeskOpen(false);
        });
    });
}

document.addEventListener('click', (event) => {
    const target = event.target;

    if (! (target instanceof Element)) {
        return;
    }

    const dismissButton = target.closest('[data-dismiss]');

    if (dismissButton) {
        const banner = dismissButton.closest('[data-dismissible]');

        if (banner instanceof HTMLElement) {
            const group = banner.closest('[data-dismiss-group]');
            banner.remove();

            if (group instanceof HTMLElement && group.querySelectorAll('[data-dismissible]').length === 0) {
                group.remove();
            }
        }

        return;
    }

    const swapButton = target.closest('[data-swap-accounts]');

    if (swapButton) {
        const form = swapButton.closest('[data-move-form]');
        const fromSelect = form?.querySelector('[data-move-from]');
        const toSelect = form?.querySelector('[data-move-to]');

        if (fromSelect instanceof HTMLSelectElement && toSelect instanceof HTMLSelectElement) {
            const previousFrom = fromSelect.value;
            fromSelect.value = toSelect.value;
            toSelect.value = previousFrom;
            fromSelect.dispatchEvent(new CustomEvent('custom-select:sync'));
            toSelect.dispatchEvent(new CustomEvent('custom-select:sync'));
        }

        return;
    }

    const paymentPresetButton = target.closest('[data-payment-preset]');

    if (paymentPresetButton instanceof HTMLElement) {
        const form = paymentPresetButton.closest('[data-payment-form]');
        const amountInput = form?.querySelector('[data-payment-amount]');

        if (amountInput instanceof HTMLInputElement) {
            amountInput.value = paymentPresetButton.dataset.paymentPreset ?? '';
            amountInput.focus();
        }

        return;
    }

    const quickAmountButton = target.closest('[data-quick-amount]');

    if (quickAmountButton instanceof HTMLElement) {
        const form = quickAmountButton.closest('[data-move-form]');
        const amountInput = form?.querySelector('[data-move-amount]');

        if (amountInput instanceof HTMLInputElement) {
            amountInput.value = quickAmountButton.dataset.quickAmount ?? '';
            amountInput.focus();
        }

        return;
    }

    const ceilingPresetButton = target.closest('[data-ceiling-preset]');

    if (ceilingPresetButton instanceof HTMLElement) {
        const form = ceilingPresetButton.closest('[data-issue-card-form]');
        const ceilingInput = form?.querySelector('[data-ceiling-input]');

        if (ceilingInput instanceof HTMLInputElement) {
            ceilingInput.value = ceilingPresetButton.dataset.ceilingPreset ?? '';
            ceilingInput.focus();
        }

        return;
    }

    const networkTab = target.closest('[data-network-tab]');

    if (networkTab instanceof HTMLButtonElement) {
        const container = networkTab.closest('[data-card-network-tabs]');
        const chosen = networkTab.dataset.networkTab;

        if (container && chosen) {
            container.querySelectorAll('[data-network-tab]').forEach((tab) => {
                const active = tab.getAttribute('data-network-tab') === chosen;
                tab.classList.toggle('bg-desk-navy', active);
                tab.classList.toggle('text-white', active);
                tab.classList.toggle('text-slate-600', ! active);
            });

            container.querySelectorAll('[data-network-panel]').forEach((panel) => {
                const match = panel.getAttribute('data-network-panel') === chosen;
                panel.classList.toggle('hidden', ! match);
                panel.classList.toggle('flex', match);
            });
        }

        return;
    }

    const copyButton = target.closest('[data-card-copy]');

    if (copyButton instanceof HTMLButtonElement) {
        event.stopPropagation();
        const pan = copyButton.dataset.cardCopy ?? '';

        if (pan && navigator.clipboard) {
            navigator.clipboard.writeText(pan.replace(/\s+/g, '')).catch(() => {});
        }

        const originalText = copyButton.textContent;
        copyButton.textContent = 'Copied!';
        setTimeout(() => {
            copyButton.textContent = originalText;
        }, 1400);

        return;
    }

    const setCardFlipped = (widget, flipped) => {
        const inner = widget.querySelector('[data-card-inner]');
        const flipLabel = widget.querySelector('[data-flip-label]');

        if (inner instanceof HTMLElement) {
            inner.classList.toggle('[transform:rotateY(180deg)]', flipped);
            widget.dataset.flipped = flipped ? 'true' : 'false';
        }

        if (flipLabel instanceof HTMLElement) {
            flipLabel.textContent = flipped ? 'Front view' : 'Flip card';
        }
    };

    const setCardRevealed = (widget, revealed) => {
        widget.dataset.revealed = revealed ? 'true' : 'false';

        const panEl = widget.querySelector('[data-card-pan]');
        const backPanEl = widget.querySelector('[data-card-back-pan]');
        const expEl = widget.querySelector('[data-card-exp]');
        const cvvEl = widget.querySelector('[data-card-cvv]');
        const revealBtn = widget.querySelector('[data-card-reveal-btn]');
        const revealLabel = widget.querySelector('[data-reveal-label]');

        [panEl, backPanEl, expEl, cvvEl].forEach((el) => {
            if (el instanceof HTMLElement) {
                el.textContent = (revealed ? el.dataset.full : el.dataset.masked) ?? '';
            }
        });

        if (revealBtn instanceof HTMLButtonElement) {
            revealBtn.setAttribute('aria-pressed', revealed ? 'true' : 'false');
            revealBtn.classList.toggle('border-desk-teal', revealed);
            revealBtn.classList.toggle('text-desk-teal', revealed);
        }

        if (revealLabel instanceof HTMLElement) {
            revealLabel.textContent = revealed ? 'Hide details' : 'Show details';
        }
    };

    const flipBtn = target.closest('[data-card-flip-btn]');
    const cardSurface = target.closest('[data-bank-card]');

    if (flipBtn || cardSurface) {
        const widget = (flipBtn ?? cardSurface)?.closest('[data-card-widget]');

        if (widget instanceof HTMLElement) {
            const nextFlipped = widget.dataset.flipped !== 'true';
            setCardFlipped(widget, nextFlipped);
        }

        return;
    }

    const revealBtn = target.closest('[data-card-reveal-btn]');

    if (revealBtn) {
        const widget = revealBtn.closest('[data-card-widget]');

        if (widget instanceof HTMLElement) {
            const nextRevealed = widget.dataset.revealed !== 'true';
            setCardRevealed(widget, nextRevealed);

            if (nextRevealed && widget.dataset.flipped !== 'true') {
                setCardFlipped(widget, true);
            }
        }
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') {
        return;
    }

    const target = event.target;

    if (target instanceof HTMLElement && target.hasAttribute('data-bank-card')) {
        event.preventDefault();
        target.click();
    }
});

const slider = document.querySelector('[data-hero-slider]');

if (slider instanceof HTMLElement) {
    const pair = slider.querySelector('[data-hero-pair]');
    const price = slider.querySelector('[data-hero-price]');
    const change = slider.querySelector('[data-hero-change]');
    const dots = [...slider.querySelectorAll('[data-hero-dot]')];
    const total = new Set(dots.map((dot) => dot.dataset.index)).size;
    let current = 0;

    const show = (next) => {
        current = (next + total) % total;
        const source = dots.find((dot) => Number(dot.dataset.index) === current);

        if (source instanceof HTMLElement && pair && price && change) {
            pair.textContent = source.dataset.pair ?? '';
            price.textContent = source.dataset.price ?? '';
            change.textContent = source.dataset.change ?? '';
        }

        dots.forEach((dot) => {
            const active = Number(dot.dataset.index) === current;
            dot.classList.toggle('text-mint', active);
            dot.classList.toggle('text-white/35', !active);
            dot.setAttribute('aria-current', active ? 'true' : 'false');
        });
    };

    slider.querySelectorAll('[data-hero-prev]').forEach((button) => {
        button.addEventListener('click', () => show(current - 1));
    });

    slider.querySelectorAll('[data-hero-next]').forEach((button) => {
        button.addEventListener('click', () => show(current + 1));
    });

    dots.forEach((dot) => {
        dot.addEventListener('click', () => show(Number(dot.dataset.index)));
    });
}

const parseOptionParts = (rawText) => {
    const text = (rawText ?? '').trim().replace(/\s+/g, ' ');
    const dashIndex = text.indexOf(' — ');

    if (dashIndex !== -1) {
        return {
            primary: text.slice(0, dashIndex).trim(),
            badge: text.slice(dashIndex + 3).trim(),
        };
    }

    const dotIndex = text.indexOf(' · ');

    if (dotIndex !== -1) {
        return {
            primary: text.slice(0, dotIndex).trim(),
            badge: text.slice(dotIndex + 3).trim(),
        };
    }

    return { primary: text, badge: '' };
};

const closeAllCustomSelects = (exceptWrapper = null) => {
    document.querySelectorAll('[data-custom-select]').forEach((wrapper) => {
        if (wrapper === exceptWrapper || ! (wrapper instanceof HTMLElement)) {
            return;
        }

        const menu = wrapper.querySelector('[data-select-menu]');
        const trigger = wrapper.querySelector('[data-select-trigger]');
        const chevron = wrapper.querySelector('[data-select-chevron]');

        if (menu instanceof HTMLElement) {
            menu.classList.add('hidden');
        }

        if (trigger instanceof HTMLButtonElement) {
            trigger.setAttribute('aria-expanded', 'false');
        }

        if (chevron instanceof Element) {
            chevron.classList.remove('rotate-180');
        }
    });
};

const initCustomSelects = () => {
    document.querySelectorAll('select:not([data-native-select])').forEach((select) => {
        if (! (select instanceof HTMLSelectElement) || select.dataset.customized === 'true') {
            return;
        }

        select.dataset.customized = 'true';
        const isEmbeddedMove = select.hasAttribute('data-move-from') || select.hasAttribute('data-move-to');
        const hasError = select.classList.contains('border-red-400');
        const isDark = select.closest('[data-select-theme="dark"]') !== null;

        select.classList.add('sr-only', 'pointer-events-none');
        select.tabIndex = -1;

        const wrapper = document.createElement('div');
        wrapper.setAttribute('data-custom-select', '');
        wrapper.className = isDark ? 'relative mt-2 w-full' : 'relative mt-1.5 w-full';

        select.parentNode?.insertBefore(wrapper, select);
        wrapper.appendChild(select);

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.setAttribute('data-select-trigger', '');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');

        if (isDark) {
            trigger.className = `flex h-12 w-full items-center justify-between gap-2.5 rounded-2xl border bg-white/5 px-4 text-left text-sm text-white outline-none transition hover:border-white/30 focus:border-mint focus:ring-4 focus:ring-mint/15 ${hasError ? 'border-red-400' : 'border-white/15'}`;
        } else if (isEmbeddedMove) {
            trigger.className = 'flex w-full items-center justify-between gap-2 rounded-xl bg-white px-3 py-2 text-left text-sm font-bold text-slate-900 ring-1 ring-slate-200/90 transition hover:ring-desk-teal/60 focus:ring-2 focus:ring-desk-teal outline-none';
        } else {
            trigger.className = `flex h-11 w-full items-center justify-between gap-2.5 rounded-xl border bg-slate-50/70 px-3.5 text-left text-sm font-semibold text-slate-900 shadow-2xs transition hover:border-slate-300 hover:bg-white focus:border-desk-teal focus:bg-white focus:ring-4 focus:ring-desk-teal/15 outline-none ${hasError ? 'border-red-400' : 'border-slate-200/90'}`;
        }

        const labelContainer = document.createElement('span');
        labelContainer.className = 'flex min-w-0 flex-1 items-center justify-between gap-2';

        const leftSpan = document.createElement('span');
        leftSpan.className = 'flex min-w-0 items-center gap-2';

        const dot = document.createElement('span');
        dot.className = 'size-2 shrink-0 rounded-full bg-desk-teal';

        const primarySpan = document.createElement('span');
        primarySpan.setAttribute('data-select-primary', '');
        primarySpan.className = 'truncate text-slate-900';

        if (! isDark) {
            leftSpan.appendChild(dot);
        }

        leftSpan.appendChild(primarySpan);

        const badgeSpan = document.createElement('span');
        badgeSpan.setAttribute('data-select-badge', '');
        badgeSpan.className = 'hidden shrink-0 rounded-md bg-emerald-50 px-2 py-0.5 text-[11px] font-bold tabular-nums text-desk-teal ring-1 ring-emerald-200/70';

        labelContainer.appendChild(leftSpan);
        labelContainer.appendChild(badgeSpan);

        const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        chevron.setAttribute('data-select-chevron', '');
        chevron.setAttribute('viewBox', '0 0 24 24');
        chevron.setAttribute('fill', 'none');
        chevron.setAttribute('stroke', 'currentColor');
        chevron.setAttribute('stroke-width', '2');
        chevron.setAttribute('aria-hidden', 'true');
        chevron.setAttribute('class', `size-4 shrink-0 transition-transform duration-200 ${isDark ? 'text-silver/55' : 'text-slate-400'}`);

        const chevronPath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        chevronPath.setAttribute('stroke-linecap', 'round');
        chevronPath.setAttribute('stroke-linejoin', 'round');
        chevronPath.setAttribute('d', 'm6 9 6 6 6-6');
        chevron.appendChild(chevronPath);

        trigger.appendChild(labelContainer);
        trigger.appendChild(chevron);

        const menu = document.createElement('ul');
        menu.setAttribute('data-select-menu', '');
        menu.setAttribute('role', 'listbox');
        menu.className = isDark
            ? 'hidden absolute top-[calc(100%+0.45rem)] right-0 left-0 z-50 max-h-64 overflow-y-auto rounded-2xl border border-mint/25 bg-[#07140f] p-1.5 shadow-[0_18px_50px_rgba(0,0,0,0.6)]'
            : 'hidden absolute top-[calc(100%+0.4rem)] right-0 left-0 z-50 max-h-64 overflow-y-auto rounded-2xl border border-slate-200/95 bg-white p-1.5 shadow-[0_18px_45px_-10px_rgba(15,23,42,0.22)] ring-1 ring-slate-900/5';

        const renderMenu = () => {
            menu.replaceChildren();
            const selectedOption = select.selectedOptions[0] ?? select.options[0];
            const selectedParts = parseOptionParts(selectedOption?.textContent ?? '');

            primarySpan.textContent = selectedParts.primary;

            if (isDark) {
                primarySpan.className = `truncate ${select.value === '' ? 'text-white/40' : 'text-white'}`;
            }

            if (selectedParts.badge) {
                badgeSpan.textContent = selectedParts.badge;
                badgeSpan.classList.remove('hidden');
            } else {
                badgeSpan.textContent = '';
                badgeSpan.classList.add('hidden');
            }

            [...select.options].forEach((option) => {
                if (isDark && option.value === '') {
                    return;
                }

                const li = document.createElement('li');
                const optionBtn = document.createElement('button');
                optionBtn.type = 'button';
                optionBtn.setAttribute('role', 'option');
                const isSelected = option.value === select.value;
                optionBtn.setAttribute('aria-selected', isSelected ? 'true' : 'false');

                const lightOption = isSelected
                    ? 'flex w-full items-center justify-between gap-2.5 rounded-xl bg-emerald-50/90 px-3 py-2.5 text-left text-sm font-bold text-desk-navy transition'
                    : 'flex w-full items-center justify-between gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm font-medium text-slate-700 transition hover:bg-slate-50 hover:text-slate-900';
                const darkOption = isSelected
                    ? 'flex w-full items-center justify-between gap-2.5 rounded-xl bg-mint/10 px-3 py-2.5 text-left text-sm font-semibold text-mint transition'
                    : 'flex w-full items-center justify-between gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm text-white/85 transition hover:bg-white/[0.07] hover:text-white';
                optionBtn.className = isDark ? darkOption : lightOption;

                const parts = parseOptionParts(option.textContent ?? '');

                const textWrap = document.createElement('span');
                textWrap.className = 'flex min-w-0 flex-1 items-center justify-between gap-2';

                const mainText = document.createElement('span');
                mainText.className = 'truncate';
                mainText.textContent = parts.primary;
                textWrap.appendChild(mainText);

                if (parts.badge) {
                    const subBadge = document.createElement('span');
                    subBadge.className = isSelected
                        ? 'shrink-0 rounded-md bg-white px-2 py-0.5 text-[11px] font-bold tabular-nums text-desk-teal ring-1 ring-emerald-200'
                        : 'shrink-0 rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-semibold tabular-nums text-slate-500';
                    subBadge.textContent = parts.badge;
                    textWrap.appendChild(subBadge);
                }

                const checkSvg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                checkSvg.setAttribute('viewBox', '0 0 24 24');
                checkSvg.setAttribute('fill', 'none');
                checkSvg.setAttribute('stroke', 'currentColor');
                checkSvg.setAttribute('stroke-width', '2.2');
                checkSvg.setAttribute('aria-hidden', 'true');
                checkSvg.setAttribute('class', `size-4 shrink-0 ${isDark ? 'text-mint' : 'text-desk-teal'} ${isSelected ? '' : 'invisible'}`);

                const checkPath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                checkPath.setAttribute('stroke-linecap', 'round');
                checkPath.setAttribute('stroke-linejoin', 'round');
                checkPath.setAttribute('d', 'm5 12 5 5L20 7');
                checkSvg.appendChild(checkPath);

                optionBtn.appendChild(textWrap);
                optionBtn.appendChild(checkSvg);

                optionBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    select.value = option.value;
                    renderMenu();
                    closeAllCustomSelects();
                    select.dispatchEvent(new Event('change', { bubbles: true }));
                });

                li.appendChild(optionBtn);
                menu.appendChild(li);
            });
        };

        renderMenu();

        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const isOpen = ! menu.classList.contains('hidden');
            closeAllCustomSelects(wrapper);

            if (isOpen) {
                menu.classList.add('hidden');
                trigger.setAttribute('aria-expanded', 'false');
                chevron.classList.remove('rotate-180');
            } else {
                renderMenu();
                menu.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
                chevron.classList.add('rotate-180');
            }
        });

        select.addEventListener('custom-select:sync', renderMenu);
        select.addEventListener('change', renderMenu);

        const parentLabel = select.closest('label');
        if (parentLabel instanceof HTMLLabelElement) {
            parentLabel.addEventListener('click', (e) => {
                if (e.target === parentLabel) {
                    e.preventDefault();
                    trigger.click();
                }
            });
        }

        wrapper.appendChild(trigger);
        wrapper.appendChild(menu);
    });
};

initCustomSelects();

document.addEventListener('click', (event) => {
    const target = event.target;

    if (target instanceof Element && target.closest('[data-custom-select]')) {
        return;
    }

    closeAllCustomSelects();
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeAllCustomSelects();
    }
});

// Deposit quick amount buttons & statement date-range presets
document.addEventListener('click', (event) => {
    const target = event.target;

    if (! (target instanceof Element)) {
        return;
    }

    const depositQuickBtn = target.closest('[data-deposit-quick]');

    if (depositQuickBtn instanceof HTMLElement) {
        const form = depositQuickBtn.closest('form');
        const amountInput = form?.querySelector('input[name="amount"]');

        if (amountInput instanceof HTMLInputElement) {
            amountInput.value = depositQuickBtn.dataset.depositQuick ?? '';
            amountInput.focus();
        }

        return;
    }

    const rangePresetBtn = target.closest('[data-range-from][data-range-to]');

    if (rangePresetBtn instanceof HTMLElement) {
        const section = rangePresetBtn.closest('section') ?? document;
        const fromInput = section.querySelector('[data-statement-from]');
        const toInput = section.querySelector('[data-statement-to]');

        if (fromInput instanceof HTMLInputElement && toInput instanceof HTMLInputElement) {
            fromInput.value = rangePresetBtn.dataset.rangeFrom ?? '';
            toInput.value = rangePresetBtn.dataset.rangeTo ?? '';
        }
    }
});

// 4-Box PIN Input Engine
const initPinBoxes = () => {
    document.querySelectorAll('[data-pin-group]').forEach((group) => {
        if (! (group instanceof HTMLElement) || group.dataset.pinInitialized === 'true') {
            return;
        }

        group.dataset.pinInitialized = 'true';
        const hiddenInput = group.querySelector('[data-pin-hidden]');
        const boxes = [...group.querySelectorAll('[data-pin-box], [data-pin-digit]')].filter(
            (el) => el instanceof HTMLInputElement
        );
        const dots = [...group.querySelectorAll('[data-pin-dot]')];
        const toggleBtn = group.querySelector('[data-pin-visibility]');
        const toggleLabel = group.querySelector('[data-pin-visibility-label]');

        const syncPinState = () => {
            const digits = boxes.map((box) => box.value.replace(/\D/g, '').slice(0, 1));

            boxes.forEach((box, idx) => {
                if (box.value !== digits[idx]) {
                    box.value = digits[idx];
                }
            });

            if (hiddenInput instanceof HTMLInputElement) {
                hiddenInput.value = digits.join('');
            }

            dots.forEach((dot, idx) => {
                const filled = Boolean(digits[idx]);
                dot.classList.toggle('bg-desk-teal', filled);
                dot.classList.toggle('w-4', filled);
                dot.classList.toggle('bg-slate-200', ! filled);
            });
        };

        boxes.forEach((box, index) => {
            // Intercept direct key input to guarantee immediate transition to next box
            box.addEventListener('keydown', (e) => {
                if (/^[0-9]$/.test(e.key)) {
                    e.preventDefault();
                    box.value = e.key;
                    syncPinState();

                    if (index < boxes.length - 1) {
                        boxes[index + 1].focus();
                        boxes[index + 1].select();
                    }

                    return;
                }

                if (e.key === 'Backspace') {
                    if (! box.value && index > 0) {
                        e.preventDefault();
                        boxes[index - 1].value = '';
                        syncPinState();
                        boxes[index - 1].focus();
                    } else {
                        setTimeout(syncPinState, 0);
                    }
                } else if (e.key === 'ArrowLeft' && index > 0) {
                    e.preventDefault();
                    boxes[index - 1].focus();
                    boxes[index - 1].select();
                } else if (e.key === 'ArrowRight' && index < boxes.length - 1) {
                    e.preventDefault();
                    boxes[index + 1].focus();
                    boxes[index + 1].select();
                }
            });

            // Handle mobile / virtual keyboard input & autofill
            box.addEventListener('input', () => {
                const clean = box.value.replace(/\D/g, '');

                if (clean.length > 1) {
                    clean.split('').slice(0, 4).forEach((char, offset) => {
                        if (boxes[index + offset]) {
                            boxes[index + offset].value = char;
                        }
                    });
                    syncPinState();
                    const nextIdx = Math.min(index + clean.length, boxes.length - 1);
                    boxes[nextIdx]?.focus();
                    boxes[nextIdx]?.select();

                    return;
                }

                box.value = clean;
                syncPinState();

                if (clean && index < boxes.length - 1) {
                    boxes[index + 1].focus();
                    boxes[index + 1].select();
                }
            });

            box.addEventListener('focus', () => {
                box.select();
            });

            box.addEventListener('paste', (e) => {
                const pasted = (e.clipboardData?.getData('text') ?? '').replace(/\D/g, '').slice(0, 4);

                if (! pasted) {
                    return;
                }

                e.preventDefault();
                boxes.forEach((targetBox, idx) => {
                    targetBox.value = pasted[idx] ?? '';
                });
                syncPinState();
                const focusIdx = Math.min(pasted.length, boxes.length - 1);
                boxes[focusIdx]?.focus();
            });
        });

        if (toggleBtn instanceof HTMLButtonElement) {
            toggleBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();

                const isCurrentlyShown = toggleBtn.getAttribute('aria-pressed') === 'true';
                const nextShow = ! isCurrentlyShown;

                toggleBtn.setAttribute('aria-pressed', nextShow ? 'true' : 'false');

                if (toggleLabel instanceof HTMLElement) {
                    toggleLabel.textContent = nextShow ? 'Hide' : 'Show';
                } else {
                    toggleBtn.textContent = nextShow ? 'Hide' : 'Show';
                }

                boxes.forEach((box) => {
                    box.type = nextShow ? 'text' : 'password';
                });
            });
        }

        syncPinState();
    });
};

initPinBoxes();

// Card Number Input Restriction (max 16 digits) & Auto-Formatting (0000 0000 0000 0000)
const formatCardPan = (raw) => {
    const digits = (raw ?? '').replace(/\D+/g, '').slice(0, 16);
    const groups = digits.match(/.{1,4}/g) ?? [];

    return {
        digits,
        formatted: groups.join(' '),
    };
};

document.querySelectorAll('[data-card-number-input], input[name="card_number"]').forEach((input) => {
    if (! (input instanceof HTMLInputElement) || input.dataset.cardFormatted === 'true') {
        return;
    }

    input.dataset.cardFormatted = 'true';
    input.maxLength = 19;

    const group = input.closest('[data-card-input-group]');
    const countBadge = group?.querySelector('[data-card-digit-count]');
    const visaBadge = group?.querySelector('[data-brand-visa]');
    const mastercardBadge = group?.querySelector('[data-brand-mastercard]');

    const applyFormatting = () => {
        const selectionStart = input.selectionStart ?? input.value.length;
        const digitsBeforeCursor = input.value.slice(0, selectionStart).replace(/\D+/g, '').length;
        const { digits, formatted } = formatCardPan(input.value);

        if (input.value !== formatted) {
            input.value = formatted;

            // Restore cursor position accurately after inserting spaces
            let nextCursor = 0;
            let seenDigits = 0;

            while (nextCursor < formatted.length && seenDigits < digitsBeforeCursor) {
                if (/\d/.test(formatted[nextCursor])) {
                    seenDigits++;
                }
                nextCursor++;
            }

            input.setSelectionRange(nextCursor, nextCursor);
        }

        if (countBadge instanceof HTMLElement) {
            countBadge.textContent = `${digits.length} / 16 digits`;
            countBadge.classList.toggle('text-desk-teal', digits.length === 16);
            countBadge.classList.toggle('text-slate-400', digits.length !== 16);
        }

        const isVisa = digits.startsWith('4');
        const isMastercard = /^(5[1-5]|2(22[1-9]|2[3-9]\d|[3-6]\d{2}|7[01]\d|720))/.test(digits);

        if (visaBadge instanceof HTMLElement && mastercardBadge instanceof HTMLElement) {
            visaBadge.classList.toggle('opacity-30', isMastercard && ! isVisa);
            visaBadge.classList.toggle('ring-1', isVisa);
            visaBadge.classList.toggle('ring-desk-teal', isVisa);

            mastercardBadge.classList.toggle('opacity-30', isVisa && ! isMastercard);
            mastercardBadge.classList.toggle('ring-1', isMastercard);
            mastercardBadge.classList.toggle('ring-desk-teal', isMastercard);
        }
    };

    input.addEventListener('keydown', (e) => {
        if (e.ctrlKey || e.metaKey || e.altKey) {
            return;
        }

        const allowedKeys = [
            'Backspace',
            'Delete',
            'Tab',
            'Escape',
            'Enter',
            'ArrowLeft',
            'ArrowRight',
            'ArrowUp',
            'ArrowDown',
            'Home',
            'End',
        ];

        if (allowedKeys.includes(e.key)) {
            return;
        }

        // Block any non-digit key immediately
        if (! /^\d$/.test(e.key)) {
            e.preventDefault();

            return;
        }

        // Block typing more than 16 digits unless text is selected to be overwritten
        const currentDigits = input.value.replace(/\D+/g, '');
        const selectionLength = Math.abs((input.selectionEnd ?? 0) - (input.selectionStart ?? 0));

        if (currentDigits.length >= 16 && selectionLength === 0) {
            e.preventDefault();
        }
    });

    input.addEventListener('input', applyFormatting);

    input.addEventListener('paste', (e) => {
        e.preventDefault();
        const pasted = e.clipboardData?.getData('text') ?? '';
        const { formatted } = formatCardPan(pasted);
        input.value = formatted;
        applyFormatting();
    });

    applyFormatting();
});

// Document Upload Filename Indicator & Interactive Biometric Face / Liveness Engine
document.querySelectorAll('[data-doc-upload]').forEach((input) => {
    if (! (input instanceof HTMLInputElement)) {
        return;
    }

    input.addEventListener('change', () => {
        const side = input.dataset.docUpload;
        const label = document.querySelector(`[data-doc-upload-label="${side}"]`);
        const file = input.files?.[0];

        if (label instanceof HTMLElement && file) {
            label.textContent = `Selected: ${file.name}`;
            label.classList.add('text-desk-teal', 'font-semibold');
        }
    });
});

document.querySelectorAll('[data-identity-wizard]').forEach((wizard) => {
    if (! (wizard instanceof HTMLFormElement) || wizard.dataset.editable !== 'true') {
        return;
    }

    const steps = [1, 2, 3].map((n) => wizard.querySelector(`[data-verify-step="${n}"]`));
    const track = document.querySelector('[data-stepper-track]');
    let currentStep = Number(wizard.dataset.initialStep || '1');

    const updateStepperUI = (activeStep) => {
        if (track instanceof HTMLElement) {
            const widths = { 1: '15%', 2: '45%', 3: '75%' };
            track.style.width = widths[activeStep] || '15%';
        }

        [1, 2, 3].forEach((n) => {
            const card = document.querySelector(`[data-stepper-card="${n}"]`);
            const badge = document.querySelector(`[data-stepper-badge="${n}"]`);
            const icon = document.querySelector(`[data-stepper-icon="${n}"]`);
            if (! (card instanceof HTMLElement)) {
                return;
            }

            if (n < activeStep) {
                card.className = 'group relative flex items-center gap-3.5 rounded-2xl border border-emerald-500/40 bg-emerald-50/30 p-3.5 shadow-sm transition';
                if (badge instanceof HTMLElement) {
                    badge.textContent = 'Completed';
                    badge.className = 'rounded-md bg-emerald-100 px-1.5 py-0.5 text-[9px] font-bold tracking-wider text-emerald-800 uppercase';
                }
                if (icon instanceof HTMLElement) {
                    icon.className = 'relative flex size-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm';
                }
            } else if (n === activeStep) {
                card.className = 'group relative flex items-center gap-3.5 rounded-2xl border border-emerald-500/40 bg-white p-3.5 shadow-sm ring-2 ring-emerald-500/15 transition';
                if (badge instanceof HTMLElement) {
                    badge.textContent = 'Active';
                    badge.className = 'rounded-md bg-emerald-50 px-1.5 py-0.5 text-[9px] font-bold tracking-wider text-desk-teal uppercase ring-1 ring-emerald-200/80';
                }
                if (icon instanceof HTMLElement) {
                    icon.className = 'relative flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-desk-navy to-[#0b332d] text-emerald-300 shadow-sm ring-2 ring-emerald-400/30';
                }
            } else {
                card.className = 'group relative flex items-center gap-3.5 rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-sm transition';
                if (badge instanceof HTMLElement) {
                    badge.textContent = `Step ${n}`;
                    badge.className = 'text-[9px] font-bold tracking-wider text-slate-400 uppercase';
                }
                if (icon instanceof HTMLElement) {
                    icon.className = 'relative flex size-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-white shadow-sm ring-1 ring-slate-800';
                }
            }
        });
    };

    const showStep = (stepNum) => {
        currentStep = stepNum;
        steps.forEach((el, idx) => {
            if (! (el instanceof HTMLElement)) {
                return;
            }
            if (idx + 1 === stepNum) {
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
            }
        });
        updateStepperUI(stepNum);
        wizard.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const setStepError = (stepNum, message) => {
        const errEl = wizard.querySelector(`[data-step-error="${stepNum}"]`);
        if (! (errEl instanceof HTMLElement)) {
            return;
        }
        if (message) {
            errEl.textContent = message;
            errEl.classList.remove('hidden');
        } else {
            errEl.textContent = '';
            errEl.classList.add('hidden');
        }
    };

    const validateStep = (stepNum) => {
        setStepError(stepNum, '');
        const val = (name) => {
            const input = wizard.querySelector(`[name="${name}"]`);
            return input instanceof HTMLInputElement || input instanceof HTMLSelectElement ? input.value.trim() : '';
        };

        if (stepNum === 1) {
            if (! val('legal_name')) {
                setStepError(1, 'Please enter your full legal name.');
                return false;
            }
            if (! val('country')) {
                setStepError(1, 'Please enter your country.');
                return false;
            }
            const dobInput = wizard.querySelector('[name="date_of_birth"]');
            if (dobInput instanceof HTMLInputElement && ! dobInput.value.trim()) {
                setStepError(1, 'Please enter your date of birth.');
                return false;
            }
            const regInput = wizard.querySelector('[name="registration_number"]');
            if (regInput instanceof HTMLInputElement && ! regInput.value.trim()) {
                setStepError(1, 'Please enter your corporate registration number.');
                return false;
            }
            if (! val('nationality') || ! val('occupation')) {
                setStepError(1, 'Please enter your nationality and occupation.');
                return false;
            }
            if (! val('address_line') || ! val('city')) {
                setStepError(1, 'Please enter your street address and city.');
                return false;
            }
            const ownerName = wizard.querySelector('[name="owners[0][name]"]');
            const ownerRole = wizard.querySelector('[name="owners[0][role]"]');
            if (ownerName instanceof HTMLInputElement && (! ownerName.value.trim() || ! (ownerRole instanceof HTMLInputElement && ownerRole.value.trim()))) {
                setStepError(1, 'Please list at least one beneficial owner or director with their role.');
                return false;
            }
            return true;
        }

        if (stepNum === 2) {
            if (! val('document_number')) {
                setStepError(2, 'Please enter your government document or serial number.');
                return false;
            }
            if (! val('issuing_country')) {
                setStepError(2, 'Please choose the country that issued the document.');
                return false;
            }
            if (! val('document_expires_at')) {
                setStepError(2, 'Please enter the document expiry date.');
                return false;
            }
            const upload = wizard.querySelector('[name="document_file"]');
            if (wizard.dataset.hasDocument !== 'true' && upload instanceof HTMLInputElement && ! upload.files?.length) {
                setStepError(2, 'Please upload a photo or scan of your ID.');
                return false;
            }
            return true;
        }

        return true;
    };

    wizard.querySelectorAll('[data-verify-next]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = Number(btn.getAttribute('data-verify-next'));
            if (validateStep(currentStep)) {
                showStep(target);
            }
        });
    });

    wizard.querySelectorAll('[data-verify-prev]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = Number(btn.getAttribute('data-verify-prev'));
            setStepError(currentStep, '');
            showStep(target);
        });
    });

    wizard.addEventListener('submit', (e) => {
        const livenessInput = wizard.querySelector('[data-liveness-input]');
        if (livenessInput instanceof HTMLInputElement && livenessInput.value !== '1') {
            e.preventDefault();
            showStep(3);
            setStepError(3, 'Please complete the biometric face & liveness check before submitting.');
        }
    });

    showStep(currentStep);
});

document.querySelectorAll('[data-liveness-widget]').forEach((widget) => {
    if (! (widget instanceof HTMLElement)) {
        return;
    }

    const startBtn = widget.querySelector('[data-liveness-start]');
    const btnLabel = widget.querySelector('[data-liveness-btn-label]');
    const modal = widget.querySelector('[data-liveness-modal]');
    const closeBtns = widget.querySelectorAll('[data-liveness-close]');
    const muteBtn = widget.querySelector('[data-liveness-mute]');
    const muteIcon = widget.querySelector('[data-mute-icon]');

    const video = widget.querySelector('[data-liveness-video]');
    const canvas = widget.querySelector('[data-liveness-canvas]');
    const backdrop = widget.querySelector('[data-liveness-backdrop]');
    const oval = widget.querySelector('[data-liveness-oval]');
    const laser = widget.querySelector('[data-liveness-laser]');
    const gestureIcon = widget.querySelector('[data-liveness-gesture-icon]');
    const dotEl = widget.querySelector('[data-liveness-dot]');
    const modeBadge = widget.querySelector('[data-liveness-mode]');
    const confidenceBadge = widget.querySelector('[data-liveness-confidence]');
    const promptEl = widget.querySelector('[data-liveness-prompt]');
    const progressEl = widget.querySelector('[data-liveness-progress]');

    const hiddenVerified = widget.querySelector('[data-liveness-input]');
    const hiddenRef = widget.querySelector('[data-liveness-ref]');
    const cardTitle = widget.querySelector('[data-liveness-card-title]');
    const cardSubtitle = widget.querySelector('[data-liveness-card-subtitle]');
    const headerBadge = document.querySelector('[data-liveness-header-badge]');

    let activeStream = null;
    let isRunning = false;
    let isVoiceMuted = false;
    let animationFrameId = null;

    const speak = (text) => {
        if (isVoiceMuted || ! ('speechSynthesis' in window)) {
            return;
        }

        try {
            window.speechSynthesis.cancel();
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.rate = 1.05;
            utterance.pitch = 1.0;
            window.speechSynthesis.speak(utterance);
        } catch {
            // Speech synthesis not allowed or supported
        }
    };

    muteBtn?.addEventListener('click', () => {
        isVoiceMuted = ! isVoiceMuted;

        if (muteIcon instanceof HTMLElement) {
            muteIcon.textContent = isVoiceMuted ? '🔇' : '🔊';
        }

        if (isVoiceMuted && 'speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }
    });

    const stopSession = () => {
        isRunning = false;

        if (animationFrameId) {
            cancelAnimationFrame(animationFrameId);
            animationFrameId = null;
        }

        if (activeStream) {
            activeStream.getTracks().forEach((track) => track.stop());
            activeStream = null;
        }

        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }

        if (modal instanceof HTMLElement) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        document.body.style.overflow = '';
    };

    closeBtns.forEach((btn) => {
        btn.addEventListener('click', stopSession);
    });

    const setStepActive = (stepNum, name, icon) => {
        // Highlight active modal step
        [1, 2, 3, 4].forEach((num) => {
            const el = widget.querySelector(`[data-liveness-modal-step="${num}"]`);

            if (el instanceof HTMLElement) {
                if (num === stepNum) {
                    el.className = 'flex flex-col items-center justify-center gap-1 rounded-xl border border-emerald-400 bg-emerald-500/20 p-2 text-emerald-300 ring-2 ring-emerald-400/40 transition scale-105';
                } else if (num < stepNum) {
                    el.className = 'flex flex-col items-center justify-center gap-1 rounded-xl border border-emerald-500/40 bg-emerald-500/10 p-2 text-emerald-400 transition';
                } else {
                    el.className = 'flex flex-col items-center justify-center gap-1 rounded-xl border border-white/10 bg-white/5 p-2 text-slate-400 transition';
                }
            }
        });

        if (gestureIcon instanceof HTMLElement) {
            gestureIcon.textContent = icon;
        }
    };

    const markAllCompleted = () => {
        const ref = 'BIO-' + Math.random().toString(36).substring(2, 10).toUpperCase();

        if (hiddenVerified instanceof HTMLInputElement) {
            hiddenVerified.value = '1';
        }

        if (hiddenRef instanceof HTMLInputElement) {
            hiddenRef.value = ref;
        }

        if (cardTitle instanceof HTMLElement) {
            cardTitle.textContent = 'Biometric Liveness Verification Passed';
        }

        if (cardSubtitle instanceof HTMLElement) {
            cardSubtitle.textContent = `Reference: ${ref} · All 4 gestures confirmed.`;
        }

        if (btnLabel instanceof HTMLElement) {
            btnLabel.textContent = 'Re-run Biometric Liveness Check';
        }

        if (headerBadge instanceof HTMLElement) {
            headerBadge.textContent = 'Face Liveness Verified';
            headerBadge.classList.remove('text-amber-300');
            headerBadge.classList.add('text-emerald-300');
        }

        [1, 2, 3, 4].forEach((num) => {
            const stepEl = widget.querySelector(`[data-liveness-summary-step="${num}"]`);

            if (stepEl instanceof HTMLElement) {
                stepEl.className = 'rounded-lg border border-emerald-300 bg-emerald-50 text-[10px] font-bold text-desk-teal';
            }
        });

        widget.dataset.verified = 'true';
    };

    startBtn?.addEventListener('click', async () => {
        if (isRunning) {
            return;
        }

        isRunning = true;
        document.body.style.overflow = 'hidden';

        if (modal instanceof HTMLElement) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        laser?.classList.remove('hidden');

        // Request live webcam stream (mandatory — no auto-pass without live camera)
        let streamSuccess = false;

        if (navigator.mediaDevices?.getUserMedia && video instanceof HTMLVideoElement) {
            try {
                activeStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                    audio: false,
                });
                video.srcObject = activeStream;
                video.classList.remove('hidden');
                backdrop?.classList.add('hidden');
                streamSuccess = true;
                await video.play().catch(() => {});
            } catch (err) {
                console.warn('Webcam not accessible:', err);
                backdrop?.classList.remove('hidden');
            }
        }

        if (! streamSuccess) {
            if (modeBadge instanceof HTMLElement) {
                modeBadge.textContent = 'CAMERA REQUIRED';
            }
            if (confidenceBadge instanceof HTMLElement) {
                confidenceBadge.textContent = 'Blocked';
            }
            if (promptEl instanceof HTMLElement) {
                promptEl.textContent = 'Camera access is required for biometric liveness verification. Please allow camera permissions and retry.';
            }
            if (dotEl instanceof HTMLElement) {
                dotEl.className = 'size-2 rounded-full bg-red-500';
            }
            laser?.classList.add('hidden');
            isRunning = false;
            return;
        }

        const ctx = canvas instanceof HTMLCanvasElement ? canvas.getContext('2d', { willReadFrequently: true }) : null;

        // Gestures list
        const steps = [
            {
                num: 1,
                name: 'Nod',
                icon: '🙇',
                instruction: 'Please nod your head slowly up and down.',
                prompt: 'Step 1/4 · Nod your head up and down',
                mode: 'NOD GESTURE',
                detectType: 'vertical',
            },
            {
                num: 2,
                name: 'Blink',
                icon: '👁️',
                instruction: 'Hold still and blink your eyes twice.',
                prompt: 'Step 2/4 · Hold still and blink your eyes',
                mode: 'BLINK GESTURE',
                detectType: 'blink',
            },
            {
                num: 3,
                name: 'Turn',
                icon: '↔️',
                instruction: 'Turn your head slowly to the left or right.',
                prompt: 'Step 3/4 · Turn your head to the side',
                mode: 'HEAD TURN',
                detectType: 'horizontal',
            },
            {
                num: 4,
                name: 'Smile',
                icon: '😊',
                instruction: 'Look straight ahead and smile clearly.',
                prompt: 'Step 4/4 · Look straight and smile',
                mode: 'SMILE GESTURE',
                detectType: 'smile',
            },
        ];

        let currentStepIndex = 0;
        let gestureScore = 0;
        const requiredScore = 24;
        let prevFrameData = null;
        let stepReadyAt = performance.now() + 1000;
        let baselineEyeLum = null;
        let blinkDipCount = 0;
        let eyeWasClosed = false;

        const advanceToStep = (index) => {
            currentStepIndex = index;
            gestureScore = 0;
            prevFrameData = null;
            baselineEyeLum = null;
            blinkDipCount = 0;
            eyeWasClosed = false;
            stepReadyAt = performance.now() + 950;
            const step = steps[index];

            if (promptEl instanceof HTMLElement) {
                promptEl.textContent = step.prompt;
            }

            if (modeBadge instanceof HTMLElement) {
                modeBadge.textContent = step.mode;
            }

            if (confidenceBadge instanceof HTMLElement) {
                confidenceBadge.textContent = 'Get ready...';
            }

            if (progressEl instanceof HTMLElement) {
                progressEl.style.width = `${((index) / steps.length) * 100}%`;
            }

            setStepActive(step.num, step.name, step.icon);
            speak(step.instruction);
        };

        advanceToStep(0);

        // Tightened Computer Vision frame analyzer: enforces cooldown, live-frame luminance, and gesture-specific motion
        const analyzeFrame = () => {
            if (! isRunning) {
                return;
            }

            if (video instanceof HTMLVideoElement && canvas instanceof HTMLCanvasElement && ctx && video.videoWidth > 0 && video.videoHeight > 0) {
                canvas.width = 160;
                canvas.height = 120;
                ctx.drawImage(video, 0, 0, 160, 120);

                try {
                    const currentImageData = ctx.getImageData(0, 0, 160, 120);
                    const curr = currentImageData.data;

                    // Wait out instruction cooldown before scoring so prior gesture motion never leaks into the next step
                    if (performance.now() < stepReadyAt) {
                        prevFrameData = curr;
                        animationFrameId = requestAnimationFrame(analyzeFrame);
                        return;
                    }

                    // Check oval luminance to verify a real lit scene / face is present
                    let ovalLumSum = 0;
                    let ovalSamples = 0;
                    let eyeLumSum = 0;
                    let eyeSamples = 0;

                    for (let y = 25; y < 95; y += 4) {
                        for (let x = 40; x < 120; x += 4) {
                            const i = (y * 160 + x) * 4;
                            const lum = 0.299 * curr[i] + 0.587 * curr[i + 1] + 0.114 * curr[i + 2];
                            ovalLumSum += lum;
                            ovalSamples++;

                            if (y >= 36 && y <= 56 && x >= 52 && x <= 108) {
                                eyeLumSum += lum;
                                eyeSamples++;
                            }
                        }
                    }

                    const avgOvalLum = ovalSamples > 0 ? ovalLumSum / ovalSamples : 0;
                    const avgEyeLum = eyeSamples > 0 ? eyeLumSum / eyeSamples : 0;

                    if (avgOvalLum < 18) {
                        if (confidenceBadge instanceof HTMLElement) {
                            confidenceBadge.textContent = 'Too dark';
                        }
                        prevFrameData = curr;
                        animationFrameId = requestAnimationFrame(analyzeFrame);
                        return;
                    }

                    if (prevFrameData) {
                        let upperDiff = 0;
                        let lowerDiff = 0;
                        let leftDiff = 0;
                        let rightDiff = 0;
                        let eyeDiff = 0;
                        let mouthDiff = 0;
                        let totalDiff = 0;

                        for (let y = 25; y < 95; y += 4) {
                            for (let x = 40; x < 120; x += 4) {
                                const i = (y * 160 + x) * 4;
                                const diffR = Math.abs(curr[i] - prevFrameData[i]);
                                const diffG = Math.abs(curr[i + 1] - prevFrameData[i + 1]);
                                const diffB = Math.abs(curr[i + 2] - prevFrameData[i + 2]);
                                const pixelDiff = (diffR + diffG + diffB) / 3;

                                if (pixelDiff > 16) {
                                    totalDiff += pixelDiff;

                                    if (y < 60) {
                                        upperDiff += pixelDiff;
                                    } else {
                                        lowerDiff += pixelDiff;
                                    }

                                    if (x < 80) {
                                        leftDiff += pixelDiff;
                                    } else {
                                        rightDiff += pixelDiff;
                                    }

                                    if (y >= 36 && y <= 56 && x >= 52 && x <= 108) {
                                        eyeDiff += pixelDiff;
                                    }

                                    if (y >= 64 && y <= 88 && x >= 56 && x <= 104) {
                                        mouthDiff += pixelDiff;
                                    }
                                }
                            }
                        }

                        const step = steps[currentStepIndex];
                        let detected = false;

                        if (step.detectType === 'vertical') {
                            // Nod: significant vertical motion across upper/lower regions, stronger than side-to-side sway
                            const vertMotion = upperDiff + lowerDiff;
                            const horizSkew = Math.abs(leftDiff - rightDiff);
                            if (vertMotion > 320 && upperDiff > 120 && vertMotion > horizSkew * 1.4) {
                                detected = true;
                            }
                        } else if (step.detectType === 'blink') {
                            // Blink: track eye-band luminance dip relative to rolling baseline while head stays relatively steady
                            if (baselineEyeLum === null) {
                                baselineEyeLum = avgEyeLum;
                            } else {
                                baselineEyeLum = baselineEyeLum * 0.92 + avgEyeLum * 0.08;
                            }

                            const lumDrop = baselineEyeLum - avgEyeLum;
                            if (lumDrop > 2.2 || (eyeDiff > 160 && totalDiff < 1100)) {
                                if (! eyeWasClosed) {
                                    eyeWasClosed = true;
                                    blinkDipCount++;
                                    gestureScore += 8;
                                }
                                detected = true;
                            } else if (lumDrop < 0.8) {
                                eyeWasClosed = false;
                            }
                        } else if (step.detectType === 'horizontal') {
                            // Head turn: clear left/right asymmetry & lateral motion
                            const horizSkew = Math.abs(leftDiff - rightDiff);
                            if (totalDiff > 340 && horizSkew > 110) {
                                detected = true;
                            }
                        } else if (step.detectType === 'smile') {
                            // Smile: localized lower-face mouth-band movement while upper head stays steady
                            if (mouthDiff > 170 && mouthDiff > upperDiff * 0.65) {
                                detected = true;
                            }
                        }

                        if (detected) {
                            gestureScore += 2;
                        } else if (gestureScore > 0 && step.detectType !== 'blink') {
                            gestureScore = Math.max(0, gestureScore - 0.6);
                        }

                        const motionPct = Math.min(100, Math.round((gestureScore / requiredScore) * 100));

                        if (confidenceBadge instanceof HTMLElement) {
                            confidenceBadge.textContent = step.detectType === 'blink'
                                ? `Blinks: ${blinkDipCount}/2 · ${motionPct}%`
                                : `Match: ${motionPct}%`;
                        }

                        if (progressEl instanceof HTMLElement) {
                            const baseProgress = (currentStepIndex / steps.length) * 100;
                            const stepProgress = (motionPct / steps.length);
                            progressEl.style.width = `${baseProgress + stepProgress}%`;
                        }

                        if (dotEl instanceof HTMLElement) {
                            dotEl.className = detected ? 'size-2 rounded-full bg-emerald-400' : 'size-2 rounded-full bg-amber-400';
                        }

                        if (gestureScore >= requiredScore) {
                            gestureScore = 0;
                            currentStepIndex++;

                            if (currentStepIndex < steps.length) {
                                advanceToStep(currentStepIndex);
                            } else {
                                if (promptEl instanceof HTMLElement) {
                                    promptEl.textContent = 'Verification Complete! Liveness Confirmed.';
                                }

                                if (progressEl instanceof HTMLElement) {
                                    progressEl.style.width = '100%';
                                }

                                speak('Verification successful. All gestures confirmed.');
                                markAllCompleted();

                                setTimeout(() => {
                                    stopSession();
                                }, 1200);

                                return;
                            }
                        }
                    }

                    prevFrameData = curr;
                } catch {
                    // Handle cross-origin frame capture restriction
                }
            }

            animationFrameId = requestAnimationFrame(analyzeFrame);
        };

        animationFrameId = requestAnimationFrame(analyzeFrame);
    });
});


/**
 * Tabs: a [data-tabs] container holding [data-tab] buttons and matching [data-tab-panel] panels.
 */
function selectTab(tab) {
    const container = tab.closest('[data-tabs]');

    if (! container) {
        return;
    }

    container.querySelectorAll('[data-tab]').forEach((button) => {
        const selected = button === tab;
        button.setAttribute('aria-selected', selected ? 'true' : 'false');
        button.tabIndex = selected ? 0 : -1;
    });

    container.querySelectorAll('[data-tab-panel]').forEach((panel) => {
        panel.hidden = panel.dataset.tabPanel !== tab.dataset.tab;
    });
}

document.addEventListener('click', (event) => {
    const tab = event.target instanceof Element ? event.target.closest('[data-tabs] [data-tab]') : null;

    if (tab) {
        selectTab(tab);
    }
});

document.addEventListener('keydown', (event) => {
    const tab = event.target instanceof Element ? event.target.closest('[data-tabs] [data-tab]') : null;

    if (! tab || (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft')) {
        return;
    }

    const tabs = [...tab.closest('[data-tabs]').querySelectorAll('[data-tab]')];
    const next = tabs[(tabs.indexOf(tab) + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
    event.preventDefault();
    selectTab(next);
    next.focus();
});
