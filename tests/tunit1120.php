<?php
/** php tunit1120.php OJS_DIR   The pure parts of the three tools of 1.120.0, and the file for Crossref. The plugin must be installed there. */
require __DIR__ . '/boot.php';

use APP\plugins\generic\miniManager\classes\{KeywordCloud, ReferenceLinks, HowToCite};

$pl = \PKP\plugins\PluginRegistry::loadPlugin('generic', 'miniManager', 1);
$ok = $bad = 0;
$T = function ($n, $c, $x = null) use (&$ok, &$bad) {
    $c ? $ok++ : $bad++;
    $c || print("BAD  tunit1120: $n " . json_encode($x, JSON_UNESCAPED_UNICODE) . "\n");
};

// ---- the words
$t = KeywordCloud::tally([['en', 'Soil Salinity', 3], ['en', 'soil salinity.', 1], ['en', 'wheat; barley', 2], ['en', '2015', 9], ['en', 'x', 9], ['en', '<b>Yield</b> &amp; growth', 1], ['ar', 'أسعار النفط', 1], ['ar', 'اسعار النفط', 2], ['ar', 'البطالة، التضخم', 1]], 100);
$T('one word in two ways is one, the commoner way shown', $t['w']['en'][0] === ['Soil Salinity', 4], $t);
$T('a list in one field is taken apart', in_array(['wheat', 2], $t['w']['en'], true) && in_array(['barley', 2], $t['w']['en'], true) && in_array(['التضخم', 1], $t['w']['ar'], true), $t);
$T('no numbers, no single letters', !array_intersect(['2015', 'x'], array_column($t['w']['en'], 0)));
$T('tags gone', in_array(['Yield & growth', 1], $t['w']['en'], true), $t['w']['en']);
$T('Arabic with and without hamza', $t['w']['ar'][0] === ['اسعار النفط', 3], $t['w']['ar']);
$T('how many', $t['all'] === 7, $t['all']);
$c = KeywordCloud::clean([]);
$T('kept in limits', KeywordCloud::clean(['n' => 9999, 'min' => -3, 'look' => 'x', 'order' => [], 'ar' => "<b>كلمات</b>\n المجلة", 'en' => ['a']]) == ['n' => KeywordCloud::MAX, 'min' => 1, 'look' => 'colours', 'pick' => true, 'order' => 'az', 'count' => false, 'ar' => 'كلمات المجلة', 'en' => '']);
$w = ['en' => [['zeta', 9], ['alpha', 3], ['Beta', 1]], 'ar' => [['ملح', 2]]];
$a = KeywordCloud::choose($w, ['en'], $c, 'en');
$T('alphabetical, sizes by number', array_column($a, 0) === ['alpha', 'Beta', 'zeta'] && $a[2][2] === 5 && $a[1][2] === 1, $a);
$T('the most used first', array_column(KeywordCloud::choose($w, ['en'], ['order' => 'top'] + $c, 'en'), 0) === ['zeta', 'alpha', 'Beta']);
$T('a language without words shows the fullest', count(KeywordCloud::choose($w, ['fr'], $c, 'fr')) === 3);
$T('no words, nothing', KeywordCloud::choose([], ['en'], $c, 'en') === []);
$T('all alike: one middle size', array_unique(array_column(KeywordCloud::choose(['en' => [['a1', 1], ['b1', 1]]], ['en'], $c, 'en'), 2)) === [2]);
$T('sidebar: in the place of the old', KeywordCloud::sidebar(['a', KeywordCloud::OLD, 'b'], true) === ['a', KeywordCloud::BLOCK, 'b'] && KeywordCloud::sidebar(['a'], true) === ['a', KeywordCloud::BLOCK] && KeywordCloud::sidebar(['a', KeywordCloud::BLOCK, KeywordCloud::OLD], true) === ['a', KeywordCloud::BLOCK] && KeywordCloud::sidebar(['a', KeywordCloud::BLOCK], false) === ['a']);

