// t1119b.js PORT V35 DB OJS_DIR FILES_DIR [shots] : «Related articles» in a browser (1.119.0): turning it on in the manager, the two old plugins, the page of
// settings (every choice saved, loaded again and compared), «Prepare now», what the reader sees in two languages and on a phone, publishing and unpublishing
// through OJS itself, the background, old addresses, rights. After seed.php (with or without a corpus). Leaves the tool on and the old plugins off.
const { chromium } = require('playwright'), { execSync } = require('child_process'), fs = require('fs'), path = require('path');
const [, , port, v35, DB, OJS, FILES, shots] = process.argv, V = v35 === '1', H = `http://127.0.0.1:${port}/index.php/`, S = V ? 'NULL' : '0', D = FILES + '/miniManager/related/';
let ok = 0, bad = 0; const T = (n, c, x) => { if (c) ok++; else { bad++; console.log('BAD  mini-related: ' + n, x === undefined ? '' : JSON.stringify(x).slice(0, 1500)); } };
const q = s => execSync('mysql -uroot -N --default-character-set=utf8mb4 ' + DB, { input: s }).toString().trim(), set = (...a) => (execSync(`php '${path.join(__dirname, 'set.php')}' '${OJS}' ${a.join(' ')}`), execSync('sleep 2.3'));
const id = k => q(`SELECT submission_id FROM submission_settings WHERE setting_name='qaRel' AND setting_value='${k}'`), on = n => q(`SELECT setting_value FROM plugin_settings WHERE plugin_name='${n}' AND context_id=1 AND setting_name='enabled'`);
const state = () => JSON.parse(fs.readFileSync(D + 'c1.json', 'utf8')), art = (k, l = 'en', x = '') => H + 'tj/' + (V ? l + '/' : '') + 'article/view/' + id(k) + x;
const cfg = () => JSON.parse(q("SELECT setting_value FROM plugin_settings WHERE plugin_name='minimanagerplugin' AND context_id=1 AND setting_name='relCfg'") || 'null');
(async () => {
	const br = await chromium.launch(), errs = [];
	const c = await br.newContext({ viewport: { width: 1280, height: 900 }, deviceScaleFactor: shots ? 2 : 1 }), p = await c.newPage(); p.setDefaultTimeout(20000);
	const watch = (x) => { x.on('pageerror', e => errs.push(x.url() + ' ' + e.message.slice(0, 200))); x.on('response', r => { if (r.status() >= 500) errs.push(r.status() + ' ' + r.url()); }); }; watch(p);
	const dlg = []; p.on('dialog', d => { dlg.push(d.message()); d.accept(); });
	let n = 0; const shot = async (name, sel, pg = p) => { if (!shots) return; fs.mkdirSync(shots, { recursive: true }); await (sel ? pg.locator(sel).first() : pg).screenshot({ path: `${shots}/${String(++n).padStart(2, '0')}-${name}.png` }); };
	const press = async (sel) => { const nav = p.waitForNavigation({ waitUntil: 'networkidle', timeout: 60000 }); await p.locator(sel).first().click(); await nav; };
	try {
		set('recommendbyauthorplugin:enabled=1', 'recommendbysimilarityplugin:enabled=1', 'mini:relOn=0'); fs.rmSync(D, { recursive: true, force: true });
		q("DELETE FROM submission_settings WHERE setting_name IN ('miniRelated','miniRelCard'); DELETE FROM plugin_settings WHERE setting_name='relCfg'; DELETE FROM jobs");
		await p.goto(H + 'tj/' + (V ? 'en/' : '') + 'login'); await p.fill('[name=username]', 'admin'); await p.fill('[name=password]', 'admin123'); await Promise.all([p.waitForNavigation(), p.press('[name=password]', 'Enter')]);
		const S1 = H + 'tj/' + (V ? 'en/' : '') + 'minimanager/related'; await p.waitForTimeout(2500); T('off: leads to the first page', /minimanager\/?$/.test((await p.request.get(S1)).url()), (await p.request.get(S1)).url());

		set('mini:relOn=1');
		// ---- the page of settings
		await p.goto(S1, { waitUntil: 'networkidle' }); T('the page opens', await p.locator('.miniRelA').isVisible()); 
		T('names the two old plugins', /Recommend Articles by Author/.test(await p.textContent('.miniRelA .miniEd__warn'))); T('not prepared yet', await p.locator('.miniRelA__pill.is-none').count() === 1); await shot('settings-new', '.miniRelA');
		await press('#miniRelGo'); const s1 = state(), pub = +q('SELECT COUNT(*) FROM submissions WHERE context_id=1 AND status=3');
		T('prepared', s1.n === pub && s1.a > 5 && s1.s > 5 && await p.locator('.miniRelA__pill.is-ok').count() === 1, s1);
		for (const v of [{ a: true, an: 2, s: false, sn: 7 }, { a: false, an: 10, s: true, sn: 1 }, { a: true, an: 5, s: true, sn: 5 }]) {
			for (const k of ['a', 's']) { await p.locator(`#miniRelForm [name=${k}]`).setChecked(v[k]); await p.fill(`#miniRelForm [name=${k}n]`, String(v[k + 'n'])); }
			await press('#miniRelForm [value=save]'); T('says saved', /Saved/.test(await p.textContent('.miniRelA .miniEd__ok'))); await p.goto(S1, { waitUntil: 'networkidle' });
			const f = await p.evaluate(() => { const x = document.getElementById('miniRelForm'); return { a: x.a.checked, an: +x.an.value, s: x.s.checked, sn: +x.sn.value }; });
			T('saved, loaded again, the same', JSON.stringify(f) === JSON.stringify(v) && JSON.stringify(cfg()) === JSON.stringify(v), { v, f, db: cfg() });
			const h = await (await p.request.get(art('heart1'))).text(); T('and the reader sees that', /id="miniRel-a"/.test(h) === v.a && /id="miniRel-s"/.test(h) === v.s, v);
		}
		{ const r = await p.evaluate(async () => { const f = new FormData(); f.append('act', 'save'); f.append('csrfToken', 'x'); f.append('an', '1'); return (await fetch(location.href, { method: 'POST', body: f })).text(); }); T('no token: nothing saved', /Nothing was saved/.test(r) && cfg().an === 5); }
		{ const r = await p.evaluate(async () => { const f = new FormData(); f.append('act', 'save'); f.append('csrfToken', window.MINI_REL.csrf); f.append('a', '1'); f.append('an', '999'); f.append('sn', '-4'); return (await fetch(location.href, { method: 'POST', body: f })).status; }); const x = cfg(); T('numbers held in their limits', r === 200 && x.an === 10 && x.sn === 1, x); }
		q("DELETE FROM plugin_settings WHERE setting_name='relCfg'"); set('mini:relOn=1');
		execSync(`php -r 'require "${__dirname}/boot.php"; \\PKP\\plugins\\PluginRegistry::loadPlugin("generic","miniManager",1); APP\\plugins\\generic\\miniManager\\classes\\Compat::forgetPluginSettings("minimanagerplugin", 1);' '${OJS}'`);

		// ---- old addresses, while the old plugins run and after
		const raw = u => execSync(`curl -s -m 90 -o /dev/null -w '%{http_code} %{redirect_url}' '${u}'`).toString();
		T('old plugins on: their numbered pages are theirs', raw(art('lone', 'en', '?articlesBySameAuthorPage=2')).startsWith('200'));
		set('recommendbyauthorplugin:enabled=0'); await p.goto(S1, { waitUntil: 'networkidle' }); T('one left', /^(?!.*by Author).*Recommend Similar/s.test(await p.textContent('.miniRelA .miniEd__warn'))); await press('.miniRelA [value=old_off]'); T('the other turned off here', on('recommendbysimilarityplugin') !== '1' && await p.locator('.miniRelA .miniEd__warn').count() === 0);
		await press('.miniRelA [value=old_on]'); T('and back on', on('recommendbysimilarityplugin') === '1' && await p.locator('.miniRelA .miniEd__warn').count() === 1); await p.goto(S1, { waitUntil: 'networkidle' }); await press('.miniRelA [value=old_off]'); T('off again', on('recommendbyauthorplugin') !== '1' && on('recommendbysimilarityplugin') !== '1');
		await p.goto(S1, { waitUntil: 'networkidle' }); await shot('settings-ready', '.miniRelA');
		for (const x of ['articlesBySameAuthorPage=2', 'articlesBySimilarityPage=7']) { const r = raw(art('soil3', 'en', '?' + x)); T('old address leads to the article, once', r === '301 ' + art('soil3'), r); T('which opens', raw(art('soil3')).startsWith('200')); }

		// ---- the reader
		const g = await br.newContext({ viewport: { width: 1280, height: 900 }, deviceScaleFactor: shots ? 2 : 1 }), r = await g.newPage(); watch(r);
		await r.goto(art('heart1'), { waitUntil: 'networkidle' }); const list = k => r.locator(`#miniRel-${k} + ul li`), t = () => r.textContent('.miniRel');
		T('two lists', await list('a').count() === 1 && await list('s').count() >= 1 && /Patient records/.test(await list('a').first().textContent()) && !/Patient records/.test((await list('s').allTextContents()).join()), await t()); await shot('article-en', '.miniRel', r);
		{ const l = await r.locator('.miniRel a').evaluateAll(x => x.map(y => y.href)); let good = 0; for (const u of l) good += (await r.request.get(u)).status() === 200; T('every link opens', good === l.length && l.length > 1, l); }
		T('no script of ours for the reader', !/related\.js/.test(await r.content())); T('the old lists are gone', await r.locator('#articlesBySameAuthorList, #articlesBySimilarityList').count() === 0);
		await r.goto(art('soil3')); T('retracted is suggested only without a notice; unpublished never', !/Unpublished work/.test(await t()));
		await r.goto(art('lone')); T('nothing alike: no empty box', await r.locator('.miniRel').count() === 0 || await r.locator('.miniRel li').count() > 0);
		if (!V) await r.goto(H + 'tj/user/setLocale/ar'); await r.goto(art('teach1', 'ar'), { waitUntil: 'networkidle' });
		T('Arabic: right to left, in Arabic', await r.getAttribute('.miniRel', 'dir') === 'rtl' && /بحوث أخرى للمؤلفين/.test(await t()) && /التعلم التعاوني وتنمية التفكير/.test(await t()), await t()); await shot('article-ar', '.miniRel', r);
		await r.setViewportSize({ width: 360, height: 740 }); T('a phone: nothing sticks out', await r.evaluate(() => { const b = document.querySelector('.miniRel'); return b.scrollWidth <= b.clientWidth + 1 && b.getBoundingClientRect().right <= innerWidth + 1 && b.getBoundingClientRect().left >= -1; })); await shot('article-phone', '.miniRel', r);

		// ---- publishing and unpublishing through OJS; the background
		const tok = await p.evaluate(() => (window.pkp && pkp.currentUser && pkp.currentUser.csrfToken) || window.MINI_REL.csrf), sid = id('heart3'), pid = q(`SELECT current_publication_id FROM submissions WHERE submission_id=${sid}`);
		const api = (w) => p.request.put(`${H}tj/api/v1/submissions/${sid}/publications/${pid}/${w}`, { headers: { 'X-Csrf-Token': tok, 'Content-Type': 'application/json' }, data: {} });
		const old = () => { const t = new Date(Date.now() - 2e5); if (fs.existsSync(D + 'c1.dirty')) fs.utimesSync(D + 'c1.dirty', t, t); const b = FILES + '/miniManager/bg.tick'; if (fs.existsSync(b)) fs.utimesSync(b, t, t); };
		const later = async (what) => { const at = state().at; for (let i = 0; i < 25; i++) { old(); execSync(`curl -s -o /dev/null '${art('lone')}'`); await new Promise(z => setTimeout(z, 1200)); if (state().at > at && !fs.existsSync(D + 'c1.work')) return true; } console.log('     ' + what, JSON.stringify(state()), fs.readdirSync(D)); return false; };
		fs.rmSync(D + 'c1.dirty', { force: true }); let a = await api('unpublish'); T('unpublished in OJS', a.ok(), [a.status(), (await a.text()).slice(0, 300)]); T('and noted', fs.existsSync(D + 'c1.dirty'));
		await r.goto(art('heart1', 'en')); T('gone from the lists at once', !/Patient records/.test(await r.locator('.miniRel').textContent().catch(() => ''))); await new Promise(z => setTimeout(z, 1100));
		T('prepared again in the background', await later('unpublish')); T('and it has no card left', q(`SELECT COUNT(*) FROM submission_settings WHERE submission_id=${sid} AND setting_name LIKE 'miniRel%'`) === '0');
		a = await api('publish'); T('published in OJS', a.ok(), [a.status(), (await a.text()).slice(0, 300)]); await new Promise(z => setTimeout(z, 1100)); T('prepared again', await later('publish')); T('back in the lists', q(`SELECT setting_value FROM submission_settings WHERE submission_id=${id('heart1')} AND setting_name='miniRelated'`).includes(sid));

		// ---- rights
		T('a visitor gets no page', !/miniRelA/.test(await (await r.request.get(S1)).text()));
	} catch (e) { T('stopped: ' + e.message.slice(0, 400), false); if (shots) await p.screenshot({ path: shots + '/stopped.png' }).catch(() => 0); }
	T('no error of a script or a page', !errs.length, errs); await br.close(); console.log(`${bad ? 'BAD ' : 'ok  '} mini-related related articles: ${ok} right, ${bad} wrong`); process.exit(bad ? 1 : 0);
})();
