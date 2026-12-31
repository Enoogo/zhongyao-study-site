<?php
declare(strict_types=1);

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function icon(string $name): string
{
    return '<span class="material-symbols-outlined" aria-hidden="true">'.e($name).'</span>';
}

function info_button(string $text, string $label = '查看说明'): string
{
    return '<details class="hint"><summary class="info-trigger" aria-label="'.e($label).'">'
        .icon('info').'</summary><span class="info-popover">'.e($text).'</span></details>';
}

function asset(string $path): string
{
    return './assets/' . ltrim($path, '/');
}

function page_url(array $params = []): string
{
    $params = array_filter($params, static function ($v) {
        return $v !== '' && $v !== null && $v !== false;
    });
    return './index.php' . (!$params ? '' : '?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986));
}

function herb_url(string $slug): string { return page_url(['herb' => $slug]); }
function formula_url(string $slug): string { return page_url(['formula' => $slug]); }
function entry_url(array $row): string
{
    return isset($row['ingredients']) ? formula_url($row['slug']) : herb_url($row['slug']);
}

function param(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    if (!is_string($v) || strlen($v) > 480 || !preg_match('//u', $v)) {
        throw new InvalidArgumentException('参数格式错误');
    }
    return trim($v);
}

function number_param(string $key, int $default, int $max, int $min = 1): int
{
    $v = param($key);
    if ($v === '') return $default;
    if (!preg_match('/^-?[0-9]+$/D', $v)) throw new InvalidArgumentException('数字格式错误');
    return max($min, min($max, (int)$v));
}

function normalize_search(string $text): string
{
    static $plain;
    if (!$plain) {
        $plain = [];
        foreach (['a'=>'āáǎàĀÁǍÀ','o'=>'ōóǒòŌÓǑÒ','e'=>'ēéěèĒÉĚÈ','i'=>'īíǐìĪÍǏÌ',
                  'u'=>'ūúǔùŪÚǓÙ','v'=>'üǖǘǚǜÜǕǗǙǛ'] as $to=>$letters) {
            foreach (preg_split('//u',$letters,-1,PREG_SPLIT_NO_EMPTY) as $ch) $plain[$ch]=$to;
        }
    }
    return preg_replace('/[\s\p{M}\x{2019}\-\'_]+/u','',strtolower(strtr($text,$plain))) ?? '';
}

function category_counts(array $rows): array
{
    return array_count_values(array_column($rows,'category'));
}

function has_meridian(array $row, string $name): bool
{
    return $name === '' || in_array($name, explode('、', $row['meridians'] ?? ''), true);
}

function result_rows(array $rows, string $q, string $cat, string $meridian, string $sort, string $target = ''): array
{
    $needle = normalize_search($q);
    $matches = [];
    foreach ($rows as $row) {
        if ($target !== '' && $row['slug'] !== $target) continue;
        if ($cat && $row['category'] !== $cat) continue;
        if (!has_meridian($row, $meridian)) continue;
        $rank = 2;
        if ($needle !== '') {
            $names = [$row['name'], $row['pinyin'], $row['slug']];
            foreach ($row['aliases'] ?? [] as $a) $names[] = $a;
            $exact = array_map('normalize_search', $names);
            if (in_array($needle, $exact, true)) $rank = 0;
            elseif (strpos(implode('|',$exact),$needle)!==false) $rank = 1;
            else {
                $fields = ['category','actions','indications','latin','taste','temperature','meridians',
                    'origin','verse','ingredients','compatibility','source','formulas','part','processing'];
                $text = implode('|', array_intersect_key($row,array_flip($fields)));
                if (strpos(normalize_search($text),$needle) === false) continue;
            }
        }
        $order = $sort === 'category' ? $row['category'].'|' : '';
        if ($sort === 'category' || $sort === 'pinyin') $order .= normalize_search($row['pinyin']);
        if ($sort === 'name') $order = $row['name'];
        $matches[] = [$rank,$order,count($matches),$row];
    }
    if ($sort || $needle !== '') usort($matches,static function($a,$b) {
        return ($a[0]<=>$b[0]) ?: (strcmp($a[1],$b[1]) ?: ($a[2]<=>$b[2]));
    });
    return array_column($matches,3);
}

function photo_src(array $photo, bool $inApi = false): string
{
    return ($inApi?'../':'./').'assets/images/herbs/'.rawurlencode($photo['file']);
}

function herb_photos_for(array $herb): array
{
    static $photos;
    if (!isset($photos)) $photos = require __DIR__.'/../data/herb_photos.php';
    return $photos[$herb['slug']] ?? [];
}

function app_version(): string { return trim(file_get_contents(__DIR__.'/../VERSION')); }

function daily_pair(array $herbs, array $formulas, string $draw): array
{
    // A stable shuffled order gives every formula a turn before any repeats.
    $day = (int)floor((time()+8*3600)/86400);
    $pick = static function (array $items, string $salt) use ($day,$draw) {
        $number = (int)sprintf('%u',crc32($day.'|'.$salt.'|'.$draw));
        return $items[$number % count($items)];
    };
    $forms=array_values($formulas);
    if ($draw!=='') return [$pick(array_values($herbs),'herb'), $pick($forms,'formula')];
    usort($forms,static function ($a,$b) {
        return sprintf('%u',crc32($a['slug'])) <=> sprintf('%u',crc32($b['slug']));
    });
    $form=$forms[$day % count($forms)];
    $linked=array_map(static function ($component) use ($herbs) {
        return $herbs[$component['slug']];
    }, $form['components']);
    // Prefer a specimen or an actual prepared drug on the daily feature.
    $prepared=array_values(array_filter($linked,static function ($h) {
        return in_array(herb_photos_for($h)[0]['role'],['药材','鲜品','果实','贝壳','矿物'],true);
    }));
    return [$pick($prepared ?: $linked,'herb'),$form];
}

function adjacent_draw(array $herbs, array $formulas, array $pair): string
{
    do {
        $token = (string)random_int(10000,9999999);
        $next = daily_pair($herbs,$formulas,$token);
    } while ($pair[0]['slug']===$next[0]['slug'] || $pair[1]['slug']===$next[1]['slug']);
    return $token;
}
