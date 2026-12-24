<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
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
