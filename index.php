<?php
declare(strict_types=1);
require_once __DIR__.'/includes/functions.php';
require_once __DIR__.'/includes/cards.php';
require_once __DIR__.'/data/herb_details.php';
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-cache');
[$herbs,$formulas]=libraries();
$herb=$formula=null;
$error='';
$view='';
$kind='herb';
$version=app_version();
$draw='';
try {
    $id=param('herb');
    $fid=param('formula');
    $view=param('view');
    $kind=param('kind','herb');
    $q=param('q');
    $cat=param('category');
    $meridian=param('meridian');
    $sort=param('sort');
    $requestedPage=number_param('page',1,100000);
    $draw=param('draw');
    if ($id==='wuweizi') $id='wuxinzi';
    if ($id==='qianshi') $id='qiangshi';
    if ($id==='zhebeimu') $id='beimu';
    if (($id!=='' && $fid!=='') || !in_array($kind,['herb','formula'],true) || !in_array($sort,['','pinyin','name','category'],true)) throw new InvalidArgumentException();
    $herb=$herbs[$id] ?? null;
    $formula=$formulas[$fid] ?? null;
    if (($id!=='' && !$herb) || ($fid!=='' && !$formula) || !in_array($view,['','formulas','verses'],true)) {
        http_response_code(404);
        $error='未找到该条目';
    }
} catch (InvalidArgumentException $ignored) {
    http_response_code(400);
    $error='请求参数无效';
}
$place=$herb?'':($formula?'formulas':$view);
$section=[''=>'药材图鉴','formulas'=>'方剂库','verses'=>'歌诀集'];
$title=$error ?: ($herb['name'] ?? $formula['name'] ?? $section[$view] ?? '本草索引');
$photos=library_data('photos');
$unique=[];
foreach ($photos as $album) foreach ($album as $pic) $unique[$pic['file']]=1;
$help='把每一味中药，学成一张清晰的地图。本草索引面向中西医临床医学专业，按 '.count(category_counts($herbs)).' 类功效整理了 '.count($herbs).' 味药、'.count($formulas).' 首方剂、'.count($unique).' 张本地图片和 '.count(library_data('verses')).' 首原创歌诀。可查性味归经、功效主治、配伍、炮制、药用部位和文献。站内资源采用相对路径。本资料只供学习，不能代替诊断、处方或药材鉴定。';
$initial=($error==='' && !$herb && !$formula && $view==='' && $q==='' && $cat==='' && $meridian==='' && $requestedPage===1 && $sort==='');
$clientData=[];
foreach ($herbs as $slug=>$h) {
    $clientData[]=['slug'=>$slug,'name'=>$h['name'],'category'=>$h['category'],'verse'=>$h['verse'],'photo'=>$photos[$slug][0]['file']];
}
?>
<!doctype html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#ffbf24">
  <meta name="description" content="本草索引 · 中药图鉴、方剂组成与配伍、药性歌诀和方歌">
  <title><?= e($title) ?> · 本草索引</title>
  <link rel="icon" type="image/png" href="./assets/mark.png">
  <link rel="preload" as="font" type="font/woff2" crossorigin href="./assets/fonts/material-symbols.woff2">
  <link rel="stylesheet" href="./assets/fonts/material-symbols-local.css?v=<?= e($version) ?>">
  <link rel="stylesheet" href="./assets/css/app.css?v=<?= e($version) ?>">
  <noscript><style>.utilities,.save,[data-copy],[data-print],[data-copy-link],[data-clear]{display:none!important}</style></noscript>
  <script defer src="./assets/js/app.js?v=<?= e($version) ?>"></script>
