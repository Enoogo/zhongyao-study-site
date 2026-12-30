<?php
declare(strict_types=1);

require __DIR__ . '/../includes/functions.php';
$herbs = require __DIR__ . '/../data/herbs.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: public, max-age=300');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$query = normalize_search((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$meridian = trim((string) ($_GET['meridian'] ?? ''));
$limit = max(1, min(200, (int) ($_GET['limit'] ?? 100)));

$items = array_values(array_filter($herbs, static function (array $item) use ($query, $category, $meridian): bool {
    return ($category === '' || ($item['category'] ?? '') === $category)
        && ($meridian === '' || str_contains((string) ($item['meridians'] ?? ''), $meridian))
        && matches_herb($item, $query);
}));

$total = count($items);
$items = array_slice($items, 0, $limit);
$items = array_map(static function (array $item): array {
    $item['photo_count'] = count(herb_photos_for($item));
    $item['photos'] = array_map(static fn(array $photo): array => [
        'src' => photo_src($photo),
        'role' => $photo['role'] ?? '',
        'source_title' => $photo['source_title'] ?? '',
        'source_url' => $photo['source_url'] ?? '',
        'author' => $photo['author'] ?? '',
        'license' => $photo['license'] ?? '',
    ], herb_photos_for($item));
    return $item;
}, $items);

echo json_encode([
    'meta' => [
        'total' => $total,
        'returned' => count($items),
        'query' => $query,
        'category' => $category,
        'meridian' => $meridian,
        'version' => trim((string) @file_get_contents(__DIR__ . '/../VERSION')),
    ],
    'items' => $items,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
