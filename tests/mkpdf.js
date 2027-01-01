// node mkpdf.js : two small papers for the tests of the PDF reader, in pdf/ (invented text)
const { chromium } = require('playwright');
(async () => {
	const b = await chromium.launch(), p = await b.newPage();
	const en = i => `<h2>${i}. Section ${i}</h2><p>` + `Soil moisture was measured in ${i * 7} plots near the river, and the sensor readings were compared with oven drying. The difference stayed below two percent. `.repeat(9) + '</p>';
	const ar = i => `<h2>${i}. المبحث ${i}</h2><p>` + `قيست رطوبة التربة في ${i * 7} موقعًا قرب النهر، وقورنت قراءات المجس بطريقة التجفيف، وبقي الفرق أقل من اثنين بالمئة. `.repeat(9) + '</p>';
	const doc = (f, t, d) => `<html dir="${d}"><style>body{font:15px/1.8 "Noto Naskh Arabic","DejaVu Sans",serif;margin:0}h1{font-size:24px}h2{font-size:18px}section{break-after:page}</style><h1>${t}</h1>` + [1, 2, 3, 4, 5, 6].map(i => `<section>${f(i)}${f(i + 6)}${i === 4 ? '<p>zirconium marker</p><p>علامة الزركونيوم</p>' : ''}</section>`).join('') + '</html>';
	await p.setContent(doc(en, 'Low-cost sensors for soil moisture', 'ltr')); await p.pdf({ path: __dirname + '/pdf/en.pdf', format: 'A4', margin: { top: '20mm', bottom: '20mm', left: '20mm', right: '20mm' } });
	await p.setContent(doc(ar, 'مجسات قليلة الكلفة لقياس رطوبة التربة', 'rtl')); await p.pdf({ path: __dirname + '/pdf/ar.pdf', format: 'A4', margin: { top: '20mm', bottom: '20mm', left: '20mm', right: '20mm' }, tagged: true });
	await b.close();
})();
