(function(f){ // the reader chooses the look of the keyword cloud; the choice stays in this browser and is sent nowhere
var L=JSON.parse(f.dataset.looks),K='miniKwLook'+f.dataset.j,ul=f.querySelector('ul'),li=[].slice.call(ul.children).sort(function(p,q){return (p.dataset.i||0)-(q.dataset.i||0)}),b=document.createElement('div');
function show(x){f.className=f.className.replace(/\bis-\w+/,'is-'+x);
(x==='bars'?li.slice().sort(function(p,q){return q.querySelector('small').textContent-p.querySelector('small').textContent}):li).forEach(function(e){ul.appendChild(e)});
[].forEach.call(b.children,function(e){e.setAttribute('aria-pressed',e.value===x)})}
b.className='miniKw__pick';b.setAttribute('role','group');b.setAttribute('aria-label',f.dataset.pick);
Object.keys(L).forEach(function(x){var e=document.createElement('button');e.type='button';e.value=x;e.title=L[x];e.setAttribute('aria-label',L[x]);e.className='is-'+x;
e.onclick=function(){show(x);try{localStorage.setItem(K,x)}catch(z){}};b.appendChild(e)});f.appendChild(b);
var s=null;try{s=localStorage.getItem(K)}catch(z){}show(s&&L[s]?s:f.dataset.look)
})(document.currentScript.previousElementSibling);
