<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';
$herbs = require __DIR__ . '/data/herbs.php';
$formulas = require __DIR__ . '/data/formulas.php';
$categories = category_counts($herbs);
$query = normalize_search((string) ($_GET['q'] ?? ''));
$selectedCategory = trim((string) ($_GET['category'] ?? ''));
$selectedMeridian = trim((string) ($_GET['meridian'] ?? ''));
$selectedHerb = trim((string) ($_GET['herb'] ?? ''));
$selectedFormula = trim((string) ($_GET['formula'] ?? ''));
$showFormulaIndex = (string) ($_GET['view'] ?? '') === 'formulas';
$herb = $selectedHerb !== '' ? find_herb($herbs, $selectedHerb) : null;
$formula = $selectedFormula !== '' ? find_formula($formulas, $selectedFormula) : null;

if ($herb !== null) {
    $pageTitle = $herb['name'] . '｜中药学学习资料';
    $wikiUrl = $herb['wiki'] !== ''
        ? 'https://zh.wikipedia.org/wiki/' . rawurlencode($herb['wiki'])
        : 'https://zh.wikipedia.org/wiki/中药';
    $commonsUrl = 'https://commons.wikimedia.org/w/index.php?search=' . rawurlencode($herb['name']) . '&title=Special:MediaSearch&type=image';
    $herbPhotos = herb_photos_for($herb);
    $relatedHerbs = array_values(array_filter($herbs, static fn(array $item): bool => ($item['category'] ?? '') === ($herb['category'] ?? '') && ($item['slug'] ?? '') !== ($herb['slug'] ?? '')));
    $relatedHerbs = array_slice($relatedHerbs, 0, 4);
    $relatedFormulas = related_formulas((string) ($herb['formulas'] ?? ''), $formulas);
} elseif ($formula !== null) {
    $pageTitle = $formula['name'] . '｜方剂学习资料';
    $formulaHerbs = formula_herbs($formula, $herbs);
} elseif ($showFormulaIndex) {
    $pageTitle = '方剂库｜中药学学习资料';
} else {
    $pageTitle = '本草索引｜中药学学习资料';
    $filteredHerbs = array_values(array_filter($herbs, static function (array $item) use ($query, $selectedCategory, $selectedMeridian): bool {
        return ($selectedCategory === '' || ($item['category'] ?? '') === $selectedCategory)
            && ($selectedMeridian === '' || str_contains((string) ($item['meridians'] ?? ''), $selectedMeridian))
            && matches_herb($item, $query);
    }));
    $dayIndex = abs(crc32(date('Y-m-d'))) % max(1, count($herbs));
    $dailyHerb = $herbs[$dayIndex];
}
?><!doctype html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="面向中西医临床医学专业的中药学学习资料，涵盖性味归经、功效主治、用法用量、配伍与禁忌。">
  <title><?= e($pageTitle) ?></title>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body>
<noscript><div class="noscript-banner">当前浏览器未启用 JavaScript，搜索、分类链接和详情页仍可使用，收藏与随机小测验需要开启脚本。</div></noscript>
<div class="app-shell">
  <header class="topbar">
    <a class="brand" href="<?= e(page_url()) ?>" aria-label="返回本草索引首页">
      <span class="brand-mark">本</span>
      <span class="brand-copy"><small>TCM STUDY DESK</small><strong>本草索引</strong></span>
    </a>
    <div class="top-actions">
      <?php if ($herb !== null): ?><a class="ghost-btn" href="<?= e(page_url()) ?>">返回药材库</a><?php endif; ?>
      <a class="ghost-btn" href="<?= e(page_url(['view' => 'formulas'])) ?>">方剂库</a>
      <button class="icon-btn" type="button" data-open-quiz aria-label="打开随机小测验" title="随机小测验">✦</button>
    </div>
  </header>

