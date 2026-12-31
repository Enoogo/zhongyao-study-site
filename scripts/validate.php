<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root=dirname(__DIR__);
require_once $root.'/includes/functions.php';
require_once $root.'/data/herb_details.php';
set_error_handler(static function ($level,$error,$path,$line) {
    throw new ErrorException($error,0,$level,$path,$line);
});
function verify($ok,string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}
[$herbs,$formulas]=libraries();
$gallery=library_data('photos');
$poems=library_data('verses');
verify(count($herbs)===count(library_data('catalog')),'Duplicate herb slug');
verify(count($gallery)===count($herbs),'Gallery keys mismatch');
verify(count($poems)===count($herbs)+count($formulas),'Verse keys mismatch');
verify(count(array_unique($poems))===count($poems),'Duplicate verse');
verify(count($formulas)>0 && count($herbs)>0,'No data');
$files=[]; $names=[]; $components=0;
foreach ([$herbs,$formulas] as $kind=>$rows) {
    foreach ($rows as $id=>$row) {
        verify(preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$id),'Invalid slug '.$id);
        verify(!isset($names[$row['name']]),'Duplicate name '.$id);
        $names[$row['name']]=true;
        $required=['slug','name','category','actions','indications','pinyin','verse','mnemonic'];
        $more=$kind?['ingredients','source','compatibility','preparation','cautions','related']
                   :['latin','temperature','taste','meridians','dosage','origin','part','processing','pharmacology','pairs','cautions'];
        foreach (array_merge($required,$more) as $field) {
            verify(trim($row[$field]??'')!=='',"Missing $field for $id");
        }
        $pattern=$kind?'/^(?:\p{Han}{7}，\p{Han}{7}。){2}$/uD':'/^\p{Han}{7}，\p{Han}{7}。$/uD';
        verify(preg_match($pattern,$row['verse']),"Bad verse $id ".$row['verse']);
        if ($kind) {
            $components+=count($row['components']);
            verify(array_column($row['components'],'label')===explode('、',$row['ingredients']),"Components missing $id");
            foreach ($row['components'] as $c) {
                verify(isset($herbs[$c['slug']]) && in_array($id,$herbs[$c['slug']]['formula_slugs'],true),"Reverse association $id");
            }
            continue;
        }
        verify(!empty($gallery[$id]),"No real image $id");
        $thumbnail=$root.'/assets/images/thumbs/'.$gallery[$id][0]['file'].'.webp';
        verify(is_file($thumbnail) && getimagesize($thumbnail)['mime']==='image/webp',"Invalid thumbnail $id");
        verify(!empty($row['cautions']) || empty($row['toxicity']),"Toxicity warning missing $id");
        foreach ($row['formula_slugs'] as $f) {
            verify(in_array($id,array_column($formulas[$f]['components'],'slug'),true),"Invalid formula $f for $id");
        }
        $seen=[];
        foreach ($gallery[$id] as $photo) {
            $file=$photo['file'];
            verify(preg_match('/^[a-z0-9_-]+\.(?:jpg|webp)$/D',$file) && !isset($seen[$file]),"Invalid or repeated file $id $file");
            $seen[$file]=true;
            foreach (['author','source_title','source_type','license','role'] as $field) verify(trim($photo[$field]??'')!=='',"Missing $field of $file");
            foreach (['source_url','license_url'] as $field) verify(parse_url($photo[$field],PHP_URL_SCHEME)==='https' && parse_url($photo[$field],PHP_URL_HOST)!==null,"Broken credit $file");
            if (isset($files[$file])) continue;
            $p=$root.'/assets/images/herbs/'.$file;
            verify(is_file($p) && filesize($p)>1000,"Missing image $file");
            $dim=getimagesize($p);
            verify($dim && in_array($dim['mime'],['image/jpeg','image/webp'],true) && min($dim[0],$dim[1])>0,"Invalid image $file");
            $files[$file]=true;
        }
    }
}
verify(isset($herbs['huangqi']) && count(result_rows($herbs,'huang qi','','',''))>0,'Pinyin search');
verify(result_rows($herbs,'黄芪','','','')[0]['slug']==='huangqi','Chinese exact match');
verify(!has_meridian(['meridians'=>'心包、肝'],'心'),'Meridian mismatch');
verify(!in_array('xuefu-zhuyu-tang',$herbs['danshen']['formula_slugs'],true),'Wrong formula for 丹参');
verify(!in_array('tianma-gouteng-yin',$herbs['niuxi']['formula_slugs'],true),'牛膝 must not match 川牛膝');
verify(in_array('tianma-gouteng-yin',$herbs['chuanniuxi']['formula_slugs'],true),'Missing 川牛膝');
verify(preg_match('/^\d+\.\d+\.\d+$/D',app_version()),'Invalid version');
echo 'OK v'.app_version().' | '.count($herbs).' herbs | '.count($formulas).' formulas | '.$components.
    ' ingredients | '.count($poems).' verses | '.count($files).' unique images | '.array_sum(array_map('count',$gallery)).' photo references'.PHP_EOL;
