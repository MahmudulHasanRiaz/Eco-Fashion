/* ===== Instant layer: timeouts, progress, optimistic cart, drawer cache =====
   Every skeleton/pending state has a timeout fallback (never stuck). */
const ecoFetch=(url,opts={},ms=8000)=>{const c=new AbortController();const t=setTimeout(()=>c.abort(),ms);return fetch(url,{...opts,signal:c.signal}).finally(()=>clearTimeout(t));};
let ecoProgressEl=null,ecoProgressTimer=null;
function ecoProgress(on){
 if(on){if(!ecoProgressEl){ecoProgressEl=document.createElement('div');ecoProgressEl.className='eco-progress';document.body.appendChild(ecoProgressEl);}
  ecoProgressEl.classList.remove('is-on');void ecoProgressEl.offsetWidth;ecoProgressEl.classList.add('is-on');
  clearTimeout(ecoProgressTimer);ecoProgressTimer=setTimeout(()=>ecoProgress(false),8000);}
 else if(ecoProgressEl){ecoProgressEl.classList.remove('is-on');clearTimeout(ecoProgressTimer);}}
addEventListener('pageshow',()=>ecoProgress(false));
function ecoSetBadge(n){document.querySelectorAll('.cart-count,.drawer-badge').forEach(el=>{el.textContent=n;el.hidden=n===0;});}
function ecoBadge(delta){const el=document.querySelector('.cart-count');ecoSetBadge(Math.max(0,((parseInt(el?.textContent)||0)+delta)));}
let ecoDrawerDirty=true; /* first open refreshes once; then cached until cart changes */
function ecoSwapDrawer(html){if(!html)return false;
 const panel=new DOMParser().parseFromString(html,'text/html').querySelector('.drawer__panel');
 const cur=document.querySelector('.drawer .drawer__panel');
 if(panel&&cur){cur.innerHTML=panel.innerHTML;ecoDrawerDirty=false;syncWishlistStates(cur);return true;}return false;}
async function ecoRefreshDrawer(){try{const r=await ecoFetch('/?section_id=cart-drawer',{},6000);if(r.ok)return ecoSwapDrawer(await r.text());}catch(_){}return false;}
function ecoDrawerSkeleton(){const body=document.querySelector('.drawer .drawer__body');
 if(body&&!body.querySelector('.eco-skel-row')){body.dataset.ecoPrev=body.innerHTML;
  body.innerHTML='<div class="eco-skel-row" aria-hidden="true"><span class="eco-skel"></span><div><span class="eco-skel eco-skel-line"></span><span class="eco-skel eco-skel-line eco-skel-line--short"></span></div></div>'.repeat(3);}}
function ecoDrawerSkeletonClear(){const body=document.querySelector('.drawer .drawer__body');
 if(body&&body.dataset.ecoPrev!=null){body.innerHTML=body.dataset.ecoPrev;delete body.dataset.ecoPrev;}}
/* Bundled section rendering: cart mutation returns fresh drawer HTML in the
   same response — no extra /cart.js + section fetch round trips. */
async function ecoCartPost(path,payload){
 const r=await ecoFetch(path,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},
  body:JSON.stringify({...payload,sections:['cart-drawer']})},8000);
 let data=null;try{data=await r.json();}catch(_){}
 return {ok:r.ok,data};}
function ecoApplyCartSections(data){
 if(data&&data.sections&&ecoSwapDrawer(data.sections['cart-drawer']))return true;
 ecoDrawerDirty=true;return false;}
async function ecoRefreshCartPage(){const sec=document.querySelector('.bag-page')?.closest('.shopify-section');
 if(!sec||!sec.id)return false;
 try{const id=sec.id.replace(/^shopify-section-/,'');
  const r=await ecoFetch(location.pathname+'?section_id='+encodeURIComponent(id),{},6000);if(!r.ok)return false;
  const doc=new DOMParser().parseFromString(await r.text(),'text/html');
  const fresh=doc.querySelector('.shopify-section')||doc.body.firstElementChild;
  if(fresh){sec.innerHTML=fresh.innerHTML;syncWishlistStates(sec);return true;}}catch(_){}return false;}

/* Exact Lucide SVG paths (lucide-react 1.90.0, same as Next storefront) for JS-rendered icons. */
const ECO_ICONS={
heart:'<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 9.5a5.5 5.5 0 0 1 9.591-3.676.56.56 0 0 0 .818 0A5.49 5.49 0 0 1 22 9.5c0 2.29-1.5 4-3 5.5l-5.492 5.313a2 2 0 0 1-3 .019L5 15c-1.5-1.5-3-3.2-3-5.5"/></svg>',
checkCircle:'<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m16 9-5.5 5.5L8 12"/></svg>',
triangleAlert:'<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>',
layoutGrid:'<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>',
arrowRight:'<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>',
packageSearch:'<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 22V12"/><path d="M20.27 18.27 22 20"/><path d="M21 10.498V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.729l7 4a2 2 0 0 0 2 .001l.98-.559"/><path d="M3.29 7 12 12l8.71-5"/><path d="m7.5 4.27 8.997 5.148"/><circle cx="18.5" cy="16.5" r="2.5"/></svg>',
eye:'<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>',
eyeOff:'<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.8 10.8 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>',
check:'<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>',
};
window.ECO_ICONS=ECO_ICONS;
document.addEventListener('click',async e=>{
 const qa=e.target.closest('[data-quick-add]');
 if(qa){e.preventDefault();if(qa.disabled)return;qa.disabled=true;qa.classList.add('is-adding','is-pending');
  const prevText=qa.classList.contains('card__action')?qa.innerHTML:null;if(prevText)qa.textContent='Adding\u2026';
  ecoBadge(1);ecoDrawerDirty=true;openDrawer(false); /* drawer slides now, skeleton until section lands */
  try{const {ok,data}=await ecoCartPost('/cart/add.js',{id:Number(qa.dataset.quickAdd),quantity:1});
   if(!ok)throw 0;
   if(!ecoApplyCartSections(data))await ecoRefreshDrawer();
   if(prevText){qa.innerHTML=ECO_ICONS.check+'<span>Added</span>';qa.classList.add('is-added');
    setTimeout(()=>{qa.classList.remove('is-added');qa.innerHTML=prevText;},1400);}
   else if(qa.classList.contains('quick-add')){qa.classList.add('is-added');setTimeout(()=>qa.classList.remove('is-added'),1400);}
  }catch(_){ecoBadge(-1);ecoDrawerSkeletonClear();closeDrawer();showToast('Could not add');
   if(prevText)qa.innerHTML=prevText;}
  qa.disabled=false;qa.classList.remove('is-adding','is-pending');return;}
 if(e.target.closest('[data-open-cart]')){e.preventDefault();openDrawer();}
 if(e.target.closest('[data-close-cart]'))closeDrawer();
});
function showToast(m,openBag){const t=document.querySelector('.toast');if(!t)return;const esc=s=>String(s??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));t.innerHTML=(/could not|failed|error/i.test(m)?ECO_ICONS.triangleAlert:ECO_ICONS.checkCircle)+'<span>'+esc(m)+'</span>';t.dataset.openBag=openBag?'1':'';t.classList.add('show');clearTimeout(t._h);t._h=setTimeout(()=>t.classList.remove('show'),2600);}
document.addEventListener('click',e=>{const toast=e.target.closest('.toast');if(toast){toast.classList.remove('show');if(toast.dataset.openBag&&document.querySelector('.drawer'))openDrawer();}});
async function refreshCount(){try{const c=await(await ecoFetch('/cart.js',{},6000)).json();ecoSetBadge(c.item_count);}catch(_){}}
function ecoDrawerBottomInset(){let inset=0;const vh=window.innerHeight;
 /* Any fixed overlay intruding into the bottom 200px (Shopify preview
    bar is a floating pill: not full-width, not flush with the bottom,
    so width/flush tests missed it). Reserve vh-top so the drawer foot
    lifts fully above it. Drawer/menu/toast are ours: excluded. */
 document.querySelectorAll('iframe,[id*="preview" i],[class*="preview-bar" i]').forEach(f=>{if(f.closest('.drawer,.menu-drawer,.toast'))return;const r=f.getBoundingClientRect();if(!r.height||r.height>=200||!r.width)return;const pos=getComputedStyle(f).position;if((pos==='fixed'||pos==='absolute')&&r.top>vh-200&&r.bottom>vh-200)inset=Math.max(inset,Math.round(vh-r.top));});
 if(window.visualViewport){const short=Math.round(vh-window.visualViewport.height-window.visualViewport.offsetTop);if(short>0&&short<200)inset=Math.max(inset,short);}
 document.documentElement.style.setProperty('--eco-drawer-bottom-inset',inset+'px');}