<?php if ($herb !== null): ?>
  <main>
    <section class="detail-hero">
      <div class="detail-image">
        <img src="<?= e(herb_image_src($herb)) ?>" alt="<?= e($herb['name']) ?>药材图片" data-local-image="<?= $herbPhotos !== [] ? '1' : '0' ?>" data-wiki-name="<?= $herbPhotos === [] ? e($herb['wiki'] ?: $herb['name']) : '' ?>">
      </div>
      <div class="detail-copy">
        <a class="back-link" href="<?= e(page_url()) ?>">← 返回全部药材</a>
        <div class="tag-row" style="margin-top:20px"><span class="badge"><?= e($herb['category']) ?></span><span class="tag"><?= e($herb['temperature']) ?></span></div>
        <h1><?= e($herb['name']) ?></h1>
        <div class="pinyin"><?= e($herb['pinyin']) ?> · <?= e($herb['latin']) ?></div>
        <p class="detail-intro"><?= e(first_sentence($herb['actions'])) ?>。学习时可先抓住“<?= e($herb['mnemonic']) ?>”这一句总纲。</p>
        <div class="tag-row">
          <span class="tag">性味：<?= e($herb['taste']) ?></span>
          <span class="tag">归经：<?= e($herb['meridians']) ?></span>
        </div>
        <div class="detail-actions">
          <button class="primary-btn" type="button" data-favorite-toggle="<?= e($herb['slug']) ?>">♡ 收藏药材</button>
          <button class="ghost-btn" type="button" data-copy-link>复制本页链接</button>
          <button class="ghost-btn" type="button" data-print-page>打印资料</button>
        </div>
      </div>
    </section>

    <?php if ($herbPhotos !== []): ?>
      <section class="photo-gallery" aria-label="<?= e($herb['name']) ?>图片图谱">
        <div class="section-head"><div><h2>图片图谱</h2><p>本地保存的饮片、原植物和药材照片，可离线查看</p></div><span class="tag"><?= count($herbPhotos) ?> 张图片</span></div>
        <div class="photo-grid">
          <?php foreach ($herbPhotos as $photo): ?>
            <figure class="photo-card">
              <button type="button" class="photo-button" data-gallery-image="<?= e(photo_src($photo)) ?>" data-gallery-caption="<?= e($photo['source_title'] ?? $herb['name']) ?>" data-gallery-credit="<?= e(($photo['author'] ?? '') . ' · ' . ($photo['license'] ?? '')) ?>" data-gallery-source="<?= e($photo['source_url'] ?? '') ?>">
                <img loading="lazy" src="<?= e(photo_src($photo)) ?>" alt="<?= e($herb['name'] . ' ' . ($photo['role'] ?? '图片')) ?>">
              </button>
              <figcaption><span class="badge"><?= e($photo['role'] ?? '图片') ?></span><small><?= e($photo['source_title'] ?? '') ?></small><a href="<?= e($photo['source_url'] ?? '') ?>" target="_blank" rel="noopener">来源 ↗</a></figcaption>
            </figure>
          <?php endforeach; ?>
        </div>
        <p class="photo-license-note">图片已按来源页保留作者和许可信息。使用或再发布时请打开“来源”链接核对当前许可与署名要求。</p>
      </section>
    <?php endif; ?>

    <section class="content-grid" aria-label="<?= e($herb['name']) ?>详细资料">
      <article class="info-panel"><h2>功效要点</h2><p><?= e($herb['actions']) ?>。</p></article>
      <article class="info-panel"><h2>主治与应用</h2><p><?= e($herb['indications']) ?>。</p></article>
      <article class="info-panel"><h2>用法用量</h2><p><?= e($herb['dosage']) ?>。</p></article>
      <article class="info-panel"><h2>配伍思路</h2><p><?= e($herb['pairs']) ?>。</p></article>
      <article class="info-panel"><h2>方剂关联</h2><p><?= e($herb['formulas']) ?>。</p><?php if ($relatedFormulas !== []): ?><div class="formula-links"><?php foreach ($relatedFormulas as $relatedFormula): ?><a class="tag" href="<?= e(formula_url($relatedFormula['slug'])) ?>"><?= e($relatedFormula['name']) ?> ↗</a><?php endforeach; ?></div><?php endif; ?></article>
      <article class="info-panel"><h2>炮制与饮片</h2><p><?= e($herb['processing']) ?></p></article>
      <article class="info-panel full"><h2>药材来源与基原</h2><p><?= e($herb['origin']) ?></p></article>
      <article class="info-panel full"><h2>现代药理摘要</h2><p><?= e($herb['pharmacology']) ?> 现代研究信息用于建立知识框架，不能替代药品说明书、药典或临床判断。</p></article>
      <article class="info-panel full"><h2>注意事项</h2><p><?= e($herb['cautions']) ?>。</p></article>
      <article class="info-panel full"><h2>记忆提要</h2><p class="mnemonic">“<?= e($herb['mnemonic']) ?>”</p></article>
    </section>
    <div class="reference-box">资料定位为中药学复习摘要，便于建立知识框架。剂量、炮制、配伍和禁忌仍需结合教材、药典与临床辨证，不能替代医生处方。<br>
      <a href="<?= e($wikiUrl) ?>" target="_blank" rel="noopener">在中文维基百科查看 <?= e($herb['name']) ?> 的延伸条目 ↗</a> · <a href="<?= e($commonsUrl) ?>" target="_blank" rel="noopener">在 Wikimedia Commons 查找实物图片 ↗</a>
    </div>
    <?php if ($relatedHerbs !== []): ?>
      <section aria-label="同类药材推荐">
        <div class="section-head"><div><h2>同类药材</h2><p>继续比较“<?= e($herb['category']) ?>”类常用药</p></div><span class="tag">横向辨析</span></div>
        <div class="herb-grid related-grid">
          <?php foreach ($relatedHerbs as $item): ?>
            <article class="herb-card">
              <div class="card-image"><a href="<?= e(herb_url($item['slug'])) ?>" tabindex="-1"><img loading="lazy" src="<?= e(herb_image_src($item)) ?>" alt="<?= e($item['name']) ?>药材图片" data-local-image="<?= herb_has_photos($item) ? '1' : '0' ?>" data-wiki-name="<?= herb_has_photos($item) ? '' : e($item['wiki'] ?: $item['name']) ?>"></a></div>
              <div class="card-body"><div class="card-meta"><span class="badge"><?= e($item['category']) ?></span><span><?= e($item['temperature']) ?></span></div><div class="card-title"><h3><?= e($item['name']) ?></h3><span><?= e($item['pinyin']) ?></span></div><p class="card-summary"><?= e($item['actions']) ?></p><a class="card-link" href="<?= e(herb_url($item['slug'])) ?>">查看详情 →</a></div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  </main>
