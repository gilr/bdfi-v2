{{--
    Bouton « Voir en 3D » : grise la page et affiche par-dessus le livre en volume, que l'on fait tourner
    à la souris ou au doigt (Échap, la croix ou un clic à côté du livre pour refermer).
    Réutilisable sur n'importe quelle page, dès que la couverture, la 4e et le dos sont disponibles :

        <x-front.livre-3d front="/img/couv.jpg" back="/img/4e.jpg" spine="/img/dos.jpg" />

    Les proportions viennent des images elles-mêmes : largeur/hauteur de la couverture, et épaisseur
    d'après la largeur du dos rapportée à sa hauteur. Sans image de dos, le dos est uni (couleur spine-color).

    Les tranches (haut, bas, côté des pages) ne sont pas scannées livre par livre : on choisit un jeu commun
    selon l'ancienneté du papier (pages="clair" par défaut). Un jeu = un dossier public/img/livre3d/<nom>/
    contenant pages-haut.png, pages-bas.png et pages-cote.png.
--}}
@props([
    'front',
    'back',
    'spine' => null,
    'spineColor' => '#1a1a1a',
    'pages' => 'clair',
    'label' => 'Voir en 3D',
])

@once
<style>
    .livre3d-btn {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 2px 10px; margin: 4px; border: 1px solid #6b21a8; border-radius: 4px;
        background: #faf5ff; color: #6b21a8; font-size: 0.8rem; cursor: pointer;
    }
    .livre3d-btn:hover { background: #6b21a8; color: #fff; }

    .livre3d-overlay {
        position: fixed; inset: 0; z-index: 1000;
        background: radial-gradient(ellipse at center, rgba(45,45,45,.93) 0%, rgba(0,0,0,.97) 75%);
        display: flex; justify-content: center; align-items: center;
        perspective: 1400px; perspective-origin: 50% 45%;
        touch-action: none; user-select: none; -webkit-user-select: none;
        opacity: 0; transition: opacity .25s;
    }
    .livre3d-overlay.livre3d-visible { opacity: 1; }
    .livre3d-overlay .livre3d-close {
        position: fixed; top: 10px; right: 25px; z-index: 1001;
        color: #fff; padding: 0 12px 5px; font-size: 35px; font-weight: 800; line-height: 1.2;
        border-radius: 5px; cursor: pointer;
    }
    .livre3d-overlay .livre3d-close:hover { background: rgb(128,0,128); color: violet; }
    .livre3d-overlay .livre3d-help {
        position: fixed; bottom: 12px; left: 0; right: 0; text-align: center;
        color: #bbb; font-size: 0.8rem; pointer-events: none;
    }

    /* Le livre : une boîte de 6 faces, centrée sur son propre milieu */
    .livre3d-book { position: relative; width: 0; height: 0; transform-style: preserve-3d; cursor: grab; }
    .livre3d-book.livre3d-dragging { cursor: grabbing; }
    .livre3d-face {
        position: absolute; left: 0; top: 0;
        background-size: 100% 100%; background-repeat: no-repeat;
        backface-visibility: hidden; -webkit-backface-visibility: hidden;
    }
    .livre3d-front, .livre3d-back {
        width: var(--w); height: var(--h); margin: calc(var(--h) / -2) 0 0 calc(var(--w) / -2);
        border-radius: 0 3px 3px 0;
    }
    .livre3d-front { transform: translateZ(calc(var(--t) / 2)); }
    .livre3d-back  { transform: rotateY(180deg) translateZ(calc(var(--t) / 2)); border-radius: 3px 0 0 3px; }
    .livre3d-spine, .livre3d-edge {
        width: var(--t); height: var(--h); margin: calc(var(--h) / -2) 0 0 calc(var(--t) / -2);
    }
    .livre3d-spine { transform: rotateY(-90deg) translateZ(calc(var(--w) / 2)); }
    /* Côté des pages, très légèrement en retrait des couvertures */
    .livre3d-edge  { transform: rotateY(90deg) translateZ(calc(var(--w) / 2 - 1px)); }
    .livre3d-top, .livre3d-bottom {
        width: var(--w); height: var(--t); margin: calc(var(--t) / -2) 0 0 calc(var(--w) / -2);
    }
    .livre3d-top    { transform: rotateX(90deg) translateZ(calc(var(--h) / 2 - 1px)); }
    .livre3d-bottom { transform: rotateX(-90deg) translateZ(calc(var(--h) / 2 - 1px)); }
    /* Relief : bords des couvertures et tranches légèrement ombrés */
    .livre3d-front::after, .livre3d-back::after, .livre3d-spine::after {
        content: ''; position: absolute; inset: 0; border-radius: inherit;
        box-shadow: inset 0 0 6px rgba(0,0,0,.45);
    }
    .livre3d-front::before {
        /* pli de la couverture le long du dos */
        content: ''; position: absolute; top: 0; bottom: 0; left: 2.5%; width: 1.5%;
        background: linear-gradient(to right, rgba(0,0,0,.18), rgba(255,255,255,.12), rgba(0,0,0,.08));
    }
    .livre3d-edge, .livre3d-top, .livre3d-bottom { filter: brightness(.92); }
    .livre3d-shade { position: absolute; inset: 0; pointer-events: none; background: #000; opacity: 0; border-radius: inherit; }
</style>

<script>
    window.Livre3D = window.Livre3D || (function () {
        const EDGES = '/img/livre3d/';
        let overlay = null, book = null, raf = null, state = null;

        function loadImage(src) {
            return new Promise(resolve => {
                if (!src) { return resolve(null); }
                const img = new Image();
                img.onload = () => resolve(img);
                img.onerror = () => resolve(null);
                img.src = src;
            });
        }

        function face(cls, image, color) {
            const el = document.createElement('div');
            el.className = 'livre3d-face ' + cls;
            if (image) { el.style.backgroundImage = `url("${image}")`; }
            if (color) { el.style.backgroundColor = color; }
            const shade = document.createElement('div');
            shade.className = 'livre3d-shade';
            el.appendChild(shade);
            return el;
        }

        // Taille du livre selon l'écran, proportions selon les images
        function size(cfg) {
            const ratio = cfg.frontImg ? cfg.frontImg.naturalWidth / cfg.frontImg.naturalHeight : 0.63;
            const thick = cfg.spineImg ? cfg.spineImg.naturalWidth / cfg.spineImg.naturalHeight : 0.08;
            let h = Math.min(window.innerHeight * 0.68, 520);
            if (h * ratio > window.innerWidth * 0.62) { h = window.innerWidth * 0.62 / ratio; }
            book.style.setProperty('--h', h + 'px');
            book.style.setProperty('--w', (h * ratio) + 'px');
            book.style.setProperty('--t', (h * thick) + 'px');
        }

        // Éclairage simple : une face s'assombrit quand elle se détourne de la lumière (venant de face, un peu à gauche)
        function light() {
            const ry = state.ry * Math.PI / 180, rx = state.rx * Math.PI / 180;
            // repère CSS : x vers la droite, y vers le bas, z vers l'observateur
            const normals = {
                front: [0, 0, 1], back: [0, 0, -1], spine: [-1, 0, 0], edge: [1, 0, 0], top: [0, -1, 0], bottom: [0, 1, 0],
            };
            const L = [-0.35, -0.35, 0.87];
            for (const [name, [x, y, z]] of Object.entries(normals)) {
                // rotation Y puis X (même ordre que la transformation CSS appliquée au livre)
                const x1 = x * Math.cos(ry) + z * Math.sin(ry), z1 = -x * Math.sin(ry) + z * Math.cos(ry), y1 = y;
                const y2 = y1 * Math.cos(rx) - z1 * Math.sin(rx), z2 = y1 * Math.sin(rx) + z1 * Math.cos(rx);
                const dot = Math.max(0, x1 * L[0] + y2 * L[1] + z2 * L[2]);
                state.shades[name].style.opacity = (0.5 * (1 - dot)).toFixed(3);
            }
        }

        function render() {
            book.style.transform = `rotateX(${state.rx}deg) rotateY(${state.ry}deg)`;
            light();
        }

        function tick() {
            if (!state.dragging) {
                if (state.auto) {
                    state.ry += 0.35;
                } else if (Math.abs(state.vy) > 0.02 || Math.abs(state.vx) > 0.02) {
                    // inertie après un lancer
                    state.ry += state.vy; state.rx = clamp(state.rx + state.vx);
                    state.vy *= 0.95; state.vx *= 0.95;
                } else {
                    // au repos, le livre revient doucement à une inclinaison naturelle
                    state.rx += (-10 - state.rx) * 0.03;
                }
            }
            render();
            raf = requestAnimationFrame(tick);
        }

        const clamp = rx => Math.max(-85, Math.min(85, rx));

        function onDown(e) {
            if (e.target.closest('.livre3d-close')) { return; }
            state.dragging = true; state.auto = false; state.moved = 0;
            state.lastX = e.clientX; state.lastY = e.clientY; state.vx = state.vy = 0;
            book.classList.add('livre3d-dragging');
            overlay.setPointerCapture(e.pointerId);
        }
        function onMove(e) {
            if (!state.dragging) { return; }
            const dx = e.clientX - state.lastX, dy = e.clientY - state.lastY;
            state.moved += Math.abs(dx) + Math.abs(dy);
            state.vy = dx * 0.4; state.vx = -dy * 0.3;
            state.ry += state.vy; state.rx = clamp(state.rx + state.vx);
            state.lastX = e.clientX; state.lastY = e.clientY;
        }
        function onUp(e) {
            if (!state.dragging) { return; }
            state.dragging = false;
            book.classList.remove('livre3d-dragging');
        }
        // simple clic (sans glisser) à côté du livre : on referme
        function onClick(e) {
            // (la capture du pointeur redirige le clic vers le voile : on regarde ce qui est vraiment sous le pointeur)
            const under = document.elementFromPoint(e.clientX, e.clientY);
            if (state && state.moved < 4 && !(under && under.closest('.livre3d-book'))) { close(); }
        }
        function onKey(e) {
            if (e.key === 'Escape') { close(); }
        }

        async function open(cfg) {
            close();
            const [frontImg, spineImg] = await Promise.all([loadImage(cfg.front), loadImage(cfg.spine)]);
            cfg = { ...cfg, frontImg, spineImg };

            overlay = document.createElement('div');
            overlay.className = 'livre3d-overlay';
            overlay.innerHTML = `<span class="livre3d-close" title="Refermer">&times;</span>
                <div class="livre3d-help">Faites tourner le livre en le faisant glisser (souris ou doigt) — Échap pour refermer</div>`;
            book = document.createElement('div');
            book.className = 'livre3d-book';
            const pages = EDGES + encodeURIComponent(cfg.pages || 'clair') + '/';
            const faces = {
                front: face('livre3d-front', cfg.front),
                back: face('livre3d-back', cfg.back),
                spine: face('livre3d-spine', cfg.spine, cfg.spineColor),
                edge: face('livre3d-edge', pages + 'pages-cote.png', '#e8dfc0'),
                top: face('livre3d-top', pages + 'pages-haut.png', '#e8dfc0'),
                bottom: face('livre3d-bottom', pages + 'pages-bas.png', '#e8dfc0'),
            };
            Object.values(faces).forEach(f => book.appendChild(f));
            overlay.appendChild(book);
            document.body.appendChild(overlay);

            state = {
                rx: -12, ry: 30, vx: 0, vy: 0, auto: true, dragging: false, moved: 0,
                shades: Object.fromEntries(Object.entries(faces).map(([k, f]) => [k, f.firstChild])),
                resize: () => size(cfg),
            };
            size(cfg);
            render();

            overlay.querySelector('.livre3d-close').addEventListener('click', close);
            overlay.addEventListener('pointerdown', onDown);
            overlay.addEventListener('pointermove', onMove);
            overlay.addEventListener('pointerup', onUp);
            overlay.addEventListener('pointercancel', onUp);
            overlay.addEventListener('click', onClick);
            document.addEventListener('keydown', onKey);
            window.addEventListener('resize', state.resize);
            requestAnimationFrame(() => overlay.classList.add('livre3d-visible'));
            raf = requestAnimationFrame(tick);
        }

        function close() {
            if (!overlay) { return; }
            cancelAnimationFrame(raf);
            document.removeEventListener('keydown', onKey);
            window.removeEventListener('resize', state.resize);
            overlay.remove();
            overlay = book = state = null;
        }

        return { open, close };
    })();
</script>
@endonce

@php($livre3dConfig = json_encode(compact('front', 'back', 'spine', 'spineColor', 'pages')))
@if ($slot->isEmpty())
<button type="button" {{ $attributes->merge(['class' => 'livre3d-btn']) }} title="Afficher le livre en volume"
        data-livre3d onclick="Livre3D.open({{ $livre3dConfig }})">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M21 16V8l-9-5-9 5v8l9 5 9-5z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/>
    </svg>
    {{ $label }}
</button>
@else
{{-- Avec un contenu (<x-front.livre-3d ...>Titre</x-front.livre-3d>) : ce contenu devient le lien d'ouverture --}}
<a href="#" {{ $attributes }} title="Afficher le livre en volume"
   data-livre3d onclick="event.preventDefault(); event.stopPropagation(); Livre3D.open({{ $livre3dConfig }})">{{ $slot }}</a>
@endif
