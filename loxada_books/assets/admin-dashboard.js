(function(){
 'use strict';
 var panel=document.querySelector('[data-chart-tabs]');if(!panel)return;
 var tabs=[].slice.call(panel.querySelectorAll('.dash-tab')),views=panel.querySelectorAll('.chart-view'),sums=panel.querySelectorAll('.chart-sum'),box=panel.querySelector('.chart-box'),tip=panel.querySelector('.chart-tip');
 function show(range){
  tabs.forEach(function(t){t.setAttribute('aria-selected',String(t.getAttribute('data-range')===range));});
  [].forEach.call(views,function(v){v.hidden=v.getAttribute('data-range')!==range;});
  [].forEach.call(sums,function(s){s.hidden=s.getAttribute('data-range')!==range;});
  hide();
 }
 function hide(){if(tip)tip.hidden=true;[].forEach.call(panel.querySelectorAll('.dot.is-active'),function(d){d.classList.remove('is-active');});}
 tabs.forEach(function(t){t.addEventListener('click',function(){show(t.getAttribute('data-range'));});});
 tabs.forEach(function(t,i){t.addEventListener('keydown',function(e){var n=e.key==='ArrowRight'?i+1:e.key==='ArrowLeft'?i-1:null;if(n===null)return;e.preventDefault();var x=tabs[(n+tabs.length)%tabs.length];x.focus();show(x.getAttribute('data-range'));});});
 function showTip(hit){
  var dot=hit.previousElementSibling;hide();if(dot)dot.classList.add('is-active');
  tip.innerHTML='<b>'+hit.getAttribute('data-label')+'</b><span>'+hit.getAttribute('data-value')+' · '+hit.getAttribute('data-orders')+' paid order'+(hit.getAttribute('data-orders')==='1'?'':'s')+'</span>';
  tip.hidden=false;
  var b=box.getBoundingClientRect(),c=(dot||hit).getBoundingClientRect(),x=c.left+c.width/2-b.left,y=c.top-b.top-10,half=tip.offsetWidth/2;
  x=Math.max(half+4,Math.min(b.width-half-4,x));tip.style.left=x+'px';tip.style.top=Math.max(y,tip.offsetHeight+4)+'px';
 }
 box.addEventListener('mouseover',function(e){if(e.target.classList&&e.target.classList.contains('hit'))showTip(e.target);});
 box.addEventListener('focusin',function(e){if(e.target.classList&&e.target.classList.contains('hit'))showTip(e.target);});
 box.addEventListener('mouseleave',hide);box.addEventListener('focusout',hide);
})();
