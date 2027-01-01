// node tc171.js PORT OUTDIR is35 "IDS"   (IDS from tc171.php: "reviewed archive tool editorial")
// 1.71.1 transparency card: the four article pages for a reader (card / note / note / nothing),
// the settings page (three tabs) for a journal manager, the three styles, Arabic and English.
const { chromium } = require(process.env.PLAYWRIGHT || 'playwright');
const [port, out, v35, ids] = [process.argv[2], process.argv[3], process.argv[4] === '1', (process.argv[5] || '1 2 3 4').split(' ')];
const fs = require('fs');
fs.mkdirSync(out, { recursive: true });
(async () => {
  const b = await chromium.launch({ ...(process.env.CHROME ? { executablePath: process.env.CHROME } : {}), args: ['--no-sandbox'] });
  const base = `http://127.0.0.1:${port}/index.php/tj/`;
  const L = v35 ? 'en/' : '';
  let bad = 0;
  const check = (name, cond, info = '') => { if (!cond) bad++; console.log((cond ? 'ok   ' : 'BAD  ') + name + (info ? '  [' + info + ']' : '')); };
  const watch = p => { const e = []; p.on('pageerror', x => e.push(x.message.slice(0, 160))); return e; };
  const php = async p => ((await p.evaluate(() => document.body ? document.body.innerText : '')).match(/(Fatal error|Uncaught|Warning:|Notice:|Deprecated:)[^\n]{0,160}/) || [''])[0];
  let cur = 'en';
  const art = sid => base + (v35 ? cur + '/' : '') + 'article/view/' + sid;
  const lang = async (p, l) => { cur = l; if (v35) return; await p.goto(base + (v35 ? l + '/' : '') + 'user/setLocale/' + (l === 'ar' ? 'ar' : 'en') + '?source=' + encodeURIComponent('/index.php/tj/' + (v35 ? l + '/' : ''))).catch(() => {}); };
  // reader
  const rc = await b.newContext({ viewport: { width: 1280, height: 900 } });
  const r = await rc.newPage();
  const re = watch(r);
  const want = [['reviewed', '.miniTc--card'], ['archive', '.miniTc--note'], ['tool', '.miniTc--note'], ['editorial', null]];
  for (let i = 0; i < 4; i++) {
    const res = await r.goto(art(ids[i]), { waitUntil: 'networkidle', timeout: 60000 });
    const e = await php(r);
    check(want[i][0] + ' page loads', res && res.status() === 200 && !e, (res && res.status()) + ' ' + e);
    const has = await r.evaluate(() => ({ card: !!document.querySelector('.miniTc--card,.miniTc--strip,.miniTc--time'), note: !!document.querySelector('.miniTc--note'), adm: !!document.querySelector('.miniTc__adm') }));
    if (want[i][1] === '.miniTc--card') check(want[i][0] + ': full card', has.card && !has.note);
    else if (want[i][1]) check(want[i][0] + ': archive note', has.note && !has.card);
    else check(want[i][0] + ': nothing', !has.card && !has.note);
    check(want[i][0] + ': no manager line for readers', !has.adm);
    const el = await r.$('.miniTc');
    if (el) await el.screenshot({ path: `${out}/reader-${want[i][0]}-en.png` });
  }
  const txt = await (await r.goto(art(ids[0]), { waitUntil: 'networkidle' }), r.evaluate(() => (document.querySelector('.miniTc') || {}).innerText || ''));
  check('card: 2 reviewers, 2 rounds, 81 days', /2 reviewers/.test(txt) && /2 rounds/.test(txt) && /81 days/.test(txt), txt.replace(/\s+/g, ' ').slice(0, 200));
  check('card: indexes and COPE', /DOAJ/.test(txt) && /EBSCO/.test(txt) && /COPE/.test(txt));
  await r.screenshot({ path: `${out}/reader-article-page-en.png`, fullPage: true });
  await lang(r, 'ar');
  await r.goto(art(ids[0]), { waitUntil: 'networkidle' });
  const tar = await r.evaluate(() => { const c = document.querySelector('.miniTc'); return c ? { t: c.innerText, d: c.getAttribute('dir') } : null; });
  check('Arabic card', tar && tar.d === 'rtl' && /محكّمان/.test(tar.t) && /جولتان/.test(tar.t), tar ? tar.t.replace(/\s+/g, ' ').slice(0, 160) : 'none');
  if (await r.$('.miniTc')) await (await r.$('.miniTc')).screenshot({ path: `${out}/reader-reviewed-ar.png` });
  await r.goto(art(ids[1]), { waitUntil: 'networkidle' });
  if (await r.$('.miniTc')) await (await r.$('.miniTc')).screenshot({ path: `${out}/reader-archive-ar.png` });
  check('reader pages: no JS errors', !re.length, re.join(' | '));
  // journal manager
  cur = 'en';
  const mc = await b.newContext({ viewport: { width: 1440, height: 1000 } });
  const m = await mc.newPage();
  const me = watch(m);
  await m.goto(base + L + 'login');
  await m.fill('input[name=username]', 'admin'); await m.fill('input[name=password]', 'admin123');
  await Promise.all([m.waitForNavigation(), m.press('input[name=password]', 'Enter')]);
  const cfgU = () => base + (v35 ? cur + '/' : '') + 'minimanager/transparency';
  for (const t of ['rules', 'look', 'articles']) {
    const res = await m.goto(cfgU() + '?tab=' + t, { waitUntil: 'networkidle', timeout: 60000 });
    const e = await php(m);
    check('settings ' + t + ' loads', res && res.status() === 200 && !e && !!(await m.$('.miniTcA')), (res && res.status()) + ' ' + e);
    await m.screenshot({ path: `${out}/settings-${t}-en.png`, fullPage: true });
  }
  await m.goto(cfgU() + '?tab=rules', { waitUntil: 'networkidle' });
  const sum = await m.evaluate(() => (document.querySelector('.miniTcA__sum') || {}).innerText || '');
  check('preview counts', /Of 4 published/.test(sum) && /1 show the full card, 2 count as older/.test(sum) && /1 show nothing/.test(sum), sum);
  // preview without saving: count by submission date with every detection off -> archive article shows (what PKP's label does)
  await m.check('input[name=ref][value=all]');
  for (const n of ['noReview', 'dates']) await m.uncheck(`input[name=${n}]`);
  await Promise.all([m.waitForNavigation(), m.click('button[value=preview]')]);
  const sum2 = await m.evaluate(() => (document.querySelector('.miniTcA__sum') || {}).innerText || '');
  check('preview (unsaved) changes the counts', /3 show the full card/.test(sum2) && !!(await m.$('.miniEd__warnTxt')), sum2);
  await m.screenshot({ path: `${out}/settings-preview-en.png`, fullPage: true });
  await m.goto(cfgU() + '?tab=rules', { waitUntil: 'networkidle' });
  const sum3 = await m.evaluate(() => (document.querySelector('.miniTcA__sum') || {}).innerText || '');
  check('preview did not save', /1 show the full card/.test(sum3), sum3);
  // 1.96.0: three questions, only the field of the choice in force; the real card before saving; every field back after a save
  const vis = () => m.evaluate(() => ['start_pub', 'start_sub', 'issueId', 'note_en', 'sections[]'].filter((n) => { const e = document.querySelector(`[name="${n}"]`); return e && e.offsetParent; }).join());
  const keep = await m.evaluate(() => [...new FormData(document.querySelector('.miniTcA form input[name=form]').form)].filter(([k]) => k !== 'csrfToken').map((x) => x.join('=')).join('&'));
  for (const [v, w] of [['all', ''], ['pub', 'start_pub'], ['sub', 'start_sub'], ['iss', 'issueId']]) {
    await m.check(`input[name=ref][value=${v}]`); await m.check('input[name=legacy][value=none]'); await m.check('input[name=secmode][value=all]');
    check('question 1 "' + v + '" shows only its field', await vis() === w, await vis());
  }
  await m.check('input[name=legacy][value=note]'); await m.check('input[name=secmode][value=some]');
  check('sections and note text appear with their choices', await vis() === 'issueId,note_en,sections[]', await vis());
  await m.goto(cfgU() + '?tab=rules', { waitUntil: 'networkidle' });
  await m.check('input[name=legacy][value=note]'); await m.fill('textarea[name=note_en]', 'Preview text <b>x</b>');
  await Promise.all([m.waitForNavigation(), m.click('button[value=card]')]);
  const cp = await m.evaluate(() => { const g = (s) => { const e = document.querySelector(s); return e ? e.innerText : ''; }; return { full: !!document.querySelector('[data-cp=full] .miniTc--card'), old: g('[data-cp=old]'), un: g('.miniEd__warnTxt') }; });
  check('preview: the real card in both forms, nothing saved', cp.full && /Preview text <b>x<\/b>/.test(cp.old) && /Not saved/.test(cp.un), JSON.stringify(cp).slice(0, 300));
  await (await m.$('#miniTcCp')).screenshot({ path: `${out}/settings-card-preview-en.png` });
  check('preview: the card has its style', await m.evaluate(() => getComputedStyle(document.querySelector('[data-cp=full] .miniTc__in')).borderTopWidth === '1px' && (document.querySelector('[data-cp=old] .miniTc--note svg') || { getBoundingClientRect: () => ({ width: 1 }) }).getBoundingClientRect().width < 60));
  await m.selectOption('#miniTcSid', ids[1]); await m.check('input[name=legacy][value=dates]');
  await Promise.all([m.waitForNavigation(), m.click('#miniTcCp button[value=card]')]);
  check('preview of a chosen article', (await m.inputValue('#miniTcSid')) === ids[1] && !!(await m.$('[data-cp=old] .miniTc--card')) && /older article/.test(await m.innerText('#miniTcCp')));
  await m.goto(cfgU() + '?tab=rules', { waitUntil: 'networkidle' });
  const read = () => m.evaluate(() => [...new FormData(document.querySelector('.miniTcA form input[name=form]').form)].filter(([k]) => k !== 'csrfToken').map((x) => x.join('=')).join('&'));
  check('previews saved nothing', await read() === keep, await read() + ' / ' + keep);
  const sec = await m.evaluate(() => [...document.querySelectorAll('input[name="sections[]"]')].map((e) => e.value));
  for (const set of [async () => { await m.check('input[name=ref][value=sub]'); await m.fill('input[name=start_sub]', '2025-03').catch(() => {}); await m.check('input[name=secmode][value=some]'); await m.check(`input[name="sections[]"][value="${sec[0]}"]`); await m.check('input[name=legacy][value=note]'); await m.fill('textarea[name=note_ar]', 'نص «تجربة»'); await m.fill('textarea[name=note_en]', 'Text & "quotes"'); },
    async () => { await m.check('input[name=ref][value=iss]'); await m.selectOption('select[name=issueId]', { index: 1 }); await m.check('input[name=secmode][value=all]'); await m.check('input[name=legacy][value=dates]'); await m.uncheck('input[name=dates]'); },
    async () => { await m.check('input[name=ref][value=pub]'); await m.fill('input[name=start_pub]', '2024-11'); await m.uncheck('input[name=noReview]'); await m.check('input[name=legacy][value=none]'); }]) {
    await m.goto(cfgU() + '?tab=rules', { waitUntil: 'networkidle' }); await set();
    const norm = (x) => x.split('&').filter((y) => !/^start_/.test(y) || y === 'start_' + (x.match(/ref=(pub|sub)/) || [])[1] + '=' + (y.split('=')[1])).filter((y) => /ref=iss/.test(x) || !/^issueId/.test(y)).filter((y) => /secmode=some/.test(x) || !/^sections/.test(y)).join('&');
    const before = norm(await read());
    await Promise.all([m.waitForNavigation(), m.click('.miniTcA button[value=rules]')]);
    await m.goto(cfgU() + '?tab=rules', { waitUntil: 'networkidle' });
    check('the form comes back as saved: ' + before.split('&')[1], norm(await read()) === before, norm(await read()) + ' / ' + before);
  }
  await m.goto(cfgU() + '?tab=look', { waitUntil: 'networkidle' });
  const look0 = await read();
  await m.check('input[name=style][value=strip]');
  await Promise.all([m.waitForNavigation(), m.click('button[value=card]')]);
  check('look: preview of a style that is not saved', !!(await m.$('[data-cp=full] .miniTc--strip')));
  await m.goto(cfgU() + '?tab=look', { waitUntil: 'networkidle' });
  check('look: preview saved nothing', await read() === look0);
  // back to the first settings
  await m.goto(cfgU() + '?tab=rules', { waitUntil: 'networkidle' });
  await m.evaluate((q) => { const f = document.querySelector('.miniTcA form input[name=form]').form, p = new URLSearchParams(q); for (const e of f.elements) { if (!e.name || e.name === 'csrfToken' || e.type === 'submit' || e.type === 'hidden') continue; if (e.type === 'radio' || e.type === 'checkbox') e.checked = p.getAll(e.name).includes(e.value); else e.value = p.get(e.name) || ''; } }, keep.split('&').map((x) => { const i = x.indexOf('='); return encodeURIComponent(x.slice(0, i)) + '=' + encodeURIComponent(x.slice(i + 1)); }).join('&'));
  await Promise.all([m.waitForNavigation(), m.click('.miniTcA button[value=rules]')]);
  // statistics: the numbers lead to their articles
  await m.goto(cfgU() + '?tab=articles', { waitUntil: 'networkidle' });
  const why = await m.evaluate(() => [...document.querySelectorAll('.miniTcA__n')].map((a) => [a.dataset.why, +a.textContent]));
  check('statistics: the reasons add up to all articles', why.slice(0, -1).reduce((a, x) => a + x[1], 0) === why[why.length - 1][1] && why[why.length - 1][1] === 4, JSON.stringify(why));
  for (const [w, n] of why) { await m.goto(cfgU() + '?tab=articles&why=' + w, { waitUntil: 'networkidle' }); const c = await m.locator('select[name^="ov["]').count(); check('statistics: "' + (w || 'all') + '" lists its ' + n, c === n, c); }
  await m.goto(cfgU() + '?tab=articles', { waitUntil: 'networkidle' }); await m.screenshot({ path: `${out}/settings-stats-en.png`, fullPage: true });
  // manager line on the article page
  await m.goto(art(ids[1]), { waitUntil: 'networkidle' });
  check('manager sees why', !!(await m.$('.miniTc__adm')));
  // per-article choice: show the archive article
  await m.goto(cfgU() + '?tab=articles&q=' + ids[1], { waitUntil: 'networkidle' });
  await m.selectOption(`select[name="ov[${ids[1]}]"]`, 'show');
  await Promise.all([m.waitForNavigation(), m.click('button[value=over]')]);
  await m.goto(art(ids[1]), { waitUntil: 'networkidle' });
  check('per-article choice shows the card', !!(await m.$('.miniTc--card')));
  await m.goto(cfgU() + '?tab=articles&q=' + ids[1], { waitUntil: 'networkidle' });
  await m.selectOption(`select[name="ov[${ids[1]}]"]`, '');
  await Promise.all([m.waitForNavigation(), m.click('button[value=over]')]);
  // styles
  for (const s of ['strip', 'time']) {
    await m.goto(cfgU() + '?tab=look', { waitUntil: 'networkidle' });
    await m.check(`input[name=style][value=${s}]`);
    if (s === 'time') await m.check('input[name=place][value=details]');
    await Promise.all([m.waitForNavigation(), m.click('button[value=look]')]);
    const pr = await rc.newPage();
    await pr.goto(art(ids[0]), { waitUntil: 'networkidle' });
    check('style ' + s, !!(await pr.$('.miniTc--' + s)));
    if (s === 'strip') { const sm = await pr.$('.miniTc--strip summary'); if (sm) { await (await pr.$('.miniTc')).screenshot({ path: `${out}/reader-strip-closed-ar.png` }); await sm.click(); } }
    if (await pr.$('.miniTc')) await (await pr.$('.miniTc')).screenshot({ path: `${out}/reader-${s}-ar.png` });
    await pr.screenshot({ path: `${out}/reader-${s}-page-ar.png`, fullPage: true });
    await pr.close();
  }
  await m.goto(cfgU() + '?tab=look', { waitUntil: 'networkidle' });
  await m.check('input[name=style][value=card]'); await m.check('input[name=place][value=main]');
  await Promise.all([m.waitForNavigation(), m.click('button[value=look]')]);
  await lang(m, 'ar');
  for (const t of ['rules', 'look', 'articles']) {
    await m.goto(cfgU() + '?tab=' + t, { waitUntil: 'networkidle' });
    await m.screenshot({ path: `${out}/settings-${t}-ar.png`, fullPage: true });
  }
  check('manager pages: no JS errors', !me.length, me.join(' | '));
  console.log('tc171.js: BAD=' + bad);
  await b.close();
})();
