<?php
declare(strict_types=1);

function photo_button(array $row, int $index = 0, string $style = '', bool $eager = false): void
{
    $album=herb_photos_for($row);
    $p=$album[$index];
    $src=photo_src($p);
    $compact=$index===0 && in_array($style,['tile','ingredient','cover'],true);
    $thumb=$compact ? asset('images/thumbs/'.$p['file'].'.webp') : $src;
    $name=$row['name'];
    $caption=$p['role'];
    if ($row['slug']==='dilong' || $row['slug']==='shenqu') $caption=$p['source_title'];
    $label=$name.' · '.$caption;
    $special=in_array($p['role'],['古籍图','图谱','对照图','标本'],true);
    ?>
    <a class="photo <?= e($style) ?> <?= $special?'uncropped':'' ?>" href="<?= e($src) ?>" data-preview="<?= e($row['slug']) ?>" data-index="<?= $index ?>" aria-label="放大<?= e($label) ?>" data-album="<?= e(json_encode($album, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>">
      <img src="<?= e($thumb) ?>" alt="<?= e($label) ?>" decoding="<?= $eager?'auto':'async' ?>" loading="<?= $eager?'eager':'lazy' ?>">
      <?php if ($style==='cover'): ?>
      <span class="photo-label"><?= e($p['role']) ?></span>
      <?php if (count($album)>1): ?><span class="photo-count"><?= icon('photo_library') ?><?= count($album) ?></span><?php endif ?>
      <?php elseif ($style==='tile'): ?>
      <span class="tile-name"><?= e($row['name']) ?></span>
      <?php elseif ($style==='main-photo'): ?>
      <span class="photo-label"><?= e($caption) ?></span><span class="photo-count"><?= icon('zoom_in') ?></span>
      <?php endif ?>
    </a>
    <?php
}

function bookmark_button(array $row,bool $full=false): void
{
    ?>
    <button type="button" data-favorite-toggle="<?= e($row['slug']) ?>" data-name="<?= e($row['name']) ?>" class="<?= $full?'chip':'circle' ?> save" aria-pressed="false" aria-label="收藏<?= e($row['name']) ?>">
      <?= icon('favorite') ?><?php if ($full): ?><span data-save-text>收藏</span><?php endif ?>
    </button>
    <?php
}

function herb_card(array $row,bool $eager=false): void
{
    ?>
    <article class="herb-card card" data-herb-card data-id="<?= e($row['slug']) ?>">
      <?php photo_button($row,0,'cover',$eager) ?>
      <?php bookmark_button($row) ?>
      <div class="body">
        <div class="name-line">
          <h3><a class="stretch" href="<?= e(herb_url($row['slug'])) ?>"><?= e($row['name']) ?></a></h3>
          <span class="pinyin" lang="zh-Latn"><?= e($row['pinyin']) ?></span>
        </div>
        <div class="tokens"><span class="tag"><?= e($row['category']) ?></span>
        <span class="flavour"><?= e($row['taste'].' · '.$row['temperature']) ?></span>
        <?php if ($row['toxicity']): ?><span class="caution"><?= e($row['toxicity']) ?></span><?php endif ?></div>
        <p class="summary"><?= e(str_replace('；','，',$row['actions'])) ?></p>
      </div>
    </article>
    <?php
}

function formula_card(array $entry,array $herbs,bool $eager=false): void
{
    ?>
    <article class="formula-card card">
      <div class="tokens"><span class="tag"><?= e($entry['category']) ?></span><span><?= e($entry['source']) ?></span></div>
      <h3><a class="stretch" href="<?= e(formula_url($entry['slug'])) ?>"><?= e($entry['name']) ?></a></h3>
      <p class="summary"><?= e($entry['actions']) ?></p>
      <div class="component-row"><?php foreach (array_slice($entry['components'],0,4) as $component): ?>
        <?php photo_button($herbs[$component['slug']],0,'ingredient',$eager) ?>
      <?php endforeach ?><span><?= count($entry['components']) ?> 味</span></div>
    </article>
    <?php
}

