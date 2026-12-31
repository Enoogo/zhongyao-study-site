<?php
declare(strict_types=1);
if ($herb):
    $pics=herb_photos_for($herb);
    $name=$herb['name'];
    $info='基原图展示药用植物、动物或矿物的来源。药用部位见本页标注。标本和图谱用于对照学习，不能用来鉴定、采集或自行用药。';
?>
<nav class="crumbs"><a class="text-btn" href="./index.php#library"><?= icon('arrow_back') ?>药材图鉴</a>
<a class="text-btn" href="<?= e(page_url(['category'=>$herb['category']])) ?>#library"><?= e($herb['category']) ?></a></nav>
<article class="monograph">
  <div class="specimen">
    <?php photo_button($herb,0,'main-photo',true) ?>
    <div class="name-line gallery-title">
      <h2>图片图谱</h2><span><?= count($pics) ?> 张</span><?= info_button($info,'图片图谱说明') ?>
    </div>
    <div class="filmstrip">
      <?php foreach ($pics as $i=>$pic): ?>
        <figure>
          <?php photo_button($herb,$i,'small-photo') ?>
          <figcaption><?= e($pic['role']) ?></figcaption>
        </figure>
      <?php endforeach ?>
    </div>
    <details class="credits">
      <summary class="text-btn"><?= icon('info') ?>图片来源与授权</summary>
      <?php foreach ($pics as $i=>$pic): ?>
        <div><a href="<?= e($pic['source_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(($i+1).' · '.$pic['source_title']) ?></a>
        <span><?= e($pic['author'].' · '.$pic['source_type']) ?></span>
        <a href="<?= e($pic['license_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($pic['license']) ?></a>
        <?php if ($pic['credit']): ?><small><?= e($pic['credit']) ?></small><?php endif ?></div>
      <?php endforeach ?>
    </details>
  </div>
  <div class="identity">
    <div class="tokens"><span class="tag"><?= e($herb['category']) ?></span>
        <?php if ($herb['toxicity']): ?><span class="caution"><?= e($herb['toxicity']) ?></span><?php endif ?>
    </div>
    <h1><?= e($name) ?></h1>
    <div class="reading"><?= e($herb['pinyin']) ?> · <i lang="la"><?= e($herb['latin']) ?></i></div>
    <dl>
      <?php foreach (['别名及检索词'=>implode('、',array_filter($herb['aliases'],static function($v){return !preg_match('/^[a-z]+$/',$v);})),
          '性味'=>$herb['taste'].'，'.$herb['temperature'],'归经'=>$herb['meridians'],'基原与部位'=>$herb['origin'],'功效'=>str_replace('；','，',$herb['actions'])] as $label=>$value): if (!$value) continue; ?>
        <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
      <?php endforeach ?>
    </dl>
    <?php verse_card($herb,true); entry_actions($herb); ?>
  </div>
