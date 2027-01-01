// tstay.js PORT V35 DB OJS : after a switch is pressed the page stays at the card of its tool, with «Settings» in sight and the answer in the card.
const { chromium } = require('playwright'), { execSync } = require('child_process'); const [, , port, v35, DB, OJS] = process.argv, V = v35 === '1', H = `http://127.0.0.1:${port}/index.php/`, W = t => new Promise(r => setTimeout(r, t));
let ok = 0, bad = 0; const T = (n, c, x) => { if (c) ok++; else { bad++; console.log('BAD  stay: ' + n, JSON.stringify(x)); } };
(async () => {
	execSync(`php ${__dirname}/set.php ${OJS} mini:enabled=1 mini:relOn=0 mini:rorOn=0 mini:crossrefCheckOn=0 mini:rdOn=0`); await W(2600);
	const b = await chromium.launch(), errs = [];
	for (const [w, h] of [[1300, 800], [390, 800]]) {
		const a = await (await b.newContext({ viewport: { width: w, height: h } })).newPage(); a.on('pageerror', e => errs.push(e.message)); a.setDefaultTimeout(20000);
		await a.goto(H + 'tj/' + (V ? 'en/' : '') + 'login'); await a.fill('[name=username]', 'admin'); await a.fill('[name=password]', 'admin123'); await Promise.all([a.waitForNavigation(), a.press('[name=password]', 'Enter')]);
		for (const l of ['en', 'ar']) {
			if (!V) await a.goto(H + 'tj/user/setLocale/' + l); await a.goto(H + 'tj/' + (V ? l + '/' : '') + 'minimanager', { waitUntil: 'networkidle' });
			for (const id of ['related_articles', 'pdf_reader', 'ror_lookup', 'look']) for (const way of ['mouse', 'key']) {
				const n = [w, l, id, way].join(' '), sw = a.locator(`#${id} [role=switch]`), top = () => a.evaluate(i => document.getElementById(i).getBoundingClientRect().top, id), was = await sw.getAttribute('aria-checked');
				await a.evaluate(i => document.getElementById(i).scrollIntoView({ block: 'center' }), id); await W(150); const t0 = await top();
				if (way === 'key') { await sw.focus(); await a.keyboard.press('Shift+Tab'); await a.keyboard.press('Tab'); } const t1 = await top();
				await Promise.all([a.waitForNavigation({ waitUntil: 'load' }), way === 'key' ? a.keyboard.press('Enter') : sw.click()]); await W(900); const t2 = await top(), now = await sw.getAttribute('aria-checked');
				T(n + ': turned', now !== was, [was, now]); T(n + ': the card stayed', Math.abs(t2 - t1) <= 2, [t0, t1, t2]);
				T(n + ': the answer in the card, once', await a.locator(`#${id} .miniP__say`).count() === 1 && await a.locator('.miniH [role=status]').count() === 1);
				if (id !== 'look') { const s = a.locator(`#${id} .miniP__open`); T(n + ': settings', now === 'true' ? await s.evaluate(e => { const r = e.getBoundingClientRect(); return r.top >= 0 && r.bottom <= innerHeight; }) : await s.count() === 0); }
				if (way === 'key') T(n + ': the keyboard stays', await sw.evaluate(e => e === document.activeElement));
				if (way === 'mouse' && id === 'pdf_reader' && l === 'ar') await a.screenshot({ path: `/tmp/w/stay-${port}-${w}.png` });
				if (now === 'true' && id === 'ror_lookup' && way === 'mouse') { const s = a.locator(`#${id} .miniP__open`); await s.click(); await a.waitForSelector(`#${id} .miniP__frame:not([hidden])`); T(n + ': the answer goes when the settings open', !await a.locator(`#${id} .miniP__say`).isVisible()); await s.click(); }
			}
		}
		// without the script the address leads to the card
		const c = await b.newContext({ viewport: { width: w, height: h }, storageState: await a.context().storageState() }), q = await c.newPage(); await q.route('**/panel.js*', r => r.abort()); await q.goto(H + 'tj/' + (V ? 'en/' : '') + 'minimanager', { waitUntil: 'networkidle' });
		await Promise.all([q.waitForNavigation({ waitUntil: 'load' }), q.click('#ror_lookup [role=switch]')]); await W(900); const y = await q.evaluate(() => document.getElementById('ror_lookup').getBoundingClientRect().top); T(w + ' without the script: at the card', y >= 0 && y < h - 100, y);
	}
	T('no error', !errs.length, errs); console.log(`${bad ? 'BAD ' : 'ok  '} stay: ${ok} right, ${bad} wrong`); await b.close();
})().catch(e => { console.log('BAD  stay: ' + e.message); process.exit(1); });
