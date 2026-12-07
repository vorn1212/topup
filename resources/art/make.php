<?php

/**
 * Draws the shop's artwork as SVG files (original art in the KEO TOPUP purple and gold style).
 * Run:  php resources/art/make.php      -> writes resources/art/svg/*.svg
 * Then  powershell resources/art/render.ps1  -> turns them into PNG files in resources/art/png/
 *
 * No game company's logo or character is copied: each game gets its own drawn emblem.
 */

$out = __DIR__.'/svg';
if (! is_dir($out)) {
    mkdir($out, 0777, true);
}

const FONT = "'Arial Black','Segoe UI Black','Segoe UI',Arial,sans-serif";

function n(float $v): string
{
    return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
}

function pts(array $points): string
{
    return implode(' ', array_map(fn ($p) => n($p[0]).','.n($p[1]), $points));
}

/** A cut gemstone seen from the side: three crown facets, three pavilion facets. */
function diamond(float $cx, float $y0, float $w, array $c, string $id = 'd'): string
{
    $h1 = $w * 0.32;
    $h2 = $w * 0.62;
    $t1 = [$cx - $w * .27, $y0];
    $t3 = [$cx + $w * .27, $y0];
    $g0 = [$cx - $w / 2, $y0 + $h1];
    $g1 = [$cx - $w * .17, $y0 + $h1];
    $g2 = [$cx + $w * .17, $y0 + $h1];
    $g3 = [$cx + $w / 2, $y0 + $h1];
    $cu = [$cx, $y0 + $h1 + $h2];
    $edge = 'stroke="rgba(255,255,255,.75)" stroke-width="'.n(max(1, $w / 110)).'" stroke-linejoin="round"';

    return '<g filter="url(#glow)">'
        .'<polygon points="'.pts([$g0, $t1, $g1]).'" fill="'.$c[0].'" '.$edge.'/>'
        .'<polygon points="'.pts([$t1, $t3, $g2, $g1]).'" fill="'.$c[1].'" '.$edge.'/>'
        .'<polygon points="'.pts([$t3, $g3, $g2]).'" fill="'.$c[2].'" '.$edge.'/>'
        .'<polygon points="'.pts([$g0, $g1, $cu]).'" fill="'.$c[3].'" '.$edge.'/>'
        .'<polygon points="'.pts([$g1, $g2, $cu]).'" fill="'.$c[4].'" '.$edge.'/>'
        .'<polygon points="'.pts([$g2, $g3, $cu]).'" fill="'.$c[5].'" '.$edge.'/>'
        .'<polygon points="'.pts([[$cx - $w * .2, $y0 + $h1 * .25], [$cx - $w * .05, $y0 + $h1 * .25], [$cx - $w * .12, $y0 + $h1 * .8]]).'" fill="rgba(255,255,255,.55)"/>'
        .'</g>';
}

const ICE = ['#e0f2fe', '#7dd3fc', '#a78bfa', '#38bdf8', '#c4b5fd', '#6366f1'];
const FIRE = ['#fff7c2', '#fdba74', '#f97316', '#fb923c', '#fde047', '#dc2626'];
const AMETHYST = ['#f5d0fe', '#e879f9', '#a855f7', '#c084fc', '#f0abfc', '#7e22ce'];

function crown(float $x, float $y, float $s): string
{
    $p = fn ($a, $b) => n($x + $a * $s).','.n($y + $b * $s);

    return '<g filter="url(#glow)"><path d="M'.$p(0, 40).' L'.$p(-6, 0).' L'.$p(22, 22).' L'.$p(40, -8).' L'.$p(58, 22).' L'.$p(86, 0).' L'.$p(80, 40).' Z" fill="url(#gold)" stroke="#7c2d12" stroke-width="'.n(2 * $s).'" stroke-linejoin="round"/>'
        .'<rect x="'.n($x - 2 * $s).'" y="'.n($y + 40 * $s).'" width="'.n(84 * $s).'" height="'.n(10 * $s).'" rx="'.n(3 * $s).'" fill="url(#gold)" stroke="#7c2d12" stroke-width="'.n(2 * $s).'"/>'
        .'<circle cx="'.n($x + 40 * $s).'" cy="'.n($y + 26 * $s).'" r="'.n(5 * $s).'" fill="#e879f9"/>'
        .'<circle cx="'.n($x - 6 * $s).'" cy="'.n($y).'" r="'.n(4 * $s).'" fill="url(#gold)"/><circle cx="'.n($x + 40 * $s).'" cy="'.n($y - 8 * $s).'" r="'.n(4 * $s).'" fill="url(#gold)"/><circle cx="'.n($x + 86 * $s).'" cy="'.n($y).'" r="'.n(4 * $s).'" fill="url(#gold)"/></g>';
}

