/* Mini Manager: options for readers on every public page, and repairs of the page (classes/Accessibility.php). */
(function () {
  'use strict';
  var C = window.MINI_A11Y || {}, U = C.ui || {}, D = document, R = D.documentElement, KEY = 'miniA11y';
  function st() { try { return JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { return {}; } }
  function save(s) { try { localStorage.setItem(KEY, JSON.stringify(s)); } catch (e) {} }
  var S = st(), gl = null; // gl: the reading line, made by the first apply()
  function apply() {
    var z = Math.max(-2, Math.min(4, S.size || 0));
    size(z);
    ['contrast', 'spacing', 'links', 'motion'].forEach(function (k) { R.classList.toggle('miniAx-' + k, !!S[k]); });
    R.classList.toggle('miniAx-big', z > 0);
    guide(!!S.guide);
    var p = D.getElementById('miniAxPanel');
    if (p) {
      p.querySelectorAll('[data-k]').forEach(function (b) { b.setAttribute('aria-pressed', S[b.getAttribute('data-k')] ? 'true' : 'false'); });
      var o = p.querySelector('.miniAxP__z'); if (o) { o.textContent = (100 + z * 12.5) + '%'; }
    }
  }
  /* Themes that count in rem follow the size of the page. Others (Bootstrap 3) count in px: there the parts of the page are enlarged themselves. */
  function size(z) {
    R.style.fontSize = '';
    var b = D.body, parts = b ? [].filter.call(b.children, function (e) { return !/^(SCRIPT|STYLE|LINK)$/.test(e.tagName) && !/miniAx|miniPdf/.test(e.className); }) : [];
    parts.forEach(function (e) { if (e.miniZ) { e.style.zoom = ''; e.miniZ = 0; } });
    if (!z) { return; }
    var p = b && (D.querySelector('main p, .pkp_structure_main p, main a, .pkp_structure_main a') || D.querySelector('p, a')), was = p && parseFloat(getComputedStyle(p).fontSize);
    R.style.fontSize = (100 + z * 12.5) + '%';
    if (p && Math.abs(parseFloat(getComputedStyle(p).fontSize) - was) < .2) {
      R.style.fontSize = '';
      parts.forEach(function (e) { e.style.zoom = 1 + z * .125; e.miniZ = 1; });
    }
  }
  apply(); // early, before paint where possible

  function mv(e) { if (gl) { gl.style.top = (e.clientY - 18) + 'px'; } }
  function guide(on) {
    if (on && !gl && D.body) { gl = D.createElement('div'); gl.className = 'miniAxGuide'; gl.setAttribute('aria-hidden', 'true'); D.body.appendChild(gl); D.addEventListener('mousemove', mv); }
    if (!on && gl) { gl.remove(); gl = null; D.removeEventListener('mousemove', mv); }
  }

  function txt(el) { return ((el.textContent || '') + (el.getAttribute('aria-label') || '') + (el.getAttribute('title') || '')).trim(); }
  function fixes() {
    if (!R.getAttribute('lang') && C.lang) { R.setAttribute('lang', C.lang); }
    if (!R.getAttribute('dir')) { R.setAttribute('dir', C.rtl ? 'rtl' : 'ltr'); }
    var main = D.querySelector('main, [role=main], .pkp_structure_main, #main');
    if (main) {
      if (!main.id) { main.id = 'miniAxMain'; }
      if (!main.getAttribute('role') && main.tagName !== 'MAIN') { main.setAttribute('role', 'main'); }
      if (!main.hasAttribute('tabindex')) { main.setAttribute('tabindex', '-1'); }
      var has = [].some.call(D.querySelectorAll('a[href^="#"]'), function (a) { return /skip|main|content|محتوى|تخط/i.test(a.textContent + a.className); }); // the theme has one
      if (!has) {
        var sk = D.createElement('a'); sk.className = 'miniAxSkip'; sk.href = '#' + main.id; sk.textContent = U.skip || 'Skip to content';
        D.body.insertBefore(sk, D.body.firstChild);
      }
    }
    D.querySelectorAll('img:not([alt])').forEach(function (i) {
      var f = i.closest('a'), t = f ? txt(f) : '';
      i.setAttribute('alt', (f && t) ? '' : (i.getAttribute('title') || ''));
    });
    D.querySelectorAll('a[href]').forEach(function (a) {
      if (txt(a)) { return; }
      var im = a.querySelector('img[alt]:not([alt=""])'); if (im) { return; }
      var h = a.getAttribute('href') || '', l = U.link || 'Link';
      if (/search/i.test(h)) { l = U.search || l; }
      else {
        try {
          var u = new URL(h, location.href);
          l = u.host !== location.host ? u.hostname.replace(/^www\./, '') : (u.pathname.split('/').filter(Boolean).pop() || l);
        } catch (e) {}
      }
      a.setAttribute('aria-label', l);
    });
    D.querySelectorAll('button').forEach(function (b) {
      if (txt(b) || b.getAttribute('aria-labelledby') || b.querySelector('img[alt]:not([alt=""])')) { return; }
      var c = (b.className || '') + ' ' + (b.getAttribute('data-target') || '');
      b.setAttribute('aria-label', /nav|menu|toggle/i.test(c) ? (U.menu || 'Menu') : /search/i.test(c) ? (U.search || 'Search') : (U.button || 'Button'));
    });
    D.querySelectorAll('input:not([type=hidden]):not([type=submit]):not([type=button]), select, textarea').forEach(function (f) {
      if (f.getAttribute('aria-label') || f.getAttribute('aria-labelledby') || f.closest('label') || (f.id && D.querySelector('label[for="' + f.id + '"]'))) { return; }
      var l = f.getAttribute('placeholder') || f.getAttribute('title') || (/query|search/i.test(f.name || '') ? (U.search || 'Search') : f.name);
      if (l) { f.setAttribute('aria-label', l); }
    });
    var vp = D.querySelector('meta[name=viewport]');
    if (vp && /user-scalable\s*=\s*(no|0)|maximum-scale\s*=\s*1(\.0)?\b/i.test(vp.content)) { vp.content = 'width=device-width, initial-scale=1'; }
  }

  function el(tag, cls, html) { var e = D.createElement(tag); if (cls) { e.className = cls; } if (html != null) { e.textContent = html; } return e; }
  function toolbar() {
    var side = C.side === 'left' || C.side === 'right' ? C.side : (C.rtl ? 'left' : 'right');
    var btn = el('button', 'miniAxBtn miniAxBtn--' + side);
    btn.type = 'button'; btn.setAttribute('aria-expanded', 'false'); btn.setAttribute('aria-controls', 'miniAxPanel'); btn.setAttribute('aria-label', U.open || 'Accessibility');
    btn.innerHTML = '<svg viewBox="0 0 24 24" width="26" height="26" aria-hidden="true" focusable="false"><circle cx="12" cy="4" r="2" fill="currentColor"/><path d="M4 8.5c2.7.8 5.3 1.2 8 1.2s5.3-.4 8-1.2M12 9.7V15m0 0l-3 6m3-6l3 6" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    var p = el('div', 'miniAxP miniAxP--' + side); p.id = 'miniAxPanel'; p.setAttribute('role', 'dialog'); p.setAttribute('aria-modal', 'false'); p.setAttribute('aria-labelledby', 'miniAxPT'); p.hidden = true;
    p.setAttribute('dir', C.rtl ? 'rtl' : 'ltr');
    var hd = el('div', 'miniAxP__hd'), h = el('h2', 'miniAxP__t', U.title || 'Accessibility options'); h.id = 'miniAxPT';
    var x = el('button', 'miniAxP__x', '×'); x.type = 'button'; x.setAttribute('aria-label', U.close || 'Close');
    hd.appendChild(h); hd.appendChild(x); p.appendChild(hd);
    var row = el('div', 'miniAxP__size'), lb = el('span', '', U.size || 'Text size');
    var m = el('button', 'miniAxP__b', 'A−'); m.type = 'button'; m.setAttribute('aria-label', U.smaller || 'Smaller');
    var o = el('output', 'miniAxP__z', '100%'); o.setAttribute('aria-live', 'polite');
    var pl = el('button', 'miniAxP__b', 'A+'); pl.type = 'button'; pl.setAttribute('aria-label', U.bigger || 'Larger');
    row.appendChild(lb); row.appendChild(m); row.appendChild(o); row.appendChild(pl); p.appendChild(row);
    m.onclick = function () { S.size = Math.max(-2, (S.size || 0) - 1); save(S); apply(); };
    pl.onclick = function () { S.size = Math.min(4, (S.size || 0) + 1); save(S); apply(); };
    var g = el('div', 'miniAxP__grid');
    [['contrast', U.contrast], ['spacing', U.spacing], ['links', U.links], ['motion', U.motion], ['guide', U.guide]].forEach(function (k) {
      var b = el('button', 'miniAxP__tg', k[1] || k[0]); b.type = 'button'; b.setAttribute('data-k', k[0]); b.setAttribute('aria-pressed', 'false');
      b.onclick = function () { S[k[0]] = !S[k[0]]; save(S); apply(); };
      g.appendChild(b);
    });
    p.appendChild(g);
    var ft = el('div', 'miniAxP__ft'), rs = el('button', 'miniAxP__reset', U.reset || 'Reset'); rs.type = 'button';
    rs.onclick = function () { S = {}; save(S); apply(); };
    ft.appendChild(rs);
    if (C.statement) { var a = el('a', 'miniAxP__st', U.statement || 'Accessibility statement'); a.href = C.statement; ft.appendChild(a); }
    p.appendChild(ft);
    function open(v) { p.hidden = !v; btn.setAttribute('aria-expanded', v ? 'true' : 'false'); if (v) { m.focus(); } }
    btn.onclick = function () { open(p.hidden); };
    x.onclick = function () { open(false); btn.focus(); };
    D.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !p.hidden) { open(false); btn.focus(); } });
    D.addEventListener('click', function (e) { if (!p.hidden && !p.contains(e.target) && !btn.contains(e.target)) { open(false); } });
    D.body.appendChild(btn); D.body.appendChild(p);
    apply();
  }

  function init() {
    if (window.OJSM_A11Y) { return; } // the full manager has its own button
    if (C.fixes) { R.classList.add('miniAx-fix'); try { fixes(); } catch (e) {} }
    if (C.toolbar) { toolbar(); } else { apply(); }
  }
  if (D.readyState === 'loading') { D.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