<?php elseif ($formula !== null): ?>
  <main>
    <section class="formula-hero">
      <a class="back-link" href="<?= e(page_url(['view' => 'formulas'])) ?>">← 返回方剂库</a>
      <div class="formula-kicker"><span class="badge"><?= e($formula['category']) ?></span><span class="tag">方剂学习卡</span></div>
      <h1><?= e($formula['name']) ?></h1>
      <div class="pinyin"><?= e($formula['pinyin']) ?> · 出自 <?= e($formula['source']) ?></div>
      <p class="detail-intro">方剂学习重点是组成结构、主治证候和配伍逻辑。以下内容用于建立方剂学复习框架。</p>
      <div class="detail-actions"><button class="primary-btn" type="button" data-copy-link>复制本页链接</button><button class="ghost-btn" type="button" data-print-page>打印方剂</button></div>
    </section>
    <section class="content-grid" aria-label="<?= e($formula['name']) ?>详细资料">
      <article class="info-panel full"><h2>方剂组成</h2><p class="formula-ingredients"><?= e($formula['ingredients']) ?></p><?php if ($formulaHerbs !== []): ?><div class="ingredient-herb-strip"><?php foreach ($formulaHerbs as $ingredientHerb): ?><a class="ingredient-herb" href="<?= e(herb_url($ingredientHerb['slug'])) ?>"><img src="<?= e(herb_image_src($ingredientHerb)) ?>" alt="<?= e($ingredientHerb['name']) ?>药材图片"><span><?= e($ingredientHerb['name']) ?></span></a><?php endforeach; ?></div><?php endif; ?></article>
      <article class="info-panel"><h2>主治证候</h2><p><?= e($formula['indications']) ?></p></article>
      <article class="info-panel"><h2>功效</h2><p><?= e($formula['actions']) ?></p></article>
      <article class="info-panel full"><h2>配伍信息</h2><p><?= e($formula['compatibility']) ?></p></article>
      <article class="info-panel"><h2>煎服与制备</h2><p><?= e($formula['preparation']) ?></p></article>
      <article class="info-panel"><h2>注意事项</h2><p><?= e($formula['cautions']) ?></p></article>
      <article class="info-panel full"><h2>相关方剂</h2><p><?= e($formula['related']) ?></p></article>
    </section>
    <div class="reference-box">方剂组成与主治内容用于学习整理，不能替代处方。实际用药需要由执业医师根据证候、体质、合并用药和检验结果辨证决定。</div>
  </main>
