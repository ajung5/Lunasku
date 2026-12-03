(() => {
    const root = document.documentElement;
    const toggles = [...document.querySelectorAll('[data-theme-toggle]')];
    const media = window.matchMedia('(prefers-color-scheme: dark)');
    let explicit = false;
    try { explicit = ['dark', 'light'].includes(localStorage.getItem('lunasku.theme')); } catch (_) {}
    const widgets = new Map();
    function renderCaptcha() {
        if (!window.turnstile) return;
        document.querySelectorAll('[data-turnstile]').forEach(el => {
            if (widgets.has(el)) window.turnstile.remove(widgets.get(el));
            widgets.set(el, window.turnstile.render(el, {
                sitekey: el.dataset.sitekey, theme: root.dataset.theme, size: 'flexible', action: 'auth',
                'refresh-expired': 'auto', 'refresh-timeout': 'auto'
            }));
        });
    }
    window.lunaskuTurnstileReady = renderCaptcha;
    function update() {
        const dark = root.dataset.theme === 'dark';
        toggles.forEach(button => {
            button.setAttribute('aria-pressed', String(dark));
            button.setAttribute('aria-label', dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
            button.title = dark ? 'Mode terang' : 'Mode gelap';
        });
    }
    function setTheme(value) {
        root.dataset.theme = value;
        update();
        renderCaptcha();
    }
    toggles.forEach(button => button.addEventListener('click', () => {
        explicit = true;
        const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
        try { localStorage.setItem('lunasku.theme', next); } catch (_) {}
        setTheme(next);
    }));
    media.addEventListener('change', event => { if (!explicit) setTheme(event.matches ? 'dark' : 'light'); });
    window.addEventListener('storage', event => {
        if (event.key !== 'lunasku.theme') return;
        explicit = ['dark', 'light'].includes(event.newValue);
        setTheme(explicit ? event.newValue : (media.matches ? 'dark' : 'light'));
    });
    update();
})();