/** Gradients and the glow filter every picture uses. */
function defs(string $extra = ''): string
{
    return '<defs>'
        .'<linearGradient id="gold" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#fff6c4"/><stop offset=".45" stop-color="#ffc107"/><stop offset="1" stop-color="#f08c00"/></linearGradient>'
        .'<linearGradient id="silver" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".6" stop-color="#e9d5ff"/><stop offset="1" stop-color="#b9a8d0"/></linearGradient>'
        .'<linearGradient id="ribbon" x1="0" x2="1"><stop offset="0" stop-color="#8000ff"/><stop offset="1" stop-color="#d500ff"/></linearGradient>'
        .'<linearGradient id="beam" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#d500ff" stop-opacity=".55"/><stop offset="1" stop-color="#d500ff" stop-opacity="0"/></linearGradient>'
        .'<filter id="glow" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur in="SourceAlpha" stdDeviation="6" result="b"/><feFlood flood-color="#d500ff" flood-opacity=".7"/><feComposite in2="b" operator="in" result="g"/><feMerge><feMergeNode in="g"/><feMergeNode in="SourceGraphic"/></feMerge></filter>'
        .'<filter id="shadow" x="-10%" y="-10%" width="120%" height="140%"><feDropShadow dx="0" dy="6" stdDeviation="5" flood-color="#14002a" flood-opacity=".9"/></filter>'
        .'<filter id="soft"><feGaussianBlur stdDeviation="40"/></filter>'
        .$extra
        .'</defs>';
}

/** Dark purple scene with neon light beams and stars. */
function scene(int $w, int $h, string $a = '#2a0a4e', string $b = '#100020', string $glow = '#8000ff', int $seed = 7): string
{
    mt_srand($seed);
    $stars = '';
    for ($i = 0; $i < 70; $i++) {
        $stars .= '<circle cx="'.mt_rand(0, $w).'" cy="'.mt_rand(0, $h).'" r="'.n(mt_rand(5, 22) / 10).'" fill="#fff" opacity="'.n(mt_rand(20, 80) / 100).'"/>';
    }

    return '<rect width="'.$w.'" height="'.$h.'" fill="'.$b.'"/>'
        .'<rect width="'.$w.'" height="'.$h.'" fill="url(#bg)"/>'
        .'<ellipse cx="'.n($w * .78).'" cy="'.n($h * .5).'" rx="'.n($w * .3).'" ry="'.n($h * .55).'" fill="'.$glow.'" opacity=".45" filter="url(#soft)"/>'
        .'<ellipse cx="'.n($w * .1).'" cy="'.n($h * .1).'" rx="'.n($w * .25).'" ry="'.n($h * .4).'" fill="#d500ff" opacity=".25" filter="url(#soft)"/>'
        .'<polygon points="0,0 '.n($w * .22).',0 '.n($w * .05).','.n($h * .55).'" fill="url(#beam)" opacity=".7"/>'
        .'<polygon points="'.n($w * .55).',0 '.n($w * .7).',0 '.n($w * .45).','.$h.'" fill="url(#beam)" opacity=".25"/>'
        .'<polygon points="'.$w.',0 '.n($w * .85).',0 '.$w.','.n($h * .6).'" fill="url(#beam)" opacity=".6"/>'
        .$stars
        .'<rect x="1.5" y="1.5" width="'.($w - 3).'" height="'.($h - 3).'" rx="0" fill="none" stroke="#a84cff" stroke-opacity=".0"/>';
}

function bgGradient(string $a, string $b): string
{
    return '<radialGradient id="bg" cx=".7" cy=".45" r=".9"><stop offset="0" stop-color="'.$a.'"/><stop offset="1" stop-color="'.$b.'" stop-opacity="0"/></radialGradient>';
}

