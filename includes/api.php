<?php
declare(strict_types=1);
require_once __DIR__.'/functions.php';
require_once __DIR__.'/../data/herb_details.php';

function respond_api(bool $isFormula): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method==='OPTIONS') {
        http_response_code(204);
        return;
    }
    if (!in_array($method,['GET','HEAD'],true)) {
        header('Allow: GET, HEAD, OPTIONS');
        http_response_code(405);
        echo '{"error":"method_not_allowed"}';
        return;
    }

    try {
        $q=param('q');
        $cat=param('category');
        $meridian=$isFormula?'':param('meridian');
        $sort=param('sort');
        $slug=param('slug');
        $limit=number_param('limit',100,200);
        $offset=number_param('offset',0,100000,0);
        [$herbs,$formulas]=libraries();
        $res=result_rows($isFormula?$formulas:$herbs,$q,$cat,$meridian,$sort,$slug);
        $total=count($res);
        $items=array_slice($res,$offset,$limit);
        if (!$isFormula) {
            foreach ($items as &$item) {
                $item['photos']=herb_photos_for($item);
                $item['photo_count']=count($item['photos']);
                foreach ($item['photos'] as &$photo) $photo['src']=photo_src($photo,true);
                unset($photo);
            }
            unset($item);
        }
        $end=$offset+count($items);
        $meta=['total'=>$total,'returned'=>count($items),'offset'=>$offset,
            'next_offset'=>$end<$total?$end:null,'query'=>$q,'category'=>$cat,'version'=>app_version()];
        if (!$isFormula) $meta['meridian']=$meridian;
        if ($slug!=='' && !isset(($isFormula?$formulas:$herbs)[$slug])) http_response_code(404);
        header('Cache-Control: public, max-age=120');
        echo json_encode(compact('meta','items'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (InvalidArgumentException $error) {
        http_response_code(400);
        echo '{"error":"invalid_query"}';
    }
}
