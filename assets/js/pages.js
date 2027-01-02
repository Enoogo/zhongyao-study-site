// Static-only adapter. All HTML fragments come from the PHP templates at build time.
// URL and input values are only used as data for matching and pagination.
(() => {
  'use strict';
  const {catalog,photos} = window.bencao_catalog;
  const lib = document.querySelector('#library');
  const rows = window.bencao_rows;
  if (!lib || !rows) { window.bencaoPages = {catalog,photos}; return; }
  const formula = !lib.querySelector('[name="meridian"]');
  const verses = !!lib.querySelector('.segmented');
  const items = formula ? rows.formulas : rows.herbs;
  const shortcuts = lib.querySelector('.shortcuts');
  const size = Number(lib.dataset.size);
  const flat = s => s.toLowerCase().replace(/[üǖǘǚǜ]/g,'v').normalize('NFD').replace(/[\s\p{M}’'_-]+/gu,'');
  const pageName = location.pathname.split('/').pop() || 'index.html';
  const node = (tag,cls,text='') => {
    const n=document.createElement(tag);
    n.className=cls;
    n.textContent=text;
    return n;
  };
  function link(url,text,label,icon) {
    const el=node('a','circle',text);
    el.href=url;
    el.dataset.page='';
    if (label) el.setAttribute('aria-label',label);
    if (icon) {
      const symbol=node('span','material-symbols-outlined',icon);
      symbol.setAttribute('aria-hidden','true');
      el.prepend(symbol);
    }
    return el;
  }
  function pagination(url,page,pages) {
    const nav=node('nav','pages');
    nav.setAttribute('aria-label','列表分页');
    const href=i=>{
      const target=new URL(url);
      if (i>1) target.searchParams.set('page',i);
      else target.searchParams.delete('page');
      target.hash='library';
      return target;
    };
    if (page>1) nav.append(link(href(page-1),'','上一页','chevron_left'));
    for (let i=1;i<=pages;i++) {
      if (i>1 && i<pages && Math.abs(page-i)>1) {
        if (Math.abs(page-i)===2) nav.append(node('span','','…'));
        continue;
      }
      const a=link(href(i),String(i));
      if (i===page) a.setAttribute('aria-current','page');
      nav.append(a);
    }
    if (page<pages) nav.append(link(href(page+1),'','下一页','chevron_right'));
    return nav;
  }
  function render(url) {
    const get=k=>url.searchParams.get(k)||'';
    const q=flat(get('q')), cat=get('category'), m=get('meridian'), sort=get('sort');
    const results=lib.querySelector('#results');
    const list=[];
    for (const v of items) {
      if ((verses && !v.verse) || (cat && v.category!==cat) || (m && !v.channels.includes(m))) continue;
      const rank=!q || v.names.includes(q) ? 0 : v.names.some(t=>t.includes(q)) ? 1 : v.text.includes(q) ? 2 : -1;
      if (rank<0) continue;
      const order=sort==='name' ? v.name : sort==='category' ? v.category+'|'+v.names[1] :
        sort==='pinyin' ? v.names[1] : !(cat || m || q || verses) ? v.priority : 0;
      list.push({v,rank,order});
    }
    list.sort((a,b)=>a.rank-b.rank || (a.order<b.order?-1:a.order>b.order?1:0));
    const count=list.length;
    const pages=Math.ceil(count/size);
    const page=Math.max(1,Math.min(pages,parseInt(get('page'),10)||1));
    const head=node('div','result-top');
    const label=node('span','', '共 '+count+' '+lib.dataset.unit);
    label.dataset.resultCount='';
    label.setAttribute('role','status');
    head.append(label);
    if (q||cat||m||sort) {
      const reset=link('./'+pageName+'#library','重置','重置','restart_alt');
      reset.className='text-btn';head.append(reset);
    } else if (shortcuts) head.append(shortcuts);
    results.replaceChildren(head);
    if (count===0) results.insertAdjacentHTML('beforeend',rows.empty);
    else {
      const grid=node('div',verses?'verse-grid':formula?'formula-grid':'herb-grid');
      grid.innerHTML=list.slice((page-1)*size,page*size).map(x=>verses?x.v.verse:x.v.card).join('');
      results.append(grid);
      if (pages>1) results.append(pagination(url,page,pages));
    }
  }
  function today(shuffle) {
    const section=document.querySelector('#today .duo');
    if (!section) return;
    const choose=(all,old)=>{
      const options=all.filter(x=>x.slug!==old);
      return options[Math.floor(Math.random()*options.length)]||all[0];
    };
    let herb,rx;
    if (shuffle) {
      herb=choose(rows.herbs,section.querySelector('.herb-feature').dataset.id);
      rx=choose(rows.formulas,section.querySelector('.formula-feature').dataset.id);
    } else {
      const day=Math.floor((Date.now()+8*3600000)/86400000);
      rx=[...rows.formulas].sort((a,b)=>a.sortKey-b.sortKey)[day%rows.formulas.length];
      const slug=rx.related[Math.floor(day/rows.formulas.length)%rx.related.length];
      herb=rows.herbs.find(h=>h.slug===slug);
    }
    section.innerHTML=herb.feature+rx.feature;
  }
  window.bencaoPages={catalog,photos,render,today};
})();
