/* Mini Manager: suggestions from ROR (Research Organization Registry) while an affiliation is typed.
   Runs in the browser of the user; only the typed text goes to api.ror.org. As with every request between sites, that service also sees the address of the site (https://example.org), but not which page. */
(function () {
  'use strict';
  if (window.miniRorOn) return;
  window.miniRorOn = 1;
  var C = window.MINI_ROR || {}, box = null, list, foot, timer = 0, current = null, seq = 0, at = -1, kept = Object.create(null);
  function isAff(el) {
    // the contributor form of OJS 3.5 has a list of its own (role=combobox)
    return !!el && el.tagName === 'INPUT' && !/^(hidden|checkbox|radio)$/.test(el.type) && el.getAttribute('role') !== 'combobox' && /affiliation/i.test((el.name || '') + ' ' + (el.id || ''));
  }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; }
  function close() { seq++; clearTimeout(timer); at = -1; if (box) box.hidden = true; if (current) { current.removeAttribute('aria-activedescendant'); current.removeAttribute('aria-controls'); } }
  function build() {
    if (box) return;
    box = el('div', 'miniRor'); list = el('ul'); foot = el('p');
    list.id = 'miniRorList'; list.setAttribute('role', 'listbox'); foot.setAttribute('role', 'status');
    box.append(list, foot); box.hidden = true;
    box.addEventListener('mousedown', function (e) { e.preventDefault(); var li = e.target.closest('li'); if (li) choose(li); });
  }
  function place(f) {
    (f.closest('dialog,[role=dialog]') || f.closest('.miniEd') || document.body).appendChild(box);
    box.hidden = false;
    box.style.width = Math.max(f.offsetWidth, 300) + 'px';
    box.style.top = box.style.left = '0px';
    var r = f.getBoundingClientRect(), b = box.getBoundingClientRect(), rtl = getComputedStyle(f).direction === 'rtl', x = rtl ? r.right - b.width : r.left;
    x = Math.max(8, Math.min(x, document.documentElement.clientWidth - b.width - 8));
    box.style.left = x - b.left + 'px'; box.style.top = r.bottom + 2 - b.top + 'px'; // measured: its place may lie in a moved box
  }
  function choose(li) {
    var f = current, set = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value').set;
    set.call(f, li.dataset.name);
    f.dispatchEvent(new Event('input', { bubbles: true })); f.dispatchEvent(new Event('change', { bubbles: true }));
    close();
  }
  function name(org, lang) {
    var n = org.names || [], has = function (t, l) { return n.filter(function (x) { return (x.types || []).indexOf(t) > -1 && (!l || x.lang === l); })[0]; };
    return ((lang && has('label', lang)) || has('ror_display') || n[0] || {}).value || '';
  }
  function show(f, items, lang, say) {
    build(); list.textContent = ''; at = -1; list.hidden = !items.length;
    items.slice(0, 7).forEach(function (org, i) {
      var li = el('li'), g = ((org.locations || [])[0] || {}).geonames_details || {}, n = name(org, lang);
      if (!n) return;
      li.id = 'miniRor-' + i; li.setAttribute('role', 'option'); li.dataset.name = n;
      li.append(el('b', '', n), el('small', '', [g.name, g.country_name].filter(Boolean).join(', ')));
      list.append(li);
    });
    foot.className = say ? 'is-say' : ''; foot.textContent = say || C.foot || '';
    f.setAttribute('aria-controls', list.id); place(f);
  }
  // L'Aquila and Xi'an are one word each
  function split(s) { return String(s).replace(/\u2019/g, "'").match(/[\p{L}\p{M}\p{N}]+(?:['\u2019][\p{L}\p{M}\p{N}]+)*/gu) || []; }
  // ROR looks for whole words: «Tikr» alone finds nothing. So every word is asked for as the beginning of a word of the name, and all of them have to be there.
  function ask(words) { return words.map(function (w) { return 'names.value:' + w + '*'; }).join(' AND '); }
  // first the names that begin with what was typed, then the shorter ones: «Harvard University» before «Harvard University Press»
  function rank(items, words) {
    var q = words.join(' ').toLowerCase(), of = function (org) {
      return Math.min.apply(null, (org.names || []).map(function (n) { var v = split(n.value).join(' ').toLowerCase(); return (v.indexOf(q) === 0 ? 0 : 1000) + v.length; }).concat(9999));
    };
    return items.map(function (o) { return [of(o), o]; }).sort(function (a, b) { return a[0] - b[0]; }).map(function (x) { return x[1]; });
  }
  function get(what) { return fetch('https://api.ror.org/v2/organizations?' + what, { referrerPolicy: 'no-referrer', credentials: 'omit' }).then(function (r) { if (!r.ok) throw r.status; return r.json(); }); }
  var COMMON = /^(univ.*|college|institut.*|school|faculty|cent(er|re)|hospital|academy|department|of|the|and|for|in|de|جامعة|الجامعة|كلية|معهد|مركز|قسم|في)$/i;
  function near(items, words) {
    var own = words.filter(function (w) { return !COMMON.test(w); });
    if (!own.length) return [];
    return items.filter(function (org) {
      return (org.names || []).some(function (n) {
        var v = split(n.value).join(' ').toLowerCase();
        // «University» alone is no likeness: half of the words that are not such common ones have to be there
        return own.filter(function (w) { return v.indexOf(w.toLowerCase()) > -1; }).length * 2 >= own.length;
      });
    }).slice(0, 5);
  }
  function search(f) {
    var q = f.value.trim(), my = ++seq;
    if (q.length < 3) return close();
    var lang = /(^|[-_[])ar(\b|[-_\]])/.test((f.lang || '') + ' ' + f.id + ' ' + f.name) || /[\u0600-\u06ff]/.test(q) ? 'ar' : '', own = f.id === 'miniTryAffiliation';
    var words = split(q).slice(0, 10);
    if (!words.length) return close();
    (kept[q] || (kept[q] = get('query.advanced=' + encodeURIComponent(ask(words))).then(function (d) {
      // no name has all these words («Tikrit University, Iraq»): the looser search of ROR, in its own order, of names that are near
      return (d.items || []).length ? rank(d.items, words) : get('query=' + encodeURIComponent(q)).then(function (d) { return near(d.items || [], words); });
    })))
      .then(function (l) {
        if (my !== seq || current !== f) return;
        if (l.length || own) show(f, l, lang, l.length ? '' : C.none); else close();
      }).catch(function () { delete kept[q]; if (my === seq && own) show(f, [], lang, C.fail); else if (my === seq) close(); });
  }
  function move(d) {
    var l = list.children;
    if (!l.length) return;
    if (at > -1) l[at].removeAttribute('aria-selected');
    at = (at + d + l.length + (at < 0 && d < 0 ? 1 : 0)) % l.length;
    l[at].setAttribute('aria-selected', 'true'); l[at].scrollIntoView({ block: 'nearest' }); current.setAttribute('aria-activedescendant', l[at].id);
  }
  document.addEventListener('input', function (e) {
    var f = e.target;
    if (window.OJSM_ROR || !isAff(f) || e.isTrusted === false) return; // the full manager offers them itself
    current = f; clearTimeout(timer); timer = setTimeout(function () { search(f); }, 350);
  }, true);
  document.addEventListener('focusout', function (e) { if (e.target === current) close(); }, true);
  document.addEventListener('keydown', function (e) {
    if (!box || box.hidden || e.target !== current) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); move(e.key === 'ArrowDown' ? 1 : -1); }
    else if (e.key === 'Enter' && at > -1) { e.preventDefault(); e.stopPropagation(); choose(list.children[at]); }
    else if (e.key === 'Escape') { e.stopPropagation(); close(); }
  }, true);
  window.addEventListener('resize', close);
})();
