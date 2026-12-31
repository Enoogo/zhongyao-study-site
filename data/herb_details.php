<?php
declare(strict_types=1);

function library_data(string $name): array
{
    static $cache=[];
    if (!isset($cache[$name])) {
        $cache[$name] = json_decode(file_get_contents(__DIR__.'/'.$name.'.json'),true,512,JSON_THROW_ON_ERROR);
    }
    return $cache[$name];
}

function with_verse(array $row): array
{
    $row['verse'] = library_data('verses')[$row['name']];
    $row['mnemonic'] = $row['verse'];
    return $row;
}

// The written formula retains the preparation or historic name. The linked monograph is explicit.
function ingredient_labels(): array
{
    return [
        '炙甘草'=>'甘草','生甘草'=>'甘草','干地黄'=>'生地黄','地黄'=>'生地黄',
        '杏仁'=>'苦杏仁','苦桔梗'=>'桔梗','荆芥穗'=>'荆芥','芍药'=>'白芍',
        '炮附子'=>'附子','当归尾'=>'当归','夜交藤'=>'首乌藤','朱茯神'=>'茯神',
        '藿香'=>'广藿香','紫苏'=>'紫苏叶',
    ];
}

function libraries(): array
{
    static $library;
    if (isset($library)) return $library;
    $herbs=[]; $formulas=[]; $names=[];
    foreach (library_data('catalog') as $row) {
        $slug=$row['slug'];
        $names[$row['name']]=$slug;
        $row['formula_slugs']=[];
        $herbs[$slug]=with_verse($row);
    }
    $alias=ingredient_labels();
    foreach (require __DIR__.'/formula_records.php' as $row) {
        $f=$row['slug'];
        $row['components']=[];
        foreach (explode('、',$row['ingredients']) as $label) {
            $name = $alias[$label] ?? $label;
            if (!isset($names[$name])) throw new RuntimeException('方剂成分缺少对应药材');
            $id=$names[$name];
            $row['components'][]=['label'=>$label,'slug'=>$id,'name'=>$name];
            $herbs[$id]['formula_slugs'][]=$f;
        }
        $formulas[$f]=with_verse($row);
    }
    foreach ($herbs as $key=>$row) {
        $refs=[];
        foreach ($row['formula_slugs'] as $f) $refs[]=$formulas[$f]['name'];
        $herbs[$key]['formulas']=implode('、',$refs);
    }
    return $library=[$herbs,$formulas];
}