function svg(int $w, int $h, string $body, string $extraDefs = ''): string
{
    return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$w.'" height="'.$h.'" viewBox="0 0 '.$w.' '.$h.'">'.defs($extraDefs).$body.'</svg>';
}

function chip(float $x, float $y, float $w, string $icon, string $label): string
{
    return '<g><rect x="'.n($x).'" y="'.n($y).'" width="'.n($w).'" height="62" rx="16" fill="#14032a" fill-opacity=".8" stroke="#a84cff" stroke-width="2"/>'
        .'<g transform="translate('.n($x + 18).','.n($y + 15).') scale(1.35)" fill="none" stroke="#ffc107" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'.$icon.'</g>'
        .'<text x="'.n($x + 64).'" y="'.n($y + 40).'" font-family="'.FONT.'" font-size="22" fill="#fff">'.$label.'</text></g>';
}

const ICON_BOLT = '<path d="M13 2L4 14h7l-1 8 9-12h-7l1-8z"/>';
const ICON_SHIELD = '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>';
const ICON_HEADSET = '<path d="M4 14v-2a8 8 0 0116 0v2"/><rect x="2" y="14" width="5" height="6" rx="2"/><rect x="17" y="14" width="5" height="6" rx="2"/>';

/** Two-line title: white top word, gold bottom word, both outlined like the design. */
function title(float $x, float $y, string $top, string $bottom, float $size): string
{
    $style = 'font-family="'.FONT.'" font-style="italic" font-weight="900" stroke="#2a0050" stroke-width="'.n($size / 14).'" paint-order="stroke" filter="url(#shadow)"';

    return '<text x="'.n($x).'" y="'.n($y).'" font-size="'.n($size * .92).'" fill="url(#silver)" '.$style.'>'.$top.'</text>'
        .'<text x="'.n($x).'" y="'.n($y + $size * 1.02).'" font-size="'.n($size).'" fill="url(#gold)" '.$style.'>'.$bottom.'</text>';
}

function ribbon(float $x, float $y, float $w, string $text, float $size = 34): string
{
    $h = $size * 1.75;

    return '<polygon points="'.pts([[$x + 24, $y], [$x + $w, $y], [$x + $w - 24, $y + $h], [$x, $y + $h]]).'" fill="url(#ribbon)" stroke="#f0abfc" stroke-width="2" filter="url(#glow)"/>'
        .'<text x="'.n($x + $w / 2).'" y="'.n($y + $h * .68).'" text-anchor="middle" font-family="'.FONT.'" font-style="italic" font-size="'.n($size).'" fill="#fff">'.$text.'</text>';
}

$files = [];

// ------------------------------------------------------------------ home page slides (1600 x 600)

$files['slide-1-welcome'] = svg(1600, 600,
    scene(1600, 600, '#3b0a6e', '#100020', '#8000ff', 3)
    .diamond(1180, 120, 330, ICE)
    .diamond(960, 330, 150, AMETHYST)
    .diamond(1420, 360, 130, ICE)
    .diamond(1350, 90, 80, AMETHYST)
    .diamond(1030, 140, 60, ICE)
    .crown(1135, 40, 1.15)
    .crown(250, 40, 1.05)
    .title(110, 230, 'KEO', 'TOPUP', 150)
    .ribbon(120, 405, 560, 'GAME TOP-UP PLATFORM', 34)
    .chip(110, 505, 262, ICON_BOLT, 'Instant Top Up')
    .chip(390, 505, 240, ICON_SHIELD, '100% Secure')
    .chip(648, 505, 248, ICON_HEADSET, '24/7 Support'),
    bgGradient('#4c1d95', '#100020'));

$bolt = '<path d="M1290 40 L1080 330 L1210 330 L1130 560 L1420 230 L1280 230 L1370 40 Z" fill="url(#gold)" stroke="#fff6c4" stroke-width="5" stroke-linejoin="round" filter="url(#glow)"/>';
$files['slide-2-instant'] = svg(1600, 600,
    scene(1600, 600, '#2e0a5e', '#100020', '#d500ff', 11)
    .'<circle cx="1240" cy="300" r="230" fill="none" stroke="#d500ff" stroke-width="3" stroke-opacity=".6" filter="url(#glow)"/>'
    .'<circle cx="1240" cy="300" r="270" fill="none" stroke="#8000ff" stroke-width="2" stroke-opacity=".5" stroke-dasharray="6 14"/>'
    .$bolt
    .diamond(1470, 410, 110, ICE)
    .diamond(1010, 90, 90, AMETHYST)
    .title(110, 220, 'TOP UP IN', 'SECONDS', 130)
    .ribbon(120, 380, 640, 'INSTANT DELIVERY TO YOUR GAME', 30)
    .'<text x="120" y="530" font-family="'.FONT.'" font-size="30" fill="#e9d5ff">Choose a game · Enter your ID · Pay · Done</text>',
    bgGradient('#4c1d95', '#100020'));

