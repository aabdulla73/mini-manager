/* Mini Manager: the PDF reader in the article page (classes/PdfReader.php). pdf.js and the file are asked for when the reader comes to this place of the page, or presses the button. */
(function () {
	'use strict';
	if (window.miniReader) return;
	window.miniReader = 1;

	var ICON = {
		dl: '<path d="M12 4v11M7.5 11 12 15.5 16.5 11M5 20h14"/>', fs: '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>', ex: '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/>',
		x: '<path d="M6 6l12 12M18 6 6 18"/>', up: '<path d="M6 15l6-6 6 6"/>', dn: '<path d="M6 9l6 6 6-6"/>', find: '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
		plus: '<path d="M12 5v14M5 12h14"/>', minus: '<path d="M5 12h14"/>', th: '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M9.5 4v16"/>'
	};
	function svg(k, s) {
		return '<svg width="' + (s || 20) + '" height="' + (s || 20) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + ICON[k] + '</svg>';
	}
	function esc(s) {
		return String(s).replace(/[&<>"]/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]; });
	}

	// ---------------------------------------------------------------- the colours of the theme

	function rgb(s) {
		var cv = rgb.cv || (rgb.cv = document.createElement('canvas').getContext('2d', {willReadFrequently: true}));
		cv.clearRect(0, 0, 1, 1);
		cv.fillStyle = 'rgba(0,0,0,0)';
		cv.fillStyle = s;
		cv.fillRect(0, 0, 1, 1);
		var d = cv.getImageData(0, 0, 1, 1).data;
		return d[3] < 200 ? null : [d[0], d[1], d[2]];
	}
	function lum(c) {
		var l = c.map(function (v) { v /= 255; return v <= .03928 ? v / 12.92 : Math.pow((v + .055) / 1.055, 2.4); });
		return .2126 * l[0] + .7152 * l[1] + .0722 * l[2];
	}
	/** Darker until white text on it can be read (contrast 6). */
	function dark(c) {
		for (var i = 0; i < 40 && 1.05 / (lum(c) + .05) < 6; i++) c = c.map(function (v) { return v * .93; });
		return c.map(Math.round);
	}
	function css(c) { return 'rgb(' + c.join(',') + ')'; }
	function mix(c, k) { return c.map(function (v) { return Math.round(v * k + 255 * (1 - k)); }); }
	function palette() {
		var root = getComputedStyle(document.documentElement), found = [], v;
		['--pa-primary', '--pa-accent'].forEach(function (n) { (v = root.getPropertyValue(n).trim()) && (v = rgb(v)) && found.push(v); });
		if (!found.length) {
			['.btn-primary', '.panel-heading', '.navbar-default', '.navbar', '.pkp_structure_head', 'header', '.obj_galley_link', '.pkp_head_wrapper'].forEach(function (q) {
				var e = document.querySelector(q);
				if (!e || e.closest('.miniPal')) return;
				var c = rgb(getComputedStyle(e).backgroundColor);
				// white, greys and nearly black say nothing about the theme
				if (c && Math.max.apply(0, c) - Math.min.apply(0, c) > 24 && lum(c) < .8) found.push(c);
			});
			var a = document.querySelector('main a[href], .pkp_structure_main a[href], a[href]');
			if (!found.length && a && (v = rgb(getComputedStyle(a).color)) && Math.max.apply(0, v) - Math.min.apply(0, v) > 24) found.push(v);
		}
		if (!found.length) return null;
		var c = dark(found[0]), x = found[1] || found[0];
		return {'--c': css(c), '--a': css(lum(x) > .45 ? dark(x) : x), '--soft': css(mix(c, .07)), '--ln': css(mix(c, .17))};
	}
	var pal = palette();
	function paint(e) { pal && Object.keys(pal).forEach(function (k) { e.style.setProperty(k, pal[k]); }); }

	// ---------------------------------------------------------------- the reader

	function reader(sec) {
		var d = JSON.parse(sec.querySelector('.miniPdf__data').textContent), T = d.t, rtl = sec.dir === 'rtl', card = sec.querySelector('.miniPdf__card'), go = sec.querySelector('[data-read]');
		var ro = null, hold = null, doc = null, lib = null, pages = [], cur = 1, zoom = 1, full = false, phone = false, thumbs = false, back = null, seen = null, seenTh = null, busy = 0, hist = false, scrollY = 0, self = false, counted = false, stay = 0, grow = null;
		var find = {q: '', hits: [], at: -1, text: []};

		if (sec.offsetParent === null) return; // a theme that hides this place keeps its own button
		tidy();
		go.addEventListener('click', function (e) {
			if (e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
			e.preventDefault();
			open();
		});
		if (d.auto && window.IntersectionObserver && !small() && !(navigator.connection && navigator.connection.saveData)) {
			var come = new IntersectionObserver(function (l) {
				// never above what is being read, nor while the keyboard stands on the card
				if (!l.some(function (x) { return x.isIntersecting && x.boundingClientRect.top >= 0; }) || card.contains(document.activeElement)) return;
				come.disconnect();
				ro || open(true);
			}, {rootMargin: '0px 0px 350px 0px', threshold: [0, .5, 1]});
			come.observe(card);
		}

		function small() { return window.matchMedia('(max-width: 700px), (max-height: 480px)').matches; }
		function ask(how) { return d.pdf + (d.pdf.indexOf('?') < 0 ? '?' : '&') + 'miniReader=' + how; }
		/** A paper that showed itself is counted when it is really read: five seconds on another page than the first, or a button of the reader is used. */
		function used() {
			if (counted || !doc) return;
			counted = true;
			fetch(ask('count'), {credentials: 'same-origin', cache: 'no-store'}).catch(function () {});
		}

		/** The theme's button of the same file goes; where the theme gives it a place of its own (Professional), it opens this reader. */
		function tidy() {
			var ids = d.art.map(encodeURIComponent), gal = d.gal.map(encodeURIComponent);
			[].forEach.call(document.querySelectorAll('a[href*="/article/view/"]'), function (a) {
				var m = /\/article\/view\/([^/?#]+)\/(?:version\/\d+\/)?([^/?#]+)$/.exec(a.href.replace(/[?#].*$/, ''));
				if (!m || a.closest('.miniPdf') || ids.indexOf(m[1]) < 0 || gal.indexOf(m[2]) < 0) return;
				if (a.matches('.obj_galley_link, .galley-link, .galleys_links a, .galleys a, .article-details-galleys a, [class*=galley] a')) {
					var li = a.closest('li') || a, ul = li.parentElement;
					li.hidden = true;
					li.style.setProperty('display', 'none', 'important');
					if (ul && ul.matches('ul,ol,.btn-group,[class*=galley]') && ![].some.call(ul.children, function (x) { return x.style.display !== 'none' && !/^H[1-6]$/.test(x.tagName); })) {
						var top = ul.closest('.item.galleys, .galleys, .downloads, [class*=galleys]') || ul;
						[].some.call(top.querySelectorAll('a[href]'), function (x) { return !x.closest('[hidden]'); }) || top.style.setProperty('display', 'none', 'important');
					}
				} else {
					a.addEventListener('click', function (e) {
						if (e.ctrlKey || e.metaKey || e.shiftKey || e.button) return;
						e.preventDefault();
						open();
					});
				}
			});
			[].forEach.call(document.querySelectorAll('.pb-reader'), function (x) { // the reader of some themes: this one takes its place
				var p = x.nextElementSibling;
				p && p.matches('p.pb-small') && p.remove();
				x.remove();
			});
		}

		function btn(k, icon, label, cls) {
			return '<button type="button" class="miniPdf__i ' + (cls || '') + '" data-do="' + k + '" aria-label="' + esc(label) + '" title="' + esc(label) + '">' + svg(icon) + '</button>';
		}

		function build() {
			var nav = '<span class="miniPdf__pg">' + btn('prev', 'up', T.prev) + '<input type="text" inputmode="numeric" data-page value="1" aria-label="' + esc(T.page) + '"><span>' + esc(T.of) + ' <span data-n>…</span></span>' + btn('next', 'dn', T.next) + '</span>',
				zm = '<span class="miniPdf__pg">' + btn('out', 'minus', T.out) + '<span class="miniPdf__z" dir="ltr" data-z>100%</span>' + btn('in', 'plus', T['in']) + '</span>', sep = '<span class="miniPdf__sep"></span>',
				dl = '<a class="miniPdf__btn" href="' + esc(d.pdf) + '">' + svg('dl', 18) + esc(T.dls) + '</a>';
			ro = document.createElement('div');
			ro.className = 'miniPdf__ro miniPal' + (phone ? ' is-phone' : '');
			ro.dir = sec.dir;
			ro.setAttribute('role', 'region');
			ro.setAttribute('aria-label', T.full);
			ro.tabIndex = -1;
			ro.innerHTML = '<div class="miniPdf__bar">' + (phone
				? btn('close', 'x', T.close) + '<span class="miniPdf__tt">' + esc(T.full) + '</span>' + btn('find', 'find', T.find) + '<a class="miniPdf__i" href="' + esc(d.pdf) + '" aria-label="' + esc(T.dl) + '">' + svg('dl') + '</a>'
				: btn('th', 'th', T.thumbs) + '<span class="miniPdf__tt" dir="auto">' + esc(d.title) + '</span>' + nav + sep + zm + sep + btn('find', 'find', T.find) + '<div class="miniPdf__g"><button type="button" class="miniPdf__btn miniPdf__btn--2" data-do="full"></button>' + dl + btn('close', 'x', T.close) + '</div>')
				+ '</div><div class="miniPdf__prog"><i></i></div><form class="miniPdf__find" role="search" hidden><input type="search" dir="auto" autocomplete="off" aria-label="' + esc(T.find) + '" placeholder="' + esc(T.find) + '"><output></output><button type="button" data-do="fprev" aria-label="' + esc(T.fprev) + '">' + svg('up')
				+ '</button><button type="button" data-do="fnext" aria-label="' + esc(T.fnext) + '">' + svg('dn') + '</button><button type="button" data-do="find" aria-label="' + esc(T.close) + '">' + svg('x', 18) + '</button></form><div class="miniPdf__bd"><div class="miniPdf__sd" hidden></div><div class="miniPdf__ps" tabindex="0" aria-label="' + esc(T.full) + '"><div class="miniPdf__m"><p role="status"><i></i>' + esc(T.load) + '</p></div></div></div>'
				+ (phone ? '<div class="miniPdf__bar miniPdf__foot">' + nav + zm + '</div>' : '');
			paint(ro);
			ro.addEventListener('click', function (e) {
				if (e.target.closest('.miniPdf__bar a')) counted = true; // OJS counts this one
				var b = e.target.closest('[data-do]');
				b && act(b.dataset.do);
			});
			var p = q('[data-page]');
			p.addEventListener('focus', function () { p.select(); });
			p.addEventListener('change', function () {
				var n = parseInt(p.value.replace(/[٠-٩]/g, function (c) { return c.charCodeAt(0) - 1632; }), 10);
				n ? jump(n) : p.value = cur;
			});
			q('.miniPdf__find').addEventListener('submit', function (e) { e.preventDefault(); search(q('.miniPdf__find input').value, 1); });
			var wait;
			q('.miniPdf__find input').addEventListener('input', function () { clearTimeout(wait); wait = setTimeout(function () { ro && search(q('.miniPdf__find input').value, 0); }, 350); });
			q('.miniPdf__find input').addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.shiftKey) { e.preventDefault(); act('fprev'); } });
			q('.miniPdf__ps').addEventListener('scroll', function () { busy || (busy = requestAnimationFrame(function () { busy = 0; ro && where(); })); }, {passive: true});
			ro.addEventListener('keydown', keys);
			if (phone) pinch(q('.miniPdf__ps'));
		}
		function q(s) { return ro.querySelector(s); }
		function all(s) { return [].slice.call(ro.querySelectorAll(s)); }

		/** by: it shows itself; then neither the page nor the place of the keyboard moves. */
		function open(by) {
			if (ro) { used(); ro.focus(); ro.scrollIntoView({block: 'start'}); return; }
			self = by === true;
			phone = !self && small();
			back = self ? null : document.activeElement;
			zoom = 1; cur = 1; thumbs = false;
			find = {q: '', hits: [], at: -1, text: []};
			build();
			hold = document.createElement('div');
			card.hidden = true;
			sec.insertBefore(hold, card);
			hold.appendChild(ro);
			if (phone) setFull(true); else {
				place();
				self || ro.scrollIntoView({block: 'start'});
				label();
			}
			self || ro.focus({preventScroll: true});
			watch();
			load();
		}

		function load() {
			var me = ro, url = self || counted ? ask('look') : d.pdf; // the plain address counts as a download by itself
			self || (counted = true);
			import(d.lib).then(function (l) {
				lib = l;
				l.GlobalWorkerOptions.workerSrc = d.worker;
				// one request for the whole file (pieces would each count as a download); nothing inside the PDF may run
				return l.getDocument({url: url, withCredentials: true, disableRange: true, disableAutoFetch: true, isEvalSupported: false, enableScripting: false, enableXfa: false, wasmUrl: d.wasm, verbosity: 0}).promise;
			}).then(function (x) {
				if (ro !== me) { x.loadingTask.destroy(); return; } // closed meanwhile
				doc = x;
				return x.getPage(1).then(function (p) { ro === me && lay(p.getViewport({scale: 1})); });
			}).catch(function (e) {
				window.console && console.warn('Mini Manager reader:', e);
				if (ro !== me) return;
				if (self) { close(true); return; } // nobody asked for it: the card comes back, and its button leads on
				q('.miniPdf__ps').innerHTML = '<div class="miniPdf__m" dir="' + sec.dir + '"><p role="alert">' + esc(T.err) + '</p><a class="miniPdf__btn miniPdf__btn--1" href="' + esc(d.view) + '">' + esc(T.open) + '</a></div>';
			});
		}

		/** The width a page has at 100 %. */
		function fit() {
			var ps = q('.miniPdf__ps'), s = getComputedStyle(ps);
			return Math.max(200, Math.min(full && !phone ? 980 : 900, ps.clientWidth - parseFloat(s.paddingLeft) - parseFloat(s.paddingRight)));
		}
		function size(p) {
			var w = Math.round(fit() * zoom);
			p.scale = w / p.vp.width;
			p.el.style.width = w + 'px';
			p.el.style.height = Math.round(p.vp.height * p.scale) + 'px';
			p.el.style.setProperty('--total-scale-factor', p.scale);
		}
		function lay(vp) {
			var ps = q('.miniPdf__ps');
			ps.textContent = '';
			pages = [];
			all('[data-n]').forEach(function (x) { x.textContent = doc.numPages; });
			for (var i = 1; i <= doc.numPages; i++) {
				var el = document.createElement('div');
				el.className = 'miniPdf__p';
				el.dataset.p = i;
				ps.appendChild(el);
				pages.push({n: i, el: el, vp: vp, sure: false, done: 0, task: null}); // the size of page 1 until its own is known
			}
			pages.forEach(size);
			seen && seen.disconnect();
			seen = new IntersectionObserver(function (l) {
				l.forEach(function (x) {
					var p = pages[x.target.dataset.p - 1];
					if (!p) return;
					p.near = x.isIntersecting;
					p.near ? draw(p) : drop(p);
				});
			}, {root: ps, rootMargin: phone ? '500px 0px' : '900px 0px'});
			pages.forEach(function (p) { seen.observe(p.el); });
			where();
			thumbs && side();
		}

		function draw(p) {
			if (p.done === p.scale || p.task || !p.near) return;
			var scale, me = ro, st = p.task = {off: false, r: null, x: null};
			doc.getPage(p.n).then(function (pg) {
				if (st.off || ro !== me) return;
				if (!p.sure) {
					p.sure = true;
					var ps = q('.miniPdf__ps'), above = p.el.offsetTop + p.el.offsetHeight < ps.scrollTop, h = p.el.offsetHeight;
					p.vp = pg.getViewport({scale: 1});
					size(p);
					above && (ps.scrollTop += p.el.offsetHeight - h);
				}
				scale = p.scale;
				var max = phone ? 5e6 : 16e6, dpr = Math.min(window.devicePixelRatio || 1, 3), px = p.vp.width * p.vp.height * scale * scale;
				dpr = Math.min(dpr, Math.sqrt(max / px)); // phones refuse larger pictures
				var c = document.createElement('canvas'), v = pg.getViewport({scale: scale * dpr});
				c.width = Math.floor(v.width);
				c.height = Math.floor(v.height);
				c.setAttribute('role', 'presentation');
				st.r = pg.render({canvas: c, viewport: v});
				return st.r.promise.then(function () {
					if (st.off) return;
					var x = document.createElement('div');
					x.className = 'miniPdf__x';
					return pg.getTextContent().then(function (tc) {
						if (st.off) return;
						st.t = tc.items.filter(function (i) { return i.str !== undefined; });
						st.x = new lib.TextLayer({textContentSource: tc, container: x, viewport: pg.getViewport({scale: scale})});
						return st.x.render();
					}).then(function () { return st.off ? [] : pg.getAnnotations(); }).then(function (an) {
						if (st.off || ro !== me) return;
						wipe(p);
						p.el.appendChild(c);
						p.el.appendChild(x);
						links(p, an, pg.getViewport({scale: scale}));
						p.x = x;
						p.divs = st.x.textDivs;
						p.items = st.t;
						p.on = [];
						p.done = scale;
						mark(p);
					});
				});
			}).catch(function (e) { st.off || (window.console && console.warn('Mini Manager reader: page ' + p.n, String(e))); }).then(function () {
				if (p.task === st) {
					p.task = null;
					ro === me && p.done && p.done !== p.scale && draw(p);
				}
			});
		}
		function wipe(p) {
			[].forEach.call(p.el.querySelectorAll('canvas'), function (c) { c.width = c.height = 0; });
			p.el.textContent = '';
			p.x = null;
		}
		function stop(p) {
			if (!p.task) return;
			p.task.off = true;
			p.task.r && p.task.r.cancel();
			p.task.x && p.task.x.cancel && p.task.x.cancel();
			p.task = null;
		}
		function drop(p) { stop(p); wipe(p); p.done = 0; }

		function links(p, an, v) {
			an.forEach(function (n) {
				if (n.subtype !== 'Link' || !(n.url || n.dest)) return;
				if (n.url && !/^(https?|mailto):/i.test(n.url)) return;
				var a = document.createElement('a'), m = v.transform, at = function (x, y) { return [m[0] * x + m[2] * y + m[4], m[1] * x + m[3] * y + m[5]]; }, r = at(n.rect[0], n.rect[1]).concat(at(n.rect[2], n.rect[3]));
				a.style.cssText = 'left:' + Math.min(r[0], r[2]) + 'px;top:' + Math.min(r[1], r[3]) + 'px;width:' + Math.abs(r[2] - r[0]) + 'px;height:' + Math.abs(r[3] - r[1]) + 'px;z-index:2';
				a.href = n.url || '#';
				a.setAttribute('aria-label', n.url || T.page);
				if (n.url) { a.target = '_blank'; a.rel = 'noopener noreferrer nofollow'; } else {
					a.addEventListener('click', function (e) {
						e.preventDefault();
						Promise.resolve(typeof n.dest === 'string' ? doc.getDestination(n.dest) : n.dest).then(function (t) {
							return t && (typeof t[0] === 'number' ? t[0] : doc.getPageIndex(t[0]));
						}).then(function (i) { typeof i === 'number' && jump(i + 1); }).catch(function () {});
					});
				}
				p.el.appendChild(a);
			});
		}

		function where() {
			if (!pages.length) return;
			var ps = q('.miniPdf__ps'), y = ps.scrollTop + ps.clientHeight * .35, n = 1;
			for (var i = 0; i < pages.length && pages[i].el.offsetTop <= y; i++) n = i + 1;
			if (ps.scrollTop + ps.clientHeight >= ps.scrollHeight - 4 && ps.scrollTop > 0) n = pages.length;
			cur = n;
			if (n > 1 && !counted && !stay) stay = setTimeout(function () { stay = 0; ro && cur > 1 && used(); }, 5000);
			var inp = q('[data-page]');
			document.activeElement !== inp && (inp.value = n);
			q('.miniPdf__prog i').style.width = 100 * n / pages.length + '%';
			all('[data-do=prev]')[0].disabled = n < 2;
			all('[data-do=next]')[0].disabled = n >= pages.length;
			all('.miniPdf__sd button').forEach(function (b, i) {
				var on = i === n - 1;
				if (on === (b.getAttribute('aria-current') === 'true')) return;
				b.setAttribute('aria-current', on);
				if (on) { var s = b.parentElement; if (b.offsetTop < s.scrollTop || b.offsetTop + b.offsetHeight > s.scrollTop + s.clientHeight) s.scrollTop = b.offsetTop - s.clientHeight / 2 + b.offsetHeight / 2; }
			});
		}
		function jump(n) {
			if (!pages.length) return;
			n = Math.min(pages.length, Math.max(1, n));
			q('.miniPdf__ps').scrollTop = pages[n - 1].el.offsetTop - 8;
			q('[data-page]').value = n;
			where();
		}

		/** Same place of the same page after another size. */
		function resize() {
			if (!ro || !pages.length) return;
			var ps = q('.miniPdf__ps'), p = pages[cur - 1], k = (ps.scrollTop - p.el.offsetTop) / (p.el.offsetHeight || 1), kx = ps.scrollWidth > ps.clientWidth ? (ps.scrollLeft + ps.clientWidth / 2) / ps.scrollWidth : .5;
			pages.forEach(size);
			ps.scrollTop = p.el.offsetTop + k * p.el.offsetHeight;
			ps.scrollLeft = kx * ps.scrollWidth - ps.clientWidth / 2;
			q('[data-z]').textContent = Math.round(zoom * 100) + '%';
			pages.forEach(function (x) { if (x.near && x.done !== x.scale) { stop(x); draw(x); } });
		}
		function setZoom(z) {
			zoom = Math.min(4, Math.max(.5, Math.round(z * 20) / 20));
			resize();
		}
		function pinch(ps) {
			var from = 0, z = 1;
			var gap = function (e) { return Math.hypot(e.touches[0].clientX - e.touches[1].clientX, e.touches[0].clientY - e.touches[1].clientY); };
			ps.addEventListener('touchstart', function (e) { if (e.touches.length === 2) { from = gap(e); z = zoom; } }, {passive: true});
			ps.addEventListener('touchmove', function (e) {
				if (!from || e.touches.length !== 2) return;
				e.preventDefault();
				var t = Math.min(4, Math.max(.5, z * gap(e) / from));
				if (Math.abs(t - zoom) >= .1) setZoom(t);
			}, {passive: false});
			ps.addEventListener('touchend', function (e) { e.touches.length < 2 && (from = 0); });
		}

		function side() {
			var s = q('.miniPdf__sd');
			s.hidden = !thumbs;
			q('[data-do=th]').setAttribute('aria-pressed', thumbs);
			if (thumbs && !s.firstChild && pages.length) {
				seenTh = new IntersectionObserver(function (l) {
					l.forEach(function (x) {
						if (!x.isIntersecting) return;
						seenTh.unobserve(x.target);
						var i = x.target.querySelector('i'), me = ro;
						doc.getPage(+x.target.dataset.go).then(function (pg) {
							var c = document.createElement('canvas'), v = pg.getViewport({scale: 1});
							v = pg.getViewport({scale: 200 / v.width});
							c.width = v.width; c.height = v.height;
							return pg.render({canvas: c, viewport: v}).promise.then(function () { ro === me && i.replaceWith(c); });
						}).catch(function () {});
					});
				}, {root: s, rootMargin: '300px 0px'});
				pages.forEach(function (p) {
					var b = document.createElement('button');
					b.type = 'button';
					b.dataset.go = p.n;
					b.setAttribute('aria-label', T.page + ' ' + p.n);
					b.innerHTML = '<i style="height:' + Math.round(100 * p.vp.height / p.vp.width) + 'px"></i>' + p.n;
					b.addEventListener('click', function () { jump(p.n); });
					s.appendChild(b);
					seenTh.observe(b);
				});
			}
			resize();
			where();
		}

		// ------------------------------------------------------------ search

		/** One form for letters that a reader does not tell apart: case, accents, the Arabic marks, the forms of alef, yeh and teh marbuta, joined letters. */
		function plain(s) {
			var o = '';
			s = s.normalize('NFKC').normalize('NFD').toLowerCase();
			for (var i = 0; i < s.length; i++) /[\u0300-\u036f\u0640\u064b-\u065f\u0670\u200b-\u200f\u202a-\u202e\u2066-\u2069\u00ad]/.test(s[i]) || (o += {'ى': 'ي', 'ی': 'ي', 'ة': 'ه', 'ک': 'ك'}[s[i]] || (/\s/.test(s[i]) ? ' ' : s[i]));
			return o;
		}
		/** The text of a page as it is read, and for each letter where it stands: {t, at: [[item, place in it]]}. */
		function logic(items) {
			var ar = /[\u0590-\u08ff\ufb1d-\ufdff\ufe70-\ufefc]/, l = [], o = {t: '', at: []};
			items = items.filter(function (x) { return x.str !== undefined; });
			for (var i = 0; i < items.length; i++) {
				var run = [i];
				if (ar.test(items[i].str)) {
					while (!items[i].hasEOL && i + 1 < items.length && (ar.test(items[i + 1].str) || !items[i + 1].str.trim())) run.push(++i);
					// some programs write Arabic from left to right, letter by letter
					var x = run.filter(function (n) { return ar.test(items[n].str); });
					if (items[x[0]].transform[4] < items[x[x.length - 1]].transform[4]) run.reverse();
				}
				l = l.concat(run);
				items[i].hasEOL && l.push(-1);
			}
			function add(c, n, k) { if (c !== ' ' || o.t.slice(-1) !== ' ') { o.t += c; o.at.push([n, k]); } }
			l.forEach(function (n) {
				if (n < 0) return add(' ', -1, 0);
				for (var s = items[n].str, k = 0; k < s.length; k++) plain(s[k]).split('').forEach(function (c) { add(c, n, k); });
			});
			return o;
		}
		function texts() {
			return find.all || (find.all = pages.reduce(function (w, p) {
				return w.then(function () {
					return doc && doc.getPage(p.n).then(function (g) { return g.getTextContent(); }).then(function (t) { find.text[p.n - 1] = logic(t.items).t; });
				});
			}, Promise.resolve()));
		}
		function search(s, step) {
			s = plain(s.trim()).replace(/ +/g, ' ');
			if (!doc) return;
			if (s === find.q && step) return hit(find.at + step);
			find.q = s;
			find.hits = [];
			find.at = -1;
			var out = q('.miniPdf__find output'), me = ro;
			out.textContent = '';
			if (s.length < 2) return pages.forEach(mark);
			texts().then(function () {
				if (ro !== me || find.q !== s) return;
				find.text.forEach(function (t, i) {
					for (var k = 0, at = 0; (at = t.indexOf(s, at)) > -1; at += s.length) find.hits.push([i + 1, k++]);
				});
				if (!find.hits.length) {
					out.textContent = find.text.join('').trim() === '' ? T.scan : T.none;
					return pages.forEach(mark);
				}
				var i = find.hits.findIndex(function (h) { return h[0] >= cur; });
				hit(i < 0 ? 0 : i);
			}).catch(function () {});
		}
		function hit(i) {
			var n = find.hits.length;
			if (!n) return;
			find.at = (i + n) % n;
			var h = find.hits[find.at], p = pages[h[0] - 1], ps = q('.miniPdf__ps');
			q('.miniPdf__find output').textContent = (find.at + 1) + ' / ' + n;
			pages.forEach(mark);
			var m = p.x && p.x.querySelector('mark.on');
			if (m) { p.go = 0; to(m); } else { p.go = 1; jump(h[0]); }
			function to(m) { var r = m.getBoundingClientRect(), b = ps.getBoundingClientRect(); if (r.top < b.top + 20 || r.bottom > b.bottom - 20) ps.scrollTop += r.top - b.top - ps.clientHeight / 3; if (r.left < b.left || r.right > b.right) ps.scrollLeft += r.left - b.left - 40; }
			hit.to = to;
		}
		/** The found words get a colour in the text over the page. */
		function mark(p) {
			if (!p.x) return;
			(p.on || []).forEach(function (n) { p.divs[n].textContent = p.items[n].str; });
			p.on = [];
			if (find.q.length < 2) return;
			p.logic = p.logic || logic(p.items);
			var now = find.hits[find.at], put = {};
			for (var k = 0, at = 0; (at = p.logic.t.indexOf(find.q, at)) > -1; at += find.q.length, k++) {
				var strong = !!now && now[0] === p.n && now[1] === k;
				p.logic.at.slice(at, at + find.q.length).forEach(function (x) { if (x[0] >= 0) (put[x[0]] = put[x[0]] || {})[x[1]] = strong ? 2 : 1; });
			}
			Object.keys(put).forEach(function (n) {
				var s = p.items[n].str, f = document.createDocumentFragment(), i = 0;
				while (i < s.length) {
					var c = put[n][i] || 0, j = i;
					while (j < s.length && (put[n][j] || 0) === c) j++;
					var m = c ? document.createElement('mark') : null;
					if (m) { m.textContent = s.slice(i, j); c === 2 && (m.className = 'on'); }
					f.append(m || s.slice(i, j));
					i = j;
				}
				p.divs[n].textContent = '';
				p.divs[n].append(f);
				p.on.push(n);
			});
			var m = p.go && p.x.querySelector('mark.on');
			if (m) { p.go = 0; hit.to(m); }
		}

		// ------------------------------------------------------------ place, full screen, closing

		/** The whole width of the article: under the text and under the column beside it, so that nothing is covered. */
		function place() {
			if (!hold || full) return;
			ro.style.cssText = '';
			paint(ro);
			hold.style.cssText = '';
			var host = sec.closest('article, .obj_article_details, .article-details, .page_article, main'), z = hold.currentCSSZoom || 1, box = hold.getBoundingClientRect(), left = 0, width = box.width, push = 0;
			if (host && !document.querySelector('.pa-body, .pa-art, .pb-art, [class*=pa-art-]')) {
				var s = getComputedStyle(host), r = host.getBoundingClientRect(), l = r.left + parseFloat(s.paddingLeft) + parseFloat(s.borderLeftWidth), w = r.right - parseFloat(s.paddingRight) - parseFloat(s.borderRightWidth) - l, low = box.top;
				for (var e = sec; e !== host && e; e = e.parentElement) {
					if (/hidden|auto|scroll|clip/.test(getComputedStyle(e).overflowX)) { w = 0; break; } // it would be cut there
					[].forEach.call(e.parentElement.children, function (x) {
						var b = x.getBoundingClientRect();
						if (x !== e && b.width && b.height && (b.right <= box.left + 2 || b.left >= box.right - 2) && b.right > l && b.left < l + w) low = Math.max(low, b.bottom + 18);
					});
				}
				if (w > box.width + 40 && low - box.top < 2200) { left = l - box.left; width = w; push = low - box.top; }
			}
			var h = Math.min(Math.max(520, window.innerHeight / z - 90), 1000); // z: a page that is enlarged as a whole (js/a11y.js) counts in larger px
			push /= z;
			hold.style.cssText = 'height:' + (push + h) + 'px;padding-top:' + push + 'px;box-sizing:border-box';
			ro.style.height = h + 'px';
			ro.style.width = width / z + 'px';
			if (width > box.width) { // measured, for in a page from right to left what is too wide sticks out on the other side
				ro.style.left = (left + box.left - ro.getBoundingClientRect().left) / z + 'px';
			}
			ro.classList.toggle('is-narrow', width / z < 640);
		}
		/** What stands beside it may grow later: a cover that was still loading, larger letters, an opened list. */
		function watch() {
			if (phone || !window.ResizeObserver) return;
			var t = 0, was = '';
			function now() {
				var b = sec.parentElement.getBoundingClientRect(), o = [Math.round(b.width)];
				for (var e = sec; e.parentElement && !e.matches('article, .obj_article_details, .article-details, .page_article, main'); e = e.parentElement) [].forEach.call(e.parentElement.children, function (x) { if (!x.contains(sec)) { var r = x.getBoundingClientRect(); if (r.right <= b.left + 2 || r.left >= b.right - 2) o.push(Math.round(r.height)); } });
				return o.join();
			}
			was = now();
			grow = new ResizeObserver(function () { clearTimeout(t); t = setTimeout(function () { var n; if (ro && !full && (n = now()) !== was) { was = n; place(); label(); resize(); } }, 120); });
			for (var e = sec; e.parentElement && !e.matches('article, .obj_article_details, .article-details, .page_article, main'); e = e.parentElement) [].forEach.call(e.parentElement.children, function (x) { x.contains(sec) || grow.observe(x); });
		}
		function label() {
			var b = q('[data-do=full]');
			if (b) b.innerHTML = svg(full ? 'ex' : 'fs', 18) + (ro.offsetWidth < 760 && !full ? '' : esc(full ? T.back : T.fs));
			if (b) b.setAttribute('aria-label', full ? T.back : T.fs);
			q('[data-do=find]') && ro.setAttribute('role', full ? 'dialog' : 'region');
			full ? ro.setAttribute('aria-modal', 'true') : ro.removeAttribute('aria-modal');
		}
		function setFull(on) {
			var ps = q('.miniPdf__ps'), y = ps.scrollTop;
			if (on === full) return;
			full = on;
			if (on) scrollY = window.scrollY;
			document.documentElement.classList.toggle('miniPdf-lock', on);
			ro.classList.toggle('is-full', on);
			if (on) {
				hold.style.height = hold.offsetHeight + 'px';
				ro.style.width = ro.style.height = ro.style.left = '';
				ro.classList.remove('is-narrow');
				document.body.appendChild(ro); // a theme may move or cut what is fixed inside its columns
				history.pushState({miniPdf: 1}, '');
				hist = true;
				phone || (thumbs = window.innerWidth > 1000);
			} else {
				hold.appendChild(ro);
				thumbs = false;
				place();
				window.scrollTo(0, scrollY);
				hist && (hist = false, history.back());
			}
			q('.miniPdf__ps').scrollTop = y;
			label();
			phone || side();
			ro.focus({preventScroll: true});
		}
		/** still: it goes as it came, without moving anything. */
		function close(still) {
			if (!ro) return;
			var had = ro.contains(document.activeElement);
			if (full) {
				full = false;
				document.documentElement.classList.remove('miniPdf-lock');
				hist && (hist = false, history.back());
			}
			pages.forEach(stop);
			seen && seen.disconnect();
			seenTh && seenTh.disconnect();
			doc && doc.loadingTask.destroy();
			doc = seen = seenTh = null;
			pages = [];
			ro.remove();
			hold.remove();
			ro = hold = null;
			card.hidden = false;
			grow && grow.disconnect();
			grow = null;
			if (still === true && !had) return;
			card.scrollIntoView({block: 'center'});
			(back && back.isConnected && back !== document.body ? back : go).focus({preventScroll: true});
		}
		window.addEventListener('popstate', function () { // the back button of the phone
			if (!full || !hist) return;
			hist = false;
			phone ? close() : setFull(false);
		});
		var late;
		window.addEventListener('resize', function () { clearTimeout(late); late = setTimeout(function () { if (ro) { full || place(); label(); resize(); } }, 150); });

		function act(k) {
			var f = q('.miniPdf__find');
			k === 'close' || used();
			if (k === 'close') close();
			else if (k === 'full') setFull(!full);
			else if (k === 'prev') jump(cur - 1);
			else if (k === 'next') jump(cur + 1);
			else if (k === 'in') setZoom(zoom + (zoom < 1.5 ? .1 : .25));
			else if (k === 'out') setZoom(zoom - (zoom <= 1.5 ? .1 : .25));
			else if (k === 'th') { thumbs = !thumbs; side(); }
			else if (k === 'fnext' || k === 'fprev') search(f.querySelector('input').value, k === 'fnext' ? 1 : -1);
			else if (k === 'find') {
				f.hidden = !f.hidden;
				if (f.hidden) { search('', 0); ro.focus({preventScroll: true}); } else { f.querySelector('input').focus(); f.querySelector('input').value && search(f.querySelector('input').value, 0); }
			}
		}
		function keys(e) {
			var typing = /^(INPUT|SELECT|TEXTAREA)$/.test(e.target.tagName);
			if (e.key === 'Escape') {
				e.preventDefault();
				if (!q('.miniPdf__find').hidden) act('find'); else if (full && !phone) setFull(false); else close();
			} else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'f') {
				e.preventDefault();
				q('.miniPdf__find').hidden ? act('find') : q('.miniPdf__find input').focus();
			} else if ((e.ctrlKey || e.metaKey) && /^[+=\-0]$/.test(e.key)) {
				e.preventDefault();
				setZoom(e.key === '0' ? 1 : zoom + (e.key === '-' ? -.1 : .1));
			} else if (!typing && /^(PageDown|PageUp|Home|End|ArrowDown|ArrowUp)$/.test(e.key) && e.target.closest('.miniPdf__sd') === null) {
				var ps = q('.miniPdf__ps'), h = ps.clientHeight * .9;
				e.preventDefault();
				ps.scrollTop = {PageDown: ps.scrollTop + h, PageUp: ps.scrollTop - h, Home: 0, End: ps.scrollHeight, ArrowDown: ps.scrollTop + 60, ArrowUp: ps.scrollTop - 60}[e.key];
			} else if (e.key === 'Tab' && full) { // the page behind is not there now
				var l = all('button:not(:disabled),a[href],input,[tabindex="0"]').filter(function (x) { return x.getClientRects().length; }), a = l[0], z = l[l.length - 1];
				if (e.shiftKey && (document.activeElement === a || document.activeElement === ro)) { e.preventDefault(); z.focus(); } else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
			}
		}
	}

	function start() {
		[].forEach.call(document.querySelectorAll('.miniPal'), paint);
		var s = document.querySelector('.miniPdf');
		s && !document.querySelector('.ojsmPdf') && reader(s);
	}
	document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
})();
