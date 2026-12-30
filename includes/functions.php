<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function info_button(string $text, string $label = '查看说明'): string
{
    return '<button class="info-trigger" type="button" data-info-text="' . e($text) . '" aria-label="' . e($label) . '" aria-expanded="false"><span class="material-symbols-outlined">info</span></button>';
}

function asset(string $path): string
{
    return './assets/' . ltrim($path, '/');
}

function page_url(array $params = []): string
{
    $base = './index.php';
    if ($params === []) {
        return $base;
    }
    return $base . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

function herb_url(string $slug): string
{
    return page_url(['herb' => $slug]);
}

function herb_photo_library(): array
{
    static $library = null;
    if ($library === null) {
        $path = __DIR__ . '/../data/herb_photos.php';
        $library = is_file($path) ? (require $path) : [];
    }
    return is_array($library) ? $library : [];
}

function herb_photos_for(array $herb): array
{
    $slug = (string) ($herb['slug'] ?? '');
    $items = herb_photo_library()[$slug] ?? [];
    return is_array($items) ? $items : [];
}

function photo_src(array $photo): string
{
    $file = basename((string) ($photo['file'] ?? ''));
    return $file === '' ? asset('herb-image.php') : asset('images/herbs/' . rawurlencode($file));
}

function herb_has_photos(array $herb): bool
{
    return herb_photos_for($herb) !== [];
}

function formula_herbs(array $formula, array $herbs): array
{
    $matches = [];
    $ingredients = (string) ($formula['ingredients'] ?? '');
    foreach ($herbs as $herb) {
        $name = (string) ($herb['name'] ?? '');
        if ($name !== '' && str_contains($ingredients, $name)) {
            $matches[] = $herb;
        }
    }
    return $matches;
}

function formula_url(string $slug): string
{
    return page_url(['formula' => $slug]);
}

function find_formula(array $formulas, string $slug): ?array
{
    foreach ($formulas as $item) {
        if (($item['slug'] ?? '') === $slug) {
            return $item;
        }
    }
    return null;
}

function related_formulas(string $formulaText, array $formulas): array
{
    $matches = [];
    foreach ($formulas as $formula) {
        if (($formula['name'] ?? '') !== '' && str_contains($formulaText, $formula['name'])) {
            $matches[] = $formula;
        }
    }
    return $matches;
}

function matches_formula(array $formula, string $query): bool
{
    if ($query === '') {
        return true;
    }
    $haystack = implode(' ', [
        $formula['name'] ?? '', $formula['pinyin'] ?? '', $formula['category'] ?? '',
        $formula['source'] ?? '', $formula['ingredients'] ?? '', $formula['indications'] ?? '',
        $formula['actions'] ?? '', $formula['compatibility'] ?? '',
    ]);
    $haystack = function_exists('mb_strtolower') ? mb_strtolower($haystack, 'UTF-8') : strtolower($haystack);
    return str_contains($haystack, $query);
}

function find_herb(array $herbs, string $slug): ?array
{
    foreach ($herbs as $item) {
        if (($item['slug'] ?? '') === $slug) {
            return $item;
        }
    }
    return null;
}

function category_counts(array $herbs): array
{
    $counts = [];
    foreach ($herbs as $herb) {
        $category = $herb['category'] ?? '未分类';
        $counts[$category] = ($counts[$category] ?? 0) + 1;
    }
    arsort($counts);
    return $counts;
}

function category_color(string $category): string
{
    return match ($category) {
        '补气' => '#c88745',
        '补血' => '#b85d58',
        '补阴' => '#4f8f89',
        '补阳' => '#b56d3d',
        '解表' => '#5f9f79',
        '清热解毒', '清热凉血' => '#4e8b88',
        '泻下' => '#7d6c61',
        '利水渗湿' => '#5c86a3',
        '祛风湿' => '#6e906c',
        '理气化痰' => '#8b7ab3',
        '安神' => '#6d769d',
        '活血化瘀' => '#a64e66',
        '平肝息风' => '#6e8d73',
        '收涩' => '#9a7a49',
        '消食' => '#b77b3d',
        '芳香化湿' => '#678d63',
        default => '#6b756c',
    };
}

function herb_image_src(array $herb): string
{
    $photos = herb_photos_for($herb);
    if ($photos !== []) {
        return photo_src($photos[0]);
    }
    $slug = rawurlencode((string) ($herb['slug'] ?? 'herb'));
    $name = rawurlencode((string) ($herb['name'] ?? '中药'));
    $category = rawurlencode((string) ($herb['category'] ?? '中药'));
    return asset("herb-image.php?slug={$slug}&name={$name}&category={$category}");
}

function first_sentence(string $text): string
{
    $text = trim($text);
    $parts = preg_split('/[。！？]/u', $text);
    return trim((string) ($parts[0] ?? $text));
}

function normalize_search(string $query): string
{
    $query = trim($query);
    $query = preg_replace('/\s+/u', ' ', $query) ?? $query;
    return function_exists('mb_strtolower') ? mb_strtolower($query, 'UTF-8') : strtolower($query);
}

function matches_herb(array $herb, string $query): bool
{
    if ($query === '') {
        return true;
    }
    $haystack = implode(' ', [
        $herb['name'] ?? '', $herb['pinyin'] ?? '', $herb['latin'] ?? '',
        $herb['category'] ?? '', $herb['actions'] ?? '', $herb['indications'] ?? '',
    ]);
    $haystack = function_exists('mb_strtolower') ? mb_strtolower($haystack, 'UTF-8') : strtolower($haystack);
    return str_contains($haystack, $query);
}
