import Swal from 'sweetalert2';
import * as bootstrap from 'bootstrap';
import Lenis from 'lenis';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { flashToasts, confirmDeletes, initTooltips } from './flash';

gsap.registerPlugin(ScrollTrigger);
window.bootstrap = bootstrap;
window.hmifSwal = Swal;

document.documentElement.classList.add('js-enabled');
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if (reduced) document.documentElement.classList.add('reduced-motion');
const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

// ---------- Smooth scroll (Lenis) ----------
if (!reduced) {
    const lenis = new Lenis({ lerp: 0.12, smoothWheel: true });
    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((time) => lenis.raf(time * 1000));
    gsap.ticker.lagSmoothing(0);
}

// ---------- Loader & fast route transition ----------
const loader = document.getElementById('hmif-loader');
let isNavigating = false;

function hideLoader() {
    if (!loader || loader.classList.contains('loaded')) return;
    loader.classList.add('loaded');
    setTimeout(() => loader.remove(), 280);
}

if (loader) {
    if (document.readyState === 'interactive' || document.readyState === 'complete') {
        hideLoader();
    } else {
        document.addEventListener('DOMContentLoaded', hideLoader, { once: true });
    }
}

// Prefetch internal routes on hover so navbar transitions feel instant.
const prefetchedUrls = new Set();
document.addEventListener('pointerenter', (e) => {
    const link = e.target.closest?.('a[href]');
    if (!link || link.target === '_blank' || link.hasAttribute('download')) return;
    const url = link.href;
    if (!url.startsWith(window.location.origin) || url.includes('#')) return;
    if (url === window.location.href || prefetchedUrls.has(url)) return;
    prefetchedUrls.add(url);
    const hint = document.createElement('link');
    hint.rel = 'prefetch';
    hint.href = url;
    document.head.appendChild(hint);
}, true);

// Non-blocking subtle fade + pause heavy loops on navigation so browser switches routes immediately.
document.addEventListener('click', (e) => {
    const link = e.target.closest('a[href]');
    if (!link || link.target === '_blank' || link.hasAttribute('download')) return;
    if (link.classList.contains('dropdown-toggle')) return;
    const url = link.href;
    if (!url.startsWith(window.location.origin)) return;
    if (url.split('#')[0] === window.location.href.split('#')[0]) return;
    if (link.closest('[data-no-transition]') || link.hasAttribute('data-no-transition')) return;

    isNavigating = true;
    const bar = document.querySelector('.hmif-scroll-progress');
    if (bar) {
        bar.style.transformOrigin = 'left center';
        bar.style.transform = 'scaleX(0.35)';
    }
});

window.addEventListener('pageshow', (e) => {
    isNavigating = false;
    if (!e.persisted) return;
    gsap.set('.transition-veil', { scaleY: 0 });
    gsap.set('.page-content', { opacity: 1, y: 0 });
    gsap.set('.hmif-navbar', { opacity: 1, y: 0 });
    hideLoader();
});

// ---------- Navbar scroll state ----------
const navbar = document.querySelector('.hmif-navbar');
if (navbar) {
    const setScrolled = () => navbar.classList.toggle('scrolled', window.scrollY > 40);
    setScrolled();
    window.addEventListener('scroll', setScrolled, { passive: true });

    const mainNav = document.getElementById('mainNav');
    if (mainNav) {
        mainNav.addEventListener('show.bs.collapse', () => navbar.classList.add('menu-open'));
        mainNav.addEventListener('hidden.bs.collapse', () => navbar.classList.remove('menu-open'));
        mainNav.addEventListener('click', (e) => {
            const link = e.target.closest('a[href]');
            if (!link || link.classList.contains('dropdown-toggle')) return;
            if (window.innerWidth < 992) {
                bootstrap.Collapse.getOrCreateInstance(mainNav, { toggle: false }).hide();
            }
        });
    }
}

