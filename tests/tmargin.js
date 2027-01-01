// tmargin.js PORT V35 DB OJS_DIR [shots] : the default theme: the note of the transparency card and the line for managers begin where the abstract begins.
const { chromium } = require('playwright'), { execSync } = require('child_process');
const [, , port, v35, DB, OJS, shots] = process.argv, V = v35 === '1', H = `http://127.0.0.1:${port}/index.php/tj/`, q = s => execSync('mysql -uroot -N ' + DB, { input: s }).toString().trim(), sleep = ms => new Promise(r => setTimeout(r, ms));
(async () => {
	q("DELETE FROM plugin_settings WHERE plugin_name='minimanagerplugin' AND setting_name='tcCfg'"); execSync(`php '${__dirname}/set.php' '${OJS}' minimanagerplugin:enabled=1 mini:tcOn=1`); await sleep(2500);
	const br = await chromium.launch(), p = await (await br.newContext({ viewport: { width: 1360, height: 1000 }, deviceScaleFactor: shots ? 2 : 1 })).newPage(); let ok = 0, bad = 0;
	await p.goto(H + (V ? 'en/' : '') + 'login'); await p.fill('[name=username]', 'admin'); await p.fill('[name=password]', 'admin123'); await Promise.all([p.waitForNavigation(), p.press('[name=password]', 'Enter')]);
	for (const id of q("SELECT submission_id FROM submissions WHERE context_id=1 AND status=3 ORDER BY 1 DESC LIMIT 25").split('\n')) for (const l of V ? ['en/', 'ar/'] : ['']) for (const w of [1360, 390]) {
		await p.setViewportSize({ width: w, height: 1000 }); await p.goto(H + l + 'article/view/' + id); const m = await p.evaluate(() => { const L = e => { const r = e.getBoundingClientRect(); return [Math.round(r.left), Math.round(r.right)]; }, a = document.querySelector('.main_entry .item.abstract h2'), n = document.querySelector('.miniTc__note, .miniTc__in'), d = document.querySelector('.miniTc__adm'); return a && d ? { a: L(a), n: n && L(n), d: L(d) } : null; });
		if (!m) continue; const near = (x) => !x || (Math.abs(x[0] - m.a[0]) < 3 && Math.abs(x[1] - m.a[1]) < 3); if (near(m.n) && near(m.d)) ok++; else { bad++; console.log(id, l, w, JSON.stringify(m)); }
		if (shots && m.n && w > 400 && !global.done) { global.done = 1; await p.locator('.miniTc').first().scrollIntoViewIfNeeded(); await p.screenshot({ path: shots + '/margin.png' }); }
	}
	await br.close(); console.log(`${bad || !ok ? 'BAD ' : 'ok  '} mini-margin: ${ok} right, ${bad} wrong`); process.exit(bad ? 1 : 0);
})();
