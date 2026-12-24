<?php
declare(strict_types=1);

require __DIR__ . '/../includes/functions.php';
$formulas = require __DIR__ . '/../data/formulas.php';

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
$limit = max(1, min(200, (int) ($_GET['limit'] ?? 100)));
$items = array_values(array_filter($formulas, static function (array $item) use ($query, $category): bool {
    return ($category === '' || ($item['category'] ?? '') === $category) && matches_formula($item, $query);
}));
$total = count($items);
$items = array_slice($items, 0, $limit);

echo json_encode([
    'meta' => [
        'total' => $total,
        'returned' => count($items),
        'query' => $query,
        'category' => $category,
        'version' => trim((string) @file_get_contents(__DIR__ . '/../VERSION')),
    ],
    'items' => $items,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