window.addEventListener('resize',ecoDrawerBottomInset);
window.visualViewport?.addEventListener('resize',ecoDrawerBottomInset);
async function openDrawer(refresh=true){const d=document.querySelector('.drawer');if(!d)return;closeMenu();ecoDrawerBottomInset();setTimeout(ecoDrawerBottomInset,300);setTimeout(ecoDrawerBottomInset,1000);
 d.classList.add('open');d.setAttribute('aria-hidden','false');document.body.classList.add('no-scroll','drawer-open');
 d.querySelector('[data-close-cart]')?.focus({preventScroll:true});
 if(ecoDrawerDirty){ecoDrawerSkeleton();
  if(refresh&&!await ecoRefreshDrawer())ecoDrawerSkeletonClear(); /* fail-safe: old content back, never stuck */}}
function closeDrawer(){const d=document.querySelector('.drawer');d?.classList.remove('open');d?.setAttribute('aria-hidden','true');document.body.classList.remove('drawer-open');if(!document.querySelector('.menu-drawer.open'))document.body.classList.remove('no-scroll');}
function closeMenu(){const md=document.querySelector('.menu-drawer');md?.classList.remove('open');md?.setAttribute('aria-hidden','true');document.querySelector('[data-open-menu]')?.setAttribute('aria-expanded','false');if(!document.querySelector('.drawer.open'))document.body.classList.remove('no-scroll');}

document.addEventListener('click',e=>{
 const md=document.querySelector('.menu-drawer');
 if(e.target.closest('[data-open-menu]')){md?.classList.add('open');md?.setAttribute('aria-hidden','false');e.target.closest('[data-open-menu]').setAttribute('aria-expanded','true');document.body.classList.add('no-scroll');md?.querySelector('[data-close-menu].icon-btn')?.focus({preventScroll:true});}
 if(e.target.closest('[data-close-menu]'))closeMenu();
 const st=e.target.closest('[data-toggle-search]');if(st){const r=document.querySelector('.header__search-row');if(r){r.hidden=!r.hidden;st.setAttribute('aria-expanded',String(!r.hidden));if(!r.hidden)r.querySelector('input')?.focus();}}
 const w=e.target.closest('[data-wishlist]');
 if(w){const k='eco-wishlist';let list=[];try{list=JSON.parse(localStorage.getItem(k)||'[]')}catch(_){}
  const h=w.dataset.wishlist;const on=list.includes(h);list=on?list.filter(x=>x!==h):[...list,h];
  localStorage.setItem(k,JSON.stringify(list));w.classList.toggle('is-active',!on);w.setAttribute('aria-pressed',String(!on));showToast(on?'Removed from wishlist':'Saved to wishlist');}
});
document.addEventListener('keydown',e=>{if(e.key==='Escape'){closeMenu();closeDrawer();document.body.classList.remove('no-scroll');}});
(function(){let list=[];try{list=JSON.parse(localStorage.getItem('eco-wishlist')||'[]')}catch(_){}
 document.querySelectorAll('[data-wishlist]').forEach(w=>{const on=list.includes(w.dataset.wishlist);w.classList.toggle('is-active',on);w.setAttribute('aria-pressed',String(on));});})();

document.addEventListener('click',e=>{
 const t=e.target.closest('[data-toggle-filters]');
 if(t){const panel=document.getElementById('ArchiveFilters');if(panel){panel.hidden=!panel.hidden;t.setAttribute('aria-expanded',String(!panel.hidden));}}
});
document.addEventListener('change',e=>{
 const sel=e.target.closest('[data-auto-submit]');
 if(sel){sel.form?.requestSubmit();}
});

function setActiveThumb(i){document.querySelectorAll('[data-thumb]').forEach(x=>{const on=Number(x.dataset.thumb)===i;x.classList.toggle('is-active',on);if(on){x.setAttribute('aria-current','true');x.scrollIntoView({block:'nearest',inline:'nearest',behavior:'smooth'});}else x.removeAttribute('aria-current');});}
(function(){const g=document.querySelector('[data-gallery]');if(!g||!document.querySelector('[data-thumb]'))return;let ticking=false;
 g.addEventListener('scroll',()=>{if(ticking)return;ticking=true;requestAnimationFrame(()=>{ticking=false;const slides=g.querySelectorAll('.pdp__slide');if(!slides.length)return;let best=0,bestDist=Infinity;slides.forEach((s,i)=>{const d=Math.abs(s.offsetLeft-g.scrollLeft);if(d<bestDist){bestDist=d;best=i;}});setActiveThumb(best);});},{passive:true});})();