// ---- the references
$r = '[12] Smith J, Brown K. Response of barley cultivars to irrigation with saline water. Field Crops. 2015;12(3):45-52.';
$i = fn ($t, $y, $a, $d = '10.5555/A', $type = 'journal-article') => ['DOI' => $d, 'title' => [$t], 'issued' => ['date-parts' => [[$y]]], 'author' => [['family' => $a]], 'type' => $type];
$good = $i('Response of Barley Cultivars to Irrigation with Saline Water.', 2015, 'Smith');
$T('a sure one', ReferenceLinks::pick($r, [$good, $i('Something else that is long enough to count', 2015, 'Smith', '10.5555/b')]) === '10.5555/a');
$T('a year off by one is the same', ReferenceLinks::pick($r, [$i('Response of barley cultivars to irrigation with saline water', 2016, 'Smith')]) !== '');
foreach (['another year' => $i('Response of barley cultivars to irrigation with saline water', 2010, 'Smith'), 'another author' => $i('Response of barley cultivars to irrigation with saline water', 2015, 'Jones'), 'a short title' => $i('Barley cultivars', 2015, 'Smith'),
    'the title of a journal' => $i('Response of barley cultivars to irrigation with saline water', 2015, 'Smith', '10.5555/j', 'journal'), 'no author' => ['author' => []] + $good, 'a broken DOI' => ['DOI' => 'javascript:alert(1)'] + $good, 'a part of a word' => $i('Response of barley cultivars to irrigation with saline wat', 2015, 'Smith')] as $n => $x) {
    $T('not: ' . $n, ReferenceLinks::pick($r, [$x]) === '', $n);
}
$T('two that fit: neither', ReferenceLinks::pick($r, [$good, ['DOI' => '10.5555/pre'] + $good]) === '');
$T('one twice is one', ReferenceLinks::pick($r, [$good, $good]) !== '');
$T('Arabic digits', ReferenceLinks::pick('الجبوري. أثر الري بالمياه المالحة في نمو نبات الشعير. ٢٠١٠', [$i('أثر الري بالمياه المالحة في نمو نبات الشعير', 2010, 'الجبوري')]) !== '');
$T('nothing breaks on nonsense', ReferenceLinks::pick("\xff\xfe", [[], ['title' => 'x'], ['title' => [null]]]) === '');
$T('one key for one reference', ReferenceLinks::key($r) === ReferenceLinks::key(' Smith J, Brown K. <i>Response of barley</i> cultivars to irrigation with saline water. Field Crops. 2015;12(3):45-52') && ReferenceLinks::key($r) !== ReferenceLinks::key(str_replace('2015', '2016', $r)));
$sure = fn ($ref, $title) => ReferenceLinks::pick($ref, [$i($title, 2015, 'Smith')]) !== '';
$T('type 1 is not type 2', !$sure('Smith J. Prevalence of type 2 diabetes in children of the north. 2015.', 'Prevalence of type 1 diabetes in children of the north') && $sure('Smith J. Prevalence of type 1 diabetes in children of the north. 2015.', 'Prevalence of type 1 diabetes in children of the north'));
$T('part 1 is not part 2', !$sure('Smith J. Behaviour of reinforced concrete beams. Part 2. 2015.', 'Behaviour of reinforced concrete beams. Part 1') && !$sure('Smith J. Behaviour of reinforced concrete beams. Part 2. 2015.', 'Behaviour of reinforced concrete beams'));
$T('the beginning or the end of a longer title is not the title', !$sure('Smith J. Behaviour of reinforced concrete beams under fire loading. 2015.', 'Behaviour of reinforced concrete beams') && !$sure('Smith J. A review of the behaviour of reinforced concrete beams. 2015.', 'Behaviour of reinforced concrete beams'));
$T('a title with its subtitle, after a year, in quotes', ReferenceLinks::pick('Smith J. Behaviour of reinforced concrete beams: a study. 2015.', [['subtitle' => ['A study']] + $i('Behaviour of reinforced concrete beams', 2015, 'Smith')]) !== '' && $sure('Smith J 2015 Behaviour of reinforced concrete beams, J. Struct.', 'Behaviour of reinforced concrete beams') && $sure('J. Smith, “Behaviour of reinforced concrete beams,” 2015.', 'Behaviour of reinforced concrete beams'));
$z = 'Effect of zinc on growth of wheat plants';
foreach ([': a two-year field study in Basra.', ', barley and maize.', ' (rice and maize).'] as $x) {
    $T('the title goes on' . $x, !$sure("Smith J. $z$x 2015.", $z));
}
$T('a notice about the article is not the article', !$sure("Smith J. Erratum: $z. 2015.", $z) && !$sure("Smith J. Erratum to: $z. 2015.", $z) && !$sure("Smith J. Reply to “{$z}”. 2015.", $z));
$T('the common styles', $sure("Smith J: $z. Field Crops 2015", $z) && $sure("Smith, J. (2015). $z. Field Crops", $z) && $sure("Smith J. $z, 2015", $z) && $sure("J. Smith, ‘{$z}’, Field Crops, 2015", $z)
    && ReferenceLinks::pick("Smith, J., 2015, $z, Field Crops, 12", [['container-title' => ['Field Crops']] + $i($z, 2015, 'Smith')]) !== '');
$T('vitamin A and vitamin D have two keys', ReferenceLinks::key('Vitamin A in broilers') !== ReferenceLinks::key('Vitamin D in broilers'));
$T('accents', $sure('Smith J. Étude de la résistance du béton armé. 2015.', 'Etude de la resistance du beton arme'));
$T('a DOI before Arabic signs', ReferenceLinks::linkOf('كتاب 10.5555/abc، بغداد', '') === '10.5555/abc' && ReferenceLinks::linkOf('x 10.5555/abc&nbsp;; y', '') === '10.5555/abc');
$T('link: from what was found', ReferenceLinks::linkOf($r, '10.5555/ABC') === '10.5555/abc');
$T('link: a DOI in the text wins', ReferenceLinks::linkOf($r . ' doi:10.5555/own.', '10.5555/x') === '10.5555/own');
$T('no second link', ReferenceLinks::linkOf($r . ' https://doi.org/10.5555/own', '10.5555/x') === '' && ReferenceLinks::linkOf($r . ' http://dx.doi.org/10.5555/own', '') === '');
$T('nothing dangerous', ReferenceLinks::linkOf($r, 'javascript:alert(1)') === '' && ReferenceLinks::linkOf($r, '') === '');

