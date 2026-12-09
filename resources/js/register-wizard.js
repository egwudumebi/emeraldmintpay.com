const form = document.querySelector('[data-register-wizard]');

if (form instanceof HTMLFormElement) {
    const allSteps = [...form.querySelectorAll('[data-step]')];
    const progress = form.querySelector('[data-wizard-progress]');
    const bar = form.querySelector('[data-wizard-bar]');
    const counter = form.querySelector('[data-wizard-counter]');
    const title = form.querySelector('[data-wizard-title]');
    const errorBox = form.querySelector('[data-wizard-error]');
    const back = form.querySelector('[data-wizard-back]');
    const next = form.querySelector('[data-wizard-next]');
    const submit = form.querySelector('[data-wizard-submit]');
    const field = (name) => form.elements.namedItem(name);
    const value = (name) => {
        const input = field(name);

        if (input instanceof RadioNodeList) {
            return input.value.trim();
        }

        return input instanceof HTMLInputElement || input instanceof HTMLSelectElement ? input.value.trim() : '';
    };

    const isBusiness = () => value('entity') === 'business';
    const livesInUnitedStates = () => value('country') === 'United States';
    const activeSteps = () => allSteps.filter((step) => isBusiness() || ! step.hasAttribute('data-business-only'));

    let current = activeSteps().findIndex((step) => step.dataset.step === form.dataset.initialStep);
    current = Math.max(current, 0);

    const digits = (text) => text.replace(/\D+/g, '');

    const checks = {
        business: () => {
            if (! value('business_name')) return 'Enter the business\'s legal name.';
            if (! value('business_structure')) return 'Choose how the business is set up.';
            if (digits(value('ein')).length !== 9) return 'Enter the 9-digit EIN, for example 12-3456789.';
            if (! value('business_role')) return 'Enter your role at the business.';
            return null;
        },
        name: () => (! value('first_name') || ! value('last_name') ? 'Enter your legal first and last name.' : null),
        contact: () => {
            if (! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value('email'))) return 'Enter a valid email address.';
            if (digits(value('phone')).length < 7) return 'Enter a valid mobile number, including the country code.';
            return null;
        },
        address: () => {
            if (! value('country')) return 'Choose your country of residence.';
            if (! value('address_line') || ! value('city')) return 'Enter your street address and city.';
            if (/\b(p\.?\s*o\.?\s*box|post\s+office\s+box|pmb)\b/i.test(`${value('address_line')} ${value('address_line_2')}`)) {
                return 'Enter a physical street address. P.O. boxes cannot be used.';
            }
            if (livesInUnitedStates()) {
                if (! /^[A-Za-z]{2}$/.test(value('state'))) return 'Use the 2-letter state code, for example NY.';
                if (! /^\d{5}(-\d{4})?$/.test(value('postal_code'))) return 'Enter a 5-digit ZIP code.';
            }
            return null;
        },
        identity: () => {
            if (! value('date_of_birth')) return 'Enter your date of birth.';
            if (! value('citizenship')) return 'Choose your country of citizenship.';
            if (livesInUnitedStates() && digits(value('tax_id')).length !== 9) return 'Enter all 9 digits of your SSN or ITIN.';
            return null;
        },
        finances: () => {
            const status = form.querySelector('[name="employment_status"]:checked');
            if (! status) return 'Choose your employment status.';
            if (status.dataset.employment === 'working' && ! value('occupation')) return 'Enter your occupation.';
            if (! form.querySelector('[name="source_of_funds[]"]:checked')) return 'Choose at least one source of funds.';
            if (! value('expected_monthly_activity')) return 'Choose how much you expect to move each month.';
            return null;
        },
        disclosures: () => {
            if (! field('esign_consent')?.checked) return 'Consent to electronic communications to continue.';
            if (! field('agreements')?.checked) return 'Accept the account agreements to continue.';
            if (livesInUnitedStates() && ! field('tax_certification')?.checked) return 'Confirm the W-9 tax certification to continue.';
            return null;
        },
    };

    const showError = (message) => {
        if (! (errorBox instanceof HTMLElement)) return;
        errorBox.textContent = message ?? '';
        errorBox.classList.toggle('hidden', ! message);
    };

    const syncResidence = () => {
        const unitedStates = livesInUnitedStates();

        form.querySelectorAll('[data-us-label]').forEach((input) => {
            const label = form.querySelector(`label[for="${input.id}"]`);
            if (label && label.firstChild) {
                label.firstChild.textContent = `${unitedStates ? input.dataset.usLabel : input.dataset.intlLabel} `;
            }
        });

        form.querySelectorAll('[data-us-only]').forEach((element) => element.classList.toggle('hidden', ! unitedStates));

        const taxHint = field('tax_id')?.closest('div')?.querySelector('p:not([id$="-error"])');
        if (taxHint) {
            taxHint.textContent = unitedStates
                ? 'Your full 9-digit number. We never show it in full after you apply.'
                : 'The tax number from your country of residence, if you have one.';
        }
    };

    const syncOccupation = () => {
        const status = form.querySelector('[name="employment_status"]:checked');
        const wrapper = form.querySelector('[data-occupation-field]')?.closest('div');
        wrapper?.classList.toggle('hidden', status instanceof HTMLInputElement && status.dataset.employment !== 'working');
    };

    const fillReview = () => {
        const set = (key, text) => {
            const target = form.querySelector(`[data-review-value="${key}"]`);
            if (target) target.textContent = text || '—';
        };
        const tax = digits(value('tax_id'));

        set('name', [value('first_name'), value('middle_name'), value('last_name')].filter(Boolean).join(' '));
        set('email', value('email'));
        set('phone', value('phone'));
        set('address', [value('address_line'), value('address_line_2'), value('city'), value('state'), value('postal_code'), value('country')].filter(Boolean).join(', '));
        set('date_of_birth', value('date_of_birth') ? new Date(`${value('date_of_birth')}T00:00:00`).toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' }) : '');
        set('tax_id', tax ? `•••-••-${tax.slice(-4)}` : 'Not provided');
    };

    const render = () => {
        const steps = activeSteps();
        current = Math.min(current, steps.length - 1);
        const step = steps[current];

        allSteps.forEach((section) => section.classList.toggle('is-active', section === step));
        showError(null);

        if (bar instanceof HTMLElement) bar.style.width = `${Math.round(((current + 1) / steps.length) * 100)}%`;
        if (counter) counter.textContent = `Step ${current + 1} of ${steps.length}`;
        if (title) title.textContent = step.dataset.stepTitle ?? '';

        const last = current === steps.length - 1;
        back?.classList.toggle('hidden', current === 0);
        next?.classList.toggle('hidden', last);
        submit?.classList.toggle('hidden', ! last);

        if (step.dataset.step === 'disclosures') fillReview();
    };

    const focusFirst = () => {
        const step = activeSteps()[current];
        const target = step.querySelector('[aria-invalid="true"]') ?? step.querySelector('input:not([type="hidden"]):not([type="radio"]):not([type="checkbox"]), select');
        if (target instanceof HTMLElement) target.focus({ preventScroll: true });
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    next?.addEventListener('click', () => {
        const step = activeSteps()[current];
        const message = checks[step.dataset.step]?.() ?? null;

        if (message) {
            showError(message);
            return;
        }

        current += 1;
        render();
        focusFirst();
    });

    back?.addEventListener('click', () => {
        current = Math.max(0, current - 1);
        render();
        focusFirst();
    });

    form.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target instanceof HTMLInputElement && ! next?.classList.contains('hidden')) {
            event.preventDefault();
            next?.click();
        }
    });

    form.addEventListener('change', (event) => {
        const name = event.target?.name;
        if (name === 'country') syncResidence();
        if (name === 'employment_status') syncOccupation();
        if (name === 'entity') render();
    });

    form.querySelectorAll('[data-review]').forEach((element) => element.classList.remove('hidden'));
    progress?.classList.remove('hidden');
    form.classList.add('is-wizard');
    syncResidence();
    syncOccupation();
    render();
}
