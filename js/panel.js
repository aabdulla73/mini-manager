/* Mini Manager: the settings of a tool open under it on the first page, in a frame that shows the page of the tool without the menus of OJS.
   Without this script, in an old browser, or where the hosting forbids frames, «Settings» leads to that page as before. */
(function () {
  function start(root) {
    var w = JSON.parse(root.dataset.words), all = [];
    function el(tag, cls, text) { var e = document.createElement(tag); e.className = cls; if (text) e.textContent = text; return e; }
    function button(cls, text, act) { var b = el('button', 'miniH__btn' + cls, text); b.type = 'button'; b.addEventListener('click', act); return b; }

    [].forEach.call(root.querySelectorAll('.miniP__open'), function (link, n) {
      var card = link.closest('.miniH__tool'), box, wait, frame, foot, ask, shut, choice, note, seen, dirty = false, edited = null, next = null, saving = false, posted = false, timer = 0, worked = false;
      var me = { close: close, isOpen: isOpen, isDirty: function () { return dirty; } };
      all.push(me);
      note = card.querySelector('.miniP__say'); // what the last press on the switch did
      link.setAttribute('role', 'button'); link.setAttribute('aria-expanded', 'false');

      function isOpen() { return !!box && !box.hidden; }
      function doc() { try { return frame.contentDocument; } catch (e) { return null; } }
      function tell(text) { if (!note) { note = el('p', 'miniP__say'); note.setAttribute('role', 'status'); card.querySelector('.miniH__top').after(note); } note.classList.remove('is-err'); note.textContent = text; note.hidden = !text; }
      function fit() { var d = doc(), b = d && d.querySelector('.miniEd'); if (b && !box.hidden) frame.style.height = Math.ceil(b.getBoundingClientRect().height) + 4 + 'px'; }

      function build() {
        box = el('div', 'miniP'); box.id = 'miniP' + n; box.setAttribute('role', 'region'); box.setAttribute('aria-label', card.querySelector('h2').textContent + ': ' + link.textContent);
        wait = el('p', 'miniP__wait', w.load); wait.setAttribute('role', 'status');
        frame = el('iframe', 'miniP__frame'); frame.title = box.getAttribute('aria-label'); frame.hidden = true;
        foot = el('div', 'miniP__foot'); ask = el('span', 'miniP__ask'); shut = button('', w.close, function () { leave(close); });
        choice = [button(' is-main', w.save, save), button('', w.drop, function () { var f = next; dirty = false; quiet(); if (f) f(); }), button('', w.stay, quiet)];
        ask.setAttribute('role', 'alert'); foot.append(ask, shut); choice.forEach(function (b) { foot.append(b); });
        box.append(wait, frame, foot); card.querySelector('.miniH__top').after(box); link.setAttribute('aria-controls', box.id);
        quiet(); frame.addEventListener('load', loaded); frame.src = link.href;
      }
      function question(on) { foot.classList.toggle('is-ask', on); ask.textContent = on ? w.ask : ''; ask.hidden = !on; shut.hidden = on; choice.forEach(function (b) { b.hidden = !on; }); }
      function quiet() { next = null; question(false); }
      /* Go on with what was asked, but never over changes that are not saved. */
      function leave(then) { if (!dirty) return then(); next = then; question(true); choice[0].focus(); }
      function save() {
        var d = doc(), b = d && d.querySelector('button[name=act]:is([value=save],[value=rules],[value=look],[value=over])');
        if (!b) return;
        if (b.form.checkValidity()) b.click(); else { quiet(); b.form.reportValidity(); }
      }
      function open() {
        all.forEach(function (o) { if (o !== me && o.isOpen() && !o.isDirty()) o.close(true); });
        if (!box) build(); else box.hidden = false;
        tell(''); worked = false; link.setAttribute('aria-expanded', 'true'); fit(); card.scrollIntoView({ block: 'start', behavior: 'smooth' });
      }
      function close(still) {
        box.hidden = true; quiet(); link.setAttribute('aria-expanded', 'false');
        if (still !== true) { card.scrollIntoView({ block: 'nearest' }); link.focus({ preventScroll: true }); }
        if (!running()) { drop(); return; }
        tell(w.work); worked = true; timer = setInterval(function () { // the search goes on in the hidden frame
          if (isOpen()) { clearInterval(timer); return; }
          var d = doc(), s = d && d.querySelector('#miniRelSay,#miniRlSay');
          if (running()) tell(w.work + ' ' + (s ? s.textContent : ''));
          else if (s && s.textContent && d.readyState === 'complete' && worked) { clearInterval(timer); tell(s.textContent); }
        }, 700);
      }
      /* The next opening begins with the page as it is then. */
      function drop() { clearInterval(timer); box.remove(); box = null; dirty = false; seen = null; }
      function running() { var d = doc(), b = d && d.querySelector('#miniRelBar,#miniRlBar'); return !!b && !b.hidden; }

      function loaded() {
        var d = doc();
        if (!box || (d && d.location.href === 'about:blank')) return;
        // no settings in the frame: frames are forbidden, the sign-in is over, or the tool was turned off elsewhere
        if (posted && d && !d.querySelector('.miniEd')) { // the sign-in ended meanwhile: never let it look like saved
          posted = saving = dirty = false; quiet(); frame.hidden = true; wait.hidden = false; wait.textContent = w.lost; if (box.hidden) { drop(); tell(w.lost); } return;
        }
        if (!d || !d.querySelector('.miniEd') || d.querySelector('.miniH')) { dirty = false; location.href = d && d.querySelector('.miniH') ? location.pathname : link.href; return; }
        var bad = d.querySelector('p[role=status].miniEd__err, .miniTcA > div.miniEd__warn'), good = d.querySelector('.miniEd__ok'), then = next, done = saving && good && !bad, first = !seen;
        wait.hidden = true; frame.hidden = false; dirty = !!d.querySelector('.miniEd__warnTxt'); edited = dirty && (d.querySelector('button[value=rules],button[value=look]') || {}).form || null; seen = d; saving = false; quiet();
        if (posted) refresh();
        if (box.hidden) { posted = false; if (worked) { clearInterval(timer); worked = false; var ill = d.querySelector('#miniRelGo,#miniRlGo') && d.querySelector('.miniEd .miniEd__err'); tell(ill ? ill.textContent : w.done); drop(); } return; }
        if (done && (then || !d.querySelector('button[name=act][value=over]'))) {
          posted = false;
          if (then && then !== close) { then(); } else { close(); tell(w.saved); }
          return;
        }
        fit(); new frame.contentWindow.ResizeObserver(fit).observe(d.querySelector('.miniEd'));
        var mark = d.location.hash.length > 1 && d.getElementById(d.location.hash.slice(1));
        if (mark) mark.scrollIntoView({ block: 'center' }); else if (!first && posted) box.scrollIntoView({ block: 'nearest' }), card.scrollIntoView({ block: 'start' });
        posted = false;
        ['input', 'change'].forEach(function (t) { d.addEventListener(t, function (e) { if (e.isTrusted !== false && e.target.form && e.target.form.method === 'post' && e.target.name) { dirty = true; edited = e.target.form; } }); });
        frame.contentWindow.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
        d.addEventListener('submit', function (e) {
          var a = e.submitter && e.submitter.value, form = e.target, by = e.submitter;
          if (dirty && edited && edited !== form) { // another form of the page: what was changed in the first one would be gone
            e.preventDefault(); leave(function () { if (doc() === d) form.requestSubmit(by); }); return;
          }
          if (e.target.method === 'post') posted = true; saving = /^(save|rules|look|over)$/.test(a || ''); dirty = false; });
        d.addEventListener('click', function (e) {
          var a = e.target.closest && e.target.closest('a[href]');
          if (!a || a.target || e.ctrlKey || e.metaKey || e.shiftKey) return;
          if (a.pathname !== d.location.pathname) { a.target = '_blank'; a.rel = 'noopener'; return; } // another page: beside this one
          if (dirty && a.getAttribute('href').charAt(0) !== '#') { e.preventDefault(); leave(function () { frame.contentWindow.location.href = a.href; }); }
        });
      }
      /* An old plugin may have been turned off in the settings: say on this page what is true now. */
      function refresh() {
        fetch(location.pathname, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (t) {
          var d = new DOMParser().parseFromString(t, 'text/html');
          var pairs = [['#old-plugins']], id = '#' + card.id, was = card.querySelector('.miniH__old'), now = d.querySelector(id + ' .miniH__old');
          pairs.forEach(function (p) { var a = root.querySelector(p[0]), b = d.querySelector(p[0]); if (a && b) a.replaceWith(document.importNode(b, true)); });
          if (!d.querySelector(id)) return;
          if (was && now) was.replaceWith(document.importNode(now, true)); else if (was) was.remove(); else if (now) card.querySelector('.miniH__ba').after(document.importNode(now, true));
        }).catch(function () { /* the next visit shows it */ });
      }

      function toggle(e) { if (e.ctrlKey || e.metaKey || e.shiftKey || e.button) return; e.preventDefault(); if (isOpen()) leave(close); else { clearInterval(timer); open(); } }
      link.addEventListener('click', toggle);
      link.addEventListener('keydown', function (e) { if (e.key === ' ') toggle(e); });
    });
    window.addEventListener('beforeunload', function (e) { if (all.some(function (o) { return o.isDirty(); })) { e.preventDefault(); e.returnValue = ''; } });
  }
  /* A switch loads the page again: its card stays where it was in the window, and so does the keyboard. */
  function stay() {
    var root = document.querySelector('.miniH'), key = 'miniHAt', was = null;
    if (!root) return;
    try { was = JSON.parse(sessionStorage.getItem(key)); sessionStorage.removeItem(key); } catch (e) { /* the address leads to the card anyway */ }
    var card = was && location.hash === '#' + was.id && document.getElementById(was.id);
    if (card) {
      window.scrollBy({ top: card.getBoundingClientRect().top - was.top, behavior: 'instant' });
      if (was.key) { var b = card.querySelector('.miniH__sw'); if (b) b.focus({ preventScroll: true }); }
    }
    root.addEventListener('submit', function (e) {
      var c = e.target.closest('.miniH__tool,.miniH__look'), b = e.submitter;
      if (c) try { sessionStorage.setItem(key, JSON.stringify({ id: c.id, top: c.getBoundingClientRect().top, key: !!b && b.matches(':focus-visible') })); } catch (x) { /* see above */ }
    });
  }
  function begin() { stay(); var r = document.querySelector('.miniH[data-words]'); /* css/pages.css hides the menus with :has */ if (r && window.CSS && CSS.supports('selector(:has(*))')) start(r); }
  /* after Vue has put the page together */
  if (document.readyState === 'complete') begin(); else window.addEventListener('load', begin);
})();