mt_srand(42);
$qr = '';
for ($r = 0; $r < 17; $r++) {
    for ($c = 0; $c < 17; $c++) {
        $finder = ($r < 5 && $c < 5) || ($r < 5 && $c > 11) || ($r > 11 && $c < 5);
        if (! $finder && mt_rand(0, 100) < 48) {
            $qr .= '<rect x="'.(1123 + $c * 13).'" y="'.(238 + $r * 13).'" width="12" height="12" fill="#111"/>';
        }
    }
}
$finderBox = fn ($x, $y) => '<rect x="'.$x.'" y="'.$y.'" width="64" height="64" fill="none" stroke="#111" stroke-width="9"/><rect x="'.($x + 18).'" y="'.($y + 18).'" width="28" height="28" fill="#111"/>';
$files['slide-3-khqr'] = svg(1600, 600,
    scene(1600, 600, '#3b0a6e', '#100020', '#8000ff', 19)
    .'<g transform="rotate(-6 1230 300)">'
    .'<rect x="1080" y="40" width="300" height="540" rx="44" fill="#1a0533" stroke="#a84cff" stroke-width="5" filter="url(#glow)"/>'
    .'<rect x="1100" y="100" width="260" height="420" rx="22" fill="#fff"/>'
    .'<path d="M1100 122 a22 22 0 0 1 22 -22 h216 a22 22 0 0 1 22 22 v50 h-260 z" fill="#e1232e"/>'
    .'<text x="1230" y="152" text-anchor="middle" font-family="'.FONT.'" font-size="30" letter-spacing="6" fill="#fff">KHQR</text>'
    .$qr.$finderBox(1123, 238).$finderBox(1279, 238).$finderBox(1123, 394)
    .'<rect x="1195" y="58" width="70" height="10" rx="5" fill="#3b1a6e"/>'
    .'</g>'
    .diamond(1450, 380, 120, AMETHYST)
    .diamond(1000, 400, 100, ICE)
    .title(110, 220, 'PAY WITH', 'KHQR', 140)
    .ribbon(120, 390, 720, 'SCAN WITH ANY BANK APP IN CAMBODIA', 27)
    .'<text x="120" y="530" font-family="'.FONT.'" font-size="30" fill="#e9d5ff">ABA · ACLEDA · Wing · Bakong and more</text>',
    bgGradient('#4c1d95', '#100020'));

// ------------------------------------------------------------------ home page promotion banner (1600 x 360)

/** A gift box with a bow, lid slightly open, light pouring out. */
function giftBox(float $x, float $y, float $s): string
{
    $p = fn ($v) => n($v * $s);
    $X = fn ($v) => n($x + $v * $s);
    $Y = fn ($v) => n($y + $v * $s);

    return '<g filter="url(#glow)">'
        // light from inside
        .'<polygon points="'.$X(20).','.$Y(60).' '.$X(180).','.$Y(60).' '.$X(260).','.$Y(-140).' '.$X(-60).','.$Y(-140).'" fill="url(#giftLight)" opacity=".8"/>'
        // body
        .'<rect x="'.$X(10).'" y="'.$Y(70).'" width="'.$p(180).'" height="'.$p(150).'" rx="'.$p(10).'" fill="url(#giftBody)" stroke="#f0abfc" stroke-width="'.$p(3).'"/>'
        .'<rect x="'.$X(85).'" y="'.$Y(70).'" width="'.$p(30).'" height="'.$p(150).'" fill="url(#gold)"/>'
        // lid (tilted)
        .'<g transform="rotate(-12 '.$X(100).' '.$Y(50).')">'
        .'<rect x="'.$X(0).'" y="'.$Y(30).'" width="'.$p(200).'" height="'.$p(44).'" rx="'.$p(10).'" fill="url(#giftBody)" stroke="#f0abfc" stroke-width="'.$p(3).'"/>'
        .'<rect x="'.$X(85).'" y="'.$Y(30).'" width="'.$p(30).'" height="'.$p(44).'" fill="url(#gold)"/>'
        // bow
        .'<path d="M'.$X(100).' '.$Y(30).' C'.$X(40).' '.$Y(-30).' '.$X(30).' '.$Y(30).' '.$X(100).' '.$Y(30).' Z" fill="url(#gold)" stroke="#7c2d12" stroke-width="'.$p(2).'"/>'
        .'<path d="M'.$X(100).' '.$Y(30).' C'.$X(160).' '.$Y(-30).' '.$X(170).' '.$Y(30).' '.$X(100).' '.$Y(30).' Z" fill="url(#gold)" stroke="#7c2d12" stroke-width="'.$p(2).'"/>'
        .'<circle cx="'.$X(100).'" cy="'.$Y(28).'" r="'.$p(10).'" fill="#fff6c4"/>'
        .'</g></g>';
}

