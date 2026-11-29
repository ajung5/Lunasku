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
