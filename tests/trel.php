<?php
/**
 * 1.119.0 «Related articles»:  php trel.php OJS_DIR     after seed.php without a corpus.
 * 1. the arithmetic on names and people; 2. preparing in one go and in many short turns gives the same lists; 3. who is suggested under whom;
 * 4. nothing is written when nothing changed; 5. a failure is noted and does not repeat at once; 6. an article page asks the database twice, and the output is safe.
 */
require __DIR__ . '/boot.php';

use APP\plugins\generic\miniManager\classes\RelatedArticles as R;
use APP\plugins\generic\miniManager\classes\RelatedMath as M;
use Illuminate\Support\Facades\DB;

$plugin = \PKP\plugins\PluginRegistry::loadPlugin('generic', 'miniManager', 1);
$bad = 0;
$ok = function (string $what, bool $good, $more = null) use (&$bad) {
    $bad += $good ? 0 : 1;
    echo $good ? 'ok   ' : 'BAD  ', $what, $good ? '' : ' ' . json_encode($more, JSON_UNESCAPED_UNICODE), "\n";
};

// 1. names
$n = fn ($g, $f) => M::name($g, $f)[0] ?? null;
foreach ([['Omar Khalid', 'Al-Samarrai', 'Khalid Omar', 'Alsamarrai'], ['أحمد عبد الرحمن', 'سلمان', 'احمد عبدالرحمن', 'سلمان'], ['Dr. Ali', 'Hassan', 'Hassan', 'Ali']] as [$a, $b, $c, $d]) {
    $ok("name: $a $b = $c $d", $n($a, $b) !== null && $n($a, $b) === $n($c, $d), [$n($a, $b), $n($c, $d)]);
}
$ok('name: empty is nobody', $n('', '') === null && $n('.', '-') === null);
$p = fn ($g, $f, $o = '', $m = '', $a = '') => M::person([[$g, $f]], $o, $m, $a === '' ? [] : [$a]);
$ok('one ORCID, two spellings: the same', M::same($p('O.', 'Samarrai', '0000-0002-1825-0097'), $p('Omar', 'Alsam', 'https://orcid.org/0000-0002-1825-0097'), false));
$ok('one name, two ORCIDs: not the same', !M::same($p('Omar Ali', 'Sam', '0000-0002-1825-0097'), $p('Omar Ali', 'Sam', '0000-0000-0000-0001'), true));
$ok('two words, other places: not the same', !M::same($p('Ali', 'Hassan', '', 'a@x', 'Northgate'), $p('Ali', 'Hassan', '', 'b@x', 'Coastal'), false));
$ok('two words, a shared co-author: the same', M::same($p('Ali', 'Hassan', '', 'a@x', 'Northgate'), $p('Ali', 'Hassan', '', 'b@x', 'Coastal'), true));
$ok('two words, only «University» agrees: not the same', !M::same($p('Ali', 'Hassan', '', '', 'University of Northgate'), $p('Ali', 'Hassan', '', '', 'Coastal University'), false));

$ok('two words, no institution given: not the same', !M::same($p('Ali', 'Hassan'), $p('Ali', 'Hassan'), false));
$ok('two words, only the country agrees: not the same', !M::same($p('Ali', 'Hassan', '', '', 'Cairo University, Egypt'), $p('Ali', 'Hassan', '', '', 'Mansoura University, Egypt'), false));
$ok('three words in another order: not the same', !M::same($p('أحمد محمد', 'علي', '', 'a@x', 'جامعة البصرة'), $p('محمد علي', 'أحمد', '', 'b@x', 'جامعة الموصل'), false));
$ok('three words in another order, the same place: the same', M::same($p('Al-Samarrai', 'Omar Khalid', '', '', 'Northgate'), $p('Omar Khalid', 'Al-Samarrai', '', '', 'Northgate'), false));
$w = M::words(['أثر الري بالتنقيط في نمو نبات الذرة الصفراء'], [], ['نفذت تجربة حقلية لدراسة أثر الري بالتنقيط في نمو الذرة وحللت البيانات ببرنامج SPSS واختبار ANOVA']);
$ok('names of programs in an Arabic paper are no subject', !$w['L'] && $w['A'], $w['L']);