// ---------- Scroll reveals ----------
if (!reduced) {
    gsap.utils.toArray('.gs_reveal').forEach((el) => {
        gsap.fromTo(
            el,
            { opacity: 0, y: Number(el.dataset.revealY || 22) },
            {
                opacity: 1,
                y: 0,
                duration: 0.55,
                ease: 'power3.out',
                delay: Number(el.dataset.revealDelay || 0),
                scrollTrigger: { trigger: el, start: 'top 95%', once: true },
            }
        );
    });

    gsap.utils.toArray('.gs_stagger').forEach((group) => {
        gsap.fromTo(
            group.children,
            { opacity: 0, y: 24 },
            {
                opacity: 1,
                y: 0,
                duration: 0.52,
                stagger: Math.min(Number(group.dataset.stagger || 0.08), 0.09),
                ease: 'power3.out',
                scrollTrigger: { trigger: group, start: 'top 94%', once: true },
            }
        );
    });

    // Text reveal for headings (no clipPath so descenders like j, y, g never clip)
    gsap.utils.toArray('.gs_text_reveal').forEach((el) => {
        gsap.fromTo(
            el,
            { opacity: 0, y: 18 },
            {
                opacity: 1,
                y: 0,
                duration: 0.55,
                ease: 'power3.out',
                scrollTrigger: { trigger: el, start: 'top 95%', once: true },
            }
        );
    });

    // Image reveal (clip)
    gsap.utils.toArray('.gs_img_reveal').forEach((el) => {
        gsap.fromTo(el, { clipPath: 'inset(6% 6% 6% 6%)', opacity: 0.5 }, {
            clipPath: 'inset(0% 0% 0% 0%)', opacity: 1, duration: 0.65, ease: 'power3.out',
            scrollTrigger: { trigger: el, start: 'top 94%', once: true },
        });
    });
}

// ---------- Hero intro ----------
const hero = document.querySelector('.hmif-hero');
if (hero && !reduced) {
    const tl = gsap.timeline({ defaults: { ease: 'power3.out' } });
    tl.from('.hero-intro-item', { opacity: 0, y: 42, stagger: 0.12, duration: 0.9 }, 0.2)
        .from('.hero-decor', { opacity: 0, scale: 0.6, stagger: 0.15, duration: 1.2 }, 0.1);
    gsap.to('.hero-shape.s1', { y: -40, rotation: 8, duration: 6, yoyo: true, repeat: -1, ease: 'sine.inOut' });
    gsap.to('.hero-shape.s2', { y: 30, rotation: -6, duration: 7, yoyo: true, repeat: -1, ease: 'sine.inOut' });
    // Light parallax
    document.querySelectorAll('[data-parallax]').forEach((el) => {
        gsap.to(el, {
            y: Number(el.dataset.parallax),
            ease: 'none',
            scrollTrigger: { trigger: el.closest('section') || hero, start: 'top top', end: 'bottom top', scrub: true },
        });
    });

    // Pointer parallax: stage berputar mengikuti kursor, chip di kedalaman berbeda
    // otomatis bergeser lebih jauh sehingga komposisinya terasa tiga dimensi.
    const stage = hero.querySelector('.hero-stage-inner');
    if (stage && finePointer) {
        const stageRx = gsap.quickTo(stage, 'rotationX', { duration: 0.6, ease: 'power3.out' });
        const stageRy = gsap.quickTo(stage, 'rotationY', { duration: 0.6, ease: 'power3.out' });
        stageRx(-4);
        stageRy(0);
        hero.addEventListener('pointermove', (e) => {
            const rect = hero.getBoundingClientRect();
            stageRy(((e.clientX - rect.left) / rect.width - 0.5) * 16);
            stageRx(-((e.clientY - rect.top) / rect.height - 0.5) * 12 - 4);
        });
        hero.addEventListener('pointerleave', () => { stageRx(-4); stageRy(0); });
    }
}

// ---------- Animated counters ----------
document.querySelectorAll('[data-counter]').forEach((el) => {
    const target = Number(el.dataset.counter) || 0;
    if (reduced) { el.textContent = target.toLocaleString('id-ID'); return; }
    const obj = { v: 0 };
    ScrollTrigger.create({
        trigger: el,
        start: 'top 90%',
        once: true,
        onEnter: () => {
            gsap.from(el, {
                rotationX: -62, transformPerspective: 600, transformOrigin: '50% 50%',
                duration: 0.8, ease: 'back.out(1.4)',
            });
            gsap.to(obj, {
                v: target,
                duration: 2,
                ease: 'power2.out',
                onUpdate: () => (el.textContent = Math.round(obj.v).toLocaleString('id-ID')),
            });
        },
    });
});

