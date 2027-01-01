// tror.js PORT V35 [OFFLINE] : affiliation suggestions against the real register (api.ror.org). Needs the internet; not part of all.sh.
const { chromium } = require('playwright'); const [, , port, v35] = process.argv, V = v35 === '1', H = `http://127.0.0.1:${port}/index.php/tj/`;
let ok = 0, bad = 0; const T = (n, c, x) => { if (c) ok++; else { bad++; console.log('BAD  ror: ' + n, JSON.stringify(x)); } };
(async () => {
	const br = await chromium.launch(process.env.HTTPS_PROXY ? { proxy: { server: process.env.HTTPS_PROXY, bypass: '127.0.0.1' } } : {}), c = await br.newContext({ viewport: { width: 1200, height: 1100 }, ignoreHTTPSErrors: true }), a = await c.newPage(); a.setDefaultTimeout(20000);
	for (const l of ['en', 'ar']) {
		if (!V) await a.goto(H + 'user/setLocale/' + l); await a.goto(H + (V ? l + '/' : '') + 'user/register', { waitUntil: 'networkidle' }); const f = a.locator('input[name=affiliation]');
		for (const [q, w] of [['Tikr', /Tikrit|تكريت/], ['Baghd', /Baghdad|بغداد/], ['University of Bagh', /University of Baghdad|جامعة بغداد/], ['Univ Tik', /Tikrit|تكريت/], ['Harvard Un', /^(Harvard University|هارفارد|جامعة هارف)/], ["Xi'an Jiao", /Xi.an Jiaotong|شيان|شيآن/], ['L\u2019Aqui', /Aquila/], ["King's College Lon", /King.s College London/], ['Tikrit University, Iraq', /Tikrit|تكريت/], ['تكر', /تكريت/], ['جامعة بغ', /جامعة بغداد/], ['a/b (c) "', null], ['L\u2019Aquila Italia', /Aquila/], ['Foobarix University', 0], ['constructor', null], ['zzqqxx', null]]) {
			await f.fill(''); await f.pressSequentially(q, { delay: 25 }); await a.waitForTimeout(2200); const li = a.locator('.miniRor li:visible'), n = await li.count(), t = n ? await li.allInnerTexts() : [];
			if (w === 0) T(`${l} «${q}»: nothing unrelated`, n === 0, t); else if (w) T(`${l} «${q}»`, n > 0 && (q === 'Harvard Un' ? w.test(t[0]) : t.some(x => w.test(x))), t); else T(`${l} «${q}»: no fault`, true, t); if (q === 'جامعة بغ') await a.screenshot({ path: `/tmp/w/ror-${l}-${port}.png` }); }
		await f.fill(''); await f.pressSequentially('Tikr', { delay: 25 }); await a.locator('.miniRor li').first().waitFor(); await a.keyboard.press('ArrowDown'); await a.keyboard.press('Enter'); T(l + ': chosen by the keyboard', /Tikrit|تكريت/.test(await f.inputValue()), await f.inputValue());
	}
	await br.close(); console.log(`ror (${V ? 3.5 : 3.4}): ${ok} right, ${bad} wrong`);
})();