// 2. preparing
$dir = \PKP\config\Config::getVar('files', 'files_dir') . '/miniManager/';
@mkdir($dir . 'related', 0755, true);
array_map('unlink', glob($dir . 'related/c1.*'));
DB::table('submission_settings')->whereIn('setting_name', ['miniRelated', 'miniRelCard'])->delete();
$id = DB::table('submission_settings')->where('setting_name', 'qaRel')->pluck('submission_id', 'setting_value')->map(fn ($x) => (int) $x)->all();
$r = R::work(1, 60, true);
$all = DB::table('submissions')->where('context_id', 1)->where('status', 3)->count();
$ok('prepared in one go', $r['state'] === 'done' && $r['all'] === $all, [$r, $all]);
$lists = fn () => DB::table('submission_settings')->whereIn('setting_name', ['miniRelated', 'miniRelCard'])->orderBy('submission_id')->orderBy('setting_name')->pluck('setting_value', DB::raw("CONCAT(submission_id, setting_name)"))->all();
$one = $lists();
DB::table('submission_settings')->whereIn('setting_name', ['miniRelated', 'miniRelCard'])->delete();
$turns = 0;
do {
    $r = R::work(1, 0.0001, $turns === 0); // one part in each turn
} while ($r['state'] === 'more' && ++$turns < 200);
$ok("the same lists in $turns short turns", $r['state'] === 'done' && $turns > 0 && $lists() == $one, $r);

// 3. who is suggested
$key = array_flip($id);
$l = function (string $k, string $w) use ($id, $key, $one) {
    $x = array_map(fn ($i) => $key[$i] ?? $i, json_decode($one[$id[$k] . 'miniRelated'] ?? '{}', true)[$w] ?? []);
    sort($x);
    return $x;
};
foreach ([['soil1', 'a', ['soil2']], ['soil2', 'a', ['soil1']], ['soil3', 'a', []], ['heart1', 'a', ['heart3']], ['heart2', 'a', []], ['heart3', 'a', ['heart1']], ['conc1', 'a', []], ['teach1', 'a', ['teach2']], ['oil1', 'a', ['oil2']],
    ['soil3', 's', ['soil1', 'soil2']], ['heart1', 's', ['heart2', 'heart3']], ['conc1', 's', ['conc2']], ['teach1', 's', ['teach2', 'teach3']], ['oil1', 's', ['oil2']], ['lone', 's', []], ['bare', 's', []], ['bare', 'a', []]] as [$k, $w, $want]) {
    $have = array_values(array_filter($l($k, $w), 'is_string')); // the site's own first article may be on the same subject (soil and wheat): only ours have names
    // soil1 is in the archive twice: either copy may stand for it, never both
    $have = array_values(array_unique(array_map(fn ($x) => $x === 'soil6' ? 'soil1' : $x, $have)));
    sort($have);
    $ok("under $k, " . ($w === 'a' ? 'same authors' : 'same subject') . ': ' . (implode(' ', $want) ?: 'nothing'), $have === $want, $have);
}
$every = implode(' ', array_filter($one, fn ($k) => str_ends_with($k, 'miniRelated'), ARRAY_FILTER_USE_KEY));
$ok('retracted and unpublished are never suggested', !preg_match('/\b(' . $id['soil4'] . '|' . $id['soil5'] . ')\b/', $every));
$ok('no paper beside its own copy', !in_array('soil6', $l('soil1', 's'), true) && !in_array('soil1', $l('soil6', 's'), true));