$giftDefs = '<linearGradient id="giftBody" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#c026d3"/><stop offset="1" stop-color="#581c87"/></linearGradient>'
    .'<linearGradient id="giftLight" x1="0" x2="0" y1="1" y2="0"><stop offset="0" stop-color="#fff6c4" stop-opacity=".9"/><stop offset="1" stop-color="#ffc107" stop-opacity="0"/></linearGradient>'
    .bgGradient('#5b21b6', '#100020');

mt_srand(5);
$sparkles = '';
for ($i = 0; $i < 18; $i++) {
    $sx = mt_rand(1000, 1560);
    $sy = mt_rand(30, 330);
    $r = mt_rand(4, 10);
    $sparkles .= '<path d="M'.$sx.' '.($sy - $r * 2).' L'.($sx + $r / 2).' '.($sy - $r / 2).' L'.($sx + $r * 2).' '.$sy.' L'.($sx + $r / 2).' '.($sy + $r / 2).' L'.$sx.' '.($sy + $r * 2).' L'.($sx - $r / 2).' '.($sy + $r / 2).' L'.($sx - $r * 2).' '.$sy.' L'.($sx - $r / 2).' '.($sy - $r / 2).' Z" fill="#fff6c4" opacity=".85"/>';
}

$files['promo-weekend'] = svg(1600, 360,
    scene(1600, 360, '#3b0a6e', '#100020', '#8000ff', 23)
    .'<rect x="2" y="2" width="1596" height="356" rx="28" fill="none" stroke="#d500ff" stroke-width="4" stroke-opacity=".8"/>'
    .giftBox(1130, 110, 1.05)
    .diamond(1450, 70, 120, ICE)
    .diamond(1010, 210, 100, AMETHYST)
    .diamond(1400, 240, 80, AMETHYST)
    .diamond(1060, 50, 60, ICE)
    .crown(1180, 20, .75)
    .$sparkles
    .ribbon(90, 50, 430, 'WEEKEND', 34)
    .title(90, 175, 'PROMOTION', '', 96)
    .'<text x="92" y="255" font-family="'.FONT.'" font-style="italic" font-size="44" fill="url(#gold)" stroke="#2a0050" stroke-width="4" paint-order="stroke" filter="url(#shadow)">Top Up Now &amp; Get More Bonus!</text>'
    .'<rect x="92" y="282" width="250" height="54" rx="27" fill="url(#gold)" filter="url(#shadow)"/>'
    .'<text x="217" y="318" text-anchor="middle" font-family="'.FONT.'" font-size="24" fill="#2a0050">TOP UP NOW</text>',
    $giftDefs);

// ------------------------------------------------------------------ game emblems (drawn around 0,0, about 340 px tall)

