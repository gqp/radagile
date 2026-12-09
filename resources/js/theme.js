// Light/dark toggle shared by every page. The initial theme is set before
// first paint by resources/views/layouts/partials/theme-init.blade.php.

const KEY = 'radagile-theme';
const root = document.documentElement;

function current() {
    return root.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
}

function sync() {
    const dark = current() === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
        btn.setAttribute('aria-pressed', String(dark));
    });
}

document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const next = current() === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-bs-theme', next);
        try { localStorage.setItem(KEY, next); } catch (e) { /* private mode */ }
        sync();
        document.dispatchEvent(new CustomEvent('radagile:themechange', { detail: { theme: next } }));
    });
});

sync();
