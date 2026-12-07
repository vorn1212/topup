{{-- Purple and gold theme, used by every page (public, signed-in, admin, login). Pure CSS: nothing to build, nothing to download.
     It sits on top of the colours from Admin > Site settings (_branding) and turns the default light Tailwind boxes
     into dark purple glass with gold highlights. --}}
<style>
    body.gaming-bg {
        /* Palette of the KEO TOPUP design: #100020 / #19052E backgrounds, #8000FF purple, #D500FF neon, #FFC107 gold, #B9A8D0 soft text. */
        --kt-gold: var(--c-primary, #ffc107); --kt-gold-2: color-mix(in srgb, var(--c-primary, #ffc107) 60%, #fff); --kt-gold-ink: var(--c-primary-ink, #1a0a00);
        --kt-violet: #8000ff; --kt-neon: #d500ff;
        --kt-line: rgba(160, 70, 255, .28); --kt-line-strong: rgba(170, 80, 255, .6);
        --kt-glass: linear-gradient(180deg, rgba(42, 10, 78, .82), rgba(22, 4, 44, .9)); --kt-glass-2: rgba(60, 16, 104, .5); --kt-input: #14031f;
        --kt-ink: #ffffff; --kt-muted: #b9a8d0;
        /* The neon card: dark glass, bright purple edge, soft purple glow. */
        --kt-box-bg: linear-gradient(180deg, rgba(40, 9, 74, .86) 0%, rgba(20, 4, 40, .92) 100%);
        --kt-box-line: rgba(168, 76, 255, .62);
        --kt-box-glow: inset 0 1px 0 rgba(255, 255, 255, .06), inset 0 0 22px rgba(128, 0, 255, .14), 0 0 18px rgba(128, 0, 255, .32);
        --kt-tile-bg: linear-gradient(180deg, rgba(66, 16, 112, .78) 0%, rgba(30, 6, 58, .9) 100%);
        --c-page-ink: #ffffff;
        color: var(--kt-ink); background-color: #100020;
    }

    /* Layer 1: near-black purple, neon light only at the edges (as in the design). */
    body.gaming-bg::before {
        content: ""; position: fixed; inset: 0; z-index: -3;
        background:
            radial-gradient(650px 380px at 0% 0%, rgba(128, 0, 255, .24), transparent 70%),
            radial-gradient(650px 380px at 100% 0%, rgba(213, 0, 255, .16), transparent 70%),
            radial-gradient(900px 420px at 50% 120%, rgba(128, 0, 255, .18), transparent 70%),
            radial-gradient(500px 700px at 100% 60%, rgba(128, 0, 255, .08), transparent 70%),
            linear-gradient(180deg, #100020 0%, #19052e 50%, #100020 100%);
    }

    /* Layer 2: a few faint stars, no grid. */
    body.gaming-bg::after {
        content: ""; position: fixed; inset: 0; z-index: -1; pointer-events: none;
        background-image:
            radial-gradient(1.4px 1.4px at 30px 40px, rgba(255, 255, 255, .55), transparent 60%),
            radial-gradient(1px 1px at 150px 110px, rgba(213, 140, 255, .55), transparent 60%);
        background-size: 220px 220px, 300px 300px;
        opacity: .6;
        animation: gg-move 60s linear infinite;
    }
    @keyframes gg-move { to { background-position: 0 220px, 0 300px; } }

    /* Layer 3: two slow neon glows at the sides. */
    .gg-orbs { position: fixed; inset: 0; z-index: -2; overflow: hidden; pointer-events: none; }
    .gg-orbs span { position: absolute; border-radius: 9999px; filter: blur(90px); opacity: .14; animation: gg-float 22s ease-in-out infinite alternate; }
    .gg-orbs span:nth-child(1) { width: 420px; height: 420px; left: -220px; top: 30%; background: #8000ff; }
    .gg-orbs span:nth-child(2) { width: 380px; height: 380px; right: -200px; top: 55%; background: #d500ff; animation-duration: 27s; animation-delay: -6s; }
    .gg-orbs span:nth-child(3) { display: none; }
    @keyframes gg-float { from { transform: translate3d(0, 0, 0) scale(1); } to { transform: translate3d(40px, -40px, 0) scale(1.1); } }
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
        background: linear-gradient(180deg, var(--kt-gold-2), var(--kt-gold)) !important; color: var(--kt-gold-ink) !important; border: 0; box-shadow: 0 6px 20px rgba(255, 193, 7, .35); text-decoration: none; transition: filter .15s, transform .15s; }
    .kt-btn-gold:hover { filter: brightness(1.08); transform: translateY(-1px); }
    .kt-btn-gold:disabled, .kt-btn-gold[disabled] { opacity: .5; transform: none; cursor: not-allowed; }
    .kt-btn-ghost { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; border-radius: .75rem; padding: .55rem 1.1rem; font-weight: 600;
        color: var(--kt-ink) !important; border: 1px solid var(--kt-line-strong); background: rgba(255, 255, 255, .04); text-decoration: none; transition: background .15s, border-color .15s; }
    .kt-btn-ghost:hover { border-color: var(--kt-gold); background: rgba(255, 193, 7, .08); }
    .kt-chip { display: inline-flex; align-items: center; gap: .4rem; padding: .35rem .8rem; border-radius: 9999px; font-size: .8rem; font-weight: 600; color: var(--kt-ink);
        background: rgba(255, 255, 255, .06); border: 1px solid var(--kt-line-strong); }
    .kt-section-title { display: flex; align-items: center; gap: .6rem; font-size: 1.15rem; font-weight: 800; color: var(--kt-ink); }
    .kt-section-title::before { content: ""; width: 4px; height: 1.1em; border-radius: 4px; background: linear-gradient(180deg, var(--kt-gold-2), var(--kt-gold)); }

    /* ------------------------------------------------------------ Tailwind defaults recoloured for the dark theme */
    /* Brand buttons: gold gradient with dark text. */
    body.gaming-bg .bg-indigo-600 { background: linear-gradient(180deg, var(--kt-gold-2), var(--kt-gold)) !important; color: var(--kt-gold-ink) !important; }
    body.gaming-bg .bg-indigo-600 * { color: inherit; }
    body.gaming-bg .text-indigo-600, body.gaming-bg .text-indigo-700, body.gaming-bg .text-indigo-500 { color: var(--kt-gold-2) !important; }

    /* ONE box style for the whole site: dark glass, bright purple neon edge, soft glow.
       Covers the Tailwind white panels and every card of the theme, so all boxes look the same. */
    body.gaming-bg :is(.bg-white, .kt-panel, .kt-feature, .kt-side, .kt-mini, .kt-cats, .gg-glass, .gg-marquee) {
        background: var(--kt-box-bg) !important; color: var(--kt-ink);
        border: 1px solid var(--kt-box-line) !important; box-shadow: var(--kt-box-glow) !important; backdrop-filter: blur(8px); }
    body.gaming-bg :is(.kt-panel, .kt-feature, .kt-side, .kt-cats, .gg-glass, .bg-white.rounded-lg, .bg-white.rounded-xl, .bg-white.rounded-2xl) { border-radius: 1.1rem !important; }
    @media (min-width: 640px) { body.gaming-bg .bg-white.sm\:rounded-lg { border-radius: 1.1rem !important; } }
    body.gaming-bg .kt-hero { border: 1px solid var(--kt-box-line) !important; box-shadow: var(--kt-box-glow), 0 0 40px rgba(213, 0, 255, .25) !important; }

    /* Smaller boxes inside the page (game tiles, packages, shortcuts): same family, a bit lighter.
       :where keeps this weak, so the selected / active states of each tile still win. */
    body.gaming-bg :where(.kt-cat, .kt-game, .kt-pack, .kt-shortcut, .kt-quick, .kt-hero-chip) {
        background: var(--kt-tile-bg); border: 1px solid rgba(168, 76, 255, .5);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, .07), 0 0 12px rgba(128, 0, 255, .25); }
    body.gaming-bg :where(.kt-cat, .kt-game, .kt-pack, .kt-shortcut, .kt-quick):hover { border-color: var(--kt-neon); box-shadow: 0 0 22px rgba(213, 0, 255, .45); }
    body.gaming-bg :where(.kt-cat.is-active, .kt-shortcut.is-first) { background: linear-gradient(180deg, #a020ff, #6a00d6); border-color: #e9a8ff; box-shadow: 0 0 22px rgba(213, 0, 255, .6); }
    body.gaming-bg :where(.kt-pack.is-selected) { background: linear-gradient(180deg, rgba(255, 193, 7, .16), rgba(40, 9, 74, .9)); border-color: var(--kt-gold); box-shadow: 0 0 22px rgba(255, 193, 7, .45); }
    body.gaming-bg :is(.bg-gray-50, .hover\:bg-gray-50:hover, .bg-gray-100, .hover\:bg-gray-100:hover, .focus\:bg-gray-100:focus) { background-color: var(--kt-glass-2) !important; }
    body.gaming-bg :is(.text-gray-900, .text-gray-800, .text-gray-700) { color: var(--kt-ink) !important; opacity: 1; }
    body.gaming-bg :is(.text-gray-600, .text-gray-500, .text-gray-400) { color: var(--kt-muted) !important; opacity: .9; }
    body.gaming-bg :is(.border-gray-100, .border-gray-200, .border-gray-300, .border, .border-t, .border-b, .divide-y > * + *) { border-color: var(--kt-line) !important; }
    body.gaming-bg :is(.ring-gray-200, .ring-black) { --tw-ring-color: var(--kt-line) !important; }
    body.gaming-bg thead, body.gaming-bg thead.bg-gray-50 { background: rgba(128, 0, 255, .2) !important; }

    /* Form boxes: dark purple with light text and a gold focus ring. */
    body.gaming-bg :is(input, select, textarea):not([type="checkbox"], [type="radio"], [type="color"], [type="range"], [type="file"], [type="submit"], [type="button"]) {
        background-color: var(--kt-input) !important; color: var(--kt-ink) !important; border-color: var(--kt-line-strong) !important; caret-color: var(--kt-gold); }
    body.gaming-bg :is(input, select, textarea):focus { border-color: var(--kt-gold) !important; --tw-ring-color: rgba(255, 193, 7, .45) !important; box-shadow: 0 0 0 3px rgba(255, 193, 7, .25) !important; outline: none; }
    body.gaming-bg :is(input, select, textarea):disabled { opacity: .6; }
    body.gaming-bg :is(select option, datalist option) { background: #1a0b3d; color: var(--kt-ink); }
    body.gaming-bg ::placeholder { color: #8f7aa8 !important; opacity: 1; }
    body.gaming-bg input[type="checkbox"], body.gaming-bg input[type="radio"] { background-color: var(--kt-input); border-color: var(--kt-line-strong); color: var(--kt-gold); }
    body.gaming-bg input[type="file"] { color: var(--kt-muted); }

    /* Notice boxes and badges: tinted glass, light text. */
    body.gaming-bg :is(.bg-indigo-50, .bg-indigo-100) { background-color: rgba(255, 193, 7, .12) !important; border-color: rgba(255, 193, 7, .45) !important; }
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
    body.gaming-bg .ring-1.ring-black.bg-white { background: #19052e !important; }
    /* Phone menu under the hamburger: solid, so the page does not show through. */
    body.gaming-bg nav.site-nav > .bg-white { background: #150028 !important; border-radius: 0 !important; }

    /* ------------------------------------------------------------ header, bottom nav, footer */
    body.gaming-bg .site-nav { background: rgba(16, 0, 32, .82) !important; border: 0 !important; border-bottom: 1px solid var(--kt-box-line) !important; box-shadow: 0 6px 24px rgba(128, 0, 255, .28) !important; border-radius: 0 !important; backdrop-filter: blur(14px); position: sticky; top: 0; z-index: 40; }
    body.gaming-bg .site-nav .nav-ink-link { color: #e9ddff !important; }
    body.gaming-bg .site-nav .nav-ink-link:hover, body.gaming-bg .site-nav .nav-ink-link.is-active { color: var(--kt-gold-2) !important; }
    body.gaming-bg .site-nav .site-brand-text { background: linear-gradient(180deg, #fff3b0, #f5b301); -webkit-background-clip: text; background-clip: text; color: transparent !important; }
    /* Signed-in account navigation, matching the slim KEO purple header. */
    body.gaming-bg .kt-account-nav > div { max-width: 1320px; }
    body.gaming-bg .kt-account-brand { display: inline-flex; align-items: center; padding-inline: .35rem; }
    body.gaming-bg .kt-account-links { align-items: stretch; gap: clamp(.4rem, 1.2vw, 1.65rem); }
    body.gaming-bg .kt-account-link { position: relative; display: inline-flex; align-items: center; padding: 0 .2rem; border: 0 !important; color: #d9cbe8 !important; font-size: .875rem; font-weight: 650; white-space: nowrap; text-decoration: none; transition: color .18s ease; }
    body.gaming-bg .kt-account-link:hover { color: #fff !important; }
    body.gaming-bg .kt-account-link.is-active { color: #fff !important; }
    body.gaming-bg .kt-account-link.is-active::after { position: absolute; right: -.35rem; bottom: 0; left: -.35rem; height: 2px; content: ''; background: linear-gradient(90deg, #ffcf25, #ffea73); box-shadow: 0 0 10px rgba(255, 207, 37, .45); }
    body.gaming-bg .kt-account-nav form[aria-label="Language"] { gap: .45rem; }
    body.gaming-bg .kt-account-nav form[aria-label="Language"] button { padding: .16rem .25rem; border: 1px solid rgba(168, 85, 247, .38); border-radius: .28rem; background: rgba(39, 9, 66, .7); opacity: 1; }
    body.gaming-bg .kt-account-nav form[aria-label="Language"] button[aria-current="true"] { border-color: #ffcf25; box-shadow: 0 0 0 1px rgba(255, 207, 37, .38); }
    body.gaming-bg .kt-account-user { min-height: 34px; padding: .45rem .7rem !important; border: 1px solid rgba(168, 85, 247, .4) !important; border-radius: .45rem !important; background: rgba(31, 8, 53, .65) !important; color: #e4d7ef !important; font-weight: 650 !important; }
    body.gaming-bg .kt-account-user:hover { border-color: rgba(216, 180, 254, .75) !important; background: rgba(104, 35, 153, .25) !important; }
    body.gaming-bg .kt-account-nav > div > div:last-child > button { color: #e9ddff !important; }
    body.gaming-bg .site-header { background: rgba(25, 5, 46, .6) !important; border: 0 !important; border-bottom: 1px solid var(--kt-line) !important; box-shadow: none !important; border-radius: 0 !important; }
    body.gaming-bg .site-footer { background: rgba(16, 0, 32, .9) !important; border: 0 !important; border-top: 1px solid var(--kt-box-line) !important; box-shadow: 0 -6px 24px rgba(128, 0, 255, .2) !important; border-radius: 0 !important; color: var(--kt-muted) !important; }

    /* Pill menu in the public header, with the "Top Up Game" drop-down. */
    .kt-pillnav > a, .kt-pillnav > div > button { display: inline-flex; align-items: center; gap: .4rem; padding: .45rem .85rem; border-radius: .75rem; border: 1px solid transparent; transition: background .15s, border-color .15s; }
    .kt-pillnav > a:hover, .kt-pillnav > div > button:hover { background: rgba(124, 58, 237, .18); }
    body.gaming-bg .kt-pillnav .is-active { color: #fff !important; background: linear-gradient(180deg, rgba(168, 85, 247, .7), rgba(109, 40, 217, .7)); border-color: rgba(216, 180, 254, .6); box-shadow: 0 0 16px rgba(168, 85, 247, .45); }
    .kt-menu { position: absolute; left: 0; top: calc(100% + .5rem); z-index: 50; width: 15rem; padding: .4rem; border-radius: 1rem; background: #19052e; border: 1px solid var(--kt-box-line); box-shadow: 0 18px 40px rgba(5, 0, 20, .6); }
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
    .kt-bottom-nav a.is-active svg { filter: drop-shadow(0 0 6px rgba(255, 193, 7, .6)); }
    .kt-has-bottom-nav { padding-bottom: 4.5rem; }
    @media (min-width: 768px) { .kt-bottom-nav { display: none; } .kt-has-bottom-nav { padding-bottom: 0; } }

    @media (prefers-reduced-motion: reduce) {
        body.gaming-bg::after, .gg-orbs span, .gg-float { animation: none !important; }
    }
</style>