// ---------- 3D tilt + spotlight ----------
// Hanya untuk pointer halus (mouse/trackpad) dan saat motion diizinkan.
// Otomatis aktif untuk semua kartu .hmif-card (kecuali form filter) & .org-node di seluruh halaman publik.
if (finePointer && !reduced) {
    document.documentElement.classList.add('js-tilt');
    const tiltTargets = new Set([
        ...document.querySelectorAll('[data-tilt]'),
        ...document.querySelectorAll('.hmif-card:not(form):not([data-no-tilt]), .org-node'),
    ]);
    tiltTargets.forEach((card) => {
        card.classList.add('hmif-tilt-ready');
        gsap.set(card, { transformPerspective: 800 });
        const rx = gsap.quickTo(card, 'rotationX', { duration: 0.35, ease: 'power3.out' });
        const ry = gsap.quickTo(card, 'rotationY', { duration: 0.35, ease: 'power3.out' });
        const ty = gsap.quickTo(card, 'y', { duration: 0.3, ease: 'power3.out' });
        card.addEventListener('pointermove', (e) => {
            const rect = card.getBoundingClientRect();
            const px = (e.clientX - rect.left) / rect.width;
            const py = (e.clientY - rect.top) / rect.height;
            card.style.setProperty('--mx', (px * 100).toFixed(2) + '%');
            card.style.setProperty('--my', (py * 100).toFixed(2) + '%');
            ry((px - 0.5) * 10);
            rx(-(py - 0.5) * 8);
        });
        card.addEventListener('pointerenter', () => ty(-9));
        card.addEventListener('pointerleave', () => { rx(0); ry(0); ty(0); });
    });
}

// ---------- Scroll progress ----------
if (!reduced) {
    const progress = document.createElement('div');
    progress.className = 'hmif-scroll-progress';
    progress.setAttribute('aria-hidden', 'true');
    document.body.appendChild(progress);
    gsap.to(progress, {
        scaleX: 1,
        ease: 'none',
        scrollTrigger: { trigger: document.body, start: 'top top', end: 'bottom bottom', scrub: 0.3 },
    });
}

// ---------- Timeline progress ----------
gsap.utils.toArray('.gs_timeline_line').forEach((el) => {
    gsap.fromTo(el, { scaleY: 0 }, {
        scaleY: 1, transformOrigin: 'top', ease: 'none',
        scrollTrigger: { trigger: el.parentElement, start: 'top 75%', end: 'bottom 55%', scrub: 0.6 },
    });
});

// ---------- Gallery filter ----------
document.querySelectorAll('[data-gallery-filter]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const group = btn.dataset.galleryGroup || 'default';
        const value = btn.dataset.galleryFilter;
        document.querySelectorAll('[data-gallery-filter][data-gallery-group="' + group + '"]').forEach((b) => {
            b.classList.remove('active', 'btn-primary');
            b.classList.add('btn-outline-primary');
        });
        btn.classList.add('active', 'btn-primary');
        btn.classList.remove('btn-outline-primary');

        document.querySelectorAll('[data-gallery-item][data-gallery-group="' + group + '"]').forEach((item) => {
            const show = value === 'all' || (item.dataset.galleryTags || '').split('|').includes(value);
            if (reduced) { item.classList.toggle('d-none', !show); return; }
            if (show) {
                item.classList.remove('d-none');
                gsap.fromTo(item, { opacity: 0, scale: 0.92, y: 12 }, { opacity: 1, scale: 1, y: 0, duration: 0.45, ease: 'power3.out' });
            } else {
                gsap.to(item, { opacity: 0, scale: 0.92, duration: 0.25, onComplete: () => item.classList.add('d-none') });
            }
        });
    });
});

