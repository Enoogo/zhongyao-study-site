(() => {
  'use strict';
  const $ = (selector, node = document) => node.querySelector(selector);
  const $$ = (selector, node = document) => Array.from(node.querySelectorAll(selector));
  const pages = window.bencaoPages;
  const catalog = pages?.catalog || JSON.parse($('#catalog-data').textContent);
  const directory = new Map(catalog.map(item => [item.slug, item]));
  document.addEventListener('error',event => {
    const img = event.target;
    if (img instanceof HTMLImageElement && img.src.includes('/images/thumbs/')) {
      const file = img.closest('[data-preview]')?.href;
      img.src = file || img.src.replace('/images/thumbs/','/images/herbs/').replace(/\.webp$/,'');
    }
  },true);
  const make = (tag, text = '', css = '') => {
    const node = document.createElement(tag);
    node.textContent = text;
    node.className = css;
    return node;
  };
  const dialog = id => document.getElementById(id);
  const snack = $('.snack');
  let snackTimer;
  function notify(text) {
    clearTimeout(snackTimer);
    snack.textContent = text;
    snack.hidden = false;
    snackTimer = setTimeout(() => { snack.hidden = true; }, 2400);
  }
  async function copy(value) {
    try {
      await navigator.clipboard.writeText(value);
      notify('已复制');
    } catch {
      const area = make('textarea');
      area.value = value;
      area.readOnly = true;
      area.style.cssText = 'position:fixed;left:0;top:0;opacity:0';
      document.body.append(area);
      area.select();
      try {
        if (!document.execCommand('copy')) throw Error();
        notify('已复制');
      } catch {
        window.prompt('复制', value);
      } finally { area.remove(); }
    }
  }

  // Keep one disclosure open. It remains usable in browsers without JavaScript.
  function position(hint) {
    const note = $('.info-popover', hint);
    note.style.setProperty('--dx', '0px');
    hint.classList.remove('above');
    const rect = note.getBoundingClientRect();
    const boundary = hint.closest('dialog')?.getBoundingClientRect() || {left:0, right:innerWidth};
    const max = boundary.right - 15;
    note.style.maxWidth = (max - boundary.left - 15) + 'px';
    note.style.setProperty('--dx', Math.min(0, max - rect.right) + 'px');
    if (rect.bottom > innerHeight - 10 && rect.top > rect.height + 60) hint.classList.add('above');
  }
  document.addEventListener('toggle', event => {
    const hint = event.target;
    if (!hint.matches?.('.hint') || !hint.open) return;
    $$('.hint[open]').forEach(el => { if (el !== hint) el.open = false; });
    position(hint);
  }, true);
  window.addEventListener('resize', () => $$('.hint[open]').forEach(position));
  const key = 'herbFavorites';
  function loadFavorites() {
    try {
      const list = JSON.parse(localStorage.getItem(key) || '[]');
      if (Array.isArray(list)) return new Set(list.filter(k => directory.has(k)));
    } catch {}
    return new Set();
  }
  let favorites = loadFavorites();
  function paint() {
    $$('[data-favorite-toggle]').forEach(b => {
      const active = favorites.has(b.dataset.favoriteToggle);
      b.setAttribute('aria-pressed', String(active));
      b.setAttribute('aria-label', (active ? '取消收藏' : '收藏') + b.dataset.name);
      const label = $('[data-save-text]', b);
      if (label) label.textContent = active ? '已收藏' : '收藏';
    });
    $('[data-saved]').classList.toggle('active', favorites.size > 0);
  }
  function toggle(b) {
    const slug = b.dataset.favoriteToggle;
    if (favorites.has(slug)) favorites.delete(slug);
    else favorites.add(slug);
    paint();
    try {
      localStorage.setItem(key,JSON.stringify([...favorites]));
      notify(favorites.has(slug) ? '已加入收藏' : '已取消收藏');
    } catch { notify('收藏仅在本页有效'); }
  }
  function renderSaved() {
    const list = $('.saved-list');
    list.replaceChildren();
    if (!favorites.size) list.append(make('p','暂无收藏','empty'));
    for (const id of [...favorites].reverse()) {
      const h = directory.get(id);
      const link = make('a');
      link.href = pages ? './herb-' + encodeURIComponent(id) + '.html' : './index.php?herb=' + encodeURIComponent(id);
      const img = make('img');
      img.src = './assets/images/thumbs/' + h.photo + '.webp';
      img.alt = '';
      img.loading = 'lazy';
      link.append(img,make('strong',h.name),make('span',h.category,'tag'));
      list.append(link);
    }
  }
  paint();
  window.addEventListener('storage', e => {
    if (e.key === key || e.key === null) {
      favorites = loadFavorites();
      paint();
      if (dialog('saved').open) renderSaved();
    }
  });
  const box = dialog('lightbox');
  let photos = [], current = 0, subject = '';
  function display(step = 0) {
    current = (current + step + photos.length) % photos.length;
    const item = photos[current];
    $('#photo-title').textContent = subject + ' · ' + item.role;
    $('[data-position]').textContent = (current+1) + ' / ' + photos.length;
    let img = $('[data-display]');
    if (!img) {
      img = make('img');
      img.dataset.display = '';
      $('.stage',box).prepend(img);
    }
    img.src = './assets/images/herbs/' + encodeURIComponent(item.file);
    $('[data-original]').href = img.src;
    img.alt = subject + ' · ' + item.source_title;
    $('[data-credit]').textContent = [item.source_title, item.author, item.source_type].join(' · ');
    $('[data-source]').href = item.source_url;
    const link = $('[data-license]');
    link.textContent = item.license;
    link.href = item.license_url;
    $$('[data-step]').forEach(el => { el.hidden = photos.length === 1; });
  }
  function openPhoto(a) {
    photos = pages ? pages.photos[a.dataset.preview] : JSON.parse(a.dataset.album);
    current = Number(a.dataset.index);
    subject = directory.get(a.dataset.preview).name;
    display();
    box.showModal();
  }
  $$('dialog').forEach(d => {
    d.addEventListener('click',e => {
      if (e.target !== d) return;
      const r = d.getBoundingClientRect();
      if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) d.close();
    });
    d.addEventListener('close',() => {
      $$('.hint',d).forEach(h => { h.open = false; });
      if (d === box && !box.open) $('[data-display]')?.remove();
    });
  });
  const random = arr => arr[Math.floor(Math.random()*arr.length)];
  function quiz() {
    const item = random(catalog);
    const choices = new Set([item.category]);
    while (choices.size < 4) choices.add(random(catalog).category);
    const list = [...choices];
    for (let i = list.length - 1; i > 0; i--) {
      const j = Math.floor(Math.random()*(i+1));
      [list[i],list[j]] = [list[j],list[i]];
    }
    const root = $('#question');
    root.replaceChildren(make('h3',item.name + '属于哪一类药？'));
    list.forEach(cat => {
      const b = make('button',cat,'choice');
      b.onclick = () => {
        $$('.choice',root).forEach(answer => {
          answer.disabled = true;
          if (answer.textContent === item.category) answer.classList.add('right');
        });
        if (cat !== item.category) b.classList.add('wrong');
        const feedback = make('p',(cat === item.category?'正确':'答案为' + item.category) + ' · ' + item.verse);
        feedback.setAttribute('role','status');
        const again = make('button','下一题','filled');
        again.onclick = () => { quiz(); $('.choice',root).focus(); };
        root.append(feedback,again);
        again.focus();
      };
      root.append(b);
    });
  }

  const form = $('#filters');
  let controller, searchTimer, composing = false;
  function syncForm(url) {
    if (!form) return;
    for (const el of form.elements) {
      if (!el.name || el.type === 'hidden') continue;
      el.value = url.searchParams.get(el.name) || '';
      el.closest('.select-box')?.classList.toggle('selected',!!el.value);
    }
    $('[data-clear]').hidden = !form.elements.q.value;
  }
  function update(input, scroll) {
    const url = new URL(input,location.href);
    clearTimeout(searchTimer);
    if (pages) {
      pages.render(url);
      syncForm(url);
      paint();
      history.replaceState(null,'',url);
      if (scroll) $('#library').scrollIntoView({block:'start'});
      return;
    }
    controller?.abort();
    controller = new AbortController();
    const active = controller;
    $('#results').setAttribute('aria-busy','true');
    fetch(url, {signal:active.signal}).then(async r => {
      if (!r.ok) throw Error();
      const doc = new DOMParser().parseFromString(await r.text(),'text/html');
      if (active !== controller || active.signal.aborted) return;
      if (!$('#results',doc)) throw Error();
      $('#results').replaceWith($('#results',doc));
      syncForm(url);
      paint();
      history.replaceState(null,'',url);
      if (scroll) $('#library').scrollIntoView({block:'start'});
    }).catch(e => {
      if (e.name !== 'AbortError' && active===controller) location.assign(url);
    });
  }
  function submit(scroll) {
    const url = new URL(form.action);
    for (const [k,v] of new FormData(form)) if (v.trim()) url.searchParams.set(k,v.trim());
    update(url,scroll);
  }
  if (form) {
    const input = form.elements.q;
    if (pages) {
      const init = () => {
        const url = new URL(location.href);
        pages.render(url);
        syncForm(url);
        paint();
      };
      init();
      window.addEventListener('popstate',init);
      if ($('#today')) pages.today(false);
    }
    const schedule = () => {
      controller?.abort();
      clearTimeout(searchTimer);
      $('[data-clear]').hidden = !input.value;
      if (!composing) searchTimer = setTimeout(() => submit(false),180);
    };
    form.onsubmit = e => { e.preventDefault(); submit(false); };
    form.onchange = e => { if (e.target.tagName === 'SELECT') submit(false); };
    input.oncompositionstart = () => { composing = true; };
    input.oncompositionend = () => { composing = false; schedule(); };
    input.oninput = schedule;
    $('[data-clear]').onclick = () => { input.value = ''; input.focus(); submit(false); };
  }
  document.addEventListener('click',async event => {
    const el = event.target;
    $$('.hint[open]').forEach(h => { if (!h.contains(el)) h.open = false; });
    const hit = selector => el.closest(selector);
    const plain = !event.ctrlKey && !event.metaKey && !event.altKey && !event.shiftKey;
    if (hit('[data-dismiss]')) { hit('dialog').close(); return; }
    if (hit('[data-step]')) { display(Number(hit('[data-step]').dataset.step)); return; }
    if (hit('[data-preview]') && plain && typeof box.showModal === 'function') {
      event.preventDefault();
      openPhoto(hit('[data-preview]'));
    } else if (hit('[data-favorite-toggle]')) {
      toggle(hit('[data-favorite-toggle]'));
    } else if (hit('[data-copy-link]')) copy(location.href);
    else if (hit('[data-copy]')) copy(hit('[data-copy]').dataset.copy);
    else if (hit('[data-print]')) window.print();
    else if (hit('[data-saved]')) { renderSaved(); dialog('saved').showModal(); }
    else if (hit('[data-quiz]')) { quiz(); dialog('quiz').showModal(); }
    else if (hit('[data-page]') && form && plain) {
      event.preventDefault(); update(hit('[data-page]').href,true);
    } else if (hit('[data-draw]') && plain) {
      event.preventDefault();
      if (pages) { pages.today(true); return; }
      const a = hit('[data-draw]');
      if (a.ariaBusy === 'true') return;
      a.ariaBusy = 'true';
      try {
        const r = await fetch(a.href);
        const fragment = new DOMParser().parseFromString(await r.text(),'text/html');
        if (!r.ok || !$('#today',fragment)) throw Error();
        $('#today').replaceWith($('#today',fragment));
        $('[data-draw]').focus({preventScroll:true});
      } catch { location.assign(a.href); }
    }
  });
  document.addEventListener('keydown',e => {
    if (e.key==='Escape' && $('.hint[open]')) {
      const hint = $('.hint[open]');
      e.preventDefault();
      hint.open = false; $('summary',hint).focus(); return;
    }
    if (box.open) {
      if (e.key==='ArrowLeft') display(-1);
      if (e.key==='ArrowRight') display(1);
    }
    if ($('dialog[open]') || e.ctrlKey || e.metaKey || e.altKey || !form || e.target.matches('input,textarea,select,[contenteditable]')) return;
    if (e.key==='/') { e.preventDefault(); form.elements.q.focus(); }
  });
})();
