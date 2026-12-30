<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$herbs = require $root . '/data/herbs.php';
$formulas = require $root . '/data/formulas.php';
$photoLibrary = require $root . '/data/herb_photos.php';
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
    foreach (($photoLibrary[$slug] ?? []) as $photoIndex => $photo) {
        $file = basename((string) ($photo['file'] ?? ''));
        if ($file === '' || !is_file($root . '/assets/images/herbs/' . $file)) {
            $errors[] = "herb {$slug} photo {$photoIndex} file missing";
        }
        if (trim((string) ($photo['license'] ?? '')) === '' || trim((string) ($photo['source_url'] ?? '')) === '') {
            $errors[] = "herb {$slug} photo {$photoIndex} attribution incomplete";
        }
    }
}

$formulaRequired = [
    'slug', 'name', 'pinyin', 'category', 'source', 'ingredients', 'indications',
    'actions', 'compatibility', 'preparation', 'cautions', 'related',
];
$formulaSlugs = [];
foreach ($formulas as $index => $formula) {
    foreach ($formulaRequired as $field) {
        if (!array_key_exists($field, $formula) || trim((string) $formula[$field]) === '') {
            $errors[] = "formula {$index} missing {$field}";
        }
    }
    $slug = (string) ($formula['slug'] ?? '');
    if (isset($formulaSlugs[$slug])) {
        $errors[] = "duplicate formula slug {$slug}";
    }
    $formulaSlugs[$slug] = true;
}

$versionPath = $root . '/VERSION';
if (!is_file($versionPath) || trim((string) file_get_contents($versionPath)) === '') {
    $errors[] = 'VERSION file is missing or empty';
}

if ($errors !== []) {
    fwrite(STDERR, implode(PHP_EOL, $errors) . PHP_EOL);
    exit(1);
}

$photoCount = array_sum(array_map('count', $photoLibrary));
echo 'OK: ' . count($herbs) . ' herb records, ' . count($slugs) . ' unique herb slugs, ' . count($formulas) . ' formulas, ' . count($formulaSlugs) . ' unique formula slugs, ' . $photoCount . ' local photos' . PHP_EOL;