<?php elseif ($showFormulaIndex): ?>
  <main>
    <section class="formula-library-hero">
      <div class="eyebrow">FORMULA LIBRARY</div>
      <h1>方剂库</h1>
      <p>把药材之间的组合关系，放回主治证候和配伍逻辑中理解。</p>
    </section>
    <div class="section-head"><div><h2>常用方剂</h2><p>点击卡片查看组成、主治和配伍信息</p></div><span class="tag">共 <?= count($formulas) ?> 首</span></div>
    <section class="formula-grid" aria-label="方剂列表">
      <?php foreach ($formulas as $item): ?>
        <a class="formula-card" href="<?= e(formula_url($item['slug'])) ?>">
          <div class="formula-card-top"><span class="badge"><?= e($item['category']) ?></span><span>↗</span></div>
          <h3><?= e($item['name']) ?></h3><p class="pinyin"><?= e($item['pinyin']) ?></p>
          <p><?= e(first_sentence($item['indications'])) ?></p>
          <small><?= e($item['source']) ?></small>
        </a>
      <?php endforeach; ?>
    </section>
  </main>
<?php else: ?>
  <main>
    <section class="hero">
      <div class="hero-main">
        <div class="eyebrow">CLASSICAL MATERIA MEDICA</div>
        <h1>把每一味中药，<br>学成一张清晰的地图。</h1>
        <p>为中西医临床医学专业整理的中药学资料库，按照功效分类组织药材，集中查看性味归经、功效主治、用量、配伍和注意事项。</p>
        <div class="hero-stats" aria-label="资料库统计"><span><strong><?= count($herbs) ?></strong><small>味核心药材</small></span><span><strong><?= count($categories) ?></strong><small>个功效分类</small></span><span><strong>100%</strong><small>相对路径</small></span></div>
      </div>
      <div class="hero-side">
        <div class="daily-label"><span>今日药材 · <?= e(date('Y.m.d')) ?></span><span>随机推荐</span></div>
        <a class="daily-herb" href="<?= e(herb_url($dailyHerb['slug'])) ?>">
          <span class="mini-illustration"><img src="<?= e(herb_image_src($dailyHerb)) ?>" alt="<?= e($dailyHerb['name']) ?>药材图片" data-local-image="<?= herb_has_photos($dailyHerb) ? '1' : '0' ?>"></span>
          <span><h2><?= e($dailyHerb['name']) ?></h2><p><?= e($dailyHerb['pinyin']) ?> · <?= e($dailyHerb['category']) ?></p></span>
        </a>
        <div class="daily-tip">“<?= e($dailyHerb['mnemonic']) ?>”</div>
      </div>
    </section>

    <section class="search-row" aria-label="药材搜索">
      <form class="search-box" action="<?= e(page_url()) ?>" method="get">
        <span aria-hidden="true">⌕</span>
        <label class="sr-only" for="herb-search">搜索药材名称、拼音或功效</label>
        <input id="herb-search" name="q" value="<?= e($query) ?>" type="search" placeholder="搜索药材、拼音、功效或主治…" autocomplete="off">
        <?php if ($selectedCategory !== ''): ?><input type="hidden" name="category" value="<?= e($selectedCategory) ?>"><?php endif; ?>
        <?php if ($selectedMeridian !== ''): ?><input type="hidden" name="meridian" value="<?= e($selectedMeridian) ?>"><?php endif; ?>
      </form>
      <div class="result-count"><strong data-result-count><?= count($filteredHerbs) ?></strong> / <?= count($herbs) ?> 味药材</div>
    </section>
    <nav class="filter-bar" aria-label="功效分类">
      <a class="filter-chip <?= $selectedCategory === '' ? 'active' : '' ?>" href="<?= e(page_url($query !== '' ? ['q' => $query] : [])) ?>">全部 · <?= count($herbs) ?></a>
      <?php foreach ($categories as $category => $count): ?>
        <a class="filter-chip <?= $selectedCategory === $category ? 'active' : '' ?>" href="<?= e(page_url(array_filter(['category' => $category, 'q' => $query]))) ?>"><?= e($category) ?> · <?= $count ?></a>
      <?php endforeach; ?>
    </nav>
    <?php $meridians = ['肺', '心', '肝', '脾', '肾', '胃', '大肠', '小肠', '膀胱', '胆']; ?>
    <nav class="filter-bar" aria-label="归经筛选">
      <span class="filter-chip" style="cursor:default;background:transparent">按归经</span>
      <a class="filter-chip <?= $selectedMeridian === '' ? 'active' : '' ?>" href="<?= e(page_url(array_filter(['category' => $selectedCategory, 'q' => $query]))) ?>">全部</a>
      <?php foreach ($meridians as $meridian): ?>
        <a class="filter-chip <?= $selectedMeridian === $meridian ? 'active' : '' ?>" href="<?= e(page_url(array_filter(['meridian' => $meridian, 'category' => $selectedCategory, 'q' => $query]))) ?>"><?= e($meridian) ?>经</a>
      <?php endforeach; ?>
    </nav>

    <div class="section-head"><div><h2>药材总览</h2><p>点击任意卡片查看完整学习资料</p></div><div class="section-tools"><label class="sr-only" for="sort-select">药材排序</label><select id="sort-select" class="sort-select" data-sort-select><option value="default">按药名排序</option><option value="pinyin">按拼音排序</option><option value="category">按功效分类</option></select><span class="tag">临床常用首批库 · <?= count($categories) ?> 类</span></div></div>
    <section class="herb-grid" data-herb-grid>
      <?php foreach ($filteredHerbs as $item): ?>
        <article class="herb-card" data-herb-card data-search="<?= e(implode(' ', [$item['name'], $item['pinyin'], $item['latin'], $item['category'], $item['actions'], $item['indications']])) ?>" data-category="<?= e($item['category']) ?>" data-name="<?= e($item['name']) ?>" data-pinyin="<?= e($item['pinyin']) ?>">
          <div class="card-image">
            <a href="<?= e(herb_url($item['slug'])) ?>" tabindex="-1"><img loading="lazy" src="<?= e(herb_image_src($item)) ?>" alt="<?= e($item['name']) ?>药材图片" data-local-image="<?= herb_has_photos($item) ? '1' : '0' ?>" data-wiki-name="<?= herb_has_photos($item) ? '' : e($item['wiki'] ?: $item['name']) ?>"></a>
            <button class="card-favorite" type="button" data-favorite-toggle="<?= e($item['slug']) ?>" aria-label="收藏<?= e($item['name']) ?>">♡</button>
          </div>
          <div class="card-body">
            <div class="card-meta"><span class="badge"><?= e($item['category']) ?></span><span><?= e($item['temperature']) ?></span></div>
            <div class="card-title"><h3><?= e($item['name']) ?></h3><span><?= e($item['pinyin']) ?></span></div>
            <p class="card-summary"><?= e($item['actions']) ?></p>
            <a class="card-link" href="<?= e(herb_url($item['slug'])) ?>">查看详情 →</a>
          </div>
        </article>
      <?php endforeach; ?>
      <div class="empty-state" data-empty-state><strong>没有找到匹配药材</strong>试试中文名、拼音或功效关键词。</div>
    </section>

    <section class="reference-box" id="about"><strong>资料说明</strong><br>本项目收录常用中药学习摘要，字段覆盖性味、归经、功效、主治、用法用量、配伍和注意事项。图片优先在联网时尝试从中文维基百科获取缩略图，未联网时使用项目内置的本草插画，因此拖到另一台 Windows PHP + Nginx 服务器也能正常显示。<br><br>
      延伸阅读：<a href="https://commons.wikimedia.org/wiki/Category:Plants_used_in_traditional_Chinese_medicine" target="_blank" rel="noopener">Wikimedia Commons 中药植物分类</a> · <a href="https://zh.wikipedia.org/wiki/中药" target="_blank" rel="noopener">中文维基百科“中药”</a>
    </section>
    <section class="resource-section" aria-label="公开资料入口">
      <div class="section-head"><div><h2>公开资料入口</h2><p>用于查图片、来源、药性和延伸文献</p></div><span class="tag">外部参考</span></div>
      <div class="resource-grid">
        <a class="resource-card" href="https://herbaltcm.sn.polyu.edu.hk/sc" target="_blank" rel="noopener"><span class="resource-icon">图</span><span><strong>香港理工大学中药资料库</strong><small>常用中药图片、来源、性能、功用主治与安全性</small></span><b>↗</b></a>
        <a class="resource-card" href="https://cintmed.cintcm.com/cintmed/html/zcy.jsp" target="_blank" rel="noopener"><span class="resource-icon">典</span><span><strong>中医药综合数据库</strong><small>药性、归经、功效、炮制、鉴别和相关文献索引</small></span><b>↗</b></a>
        <a class="resource-card" href="https://commons.wikimedia.org/wiki/Category:Chinese_herbal_medicines" target="_blank" rel="noopener"><span class="resource-icon">像</span><span><strong>Wikimedia Commons 中药分类</strong><small>可继续查找公开授权或带署名要求的植物图片</small></span><b>↗</b></a>
      </div>
    </section>
  </main>
