(function(){
 'use strict';
 var body=document.body,mq=window.matchMedia('(max-width:1000px)');
 var toggle=document.querySelector('.nav-toggle'),closeBtn=document.querySelector('.sidebar-close'),backdrop=document.querySelector('.nav-backdrop'),sidebar=document.getElementById('sidebar');
 function store(v){try{localStorage.setItem('loxada-nav',v);}catch(e){}}
 function read(){try{return localStorage.getItem('loxada-nav');}catch(e){return null;}}
 function setOpen(open){
  if(mq.matches){body.classList.toggle('nav-open',open);if(backdrop)backdrop.hidden=!open;}
  else{body.classList.toggle('nav-collapsed',!open);store(open?'open':'collapsed');}
  if(toggle){toggle.setAttribute('aria-expanded',String(open));toggle.setAttribute('aria-label',open?'Close navigation':'Open navigation');}
 }
 function isOpen(){return mq.matches?body.classList.contains('nav-open'):!body.classList.contains('nav-collapsed');}
 if(!mq.matches&&read()==='collapsed')body.classList.add('nav-collapsed');
 if(toggle)toggle.addEventListener('click',function(){setOpen(!isOpen());});
 if(closeBtn)closeBtn.addEventListener('click',function(){setOpen(false);});
 if(backdrop)backdrop.addEventListener('click',function(){setOpen(false);});
 if(sidebar)sidebar.querySelectorAll('a').forEach(function(a){a.addEventListener('click',function(){if(mq.matches)setOpen(false);});});
 var onMq=function(){body.classList.remove('nav-open');if(backdrop)backdrop.hidden=true;if(!mq.matches&&read()==='collapsed')body.classList.add('nav-collapsed');if(mq.matches)body.classList.remove('nav-collapsed');};
 if(mq.addEventListener)mq.addEventListener('change',onMq);else if(mq.addListener)mq.addListener(onMq);
 if(mq.matches)body.classList.remove('nav-collapsed');

 var triggers=[].slice.call(document.querySelectorAll('.menu-trigger'));
 function closeMenus(){triggers.forEach(function(b){b.setAttribute('aria-expanded','false');var m=document.getElementById(b.getAttribute('aria-controls'));if(m)m.hidden=true;});}
 triggers.forEach(function(b){b.addEventListener('click',function(e){e.stopPropagation();var was=b.getAttribute('aria-expanded')==='true';closeMenus();if(!was){var m=document.getElementById(b.getAttribute('aria-controls'));if(m){m.hidden=false;b.setAttribute('aria-expanded','true');var f=m.querySelector('a,button');if(f)f.focus();}}});});
 document.addEventListener('click',function(e){if(!e.target.closest('.menu-wrap'))closeMenus();});
 document.addEventListener('keydown',function(e){if(e.key==='Escape'){var o=triggers.filter(function(b){return b.getAttribute('aria-expanded')==='true';})[0];closeMenus();if(o)o.focus();if(mq.matches&&body.classList.contains('nav-open'))setOpen(false);}});

 var top=document.querySelector('.topbar');
 function onScroll(){if(top)top.classList.toggle('scrolled',window.scrollY>8);}
 onScroll();window.addEventListener('scroll',onScroll,{passive:true});

 document.addEventListener('click',function(event){
  var pt=event.target.closest('.password-toggle');
  if(pt){var input=pt.parentElement.querySelector('input');if(input){var reveal=input.type==='password';input.type=reveal?'text':'password';pt.textContent=reveal?'Hide':'Show';pt.setAttribute('aria-label',reveal?'Hide password':'Show password');pt.setAttribute('aria-pressed',String(reveal));}}
  var tc=event.target.closest('.toast-close');if(tc){var t=tc.closest('.toast');if(t)t.remove();}
  var sc=event.target.closest('[data-scroll]');
  if(sc){var row=document.querySelector(sc.getAttribute('data-scroll'));if(row){var atEnd=row.scrollLeft+row.clientWidth>=row.scrollWidth-4;row.scrollBy({left:atEnd?-row.scrollWidth:row.clientWidth*.9,behavior:'smooth'});}}
 });
 document.querySelectorAll('.toast').forEach(function(t){setTimeout(function(){t.classList.add('toast-leaving');setTimeout(function(){t.remove();},220);},6500);});

 /* ---- shop: product page (edition / price / quantity) ---- */
 var peso=function(n){return '\u20b1'+Number(n).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});};
 var prod=document.querySelector('[data-shop-product]');
 if(prod){
  var qtyIn=prod.querySelector('[data-qty] input'),stepBtns=prod.querySelectorAll('[data-step]'),priceEl=document.getElementById('spPrice'),stockEl=document.getElementById('spStock'),shipEl=document.getElementById('spShip');
  var physPrice=parseFloat(prod.dataset.physPrice)||0,digPrice=parseFloat(prod.dataset.digPrice)||0,stock=parseInt(prod.dataset.stock,10)||0;
  var clamp=function(){var max=prod.querySelector('input[name=edition]:checked')&&prod.querySelector('input[name=edition]:checked').value==='digital'?1:Math.max(1,Math.min(50,stock));var v=parseInt(qtyIn.value,10);if(isNaN(v)||v<1)v=1;if(v>max)v=max;qtyIn.value=v;qtyIn.max=max;stepBtns.forEach(function(b){b.disabled=max===1;});};
  var sync=function(){var c=prod.querySelector('input[name=edition]:checked');if(!c){clamp();return;}var dig=c.value==='digital';
   if(priceEl)priceEl.textContent=peso(dig?digPrice:physPrice);
   if(stockEl)stockEl.textContent=dig?'Digital copy \u00b7 1 per account':stock+' pieces available';
   if(shipEl)shipEl.textContent=dig?'Instant digital access once payment is confirmed':'Free shipping \u00b7 Cash on Delivery available';
   qtyIn.readOnly=dig;if(dig)qtyIn.value=1;clamp();};
  stepBtns.forEach(function(b){b.addEventListener('click',function(){qtyIn.value=(parseInt(qtyIn.value,10)||1)+parseInt(b.dataset.step,10);clamp();});});
  qtyIn.addEventListener('change',clamp);
  prod.querySelectorAll('input[name=edition]').forEach(function(r){r.addEventListener('change',sync);});
  sync();
 }

 /* ---- shop: cart totals + select all ---- */
 var cart=document.querySelector('[data-cart]');
 if(cart){
  var boxes=function(){return [].slice.call(cart.querySelectorAll('input[name="sel[]"]:not(:disabled)'));};
  var alls=[].slice.call(cart.querySelectorAll('[data-select-all]'));
  var upd=function(){var n=0,t=0;boxes().forEach(function(b){if(b.checked){n++;t+=parseFloat(b.dataset.line)||0;}});
   cart.querySelector('[data-count]').textContent=n;cart.querySelector('[data-plural]').textContent=n===1?'':'s';cart.querySelector('[data-total]').textContent=peso(t);
   cart.querySelector('[data-checkout]').disabled=n===0;var every=boxes().length>0&&boxes().every(function(b){return b.checked;});alls.forEach(function(a){a.checked=every;});};
  alls.forEach(function(a){a.addEventListener('change',function(){boxes().forEach(function(b){b.checked=a.checked;});upd();});});
  cart.addEventListener('change',function(e){if(e.target.name==='sel[]')upd();});
  upd();
 }

 /* ---- shop: checkout payment highlight ---- */
 document.querySelectorAll('.pay-opt input').forEach(function(r){r.addEventListener('change',function(){document.querySelectorAll('.pay-opt').forEach(function(l){l.classList.toggle('is-selected',l.querySelector('input').checked);});});});
})();