// ---------- Lightbox ----------
const lbItems = [];
document.querySelectorAll('[data-lightbox]').forEach((item) => {
    const src = item.dataset.lightbox;
    const caption = item.getAttribute('aria-label') || item.querySelector('img')?.alt || 'Dokumentasi HMIF';
    lbItems.push({ src, caption });
    item.addEventListener('click', (e) => {
        e.preventDefault();
        openLightbox(lbItems.findIndex((x) => x.src === src));
    });
});
function openLightbox(index) {
    let box = document.getElementById('hmif-lightbox');
    if (!box) {
        box = document.createElement('div');
        box.id = 'hmif-lightbox';
        box.className = 'hmif-lightbox';
        box.innerHTML =
            '<button class="lb-close" aria-label="Tutup"><i class="bi bi-x-lg"></i></button>' +
            '<button class="lb-nav lb-prev" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></button>' +
            '<img src="" alt="Galeri HMIF">' +
            '<div class="lb-meta"><span class="lb-count"></span><span class="lb-caption"></span></div>' +
            '<button class="lb-nav lb-next" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></button>';
        document.body.appendChild(box);
        box.querySelector('.lb-close').addEventListener('click', () => box.classList.remove('open'));
        box.addEventListener('click', (e) => { if (e.target === box) box.classList.remove('open'); });
        box.querySelector('.lb-prev').addEventListener('click', () => box._step?.(-1));
        box.querySelector('.lb-next').addEventListener('click', () => box._step?.(1));
        document.addEventListener('keydown', (e) => {
            if (!box.classList.contains('open')) return;
            if (e.key === 'Escape') box.classList.remove('open');
            if (e.key === 'ArrowLeft') box._step?.(-1);
            if (e.key === 'ArrowRight') box._step?.(1);
        });
    }
    let current = Math.max(0, index);
    function show() {
        const entry = lbItems[current];
        if (!entry) return;
        const img = box.querySelector('img');
        img.src = entry.src;
        box.querySelector('.lb-count').textContent = `${current + 1} / ${lbItems.length}`;
        box.querySelector('.lb-caption').textContent = entry.caption;
        if (!reduced) gsap.fromTo(img, { opacity: 0, scale: 0.94 }, { opacity: 1, scale: 1, duration: 0.35, ease: 'power3.out' });
    }
    box._step = (dir) => {
        current = (current + dir + lbItems.length) % lbItems.length;
        show();
    };
    show();
    box.classList.add('open');
}

// ---------- Forms ----------
document.querySelectorAll('.file-drop input[type=file]').forEach((input) => {
    input.addEventListener('change', () => {
        const label = input.closest('.file-drop')?.querySelector('.file-name');
        if (label && input.files[0]) label.textContent = input.files[0].name;
    });
});

// Filter select di halaman publik langsung mengirim form pencarian.
document.querySelectorAll('select[data-auto-submit]').forEach((select) => {
    select.addEventListener('change', () => select.form?.submit());
});

flashToasts();
confirmDeletes();
initTooltips();

// ---------- Progressive skeleton shimmer for images ----------
document.querySelectorAll('.img-zoom-wrap, .gallery-item').forEach((wrap) => {
    const img = wrap.querySelector('img');
    if (!img) { wrap.classList.add('is-loaded'); return; }
    const markLoaded = () => wrap.classList.add('is-loaded');
    if (img.complete && img.naturalWidth > 0) {
        markLoaded();
    } else {
        img.addEventListener('load', markLoaded, { once: true });
        img.addEventListener('error', markLoaded, { once: true });
    }
});

// ---------- Animated progress bars ----------
if (!reduced) {
    document.querySelectorAll('[data-progress-target]').forEach((bar) => {
        const target = bar.dataset.progressTarget || '0%';
        gsap.fromTo(
            bar,
            { width: '0%' },
            {
                width: target,
                duration: 1.1,
                ease: 'power3.out',
                scrollTrigger: { trigger: bar, start: 'top 92%', once: true },
            }
        );
    });
}