// ---- the file for Crossref
$ns = 'http://www.crossref.org/schema/5.3.1';
$x = new DOMDocument();
$x->loadXML('<doi_batch xmlns="' . $ns . '"><body><journal><journal_article><titles><title>a</title></titles><doi_data><doi>10.5555/soil1</doi><resource>http://x</resource></doi_data><component_list/></journal_article><journal_article><doi_data><doi>10.5555/none</doi></doi_data></journal_article></journal></body></doi_batch>');
$m = new ReflectionMethod(ReferenceLinks::class, 'deposit');
$m->setAccessible(true);
$m->invoke(null, $pl, $x);
$xp = new DOMXPath($x);
$xp->registerNamespace('c', $ns);
$n = $xp->query('//c:doi_data/following-sibling::*[1][self::c:citation_list]/c:citation');
$T('eight references, after the DOI and before the parts', $n->length === 8, $x->saveXML());
$T('a DOI of the text goes along', $xp->query('//c:citation[c:doi="10.5555/plain2"]/c:unstructured_citation')->length === 1 && $xp->query('//c:citation[c:doi="10.5555/own1"]')->length === 1);
$T('hostile text stays text', str_contains($x->saveXML(), "O'Neil T &amp; alert(1) Hostile") && !str_contains($x->saveXML(), '<script'), $n->item(7)?->textContent);
$T('an article without references gets no list', $xp->query('//c:citation_list')->length === 1);
$m->invoke(null, $pl, $x);
$T('never a second list', $xp->query('//c:citation_list')->length === 1);
// valid by the schema of Crossref, in the order it wants
$T('order inside a reference: DOI, then text', $xp->query('//c:unstructured_citation/following-sibling::c:doi')->length === 0);

// ---- DOIs of the nineties, and brackets
foreach (['x doi:10.1002/(SICI)1097-4636(199823)43:4<422::AID-JBM10>3.0.CO;2-Z' => '10.1002/(sici)1097-4636(199823)43:4<422::aid-jbm10>3.0.co;2-z', 'x doi:10.1002/(SICI)1097-4636(199823)43:4&lt;422::AID-JBM10&gt;3.0.CO;2-Z.' => '10.1002/(sici)1097-4636(199823)43:4<422::aid-jbm10>3.0.co;2-z',
    'doi:10.1130/0091-7613(1990)018<0123:ABC>2.3.CO;2' => '10.1130/0091-7613(1990)018<0123:abc>2.3.co;2', 'a (doi: 10.1000/182(3)).' => '10.1000/182(3)', '(10.1000/182)' => '10.1000/182', '<i>a</i> 10.1000/182<br>Next' => '10.1000/182', '<a href="https://doi.org/10.1000/9">10.1000/182</a>' => '10.1000/182'] as $in => $out) {
    $T('DOI in ' . $in, \APP\plugins\generic\miniManager\classes\CrossrefClient::findDoi($in) === $out, \APP\plugins\generic\miniManager\classes\CrossrefClient::findDoi($in));
}
$cl = \APP\plugins\generic\miniManager\classes\TransparencyCard::clean(['others' => ['x'], 'start' => '2024-13', 'note_en' => ['y'], 'style' => [], 'sections' => 'x', 'idxUrl' => ['doaj' => []]]);
$T('settings that are not settings', $cl['others'] === '' && $cl['start'] === '' && $cl['note_en'] === '' && $cl['style'] === 'card', $cl);

// ---- the citations
$csl = HowToCite::csl();
$T('the styles of OJS are read while its plugin is off', $csl && count($csl->names()) > 8 && isset($csl->names()['apa']), $csl ? $csl->names() : 0);
$T('authors are counted without any saved choice', $csl->getAuthorGroups(1) !== [] && !array_intersect($csl->getAuthorGroups(1), $csl->getTranslatorGroups(1)), [$csl->getAuthorGroups(1), $csl->getTranslatorGroups(1)]);
$T('it does not join the page by itself', \PKP\plugins\PluginRegistry::getPlugin('generic', 'citationstylelanguageplugin') === null || !\PKP\plugins\PluginRegistry::getPlugin('generic', 'citationstylelanguageplugin')->getEnabled(1));
echo $bad ? 'BAD ' : 'ok  ', " tunit1120: $ok right, $bad wrong\n";
exit($bad ? 1 : 0);