document.addEventListener('click',e=>{
 const tg=e.target.closest('[data-cat-toggle]');
 if(tg){const sub=tg.closest('li')?.querySelector('.drawer-cat__sub');if(sub){sub.hidden=!sub.hidden;tg.setAttribute('aria-expanded',String(!sub.hidden));}}
 const th=e.target.closest('[data-thumb]');
 if(th){const g=document.querySelector('[data-gallery]');if(g){const slide=g.querySelectorAll('.pdp__slide')[Number(th.dataset.thumb)];g.scrollTo({left:slide?slide.offsetLeft:Number(th.dataset.thumb)*g.clientWidth,behavior:'smooth'});setActiveThumb(Number(th.dataset.thumb));}}
 const q=e.target.closest('[data-qty]');
 if(q){const input=document.getElementById('Quantity');if(input)input.value=Math.max(1,(parseInt(input.value)||1)+Number(q.dataset.qty));}
 const ts=e.target.closest('[data-theme-set]');
 if(ts){setTheme(ts.dataset.themeSet);}
});
function setTheme(t){const y=window.scrollY;document.documentElement.classList.add('eco-theme-switching');document.documentElement.dataset.theme=t;try{localStorage.setItem('eco-theme',t)}catch(_){}
 if(window.scrollY!==y)window.scrollTo(0,y);requestAnimationFrame(()=>{if(window.scrollY!==y)window.scrollTo(0,y);document.documentElement.classList.remove('eco-theme-switching');});
 document.querySelectorAll('[data-theme-set]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.themeSet===t)));}
(function(){setTheme(document.documentElement.dataset.theme==='dark'?'dark':'light');})();
document.addEventListener('change',e=>{
 if(!e.target.matches('[data-option]'))return;
 const data=document.querySelector('[data-variants]');if(!data)return;
 let variants=[];try{variants=JSON.parse(data.textContent)}catch(_){return}
 const chosen=[...document.querySelectorAll('[data-option]:checked')].map(i=>i.value);
 const v=variants.find(v=>v.options.every((o,i)=>o===chosen[i]));
 if(!v){document.querySelectorAll('[data-add-btn],[data-buy-btn]').forEach(b=>{b.disabled=true;if(b.hasAttribute('data-add-btn')){const l=b.querySelector('[data-add-label]');if(l)l.textContent='Unavailable';}});
  const st=document.querySelector('[data-stock]');if(st){st.classList.add('is-out');const tx=st.querySelector('[data-stock-text]');if(tx)tx.textContent='This combination is unavailable';}return;}
 const id=document.querySelector('[data-variant-id]');if(id)id.value=v.id;
 const money=c=>{try{return new Intl.NumberFormat(undefined,{style:'currency',currency:window.Shopify?.currency?.active||'BDT'}).format(c/100)}catch(_){return (c/100).toFixed(2)}};
 document.querySelectorAll('[data-price-value]').forEach(el=>{el.textContent=money(v.price);});
 document.querySelectorAll('[data-price] strong').forEach(el=>{el.textContent=money(v.price);});
 const hasOff=v.compare_at_price&&v.compare_at_price>v.price;
 document.querySelectorAll('[data-price-compare]').forEach(el=>{el.hidden=!hasOff;if(hasOff)el.textContent=money(v.compare_at_price);});
 document.querySelectorAll('[data-price-off]').forEach(el=>{el.hidden=!hasOff;if(hasOff)el.textContent='-'+Math.round((v.compare_at_price-v.price)*100/v.compare_at_price)+'%';});
 const stock=document.querySelector('[data-stock]');
 if(stock){stock.classList.toggle('is-out',!v.available);const st=stock.querySelector('[data-stock-text]');if(st)st.textContent=v.available?'In stock — ready to ship':'Out of stock';}
 document.querySelectorAll('[data-add-btn]').forEach(b=>{b.disabled=!v.available;const l=b.querySelector('[data-add-label]');if(l)l.textContent=v.available?'Add to bag':'Out of stock';});
 const qtyInput=document.getElementById('Quantity');if(qtyInput){if(v.inventory_management&&v.inventory_quantity>0)qtyInput.max=v.inventory_quantity;else qtyInput.removeAttribute('max');if(qtyInput.max&&Number(qtyInput.value)>Number(qtyInput.max))qtyInput.value=qtyInput.max;}
 document.querySelectorAll('[data-buy-btn]').forEach(b=>{b.disabled=!v.available;});
 try{const u=new URL(location.href);u.searchParams.set('variant',v.id);history.replaceState(null,'',u);}catch(_){}
});

/* Compared-gaps: theme toggle, wishlist count/page, hero slideshow, rails */
document.addEventListener('click',e=>{
 if(e.target.closest('[data-theme-toggle]')){const cur=document.documentElement.dataset.theme==='dark'?'dark':'light';setTheme(cur==='dark'?'light':'dark');}
 const prev=e.target.closest('[data-rail-prev]'),next=e.target.closest('[data-rail-next]');
 if(prev||next){const rail=(prev||next).closest('section')?.querySelector('[data-rail]');if(rail)rail.scrollBy({left:(prev?-1:1)*rail.clientWidth*0.8,behavior:'smooth'});}
});
function syncWishlistCount(){let list=[];try{list=JSON.parse(localStorage.getItem('eco-wishlist')||'[]')}catch(_){}
 document.querySelectorAll('.wishlist-count').forEach(el=>{el.textContent=list.length;el.hidden=list.length===0;});}
syncWishlistCount();
document.addEventListener('click',e=>{if(e.target.closest('[data-wishlist]'))syncWishlistCount();});
(async function(){const grid=document.querySelector('[data-wishlist-grid]');if(!grid)return;
 let list=[];try{list=JSON.parse(localStorage.getItem('eco-wishlist')||'[]')}catch(_){}
 const empty=document.querySelector('[data-wishlist-empty]');
 if(!list.length){if(empty)empty.hidden=false;return;}
 grid.innerHTML='<div class="eco-skel-card" aria-hidden="true"><span class="eco-skel"></span><span class="eco-skel eco-skel-line"></span><span class="eco-skel eco-skel-line eco-skel-line--short"></span></div>'.repeat(Math.min(list.length,8));
 const escA=s=>String(s??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
 const fmt=c=>new Intl.NumberFormat(undefined,{style:'currency',currency:window.Shopify?.currency?.active||'BDT'}).format(c/100);
 const results=await Promise.all(list.map(async handle=>{
  try{const res=await ecoFetch('/products/'+encodeURIComponent(handle)+'.js',{},6000);
   if(!res.ok)return {handle,stale:true};
   const pr=await res.json();
   const art=document.createElement('article');art.className='card';
   const avail=(pr.variants||[]).filter(v=>v.available);const vid=avail.length===1&&(pr.variants||[]).length===1?avail[0].id:null;
   const img=pr.featured_image?pr.featured_image+(pr.featured_image.includes('?')?'&':'?')+'width=450':null;
   art.innerHTML='<div class="card__media"><a href="'+escA(pr.url)+'">'+(img?'<img src="'+escA(img)+'" alt="" loading="lazy">':'<span class="card__placeholder"></span>')+'</a><button class="wishlist is-active" type="button" data-wishlist-remove="'+escA(handle)+'" aria-label="Remove from wishlist">'+ECO_ICONS.heart+'</button></div><div class="card__body"><h3><a href="'+escA(pr.url)+'"></a></h3><div class="price"></div>'+(vid?'<button class="btn btn--outline" type="button" data-wishlist-add="'+vid+'" style="margin-top:10px">Add to bag</button>':avail.length?'<a class="btn btn--outline" href="'+escA(pr.url)+'" style="margin-top:10px">Choose options</a>':'<button class="btn btn--outline" type="button" disabled style="margin-top:10px">Out of stock</button>')+'</div>';
   art.querySelector('h3 a').textContent=pr.title;
   art.querySelector('.price').textContent=pr.price_min!=null&&pr.price_max>pr.price_min?fmt(pr.price_min)+' \u2013 '+fmt(pr.price_max):fmt(pr.price);
   return {handle,art};
  }catch(_){return {handle};}}));
 grid.innerHTML='';
 const stale=[];
 results.forEach(r=>{if(r.art)grid.appendChild(r.art);else if(r.stale)stale.push(r.handle);});
 if(stale.length){try{localStorage.setItem('eco-wishlist',JSON.stringify(list.filter(h=>!stale.includes(h))));}catch(_){}syncWishlistCount();}
 if(!grid.children.length&&empty)empty.hidden=false;})();
(function(){const root=document.querySelector('[data-hero]');if(!root)return;
 const track=root.querySelector('[data-hero-track]');const slides=[...track.children];
 const dotsWrap=root.querySelector('.hero-dots');if(slides.length<2){root.querySelector('.hero-controls')?.remove();return;}
 let idx=0,paused=matchMedia('(prefers-reduced-motion: reduce)').matches||root.dataset.autoplay==='false',timer=null;const speed=Math.max(3,parseInt(root.dataset.autoplaySpeed)||5)*1000;
 const dots=slides.map((_,i)=>{const d=document.createElement('button');d.type='button';d.className='hero-dot'+(i===0?' is-active':'');d.setAttribute('aria-label','Go to slide '+(i+1));
  d.addEventListener('click',()=>go(i));dotsWrap.appendChild(d);return d;});
 function go(i){idx=(i+slides.length)%slides.length;track.scrollTo({left:idx*track.clientWidth,behavior:'smooth'});
  dots.forEach((d,j)=>d.classList.toggle('is-active',j===idx));}
 function start(){stop();if(!paused)timer=setInterval(()=>{if(document.hidden)return;const r=root.getBoundingClientRect();if(r.bottom<0||r.top>innerHeight)return;go(idx+1);},speed);}
 function stop(){if(timer)clearInterval(timer);timer=null;}
 const pauseBtn=root.querySelector('[data-hero-pause]');
 function syncPause(){pauseBtn?.setAttribute('aria-pressed',String(paused));pauseBtn?.setAttribute('aria-label',paused?'Play slideshow':'Pause slideshow');}
 pauseBtn?.addEventListener('click',()=>{paused=!paused;syncPause();start();});
 root.addEventListener('pointerenter',stop);root.addEventListener('pointerleave',start);
 root.addEventListener('focusin',stop);root.addEventListener('focusout',start);
 let ticking=false;track.addEventListener('scroll',()=>{if(ticking)return;ticking=true;requestAnimationFrame(()=>{
  const i=Math.round(track.scrollLeft/track.clientWidth);if(i!==idx){idx=i;dots.forEach((d,j)=>d.classList.toggle('is-active',j===idx));}ticking=false;});},{passive:true});
 syncPause();start();})();

/* Bag qty pill + remove (drawer + page): optimistic UI, rapid taps coalesce
   into one request, totals reconcile from bundled section HTML. */
const ecoQtyQueue=new Map();
function ecoQueueQty(key,next){const prev=ecoQtyQueue.get(key);if(prev)clearTimeout(prev.timer);
 ecoQtyQueue.set(key,{next,timer:setTimeout(()=>ecoSendQty(key),250)});}
async function ecoSendQty(key){const job=ecoQtyQueue.get(key);if(!job)return;ecoQtyQueue.delete(key);
 try{const {ok,data}=await ecoCartPost('/cart/change.js',{id:key,quantity:job.next});if(!ok)throw 0;
  if(data&&typeof data.item_count==='number')ecoSetBadge(data.item_count);
  const swapped=ecoApplyCartSections(data);
  if(document.querySelector('.bag-page')){if(!await ecoRefreshCartPage()&&!document.querySelector('.drawer.open'))location.reload();}
  if(document.querySelector('.drawer.open')&&!swapped)await ecoRefreshDrawer();
 }catch(_){showToast('Could not update bag');ecoDrawerDirty=true;
  if(document.querySelector('.drawer.open')){ecoDrawerSkeleton();if(!await ecoRefreshDrawer())ecoDrawerSkeletonClear();}
  else location.reload();}
 document.querySelectorAll('.bag-subtotal.is-updating').forEach(el=>el.classList.remove('is-updating'));}
document.addEventListener('click',e=>{
 const q=e.target.closest('[data-bag-qty]');
 if(q){const row=q.closest('.bag-item');const out=q.parentElement.querySelector('output');
  const cur=parseInt(out?.textContent)||0;const next=Math.max(0,cur+Number(q.dataset.delta));if(next===cur)return;
  if(out)out.textContent=next;ecoBadge(next-cur);
  row?.querySelector('.bag-item__price')?.classList.add('is-updating');
  document.querySelectorAll('.bag-subtotal').forEach(el=>el.classList.add('is-updating'));
  row?.classList.toggle('is-removing',next===0);
  ecoQueueQty(q.dataset.bagQty,next);return;}
 const r=e.target.closest('[data-bag-remove]');
 if(r){const row=r.closest('.bag-item');if(row?.classList.contains('is-removing'))return;
  const qty=parseInt(row?.querySelector('output')?.textContent)||0;
  ecoBadge(-qty);row?.classList.add('is-removing');
  document.querySelectorAll('.bag-subtotal').forEach(el=>el.classList.add('is-updating'));
  ecoQueueQty(r.dataset.bagRemove,0);}
});

/* Continuous parity: filter drawer, predictive search, reveal, wishlist actions, copy */
(function(){
 function setFilters(open){
  /* Query fresh every time: AJAX archive swaps replace the panel node,
     so a captured reference goes stale and the drawer stops opening. */
  const panel=document.querySelector('[data-filter-panel]');
  const scrim=document.querySelector('.filter-scrim');
  if(!panel)return;
  const drawer=innerWidth<1024||panel.dataset.filterLayout==='drawer';
  panel.classList.toggle('is-open',open);
  if(scrim){scrim.hidden=!open;requestAnimationFrame(()=>scrim.classList.toggle('is-open',open));}
  document.body.classList.toggle('no-scroll',open&&drawer);
  document.querySelector('[data-open-filters]')?.setAttribute('aria-expanded',String(open));
  if(drawer)panel.setAttribute('aria-hidden',String(!open));else panel.removeAttribute('aria-hidden');
  if(open&&drawer)panel.querySelector('[data-close-filters]')?.focus({preventScroll:true});
  else if(!open&&drawer&&panel.contains(document.activeElement))document.querySelector('[data-open-filters]')?.focus({preventScroll:true});
 }
 document.addEventListener('click',e=>{
  if(e.target.closest('[data-open-filters]'))setFilters(true);
  if(e.target.closest('[data-close-filters]'))setFilters(false);
  const share=e.target.closest('[data-share]');
  if(share){const url=share.dataset.share;if(navigator.share)navigator.share({title:document.title,url}).catch(()=>{});else navigator.clipboard?.writeText(url).then(()=>showToast('Link copied')).catch(()=>showToast('Copy failed'));}
  const copy=e.target.closest('[data-copy-link]');
  if(copy){navigator.clipboard?.writeText(copy.dataset.copyLink).then(()=>showToast('Link copied')).catch(()=>showToast('Copy failed'));}
  const w=e.target.closest('[data-wishlist]');
  if(w){w.classList.remove('pop');void w.offsetWidth;w.classList.add('pop');}
 });
 document.addEventListener('keydown',e=>{if(e.key==='Escape')setFilters(false);
  if(e.key==='Enter'&&e.target.closest?.('[data-filter-search]'))e.preventDefault();});
 document.addEventListener('input',e=>{
  const s=e.target.closest('[data-filter-search]');if(!s)return;
  const q=s.value.trim().toLowerCase();
  s.closest('.filter-group')?.querySelectorAll('.filter-values li').forEach(li=>{li.hidden=!!q&&!li.textContent.toLowerCase().includes(q);});
 });
 /* Desktop: facet change auto-submits; mobile: wait for Show results */
 document.addEventListener('change',e=>{
  const input=e.target.closest('[data-filter-input]');
  if(input&&innerWidth>=1024&&input.form?.dataset.filterLayout!=='drawer')input.form?.requestSubmit();
 });
 /* Header shadow + scroll reveal live in modern.js only (no duplicates). */
 /* Predictive search: skeleton instantly, cache hits render with zero wait */
 const ecoSuggestCache=new Map();
 function initPredictive(form){
  if(document.body.hasAttribute('data-predictive-off'))return;
  if(form.dataset.ecoPredictive)return;form.dataset.ecoPredictive='1';
  const input=form.querySelector('input[type="search"]');if(!input)return;
  let box=form.querySelector('[data-predictive-results]');
  if(!box){box=document.createElement('div');box.className='predictive';box.hidden=true;box.dataset.predictiveResults='';form.appendChild(box);}
  const skel='<div class="eco-skel-search" aria-hidden="true"><span class="eco-skel"></span><span class="eco-skel"></span></div>'.repeat(3);
  let timer=null,seq=0,ctrl=null;
  input.addEventListener('input',()=>{
   clearTimeout(timer);const q=input.value.trim().toLowerCase();
   if(q.length<2){box.hidden=true;return;}
   if(ecoSuggestCache.has(q)){box.innerHTML=ecoSuggestCache.get(q);box.hidden=false;return;}
   box.innerHTML=skel;box.hidden=false; /* instant skeleton, replaced or hidden on timeout */
   timer=setTimeout(async()=>{
    const my=++seq;ctrl?.abort();ctrl=new AbortController();
    const to=setTimeout(()=>ctrl.abort(),5000);
    try{
     const lim=Math.min(10,Math.max(1,parseInt(document.body.dataset.predictiveLimit)||6));const suggestUrl=document.body.dataset.predictiveUrl||'/search/suggest';const r=await fetch(suggestUrl+'.json?q='+encodeURIComponent(q)+'&resources[type]=product,collection&resources[limit]='+lim+'&resources[options][unavailable_products]=last',{signal:ctrl.signal});
     if(!r.ok)throw 0;const data=await r.json();if(my!==seq)return;
     const products=data.resources?.results?.products||[];
     const collections=data.resources?.results?.collections||[];
     const esc=s=>String(s??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
     const dec=s=>{const t=document.createElement('textarea');t.innerHTML=String(s??'').replace(/<[^>]*>/g,'');return t.value;}; /* suggest price arrives as HTML entity e.g. &#2547; — decode, never show raw */
     let html='';
     if(!products.length&&!collections.length){html='<p class="predictive__empty">No matches for \u201c'+esc(q)+'\u201d</p>';}
     else{
      if(collections.length){html+='<p class="predictive__label">Categories</p>'+collections.map(c=>'<a class="predictive__item" href="'+esc(c.url)+'">'+ECO_ICONS.layoutGrid+'<span class="predictive__title">'+esc(dec(c.title||'').trim()||'Category')+'</span></a>').join('');}
      if(products.length){html+='<p class="predictive__label">Products</p>'+products.map(pr=>{const fi=pr.featured_image;const img=(typeof pr.image==='string'&&pr.image)||(fi&&typeof fi==='object'?fi.url:fi)||'';const title=dec(pr.title||'').trim()||'Product';return '<a class="predictive__item" href="'+esc(pr.url)+'">'+(img?'<img class="predictive__img" src="'+esc(img+(img.includes('?')?'&':'?')+'width=80')+'" alt="" loading="lazy">':'<span class="predictive__thumb" aria-hidden="true">'+ECO_ICONS.packageSearch+'</span>')+'<span class="predictive__title">'+esc(title)+'</span><strong>'+esc(dec(pr.price||''))+'</strong></a>';}).join('');}
      html+='<a class="predictive__item predictive__all" href="'+esc(document.body.dataset.searchUrl||'/search')+'?q='+encodeURIComponent(q)+'"><span>See all results for \u201c'+esc(q)+'\u201d</span>'+ECO_ICONS.arrowRight+'</a>';
     }
     ecoSuggestCache.set(q,html);
     if(input.value.trim().toLowerCase()===q){box.innerHTML=html;box.hidden=false;}
    }catch(_){if(my===seq)box.hidden=true;}finally{clearTimeout(to);}
   },120);
  });
  input.addEventListener('blur',()=>setTimeout(()=>box.hidden=true,180));
  input.addEventListener('focus',()=>{const q=input.value.trim().toLowerCase();
   if(ecoSuggestCache.has(q)){box.innerHTML=ecoSuggestCache.get(q);box.hidden=false;}
   else if(box.innerHTML&&q.length>=2)box.hidden=false;});
 }
 window.__ecoInitPredictive=initPredictive;
 document.querySelectorAll('[data-predictive],.header__search').forEach(initPredictive);
 /* Wishlist page: count + remove + move to bag */
 const grid=document.querySelector('[data-wishlist-grid]');
 if(grid){
  const countEl=document.querySelector('[data-wishlist-count]');
  const sync=()=>{const n=grid.querySelectorAll('.card').length;
   if(countEl)countEl.textContent=n?n+(n===1?' item':' items'):'';
   const empty=document.querySelector('[data-wishlist-empty]');if(empty)empty.hidden=n>0;};
  new MutationObserver(sync).observe(grid,{childList:true});sync();
  grid.addEventListener('click',async e=>{
   const rm=e.target.closest('[data-wishlist-remove]');
   if(rm){const h=rm.dataset.wishlistRemove;let list=[];try{list=JSON.parse(localStorage.getItem('eco-wishlist')||'[]')}catch(_){}
    localStorage.setItem('eco-wishlist',JSON.stringify(list.filter(x=>x!==h)));
    rm.closest('.card')?.remove();syncWishlistCount();sync();showToast('Removed from wishlist');return;}
   const add=e.target.closest('[data-wishlist-add]');
   if(add){if(add.disabled)return;add.disabled=true;add.classList.add('is-pending');
    const prev=add.textContent;add.textContent='Adding\u2026';ecoBadge(1);ecoDrawerDirty=true;openDrawer(false);
    try{const {ok,data}=await ecoCartPost('/cart/add.js',{id:Number(add.dataset.wishlistAdd),quantity:1});
     if(!ok)throw 0;if(!ecoApplyCartSections(data))await ecoRefreshDrawer();add.textContent='Added';
     setTimeout(()=>{add.textContent=prev;},1400);
    }catch(_){ecoBadge(-1);ecoDrawerSkeletonClear();closeDrawer();showToast('Could not add');add.textContent=prev;}
    add.disabled=false;add.classList.remove('is-pending');}
  });
 }
 /* Confirm address delete */
 document.addEventListener('submit',e=>{
  const f=e.target.closest('[data-confirm-delete]');if(!f)return;
  if(f.dataset.armed!=='1'){e.preventDefault();f.dataset.armed='1';const b=f.querySelector('[data-delete-label]');if(b)b.textContent='Tap again to delete';setTimeout(()=>{delete f.dataset.armed;if(b)b.textContent='Delete';},4000);}
 });
})();
document.addEventListener('submit',e=>{
 const f=e.target.closest('[data-discount-form]');if(!f)return;e.preventDefault();
 const code=f.querySelector('input[name="discount"]').value.trim();
 if(code)location.href='/discount/'+encodeURIComponent(code)+'?redirect=/cart';
});

/* Order now: add selected variant then go straight to checkout (no-JS falls back to name=checkout submit) */
document.addEventListener('click',async e=>{
 const b=e.target.closest('[data-order-now]');if(!b||b.disabled)return;
 const form=document.getElementById('ProductForm');if(!form)return;
 e.preventDefault();b.disabled=true;b.classList.add('is-pending');ecoProgress(true);
 const id=form.querySelector('[data-variant-id]')?.value;
 const qty=Math.max(1,parseInt(form.querySelector('[name="quantity"]')?.value)||1);
 try{
  const r=await ecoFetch('/cart/add.js',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:Number(id),quantity:qty})});
  if(r.ok){location.href='/checkout';return;}
 }catch(_){}
 b.disabled=false;b.classList.remove('is-pending');ecoProgress(false);showToast('Could not add');
});

/* Recover-password success: open the details so the message is seen */
(function(){const msg=document.querySelector('.auth-recover [role="status"]');if(msg)msg.closest('details')?.setAttribute('open','');})();
/* Cart note: save an edited note before leaving for checkout */
document.addEventListener('click',async e=>{
 const link=e.target.closest('[data-checkout-link]');if(!link)return;
 const note=document.querySelector('[data-cart-note]');if(!note||note.value===note.defaultValue)return;
 e.preventDefault();
 try{await ecoFetch('/cart/update.js',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({note:note.value})});}catch(_){}
 location.href=link.href;
});

