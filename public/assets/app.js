document.querySelectorAll('[data-page-size]').forEach((form) => {
    form.querySelector('[data-page-apply]').hidden = true;
    form.querySelector('select').addEventListener('change', () => form.requestSubmit());
});

document.querySelectorAll('[data-rupiah]').forEach((input) => {
    const format = () => {
        const before = input.value.slice(0, input.selectionStart ?? input.value.length);
        const digitsBefore = before.replace(/\D/g, '').length;
        const digits = input.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
        input.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        let index = 0,
            seen = 0;
        while (index < input.value.length && seen < digitsBefore) {
            if (/\d/.test(input.value[index])) seen++;
            index++;
        }
        input.setSelectionRange(index, index);
    };
    input.addEventListener('input', format);
    format();
});

// Lunasku v1.2.0 financing preview (server remains authoritative).
document.querySelectorAll('[data-financing]').forEach((form) => {
    const get = (name) => form.querySelector(`[data-finance-${name}]`);
    const principal = form.elements.namedItem('principal');
    const monthly = form.elements.namedItem('monthly_installment');
    const tenor = form.elements.namedItem('count');
    const money = (value) => 'Rp' + value.toLocaleString('id-ID');
    const read = (input) => Number(input.value.replace(/\./g, ''));
    const update = () => {
        const p = read(principal), m = read(monthly), n = Number(tenor.value);
        const total = m * n, cost = total - p;
        const valid = Number.isSafeInteger(p) && Number.isSafeInteger(m) &&
            p > 0 && m > 0 && Number.isInteger(n) && n >= 1 && n <= 360 &&
            total >= p && total <= 999999999999;
        const complete = principal.value !== '' && monthly.value !== '' && tenor.value !== '';
        get('total').textContent = valid ? money(total) : '—';
        get('formula').textContent = valid ? `${money(m)} × ${n} bulan` : 'Nominal cicilan × tenor';
        get('principal').textContent = p > 0 && Number.isSafeInteger(p) ? money(p) : '—';
        get('interest').textContent = valid ? money(cost) : '—';
        get('rate').textContent = valid ? (cost / p * 100).toLocaleString('id-ID', {
            minimumFractionDigits: 2, maximumFractionDigits: 2,
        }) + '%' : '—';
        get('bar').hidden = !valid;
        get('legend').hidden = !valid;
        get('pokok').style.width = valid ? `${p / total * 100}%` : '0%';
        get('biaya').style.width = valid ? `${cost / total * 100}%` : '0%';
        get('error').hidden = !complete || valid;
        get('error').textContent = complete && !valid ?
            'Periksa nominal dan tenor. Total minimal sebesar plafond dan maksimal Rp999.999.999.999.' : '';
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
});

// Lunasku dashboard donut composition
document.querySelectorAll('[data-debt-donut]').forEach((chart) => {
    const rows = Array.from(chart.querySelectorAll('[data-donut-row]'));
    const arcs = Array.from(chart.querySelectorAll('[data-donut-segment]'));
    const reset = chart.querySelector('[data-donut-reset]');
    if (!rows.length || rows.length !== arcs.length || !reset) return;

    const name = chart.querySelector('[data-donut-name]');
    const amount = chart.querySelector('[data-donut-amount]');
    const description = chart.querySelector('[data-donut-description]');
    const initial = [name.textContent.trim(), amount.textContent.trim(), description.textContent.trim()];
    let selected = null;
    let hovered = null;
    let focused = null;
    reset.hidden = false;

    const render = () => {
        const active = hovered ?? focused ?? selected;
        const row = active === null ? null : rows[active];
        name.textContent = row ? row.dataset.category : initial[0];
        amount.textContent = row ? row.querySelector('.debt-donut-value').textContent.trim() : initial[1];
        description.textContent = row ? `${row.dataset.share} dari total hutang` : initial[2];
        rows.forEach((item, i) => {
            item.classList.toggle('is-active', i === active);
            item.classList.toggle('is-muted', active !== null && i !== active);
            item.setAttribute('aria-pressed', String(i === selected));
            arcs[i].classList.toggle('is-active', i === active);
            arcs[i].classList.toggle('is-muted', active !== null && i !== active);
        });
    };
    const toggle = (i) => {
        selected = selected === i ? null : i;
        hovered = null;
        focused = null;
        render();
    };
    const clear = () => {
        selected = null;
        hovered = null;
        focused = null;
        render();
    };
    rows.forEach((row, i) => {
        [row, arcs[i]].forEach((item) => {
            item.addEventListener('pointerenter', (event) => {
                if (event.pointerType === 'touch') return;
                hovered = i;
                render();
            });
            item.addEventListener('pointerleave', () => {
                if (hovered === i) hovered = null;
                render();
            });
            item.addEventListener('click', () => toggle(i));
        });
        row.addEventListener('focus', () => { focused = i; render(); });
        row.addEventListener('blur', () => { if (focused === i) focused = null; render(); });
    });
    reset.addEventListener('click', clear);
    chart.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') clear();
    });
    render();
});
// Lunasku v1.3.0 debt lifecycle
document.querySelectorAll('[data-lifecycle-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.lifecycleConfirm)) event.preventDefault();
    });
});

document.querySelectorAll('[data-lifecycle-edit]').forEach((form) => {
    const field = (name) => form.elements.namedItem(name);
    const number = (name) => Number((field(name)?.value || '').replace(/\./g, ''));
    const money = (value) => 'Rp' + value.toLocaleString('id-ID');
    const schedule = form.querySelector('[data-lifecycle-schedule]');
    const warning = form.querySelector('[data-edit-warning]');
    const update = () => {
        const rebuild = field('schedule_mode').value === 'rebuild' && !!schedule;
        if (schedule) {
            schedule.hidden = !rebuild;
            schedule.querySelectorAll('input').forEach((input) => {
                input.disabled = !rebuild;
                input.required = rebuild;
            });
        }
        const principal = number('principal');
        const monthly = number('monthly_installment');
        const count = number('count');
        const total = rebuild ? monthly * count : Number(form.dataset.existingTotal);
        const valid = Number.isSafeInteger(total) && total > 0 && total <= 999999999999 &&
            (!rebuild || (monthly > 0 && Number.isInteger(count) && count >= 1 && count <= 360 && principal > 0)) &&
            Number.isSafeInteger(principal) && principal >= 0 && principal <= total;
        form.querySelector('[data-edit-total]').textContent = valid ? money(total) : '—';
        form.querySelector('[data-edit-interest]').textContent = valid && principal > 0 ? money(total - principal) : 'Belum diketahui';
        form.querySelector('[data-edit-rate]').textContent = valid && principal > 0 ? ((total - principal) / principal * 100).toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + '%' : 'Belum diketahui';
        warning.hidden = valid;
        warning.textContent = valid ? '' : 'Periksa nominal, plafond, dan tenor. Total cicilan tidak boleh lebih kecil dari plafond.';
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
});
