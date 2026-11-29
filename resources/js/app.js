/**
 * Small progressive enhancements; the site works without JavaScript.
 */

// Countdown timers: <div data-countdown="2026-12-18T09:30:00+05:30"> with [data-unit] children.
function startCountdowns() {
    document.querySelectorAll('[data-countdown]').forEach((element) => {
        const target = new Date(element.dataset.countdown).getTime();

        if (Number.isNaN(target)) {
            return;
        }

        const units = { days: 86400000, hours: 3600000, minutes: 60000, seconds: 1000 };

        const tick = () => {
            let remaining = target - Date.now();

            if (remaining <= 0) {
                element.hidden = true;
                document.querySelectorAll('[data-countdown-done]').forEach((el) => (el.hidden = false));
                clearInterval(timer);

                return;
            }

            const spans = { days: 30, hours: 24, minutes: 60, seconds: 60 };

            for (const [unit, size] of Object.entries(units)) {
                const slot = element.querySelector(`[data-unit="${unit}"]`);
                const bar = element.querySelector(`[data-progress="${unit}"]`);
                const value = Math.floor(remaining / size);
                remaining -= value * size;
                const text = String(value).padStart(2, '0');

                if (slot && slot.textContent !== text) {
                    slot.textContent = text;

                    if (!prefersReducedMotion && slot.classList.contains('countdown-digit')) {
                        slot.classList.remove('is-ticking');
                        void slot.offsetWidth;
                        slot.classList.add('is-ticking');
                    }
                }

                if (bar) {
                    bar.style.width = `${Math.min(100, (value / spans[unit]) * 100)}%`;
                }
            }
        };

        const timer = setInterval(tick, 1000);
        tick();
    });
}

// Mobile navigation toggle: <button data-nav-toggle="#menu">
function bindToggles() {
    document.querySelectorAll('[data-nav-toggle]').forEach((button) => {
        const target = document.querySelector(button.dataset.navToggle);

        button.addEventListener('click', () => {
            const open = target.classList.toggle('hidden') === false;
            button.setAttribute('aria-expanded', String(open));
        });
    });
}

// Confirm destructive actions: <form data-confirm="Are you sure?">
function bindConfirms() {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });
}

// Show/hide password: <button data-password-toggle="#password"> with optional [data-icon=show|hide] children.
function bindPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.querySelector(button.dataset.passwordToggle);
        const icons = { show: button.querySelector('[data-icon="show"]'), hide: button.querySelector('[data-icon="hide"]') };

        button.addEventListener('click', () => {
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(reveal));
            button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');

            if (icons.show && icons.hide) {
                icons.show.classList.toggle('hidden', reveal);
                icons.hide.classList.toggle('hidden', !reveal);
            } else {
                button.textContent = reveal ? 'Hide' : 'Show';
            }
        });
    });
}

// Prevent double submits and show a spinner: <form data-submit-once>
function bindSubmitOnce() {
    document.querySelectorAll('form[data-submit-once]').forEach((form) => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('button[type="submit"]').forEach((button) => {
                button.disabled = true;
                button.querySelector('[data-spinner]')?.classList.remove('hidden');
            });
        });
    });
}

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Scroll reveal: [data-reveal] fades/rises in once when it enters the viewport.
function bindReveals() {
    const elements = document.querySelectorAll('[data-reveal]');

    if (prefersReducedMotion || !('IntersectionObserver' in window)) {
        elements.forEach((el) => el.classList.add('is-visible'));

        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.12 },
    );

    elements.forEach((el) => observer.observe(el));
}

// Count-up numbers: <span data-count-to="1240">0</span>
function bindCounters() {
    const counters = document.querySelectorAll('[data-count-to]');
    const format = new Intl.NumberFormat('en-IN');

    const run = (el) => {
        const target = Number(el.dataset.countTo);

        if (prefersReducedMotion || !Number.isFinite(target)) {
            el.textContent = format.format(target);

            return;
        }

        const start = performance.now();
        const duration = 1400;

        const frame = (now) => {
            const progress = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = format.format(Math.round(target * eased));

            if (progress < 1) {
                requestAnimationFrame(frame);
            }
        };

        requestAnimationFrame(frame);
    };

    if (!('IntersectionObserver' in window)) {
        counters.forEach(run);

        return;
    }

    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                run(entry.target);
                observer.unobserve(entry.target);
            }
        });
    });

    counters.forEach((el) => observer.observe(el));
}

// Event filters: <button data-filter="technical" data-filter-group="events"> and [data-filter-item="technical"]
function bindFilters() {
    document.querySelectorAll('[data-filter-group]').forEach((group) => {
        const buttons = group.querySelectorAll('[data-filter]');
        const items = document.querySelectorAll(`[data-filter-target="${group.dataset.filterGroup}"] [data-filter-item]`);

        buttons.forEach((button) => {
            button.addEventListener('click', () => {
                const value = button.dataset.filter;

                buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === button)));
                items.forEach((item) => {
                    item.hidden = value !== 'all' && !item.dataset.filterItem.split(' ').includes(value);
                });
            });
        });
    });
}

// Header gains a solid background after scrolling.
function bindStickyHeader() {
    const header = document.querySelector('[data-site-header]');

    if (!header) {
        return;
    }

    const update = () => header.toggleAttribute('data-scrolled', window.scrollY > 24);
    update();
    window.addEventListener('scroll', update, { passive: true });
}

// Full-screen image viewer: <button data-lightbox="dialog-id"> opens <dialog id="dialog-id">.
function bindLightboxes() {
    document.querySelectorAll('[data-lightbox]').forEach((trigger) => {
        const dialog = document.getElementById(trigger.dataset.lightbox);

        if (!(dialog instanceof HTMLDialogElement)) {
            return;
        }

        trigger.addEventListener('click', () => {
            dialog.showModal();
            document.documentElement.classList.add('overflow-hidden');
        });

        dialog.addEventListener('close', () => {
            document.documentElement.classList.remove('overflow-hidden');
            trigger.focus();
        });

        // Clicking the backdrop (or anything marked data-lightbox-close) closes it.
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog || event.target.closest('[data-lightbox-close]')) {
                dialog.close();
            }
        });
    });
}

// Installable participant app: register the service worker (URL and scope come from the page, so
// it also works when the site lives in a sub-folder) and offer an "Install the app" button.
function registerServiceWorker() {
    const meta = document.querySelector('meta[name="sw-url"]');

    if (!meta || !('serviceWorker' in navigator) || !window.isSecureContext) {
        return;
    }

    const url = new URL(meta.content, window.location.href);
    const scope = url.pathname.replace(/sw\.js$/, '');

    navigator.serviceWorker.register(url.pathname, { scope }).catch(() => {});

    let deferredPrompt = null;
    const buttons = document.querySelectorAll('[data-install-app]');

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferredPrompt = event;
        buttons.forEach((button) => button.classList.remove('hidden'));
    });

    buttons.forEach((button) => button.addEventListener('click', async () => {
        if (!deferredPrompt) {
            return;
        }

        deferredPrompt.prompt();
        await deferredPrompt.userChoice;
        deferredPrompt = null;
        buttons.forEach((b) => b.classList.add('hidden'));
    }));

    window.addEventListener('appinstalled', () => buttons.forEach((b) => b.classList.add('hidden')));
}

document.addEventListener('DOMContentLoaded', () => {
    registerServiceWorker();
    bindLightboxes();
    bindReveals();
    bindCounters();
    bindFilters();
    bindStickyHeader();
    startCountdowns();
    bindToggles();
    bindConfirms();
    bindPasswordToggles();
    bindSubmitOnce();
});