// ---------- Interactive hero particle constellation ----------
if (!reduced) {
    document.querySelectorAll('.hero-constellation').forEach((constellationCanvas) => {
        const ctx = constellationCanvas.getContext('2d');
        const heroEl = constellationCanvas.closest('.hmif-hero');
        if (!ctx || !heroEl) return;

        let width = 0;
        let height = 0;
        let pointer = { x: -9999, y: -9999, active: false };
        const isCompact = heroEl.clientHeight < 520;
        const count = window.innerWidth < 768 ? 20 : (isCompact ? 28 : 46);
        const nodes = Array.from({ length: count }, () => ({
            x: Math.random(),
            y: Math.random(),
            vx: (Math.random() - 0.5) * 0.00045,
            vy: (Math.random() - 0.5) * 0.00045,
            r: 1.2 + Math.random() * 1.8,
        }));

        const resize = () => {
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            width = heroEl.clientWidth;
            height = heroEl.clientHeight;
            constellationCanvas.width = width * dpr;
            constellationCanvas.height = height * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        };
        resize();
        window.addEventListener('resize', resize, { passive: true });

        if (finePointer) {
            heroEl.addEventListener('pointermove', (e) => {
                const rect = heroEl.getBoundingClientRect();
                pointer = { x: e.clientX - rect.left, y: e.clientY - rect.top, active: true };
            }, { passive: true });
            heroEl.addEventListener('pointerleave', () => { pointer.active = false; });
        }

        let rafId = null;
        const draw = () => {
            if (isNavigating) return;
            ctx.clearRect(0, 0, width, height);
            for (let i = 0; i < nodes.length; i++) {
                const n = nodes[i];
                n.x += n.vx;
                n.y += n.vy;
                if (n.x < 0 || n.x > 1) n.vx *= -1;
                if (n.y < 0 || n.y > 1) n.vy *= -1;
                const px = n.x * width;
                const py = n.y * height;

                ctx.beginPath();
                ctx.arc(px, py, n.r, 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(148, 197, 253, 0.65)';
                ctx.fill();

                for (let j = i + 1; j < nodes.length; j++) {
                    const m = nodes[j];
                    const dx = px - m.x * width;
                    const dy = py - m.y * height;
                    const dist = Math.hypot(dx, dy);
                    if (dist < 135) {
                        ctx.beginPath();
                        ctx.moveTo(px, py);
                        ctx.lineTo(m.x * width, m.y * height);
                        ctx.strokeStyle = `rgba(56, 189, 248, ${(1 - dist / 135) * 0.22})`;
                        ctx.lineWidth = 1;
                        ctx.stroke();
                    }
                }

                if (pointer.active) {
                    const dx = px - pointer.x;
                    const dy = py - pointer.y;
                    const dist = Math.hypot(dx, dy);
                    if (dist < 170) {
                        ctx.beginPath();
                        ctx.moveTo(px, py);
                        ctx.lineTo(pointer.x, pointer.y);
                        ctx.strokeStyle = `rgba(56, 189, 248, ${(1 - dist / 170) * 0.42})`;
                        ctx.lineWidth = 1.1;
                        ctx.stroke();
                    }
                }
            }
            rafId = requestAnimationFrame(draw);
        };
        draw();
        document.addEventListener('visibilitychange', () => {
            if (document.hidden && rafId) cancelAnimationFrame(rafId);
            else if (!document.hidden) draw();
        });
    });
}

// ---------- Microinteractions: Ripple + Magnetic buttons ----------
if (!reduced) {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn, .hmif-pill-btn');
        if (!btn || btn.disabled) return;
        const rect = btn.getBoundingClientRect();
        const size = Math.max(rect.width, rect.height);
        const ripple = document.createElement('span');
        ripple.className = 'hmif-ripple';
        ripple.style.width = ripple.style.height = `${size}px`;
        ripple.style.left = `${e.clientX - rect.left - size / 2}px`;
        ripple.style.top = `${e.clientY - rect.top - size / 2}px`;
        btn.appendChild(ripple);
        setTimeout(() => ripple.remove(), 700);
    });

    if (finePointer) {
        document.querySelectorAll('.btn-hero-primary, .btn-hero-ghost, [data-magnetic]').forEach((el) => {
            const mx = gsap.quickTo(el, 'x', { duration: 0.35, ease: 'power3.out' });
            const my = gsap.quickTo(el, 'y', { duration: 0.35, ease: 'power3.out' });
            el.addEventListener('pointermove', (e) => {
                const r = el.getBoundingClientRect();
                mx(((e.clientX - r.left) / r.width - 0.5) * 10);
                my(((e.clientY - r.top) / r.height - 0.5) * 8);
            });
            el.addEventListener('pointerleave', () => { mx(0); my(0); });
        });
    }
}

// ---------- Back-to-top circular progress ring ----------
const backTopBtn = document.getElementById('hmif-back-top');
if (backTopBtn) {
    const circle = backTopBtn.querySelector('circle.ring-progress');
    const circumference = 138.23;
    const updateScrollRing = () => {
        const scrollTop = window.scrollY;
        const docHeight = document.documentElement.scrollHeight - window.innerHeight;
        const ratio = docHeight > 0 ? Math.min(1, Math.max(0, scrollTop / docHeight)) : 0;
        if (circle) circle.style.strokeDashoffset = String(circumference * (1 - ratio));
        backTopBtn.classList.toggle('visible', scrollTop > 360);
    };
    updateScrollRing();
    window.addEventListener('scroll', updateScrollRing, { passive: true });
    backTopBtn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
    });
}

