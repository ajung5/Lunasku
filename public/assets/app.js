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