function today_cards(array $herbs,array $formulas,string $draw): void
{
    $pair=daily_pair($herbs,$formulas,$draw);
    [$h,$f]=$pair;
    $next=page_url(['draw'=>adjacent_draw($herbs,$formulas,$pair)]);
    ?>
    <section id="today" aria-labelledby="today-title">
      <div class="section-title">
        <h2 id="today-title">今日内容</h2><?= info_button('每天按北京时间展示一首方及其中一味药。点击换一组时，从全库分别随机抽取药材和方剂。','今日内容说明') ?>
        <a class="shuffle text-btn" href="<?= e($next) ?>" data-draw><?= icon('refresh') ?>换一组</a>
      </div>
      <div class="duo" aria-live="polite">
        <article class="card feature herb-feature" data-id="<?= e($h['slug']) ?>">
          <?php photo_button($h,0,'cover',true) ?>
          <div class="feature-body">
            <div class="tokens"><span class="label"><?= icon('spa') ?>药材</span><span><?= e($h['category'].' · '.$h['temperature']) ?></span></div>
            <h3><a class="stretch" href="<?= e(herb_url($h['slug'])) ?>"><?= e($h['name']) ?></a><span class="pinyin"><?= e($h['pinyin']) ?></span></h3>
            <p class="summary"><?= e(str_replace('；','，',$h['actions'])) ?></p>
            <div class="feature-verse"><?= e($h['verse']) ?></div>
          </div>
        </article>
        <article class="card feature formula-feature" data-id="<?= e($f['slug']) ?>">
          <div class="mosaic qty-<?= min(4,count($f['components'])) ?>"><?php foreach (array_slice($f['components'],0,4) as $c): ?>
            <?php photo_button($herbs[$c['slug']],0,'tile',true) ?>
          <?php endforeach ?></div>
          <div class="feature-body">
            <div class="tokens"><span class="label"><?= icon('menu_book') ?>方剂</span><span><?= e($f['category']) ?> · <?= count($f['components']) ?> 味</span></div>
            <h3><a class="stretch" href="<?= e(formula_url($f['slug'])) ?>"><?= e($f['name']) ?></a></h3>
            <p class="summary"><?= e($f['actions']) ?></p>
            <div class="feature-verse"><?= e($f['compatibility']) ?></div>
          </div>
        </article>
      </div>
    </section>
    <?php
}

function verse_card(array $row, bool $full=false): void
{
    $form=isset($row['ingredients']);
    $name=$row['name'];
    ?>
    <article class="rhyme <?= $full?'full-verse':'' ?>">
      <div class="name-line">
        <?php if ($full): ?>
          <h2><?= $form?'方剂歌诀':'药性歌诀' ?></h2>
        <?php else: ?>
          <h3><a href="<?= e(entry_url($row)) ?>"><?= e($name) ?><?= icon('chevron_right') ?></a></h3><span class="tag"><?= e($row['category']) ?></span>
        <?php endif ?>
        <?= info_button(($form?'方歌按本页的组成版本编写，部分药名用简称，完整名称见方剂组成。':'药诀提炼关键功效，省略的用法、禁忌和配伍请对照药材页。').'本站原创助记，非古籍原文。','歌诀说明') ?>
        <button type="button" class="circle copy-verse" data-copy="<?= e($name.' · '.$row['verse']) ?>" aria-label="复制<?= e($name) ?>歌诀"><?= icon('content_copy') ?></button>
      </div>
      <p class="lines"><?php foreach (explode('。',rtrim($row['verse'],'。')) as $line): ?><span><?= e($line) ?>。</span><?php endforeach ?></p>
    </article>
    <?php
}

function reference_link(string $url,string $name): void
{
    ?><a class="text-btn" href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= e($name) ?><?= icon('open_in_new') ?></a><?php
}

function panel(string $label,string $content,string $note='',string $class=''): void
{
    if ($content==='') return;
    ?><article class="panel <?= e($class) ?>"><div class="name-line"><h2><?= e($label) ?></h2><?= $note!==''?info_button($note,$label.'说明'):'' ?></div><p><?= e(str_replace('；','，',$content)) ?></p></article><?php
}

function entry_actions(?array $herb=null): void
{
    ?><div class="actions">
      <?php if ($herb) bookmark_button($herb,true) ?>
      <button class="chip" type="button" data-copy-link><?= icon('content_copy') ?>复制链接</button>
      <button class="chip" type="button" data-print><?= icon('print') ?>打印</button>
    </div><?php
}
