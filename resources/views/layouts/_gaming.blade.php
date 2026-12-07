{{-- Purple and gold theme, used by every page (public, signed-in, admin, login). Pure CSS: nothing to build, nothing to download.
     It sits on top of the colours from Admin > Site settings (_branding) and turns the default light Tailwind boxes
     into dark purple glass with gold highlights. --}}
<style>
    body.gaming-bg {
        --kt-gold: var(--c-primary, #f5b301); --kt-gold-2: color-mix(in srgb, var(--c-primary, #f5b301) 65%, #fff); --kt-gold-ink: var(--c-primary-ink, #1a0a00);
        --kt-violet: #8b5cf6; --kt-line: rgba(167, 139, 250, .22); --kt-line-strong: rgba(196, 167, 255, .45);
        --kt-glass: rgba(36, 16, 79, .72); --kt-glass-2: rgba(52, 24, 110, .55); --kt-input: #1a0b3d;
        --kt-ink: #f4ecff; --kt-muted: #c4b5fd;
        --c-page-ink: #f4ecff;
        color: var(--kt-ink); background-color: #12052e;
    }

    /* Layer 1: deep purple with a violet and a magenta light pool. */
    body.gaming-bg::before {
        content: ""; position: fixed; inset: 0; z-index: -3;
        background:
            radial-gradient(1100px 650px at 10% -10%, rgba(124, 58, 237, .55), transparent 60%),
            radial-gradient(900px 600px at 105% 5%, rgba(192, 38, 211, .30), transparent 55%),
            radial-gradient(800px 500px at 50% 110%, rgba(245, 179, 1, .10), transparent 60%),
            linear-gradient(180deg, #12052e 0%, #1d0a47 55%, #0d0322 100%);
    }

    /* Layer 2: drifting stars and a faint grid. */
    body.gaming-bg::after {
        content: ""; position: fixed; inset: 0; z-index: -1; pointer-events: none;
        background-image:
            radial-gradient(1.5px 1.5px at 30px 40px, rgba(255, 236, 179, .9), transparent 60%),
            radial-gradient(1px 1px at 110px 120px, rgba(216, 180, 254, .8), transparent 60%),
            linear-gradient(rgba(167, 139, 250, .06) 1px, transparent 1px),
            linear-gradient(90deg, rgba(167, 139, 250, .06) 1px, transparent 1px);
        background-size: 180px 180px, 260px 260px, 48px 48px, 48px 48px;
        -webkit-mask-image: linear-gradient(180deg, #000 0%, rgba(0, 0, 0, .55) 70%, rgba(0, 0, 0, .2) 100%);
        mask-image: linear-gradient(180deg, #000 0%, rgba(0, 0, 0, .55) 70%, rgba(0, 0, 0, .2) 100%);
        animation: gg-move 26s linear infinite;
    }
    @keyframes gg-move { to { background-position: 0 180px, 0 260px, 0 48px, 48px 0; } }

    /* Layer 3: slow floating glow balls. */
    .gg-orbs { position: fixed; inset: 0; z-index: -2; overflow: hidden; pointer-events: none; }
    .gg-orbs span { position: absolute; border-radius: 9999px; filter: blur(70px); opacity: .36; animation: gg-float 18s ease-in-out infinite alternate; }
    .gg-orbs span:nth-child(1) { width: 380px; height: 380px; left: -90px; top: 18%; background: #7c3aed; }
    .gg-orbs span:nth-child(2) { width: 320px; height: 320px; right: -80px; top: 48%; background: #c026d3; animation-duration: 23s; animation-delay: -6s; }
    .gg-orbs span:nth-child(3) { width: 260px; height: 260px; left: 42%; top: -60px; background: #f5b301; opacity: .16; animation-duration: 28s; animation-delay: -12s; }
    @keyframes gg-float { from { transform: translate3d(0, 0, 0) scale(1); } to { transform: translate3d(60px, -50px, 0) scale(1.15); } }

    .gg-float { animation: gg-bob 5s ease-in-out infinite; }
    @keyframes gg-bob { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-12px); } }

    body.gaming-bg .site-bg { background-color: transparent !important; }

    /* Admin area: same look, calmer (no moving grid, dimmer glows) so tables stay easy to read. */
    body.gaming-calm::after { animation: none; opacity: .5; }
    body.gaming-calm .gg-orbs span { opacity: .14; animation-duration: 60s; }

    /* ------------------------------------------------------------ building blocks */
    .gg-glass { background: var(--kt-glass); border: 1px solid var(--kt-line-strong); box-shadow: 0 0 40px rgba(124, 58, 237, .25); backdrop-filter: blur(8px); }
    .kt-gold-text { background: linear-gradient(180deg, #fff3b0 0%, #ffd54a 45%, #f59e0b 100%); -webkit-background-clip: text; background-clip: text; color: transparent !important; }
    .kt-btn-gold { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; border-radius: .75rem; padding: .6rem 1.2rem; font-weight: 700;
        background: linear-gradient(180deg, var(--kt-gold-2), var(--kt-gold)) !important; color: var(--kt-gold-ink) !important; border: 0; box-shadow: 0 6px 20px rgba(245, 179, 1, .35); text-decoration: none; transition: filter .15s, transform .15s; }
    .kt-btn-gold:hover { filter: brightness(1.08); transform: translateY(-1px); }
    .kt-btn-gold:disabled, .kt-btn-gold[disabled] { opacity: .5; transform: none; cursor: not-allowed; }
    .kt-btn-ghost { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; border-radius: .75rem; padding: .55rem 1.1rem; font-weight: 600;
        color: var(--kt-ink) !important; border: 1px solid var(--kt-line-strong); background: rgba(255, 255, 255, .04); text-decoration: none; transition: background .15s, border-color .15s; }
    .kt-btn-ghost:hover { border-color: var(--kt-gold); background: rgba(245, 179, 1, .08); }
    .kt-chip { display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .8rem; border-radius: 9999px; font-size: .8rem; font-weight: 600; color: var(--kt-ink);
        background: rgba(255, 255, 255, .06); border: 1px solid var(--kt-line-strong); }
    .kt-section-title { display: flex; align-items: center; gap: .6rem; font-size: 1.15rem; font-weight: 800; color: var(--kt-ink); }
    .kt-section-title::before { content: ""; width: 4px; height: 1.1em; border-radius: 4px; background: linear-gradient(180deg, var(--kt-gold-2), var(--kt-gold)); }

    /* ------------------------------------------------------------ Tailwind defaults recoloured for the dark theme */
    /* Brand buttons: gold gradient with dark text. */
    body.gaming-bg .bg-indigo-600 { background: linear-gradient(180deg, var(--kt-gold-2), var(--kt-gold)) !important; color: var(--kt-gold-ink) !important; }
    body.gaming-bg .bg-indigo-600 * { color: inherit; }
    body.gaming-bg .text-indigo-600, body.gaming-bg .text-indigo-700, body.gaming-bg .text-indigo-500 { color: var(--kt-gold-2) !important; }

    /* White boxes become purple glass. */
    body.gaming-bg .bg-white { background-color: var(--kt-glass) !important; color: var(--kt-ink); border-color: var(--kt-line); backdrop-filter: blur(6px); }
    body.gaming-bg .bg-white.shadow, body.gaming-bg .bg-white.shadow-sm, body.gaming-bg .bg-white.shadow-md { box-shadow: 0 0 0 1px var(--kt-line), 0 10px 30px rgba(10, 0, 30, .35) !important; }
    body.gaming-bg :is(.bg-gray-50, .hover\:bg-gray-50:hover, .bg-gray-100, .hover\:bg-gray-100:hover, .focus\:bg-gray-100:focus) { background-color: var(--kt-glass-2) !important; }
    body.gaming-bg :is(.text-gray-900, .text-gray-800, .text-gray-700) { color: var(--kt-ink) !important; opacity: 1; }
    body.gaming-bg :is(.text-gray-600, .text-gray-500, .text-gray-400) { color: var(--kt-muted) !important; opacity: .9; }
    body.gaming-bg :is(.border-gray-100, .border-gray-200, .border-gray-300, .border, .border-t, .border-b, .divide-y > * + *) { border-color: var(--kt-line) !important; }
    body.gaming-bg :is(.ring-gray-200, .ring-black) { --tw-ring-color: var(--kt-line) !important; }
    body.gaming-bg thead, body.gaming-bg thead.bg-gray-50 { background: rgba(124, 58, 237, .18) !important; }

    /* Form boxes: dark purple with light text and a gold focus ring. */
    body.gaming-bg :is(input, select, textarea):not([type="checkbox"], [type="radio"], [type="color"], [type="range"], [type="file"], [type="submit"], [type="button"]) {
        background-color: var(--kt-input) !important; color: var(--kt-ink) !important; border-color: var(--kt-line-strong) !important; caret-color: var(--kt-gold); }
    body.gaming-bg :is(input, select, textarea):focus { border-color: var(--kt-gold) !important; --tw-ring-color: rgba(245, 179, 1, .45) !important; box-shadow: 0 0 0 3px rgba(245, 179, 1, .25) !important; outline: none; }
    body.gaming-bg :is(input, select, textarea):disabled { opacity: .6; }
    body.gaming-bg :is(select option, datalist option) { background: #1a0b3d; color: var(--kt-ink); }
    body.gaming-bg ::placeholder { color: #a78bfa !important; opacity: .8; }
    body.gaming-bg input[type="checkbox"], body.gaming-bg input[type="radio"] { background-color: var(--kt-input); border-color: var(--kt-line-strong); color: var(--kt-gold); }
    body.gaming-bg input[type="file"] { color: var(--kt-muted); }

    /* Notice boxes and badges: tinted glass, light text. */
    body.gaming-bg :is(.bg-indigo-50, .bg-indigo-100) { background-color: rgba(245, 179, 1, .12) !important; border-color: rgba(245, 179, 1, .45) !important; }
    body.gaming-bg :is(.bg-green-50, .bg-green-100) { background-color: rgba(34, 197, 94, .14) !important; border-color: rgba(74, 222, 128, .35) !important; }
    body.gaming-bg :is(.bg-red-50, .bg-red-100) { background-color: rgba(239, 68, 68, .15) !important; border-color: rgba(248, 113, 113, .4) !important; }
    body.gaming-bg :is(.bg-yellow-50, .bg-yellow-100, .bg-amber-50) { background-color: rgba(250, 204, 21, .13) !important; border-color: rgba(250, 204, 21, .4) !important; }
    body.gaming-bg :is(.bg-blue-50, .bg-blue-100) { background-color: rgba(96, 165, 250, .15) !important; border-color: rgba(147, 197, 253, .4) !important; }
    body.gaming-bg .bg-purple-100 { background-color: rgba(192, 132, 252, .18) !important; }
    body.gaming-bg :is(.text-green-600, .text-green-700, .text-green-800) { color: #86efac !important; }
    body.gaming-bg :is(.text-red-500, .text-red-600, .text-red-700, .text-red-800) { color: #fca5a5 !important; }
    body.gaming-bg :is(.text-yellow-700, .text-yellow-800, .text-amber-800) { color: #fde68a !important; }
    body.gaming-bg :is(.text-blue-800) { color: #bfdbfe !important; }
    body.gaming-bg :is(.text-purple-800, .text-indigo-800) { color: #e9d5ff !important; }

    /* Dropdown menus. */
    body.gaming-bg .ring-1.ring-black.bg-white { background: #24104f !important; border: 1px solid var(--kt-line-strong); }
    /* Phone menu under the hamburger: solid, so the page does not show through. */
    body.gaming-bg nav.site-nav > .bg-white { background: #1a0840 !important; }

    /* ------------------------------------------------------------ header, bottom nav, footer */
    body.gaming-bg .site-nav { background: rgba(18, 5, 46, .78) !important; border-color: var(--kt-line) !important; backdrop-filter: blur(12px); position: sticky; top: 0; z-index: 40; }
    body.gaming-bg .site-nav .nav-ink-link { color: #e9ddff !important; }
    body.gaming-bg .site-nav .nav-ink-link:hover, body.gaming-bg .site-nav .nav-ink-link.is-active { color: var(--kt-gold-2) !important; }
    body.gaming-bg .site-nav .site-brand-text { background: linear-gradient(180deg, #fff3b0, #f5b301); -webkit-background-clip: text; background-clip: text; color: transparent !important; }
    body.gaming-bg .site-header { background: rgba(29, 10, 71, .6) !important; border-bottom: 1px solid var(--kt-line); }
    body.gaming-bg .site-footer { background: rgba(13, 3, 34, .85) !important; border-color: var(--kt-line) !important; color: var(--kt-muted) !important; }

    /* Pill menu in the public header, with the "Top Up Game" drop-down. */
    .kt-pillnav > a, .kt-pillnav > div > button { display: inline-flex; align-items: center; gap: .4rem; padding: .45rem .85rem; border-radius: .75rem; border: 1px solid transparent; transition: background .15s, border-color .15s; }
    .kt-pillnav > a:hover, .kt-pillnav > div > button:hover { background: rgba(124, 58, 237, .18); }
    body.gaming-bg .kt-pillnav .is-active { color: #fff !important; background: linear-gradient(180deg, rgba(168, 85, 247, .7), rgba(109, 40, 217, .7)); border-color: rgba(216, 180, 254, .6); box-shadow: 0 0 16px rgba(168, 85, 247, .45); }
    .kt-menu { position: absolute; left: 0; top: calc(100% + .5rem); z-index: 50; width: 15rem; padding: .4rem; border-radius: 1rem; background: #1d0a47; border: 1px solid var(--kt-line-strong); box-shadow: 0 18px 40px rgba(5, 0, 20, .6); }
    .kt-menu a { display: flex; align-items: center; gap: .6rem; padding: .45rem .55rem; border-radius: .6rem; font-weight: 600; color: #e9ddff; text-decoration: none; }
    .kt-menu a:hover { background: rgba(124, 58, 237, .25); color: #fff; }
    .kt-menu img, .kt-menu-initial { width: 28px; height: 28px; flex: none; border-radius: .5rem; object-fit: cover; }
    .kt-menu-initial { display: inline-flex; align-items: center; justify-content: center; background: #3b1a7a; color: var(--kt-gold-2); font-weight: 800; }
    .kt-menu a.kt-menu-all { justify-content: center; margin-top: .25rem; border-top: 1px solid var(--kt-line); border-radius: 0 0 .6rem .6rem; color: var(--kt-gold-2); }

    .kt-bottom-nav { position: fixed; left: 0; right: 0; bottom: 0; z-index: 45; display: flex; justify-content: space-around; padding: .35rem .25rem calc(.35rem + env(safe-area-inset-bottom));
        background: rgba(18, 5, 46, .92); border-top: 1px solid var(--kt-line-strong); backdrop-filter: blur(14px); }
    .kt-bottom-nav a { flex: 1; display: flex; flex-direction: column; align-items: center; gap: .15rem; padding: .3rem 0; font-size: .7rem; font-weight: 600; color: #cbb8f5; text-decoration: none; }
    .kt-bottom-nav a svg { width: 22px; height: 22px; }
    .kt-bottom-nav a.is-active { color: var(--kt-gold-2); }
    .kt-bottom-nav a.is-active svg { filter: drop-shadow(0 0 6px rgba(245, 179, 1, .6)); }
    .kt-has-bottom-nav { padding-bottom: 4.5rem; }
    @media (min-width: 768px) { .kt-bottom-nav { display: none; } .kt-has-bottom-nav { padding-bottom: 0; } }

    @media (prefers-reduced-motion: reduce) {
        body.gaming-bg::after, .gg-orbs span, .gg-float { animation: none !important; }
    }
</style>