<?php endif; ?>

  <footer class="footer"><span>本草索引 · 中药学学习资料</span><span>学习用途，临床用药请遵医嘱</span></footer>
</div>

<div class="modal" data-quiz-modal aria-hidden="true">
  <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="quiz-title">
    <div class="modal-top"><div><div class="eyebrow">QUICK REVIEW</div><h2 id="quiz-title">随机辨药小测验</h2></div><button class="icon-btn" type="button" data-close-quiz aria-label="关闭小测验">×</button></div>
    <div data-quiz-content></div>
  </div>
</div>
<div class="photo-modal" data-photo-modal aria-hidden="true">
  <div class="photo-modal-card" role="dialog" aria-modal="true" aria-labelledby="photo-modal-title">
    <div class="modal-top"><div><div class="eyebrow">IMAGE SOURCE</div><h2 id="photo-modal-title">药材图片</h2></div><button class="icon-btn" type="button" data-close-photo aria-label="关闭图片">×</button></div>
    <img class="photo-preview" data-photo-preview alt="放大药材图片">
    <p class="photo-preview-caption" data-photo-caption></p>
    <a class="photo-preview-credit" data-photo-source target="_blank" rel="noopener">查看来源与授权 ↗</a>
  </div>
</div>
<div class="toast" data-toast role="status" aria-live="polite"></div>
<script id="herb-data" type="application/json"><?= json_encode(array_map(static fn(array $item): array => [
    'name' => $item['name'], 'category' => $item['category'], 'temperature' => $item['temperature'],
    'actions' => $item['actions'], 'mnemonic' => $item['mnemonic'], 'slug' => $item['slug'],
], $herbs), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
