/* Mini Manager: «How to cite» on the article page: another style, copy, and the files for EndNote and the like, all from what the page already carries. */
(function () {
  function start(box) {
    var src = box.querySelector('.miniHc__data'), d;
    try { d = JSON.parse(src ? src.textContent : JSON.stringify(window.MINI_HC)); } catch (e) { return; }
    if (!d || box.dataset.ready) return;
    box.dataset.ready = '1';
    var out = box.querySelector('#citationOutput'), sel = box.querySelector('select');
    [].forEach.call(box.querySelectorAll('.miniHc__bar,.miniHc__files'), function (x) { x.hidden = false; });
    if (sel) {
      sel.addEventListener('change', function () { if (d.styles[sel.value]) out.innerHTML = d.styles[sel.value]; });
      if (d.styles[sel.value]) out.innerHTML = d.styles[sel.value]; // «back» in the browser keeps the choice of the list
    }
    box.addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (!b) return;
      if (b.hasAttribute('data-copy')) copy(b, out);
      else if (d.files[b.dataset.file]) {
        var a = document.createElement('a'), u = URL.createObjectURL(new Blob([d.files[b.dataset.file] + '\n'], { type: 'text/plain;charset=utf-8' }));
        a.href = u; a.download = d.name + '.' + (d.ext[b.dataset.file] || 'txt');
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(u); }, 5000);
      }
    });
  }
  function copy(b, out) {
    var t = out.innerText.replace(/\s+/g, ' ').trim(), old = b.dataset.old || (b.dataset.old = b.textContent);
    function done() { b.textContent = b.dataset.done; setTimeout(function () { b.textContent = old; }, 1800); }
    function byHand() { // also where the site has no https
      var x = document.createElement('textarea');
      x.value = t; x.style.cssText = 'position:fixed;opacity:0'; document.body.appendChild(x); x.select();
      try { if (document.execCommand('copy')) done(); } catch (e) { /* the text can still be marked by hand */ }
      x.remove();
    }
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(t).then(done, byHand); else byHand();
  }
  function all() { [].forEach.call(document.querySelectorAll('.miniHc'), start); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', all); else all();
})();