/* PDP sticky bar: only when main CTA is out of view, never over footer/reco, never while bag drawer is open.
   Visible = in accessibility tree + focusable; hidden = inert + aria-hidden + tabindex -1. */
(function(){
 const bar=document.querySelector('[data-pdp-sticky]');if(!bar)return;
 if(window.__ecoModernSticky||bar.dataset.ecoStickyDriver)return; /* modern.js state machine owns the sticky bar */
 const cta=document.querySelector('.pdp__cta-row');if(!cta)return;
 let ticking=false;
 function setVisible(show){
  bar.classList.toggle('is-visible',show);
  const focusables=bar.querySelectorAll('button,a,input,[tabindex]');
  if(show){
   bar.removeAttribute('aria-hidden');
   if('inert' in bar)bar.inert=false;
   focusables.forEach(el=>el.removeAttribute('tabindex'));
  }else{
   if(bar.contains(document.activeElement))document.activeElement.blur();
   bar.setAttribute('aria-hidden','true');
   if('inert' in bar)bar.inert=true;
   focusables.forEach(el=>el.setAttribute('tabindex','-1'));
  }
 }
 function update(){
  ticking=false;
  const drawerOpen=document.querySelector('.drawer.open')!==null;
  const ctaRect=cta.getBoundingClientRect();
  /* Strict: only after CTA fully scrolled out above (bottom<=0).
     CTA below the fold must NOT show the bar. */
  const ctaVisible=ctaRect.bottom>0;
  let endVisible=false;
  /* Footer only: reco/reviews follow the CTA by <1 viewport, so using
     them as end zones left no scroll range where the bar could show. */
  document.querySelectorAll('.footer').forEach(el=>{
   if(el.hidden)return;
   const r=el.getBoundingClientRect();
   if(r.top<innerHeight-96&&r.bottom>0)endVisible=true;
  });
  setVisible(!ctaVisible&&!endVisible&&!drawerOpen); /* mobile + desktop */
 }
 function requestUpdate(){if(!ticking){ticking=true;requestAnimationFrame(update);}}
 addEventListener('scroll',requestUpdate,{passive:true});
 addEventListener('resize',requestUpdate);
 const drawer=document.querySelector('.drawer');
 if(drawer)new MutationObserver(requestUpdate).observe(drawer,{attributes:true,attributeFilter:['class']});
 update();
})();

