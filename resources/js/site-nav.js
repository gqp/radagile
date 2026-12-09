// Public nav bar (resources/views/site/nav.blade.php): mobile menu.

const nav = document.querySelector('[data-nav]');
const menuBtn = document.querySelector('[data-menu-toggle]');

menuBtn?.addEventListener('click', () => {
    const open = nav.classList.toggle('is-open');
    menuBtn.setAttribute('aria-expanded', String(open));
    menuBtn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
});
nav?.querySelectorAll('.l-nav__mobile a').forEach((a) => a.addEventListener('click', () => {
    nav.classList.remove('is-open');
    menuBtn?.setAttribute('aria-expanded', 'false');
}));
