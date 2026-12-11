// UI animations shared by the pages. No dependencies.
// Every animation uses CSS transitions or the Web Animations API, and running
// animations are cancelled before a new one starts, so they can be interrupted.
const Anim = (() => {
    const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const EASE = 'cubic-bezier(0.22, 1, 0.36, 1)';
    const SPRING = 'cubic-bezier(0.34, 1.56, 0.64, 1)';

    function cancel(el) {
        el.getAnimations().forEach(a => a.cancel());
    }

    // 02 Tab indicator: an element that slides to the active item
    function tabIndicator(host, itemSelector, activeSelector, kind = 'pill') {
        if (!host) return;
        host.classList.add('tab-indicator-host');
        const indicator = document.createElement('span');
        indicator.className = 'tab-indicator ' + kind;
        indicator.setAttribute('aria-hidden', 'true');
        host.prepend(indicator);

        function place(instant) {
            const active = host.querySelector(activeSelector);
            if (!active) { indicator.style.opacity = 0; return; }
            const hostRect = host.getBoundingClientRect();
            const r = active.getBoundingClientRect();
            const x = r.left - hostRect.left + host.scrollLeft;
            const y = kind === 'bar' ? r.bottom - hostRect.top - 3 : r.top - hostRect.top;
            if (instant) indicator.style.transition = 'none';
            indicator.style.opacity = 1;
            indicator.style.width = r.width + 'px';
            if (kind === 'pill') indicator.style.height = r.height + 'px';
            indicator.style.transform = `translate(${x}px, ${y}px)`;
            if (instant) { indicator.offsetWidth; indicator.style.transition = ''; }
        }

        // follow class changes made by the page's own code (filters, Bootstrap tabs)
        const observer = new MutationObserver(() => place(false));
        host.querySelectorAll(itemSelector).forEach(item => observer.observe(item, { attributes: true, attributeFilter: ['class'] }));
        window.addEventListener('resize', () => place(true));
        if (document.fonts) document.fonts.ready.then(() => place(true));
        place(true);
    }

    // 03 Number counter: counts up to data-count-to when the element becomes visible
    function countUp(el, duration = 1200) {
        const target = parseFloat(el.dataset.countTo ?? el.textContent);
        if (isNaN(target)) return;
        const decimals = parseInt(el.dataset.decimals || '0', 10);
        const format = v => v.toLocaleString('it-IT', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
        el.classList.add('count-up');
        if (reduced()) { el.textContent = format(target); return; }
        el.textContent = format(0);
        const start = performance.now();
        function frame(now) {
            const t = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            el.textContent = format(target * eased);
            if (t < 1) requestAnimationFrame(frame);
        }
        requestAnimationFrame(frame);
    }

    function countUpOnView(selector) {
        const els = document.querySelectorAll(selector);
        if (!('IntersectionObserver' in window)) { els.forEach(el => countUp(el)); return; }
        const io = new IntersectionObserver(entries => {
            entries.forEach(e => {
                if (e.isIntersecting) { countUp(e.target); io.unobserve(e.target); }
            });
        }, { threshold: 0.4 });
        els.forEach(el => io.observe(el));
    }

    // 10 Animated sorting and filtering (FLIP): items glide from their old position to the new one
    function flip(container, itemSelector, mutate) {
        const items = [...container.querySelectorAll(itemSelector)];
        const before = new Map();
        items.forEach(el => {
            if (el.offsetParent !== null) before.set(el, el.getBoundingClientRect());
        });
        mutate();
        if (reduced()) return;
        items.forEach(el => {
            if (el.offsetParent === null) return;
            const first = before.get(el);
            const last = el.getBoundingClientRect();
            cancel(el);
            if (!first) {
                el.animate([{ opacity: 0, transform: 'scale(0.92)' }, { opacity: 1, transform: 'none' }],
                    { duration: 320, easing: EASE });
                return;
            }
            const dx = first.left - last.left;
            const dy = first.top - last.top;
            if (dx || dy) {
                el.animate([{ transform: `translate(${dx}px, ${dy}px)` }, { transform: 'none' }],
                    { duration: 420, easing: EASE });
            }
        });
    }

    // 07 Heart pop with a ring burst
    function heartPop(button, filled) {
        if (reduced()) return;
        const icon = button.querySelector('.bi');
        cancel(icon);
        icon.animate(filled
            ? [{ scale: 1 }, { scale: 1.45 }, { scale: 0.9 }, { scale: 1 }]
            : [{ scale: 1 }, { scale: 0.7 }, { scale: 1 }],
            { duration: filled ? 520 : 260, easing: SPRING });
        if (filled) {
            const ring = document.createElement('span');
            ring.className = 'heart-burst';
            button.appendChild(ring);
            ring.animate([{ transform: 'scale(0.6)', opacity: 1 }, { transform: 'scale(1.8)', opacity: 0 }],
                { duration: 500, easing: EASE }).onfinish = () => ring.remove();
        }
    }

    // small bounce used for counters and icons that receive something
    function bump(el) {
        if (!el || reduced()) return;
        cancel(el);
        // the individual `scale` property composes with any positioning transform the element already has
        el.animate([{ scale: 1 }, { scale: 1.35 }, { scale: 1 }], { duration: 380, easing: SPRING });
    }

    // collapse an element out of the layout, and bring it back
    function collapse(el) {
        el.style.overflow = 'hidden';
        const h = el.getBoundingClientRect().height;
        const cs = getComputedStyle(el);
        cancel(el);
        if (reduced()) { el.hidden = true; return Promise.resolve(); }
        const a = el.animate([
            { height: h + 'px', opacity: 1, marginTop: cs.marginTop, marginBottom: cs.marginBottom, transform: 'none' },
            { height: '0px', opacity: 0, marginTop: '0px', marginBottom: '0px', transform: 'translateX(-24px)' }
        ], { duration: 360, easing: EASE, fill: 'forwards' });
        return a.finished.then(() => { el.hidden = true; cancel(el); }).catch(() => {});
    }

    function expand(el) {
        el.hidden = false;
        cancel(el);
        if (reduced()) return;
        const h = el.getBoundingClientRect().height;
        el.animate([
            { height: '0px', opacity: 0, transform: 'translateX(-24px)' },
            { height: h + 'px', opacity: 1, transform: 'none' }
        ], { duration: 360, easing: EASE }).onfinish = () => { el.style.overflow = ''; };
    }

    // 13 Undo toast: one at a time; a new one replaces the previous
    let current = null;
    function undoToast(message, onUndo, duration = 5000) {
        if (current) current.close();
        const toast = document.createElement('div');
        toast.className = 'undo-toast';
        toast.setAttribute('role', 'status');
        toast.innerHTML = '<span class="undo-msg"></span><button type="button" class="btn btn-link btn-sm p-0">Annulla</button><span class="undo-progress"></span>';
        toast.querySelector('.undo-msg').textContent = message;
        document.body.appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('show'));

        const bar = toast.querySelector('.undo-progress');
        const timer = bar.animate([{ transform: 'scaleX(1)' }, { transform: 'scaleX(0)' }], { duration, easing: 'linear', fill: 'forwards' });
        let closed = false;
        const close = () => {
            if (closed) return;
            closed = true;
            timer.cancel();
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 400);
            if (current && current.toast === toast) current = null;
        };
        timer.onfinish = close;
        // pause the countdown while the pointer is on the toast
        toast.addEventListener('mouseenter', () => timer.pause());
        toast.addEventListener('mouseleave', () => timer.play());
        toast.querySelector('button').addEventListener('click', () => { close(); onUndo(); });
        current = { toast, close };
        return current;
    }

    return { reduced, tabIndicator, countUp, countUpOnView, flip, heartPop, bump, collapse, expand, undoToast };
})();