// ---------- Glass Command Palette (Ctrl+K) ----------
const cmdBackdrop = document.getElementById('hmif-cmd-backdrop');
if (cmdBackdrop) {
    const cmdInput = cmdBackdrop.querySelector('#hmif-cmd-input');
    const cmdItems = Array.from(cmdBackdrop.querySelectorAll('.hmif-cmd-item'));
    const openCmd = () => {
        cmdBackdrop.classList.add('open');
        cmdBackdrop.setAttribute('aria-hidden', 'false');
        setTimeout(() => cmdInput?.focus(), 40);
    };
    const closeCmd = () => {
        cmdBackdrop.classList.remove('open');
        cmdBackdrop.setAttribute('aria-hidden', 'true');
        if (cmdInput) {
            cmdInput.value = '';
            cmdItems.forEach((item) => item.classList.remove('d-none'));
        }
    };

    document.querySelectorAll('[data-cmd-open]').forEach((btn) => btn.addEventListener('click', openCmd));
    cmdBackdrop.addEventListener('click', (e) => { if (e.target === cmdBackdrop) closeCmd(); });
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            cmdBackdrop.classList.contains('open') ? closeCmd() : openCmd();
        } else if (e.key === 'Escape' && cmdBackdrop.classList.contains('open')) {
            closeCmd();
        }
    });
    cmdInput?.addEventListener('input', () => {
        const q = cmdInput.value.trim().toLowerCase();
        cmdItems.forEach((item) => {
            const text = (item.textContent || '').toLowerCase();
            item.classList.toggle('d-none', q !== '' && !text.includes(q));
        });
    });
}

