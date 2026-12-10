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
