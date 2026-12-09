// Landing page: theme toggle, mobile menu and the hero carousel.
// The initial theme is set by an inline script in <head> (no flash).

const root = document.documentElement;
const THEME_KEY = 'radagile-theme';

// ---- Light / dark ----
const themeBtn = document.querySelector('[data-theme-toggle]');

function syncThemeButton() {
    const dark = root.dataset.theme === 'dark';
    themeBtn?.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
    themeBtn?.setAttribute('aria-pressed', String(dark));
}

themeBtn?.addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem(THEME_KEY, root.dataset.theme); } catch (e) { /* private mode */ }
    syncThemeButton();
});
syncThemeButton();

// ---- Mobile menu ----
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

// ---- Carousel ----
const hero = document.querySelector('[data-carousel]');

if (hero) {
    const track = hero.querySelector('[data-track]');
    const slides = [...hero.querySelectorAll('[data-slide]')];
    const dots = [...hero.querySelectorAll('[data-dot]')];
    const playBtn = hero.querySelector('[data-play]');
    const interval = Number(hero.dataset.interval || 7) * 1000;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let index = 0;
    let timer = null;
    let paused = reduceMotion; // no autoplay for people who asked for less motion
    let hovering = false;

    function show(i) {
        index = (i + slides.length) % slides.length;
        track.style.transform = `translateX(-${index * 100}%)`;
        slides.forEach((slide, n) => {
            const active = n === index;
            slide.setAttribute('aria-hidden', String(!active));
            slide.inert = !active; // keeps links on hidden slides out of the tab order
        });
        dots.forEach((dot, n) => dot.setAttribute('aria-current', String(n === index)));
        hero.classList.toggle('on-console', slides[index].hasAttribute('data-dark-slide'));
    }

    function schedule() {
        clearInterval(timer);
        if (!paused && !hovering) timer = setInterval(() => show(index + 1), interval);
    }

    function setPaused(value) {
        paused = value;
        hero.classList.toggle('is-paused', paused);
        playBtn.setAttribute('aria-label', paused ? 'Play slideshow' : 'Pause slideshow');
        schedule();
    }

    hero.querySelector('[data-prev]').addEventListener('click', () => { show(index - 1); schedule(); });
    hero.querySelector('[data-next]').addEventListener('click', () => { show(index + 1); schedule(); });
    dots.forEach((dot, n) => dot.addEventListener('click', () => { show(n); schedule(); }));
    playBtn.addEventListener('click', () => setPaused(!paused));

    // Pause while the pointer or keyboard focus is inside the slides.
    const viewport = hero.querySelector('[data-viewport]');
    viewport.addEventListener('mouseenter', () => { hovering = true; schedule(); });
    viewport.addEventListener('mouseleave', () => { hovering = false; schedule(); });
    viewport.addEventListener('focusin', () => { hovering = true; schedule(); });
    viewport.addEventListener('focusout', () => { hovering = false; schedule(); });

    // Swipe on touch screens.
    let startX = null;
    viewport.addEventListener('touchstart', (e) => { startX = e.touches[0].clientX; }, { passive: true });
    viewport.addEventListener('touchend', (e) => {
        if (startX === null) return;
        const dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 50) { show(index + (dx < 0 ? 1 : -1)); schedule(); }
        startX = null;
    });

    hero.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') { show(index - 1); schedule(); }
        if (e.key === 'ArrowRight') { show(index + 1); schedule(); }
    });

    show(0);
    setPaused(paused);
}