$emblems = [
    'mobile-legends' => [
        'theme' => ['#1e3a8a', '#100020', '#3b82f6'],
        'art' => '<g filter="url(#glow)">'
            .'<g transform="rotate(-38)"><rect x="-9" y="-185" width="18" height="300" rx="4" fill="url(#steel)"/><rect x="-40" y="100" width="80" height="16" rx="6" fill="url(#gold)"/><rect x="-8" y="116" width="16" height="50" rx="5" fill="#7c2d12"/></g>'
            .'<g transform="rotate(38)"><rect x="-9" y="-185" width="18" height="300" rx="4" fill="url(#steel)"/><rect x="-40" y="100" width="80" height="16" rx="6" fill="url(#gold)"/><rect x="-8" y="116" width="16" height="50" rx="5" fill="#7c2d12"/></g>'
            .'<path d="M0,-150 L120,-108 L110,40 Q92,118 0,160 Q-92,118 -110,40 L-120,-108 Z" fill="url(#shieldML)" stroke="url(#gold)" stroke-width="12" stroke-linejoin="round"/>'
            .'<path d="M0,-112 L82,-82 L75,34 Q62,90 0,120 Q-62,90 -75,34 L-82,-82 Z" fill="none" stroke="#93c5fd" stroke-width="3" stroke-opacity=".7"/>'
            .'<path d="M-50,-40 L-20,-40 L0,10 L20,-40 L50,-40 L50,70 L28,70 L28,5 L8,55 L-8,55 L-28,5 L-28,70 L-50,70 Z" fill="url(#gold)" stroke="#7c2d12" stroke-width="3"/>'
            .'</g>',
        'defs' => '<linearGradient id="shieldML" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#3b82f6"/><stop offset="1" stop-color="#4c1d95"/></linearGradient>'
            .'<linearGradient id="steel" x1="0" x2="1"><stop offset="0" stop-color="#e2e8f0"/><stop offset=".5" stop-color="#ffffff"/><stop offset="1" stop-color="#94a3b8"/></linearGradient>',
        'gem' => ICE,
    ],
    'free-fire' => [
        'theme' => ['#9a3412', '#100020', '#f97316'],
        'art' => '<g filter="url(#glow)">'
            .'<circle r="150" fill="none" stroke="url(#gold)" stroke-width="10"/>'
            .'<circle r="118" fill="none" stroke="#fdba74" stroke-width="3" stroke-dasharray="10 12"/>'
            .'<path d="M0,-185 V-120 M0,120 V185 M-185,0 H-120 M120,0 H185" stroke="url(#gold)" stroke-width="12" stroke-linecap="round"/>'
            .'<path d="M0,-118 C38,-70 84,-44 76,18 C70,80 30,112 0,116 C-30,112 -72,82 -76,20 C-80,-26 -40,-52 -22,-96 C-12,-60 8,-52 0,-118 Z" fill="url(#flame)" stroke="#7c2d12" stroke-width="3"/>'
            .'<path d="M0,-40 C18,-14 38,4 32,36 C28,64 12,80 0,82 C-12,80 -30,64 -32,38 C-34,14 -16,-2 -8,-22 C-4,-6 4,-8 0,-40 Z" fill="#fff7c2"/>'
            .'</g>',
        'defs' => '<linearGradient id="flame" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#fde047"/><stop offset=".55" stop-color="#f97316"/><stop offset="1" stop-color="#dc2626"/></linearGradient>',
        'gem' => FIRE,
    ],
    'genshin-impact' => [
        'theme' => ['#0f766e', '#100020', '#2dd4bf'],
        'art' => (function () {
            $gems = ['#ef4444', '#3b82f6', '#22c55e', '#a855f7', '#eab308', '#06b6d4', '#f5f5f4'];
            $ring = '';
            foreach ($gems as $i => $color) {
                $a = deg2rad(-90 + $i * 360 / 7);
                $ring .= '<circle cx="'.n(150 * cos($a)).'" cy="'.n(150 * sin($a)).'" r="17" fill="'.$color.'" stroke="url(#gold)" stroke-width="5"/>';
            }

            return '<g filter="url(#glow)">'
                .'<circle r="150" fill="none" stroke="url(#gold)" stroke-width="6"/>'
                .'<path d="M0,-130 L26,-26 L130,0 L26,26 L0,130 L-26,26 L-130,0 L-26,-26 Z" fill="url(#gold)" stroke="#7c2d12" stroke-width="3"/>'
                .'<path d="M0,-80 L14,-14 L80,0 L14,14 L0,80 L-14,14 L-80,0 L-14,-14 Z" fill="url(#star)" transform="rotate(45)"/>'
                .'<circle r="30" fill="url(#star)" stroke="#fff6c4" stroke-width="5"/>'
                .$ring
                .'</g>';
        })(),
        'defs' => '<linearGradient id="star" x1="0" x2="1" y1="0" y2="1"><stop offset="0" stop-color="#99f6e4"/><stop offset="1" stop-color="#0d9488"/></linearGradient>',
        'gem' => AMETHYST,
    ],
];

