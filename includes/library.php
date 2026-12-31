<?php
declare(strict_types=1);
$isVerses = $view === 'verses';
$isFormula = $view==='formulas' || ($isVerses && $kind==='formula');
$rows = $isFormula ? $formulas : $herbs;
if (!$isFormula && !$isVerses && $sort==='' && $cat==='' && $q==='' && $meridian==='') {
    $lead = ['renshen','gouqizi','huangqi','jinyinhua','danggui','juhua','baishao','danshen',
             'fuling','chenpi','tianma','lianzi','dangshen','baizhu','honghua','duzhong','mahuang','bohe','xiyangshen','shanzha'];
    $first=[];
    foreach ($lead as $slug) if (isset($rows[$slug])) $first[$slug]=$rows[$slug];
    $rows=$first+$rows;
}
$meridian = $isFormula?'':$meridian;
$cats = category_counts($rows);
$filters = ['view'=>$view,'kind'=>$isVerses && $isFormula?'formula':''];
$searchParams = $filters+['q'=>$q,'category'=>$cat,'meridian'=>$meridian,'sort'=>$sort];
$matches=result_rows($rows,$q,$cat,$meridian,$sort);
$count=count($matches);
$size=$isVerses?24:($isFormula?12:20);
$pages=max(1,(int)ceil($count/$size));
$page=min($requestedPage,$pages);
$subset=array_slice($matches, ($page-1)*$size, $size);
$title=$isVerses?'歌诀集':($isFormula?'方剂库':'药材图鉴');
$unit=$isVerses || $isFormula?'首':'味';
$help=$isVerses?'本站按药材功效和方剂组成编写七言助记歌诀。可直接搜索歌诀中的字词，点击名称回到原条目。':
    ($isFormula?'按方名、组成、功效、出处或方歌检索。点击药材图片放大，点击其余区域浏览方剂。':
    '按药名、拼音、别名、功效、药用部位或歌诀检索。按斜杠键可聚焦搜索框。点击图片放大，点击文字和留白进入药材页。');
?>
<section id="library" aria-label="<?= e($title) ?>">
  <div class="library-bar">
    <div class="section-title">
      <h1><?= e($title) ?></h1><?= info_button($help,$title.'说明') ?>
    </div>
    <?php if ($isVerses): ?>
    <nav class="segmented" aria-label="歌诀分类">
      <a <?= !$isFormula?'aria-current="page"':'' ?> href="<?= e(page_url(['view'=>'verses'])) ?>">药诀 <?= count($herbs) ?></a>
      <a <?= $isFormula?'aria-current="page"':'' ?> href="<?= e(page_url(['view'=>'verses','kind'=>'formula'])) ?>">方歌 <?= count($formulas) ?></a>
    </nav>
    <?php endif ?>
    <form class="filters" id="filters" action="./index.php" method="get">
      <?php foreach ($filters as $key=>$val): if (!$val) continue; ?>
        <input type="hidden" name="<?= e($key) ?>" value="<?= e($val) ?>">
      <?php endforeach ?>
      <div class="search-field">
        <button type="submit" aria-label="搜索" class="circle"><?= icon('search') ?></button>
        <input name="q" aria-label="搜索<?= e($title) ?>" id="herb-search" placeholder="<?= $isVerses?'搜索名称、歌诀':($isFormula?'搜索方名、组成、功效':'搜索药名、拼音、功效') ?>" type="search" maxlength="96" value="<?= e($q) ?>" autocomplete="off">
        <button class="circle" type="button" aria-label="清空搜索" data-clear <?= $q===''?'hidden':'' ?>><?= icon('close') ?></button>
      </div>
      <label class="select-box<?= $cat!==''?' selected':'' ?>">
        <select name="category" aria-label="功效分类">
        <option value="">全部分类</option>
        <?php foreach ($cats as $name=>$amount): ?>
          <option value="<?= e($name) ?>" <?= $cat===$name?'selected':'' ?>><?= e($name) ?> (<?= $amount ?>)</option>
        <?php endforeach ?>
        </select><?= icon('expand_more') ?>
      </label>
      <?php if (!$isFormula): ?>
      <label class="select-box<?= $meridian!==''?' selected':'' ?>">
        <select name="meridian" aria-label="按归经">
        <option value="">全部归经</option>
        <?php foreach (['肺','心','肝','脾','肾','胃','大肠','小肠','膀胱','胆','心包','三焦'] as $m): ?>
          <option value="<?= $m ?>" <?= $meridian===$m?'selected':'' ?>><?= $m ?>经</option>
        <?php endforeach ?>
        </select><?= icon('expand_more') ?>
      </label>
      <?php endif ?>
      <label class="select-box">
        <select name="sort" aria-label="排序" data-sort-select>
          <?php foreach ([''=>'推荐排序','pinyin'=>'按拼音','category'=>'按分类','name'=>'按药名'] as $val=>$label): ?>
            <option value="<?= $val ?>" <?= $sort===$val?'selected':'' ?>><?= $isFormula && $val==='name'?'按方名':$label ?></option>
          <?php endforeach ?>
        </select><?= icon('expand_more') ?>
      </label>
      <noscript><button class="filled">筛选</button></noscript>
    </form>
  </div>
  <div id="results" aria-busy="false">
    <div class="result-top"><span role="status" data-result-count>共 <?= $count ?> <?= $unit ?></span>
      <?php if ($cat || $meridian || $q!=='' || $sort): ?><a class="text-btn" data-page href="<?= e(page_url($filters)) ?>#library"><?= icon('restart_alt') ?>重置</a>
      <?php elseif (!$isVerses && !$isFormula): ?>
      <nav class="shortcuts" aria-label="常用分类"><?php foreach (['补气','解表','清热解毒','活血化瘀','安神'] as $c): ?>
        <a data-page href="<?= e(page_url(['category'=>$c])) ?>#library"><?= e($c) ?></a><?php endforeach ?>
      </nav>
      <?php endif ?>
    </div>
    <?php if (!$count): ?>
      <div class="empty"><h2>未找到匹配条目</h2><?= info_button('可以清除筛选条件，或改用药材别名、拼音及功效检索。','搜索帮助') ?></div>
    <?php else: ?>
      <div class="<?= $isVerses?'verse-grid':($isFormula?'formula-grid':'herb-grid') ?>">
        <?php foreach ($subset as $i=>$item) {
            if ($isVerses) verse_card($item);
            elseif ($isFormula) formula_card($item,$herbs,$i<6);
            else herb_card($item,$i<4);
        } ?>
      </div>
    <?php endif ?>
    <?php if ($pages>1): ?>
      <nav class="pages" aria-label="列表分页">
        <?php $link=static function(int $i) use ($searchParams): string {
            return e(page_url($searchParams+['page'=>$i===1?'':$i])).'#library';
        }; ?>
        <?php if ($page>1): ?><a class="circle" aria-label="上一页" data-page href="<?= $link($page-1) ?>"><?= icon('chevron_left') ?></a><?php endif ?>
        <?php for ($i=1; $i<=$pages; $i++):
            if ($i>1 && $i<$pages && abs($page-$i)>1) {
                if (abs($page-$i)===2) echo '<span>…</span>';
                continue;
            } ?>
            <a data-page class="circle" <?= $i===$page?'aria-current="page"':'' ?> href="<?= $link($i) ?>"><?= $i ?></a>
        <?php endfor ?>
        <?php if ($page<$pages): ?><a class="circle" aria-label="下一页" data-page href="<?= $link($page+1) ?>"><?= icon('chevron_right') ?></a><?php endif ?>
      </nav>
    <?php endif ?>
  </div>
</section>