// 4. nothing changed
DB::enableQueryLog();
$r = R::work(1, 60, false);
$w = array_filter(DB::getQueryLog(), fn ($q) => !preg_match('/^select/i', $q['query']));
$ok('nothing changed: nothing written', $r['state'] === 'same' && !$w, [$r, $w]);
$r = R::work(1, 60, true);
DB::flushQueryLog();
R::work(1, 60, true);
$w = array_filter(DB::getQueryLog(), fn ($q) => !preg_match('/^select/i', $q['query']));
$ok('prepared again with the same result: no row written', !$w, array_values($w)[0] ?? 0);
DB::disableQueryLog();
DB::table('publications')->where('submission_id', $id['heart3'])->update(['status' => 1]);
DB::table('submissions')->where('submission_id', $id['heart3'])->update(['status' => 1]);
$html = R::html($__req, 1, $id['heart1'], R::DEF);
$ok('unpublished: gone from the page before the lists are prepared again', !str_contains($html, 'Patient records') && str_contains($html, 'Electrocardiogram'), $html);
$r = R::work(1, 60, false);
$ok('unpublished: noticed without any hook', $r['state'] === 'done' && !isset($lists()[$id['heart3'] . 'miniRelCard']), $r);
DB::table('publications')->where('submission_id', $id['heart3'])->update(['status' => 3]);
DB::table('submissions')->where('submission_id', $id['heart3'])->update(['status' => 3]);
R::work(1, 60, false);
$ok('published again: back', $lists() == $one);

// 5. failures
file_put_contents($dir . 'related/c1.json', json_encode(['tries' => 3] + R::state(1)));
touch($dir . 'related/c1.dirty', time() - 100);
try {
    R::work(1, 60, false);
    $ok('stopped three times: gives up', false);
} catch (\RuntimeException) {
    $s = R::state(1);
    $ok('stopped three times: gives up, says so, keeps the lists', $s['fail'] > time() - 5 && $s['why'] !== '' && $lists() == $one && !is_file($dir . 'related/c1.work'), $s);
}
$due = new \ReflectionMethod(R::class, 'due');
$due->setAccessible(true);
$ok('after a failure: not again within the hour', !$due->invoke(null, 1));
touch($dir . 'related/c1.dirty', time() - 100);
file_put_contents($dir . 'related/c1.json', json_encode(['fail' => time() - 3700, 'fails' => 1] + R::state(1)));
$ok('after an hour: tried again', $due->invoke(null, 1));
$ok('and then it works', R::work(1, 60, false)['state'] === 'done' || R::work(1, 60, true)['state'] === 'done');
$ok('no old failure left', empty(R::state(1)['fail']) && !$due->invoke(null, 1), R::state(1));
file_put_contents($dir . 'related/c1.work', 'torn');
$ok('a torn work file is begun again', R::work(1, 60, true)['state'] === 'done');
$f = fopen($dir . 'related/c1.lock', 'c');
flock($f, LOCK_EX);
$ok('two at once: the second waits', R::work(1, 60, true)['state'] === 'busy');
fclose($f);

// 6. the article page
DB::enableQueryLog();
DB::flushQueryLog();
$html = R::html($__req, 1, $id['soil3'], R::DEF);
$q = count(DB::getQueryLog());
$ok('an article page asks twice', $q === 2, $q);
DB::table('submission_settings')->where('submission_id', $id['soil3'])->where('setting_name', 'miniRelated')->update(['setting_value' => json_encode(['a' => [$id['bare']], 's' => [$id['bare'], $id['soil1'], 999999]])]);
$html = R::html($__req, 1, $id['soil3'], R::DEF);
$ok('a hostile title is only text; an article is named once; an unknown one is left out', !str_contains($html, '<script>') && !str_contains($html, 'alert(1)</bdi><') && substr_count($html, 'Editorial') === 1 && substr_count($html, '<li>') === 2, $html);
$ok('both off: nothing, and no question to the database', R::html($__req, 1, $id['soil3'], ['a' => false, 's' => false] + R::DEF) === '');
$ok('one list off', substr_count(R::html($__req, 1, $id['soil3'], ['a' => false] + R::DEF), '<ul') === 1);
R::work(1, 60, true);
echo $bad ? "FAIL $bad\n" : "all good\n";
exit($bad ? 1 : 0);
