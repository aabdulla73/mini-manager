// t1110b.js PORT V35 OJS_DIR : the forms where authors write: contributor (ROR) and the submission wizard (highlights). Leaves pictures in /tmp/w.
const { chromium } = require('playwright'), { execSync } = require('child_process'), path = require('path');
const [, , port, v35, OJS] = process.argv, V = v35 === '1', DB = V ? 'f35' : 'f34', H = `http://127.0.0.1:${port}/index.php/`, U = H + 'tj/' + (V ? 'en/' : '');
let ok = 0, bad = 0; const T = (n, c, x) => { if (c) ok++; else { bad++; console.log('BAD  mini-1110b: ' + n, JSON.stringify(x)); } };
const q = s => execSync('mysql -uroot -N -r --default-character-set=utf8mb4 ' + DB, { input: s }).toString().trim();
execSync('mkdir -p /tmp/w');
(async () => {
	const br = await chromium.launch(), c = await br.newContext({ viewport: { width: 1400, height: 1000 } }), a = await c.newPage(), errs = []; a.setDefaultTimeout(20000); a.on('pageerror', e => errs.push(e.message));
	await c.route('https://api.ror.org/**', r => r.fulfill({ json: { items: [{ names: [{ value: 'Tikrit University', types: ['ror_display', 'label'], lang: 'en' }], locations: [{ geonames_details: { name: 'Tikrit', country_name: 'Iraq' } }] }] }, headers: { 'access-control-allow-origin': '*' } }));
	try {
		if (!V) await a.goto(H + 'tj/user/setLocale/en'); await a.goto(U + 'login'); await a.fill('[name=username]', 'admin'); await a.fill('[name=password]', 'admin123'); await Promise.all([a.waitForNavigation(), a.press('[name=password]', 'Enter')]);
		const sid = +q("SELECT submission_id FROM submissions WHERE context_id=1 AND status=1 ORDER BY submission_id DESC LIMIT 1");
		await a.goto(V ? U + `dashboard/editorial?workflowSubmissionId=${sid}&workflowMenuKey=publication_contributors` : U + `workflow/index/${sid}/5#publication/contributors`, { waitUntil: 'networkidle' });
		await a.locator('button:has-text("Edit"):visible').last().click(); await a.waitForTimeout(1500);
		const f = a.locator(V ? 'input[role=combobox]:visible' : 'input[id*="affiliation"]:visible').first(); T('contributor: field', await f.count() === 1);
		if (await f.count()) { await f.click(); await f.fill(''); await f.pressSequentially('Tikr', { delay: 30 }); await a.waitForTimeout(900); await a.screenshot({ path: `/tmp/w/con${port}.png` }); const role = await f.getAttribute('role');
			if (role === 'combobox') T('contributor: 3.5 has its own list, ours stays away', !await a.locator('.miniRor').isVisible().catch(() => false)); else { await a.locator('.miniRor li').first().click(); T('contributor: chosen', await f.inputValue() === 'Tikrit University', await f.inputValue()); const co = a.locator('select[name=country]:visible'); if (await co.count()) await co.selectOption('IQ'); const w = a.waitForResponse(x => /contributors/.test(x.url()) && x.request().method() !== 'GET'); await a.locator('button:has-text("Save"):visible').last().click(); const r = await w; T('contributor: saved with the name chosen', r.status() === 200 && /Tikrit University/.test(await r.text()), r.status()); } }
		// the wizard of an author
		await a.goto(U + 'submission', { waitUntil: 'networkidle' }); const t = a.locator('[id^=startSubmission-title-control], #startSubmission-title-control'); await a.waitForTimeout(800);
		await a.locator('iframe[id*="startSubmission-title"]').first().waitFor().catch(() => {}); await a.evaluate(() => { const e = window.tinymce && tinymce.get().find(x => /title/.test(x.id)); if (e) { e.setContent('Trial of highlights'); e.fire('change'); e.fire('blur'); } });
		for (const l of await a.locator('input[type=checkbox]:visible').all()) await l.check(); for (const n of ['locale', 'sectionId', 'userGroupId']) { const r = a.locator(`input[type=radio][name=${n}]:visible`); if (await r.count()) await r.first().check(); }
		await a.screenshot({ path: `/tmp/w/start${port}.png`, fullPage: true }); await Promise.all([a.waitForURL(/submission\?id=\d+/), a.locator('button:has-text("Begin Submission")').click()]); await a.waitForTimeout(1500);
		const id = +a.url().match(/id=(\d+)/)[1]; const h = a.locator('[id*=ojsmHighlights-control]:visible'); for (let i = 0; i < 4 && !await h.count(); i++) { await a.locator('button:has-text("Continue"):visible').last().click(); await a.waitForTimeout(900); }
		T('wizard: the field stands there', await h.count() >= 1, a.url()); await h.first().fill('One clear result\nYield p<0.05'); await h.first().scrollIntoViewIfNeeded(); await a.screenshot({ path: `/tmp/w/wiz${port}.png` }); await a.locator('button:has-text("Save for Later"):visible').first().click(); await a.waitForTimeout(3000);
		T('wizard: saved', /One clear result/.test(q(`SELECT ps.setting_value FROM publication_settings ps JOIN publications p USING(publication_id) WHERE p.submission_id=${id} AND setting_name='ojsmHighlights'`)));
		await a.goto(U + 'submission?id=' + id, { waitUntil: 'networkidle' }); for (let i = 0; i < 4 && !await h.count(); i++) { await a.locator('button:has-text("Continue"):visible').last().click(); await a.waitForTimeout(900); } T('wizard: read again', /p<0\.05/.test(await h.first().inputValue()));
		q(`DELETE FROM submissions WHERE submission_id=${id}`); T('no error in the page', !errs.length, errs);
	} catch (e) { T('the run', false, e.message.slice(0, 500)); await a.screenshot({ path: `/tmp/w/err${port}.png` }); }
	await br.close(); console.log(`mini 1.1.0 forms (${V ? 3.5 : 3.4}): ${ok} right, ${bad} wrong`);
})();
