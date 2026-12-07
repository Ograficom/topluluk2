(() => {
    'use strict';
    // Shared animation for every word mask. Motion formula from the supplied Canvas.
    if (window.__ografiSpamParticles) return;
    window.__ografiSpamParticles = true;
    const selector = '[data-spam-particles]';
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
    const states = new Map();
    const visible = new Set();
    let raf = 0, last = 0;
    const speed = 1;

    function draw(state, animate) {
        const { canvas: c, ctx, pts, el } = state;
        ctx.clearRect(0, 0, c.width, c.height);
        const color = getComputedStyle(el).color;
        if (animate) state.t += 0.08 * speed;
        const t = state.t;
        for (const p of pts) {
            const jx = animate ? Math.sin(t + p.ph) * 3.5 * speed + (Math.random() - 0.5) * 4 * speed : 0;
            const jy = animate ? Math.cos(t * 1.2 + p.ph) * 3.5 * speed + (Math.random() - 0.5) * 4 * speed : 0;
            ctx.fillStyle = color;
            ctx.globalAlpha = p.alpha;
            ctx.beginPath();
            ctx.arc(p.x + jx, p.y + jy, p.r, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.globalAlpha = 1;
    }

    function frame(now) {
        raf = 0;
        if (document.hidden || reduce.matches || !visible.size) return;
        if (!last || now - last >= 30) {
            last = now;
            for (const el of visible) {
                const state = states.get(el);
                if (state && el.isConnected) draw(state, true);
            }
        }
        schedule();
    }
    function schedule() {
        if (!raf && !document.hidden && !reduce.matches && visible.size) raf = requestAnimationFrame(frame);
    }

    const intersection = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
        for (const entry of entries) {
            if (entry.isIntersecting && states.has(entry.target)) {
                visible.add(entry.target);
                draw(states.get(entry.target), false);
            } else visible.delete(entry.target);
        }
        schedule();
    }) : null;

    function setup(el) {
        if (states.has(el)) return;
        const fallback = el.querySelector('svg');
        if (!fallback) return;
        const box = fallback.getAttribute('viewBox').split(/\s+/).map(Number);
        const c = document.createElement('canvas');
        c.width = box[2]; c.height = box[3];
        c.setAttribute('aria-hidden', 'true');
        c.style.cssText = 'display:block;width:100%;height:100%;max-width:none;pointer-events:none';
        const ctx = c.getContext('2d');
        if (!ctx) return;
        const pts = Array.from(fallback.querySelectorAll('circle'), p => ({
            x: Number(p.getAttribute('cx')), y: Number(p.getAttribute('cy')),
            r: Number(p.getAttribute('r')), alpha: Number(p.getAttribute('opacity')),
            ph: Math.random() * Math.PI * 2
        }));
        if (!pts.length) return;
        const state = { el, canvas: c, ctx, pts, t: 0 };
        states.set(el, state);
        draw(state, false);
        fallback.style.display = 'none';
        el.append(c);
        if (intersection) intersection.observe(el);
        else visible.add(el);
        schedule();
    }

    function scan(root) {
        if (root.matches?.(selector)) setup(root);
        root.querySelectorAll?.(selector).forEach(setup);
    }

    function refresh() {
        if (raf) cancelAnimationFrame(raf);
        raf = 0; last = 0;
        if (!document.hidden) {
            for (const el of visible) if (states.has(el)) draw(states.get(el), false);
            schedule();
        }
    }

    scan(document);
    new MutationObserver(records => {
        let removed = false;
        for (const record of records) {
            if (record.type === 'attributes') {
                refresh();
                continue;
            }
            for (const node of record.addedNodes) if (node.nodeType === 1) scan(node);
            if (record.removedNodes.length) removed = true;
        }
        if (removed) for (const el of states.keys()) if (!el.isConnected) {
            intersection?.unobserve(el);
            visible.delete(el);
            states.delete(el);
        }
        schedule();
    }).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-theme'] });
    document.addEventListener('visibilitychange', refresh);
    reduce.addEventListener?.('change', refresh);
})();
