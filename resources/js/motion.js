/**
 * Motoworld motion — scroll reveals, split-word headings and count-ups.
 *
 * Markup API (all optional, works on any element, Blade or Livewire):
 *   data-reveal            fade up (default)
 *   data-reveal="fade|left|right|zoom|clip|blur"
 *   data-reveal-delay="120"  extra delay in ms
 *   data-stagger           children animate one after another (each child gets data-reveal)
 *   data-split             heading: words rise out of a mask one by one
 *   data-count             number counts up from 0 when it scrolls into view
 *
 * Why the Web Animations API instead of toggling classes: Livewire re-renders morph
 * the DOM back to the server's HTML, which would strip an "is-visible" class and hide
 * content again. Animations live outside the markup, so re-renders can't undo them.
 *
 * Content is never hidden without JS or with "reduce motion" switched on: the <head>
 * only adds .motion-ready when motion is allowed, and a watchdog removes it if this
 * file fails to load.
 */

const EASE = 'cubic-bezier(.2,.7,.2,1)';
const BATCH_STEP = 80;   // ms between items that enter the viewport together
const MAX_BATCH_DELAY = 480;

const FROM = {
    up: { opacity: 0, transform: 'translate3d(0,28px,0)' },
    fade: { opacity: 0 },
    left: { opacity: 0, transform: 'translate3d(-36px,0,0)' },
    right: { opacity: 0, transform: 'translate3d(36px,0,0)' },
    zoom: { opacity: 0, transform: 'scale(.94)' },
    blur: { opacity: 0, filter: 'blur(12px)', transform: 'scale(1.03)' },
    clip: { opacity: 0, clipPath: 'inset(0 0 100% 0 round 1.5rem)', transform: 'scale(1.04)' },
};
const TO = {
    up: { opacity: 1, transform: 'none' },
    fade: { opacity: 1 },
    left: { opacity: 1, transform: 'none' },
    right: { opacity: 1, transform: 'none' },
    zoom: { opacity: 1, transform: 'none' },
    blur: { opacity: 1, filter: 'blur(0)', transform: 'none' },
    clip: { opacity: 1, clipPath: 'inset(0 0 0% 0 round 1.5rem)', transform: 'none' },
};
const DURATION = { clip: 1100, blur: 900, fade: 800 };

const armed = new WeakMap(); // element -> { play() }
let observer;

function arm(el) {
    if (armed.has(el)) return;
    const kind = FROM[el.dataset.reveal] ? el.dataset.reveal : 'up';
    // While waiting, hold the element with opacity only. Clip-paths and transforms are
    // applied once it is in view: IntersectionObserver treats a fully clipped element
    // as invisible, so a pre-clipped element would never be detected.
    const hold = el.animate([{ opacity: 0 }, { opacity: 0 }], { duration: 1, fill: 'both' });
    hold.pause();
    armed.set(el, {
        play(delay) {
            el.animate([FROM[kind], TO[kind]], {
                duration: DURATION[kind] ?? 750, easing: EASE, fill: 'backwards',
                delay: delay + (+el.dataset.revealDelay || 0),
            });
            hold.cancel(); // the reveal's "backwards" fill now holds the start frame
            if (el.hasAttribute('data-count')) countUp(el, delay);
        },
    });
    observer.observe(el);
}