</article>
<div class="panels">
  <?php
    panel('主治与应用',$herb['indications']);
    panel('炮制与饮片',$herb['processing']);
    panel('教材用量参考',$herb['dosage'],'本栏是教材学习笔记。剂量随炮制品、剂型、用途及人群而异，不适用于自行处方。请按现行标准和药师指导核实。');
    panel('注意事项',$herb['cautions'],'实际配伍禁忌、特殊人群和用药风险须由专业人员评估。','warning');
    panel('配伍与辨析',$herb['pairs']);
  ?>
  <article class="panel">
    <div class="name-line"><h2>关联方剂</h2><?= info_button('只列本站已收录且组成中有该味药的方剂。炮制品与别名对应原药材，保留方中原名。','关联规则') ?></div>
    <?php if (!$herb['formula_slugs']): ?>
      <span class="muted">暂无收录</span>
    <?php else: ?>
      <div class="links">
      <?php foreach ($herb['formula_slugs'] as $id): ?>
        <a class="chip" href="<?= e(formula_url($id)) ?>"><?= e($formulas[$id]['name']) ?><?= icon('chevron_right') ?></a>
      <?php endforeach ?>
      </div>
    <?php endif ?>
  </article>
  <article class="panel">
    <div class="name-line"><h2>现代药理与文献</h2><?= info_button('研究主题包含成分、体外及动物研究。按基原检索的文献可能涉及其他部位或制剂，不能据此认定该饮片对人体有相同疗效。','研究证据说明') ?></div>
    <?php if ($herb['pharmacology']): ?><p><?= e($herb['pharmacology']) ?></p><?php endif ?>
    <?php if ($herb['paper']): $paper=$herb['paper']; ?>
      <a class="citation" href="<?= e('https://pubmed.ncbi.nlm.nih.gov/'.$paper['pmid'].'/') ?>" target="_blank" rel="noopener noreferrer"><?= e($paper['title']) ?> <?= e('PMID '.$paper['pmid']) ?> <?= icon('open_in_new') ?></a>
    <?php endif ?>
    <?php reference_link('https://pubmed.ncbi.nlm.nih.gov/?term='.rawurlencode('"'.$herb['latin'].'" pharmacology'),'PubMed 基原检索') ?>
  </article>
  <article class="panel">
    <div class="name-line"><h2>资料核对</h2><?= info_button('页码指 PDF 文件页序。各版教材与药典收载范围、剂量可能不同。本页为学习整理，用药以现行标准为准。','参考资料版本') ?></div>
    <div class="links">
      <?php if ($herb['notesPage']) reference_link('https://jjzx.zcmu.edu.cn/__local/9/CD/72/AB29963E6A1EF586DAAF27F8E9E_8CC4BE6E_182936.pdf?e=.pdf#page='.$herb['notesPage'],'中药应知应会手册 · '.$herb['notesPage'].' 页'); ?>
      <?php if ($herb['medPage']) reference_link('https://www.ynxzy.com/temp/1686884123423.pdf#page='.$herb['medPage'],'2020 年版药典 · '.$herb['medPage'].' 页'); ?>
      <?php reference_link('https://commons.wikimedia.org/w/index.php?title=Special:MediaSearch&type=image&search='.rawurlencode($herb['latin']),'更多基原图片') ?>
    </div>
  </article>
</div>
<?php
    $others=array_values(array_filter($herbs,static function($h) use ($herb){return $h['category']===$herb['category'] && $h['slug']!==$herb['slug'];}));
    if ($others): ?>
<section class="related">
  <div class="section-title"><h2>同类药材</h2><?= info_button('与当前药材同属'.$herb['category'].'类，可对照学习。','同类药材说明') ?></div>
  <div class="herb-grid"><?php foreach (array_slice($others,0,4) as $o) herb_card($o); ?></div>
</section>
<?php endif; elseif ($formula): ?>
<nav class="crumbs"><a class="text-btn" href="./index.php?view=formulas"><?= icon('arrow_back') ?>方剂库</a></nav>
<div class="formula-head">
  <div class="identity">
    <div class="tokens"><span class="tag"><?= e($formula['category']) ?></span><?= e($formula['source']) ?></div>
    <h1><?= e($formula['name']) ?></h1>
    <div class="reading"><?= e($formula['pinyin']) ?></div>
    <?php entry_actions() ?>
  </div>
  <?php verse_card($formula,true) ?>
</div>
<section class="ingredients">
  <div class="section-title"><h2>方剂组成</h2><span><?= count($formula['components']) ?> 味</span>
    <?= info_button('按本页方剂版本排列。药材页以通用名收录，原方的制法与药名保留在这里。','方剂组成说明') ?>
  </div>
  <div class="ingredients-grid">
    <?php foreach ($formula['components'] as $c): $o=$herbs[$c['slug']]; ?>
      <article class="card constituent">
        <?php photo_button($o,0,'ingredient') ?>
        <h3><a class="stretch" href="<?= e(herb_url($o['slug'])) ?>"><?= e($c['label']) ?></a></h3>
      </article>
    <?php endforeach ?>
  </div>
</section>
<div class="panels">
<?php foreach (['actions'=>'功效','indications'=>'主治证候','compatibility'=>'配伍信息','preparation'=>'剂型与制备','cautions'=>'注意事项'] as $key=>$label) panel($label,$formula[$key],'',$key==='cautions'?'warning':''); ?>
  <article class="panel">
    <div class="name-line"><h2>相关方剂</h2><?= info_button('已收录的方剂可点击。其他方名作为对照检索词。','相关方剂说明') ?></div>
    <div class="links">
    <?php $byName=array_column($formulas,'slug','name');
    foreach (explode('；',$formula['related']) as $name): if (isset($byName[$name])): ?>
      <a class="chip" href="<?= e(formula_url($byName[$name])) ?>"><?= e($name) ?><?= icon('chevron_right') ?></a>
    <?php else: ?><span class="muted"><?= e($name) ?></span><?php endif; endforeach ?>
    </div>
  </article>
</div>
<?php endif ?>
