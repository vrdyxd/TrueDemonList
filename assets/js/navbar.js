/**
 * True DemonList — Mega-Navbar Dropdowns, Info Modals & Mobile Drawer Controller
 * Guarantees only ONE dropdown is ever visible at a time (no hover+click sticking or overlap).
 */
(() => {
    'use strict';

    const closeTimers = new WeakMap();

    function setOpen(dd, open) {
        const timer = closeTimers.get(dd);
        if (timer) {
            clearTimeout(timer);
            closeTimers.delete(dd);
        }
        dd.classList.toggle('is-open', open);
        const trigger = dd.querySelector('[data-dropdown-trigger]');
        if (trigger) {
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    }

    function closeAllDropdowns(except = null) {
        document.querySelectorAll('.dll-dropdown.is-open').forEach((dd) => {
            if (dd !== except) {
                setOpen(dd, false);
                const trigger = dd.querySelector('[data-dropdown-trigger]');
                if (trigger && document.activeElement === trigger) {
                    trigger.blur();
                }
            }
        });
    }

    function openModal(id) {
        closeAllDropdowns();
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeAllModals() {
        document.querySelectorAll('.dll-info-modal.is-open').forEach((m) => {
            m.classList.remove('is-open');
        });
        const mobileNav = document.getElementById('dll-mobile-nav');
        if (!mobileNav || !mobileNav.classList.contains('is-open')) {
            document.body.style.overflow = '';
        }
    }

    function init() {
        const canHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

        document.querySelectorAll('.dll-dropdown').forEach((dd) => {
            const trigger = dd.querySelector('[data-dropdown-trigger]');
            if (!trigger) return;

            if (canHover) {
                dd.addEventListener('mouseenter', () => {
                    closeAllDropdowns(dd);
                    setOpen(dd, true);
                });

                dd.addEventListener('mouseleave', () => {
                    const timer = setTimeout(() => {
                        setOpen(dd, false);
                    }, 120);
                    closeTimers.set(dd, timer);
                });
            }

            trigger.addEventListener('click', (ev) => {
                ev.preventDefault();
                ev.stopPropagation();
                const willOpen = !dd.classList.contains('is-open');
                closeAllDropdowns(willOpen ? dd : null);
                setOpen(dd, willOpen);
                if (!willOpen) {
                    trigger.blur();
                }
            });
        });

        document.addEventListener('click', (ev) => {
            if (!ev.target.closest('.dll-dropdown')) {
                closeAllDropdowns();
            }
        });

        // Info modals (Staff & Contact Us)
        document.querySelectorAll('[data-open-modal]').forEach((btn) => {
            btn.addEventListener('click', (ev) => {
                ev.preventDefault();
                const id = btn.getAttribute('data-open-modal');
                if (id) openModal(id);
                const mobileNav = document.getElementById('dll-mobile-nav');
                if (mobileNav && mobileNav.classList.contains('is-open')) {
                    mobileNav.classList.remove('is-open');
                }
            });
        });

        document.querySelectorAll('[data-close-modal]').forEach((btn) => {
            btn.addEventListener('click', closeAllModals);
        });

        document.querySelectorAll('.dll-info-modal').forEach((modal) => {
            modal.addEventListener('click', (ev) => {
                if (ev.target === modal) closeAllModals();
            });
        });

        document.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape') {
                closeAllDropdowns();
                closeAllModals();
                const mobileNav = document.getElementById('dll-mobile-nav');
                if (mobileNav && mobileNav.classList.contains('is-open')) {
                    mobileNav.classList.remove('is-open');
                    document.body.style.overflow = '';
                }
            }
        });

        // Mobile Drawer Toggle
        const burger = document.getElementById('dll-mobile-toggle');
        const mobileNav = document.getElementById('dll-mobile-nav');
        if (burger && mobileNav) {
            burger.addEventListener('click', () => {
                const open = !mobileNav.classList.contains('is-open');
                mobileNav.classList.toggle('is-open', open);
                burger.setAttribute('aria-expanded', open ? 'true' : 'false');
                document.body.style.overflow = open ? 'hidden' : '';
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