/* PDP Add to bag: AJAX add + drawer (no-JS keeps the normal form submit to /cart).
   Selected variant + quantity are used; double-submit is blocked; errors show inline + toast. */
document.addEventListener('submit',async e=>{
 const form=e.target.closest('#ProductForm');if(!form)return;
 const submitter=e.submitter;
 const goCheckout=!!(submitter&&submitter.name==='checkout');
 e.preventDefault();
 if(form.dataset.adding==='1')return;
 const id=form.querySelector('[data-variant-id]')?.value;
 const qty=Math.max(1,parseInt(form.querySelector('[name="quantity"]')?.value)||1);
 if(!id){showToast('Choose options first');return;}
 form.dataset.adding='1';
 const buttons=[...document.querySelectorAll('[data-add-btn],[data-buy-btn]')];
 const prevDisabled=buttons.map(b=>b.disabled);
 const addBtns=buttons.filter(b=>b.hasAttribute('data-add-btn'));
 const prevTexts=addBtns.map(b=>b.querySelector('[data-add-label]')?.textContent||'');const setAddLabel=(b,s)=>{const l=b.querySelector('[data-add-label]');if(l)l.textContent=s;};
 buttons.forEach(b=>{b.disabled=true;b.classList.add('is-pending');});
 if(!goCheckout){addBtns.forEach(b=>setAddLabel(b,'Adding\u2026'));ecoBadge(qty);ecoDrawerDirty=true;openDrawer(false);}
 else ecoProgress(true);
 const errBox=form.querySelector('[data-form-error]');
 if(errBox){errBox.hidden=true;errBox.textContent='';}
 try{
  const {ok,data}=await ecoCartPost('/cart/add.js',{id:Number(id),quantity:qty});
  if(ok){
   if(goCheckout){location.href='/checkout';return;}
   if(!ecoApplyCartSections(data))await ecoRefreshDrawer();
   addBtns.forEach(b=>setAddLabel(b,'Added'));
   setTimeout(()=>addBtns.forEach((b,i)=>{if(!b.disabled)setAddLabel(b,prevTexts[i]);}),1400);
  }else{
   let msg='Could not add to bag';
   if(data)msg=data.description||data.message||msg;
   if(!goCheckout){ecoBadge(-qty);ecoDrawerSkeletonClear();closeDrawer();}
   if(errBox){errBox.textContent=msg;errBox.hidden=false;}
   showToast(msg);addBtns.forEach((b,i)=>setAddLabel(b,prevTexts[i]));
  }
 }catch(_){
  const msg='Could not add to bag. Check your connection and try again.';
  if(!goCheckout){ecoBadge(-qty);ecoDrawerSkeletonClear();closeDrawer();}
  if(errBox){errBox.textContent=msg;errBox.hidden=false;}
  showToast(msg);addBtns.forEach((b,i)=>setAddLabel(b,prevTexts[i]));
 }
 buttons.forEach((b,i)=>{b.disabled=prevDisabled[i];b.classList.remove('is-pending');});
 if(goCheckout)ecoProgress(false);
 delete form.dataset.adding;
});

/* Upsell / related / cart cross-sell: fetch native Shopify recommendations into the
   skeleton placeholder; empty or failed results remove the section (no fake products). */
