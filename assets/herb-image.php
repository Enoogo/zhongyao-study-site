<?php
declare(strict_types=1);

$name = trim((string) ($_GET['name'] ?? '中药'));
$category = trim((string) ($_GET['category'] ?? '本草'));
$slug = (string) ($_GET['slug'] ?? 'herb');
$palette = [
    '补气' => ['#f7e9cf', '#c88745', '#9b6333'], '补血' => ['#f5dfdd', '#b85d58', '#823c45'],
    '补阴' => ['#dcebe5', '#4f8f89', '#286a67'], '补阳' => ['#f4dfcc', '#b56d3d', '#834626'],
    '解表' => ['#dcead7', '#5f9f79', '#3f7757'], '清热解毒' => ['#d6ebe8', '#4e8b88', '#2c6765'],
    '清热凉血' => ['#d6ebe8', '#4e8b88', '#2c6765'], '泻下' => ['#e5ded8', '#7d6c61', '#54473f'],
    '利水渗湿' => ['#dce8ef', '#5c86a3', '#3c5e78'], '祛风湿' => ['#dce8d8', '#6e906c', '#496b4c'],
    '理气化痰' => ['#e6e0ef', '#8b7ab3', '#5f4c87'], '安神' => ['#e0e3ef', '#6d769d', '#4c557d'],
    '活血化瘀' => ['#f0dde1', '#a64e66', '#7e3048'], '平肝息风' => ['#dce8dc', '#6e8d73', '#48634d'],
    '收涩' => ['#eee2cf', '#9a7a49', '#74542e'], '消食' => ['#f4e4c9', '#b77b3d', '#865523'],
    '芳香化湿' => ['#dfe9d9', '#678d63', '#486b45'],
];
[$paper, $accent, $deep] = $palette[$category] ?? ['#e4e6df', '#6b756c', '#465047'];
$esc = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
$safeName = $esc($name);
$safeCategory = $esc($category);
$seed = abs(crc32($slug));
$leafTilt = ($seed % 22) - 11;
$rootShift = ($seed % 32) - 16;
$rootCurve = -$rootShift;
header('Content-Type: image/svg+xml; charset=UTF-8');
header('Cache-Control: public, max-age=604800');
echo <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 420" role="img" aria-label="{$safeName}本草插画">
  <defs><linearGradient id="wash" x1="0" x2="1" y1="0" y2="1"><stop stop-color="{$paper}"/><stop stop-color="#fffaf0" offset="1"/></linearGradient></defs>
  <rect width="640" height="420" rx="28" fill="url(#wash)"/>
  <circle cx="520" cy="-20" r="160" fill="{$accent}" opacity=".12"/><circle cx="66" cy="358" r="130" fill="{$accent}" opacity=".1"/>
  <path d="M0 318 C120 278 190 360 316 318 S520 264 640 316 V420 H0Z" fill="{$accent}" opacity=".12"/>
  <g transform="translate(322 226) rotate({$leafTilt})">
    <path d="M0 132 C-8 58 -4 -22 8 -112" fill="none" stroke="{$deep}" stroke-width="12" stroke-linecap="round"/>
    <path d="M7 -42 C-64 -82 -115 -66 -132 -24 C-79 2 -31 -6 7 -42Z" fill="{$accent}" opacity=".83"/>
    <path d="M5 -9 C72 -55 126 -38 140 3 C79 28 35 20 5 -9Z" fill="{$accent}" opacity=".63"/>
    <path d="M3 -76 C43 -118 85 -116 102 -87 C67 -56 34 -54 3 -76Z" fill="{$deep}" opacity=".72"/>
    <path d="M0 132 C-30 152 -44 181 -38 206 C-13 204 9 177 0 132Z" fill="{$deep}" opacity=".65"/>
    <path d="M0 132 C32 154 42 188 33 210 C8 205 -9 175 0 132Z" fill="{$accent}" opacity=".52"/>
    <path d="M-10 142 Q{$rootCurve} 176 -25 214" fill="none" stroke="{$deep}" stroke-width="5" stroke-linecap="round" opacity=".55"/>
  </g>
  <g fill="{$deep}">
    <text x="42" y="66" font-size="16" letter-spacing="4" opacity=".72">TRADITIONAL HERB</text>
    <text x="42" y="118" font-size="42" font-weight="700" font-family="Noto Serif SC, SimSun, serif">{$safeName}</text>
    <text x="44" y="148" font-size="17" font-family="system-ui, sans-serif" opacity=".72">{$safeCategory} · 学习插画</text>
  </g>
  <path d="M44 348 H196" stroke="{$accent}" stroke-width="4" stroke-linecap="round" opacity=".7"/>
</svg>
SVG;

