<?php

/**
 * @file plugins/generic/miniManager/classes/KeywordCloud.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class KeywordCloud
 *
 * «Keyword cloud»: a block of the sidebar with the words that the journal's articles use most.
 *
 * In place of the plugin «Keyword Cloud» of OJS. That one reads the keywords article by article while the reader waits. Here one
 * question counts the words of the whole journal, the answer is kept in files_dir/miniManager/words/c<journal>.json, and it is counted
 * again after a page has been sent. The words are buttons of a search form, not links that search robots would follow one by one.
 *
 * Its place: the sidebar of the journal (Website > Appearance > Setup), like any block. Where the old block has a place there, this
 * one is shown in it by itself; nothing is written into the settings of OJS until the button «Put it in the sidebar» is pressed.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use Illuminate\Support\Facades\DB;
use PKP\facades\Locale;
use PKP\plugins\Hook;
use PKP\plugins\PluginRegistry;

class KeywordCloud
{
    public const TOOL = 'keyword_cloud';
    public const BLOCK = 'minikeywordsblock';
    public const OLD = 'keywordcloudblockplugin';
    /** Raised when the same articles would give other words. */
    private const REV = 1;
    private const KEEP = 150;            // words kept for each language; the block shows fewer
    private const DAY = 86400;
    public const MAX = 60;
    public const LOOKS = ['colours', 'pills', 'dark', 'bars', 'plain', 'list'];
    private const PICK = ['colours', 'pills', 'dark', 'bars']; // those that a reader may choose from
    private const BARS = 8;              // «bars» shows this many, the most used first
    public const DEF = ['n' => 30, 'min' => 2, 'look' => 'colours', 'pick' => true, 'order' => 'az', 'count' => false, 'ar' => '', 'en' => ''];

    private static bool $side = false;

    private const S = [
        'title' => ['Keyword cloud', 'سحابة الكلمات المفتاحية'],
        'lead' => ['A block in the sidebar with the words that your articles use most. The bigger the word, the more articles. The words are counted once and kept ready, so the block does not slow the journal down.',
            'صندوق في الشريط الجانبي فيه أكثر الكلمات المفتاحية ورودًا في بحوث المجلة. وكلما كبرت الكلمة زاد عدد بحوثها. تُعدّ الكلمات مرة واحدة وتُحفظ جاهزة، فلا يبطئ الصندوق المجلة.'],
        'block' => ['Keywords', 'الكلمات المفتاحية'],
        'name' => ['Keyword cloud (Mini Manager)', 'سحابة الكلمات المفتاحية (مني منجر)'],
        'desc' => ['The words that the articles of the journal use most.', 'أكثر الكلمات المفتاحية ورودًا في بحوث المجلة.'],
        'n1' => ['1 article', 'بحث واحد'], 'n2' => ['2 articles', 'بحثان'], 'n3' => ['{n} articles', '{n} بحوث'], 'n11' => ['{n} articles', '{n} بحثًا'], 'n100' => ['{n} articles', '{n} بحث'],
        'pl.h' => ['Is it in the sidebar?', 'هل هو في الشريط الجانبي؟'],
        'pl.in' => ['Yes', 'نعم'], 'pl.old' => ['In the place of the old block', 'في مكان الصندوق القديم'], 'pl.no' => ['Not yet', 'ليس بعد'],
        'pl.in_d' => ['Readers see it on the pages that have a sidebar. Its order is changed in OJS: Website, Appearance, Setup, Sidebar.', 'يراه القارئ في الصفحات التي فيها شريط جانبي. ويُغيَّر ترتيبه من OJS: الموقع، ثم المظهر، ثم الإعداد، ثم الشريط الجانبي.'],
        'pl.old_d' => ['The sidebar still names the old block, and this one is shown instead of it. Press the button to write the new one there for good.', 'ما زال الشريط الجانبي يذكر الصندوق القديم، ويظهر هذا بدله. اضغط الزر لتثبيت الجديد في مكانه.'],
        'pl.no_d' => ['Readers do not see it yet. Press the button, and it goes to the end of the sidebar.', 'لا يراه القارئ بعد. اضغط الزر فيُضاف إلى آخر الشريط الجانبي.'],
        'pl.put' => ['Put it in the sidebar', 'ضعه في الشريط الجانبي'], 'pl.out' => ['Take it out of the sidebar', 'أخرجه من الشريط الجانبي'],
        'pl.done' => ['It is in the sidebar now.', 'صار في الشريط الجانبي.'], 'pl.gone' => ['It was taken out of the sidebar.', 'أُخرج من الشريط الجانبي.'],
        'st.none' => ['No published article has keywords, so there is nothing to show yet. Add keywords to the articles, and the block fills by itself.', 'لا يوجد بحث منشور فيه كلمات مفتاحية، فلا شيء يُعرض بعد. أضف الكلمات المفتاحية إلى البحوث، فيمتلئ الصندوق تلقائيًا.'],
        'st.at' => ['Counted on {d}: {w} words in {a} published articles.', 'عُدّت في {d}: {w} كلمة في {a} من البحوث المنشورة.'],
        'st.auto' => ['They are counted again by themselves, once a day and after you publish.', 'وتُعدّ من جديد تلقائيًا مرة في اليوم وبعد كل نشر.'],
        'again' => ['Count again now', 'عُدّها من جديد الآن'], 'did.again' => ['Counted again.', 'عُدّت من جديد.'],
        'f.h' => ['How it looks', 'الشكل'],
        'f.look' => ['Shape', 'الهيئة'], 'f.colours' => ['Coloured cloud on a light panel', 'سحابة ملوّنة في إطار فاتح'], 'f.pills' => ['Buttons in shades of the journal colour', 'أزرار بدرجات لون المجلة'],
        'f.dark' => ['Dark panel, the main words in gold', 'لوحة داكنة، وأبرز الكلمات بالذهبي'], 'f.bars' => ['Bars with numbers: the 8 most used words', 'أشرطة وأعداد: أكثر 8 كلمات ورودًا'], 'f.plain' => ['Plain cloud in the letters of the theme', 'سحابة بسيطة بخط الثيم'],
        'f.pick' => ['Readers may change the look', 'يمكن للقارئ تغيير الشكل'], 'f.pick_d' => ['Small buttons under the words. The choice of a reader stays in that reader’s browser; the others go on seeing yours.', 'أزرار صغيرة تحت الكلمات. يبقى اختيار القارئ في متصفحه وحده، ويرى غيره الشكل الذي اخترته أنت.'],
        'k.pick' => ['Look of the keywords', 'شكل الكلمات المفتاحية'], 'k.colours' => ['Coloured cloud', 'سحابة ملوّنة'], 'k.pills' => ['Buttons', 'أزرار'], 'k.dark' => ['Dark panel', 'لوحة داكنة'], 'k.bars' => ['Bars with numbers', 'أشرطة وأعداد'], 'k.plain' => ['Plain', 'بسيط'], 'k.list' => ['List', 'قائمة'],
        'f.try' => ['The example below changes at once. Readers see it after you save.', 'يتغير المثال في الأسفل فورًا، ويراه القارئ بعد الحفظ.'], 'f.list' => ['List, one word in each line', 'قائمة، كلمة في كل سطر'],
        'f.order' => ['Order', 'الترتيب'], 'f.az' => ['Alphabetical', 'أبجدي'], 'f.top' => ['The most used first', 'الأكثر ورودًا أولًا'],
        'f.n' => ['At most how many words', 'أكبر عدد من الكلمات'], 'f.min' => ['Only words that are in at least this many articles', 'الكلمات الواردة في هذا العدد من البحوث على الأقل'],
        'f.min_d' => ['When too few words reach this number, the others are shown too.', 'إذا قلّت الكلمات التي تبلغ هذا العدد ظهرت الكلمات الأخرى أيضًا.'],
        'f.count' => ['Show the number of articles beside each word', 'أظهر عدد البحوث بجانب كل كلمة'],
        'f.t_ar' => ['Title in Arabic', 'العنوان بالعربية'], 'f.t_en' => ['Title in other languages', 'العنوان بغير العربية'], 'f.t_d' => ['Leave it empty for “Keywords”.', 'اتركه فارغًا ليبقى «الكلمات المفتاحية».'],
        'save' => ['Save', 'حفظ'], 'saved' => ['Saved.', 'حُفظ.'],
        'stale' => ['Nothing was saved: the page was open for too long. Try again.', 'لم يُحفظ شيء: بقيت الصفحة مفتوحة مدة طويلة. حاول مرة أخرى.'],
        'ex.h' => ['What readers see', 'ما يراه القارئ'],
    ];

    public static function t(string $k, array $a = [], ?bool $ar = null): string
    {
        $s = self::S[$k][($ar ?? Ui::ar()) ? 1 : 0] ?? $k;
        foreach ($a as $x => $v) {
            $s = str_replace('{' . $x . '}', (string) $v, $s);
        }
        return $s;
    }

    public static function on($plugin): bool
    {
        return Ui::on($plugin, 'kwOn');
    }

    /** Pure (tested): settings from anywhere, held in their limits. */
    public static function clean(array $j): array
    {
        $txt = fn ($k) => mb_substr(trim((string) preg_replace('/\s+/u', ' ', strip_tags(is_scalar($j[$k] ?? '') ? (string) ($j[$k] ?? '') : ''))), 0, 60);
        return ['n' => min(self::MAX, max(5, (int) ($j['n'] ?? self::DEF['n']))), 'min' => min(20, max(1, (int) ($j['min'] ?? self::DEF['min']))), 'look' => in_array($j['look'] ?? '', self::LOOKS, true) ? $j['look'] : self::DEF['look'], // «cloud», kept by 1.0.2 and before, is the first look now
            'pick' => array_key_exists('pick', $j) ? !empty($j['pick']) : self::DEF['pick'], 'order' => ($j['order'] ?? '') === 'top' ? 'top' : 'az', 'count' => !empty($j['count']), 'ar' => $txt('ar'), 'en' => $txt('en')];
    }

    public static function cfg($plugin, int $cid): array
    {
        $j = json_decode((string) $plugin->getSetting($cid, 'kwCfg'), true);
        return self::clean(is_array($j) ? $j : self::DEF);
    }

    // ---------------------------------------------------------------- into OJS

    public static function register($plugin, bool $bg): void
    {
        Safe::add('PluginRegistry::loadCategory', function ($hook, $args) use ($plugin) {
            if ((string) $args[0] === 'blocks') {
                $args[1][0]['plugins/blocks/miniKeywords'] = KeywordBlock::get($plugin);
            }
            return false;
        });
        // a journal whose sidebar names the old block: this one stands in its place, for readers alone
        Safe::add('Templates::Common::Sidebar', function () {
            self::$side = true;
            return false;
        }, Hook::SEQUENCE_CORE);
        Safe::add('PluginRegistry::categoryLoaded::blocks', function ($hook, $args) use ($plugin) {
            if (self::$side && self::place(Application::get()->getRequest()->getContext()) === 'old') {
                $args[0][self::OLD] = KeywordBlock::get($plugin);
            }
            return false;
        });
        Safe::add('Templates::Common::Sidebar', function () {
            self::$side = false;
            return false;
        }, Hook::SEQUENCE_LAST);
        foreach (['Publication::publish', 'Publication::unpublish'] as $h) {
            Safe::add($h, function () {
                $ctx = Application::get()->getRequest()->getContext();
                $ctx && @touch(self::file((int) $ctx->getId(), '.dirty'));
                return false;
            });
        }
        if ($bg && ($ctx = Application::get()->getRequest()->getContext()) && self::due($cid = (int) $ctx->getId())) {
            Safe::later(function () use ($cid) {
                Safe::detach();
                Safe::run('keyword cloud', fn () => self::count($cid));
            });
        }
    }

    /** in | old | no */
    public static function place($context): string
    {
        $l = $context ? (array) $context->getData('sidebar') : [];
        return in_array(self::BLOCK, $l, true) ? 'in' : (in_array(self::OLD, $l, true) ? 'old' : 'no');
    }

    /** Pure (tested): the sidebar with the block in it, in the place of the old one or at the end; or without it. */
    public static function sidebar(array $l, bool $in): array
    {
        $l = array_values(array_filter($l, 'is_string'));
        if (!$in) {
            return array_values(array_diff($l, [self::BLOCK, self::OLD]));
        }
        if (in_array(self::BLOCK, $l, true)) {
            return array_values(array_diff($l, [self::OLD]));
        }
        $at = array_search(self::OLD, $l, true);
        if ($at === false) {
            $l[] = self::BLOCK;
        } else {
            $l[$at] = self::BLOCK;
        }
        return $l;
    }

    public static function put($request, bool $in): void
    {
        $ctx = $request->getContext();
        $l = self::sidebar((array) $ctx->getData('sidebar'), $in);
        $q = DB::table('journal_settings')->where('journal_id', (int) $ctx->getId())->where('setting_name', 'sidebar');
        (clone $q)->exists() ? $q->update(['setting_value' => json_encode($l)]) : DB::table('journal_settings')->insert(['journal_id' => (int) $ctx->getId(), 'locale' => '', 'setting_name' => 'sidebar', 'setting_value' => json_encode($l)]);
        $ctx->setData('sidebar', $l);
    }

    // ---------------------------------------------------------------- counting

    private static function file(int $cid, string $ext = '.json'): string
    {
        $d = Safe::filesDir() . '/miniManager/words';
        if (!is_dir($d)) {
            @mkdir($d, 0700, true);
        }
        return $d . '/c' . $cid . $ext;
    }

    /** {rev, at, arts, all, w: {language: [[word, articles], …]}} or [] */
    public static function kept(int $cid): array
    {
        $f = self::file($cid);
        $j = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        if (!is_array($j) || ($j['at'] ?? 0) < time() - self::DAY) { // where the folder cannot be written, the newer one is in the database
            $db = json_decode((string) Compat::getPluginSetting('minimanagerplugin', $cid, 'kwKept'), true);
            $j = is_array($db) && ($db['at'] ?? 0) > ($j['at'] ?? 0) ? $db : $j;
        }
        return is_array($j) && ($j['rev'] ?? 0) === self::REV ? $j : [];
    }

    private static function due(int $cid): bool
    {
        $k = self::kept($cid);
        $d = self::file($cid, '.dirty');
        return !$k || ($k['at'] ?? 0) < time() - self::DAY || (is_file($d) && (int) @filemtime($d) >= ($k['at'] ?? 0));
    }

    /** Count the words of a journal and keep them. One question to the database, whatever the number of articles. */
    public static function count(int $cid): array
    {
        $lock = @fopen(self::file($cid, '.lock'), 'c');
        if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) {
            return self::kept($cid); // another visit is counting at this moment
        }
        try {
            $at = time();
            $q = DB::table('submissions as s')->join('publications as p', 'p.publication_id', '=', 's.current_publication_id')
                ->join('controlled_vocabs as v', fn ($j) => $j->on('v.assoc_id', '=', 'p.publication_id')->where('v.assoc_type', Application::ASSOC_TYPE_PUBLICATION)->where('v.symbolic', 'submissionKeyword'))
                ->join('controlled_vocab_entries as e', 'e.controlled_vocab_id', '=', 'v.controlled_vocab_id')
                ->join('controlled_vocab_entry_settings as x', 'x.controlled_vocab_entry_id', '=', 'e.controlled_vocab_entry_id')
                ->where('s.context_id', $cid)->where('s.status', 3)->where('p.status', 3)->whereIn('x.setting_name', ['submissionKeyword', 'name']); // 3 = published
            $arts = (int) (clone $q)->distinct()->count('s.submission_id');
            $rows = $q->groupBy('x.locale', 'x.setting_value')->selectRaw('x.locale AS l, x.setting_value AS w, COUNT(DISTINCT s.submission_id) AS n')->orderByDesc('n')->limit(20000)->get();
            $o = ['rev' => self::REV, 'at' => $at, 'arts' => $arts] + self::tally($rows->map(fn ($r) => [(string) $r->l, (string) $r->w, (int) $r->n])->all(), self::KEEP);
            $f = self::file($cid);
            $j = (string) json_encode($o, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            if (@file_put_contents("$f.new", $j, LOCK_EX) !== strlen($j) || !@rename("$f.new", $f)) {
                @unlink("$f.new");
                Compat::putPluginSetting('minimanagerplugin', $cid, 'kwKept', $j);
                Safe::record('keyword cloud', new \RuntimeException('The folder of the words cannot be written: files_dir/miniManager/words'));
            }
            return $o;
        } finally {
            if ($lock) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

    /**
     * Pure (tested): rows [language, keyword, articles] into {all: how many words, w: {language: [[word, articles], …]}}, the most used first. One word written in
     * several ways (capitals, a point at the end, Arabic letters with and without hamza) is one; a whole list written into one field is taken apart.
     */
    public static function tally(array $rows, int $keep): array
    {
        $n = $as = [];
        foreach ($rows as [$l, $w, $c]) {
            $w = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($w), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            foreach (preg_split('/\s*[;؛،]\s*|\s*,\s+/u', $w) ?: [] as $x) {
                $x = (string) preg_replace('/^[\s.,;:"\'«»“”*•·\-–]+|[\s.,;:"\'«»“”*•·\-–]+$/u', '', $x);
                $len = mb_strlen($x);
                if ($len < 2 || $len > 60 || !preg_match('/\p{L}/u', $x)) {
                    continue; // a number, a sentence, a sign
                }
                $k = self::key($x);
                $n[$l][$k] = ($n[$l][$k] ?? 0) + $c;
                $as[$l][$k][$x] = ($as[$l][$k][$x] ?? 0) + $c;
            }
        }
        $o = [];
        $all = 0;
        foreach ($n as $l => $words) {
            $all += count($words);
            uksort($words, fn ($a, $b) => $words[$b] <=> $words[$a] ?: strcmp((string) $a, (string) $b));
            foreach (array_slice($words, 0, $keep, true) as $k => $c) {
                $f = $as[$l][$k];
                arsort($f); // the way most articles write it
                $o[$l][] = [(string) array_key_first($f), $c];
            }
        }
        return ['all' => $all, 'w' => $o];
    }

    private static function key(string $x): string
    {
        $x = strtr(mb_strtolower($x, 'UTF-8'), ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ـ' => '']);
        return trim((string) preg_replace(['/[\x{064B}-\x{0652}]/u', '/[\s\-_\x{2010}-\x{2015}]+/u'], ['', ' '], $x));
    }

    // ---------------------------------------------------------------- what the reader sees

    /** Pure (tested): the words to show, [[word, articles, size 1 to 5], …]. $langs: the languages in the order of wish. */
    public static function choose(array $w, array $langs, array $c, string $loc): array
    {
        $l = [];
        foreach ($langs as $x) {
            if (!empty($w[$x])) {
                $l = $w[$x];
                break;
            }
        }
        if (!$l) { // no keywords in the languages of the page: the language that has the most
            foreach ($w as $x) {
                $l = count($x) > count($l) ? $x : $l;
            }
        }
        $often = array_values(array_filter($l, fn ($x) => $x[1] >= $c['min']));
        $l = array_slice(count($often) >= min(10, $c['n']) ? $often : $l, 0, $c['n']);
        if (!$l) {
            return [];
        }
        $lo = log(min(array_column($l, 1)));
        $hi = log(max(array_column($l, 1)));
        $l = array_map(fn ($x) => [$x[0], $x[1], $hi > $lo ? 1 + (int) round(4 * (log($x[1]) - $lo) / ($hi - $lo)) : 2], $l);
        if ($c['order'] === 'az') {
            $col = class_exists('Collator') ? \Collator::create($loc) : null;
            usort($l, fn ($a, $b) => $col ? (int) $col->compare($a[0], $b[0]) : strcmp(mb_strtolower($a[0]), mb_strtolower($b[0])));
        }
        return $l;
    }

    private static function articles(int $n, bool $ar): string
    {
        $m = $n % 100;
        return self::t($n === 1 ? 'n1' : ($n === 2 ? 'n2' : ($m >= 3 && $m <= 10 ? 'n3' : ($m >= 11 ? 'n11' : 'n100'))), ['n' => $n], $ar);
    }

    public static function html($plugin, $request, array $c, bool $try = false): string
    {
        $pick = $c['pick'] && !$try;
        if ($c['look'] === 'bars' && !$try && !$pick) {
            $c = ['n' => self::BARS, 'order' => 'top'] + $c;
        }
        $sort = $c['look'] === 'bars' && $pick; // the most used words first, also without scripts; js/cloud.js knows the other order by data-i
        $ctx = $request->getContext();
        if (!$ctx) {
            return '';
        }
        $cid = (int) $ctx->getId();
        $k = self::kept($cid) ?: self::count($cid); // the very first page counts them itself
        $loc = (string) Locale::getLocale();
        $l = self::choose($k['w'] ?? [], [$loc, substr($loc, 0, 2), (string) $ctx->getPrimaryLocale()], $c, $loc);
        if (!$l) {
            return '';
        }
        $h = fn ($s) => Ui::h($s);
        $ar = Ui::ar();
        $o = '';
        $max = max(array_column($l, 1));
        $bars = $try || $pick || $c['look'] === 'bars';
        if ($sort) {
            uasort($l, fn ($a, $b) => $b[1] <=> $a[1]);
        }
        foreach ($l as $i => [$w, $n, $size]) {
            $say = self::articles($n, $ar);
            $o .= '<li' . ($sort ? ' data-i="' . $i . '"' : '') . '><button type="submit" name="query" value="' . $h(str_contains($w, ' ') ? '"' . str_replace('"', '', $w) . '"' : $w) . '" class="is-' . $size . '"' . ($bars ? ' style="--w:' . round(100 * $n / $max) . '%"' : '') . ' title="' . $h($say) . '"><bdi>' . $h($w) . '</bdi>'
                . ($c['count'] || $bars ? ' <small aria-hidden="true">' . $n . '</small>' : '') . '<span class="miniKw__sr"> (' . $h($say) . ')</span></button></li>';
        }
        $url = $request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'search');
        $q = ''; // a site without readable addresses keeps the page in the address itself, and a search form would lose it
        parse_str((string) parse_url($url, PHP_URL_QUERY), $keep);
        foreach ($keep as $a => $v) {
            $q .= is_string($v) ? '<input type="hidden" name="' . $h($a) . '" value="' . $h($v) . '">' : '';
        }
        $title = ($ar ? $c['ar'] : $c['en']) ?: self::t('block', [], $ar);
        $looks = $pick ? array_values(array_unique(array_merge([$c['look']], self::PICK))) : [$c['look']];
        $more = $script = '';
        if ($pick) {
            $more = ' data-j="' . $cid . '" data-look="' . $c['look'] . '" data-pick="' . $h(self::t('k.pick', [], $ar)) . '" data-looks="' . $h(json_encode(array_combine($looks, array_map(fn ($x) => self::t('k.' . $x, [], $ar), $looks)), JSON_UNESCAPED_UNICODE)) . '"';
            $script = '<script>' . trim((string) @file_get_contents(dirname(__DIR__) . '/js/cloud.js')) . '</script>'; // in the page itself, so that no other look flashes by
        }
        return '<style>' . self::CSS . Look::vars('.miniKw') . implode('', array_map([self::class, 'lookCss'], $looks)) . ($pick ? self::PICK_CSS : '') . '</style><div class="pkp_block block_keyword_cloud block_mini_keywords" dir="' . ($ar ? 'rtl' : 'ltr') . '"><h2 class="title">' . $h($title) . '</h2><div class="content">'
            . '<form method="get" action="' . $h(strtok($url, '?')) . '" class="miniKw is-' . $c['look'] . ($c['count'] ? '' : ' no-n') . '" style="--k0:' . $h(self::deep(TransparencyCard::colour(['color' => 'theme'], $ctx))) . '"' . $more . '>' . $q . '<ul>' . $o . '</ul></form>' . $script . '</div></div>';
    }

    /** What every look needs, and the plain cloud and the list, which take colours and letters from the theme. An old browser without color-mix() gets the plain cloud. */
    public const CSS = '.miniKw{margin:0;padding:0;border:0;background:none}.miniKw ul{list-style:none!important;margin:0;padding:0}.miniKw li{margin:0;padding:0!important;border:0!important;list-style:none}.miniKw li::before{content:none}'
        . '.miniKw:not(.is-list) ul{display:flex;flex-wrap:wrap;align-items:baseline;gap:.15em .7em}.miniKw li button{display:inline;margin:0;padding:.1em 0;border:0;border-radius:0;background:none;box-shadow:none;color:inherit;font:inherit;font-weight:400;line-height:1.35;'
        . 'text-align:start;text-transform:none;letter-spacing:0;white-space:normal;overflow-wrap:anywhere;cursor:pointer;height:auto;min-height:0}.miniKw li button:hover,.miniKw li button:focus{background:none;color:inherit;text-decoration:underline}'
        . '.miniKw li button:focus-visible{outline:2px solid currentColor;outline-offset:2px}.miniKw:not(.is-list) .is-1{font-size:.85em}.miniKw:not(.is-list) .is-2{font-size:1em}.miniKw:not(.is-list) .is-3{font-size:1.2em}.miniKw:not(.is-list) .is-4{font-size:1.45em;font-weight:600}'
        . '.miniKw:not(.is-list) .is-5{font-size:1.75em;font-weight:700}.miniKw.is-list li{padding:.2em 0!important}.miniKw small{font-size:.75em;opacity:.8}.miniKw.no-n:not(.is-bars) small{display:none}.miniKw__sr{position:absolute!important;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}';

    /** The small buttons of the reader, each a drawing of its look. */
    private const PICK_CSS = '@media print{.miniKw .miniKw__pick{display:none!important}}.miniKw__pick{display:flex;justify-content:center;gap:6px;margin:14px 0 0}.miniKw .miniKw__pick button{box-sizing:border-box;width:28px;height:24px;min-height:0;min-width:0;margin:0;padding:0;border:1px solid rgba(110,125,140,.55);border-radius:7px;box-shadow:none;cursor:pointer;background:#fff center/16px 12px no-repeat;opacity:.75}'
        . '.miniKw .miniKw__pick button:is(:hover,:focus,[aria-pressed=true]){opacity:1}.miniKw .miniKw__pick button[aria-pressed=true]{outline:2px solid var(--k);outline-offset:1px}.miniKw.is-dark .miniKw__pick button[aria-pressed=true]{outline-color:#ffd166}.miniKw .miniKw__pick button:focus-visible{outline:3px solid #b8913a;outline-offset:2px}'
        . '.miniKw .miniKw__pick .is-colours{background-image:radial-gradient(circle,#a34a08 45%,transparent 50%),radial-gradient(circle,#0f6b64 45%,transparent 50%),radial-gradient(circle,#8a2f6b 45%,transparent 50%);background-size:6px 6px;background-position:4px 8px,11px 8px,18px 8px}'
        . '.miniKw .miniKw__pick .is-pills{background-image:linear-gradient(var(--k),var(--k)),linear-gradient(var(--k),var(--k));background-size:9px 5px,16px 5px;background-position:5px 5px,5px 12px}.miniKw .miniKw__pick .is-dark{background:linear-gradient(145deg,var(--k),#0b1622)}'
        . '.miniKw .miniKw__pick .is-bars{background-image:linear-gradient(var(--k),var(--k)),linear-gradient(var(--k),var(--k)),linear-gradient(var(--k),var(--k));background-size:16px 3px,11px 3px,6px 3px;background-position:5px 4px,5px 10px,5px 16px}'
        . '.miniKw .miniKw__pick :is(.is-plain,.is-list){background-image:linear-gradient(#667,#667),linear-gradient(#667,#667);background-size:14px 2px,14px 2px;background-position:6px 7px,6px 13px}';

    /** The colours of «colours», after that of the journal; each can be read on the light panel (4.5:1 and more). */
    private const HUES = ['#a34a08', '#0f6b64', '#8a2f6b', '#5444ad', '#2b682a', '#a02c35'];

    /** A light colour of a journal, such as yellow, made darker until white letters can be read on it (5:1). */
    public static function deep(string $css): string
    {
        return (string) preg_replace_callback('/#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})/i', function ($m) {
            $rgb = array_map('hexdec', array_slice($m, 1));
            $lum = function (array $c): float {
                $c = array_map(fn ($x) => ($x /= 255) <= .04045 ? $x / 12.92 : (($x + .055) / 1.055) ** 2.4, $c);
                return .2126 * $c[0] + .7152 * $c[1] + .0722 * $c[2];
            };
            while (1.05 / ($lum($rgb) + .05) < 5) {
                $rgb = array_map(fn ($x) => (int) ($x * .94), $rgb);
            }
            return sprintf('#%02x%02x%02x', ...$rgb);
        }, $css);
    }

    /** The style of one look; --k is the colour of the journal. */
    public static function lookCss(string $look): string
    {
        $m = fn (int $p, string $with) => "color-mix(in srgb,var(--k) $p%,$with)";
        $b = ".miniKw.is-$look";
        $o = '';
        if ($look === 'colours') {
            $o = "$b{padding:18px 14px;border:1px solid {$m(20, '#fff')};border-radius:14px;background:radial-gradient(circle at 50% 40%,#fff,{$m(9, '#fff')})}$b ul{justify-content:center;align-items:center;gap:.12em .6em}$b li button{line-height:1.3;text-align:center}";
            foreach (array_merge([$m(80, '#000')], self::HUES) as $i => $c) {
                $o .= "$b li:nth-child(7n+" . ($i + 1) . ") button{color:$c}";
            }
            foreach ([[.86, 500], [1.02, 500], [1.22, 600], [1.5, 700], [1.85, 800]] as $i => [$s, $w]) {
                $o .= "$b .is-" . ($i + 1) . "{font-size:{$s}em;font-weight:$w}";
            }
        } elseif ($look === 'pills') {
            $o = "$b ul{align-items:center;gap:8px}$b li button{padding:.38em .85em;border-radius:1.4em;transition:box-shadow .15s}$b li button:is(:hover,:focus){text-decoration:none;box-shadow:0 3px 10px {$m(40, 'transparent')}}";
            foreach ([[.86, 500, $m(10, '#fff')], [.9, 500, $m(19, '#fff')], [.96, 600, $m(32, '#fff')], [1.02, 600, $m(90, '#000')], [1.12, 600, $m(72, '#000')]] as $i => [$s, $w, $bg]) {
                $o .= "$b li button.is-" . ($i + 1) . "{font-size:{$s}em;font-weight:$w;background:$bg;color:" . ($i > 2 ? '#fff' : $m(50, '#000')) . '}';
            }
        } elseif ($look === 'dark') {
            $o = "$b{padding:18px 16px;border-radius:14px;background:linear-gradient(145deg,{$m(72, '#000')},{$m(38, '#000')});box-shadow:0 6px 18px {$m(28, 'transparent')}}$b ul{align-items:center;gap:.2em .75em}";
            foreach ([[.88, 400, '#dbe5ed'], [1, 500, '#e9f0f5'], [1.18, 600, '#fff'], [1.42, 700, '#ffe3a0'], [1.72, 700, '#ffd166']] as $i => [$s, $w, $c]) {
                $o .= "$b li button.is-" . ($i + 1) . "{font-size:{$s}em;font-weight:$w;color:$c}";
            }
            $o .= "@media print{{$b} li button[class]{color:#222}}";
        } elseif ($look === 'bars') {
            $o = "$b ul{display:block}$b li{margin:0 0 7px}$b li:nth-child(n+" . (self::BARS + 1) . "){display:none}$b li button[class]{display:flex;width:100%;justify-content:space-between;align-items:center;gap:8px;padding:.5em .8em;border-radius:8px;font-size:.92em;font-weight:600;color:{$m(50, '#000')};"
                . "background:linear-gradient(to right,{$m(28, '#fff')} var(--w),{$m(8, '#fff')} 0)}[dir=rtl] $b li button[class]{background-image:linear-gradient(to left,{$m(28, '#fff')} var(--w),{$m(8, '#fff')} 0)}$b li button:is(:hover,:focus){box-shadow:0 0 0 2px {$m(45, '#fff')};text-decoration:none}"
                . "$b small{flex:none;min-width:1.9em;padding:.1em .4em;border-radius:1em;background:{$m(80, '#000')};color:#fff;opacity:1;text-align:center;font-size:.82em}";
        }
        return $o === '' ? '' : '@supports (color:color-mix(in srgb,red,red)){' . $o . '}';
    }

    // ---------------------------------------------------------------- the page of settings

    public static function body($plugin, $request, array $msg): string
    {
        $h = fn ($s) => Ui::h($s);
        $ar = Ui::ar();
        $T = fn ($k, $a = []) => self::t($k, $a, $ar);
        $ctx = $request->getContext();
        $cid = (int) $ctx->getId();
        $c = self::cfg($plugin, $cid);
        $csrf = '<input type="hidden" name="csrfToken" value="' . $h(Compat::csrfToken($request)) . '">';
        $btn = fn ($act, $k, $main = false) => '<button class="pkpButton' . ($main ? ' miniRs__send' : '') . '" name="act" value="' . $act . '">' . $h($T($k)) . '</button>';
        $o = '<div class="miniRelA miniKwA"><p class="miniEd__lead">' . $h($T('lead')) . '</p>' . ($msg ? '<p role="status" class="miniEd__' . ($msg[1] ? 'err' : 'ok') . '">' . $h($T($msg[0])) . '</p>' : '')
            . OldPlugins::html(self::TOOL, $cid, $csrf, $ar);
        $p = self::place($ctx);
        $o .= '<section class="miniRelA__st"><h2>' . $h($T('pl.h')) . ' <span class="miniRelA__pill is-' . ['in' => 'ok', 'old' => 'ok', 'no' => 'wait'][$p] . '">' . $h($T('pl.' . $p)) . '</span></h2><p>' . $h($T('pl.' . $p . '_d')) . '</p>'
            . '<form method="post">' . $csrf . ($p === 'in' ? $btn('out', 'pl.out') : $btn('put', 'pl.put', true)) . '</form></section>';
        $k = self::kept($cid) ?: self::count($cid);
        $sel = function ($name, array $opts, string $cur) use ($h, $T) {
            $x = '<select name="' . $name . '">';
            foreach ($opts as $v => $label) {
                $x .= '<option value="' . $v . '"' . ($v === $cur ? ' selected' : '') . '>' . $h($T($label)) . '</option>';
            }
            return $x . '</select>';
        };
        $num = fn ($name, $min, $max) => '<input type="number" name="' . $name . '" min="' . $min . '" max="' . $max . '" value="' . $c[$name] . '">';
        $o .= '<form method="post" id="miniKwForm">' . $csrf . '<fieldset><legend>' . $h($T('f.h')) . '</legend><div class="miniKwA__grid">'
            . '<label><span>' . $h($T('f.look')) . '</span>' . $sel('look', array_combine(self::LOOKS, array_map(fn ($x) => 'f.' . $x, self::LOOKS)), $c['look']) . '<small class="miniEd__muted">' . $h($T('f.try')) . '</small></label><label><span>' . $h($T('f.order')) . '</span>' . $sel('order', ['az' => 'f.az', 'top' => 'f.top'], $c['order']) . '</label>'
            . '<label><span>' . $h($T('f.n')) . '</span>' . $num('n', 5, self::MAX) . '</label><label><span>' . $h($T('f.min')) . '</span>' . $num('min', 1, 20) . '<small class="miniEd__muted">' . $h($T('f.min_d')) . '</small></label>'
            . '<label><span>' . $h($T('f.t_ar')) . '</span><input type="text" name="ar" dir="rtl" maxlength="60" value="' . $h($c['ar']) . '"></label><label><span>' . $h($T('f.t_en')) . '</span><input type="text" name="en" dir="auto" maxlength="60" value="' . $h($c['en']) . '"></label></div>'
            . '<p class="miniEd__muted">' . $h($T('f.t_d')) . '</p><p><label><input type="checkbox" name="count" value="1"' . ($c['count'] ? ' checked' : '') . '> ' . $h($T('f.count')) . '</label></p><p><label><input type="checkbox" name="pick" value="1"' . ($c['pick'] ? ' checked' : '') . '> ' . $h($T('f.pick')) . '</label><small class="miniEd__muted" style="display:block">' . $h($T('f.pick_d')) . '</small></p></fieldset>' . $btn('save', 'save', true) . '</form>';
        $x = self::html($plugin, $request, $c, true);
        $o .= '<section class="miniRelA__ex"><h2>' . $h($T('ex.h')) . '</h2>';
        if ($x === '') {
            $o .= '<p>' . $h($T('st.none')) . '</p>';
        } else {
            $o .= '<div class="miniKwA__ex" inert>' . $x . '</div><p class="miniEd__muted">' . $h($T('st.at', ['d' => "\u{2068}" . date('Y-m-d H:i', (int) $k['at']) . "\u{2069}", 'w' => number_format((int) $k['all']), 'a' => number_format((int) $k['arts'])])) . ' ' . $h($T('st.auto')) . '</p>';
        }
        return $o . '<form method="post">' . $csrf . $btn('again', 'again') . '</form></section></div>';
    }
}
