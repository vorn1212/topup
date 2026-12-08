{{-- A short purple lightning flash about once a minute. --}}
<div class="gg-lightning" aria-hidden="true">
    <div class="gg-flash">
        <svg class="gg-bolt" viewBox="0 0 60 200" preserveAspectRatio="none" aria-hidden="true">
            <polygon points="38,0 12,88 28,88 8,200 52,72 34,72 54,0" fill="#f5e8ff"/>
        </svg>
    </div>
</div>
<style>
    .gg-lightning { position: fixed; inset: 0; z-index: 40; overflow: hidden; pointer-events: none; }
    .gg-flash { position: absolute; inset: 0; opacity: 0; background: radial-gradient(65% 55% at 54% 0%, rgba(217, 70, 239, .18), rgba(139, 92, 246, .08) 42%, transparent 75%); animation: gg-flash 60s linear 3s infinite; }
    .gg-bolt { position: absolute; top: 0; left: 53%; width: 54px; height: 54vh; opacity: 0; filter: drop-shadow(0 0 6px #f0abfc) drop-shadow(0 0 20px #a855f7) drop-shadow(0 0 34px #7e22ce); animation: gg-flash 60s linear 3s infinite; }
    /* Brief flicker followed by nearly a minute of quiet. */
    @keyframes gg-flash {
        0% { opacity: 0; }
        0.5% { opacity: .55; }
        1.2% { opacity: .12; }
        2% { opacity: .42; }
        3.5% { opacity: 0; }
        100% { opacity: 0; }
    }
    @media (prefers-reduced-motion: reduce) { .gg-lightning { display: none; } }
</style>