foreach ($emblems as $slug => $e) {
    [$a, $b, $glow] = $e['theme'];

    // Cover (1600 x 600): the emblem in the middle so a square crop in the game cards still shows it.
    $files["game-{$slug}-banner"] = svg(1600, 600,
        scene(1600, 600, $a, $b, $glow, crc32($slug) % 100)
        .'<ellipse cx="800" cy="300" rx="420" ry="260" fill="'.$glow.'" opacity=".35" filter="url(#soft)"/>'
        .'<g transform="translate(800 290) scale(1.2)">'.$e['art'].'</g>'
        .diamond(470, 330, 120, $e['gem'])
        .diamond(1130, 300, 140, $e['gem'])
        .diamond(330, 120, 70, $e['gem'])
        .diamond(1290, 110, 80, $e['gem']),
        '<radialGradient id="bg" cx=".5" cy=".5" r=".8"><stop offset="0" stop-color="'.$a.'"/><stop offset="1" stop-color="'.$b.'" stop-opacity="0"/></radialGradient>'.$e['defs']);

    // Square logo (512): rounded neon tile with the emblem.
    $files["game-{$slug}-logo"] = svg(512, 512,
        '<rect x="8" y="8" width="496" height="496" rx="96" fill="#100020"/>'
        .'<rect x="8" y="8" width="496" height="496" rx="96" fill="url(#bg)"/>'
        .'<rect x="10" y="10" width="492" height="492" rx="94" fill="none" stroke="#c084fc" stroke-width="6"/>'
        .'<g transform="translate(256 262) scale(1.12)">'.$e['art'].'</g>',
        '<radialGradient id="bg" cx=".5" cy=".4" r=".75"><stop offset="0" stop-color="'.$glow.'"/><stop offset=".55" stop-color="'.$a.'"/><stop offset="1" stop-color="#100020"/></radialGradient>'.$e['defs']);

    // Package icon (256, transparent): the game's gem colour.
    $files["game-{$slug}-package"] = svg(256, 256, diamond(128, 46, 196, $e['gem']));
}

// ------------------------------------------------------------------ site logo and favicon

$mark = '<g filter="url(#glow)">'
    .'<path d="M15 11 L18 3 L24 8 L30 3 L33 11 Z" fill="url(#gold)"/>'
    .'<path d="M12 14h24c6 0 9 6 10 13 .8 5-3 9-7 6l-5-4H14l-5 4c-4 3-7.8-1-7-6C3 20 6 14 12 14z" fill="url(#pad)"/>'
    .'<path d="M12 20v6M9 23h6" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>'
    .'<circle cx="33" cy="21" r="2" fill="#fff"/><circle cx="37" cy="25" r="2" fill="#fde68a"/></g>';
$padDef = '<linearGradient id="pad" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#f0abfc"/><stop offset="1" stop-color="#a21caf"/></linearGradient>';

$files['site-logo'] = svg(560, 160,
    '<g transform="translate(6 22) scale(3)">'.$mark.'</g>'
    .'<text x="168" y="74" font-family="'.FONT.'" font-style="italic" font-size="62" fill="url(#silver)" stroke="#2a0050" stroke-width="5" paint-order="stroke">KEO</text>'
    .'<text x="168" y="140" font-family="'.FONT.'" font-style="italic" font-size="66" fill="url(#gold)" stroke="#2a0050" stroke-width="5" paint-order="stroke">TOPUP</text>',
    $padDef);

$files['favicon'] = svg(128, 128,
    '<rect width="128" height="128" rx="28" fill="#19052e"/>'
    .'<rect x="3" y="3" width="122" height="122" rx="26" fill="none" stroke="#a84cff" stroke-width="4"/>'
    .'<g transform="translate(16 22) scale(2)">'.$mark.'</g>',
    $padDef);

foreach ($files as $name => $content) {
    file_put_contents("$out/$name.svg", $content);
}

echo count($files)." SVG files written to $out\n";