</head>
<body>
  <header class="appbar">
    <div class="wrap appbar-row">
      <div class="brand-group">
        <a href="./index.php" class="brand" aria-label="本草索引首页">
          <img src="./assets/mark.png" alt="" width="46" height="46"><strong>本草索引</strong>
        </a>
        <?= info_button($help,'关于本草索引') ?>
      </div>
      <nav class="tabs" aria-label="主导航">
      <?php foreach ([''=>['spa','药材库'],'formulas'=>['menu_book','方剂库'],'verses'=>['auto_stories','歌诀集']] as $key=>$tab): ?>
        <a href="<?= e(page_url(['view'=>$key])) ?>" <?= $place===$key?'aria-current="page"':'' ?>><?= icon($tab[0]) ?><span><?= $tab[1] ?></span></a>
      <?php endforeach ?>
      </nav>
      <div class="utilities">
        <button type="button" class="text-btn" data-saved aria-label="我的收藏"><?= icon('favorite') ?><span>收藏</span></button>
        <button type="button" class="chip" data-quiz aria-label="随机小测"><?= icon('quiz') ?><span>小测</span></button>
      </div>
    </div>
  </header>
  <main class="wrap">
    <?php if ($error): ?>
      <div class="empty"><h1><?= e($error) ?></h1><a class="filled" href="./index.php">回到首页</a></div>
    <?php elseif ($herb || $formula): ?>
      <?php require __DIR__.'/includes/detail.php' ?>
    <?php else:
        if ($initial) today_cards($herbs,$formulas,$draw);
        require __DIR__.'/includes/library.php';
    endif ?>
  </main>
  <footer class="wrap footer">
    <div class="resources">
      <span>参考资料</span><?= info_button('可到大学资料库核查药用基原与图像，参考课程教学范围。资料与研究摘要仅供复习，不能作为自行服药的依据。','资料与使用范围') ?>
      <?php reference_link('https://herbaltcm.sn.polyu.edu.hk/sc','香港理工大学中药资料库');
        reference_link('https://library.hkbu.edu.hk/cml/','香港浸会大学中医药图书馆');
        reference_link('https://med.yangtzeu.edu.cn/__local/E/D9/1B/5058A4FB437D18624213806818E_1B940AC8_1BEAC8.pdf#page=78','专业大纲');
        reference_link('https://app.www.gov.cn/govdata/gov/202503/26/525844/article.html','药典公告'); ?>
    </div>
    <span>本草索引 v<?= e($version) ?></span>
  </footer>
  <dialog id="lightbox" aria-labelledby="photo-title">
    <div class="dialog-bar">
      <h2 id="photo-title"></h2><span data-position></span>
      <?= info_button('基原照片展示来源物种，可能与入药部位不同。图谱和标本只作学习参考，可在下方查看图源及许可。','图源说明') ?>
      <a class="circle original" aria-label="在新标签页打开原图" data-original target="_blank" rel="noopener noreferrer"><?= icon('open_in_new') ?></a>
      <button class="circle dismiss" aria-label="关闭大图" data-dismiss><?= icon('close') ?></button>
    </div>
    <div class="stage">
      <button type="button" class="circle prev" aria-label="上一张" data-step="-1"><?= icon('chevron_left') ?></button>
      <button type="button" class="circle next" aria-label="下一张" data-step="1"><?= icon('chevron_right') ?></button>
    </div>
    <div class="caption"><div data-credit></div><a class="text-btn" data-license target="_blank" rel="noopener noreferrer"></a><a class="text-btn" data-source target="_blank" rel="noopener noreferrer">来源<?= icon('open_in_new') ?></a></div>
  </dialog>
  <dialog id="saved" aria-labelledby="saved-heading">
    <div class="dialog-bar"><h2 id="saved-heading">我的收藏</h2><?= info_button('收藏只保存在当前浏览器。点击药材卡片上的爱心即可添加或取消。','收藏说明') ?><button class="circle dismiss" aria-label="关闭收藏" data-dismiss><?= icon('close') ?></button></div>
    <div class="saved-list"></div>
  </dialog>
  <dialog id="quiz" aria-labelledby="quiz-heading">
    <div class="dialog-bar"><h2 id="quiz-heading">随机小测</h2><?= info_button('按本库的主功效分类作答。答题记录不保存。','小测说明') ?><button class="circle dismiss" aria-label="关闭小测" data-dismiss><?= icon('close') ?></button></div>
    <div id="question"></div>
  </dialog>
  <div class="snack" role="status" aria-live="polite" hidden></div>
  <script type="application/json" id="catalog-data"><?= json_encode($clientData,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP) ?></script>
</body>
</html>