// ---------- Hero 3D Interactive GLB Viewer (Three.js, lazy-loaded only on pages with #hero-3d-viewer) ----------
const hero3dContainer = document.getElementById('hero-3d-viewer');
if (hero3dContainer && hero3dContainer.dataset.modelUrl) {
    Promise.all([
        import('three'),
        import('three/examples/jsm/loaders/GLTFLoader.js'),
        import('three/examples/jsm/controls/OrbitControls.js'),
        import('three/examples/jsm/environments/RoomEnvironment.js'),
    ]).then(([THREE, { GLTFLoader }, { OrbitControls }, { RoomEnvironment }]) => {
    if (isNavigating) return;
    const stageWrap = hero3dContainer.closest('.hero-stage');
    const skeleton = stageWrap?.querySelector('.hero-3d-skeleton');
    const modelUrl = hero3dContainer.dataset.modelUrl;

    const scene = new THREE.Scene();
    const width = hero3dContainer.clientWidth || 440;
    const height = hero3dContainer.clientHeight || 440;
    const camera = new THREE.PerspectiveCamera(35, width / height, 0.1, 100);
    camera.position.set(0, 0.2, 4.55);

    const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'high-performance' });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.setSize(width, height);
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.18;
    hero3dContainer.appendChild(renderer.domElement);

    const pmremGenerator = new THREE.PMREMGenerator(renderer);
    scene.environment = pmremGenerator.fromScene(new RoomEnvironment(), 0.04).texture;
    pmremGenerator.dispose();

    // Studio & HMIF brand rim lighting
    scene.add(new THREE.HemisphereLight(0xe0f2fe, 0x0b1533, 1.15));
    const keyLight = new THREE.DirectionalLight(0xffffff, 1.65);
    keyLight.position.set(3, 4, 4);
    scene.add(keyLight);

    const electricRim = new THREE.PointLight(0x2f81fd, 6, 12);
    electricRim.position.set(-2.6, 1.2, -1.5);
    scene.add(electricRim);

    const cyanRim = new THREE.PointLight(0x38bdf8, 6, 12);
    cyanRim.position.set(2.6, -0.5, 1.8);
    scene.add(cyanRim);

    const controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.enableZoom = false;
    controls.enablePan = false;
    controls.enableRotate = finePointer;
    controls.autoRotate = false;
    controls.minPolarAngle = Math.PI * 0.28;
    controls.maxPolarAngle = Math.PI * 0.65;
    if (!finePointer) {
        renderer.domElement.style.touchAction = 'pan-y';
    }

    let mascotGroup = new THREE.Group();
    scene.add(mascotGroup);

    // ---------- 3D Cyber Particles & Floating Micro-Crystals ----------
    const createGlowSprite = () => {
        const c = document.createElement('canvas');
        c.width = 64;
        c.height = 64;
        const g = c.getContext('2d');
        const grad = g.createRadialGradient(32, 32, 0, 32, 32, 32);
        grad.addColorStop(0, 'rgba(255,255,255,1)');
        grad.addColorStop(0.28, 'rgba(186,230,253,0.85)');
        grad.addColorStop(0.65, 'rgba(56,189,248,0.22)');
        grad.addColorStop(1, 'rgba(56,189,248,0)');
        g.fillStyle = grad;
        g.fillRect(0, 0, 64, 64);
        const tex = new THREE.CanvasTexture(c);
        tex.needsUpdate = true;
        return tex;
    };

    const particleGroup = new THREE.Group();
    scene.add(particleGroup);

    const pCount = window.innerWidth < 768 ? 56 : 140;
    const pPositions = new Float32Array(pCount * 3);
    const pColors = new Float32Array(pCount * 3);
    const pBase = [];
    const palette = [
        new THREE.Color(0x38bdf8),
        new THREE.Color(0x2f81fd),
        new THREE.Color(0xe0f2fe),
    ];

    for (let i = 0; i < pCount; i++) {
        const radius = 1.05 + Math.random() * 1.15;
        const theta = Math.random() * Math.PI * 2;
        const y = (Math.random() - 0.5) * 2.1;
        pPositions[i * 3] = Math.cos(theta) * radius;
        pPositions[i * 3 + 1] = y;
        pPositions[i * 3 + 2] = Math.sin(theta) * radius;
        pBase.push({ radius, theta, y, speed: 0.35 + Math.random() * 0.65, phase: Math.random() * Math.PI * 2 });

        const col = palette[i % palette.length];
        pColors[i * 3] = col.r;
        pColors[i * 3 + 1] = col.g;
        pColors[i * 3 + 2] = col.b;
    }

    const pGeo = new THREE.BufferGeometry();
    pGeo.setAttribute('position', new THREE.BufferAttribute(pPositions, 3));
    pGeo.setAttribute('color', new THREE.BufferAttribute(pColors, 3));
    const pMat = new THREE.PointsMaterial({
        size: 0.085,
        map: createGlowSprite(),
        vertexColors: true,
        transparent: true,
        opacity: 0.85,
        depthWrite: false,
        blending: THREE.AdditiveBlending,
    });
    const cyberPoints = new THREE.Points(pGeo, pMat);
    particleGroup.add(cyberPoints);

    // Floating cyber micro-crystals (octahedrons)
    const shardGeo = new THREE.OctahedronGeometry(0.042, 0);
    const shards = [];
    for (let i = 0; i < 12; i++) {
        const shardMat = new THREE.MeshStandardMaterial({
            color: i % 2 === 0 ? 0x38bdf8 : 0x2f81fd,
            emissive: i % 2 === 0 ? 0x38bdf8 : 0x2f81fd,
            emissiveIntensity: 1.4,
            roughness: 0.18,
            metalness: 0.4,
            transparent: true,
            opacity: 0.85,
        });
        const mesh = new THREE.Mesh(shardGeo, shardMat);
        const radius = 1.15 + (i % 3) * 0.28;
        const angle = (i / 12) * Math.PI * 2;
        const y = ((i % 4) - 1.5) * 0.42;
        mesh.position.set(Math.cos(angle) * radius, y, Math.sin(angle) * radius);
        mesh.scale.setScalar(0.65 + (i % 3) * 0.25);
        particleGroup.add(mesh);
        shards.push({ mesh, radius, angle, y, speed: 0.18 + (i % 4) * 0.06, phase: i * 0.7 });
    }

    let mixer = null;
    let idleAction = null;
    let waveAction = null;
    let pointerDownPos = null;

    const loader3d = new GLTFLoader();
    loader3d.load(
        modelUrl,
        (gltf) => {
            const model = gltf.scene;
            const box = new THREE.Box3().setFromObject(model);
            const size = box.getSize(new THREE.Vector3());
            const center = box.getCenter(new THREE.Vector3());
            const maxDim = Math.max(size.x, size.y, size.z) || 1;
            const scale = 1.92 / maxDim;

            model.scale.setScalar(scale);
            model.position.sub(center.multiplyScalar(scale));
            model.rotation.y = -0.25;
            mascotGroup.add(model);

            if (gltf.animations && gltf.animations.length > 0 && !reduced) {
                mixer = new THREE.AnimationMixer(model);
                const codingClip = THREE.AnimationClip.findByName(gltf.animations, 'Coding_Type')
                    || THREE.AnimationClip.findByName(gltf.animations, 'Idle_Float')
                    || gltf.animations[0];
                const waveClip = THREE.AnimationClip.findByName(gltf.animations, 'Wave_Greet');

                if (codingClip) {
                    idleAction = mixer.clipAction(codingClip);
                }
                if (waveClip) {
                    waveAction = mixer.clipAction(waveClip);
                    waveAction.setLoop(THREE.LoopOnce, 1);
                    waveAction.clampWhenFinished = true;
                }

                // Auto-wave greeting on page entry, then transition into holographic coding
                if (waveAction) {
                    waveAction.reset().play();
                } else if (idleAction) {
                    idleAction.play();
                }

                mixer.addEventListener('finished', (e) => {
                    if (waveAction && e.action === waveAction && idleAction) {
                        waveAction.fadeOut(0.4);
                        idleAction.reset().fadeIn(0.4).play();
                    }
                });
            }

            if (skeleton) {
                skeleton.classList.add('is-loaded');
                setTimeout(() => skeleton.remove(), 450);
            }
            if (!reduced) {
                gsap.fromTo(mascotGroup.scale, { x: 0.6, y: 0.6, z: 0.6 }, { x: 1, y: 1, z: 1, duration: 0.9, ease: 'back.out(1.4)' });
            }
        },
        undefined,
        () => {
            if (skeleton) skeleton.remove();
        }
    );

    hero3dContainer.addEventListener('pointerdown', (e) => {
        pointerDownPos = { x: e.clientX, y: e.clientY };
    }, { passive: true });

    hero3dContainer.addEventListener('pointerup', (e) => {
        if (!pointerDownPos || !waveAction || !idleAction || reduced) return;
        const dx = e.clientX - pointerDownPos.x;
        const dy = e.clientY - pointerDownPos.y;
        pointerDownPos = null;
        if (Math.hypot(dx, dy) < 6 && !waveAction.isRunning()) {
            idleAction.fadeOut(0.25);
            waveAction.reset().fadeIn(0.25).play();
        }
    }, { passive: true });

    const onResize = () => {
        const w = hero3dContainer.clientWidth || 440;
        const h = hero3dContainer.clientHeight || 440;
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        renderer.setSize(w, h);
    };
    window.addEventListener('resize', onResize, { passive: true });

    let isVisible = true;
    const io = new IntersectionObserver((entries) => {
        isVisible = entries[0]?.isIntersecting ?? true;
    }, { threshold: 0.05 });
    io.observe(hero3dContainer);

    const clock = new THREE.Clock();
    let elapsed = 0;
    const animate3D = () => {
        if (isNavigating) return;
        requestAnimationFrame(animate3D);
        if (!isVisible || document.hidden) return;
        const delta = Math.min(clock.getDelta(), 0.05);
        elapsed += delta;
        if (mixer && !reduced) {
            mixer.update(delta);
        }
        if (!reduced) {
            mascotGroup.position.y = Math.sin(elapsed * 1.8) * 0.05;
            mascotGroup.rotation.y = Math.sin(elapsed * 0.7) * 0.14;

            const isWaving = waveAction && waveAction.isRunning();
            const swirlBoost = isWaving ? 1.85 : 1.0;
            pMat.opacity = isWaving ? 0.98 : 0.82;

            const posAttr = pGeo.getAttribute('position');
            for (let i = 0; i < pCount; i++) {
                const b = pBase[i];
                const ang = b.theta + elapsed * 0.18 * b.speed * swirlBoost;
                posAttr.setXYZ(
                    i,
                    Math.cos(ang) * b.radius,
                    b.y + Math.sin(elapsed * b.speed + b.phase) * 0.12,
                    Math.sin(ang) * b.radius
                );
            }
            posAttr.needsUpdate = true;

            for (const s of shards) {
                const ang = s.angle + elapsed * s.speed * swirlBoost;
                s.mesh.position.set(
                    Math.cos(ang) * s.radius,
                    s.y + Math.sin(elapsed * 1.4 + s.phase) * 0.14,
                    Math.sin(ang) * s.radius
                );
                s.mesh.rotation.x = elapsed * 0.9 + s.phase;
                s.mesh.rotation.y = elapsed * 1.2 + s.phase;
            }
        }
        controls.update();
        renderer.render(scene, camera);
    };
    animate3D();
    });
}
