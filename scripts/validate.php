<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$herbs = require $root . '/data/herbs.php';
$required = [
    'slug', 'name', 'pinyin', 'latin', 'category', 'temperature', 'taste',
    'meridians', 'actions', 'indications', 'dosage', 'cautions', 'pairs',
    'mnemonic', 'wiki', 'formulas', 'processing', 'origin', 'pharmacology',
];
$errors = [];
$slugs = [];

foreach ($herbs as $index => $herb) {
    foreach ($required as $field) {
        if (!array_key_exists($field, $herb) || trim((string) $herb[$field]) === '') {
            $errors[] = "record {$index} missing {$field}";
        }
    }
    $slug = (string) ($herb['slug'] ?? '');
    if (isset($slugs[$slug])) {
        $errors[] = "duplicate slug {$slug}";
    }
    $slugs[$slug] = true;
}

$versionPath = $root . '/VERSION';
if (!is_file($versionPath) || trim((string) file_get_contents($versionPath)) === '') {
    $errors[] = 'VERSION file is missing or empty';
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

echo 'OK: ' . count($herbs) . ' herb records, ' . count($slugs) . ' unique slugs' . PHP_EOL;