function splitWords(el) {
    if (el.dataset.splitDone) return;
    el.dataset.splitDone = '1';
    const words = [];
    const walk = (node) => {
        for (const child of [...node.childNodes]) {
            if (child.nodeType === Node.TEXT_NODE) {
                const parts = child.textContent.split(/(\s+)/);
                if (parts.every(p => !p.trim())) continue;
                const frag = document.createDocumentFragment();
                for (const part of parts) {
                    if (!part) continue;
                    if (!part.trim()) { frag.append(part); continue; }
                    const mask = document.createElement('span');
                    mask.className = 'split-mask';
                    const word = document.createElement('span');
                    word.className = 'split-word';
                    word.textContent = part;
                    mask.append(word);
                    frag.append(mask);
                    words.push(word);
                }
                child.replaceWith(frag);
            } else if (child.nodeType === Node.ELEMENT_NODE && child.namespaceURI === 'http://www.w3.org/1999/xhtml') {
                walk(child);
            }
        }
    };
    walk(el);

    const anims = words.map((w, i) => {
        const a = w.animate(
            [{ transform: 'translate3d(0,110%,0) rotate(4deg)', opacity: 0 }, { transform: 'none', opacity: 1 }],
            { duration: 900, delay: i * 55, easing: 'cubic-bezier(.16,1,.3,1)', fill: 'both' },
        );
        a.pause();
        return a;
    });
    armed.set(el, {
        play(delay) {
            anims.forEach((a) => {
                a.effect.updateTiming({ delay: a.effect.getTiming().delay + delay });
                a.play();
                a.finished.then(() => a.cancel()).catch(() => {});
            });
        },
    });
    observer.observe(el);
}

function countUp(el, delay = 0) {
    const raw = el.textContent.trim();
    const target = parseFloat(raw.replace(/[^0-9.]/g, ''));
    if (!isFinite(target)) return;
    const decimals = (raw.split('.')[1] || '').replace(/\D/g, '').length;
    const prefix = raw.match(/^[^0-9]*/)[0];
    const suffix = raw.match(/[^0-9.]*$/)[0];
    const duration = 1600;
    const start = performance.now() + delay;
    const tick = (now) => {
        const t = Math.min(1, Math.max(0, (now - start) / duration));
        const eased = 1 - Math.pow(2, -10 * t); // ease-out expo
        el.textContent = prefix + (target * (t === 1 ? 1 : eased)).toFixed(decimals) + suffix;
        if (t < 1) requestAnimationFrame(tick);
    };
    el.textContent = prefix + (0).toFixed(decimals) + suffix;
    requestAnimationFrame(tick);
}

function onIntersect(entries) {
    const entering = entries.filter(e => e.isIntersecting)
        .sort((a, b) => (a.boundingClientRect.top - b.boundingClientRect.top) || (a.boundingClientRect.left - b.boundingClientRect.left));
    entering.forEach((entry, i) => {
        observer.unobserve(entry.target);
        armed.get(entry.target)?.play(Math.min(i * BATCH_STEP, MAX_BATCH_DELAY));
    });
}

function scan(root = document) {
    if (!(root instanceof Element || root instanceof Document)) return;
    const q = (sel) => [...(root.matches?.(sel) ? [root] : []), ...root.querySelectorAll(sel)];

    q('[data-stagger]').forEach((group) => {
        [...group.children].forEach((child) => {
            if (!child.hasAttribute('data-reveal')) child.setAttribute('data-reveal', group.dataset.stagger || 'up');
        });
    });
    q('[data-split]').forEach(splitWords);
    q('[data-reveal], [data-count]').forEach(arm);
}

export function initMotion() {
    const html = document.documentElement;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (reduce.matches || !('animate' in Element.prototype) || !('IntersectionObserver' in window)) {
        html.classList.remove('motion-ready');
        return;
    }

    observer = new IntersectionObserver(onIntersect, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    scan(document);
    html.classList.add('motion-booted'); // hand-off: CSS pre-hide no longer needed

    // New content from Livewire updates, "show more", etc. wire:navigate swaps <body>,
    // so the watcher is re-attached to the new body after every navigation.
    const watcher = new MutationObserver((mutations) => {
        for (const m of mutations) m.addedNodes.forEach((n) => n.nodeType === 1 && scan(n));
    });
    const watch = () => { watcher.disconnect(); watcher.observe(document.body, { childList: true, subtree: true }); };
    watch();

    document.addEventListener('livewire:navigated', () => {
        html.classList.add('motion-ready', 'motion-booted');
        scan(document);
        watch();
    });
}