function syncWishlistStates(root){
 let list=[];try{list=JSON.parse(localStorage.getItem('eco-wishlist')||'[]')}catch(_){}
 (root||document).querySelectorAll('[data-wishlist]').forEach(w=>{
  const on=list.includes(w.dataset.wishlist);
  w.classList.toggle('is-active',on);w.setAttribute('aria-pressed',String(on));
 });
}
function syncRecoCount(section){
 const n=section.querySelectorAll('.card').length;
 section.dataset.recoCount=n;
 const list=section.querySelector('.reco__list');if(list)list.dataset.recoCount=n;
 const full=parseInt(getComputedStyle(section).getPropertyValue('--reco-cols-full'))||4;
 section.style.setProperty('--reco-cols',Math.max(1,Math.min(full,n)));
 return n;
}
function dedupeReco(){
 const upsell=document.querySelector('[data-reco-role="upsell"]');
 const related=document.querySelector('[data-reco-role="related"]');
 if(!upsell||!related)return;
 const shown=new Set([...upsell.querySelectorAll('.card[data-product-id]')].map(c=>c.dataset.productId));
 related.querySelectorAll('.card[data-product-id]').forEach(card=>{
  if(shown.has(card.dataset.productId))card.remove();
 });
 if(!syncRecoCount(related))related.remove(); /* count-aware: tracks shrink with the cards */
}
(function(){
 const placeholders=[...document.querySelectorAll('[data-reco-url]')];
 if(!placeholders.length){dedupeReco();return;}
 async function load(el){
  if(el.dataset.recoLoading)return;el.dataset.recoLoading='1';
  try{
   const r=await ecoFetch(el.dataset.recoUrl,{headers:{'Accept':'text/html'}},8000);
   if(!r.ok)throw 0;
   const doc=new DOMParser().parseFromString(await r.text(),'text/html');
   const fresh=doc.querySelector('[data-reco-section]');
   const freshCards=fresh?fresh.querySelectorAll('.card').length:0;
   if(fresh&&freshCards>0&&!fresh.hasAttribute('data-reco-url')){el.replaceWith(fresh);syncWishlistStates(fresh);}
   else if(el.hasAttribute('data-reco-enhance')){el.removeAttribute('data-reco-url');}
   else if(!fresh||freshCards===0){el.remove();}
   else{el.replaceWith(fresh);syncWishlistStates(fresh);}
  }catch(_){if(el.hasAttribute('data-reco-enhance')){el.removeAttribute('data-reco-url');}else{el.remove();}}
  dedupeReco();
 }
 if('IntersectionObserver' in window){
  const io=new IntersectionObserver(entries=>{
   entries.forEach(en=>{if(en.isIntersecting){io.unobserve(en.target);load(en.target);}});
  },{rootMargin:'400px 0px'});
  placeholders.forEach(el=>io.observe(el));
 }else{
  placeholders.forEach(load);
 }
 /* Fail-safe: a placeholder skeleton must never sit as a blank gap.
    If recommendations have not resolved it shortly after it enters
    the viewport zone, load it directly; if it still has no cards
    after that, collapse it fully. Enhance sections keep their
    server-rendered cards and are never removed here. */
 placeholders.forEach(el=>{
  if(el.hasAttribute('data-reco-enhance'))return;
  setTimeout(()=>{if(el.isConnected&&el.hasAttribute('data-reco-url'))load(el);},3500);
  setTimeout(()=>{if(el.isConnected&&!el.querySelector('.card'))el.remove();},9000);
 });
 dedupeReco();
})();

/* ===== Archive (collection/search): section-rendering API, skeleton grid,
   pushState. Fail-safe: any error/timeout falls back to full navigation,
   so a skeleton can never stick. ===== */
(function(){
 const archive=document.querySelector('.archive');if(!archive)return;
 const sec=archive.closest('.shopify-section');if(!sec||!sec.id)return;
 const secId=sec.id.replace(/^shopify-section-/,'');
 let seq=0;
 function skeletonGrid(){
  const skel=document.createElement('div');skel.className='grid is-loading-grid';skel.setAttribute('aria-hidden','true');
  skel.innerHTML='<div class="eco-skel-card"><span class="eco-skel"></span><span class="eco-skel eco-skel-line"></span><span class="eco-skel eco-skel-line eco-skel-line--short"></span></div>'.repeat(8);
  const grid=sec.querySelector('.grid');
  if(grid)grid.replaceWith(skel);
  else (sec.querySelector('.archive__main')||sec).appendChild(skel);}
 async function load(url,push=true,scroll=false){
  const my=++seq;ecoProgress(true);
  const ae=document.activeElement;
  const focusKey=ae&&ae.matches&&ae.matches('[data-filter-input]')?{name:ae.name,value:ae.value}:null;
  const focusSearch=!!(ae&&ae.matches&&ae.matches('.search-page__form input[type="search"]'));
  skeletonGrid();
  try{
   const u=new URL(url,location.href);u.searchParams.set('section_id',secId);
   const r=await ecoFetch(u.pathname+u.search,{},8000);if(!r.ok)throw 0;
   const doc=new DOMParser().parseFromString(await r.text(),'text/html');
   const fresh=doc.querySelector('.shopify-section')||doc.body.firstElementChild;if(!fresh)throw 0;
   if(my!==seq)return;
   sec.innerHTML=fresh.innerHTML;
   if(push)history.pushState({ecoArchive:1},'',url);
   const h=sec.querySelector('h1');
   if(h&&document.title.includes(' – '))document.title=h.textContent.trim()+' – '+document.title.split(' – ').pop();
   syncWishlistStates(sec);
   sec.querySelectorAll('[data-predictive],.header__search').forEach(f=>window.__ecoInitPredictive?.(f));
   document.body.classList.remove('no-scroll');
   if(focusKey){const el=sec.querySelector('[data-filter-input][name="'+CSS.escape(focusKey.name)+'"][value="'+CSS.escape(focusKey.value)+'"]');el?.focus({preventScroll:true});}
   if(focusSearch){const el=sec.querySelector('.search-page__form input[type="search"]');if(el){el.focus({preventScroll:true});el.setSelectionRange(el.value.length,el.value.length);}}
   if(scroll)window.scrollTo({top:sec.offsetTop,behavior:'instant'});
  }catch(_){if(my===seq)location.href=url;}
  finally{if(my===seq)ecoProgress(false);}}
 sec.addEventListener('submit',e=>{
  const f=e.target.closest('#ArchiveFilters,#SearchFilters,[data-archive-form],.search-page__form');if(!f)return;
  e.preventDefault();
  const params=new URLSearchParams();
  new FormData(f).forEach((v,k)=>{if(v!==''&&v!=null)params.append(k,v);});
  const action=f.getAttribute('action')||location.pathname;
  load(action+(params.toString()?'?'+params.toString():''));});
 sec.addEventListener('click',e=>{
  const a=e.target.closest('.active-filter,.active-filters__clear,.pagination a,.filter-cats a,.filter-tags a,.chip-scroller a');if(!a)return;
  let u;try{u=new URL(a.href,location.href);}catch(_){return;}
  if(u.origin!==location.origin||!/^\/(collections|search)/.test(u.pathname))return;
  e.preventDefault();load(u.pathname+u.search,true,!!a.closest('.pagination'));});
 addEventListener('popstate',()=>{if(document.querySelector('.archive'))load(location.pathname+location.search,false);});
})();

/* ===== Prefetch on hover/touchstart (fallback where speculation rules are
   unsupported; same safe exclusions, respects Save-Data / 2G) ===== */
(function(){
 const conn=navigator.connection;
 if(conn&&(conn.saveData||/2g/.test(conn.effectiveType||'')))return;
 const seen=new Set(),bad=/^\/(cart|checkout|account|discount|search)(\/|$)/;
 function prefetch(a){try{
  const u=new URL(a.href,location.href);
  if(u.origin!==location.origin||bad.test(u.pathname)||u.search||seen.has(u.href))return;
  seen.add(u.href);
  const l=document.createElement('link');l.rel='prefetch';l.href=u.href;document.head.appendChild(l);
 }catch(_){}}
 let hoverTimer=null;
 document.addEventListener('pointerover',e=>{
  const a=e.target.closest('a[href]');if(!a)return;
  clearTimeout(hoverTimer);hoverTimer=setTimeout(()=>prefetch(a),120);},{passive:true});
 document.addEventListener('touchstart',e=>{
  const a=e.target.closest('a[href]');if(a)prefetch(a);},{passive:true});
})();

/* ===== Instant navigation feedback: progress bar on link/form navigation.
   Page stays visible (no leave fade, no delay); bar auto-clears in 8s. ===== */
document.addEventListener('click',e=>{
 if(e.defaultPrevented||e.button!==0||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey)return;
 const a=e.target.closest('a[href]');
 if(!a||a.target==='_blank'||a.hasAttribute('download')||a.hasAttribute('data-open-cart')||a.hasAttribute('data-load-more'))return;
 try{const u=new URL(a.href,location.href);
  if(u.origin!==location.origin)return;
  if(u.pathname===location.pathname&&u.search===location.search)return;
  ecoProgress(true);}catch(_){}});
document.addEventListener('submit',e=>{if(!e.defaultPrevented)ecoProgress(true);});

/* Password visibility toggle (Next PasswordField: Eye/EyeOff 19) */
document.querySelectorAll('input[type="password"]').forEach(input=>{
 if(input.dataset.pwToggle)return;input.dataset.pwToggle='1';
 const wrap=document.createElement('span');wrap.className='pw-wrap';
 input.parentNode.insertBefore(wrap,input);wrap.appendChild(input);
 const btn=document.createElement('button');btn.type='button';btn.className='pw-toggle';
 btn.setAttribute('aria-label','Show password');btn.setAttribute('aria-pressed','false');btn.innerHTML=ECO_ICONS.eye;
 btn.addEventListener('click',()=>{const show=input.type==='password';input.type=show?'text':'password';
  btn.innerHTML=show?ECO_ICONS.eyeOff:ECO_ICONS.eye;
  btn.setAttribute('aria-label',show?'Hide password':'Show password');btn.setAttribute('aria-pressed',String(show));input.focus();});
 wrap.appendChild(btn);
});

