define([], function() {
    const MIN_CONTENT_WIDTH = 480;
    const DRAWER_MIN = 280;
    const DRAWER_MAX = 700;

    const LEFT_DRAWER_WIDTH = 285;

    const init = () => {
        const drawer = document.querySelector('.drawer-right');
        const page = document.querySelector('#page.drawers') || document.querySelector('#page');

        if (!drawer || !page) {
            return;
        }

        const leftDrawerOpen = () => page.classList.contains('show-drawer-left');

        const maxAllowedWidth = () => {
            const vw = window.innerWidth;
            const pagePadding = vw >= 768 ? 96 : 0;
            const leftUsed = leftDrawerOpen() ? LEFT_DRAWER_WIDTH : 0;
            return Math.max(DRAWER_MIN, Math.min(DRAWER_MAX, vw - leftUsed - pagePadding - MIN_CONTENT_WIDTH));
        };

        let lastWidth = null;

        /**
         * Apply a new drawer width.  Uses a CSS custom property on :root
         * so that the companion CSS rule on #page picks it up for
         * margin-right – no inline margin on #page at all.
         *
         * @param {number} w - The new width in pixels.
         */
        const applyWidth = (w) => {
            const clamped = Math.max(DRAWER_MIN, Math.min(maxAllowedWidth(), w));
            document.documentElement.style.setProperty('--sci-drawer-w', clamped + 'px');
            drawer.style.width = clamped + 'px';
            drawer.style.maxWidth = clamped + 'px';
            lastWidth = clamped;
        };

        let leftWasOpen = leftDrawerOpen();

        const manageLeftDrawer = () => {
            const vw = window.innerWidth;
            const drawerW = parseInt(getComputedStyle(drawer).width, 10) || DRAWER_MIN;
            const pagePadding = vw >= 768 ? 96 : 0;
            const spaceForContent = vw - drawerW - pagePadding - (leftDrawerOpen() ? LEFT_DRAWER_WIDTH : 0);

            if (spaceForContent < MIN_CONTENT_WIDTH && leftDrawerOpen()) {
                const toggle = document.querySelector(
                    '[data-toggler="drawers"][data-action="toggle"][data-target$="drawers-courseindex"]'
                ) || document.querySelector(
                    '.drawer-left-toggle button, .drawer-left-toggle .btn'
                );
                if (toggle) {
                    leftWasOpen = true;
                    toggle.click();
                }
            } else if (!leftDrawerOpen() && leftWasOpen) {
                const needed = drawerW + LEFT_DRAWER_WIDTH + pagePadding + MIN_CONTENT_WIDTH;
                if (vw >= needed) {
                    const toggle = document.querySelector(
                        '[data-toggler="drawers"][data-action="toggle"][data-target$="drawers-courseindex"]'
                    ) || document.querySelector(
                        '.drawer-left-toggle button, .drawer-left-toggle .btn'
                    );
                    if (toggle) {
                        toggle.click();
                        leftWasOpen = false;
                    }
                }
            }
        };

        const openDrawer = () => {
            if (document.body.classList.contains('drawer-open-right') && !drawer.classList.contains('hidden')) {
                return;
            }
            drawer.classList.remove('hidden');
            drawer.classList.add('show');
            document.body.classList.add('drawer-open-right');
            page.classList.add('show-drawer-right');
        };
        openDrawer();

        const initialWidth = maxAllowedWidth();
        applyWidth(initialWidth);
        manageLeftDrawer();

        const handle = document.createElement('div');
        handle.className = 'block-drawer-resize';
        drawer.appendChild(handle);

        handle.addEventListener('pointerdown', (event) => {
            const startX = event.clientX;
            const startWidth = drawer.offsetWidth;
            let pendingWidth = null;
            let rafId = null;

            drawer.style.transition = 'none';
            page.style.transition = 'none';
            handle.setPointerCapture(event.pointerId);
            document.body.style.userSelect = 'none';

            const resize = (e) => {
                pendingWidth = Math.max(DRAWER_MIN, Math.min(DRAWER_MAX, startWidth + startX - e.clientX));
                if (rafId === null) {
                    rafId = requestAnimationFrame(() => {
                        applyWidth(pendingWidth);
                        manageLeftDrawer();
                        rafId = null;
                    });
                }
            };

            const stop = () => {
                document.removeEventListener('pointermove', resize);
                document.removeEventListener('pointerup', stop);
                if (rafId !== null) {
                    cancelAnimationFrame(rafId);
                    rafId = null;
                }
                applyWidth(parseInt(getComputedStyle(drawer).width, 10) || DRAWER_MIN);
                drawer.style.transition = '';
                page.style.transition = '';
                document.body.style.userSelect = '';
            };

            document.addEventListener('pointermove', resize);
            document.addEventListener('pointerup', stop);
        });

        const collapseBtn = document.querySelector('.scieneers-collapse');
        const expandBtn  = document.querySelector('.scieneers-expand');

        if (collapseBtn) {
            collapseBtn.addEventListener('click', () => {
                applyWidth(DRAWER_MIN);
                manageLeftDrawer();
            });
        }

        if (expandBtn) {
            expandBtn.addEventListener('click', () => {
                applyWidth(maxAllowedWidth());
                manageLeftDrawer();
            });
        }

        let resizeTimer = null;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                applyWidth(parseInt(getComputedStyle(drawer).width, 10) || DRAWER_MIN);
                manageLeftDrawer();
            }, 60);
        });

        const observer = new MutationObserver(() => {
            const isHidden = drawer.classList.contains('hidden') || !drawer.classList.contains('show');
            if (isHidden) {
                document.documentElement.style.removeProperty('--sci-drawer-w');
                drawer.style.width = '';
                drawer.style.maxWidth = '';
            } else {
                applyWidth(lastWidth || initialWidth);
                manageLeftDrawer();
            }
        });
        observer.observe(drawer, {attributes: true, attributeFilter: ['class']});


    };

    return {init};
});