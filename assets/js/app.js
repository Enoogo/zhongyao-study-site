(() => {
  'use strict';

  const storageKey = 'herbFavorites';
  const readFavorites = () => {
    try { return new Set(JSON.parse(localStorage.getItem(storageKey) || '[]')); } catch (error) { return new Set(); }
  };
  const saveFavorites = (set) => {
    try { localStorage.setItem(storageKey, JSON.stringify([...set])); } catch (error) { showToast('浏览器未允许本地收藏存储'); }
  };
  const favorites = readFavorites();
  const toast = document.querySelector('[data-toast]');
  let toastTimer;

  const showToast = (message) => {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('show'), 2300);
  };

  const paintFavorites = () => {
    document.querySelectorAll('[data-favorite-toggle]').forEach((button) => {
      const isFavorite = favorites.has(button.dataset.favoriteToggle);
      button.classList.toggle('is-favorite', isFavorite);
      if (button.classList.contains('card-favorite')) {
        button.innerHTML = `<span class="material-symbols-outlined">${isFavorite ? 'favorite' : 'favorite_border'}</span><span class="sr-only">${isFavorite ? '已收藏' : '收藏药材'}</span>`;
      } else {
        button.innerHTML = `<span class="material-symbols-outlined">${isFavorite ? 'favorite' : 'favorite_border'}</span>${isFavorite ? '已收藏' : '收藏药材'}`;
      }
      button.setAttribute('aria-pressed', String(isFavorite));
    });
  };
  document.addEventListener('click', (event) => {
    const info = event.target.closest('[data-info-text]');
    if (info) {
      event.preventDefault();
      event.stopPropagation();
      const current = info.parentElement?.querySelector(':scope > .info-popover');
      document.querySelectorAll('.info-popover').forEach((item) => item.remove());
      document.querySelectorAll('[data-info-text]').forEach((item) => item.setAttribute('aria-expanded', 'false'));
      if (current) return;
      const popover = document.createElement('div');
      popover.className = 'info-popover';
      popover.setAttribute('role', 'status');
      popover.textContent = info.dataset.infoText || '';
      info.parentElement?.appendChild(popover);
      info.setAttribute('aria-expanded', 'true');
      return;
    }
    const button = event.target.closest('[data-favorite-toggle]');
    if (!button) return;
    const slug = button.dataset.favoriteToggle;
    if (favorites.has(slug)) { favorites.delete(slug); showToast('已从收藏中移除'); }
    else { favorites.add(slug); showToast('已加入收藏'); }
    saveFavorites(favorites);
    paintFavorites();
  });
  document.addEventListener('click', (event) => {
    if (event.target.closest('[data-info-text]') || event.target.closest('.info-popover')) return;
    document.querySelectorAll('.info-popover').forEach((item) => item.remove());
    document.querySelectorAll('[data-info-text]').forEach((item) => item.setAttribute('aria-expanded', 'false'));
  });
  paintFavorites();

  const searchInput = document.querySelector('#herb-search');
  const cards = [...document.querySelectorAll('[data-herb-card]')];
  const resultCount = document.querySelector('[data-result-count]');
  const emptyState = document.querySelector('[data-empty-state]');
  const sortSelect = document.querySelector('[data-sort-select]');
  const grid = document.querySelector('[data-herb-grid]');
  const sortCards = () => {
    if (!sortSelect || !grid || cards.length === 0) return;
    const mode = sortSelect.value;
    const sorted = [...cards].sort((a, b) => {
      const left = mode === 'category' ? a.dataset.category : mode === 'pinyin' ? a.dataset.pinyin : a.dataset.name;
      const right = mode === 'category' ? b.dataset.category : mode === 'pinyin' ? b.dataset.pinyin : b.dataset.name;
      return (left || '').localeCompare(right || '', 'zh-CN');
    });
    sorted.forEach((card) => grid.insertBefore(card, emptyState));
  };
  const filterCards = () => {
    if (!searchInput || cards.length === 0) return;
    const query = searchInput.value.trim().toLocaleLowerCase('zh-CN');
    let visible = 0;
    cards.forEach((card) => {
      const haystack = (card.dataset.search || '').toLocaleLowerCase('zh-CN');
      const match = !query || haystack.includes(query);
      card.hidden = !match;
      if (match) visible += 1;
    });
    if (resultCount) resultCount.textContent = visible;
    if (emptyState) emptyState.style.display = visible ? 'none' : 'block';
  };
  searchInput?.addEventListener('input', filterCards);
  sortSelect?.addEventListener('change', sortCards);
  sortCards();
  filterCards();

  const loadWikiImage = async (image) => {
    if (!image || image.dataset.wikiLoaded === '1') return;
    if (image.dataset.localImage === '1') return;
    if (image.dataset.externalImage !== '1') return;
    const title = image.dataset.wikiName;
    if (!title) return;
    image.dataset.wikiLoaded = '1';
    try {
      const endpoint = `https://zh.wikipedia.org/w/api.php?action=query&format=json&origin=*&prop=pageimages&piprop=thumbnail&pithumbsize=640&titles=${encodeURIComponent(title)}`;
      const response = await fetch(endpoint, { credentials: 'omit' });
      if (!response.ok) return;
      const payload = await response.json();
      const pages = payload?.query?.pages || {};
      const page = Object.values(pages)[0];
      const source = page?.thumbnail?.source;
      if (source) {
        image.src = source;
        image.dataset.realImage = '1';
      }
    } catch (error) {
      // Keep the bundled illustration when the server or browser is offline.
    }
  };
  const wikiImages = [...document.querySelectorAll('img[data-wiki-name]')];
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries, instance) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) { loadWikiImage(entry.target); instance.unobserve(entry.target); }
      });
    }, { rootMargin: '260px' });
    wikiImages.forEach((image) => observer.observe(image));
  } else { wikiImages.slice(0, 12).forEach(loadWikiImage); }

  const quizModal = document.querySelector('[data-quiz-modal]');
  const quizContent = document.querySelector('[data-quiz-content]');
  let quizItems = [];
  try { quizItems = JSON.parse(document.querySelector('#herb-data')?.textContent || '[]'); } catch (error) { quizItems = []; }
  const categories = [...new Set(quizItems.map((item) => item.category))];
  const shuffle = (list) => [...list].sort(() => Math.random() - .5);
  const renderQuiz = () => {
    if (!quizContent || quizItems.length === 0) return;
    const herb = quizItems[Math.floor(Math.random() * quizItems.length)];
    const options = shuffle([herb.category, ...shuffle(categories.filter((category) => category !== herb.category)).slice(0, 3)]);
    quizContent.innerHTML = `<p class="quiz-question">${herb.name}的主要分类是哪一项？</p><div class="quiz-options">${options.map((option) => `<button class="quiz-option" type="button" data-answer="${option === herb.category}" data-next-quiz>${option}</button>`).join('')}</div><p class="quiz-feedback" style="min-height:24px;margin:14px 0 0;color:#50645b"></p>`;
    quizContent.querySelectorAll('[data-next-quiz]').forEach((option) => option.addEventListener('click', () => {
      const correct = option.dataset.answer === 'true';
      quizContent.querySelectorAll('.quiz-option').forEach((item) => { item.disabled = true; if (item.dataset.answer === 'true') item.classList.add('correct'); });
      if (!correct) option.classList.add('wrong');
      quizContent.querySelector('.quiz-feedback').textContent = correct ? `回答正确。${herb.mnemonic}` : `再想一想。${herb.name}属于“${herb.category}”，${herb.actions}。`;
      setTimeout(renderQuiz, 1700);
    }));
  };
  const openQuiz = () => { if (!quizModal) return; renderQuiz(); quizModal.classList.add('is-open'); quizModal.setAttribute('aria-hidden', 'false'); };
  const closeQuiz = () => { if (!quizModal) return; quizModal.classList.remove('is-open'); quizModal.setAttribute('aria-hidden', 'true'); };
  document.querySelectorAll('[data-open-quiz]').forEach((button) => button.addEventListener('click', openQuiz));
  document.querySelectorAll('[data-close-quiz]').forEach((button) => button.addEventListener('click', closeQuiz));
  quizModal?.addEventListener('click', (event) => { if (event.target === quizModal) closeQuiz(); });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeQuiz();
    if (event.key === '/' && searchInput && document.activeElement !== searchInput && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
      event.preventDefault();
      searchInput.focus();
    }
  });

  document.querySelector('[data-copy-link]')?.addEventListener('click', async (event) => {
    try {
      await navigator.clipboard.writeText(window.location.href);
      event.currentTarget.innerHTML = '<span class="material-symbols-outlined">check</span>已复制链接';
      setTimeout(() => { event.currentTarget.innerHTML = '<span class="material-symbols-outlined">content_copy</span>复制链接'; }, 1800);
    } catch (error) { showToast('当前浏览器不允许复制，请手动复制地址栏'); }
  });
  document.querySelector('[data-print-page]')?.addEventListener('click', () => window.print());

  const photoModal = document.querySelector('[data-photo-modal]');
  const photoPreview = document.querySelector('[data-photo-preview]');
  const photoCaption = document.querySelector('[data-photo-caption]');
  const photoSource = document.querySelector('[data-photo-source]');
  const closePhoto = () => {
    if (!photoModal) return;
    photoModal.classList.remove('is-open');
    photoModal.setAttribute('aria-hidden', 'true');
  };
  document.querySelectorAll('[data-gallery-image]').forEach((button) => button.addEventListener('click', () => {
    if (!photoModal || !photoPreview) return;
    photoPreview.src = button.dataset.galleryImage || '';
    photoPreview.alt = button.dataset.galleryCaption || '放大药材图片';
    if (photoCaption) photoCaption.textContent = button.dataset.galleryCaption || '';
    if (photoSource) {
      photoSource.innerHTML = `${button.dataset.galleryCredit ? `查看来源与授权 · ${button.dataset.galleryCredit}` : '查看来源与授权'} <span class="material-symbols-outlined">open_in_new</span>`;
      photoSource.href = button.dataset.gallerySource || button.dataset.galleryImage || '#';
    }
    photoModal.classList.add('is-open');
    photoModal.setAttribute('aria-hidden', 'false');
  }));
  document.querySelector('[data-close-photo]')?.addEventListener('click', closePhoto);
  photoModal?.addEventListener('click', (event) => { if (event.target === photoModal) closePhoto(); });
})();
