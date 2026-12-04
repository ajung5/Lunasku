(() => {
    const root = document.documentElement;
    const key = 'lunasku.sidebar';
    const toggle = document.querySelector('[data-sidebar-toggle]');
    function setSidebar(collapsed, persist = false) {
        root.dataset.sidebar = collapsed ? 'collapsed' : 'expanded';
        if (toggle) {
            const label = collapsed ? 'Perluas sidebar' : 'Ciutkan sidebar';
            toggle.setAttribute('aria-expanded', String(!collapsed));
            toggle.setAttribute('aria-label', label);
            toggle.title = label;
        }
        if (persist) { try { localStorage.setItem(key, root.dataset.sidebar); } catch (_) {} }
    }
    if (toggle) {
        setSidebar(root.dataset.sidebar === 'collapsed');
        toggle.addEventListener('click', () => setSidebar(root.dataset.sidebar !== 'collapsed', true));
        window.addEventListener('storage', e => {
            if (e.key === key) setSidebar(e.newValue === 'collapsed');
        });
    }
    const openers = new WeakMap();
    function openDialog(dialog, opener) {
        if (!(dialog instanceof HTMLDialogElement) || dialog.open) return;
        if (opener) openers.set(dialog, opener);
        dialog.showModal();
    }
    document.addEventListener('click', e => {
        if (!(e.target instanceof Element)) return;
        const opener = e.target.closest('[data-dialog-open]');
        if (opener) {
            openDialog(document.getElementById(opener.dataset.dialogOpen), opener);
            return;
        }
        const close = e.target.closest('[data-dialog-close]');
        if (close) close.closest('dialog')?.close();
    });
    document.querySelectorAll('dialog.workspace-dialog').forEach(dialog => {
        dialog.addEventListener('close', () => {
            const opener = openers.get(dialog);
            if (opener?.isConnected) opener.focus();
        });
    });
    const retry = document.querySelector('dialog.workspace-dialog[data-reopen]');
    if (retry) openDialog(retry, [...document.querySelectorAll('[data-dialog-open]')].find(el => el.dataset.dialogOpen === retry.id));
})();