/* ===== COD order popup (eSolver / Releasit style) =====
   [data-ecomate-cod-open] buttons (PDP Order now, sticky bar, bag drawer,
   cart page) open one short form: items + quantity, upsell, name, phone,
   address, district, thana, delivery zone + charge, live total.
   With an EcoMate app endpoint configured the app creates the order and
   the thank-you step confirms it. Without one (theme-only) the details
   are saved as cart attributes + order note, items are added to the bag,
   and the thank-you step hands over to Shopify checkout — never claiming
   an order Shopify has not created. Popup absent/disabled in settings =
   buttons keep their plain add + /checkout behaviour. */
(function(){
 const dlg=document.querySelector('[data-cod-popup]');
 if(!dlg||typeof dlg.showModal!=='function')return;
 let cfg={};
 try{cfg=JSON.parse(dlg.querySelector('[data-cod-config]')?.textContent||'{}');}catch(_){}
 const insideCents=Math.max(0,Number(cfg.insideCharge)||0)*100;
 const outsideCents=Math.max(0,Number(cfg.outsideCharge)||0)*100;
 const freeOverCents=Math.max(0,Number(cfg.freeOver)||0)*100;
 const form=dlg.querySelector('[data-cod-form]');
 const thanks=dlg.querySelector('[data-cod-thanks]');
 const itemsEl=dlg.querySelector('[data-cod-items]');
 const upsellBox=dlg.querySelector('[data-cod-upsell]');
 const upsellList=dlg.querySelector('[data-cod-upsell-list]');
 const confirmBtn=dlg.querySelector('[data-cod-confirm]');
 const confirmLabel=dlg.querySelector('[data-cod-confirm-label]');
 const formError=dlg.querySelector('[data-cod-form-error]');
 const esc=s=>String(s??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
 const money=c=>{try{return new Intl.NumberFormat(undefined,{style:'currency',currency:window.Shopify?.currency?.active||'BDT',maximumFractionDigits:c%100?2:0}).format(c/100);}catch(_){return '৳'+(c/100).toFixed(c%100?2:0);}};
 let mode='cart',items=[],upsells=[],cartNote='',lastTrigger=null,placing=false;

 function zone(){return dlg.querySelector('[data-cod-zone]:checked')?.value||'outside';}
 function subtotal(){
  return items.reduce((s,i)=>s+i.price*i.qty,0)
   +upsells.filter(u=>u.checked).reduce((s,u)=>s+u.price,0);
 }
 function delivery(){
  const sub=subtotal();
  if(freeOverCents>0&&sub>=freeOverCents)return 0;
  return zone()==='inside'?insideCents:outsideCents;
 }
 function renderItems(){
  itemsEl.innerHTML=items.map((i,idx)=>
   '<li class="cod-item">'
   +(i.image?'<img class="cod-item__thumb" src="'+esc(i.image)+'" alt="" loading="lazy">':'<span class="cod-item__thumb cod-item__thumb--empty" aria-hidden="true"></span>')
   +'<span class="cod-item__meta"><strong>'+esc(i.title)+'</strong>'
   +(i.variant&&i.variant!=='Default Title'?'<span>'+esc(i.variant)+'</span>':'')
   +'<span class="cod-item__price">'+money(i.price)
   +(i.compare>i.price?' <s>'+money(i.compare)+'</s>':'')+'</span></span>'
   +(i.editable
     ?'<span class="cod-qty"><button type="button" data-cod-qty="-1" data-cod-qty-idx="'+idx+'" aria-label="Decrease quantity">−</button>'
      +'<input type="number" min="1" max="99" value="'+i.qty+'" data-cod-qty-input="'+idx+'" aria-label="Quantity">'
      +'<button type="button" data-cod-qty="1" data-cod-qty-idx="'+idx+'" aria-label="Increase quantity">+</button></span>'
     :'<span class="cod-item__qty">× '+i.qty+'</span>')
   +'</li>').join('');
 }
 function renderUpsells(){
  if(!upsellBox)return;
  upsellBox.hidden=!upsells.length;
  upsellList.innerHTML=upsells.map((u,idx)=>
   '<label class="cod-upsell__row">'
   +'<input type="checkbox" data-cod-upsell-check="'+idx+'"'+(u.checked?' checked':'')+'>'
   +(u.image?'<img class="cod-item__thumb" src="'+esc(u.image)+'" alt="" loading="lazy">':'<span class="cod-item__thumb cod-item__thumb--empty" aria-hidden="true"></span>')
   +'<span class="cod-item__meta"><strong>'+esc(u.title)+'</strong>'
   +(u.variant&&u.variant!=='Default Title'?'<span>'+esc(u.variant)+'</span>':'')+'</span>'
   +'<span class="cod-upsell__price">+ '+money(u.price)
   +(u.compare>u.price?' <s>'+money(u.compare)+'</s>':'')+'</span>'
   +'</label>').join('');
 }
 function renderTotals(){
  const sub=subtotal(),del=delivery(),total=sub+del;
  dlg.querySelector('[data-cod-subtotal]').textContent=money(sub);
  dlg.querySelector('[data-cod-delivery]').textContent=del===0?'Free':money(del);
  dlg.querySelector('[data-cod-total]').textContent=money(total);
  dlg.querySelector('[data-cod-zone-price="inside"]').textContent=freeOverCents>0&&sub>=freeOverCents?'Free':money(insideCents);
  dlg.querySelector('[data-cod-zone-price="outside"]').textContent=freeOverCents>0&&sub>=freeOverCents?'Free':money(outsideCents);
  confirmLabel.textContent=(cfg.confirmLabel||'Confirm order')+' · '+money(total);
 }
 function render(){renderItems();renderUpsells();renderTotals();}

 async function loadUpsell(productId){
  upsells=[];renderUpsells();
  if(!cfg.showUpsell||!productId)return;
  try{
   const r=await ecoFetch('/recommendations/products.json?product_id='+encodeURIComponent(productId)+'&limit=4&intent=related',{headers:{'Accept':'application/json'}},6000);
   if(!r.ok)return;
   const data=await r.json();
   const inOrder=new Set(items.map(i=>i.id));
   upsells=(data.products||[]).map(p=>{
    const v=(p.variants||[]).find(v=>v.available);
    if(!v||inOrder.has(v.id))return null;
    return {id:v.id,productId:p.id,title:p.title,variant:v.title,
     image:(v.featured_image&&v.featured_image.url)||p.featured_image||'',
     price:v.price,compare:v.compare_at_price||0,checked:false};
   }).filter(Boolean).slice(0,3);
  }catch(_){upsells=[];}
  renderUpsells();renderTotals();
 }

 function prefill(){
  let saved={};
  try{saved=JSON.parse(localStorage.getItem('eco-cod-details')||'{}');}catch(_){}
  ['name','phone','address','district','thana'].forEach(k=>{
   const el=form.elements[k];
   if(el&&!el.value&&saved[k])el.value=saved[k];
  });
  syncZoneFromDistrict();
 }
 function syncZoneFromDistrict(){
  const d=form.elements.district.value;
  if(!d)return;
  const want=d==='Dhaka'?'inside':'outside';
  dlg.querySelectorAll('[data-cod-zone]').forEach(r=>{r.checked=r.value===want;});
  renderTotals();
 }

 async function open(trigger){
  lastTrigger=trigger;
  form.hidden=false;thanks.hidden=true;
  formError.hidden=true;
  const productForm=document.getElementById('ProductForm');
  const onProduct=!!productForm&&!!document.querySelector('[data-variants]');
  items=[];upsells=[];cartNote='';
  if(onProduct){
   mode='product';
   let variants=[];
   try{variants=JSON.parse(document.querySelector('[data-variants]').textContent||'[]');}catch(_){}
   const vid=Number(productForm.querySelector('[data-variant-id]')?.value);
   const v=variants.find(x=>x.id===vid)||variants[0];
   if(!v||!v.available){showToast('This item is unavailable');return;}
   const qty=Math.max(1,parseInt(productForm.querySelector('[name="quantity"]')?.value)||1);
   items=[{id:v.id,title:document.querySelector('.pdp h1')?.textContent.trim()||'',
    variant:v.title||'',image:(v.featured_image&&v.featured_image.src)||document.querySelector('.pdp__slide img')?.src||'',
    price:v.price,compare:v.compare_at_price||0,qty,editable:true}];
   render();prefill();
   if(typeof closeDrawer==='function')closeDrawer();
   dlg.showModal();
   loadUpsell(document.querySelector('[data-product-id]')?.dataset.productId);
  }else{
   mode='cart';
   let cart=null;
   try{const r=await ecoFetch('/cart.js',{headers:{'Accept':'application/json'}},6000);if(r.ok)cart=await r.json();}catch(_){}
   if(!cart||!cart.items||!cart.items.length){showToast('Your bag is empty');return;}
   cartNote=cart.note||'';
   items=cart.items.map(i=>({id:i.variant_id,title:i.product_title,variant:i.variant_title||'',
    image:i.image||'',price:i.final_price,compare:i.original_price||0,qty:i.quantity,editable:false}));
   render();prefill();
   if(typeof closeDrawer==='function')closeDrawer();
   dlg.showModal();
   loadUpsell(cart.items[0].product_id);
  }
  const firstEmpty=['name','phone','address','district','thana']
   .map(k=>form.elements[k]).find(el=>el&&!el.value);
  (firstEmpty||form.elements.name).focus({preventScroll:true});
 }

 document.addEventListener('click',e=>{
  const b=e.target.closest('[data-ecomate-cod-open]');
  if(!b||b.disabled)return;
  e.preventDefault();e.stopPropagation();
  open(b);
 },true);

 dlg.addEventListener('click',e=>{
  if(e.target===dlg){dlg.close();return;}
  if(e.target.closest('[data-cod-close]')){dlg.close();return;}
  const q=e.target.closest('[data-cod-qty]');
  if(q){
   const item=items[Number(q.dataset.codQtyIdx)];
   if(item){item.qty=Math.min(99,Math.max(1,item.qty+Number(q.dataset.codQty)));renderItems();renderTotals();syncPdpQty();}
  }
 });
 dlg.addEventListener('change',e=>{
  const check=e.target.closest('[data-cod-upsell-check]');
  if(check){upsells[Number(check.dataset.codUpsellCheck)].checked=check.checked;renderTotals();return;}
  if(e.target.matches('[data-cod-zone]'))renderTotals();
  if(e.target===form.elements.district)syncZoneFromDistrict();
 });
 dlg.addEventListener('input',e=>{
  const input=e.target.closest('[data-cod-qty-input]');
  if(input){
   const item=items[Number(input.dataset.codQtyInput)];
   if(item){item.qty=Math.min(99,Math.max(1,parseInt(input.value)||1));renderTotals();syncPdpQty();}
   return;
  }
  const field=e.target.closest('[name]');
  if(field)setFieldError(field.name,'');
 });
 function syncPdpQty(){
  if(mode!=='product'||!items[0])return;
  const q=document.getElementById('Quantity');
  if(q)q.value=items[0].qty;
 }
 dlg.addEventListener('close',()=>{if(lastTrigger)lastTrigger.focus({preventScroll:true});});

 function setFieldError(name,msg){
  const el=form.elements[name];
  const box=dlg.querySelector('[data-cod-error="'+name+'"]');
  if(el)el.setAttribute('aria-invalid',msg?'true':'false');
  if(box){box.textContent=msg;box.hidden=!msg;}
  return !msg;
 }
 function normalizePhone(raw){
  let p=String(raw||'')
   .replace(/[০-৯]/g,d=>String(d.charCodeAt(0)-0x09E6))
   .replace(/[\s\-()]/g,'');
  if(p.startsWith('+880'))p='0'+p.slice(4);
  else if(p.startsWith('880'))p='0'+p.slice(3);
  return p;
 }
 function validate(){
  const d={
   name:form.elements.name.value.trim(),
   phone:normalizePhone(form.elements.phone.value),
   address:form.elements.address.value.trim(),
   district:form.elements.district.value,
   thana:form.elements.thana.value.trim()
  };
  let firstBad=null;
  const check=(name,ok,msg)=>{if(!setFieldError(name,ok?'':msg)&&!firstBad)firstBad=form.elements[name];};
  check('name',d.name.length>=3,'Please enter your full name.');
  check('phone',/^01[3-9]\d{8}$/.test(d.phone),'Enter a valid mobile number, e.g. 01XXXXXXXXX.');
  check('address',d.address.length>=8,'Please enter your full address (house, road, area).');
  check('district',!!d.district,'Please select your district.');
  check('thana',d.thana.length>=2,'Please enter your thana / upazila.');
  if(firstBad){firstBad.focus();return null;}
  form.elements.phone.value=d.phone;
  return d;
 }

 function showThanks(customer,placed,orderRef){
  const sub=subtotal(),del=delivery(),total=sub+del;
  form.hidden=true;thanks.hidden=false;
  dlg.querySelector('[data-cod-thanks-title]').textContent=
   'Thank you, '+customer.name.split(' ')[0]+'!';
  dlg.querySelector('[data-cod-thanks-text]').textContent=placed
   ?('Your cash-on-delivery order'+(orderRef?' '+orderRef:'')+' is placed. '
     +(cfg.thankYouText||'')+' Please keep '+money(total)+' ready to pay on delivery.')
   :('Your details are saved. '+(cfg.thankYouText||'')
     +' One last step: complete your order at checkout, then pay '+money(total)+' in cash on delivery.');
  const lines=items.map(i=>'<div><dt>'+esc(i.title)+(i.variant&&i.variant!=='Default Title'?' ('+esc(i.variant)+')':'')+' × '+i.qty+'</dt><dd>'+money(i.price*i.qty)+'</dd></div>')
   .concat(upsells.filter(u=>u.checked).map(u=>'<div><dt>'+esc(u.title)+' × 1</dt><dd>'+money(u.price)+'</dd></div>'))
   .concat(['<div><dt>Delivery charge ('+(zone()==='inside'?'Inside':'Outside')+' Dhaka)</dt><dd>'+(del===0?'Free':money(del))+'</dd></div>',
            '<div class="cod-totals__grand"><dt>Total (pay on delivery)</dt><dd>'+money(total)+'</dd></div>',
            '<div><dt>Deliver to</dt><dd>'+esc(customer.address)+', '+esc(customer.thana)+', '+esc(customer.district)+'</dd></div>',
            '<div><dt>Mobile</dt><dd>'+esc(customer.phone)+'</dd></div>']);
  dlg.querySelector('[data-cod-thanks-summary]').innerHTML=lines.join('');
  dlg.querySelector('[data-cod-thanks-checkout]').hidden=placed;
  dlg.querySelector('.cod-popup__panel').scrollTop=0;
 }

 form.addEventListener('submit',async e=>{
  e.preventDefault();
  if(placing)return;
  const customer=validate();
  if(!customer)return;
  try{localStorage.setItem('eco-cod-details',JSON.stringify(customer));}catch(_){}
  placing=true;confirmBtn.disabled=true;confirmBtn.classList.add('is-pending');
  formError.hidden=true;
  const chosenUpsells=upsells.filter(u=>u.checked);
  const sub=subtotal(),del=delivery(),total=sub+del;
  try{
   if(cfg.endpoint){
    const r=await ecoFetch(cfg.endpoint,{method:'POST',
     headers:{'Content-Type':'application/json','Accept':'application/json'},
     body:JSON.stringify({
      customer:{name:customer.name,phone:customer.phone,address:customer.address,
       district:customer.district,thana:customer.thana},
      items:items.map(i=>({variant_id:i.id,quantity:i.qty,title:i.title,variant:i.variant,price:i.price}))
       .concat(chosenUpsells.map(u=>({variant_id:u.id,quantity:1,title:u.title,variant:u.variant,price:u.price}))),
      delivery_zone:zone(),delivery_charge:del,subtotal:sub,total:total,
      currency:window.Shopify?.currency?.active||'BDT',source:mode
     })},12000);
    let data=null;try{data=await r.json();}catch(_){}
    if(!r.ok||(data&&data.ok===false))throw new Error((data&&(data.message||data.error))||'Could not place the order. Please try again.');
    showThanks(customer,true,data&&(data.order_name||data.order_number||''));
    ecoDrawerDirty=true;
   }else{
    const toAdd=(mode==='product'?items.map(i=>({id:i.id,quantity:i.qty})):[])
     .concat(chosenUpsells.map(u=>({id:u.id,quantity:1})));
    if(toAdd.length){
     const {ok,data}=await ecoCartPost('/cart/add.js',{items:toAdd});
     if(!ok)throw new Error((data&&(data.description||data.message))||'Could not add the item to your bag.');
     ecoApplyCartSections(data);
    }
    const noteLines=['COD order','Name: '+customer.name,'Phone: '+customer.phone,
     'Address: '+customer.address+', '+customer.thana+', '+customer.district,
     'Delivery: '+(zone()==='inside'?'Inside':'Outside')+' Dhaka ('+(del===0?'Free':money(del))+')',
     'Total to collect: '+money(total)];
    const note=(cartNote&&!cartNote.includes('COD order')?cartNote+'\n':'')+noteLines.join('\n');
    const upd=await ecoCartPost('/cart/update.js',{
     attributes:{'Payment':'Cash on delivery','Customer name':customer.name,
      'Phone':customer.phone,'Address':customer.address,'District':customer.district,
      'Thana':customer.thana,'Delivery zone':(zone()==='inside'?'Inside':'Outside')+' Dhaka'},
     note:note});
    if(!upd.ok)throw new Error('Could not save your details. Please try again.');
    ecoApplyCartSections(upd.data);
    const badge=document.querySelector('.cart-count');
    if(badge&&toAdd.length)ecoBadge(toAdd.reduce((s,i)=>s+i.quantity,0));
    showThanks(customer,false,'');
   }
  }catch(err){
   formError.textContent=err.message||'Something went wrong. Please try again.';
   formError.hidden=false;
  }
  placing=false;confirmBtn.disabled=false;confirmBtn.classList.remove('is-pending');
  renderTotals();
 });
})();
