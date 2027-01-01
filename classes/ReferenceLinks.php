<?php

/**
 * @file plugins/generic/miniManager/classes/ReferenceLinks.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class ReferenceLinks
 *
 * «Reference links»: a DOI link after each reference of an article, and the references sent with the article to Crossref, in place of
 * the plugin «Crossref Reference Linking».
 *
 * The DOIs come from what is already known first: the text of the reference and the public record of the article at Crossref; only
 * then is Crossref asked, one reference after another, slowly and after a page has been sent. A found DOI is taken only when title,
 * year and first author all stand in the reference and no second record fits. No password is used.
 *
 * Kept where the old plugin keeps it (citation_settings, crossref::doi), so that its finds are shown at once and ours stay if
 * somebody goes back to it. Kept in files_dir/miniManager/reflinks/c<journal>: state.json (what was looked at), <00-ff>.json (text of a
 * reference => DOI) and removed.json: OJS writes the references of an article anew each time they are saved, and the DOIs come back from here.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use Illuminate\Support\Facades\DB;

class ReferenceLinks
{
    public const TOOL = 'reference_links';
    public const OLD = 'crossrefreferencelinkingplugin';
    private const DOI = 'crossref::doi';
    public const DEF = ['show' => true, 'dep' => true, 'find' => true];
    private const AGAIN = 180 * 86400;   // a reference that was not found is asked about again after half a year
    private const LOOK = 3600;           // seconds between two looks for changes that no hook told us of
    private const PAGE = 25;

    private const S = [
        'title' => ['Reference links', 'روابط المصادر'],
        'lead' => ['Readers open a cited paper with one click: its DOI link stands after the reference. The DOIs are found in the background, from the text of the reference, from the public record of your article and from Crossref. No password is needed, and article pages wait for nobody.',
            'يفتح القارئ البحث المستشهَد به بضغطة: يظهر رابط DOI بعد المصدر. تُجمع الروابط في الخلفية من نص المصدر، ومن سجل بحثك العام، ومن Crossref. لا حاجة إلى كلمة مرور، ولا تنتظر صفحة البحث أحدًا.'],
        'st.h' => ['How far is it?', 'إلى أين وصل العمل؟'],
        'st.ok' => ['Finished', 'اكتمل'], 'st.wait' => ['Under way', 'قيد العمل'], 'st.none' => ['Not started yet', 'لم يبدأ بعد'], 'st.fail' => ['Stopped for now', 'توقف مؤقتًا'],
        'n.all' => ['References in published articles', 'مصادر البحوث المنشورة'], 'n.own' => ['name their DOI themselves', 'فيها DOI أصلًا'], 'n.got' => ['got a link here', 'أُضيف لها رابط'], 'n.no' => ['have no sure match', 'لا تطابق مؤكد لها'], 'n.left' => ['not looked at yet', 'لم تُفحص بعد'],
        'st.zero' => ['No published article has references in OJS. References are typed or pasted into the “References” box of the publication; then they can be linked.', 'لا يوجد في OJS بحث منشور له مصادر. تُكتب المصادر أو تُلصق في مربع «References» في صفحة النشر، وبعدها يمكن ربطها.'],
        'st.auto' => ['It goes on by itself while people visit the journal. Old or local papers, books and theses often have no DOI, and then nothing is shown.', 'يستمر العمل تلقائيًا أثناء زيارة المجلة. كثير من البحوث القديمة أو المحلية والكتب والرسائل بلا DOI، فلا يظهر لها شيء.'],
        'st.hand' => ['Your hosting does not let a site go on working after a page was sent, so Crossref is asked only when you press the button. Press it now, and again after each new issue.', 'الاستضافة لا تسمح للموقع بمواصلة العمل بعد إرسال الصفحة، لذلك لا يُسأل Crossref إلا عندما تضغط الزر. اضغطه الآن، ثم بعد كل عدد جديد.'],
        'st.why' => ['{e} The site will try again after {d}.', '{e} سيحاول الموقع مرة أخرى بعد {d}.'],
        'e.net' => ['Crossref did not answer. Either it is out of order for a while, or your hosting does not let the site reach api.crossref.org; if this stays for a day, send your hosting that address.',
            'لم يستجب Crossref. إما أنه متعطل مؤقتًا، أو أن الاستضافة لا تسمح للموقع بالوصول إلى api.crossref.org. إذا بقي هذا يومًا فأرسل هذا العنوان إلى الاستضافة.'],
        'e.many' => ['Crossref asked us to slow down.', 'طلب Crossref التمهل.'],
        'e.own' => ['The work stopped because of an error on this site: {e}', 'توقف العمل بسبب خطأ في الموقع: {e}'],
        'e.stop' => ['The server stopped the work three times (time or memory limit).', 'أوقف الخادم العمل ثلاث مرات (حد الوقت أو الذاكرة).'],
        'e.wait' => ['The search for DOIs is working at this moment. Press the button again in a few seconds.', 'البحث عن الروابط جارٍ في هذه اللحظة. اضغط الزر مرة أخرى بعد ثوانٍ.'],
        'st.not' => ['Crossref is not asked', 'لا يُسأل Crossref'],
        'e.off' => ['This site is closed for outside services (the setting “sandbox” in config.inc.php), so Crossref is not asked.', 'الموقع مغلق أمام الخدمات الخارجية (الإعداد sandbox في config.inc.php)، لذلك لا يُسأل Crossref.'],
        'go' => ['Find now', 'ابحث الآن'],
        'p.go' => ['Looking for DOIs…', 'يجري البحث عن روابط DOI…'], 'p.done' => ['Finished.', 'اكتمل.'], 'p.net' => ['The connection was lost. Press the button to go on from where it stopped.', 'انقطع الاتصال. اضغط الزر للمتابعة من حيث توقف.'],
        'p.busy' => ['It is already working in the background. Try again in a minute.', 'العمل جارٍ في الخلفية. حاول بعد دقيقة.'], 'stale' => ['Nothing was done: the page was open for too long. Reload it and try again.', 'لم يُنفَّذ شيء: بقيت الصفحة مفتوحة مدة طويلة. أعد تحميلها وحاول مرة أخرى.'],
        'p.n' => ['{a} of {b} articles', '{a} من {b} بحث'],
        'f.h' => ['What it does', 'ما تفعله الأداة'],
        'f.show' => ['Show the link after each reference', 'إظهار الرابط بعد كل مصدر'], 'f.show_d' => ['On the article page. A reference that already has its link is left as it is.', 'في صفحة البحث. المصدر الذي فيه رابطه أصلًا يبقى كما هو.'],
        'f.dep' => ['Send the references to Crossref with the article', 'إرسال المصادر إلى Crossref مع البحث'], 'f.dep_d' => ['With each deposit that OJS makes from the DOIs page. The papers you cite then count the citation, and members of Crossref are expected to do so. Articles deposited before need one more deposit.',
            'مع كل إيداع يجريه OJS من صفحة DOIs، فيُحسب الاستشهاد للبحوث التي استشهدتم بها، وهو مطلوب من أعضاء Crossref. البحوث المودعة سابقًا تحتاج إلى إيداع واحد آخر.'],
        'f.find' => ['Ask Crossref about references without a DOI', 'سؤال Crossref عن المصادر التي بلا DOI'], 'f.find_d' => ['The text of the reference is sent to api.crossref.org. Without this, only what is already known is used.', 'يُرسل نص المصدر إلى api.crossref.org. وبدون هذا الخيار يُستعمل المعروف أصلًا فقط.'],
        'save' => ['Save', 'حفظ'], 'saved' => ['Saved. Readers see it at once.', 'حُفظ، ويراه القارئ فورًا.'],
        'wait' => ['Until then, this tool shows and sends nothing in this journal, so that nothing comes twice. The DOIs that the old plugin found stay.', 'وحتى ذلك لا تعرض هذه الأداة شيئًا ولا ترسله في هذه المجلة، كي لا يتكرر شيء. وتبقى الروابط التي وجدتها الإضافة القديمة.'],
        'l.h' => ['Links that were added', 'الروابط المضافة'], 'l.d' => ['If one leads to another paper, remove it. It will not come back.', 'إذا قاد رابط إلى بحث آخر فأزله، ولن يعود.'], 'l.none' => ['None yet.', 'لا شيء بعد.'],
        'l.x' => ['Wrong, remove it', 'خطأ، أزله'], 'l.src.c' => ['from the record of your article at Crossref', 'من سجل بحثك في Crossref'], 'l.src.q' => ['found by title, year and author', 'وُجد بالعنوان والسنة والمؤلف'], 'l.src.o' => ['from the old plugin', 'من الإضافة القديمة'],
        'l.of' => ['In: {t}', 'في: {t}'], 'l.prev' => ['Previous', 'السابق'], 'l.next' => ['Next', 'التالي'], 'l.page' => ['Page {a} of {b}', 'صفحة {a} من {b}'],
        'x.h' => ['Removed links', 'روابط أُزيلت'], 'x.back' => ['Put it back', 'أعده'], 'dropped' => ['Removed. You find it below, if it was right after all.', 'أُزيل. تجده في الأسفل إن تبيّن أنه صحيح.'], 'restored' => ['It is back.', 'عاد الرابط.'],
        'err.save' => ['It could not be saved: the folder {d} cannot be written to. Give it the right to be written to (755) in the file manager of your hosting, then try again.', 'تعذّر الحفظ: لا يمكن الكتابة في المجلد {d}. امنحه صلاحية الكتابة (755) من مدير الملفات في الاستضافة، ثم حاول مرة أخرى.'],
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
        return Ui::on($plugin, 'rlOn');
    }

    public static function cfg($plugin, int $cid): array
    {
        $c = json_decode((string) $plugin->getSetting($cid, 'rlCfg'), true);
        return array_map('boolval', array_intersect_key((is_array($c) ? $c : []) + self::DEF, self::DEF));
    }

    private static function oldOn(int $cid): bool
    {
        static $o = [];
        return $o[$cid] ??= (bool) OldPlugins::state(self::TOOL, $cid);
    }

    // ---------------------------------------------------------------- pages and deposits

    public static function register($plugin, bool $bg): void
    {
        Safe::add('Templates::Article::Details::Reference', function ($hook, $args) use ($plugin) {
            $c = $args[0]['citation'] ?? null;
            $args[2] .= $c && self::shown($plugin) ? self::look($plugin) . self::link((string) $c->getRawCitation(), (string) $c->getData(self::DOI)) : '';
            return false;
        });
        foreach (['Publication::publish', 'Issue::edit'] as $h) {
            Safe::add($h, fn () => ($c = Application::get()->getRequest()->getContext()) && @touch(self::dir((int) $c->getId()) . '/.dirty') && false);
        }
        if ($bg) {
            self::tick($plugin);
        }
    }

    /** These hooks are there in every request: OJS deposits from its queue too, where no journal is at hand. Each looks up the journal of the article itself. */
    public static function always($plugin): void
    {
        Safe::add('articlecrossrefxmlfilter::execute', function ($hook, $args) use ($plugin) {
            $args[0] instanceof \DOMDocument && self::deposit($plugin, $args[0]);
            return false;
        });
        foreach (['CitationDAO::afterImportCitations', 'Citation::importCitations::after'] as $h) { // the second is its name since OJS 3.5, which hands the number over without a list
            Safe::add($h, fn ($hook, $a) => self::back($plugin, (int) (is_array($a) ? $a[0] : $a)));
        }
    }

    /** Does the tool work in a journal, which need not be that of this page? */
    private static function works($plugin, int $cid): bool
    {
        return (string) $plugin->getSetting($cid, 'enabled') === '1' && Ui::on($plugin, 'rlOn', $cid);
    }

    /** Are the links shown in the journal of this page? */
    private static function shown($plugin): bool
    {
        static $s = null;
        $ctx = $s === null ? Application::get()->getRequest()->getContext() : null;
        return $s ??= $ctx && self::cfg($plugin, (int) $ctx->getId())['show'] && !self::oldOn((int) $ctx->getId());
    }

    /** Pure (tested): the DOI to link after a reference; '' when its text brings the link itself, or there is none. */
    public static function linkOf(string $raw, string $found): string
    {
        if (preg_match('#https?://(dx\.)?doi\.org/10\.#i', $raw)) {
            return '';
        }
        $d = CrossrefClient::findDoi($raw) ?: strtolower($found);
        return preg_match('#^10\.\d{4,9}/\S+$#', $d) ? $d : '';
    }

    private static function url(string $doi): string
    {
        return 'https://doi.org/' . str_replace('%2F', '/', rawurlencode($doi));
    }

    /** With the designed look: the style before the first reference, and a mark in each, so that the style finds them in any theme. */
    private static function look($plugin): string
    {
        static $mark = null;
        if ($mark !== null) {
            return $mark;
        }
        $ctx = Application::get()->getRequest()->getContext();
        if (!Look::on($plugin, (int) $ctx->getId())) {
            return $mark = '';
        }
        $mark = '<i class="miniRlR"></i>';
        return '<style>:root{--miniK:' . Look::colour($ctx) . '}' . Look::css('refs') . '</style>' . $mark;
    }

    private static function link(string $raw, string $found): string
    {
        $d = self::linkOf($raw, $found);
        return $d === '' ? '' : ' <a class="miniRl" dir="ltr" style="overflow-wrap:anywhere" href="' . Ui::h(self::url($d)) . '">' . Ui::h('https://doi.org/' . $d) . '</a>';
    }

    /** [publication => [[citation id, text, found DOI]]] in the order of the list. */
    private static function rows(array $pids): array
    {
        $o = [];
        foreach (DB::table('citations as c')->leftJoin('citation_settings as x', fn ($j) => $j->on('x.citation_id', '=', 'c.citation_id')->where('x.setting_name', self::DOI)->where('x.locale', ''))
            ->whereIn('c.publication_id', $pids)->orderBy('c.seq')->orderBy('c.citation_id')->get(['c.publication_id as p', 'c.citation_id as id', 'c.raw_citation as raw', 'x.setting_value as doi']) as $r) {
            $o[(int) $r->p][] = [(int) $r->id, (string) $r->raw, (string) $r->doi];
        }
        return $o;
    }

    /** Every article in the file for Crossref gets its references, right after its DOI, where the schema of Crossref has them. */
    private static function deposit($plugin, \DOMDocument $x): void
    {
        foreach (iterator_to_array($x->getElementsByTagName('journal_article')) as $a) {
            $at = null;
            foreach ($a->childNodes as $n) {
                $at = $n->localName === 'doi_data' ? $n : $at;
                if ($n->localName === 'citation_list') {
                    continue 2;
                }
            }
            $doi = $at ? trim((string) $at->getElementsByTagName('doi')->item(0)?->nodeValue) : '';
            $r = $doi === '' ? null : DB::table('dois as d')->join('publications as p', 'p.doi_id', '=', 'd.doi_id')->join('submissions as s', 's.current_publication_id', '=', 'p.publication_id')->where('d.doi', $doi)->get(['p.publication_id as pid', 's.context_id as cid']);
            if ($r && count($r) > 1) { // a journal copied within the site: the same DOI twice
                $ctx = Application::get()->getRequest()->getContext();
                $r = $r->filter(fn ($x) => $ctx && (int) $x->cid === (int) $ctx->getId())->values();
            }
            $r = $r && count($r) === 1 ? $r[0] : null;
            if (!$r || !self::works($plugin, (int) $r->cid) || !self::cfg($plugin, (int) $r->cid)['dep'] || self::oldOn((int) $r->cid)) {
                continue;
            }
            $ns = $a->namespaceURI;
            $list = $x->createElementNS($ns, 'citation_list');
            foreach (self::rows([(int) $r->pid])[(int) $r->pid] ?? [] as [$id, $raw, $found]) {
                $text = self::plain($raw);
                if ($text === '') {
                    continue;
                }
                $c = $x->createElementNS($ns, 'citation');
                $c->setAttribute('key', 'ref' . $id);
                $d = CrossrefClient::findDoi($raw) ?: strtolower($found);
                if (preg_match('#^10\.\d{4,9}/\S+$#', $d)) {
                    $c->appendChild($x->createElementNS($ns, 'doi'))->appendChild($x->createTextNode($d));
                }
                $c->appendChild($x->createElementNS($ns, 'unstructured_citation'))->appendChild($x->createTextNode($text));
                $list->appendChild($c);
            }
            $list->firstChild && $a->insertBefore($list, $at->nextSibling);
        }
    }

    // ---------------------------------------------------------------- what is kept

    /** One line, without tags, and without signs that XML cannot hold. */
    private static function plain(string $s): string
    {
        $s = mb_scrub(CrossrefClient::text($s), 'UTF-8');
        return trim((string) preg_replace(['/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '/\s+/u'], ['', ' '], $s));
    }

    /** Pure (tested): the same reference has the same key with or without its number, tags, points and spaces. */
    public static function key(string $raw): string
    {
        $s = preg_replace('/^\s*(?:\[\s*\d{1,3}\s*\]|\(\s*\d{1,3}\s*\)|\d{1,3}\s*[.)\-–])\s*/u', '', self::plain($raw));
        return md5(implode(' ', self::tokens((string) $s)[0]));
    }

    /** Pure: the words of a text as they are compared, single letters and digits included («type 1» is not «type 2»), and the signs before each and after the last. */
    private static function tokens(string $s): array
    {
        $s = class_exists('Normalizer') ? (\Normalizer::normalize($s, \Normalizer::FORM_KD) ?: $s) : $s;
        $s = strtr(mb_strtolower((string) preg_replace('/\p{M}+/u', '', $s), 'UTF-8'), ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ـ' => '']);
        preg_match_all('/[\p{L}\p{N}]+/u', $s, $m);
        return [$m[0], preg_split('/[\p{L}\p{N}]+/u', $s) ?: ['']];
    }

    /**
     * Pure: does the whole title stand in the reference by itself, and not as a part of a longer one? Gives the words around it, or null.
     * After a point or a closing quote the title is over. After a comma, a colon or a bracket it may go on («…: a field study», «…, barley and maize»):
     * then only a year, the subtitle or the name of the journal may follow ($then: lists of words).
     */
    private static function around(array $ref, array $title, array $then): ?array
    {
        [$w, $sign] = $ref;
        $n = count($title);
        $year = '/^(18|19|20)\d\d[a-z]?$/';
        for ($i = 0; $n && $i <= count($w) - $n; $i++) {
            if ($w[$i] !== $title[0] || array_slice($w, $i, $n) !== $title) {
                continue;
            }
            $prev = $w[$i - 1] ?? '';
            $starts = $i === 0 || preg_match($year, $prev) || preg_match('/[.,;"\'‘“”«»()\[\]،؛]/u', $sign[$i]) || (str_contains($sign[$i], ':') && mb_strlen($prev) <= 2); // «Smith J: …», not «Erratum: …»
            if (!$starts || preg_match('/^(errat(um|a)|corrigend(um|a)|corrections?|retract(ion|ed)|withdrawn|reply|response|comments?|commentary|تصحيح|تصويب|سحب|رد|تعقيب)$/u', $prev)
                || ($i > 1 && preg_match('/^(errat(um|a)|corrigend(um|a)|corrections?|retraction|reply|comments?|commentary|تصحيح|تصويب|تعقيب)$/u', $w[$i - 2]) && preg_match('/^(to|on|for|of|على|الى)$/u', $prev))) {
                continue;
            }
            $rest = array_slice($w, $i + $n);
            $next = $rest[0] ?? '';
            $after = $sign[$i + $n];
            $over = $next === '' || (preg_match('/[.?!"”»؟]|\'\'|[\'’]\s*[,)]/u', $after) && !preg_match('/^(part|parts|chapter|section|vol|volume|ii|iii|iv|vi|\d|الجزء|القسم|الفصل)$/u', $next));
            if (!$over && preg_match('/[,:;()\[\]\'،؛]/u', $after)) {
                $over = preg_match($year, $next) || preg_match('/^(j|journal|proc|proceedings|مجله|المجله)$/u', $next)
                    || array_filter($then, fn ($t) => $t && array_slice($rest, 0, count($t)) === $t);
            }
            if ($over) {
                return array_merge(array_slice($w, 0, $i), [''], $rest);
            }
        }
        return null;
    }

    private static function dir(int $cid): string
    {
        $d = Safe::filesDir() . '/miniManager/reflinks/c' . $cid;
        if (!is_dir($d)) {
            @mkdir($d, 0700, true);
        }
        return $d;
    }

    private static function put(string $f, array $d): void
    {
        $j = (string) json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($j === '' || @file_put_contents("$f.new", $j) !== strlen($j) || !@rename("$f.new", $f)) {
            @unlink("$f.new");
            throw new \RuntimeException(self::t('err.save', ['d' => dirname($f)]));
        }
    }

    private static function load(string $f): array
    {
        $d = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        return is_array($d) ? $d : [];
    }

    /** What is known of a reference: [DOI or '', day, source: c record | q search | o old plugin | x taken away]; null = nothing. */
    private static function known(int $cid, string $key): ?array
    {
        if (isset(self::gone($cid)[$key])) {
            return [self::gone($cid)[$key][0], '', 'x'];
        }
        $k = $cid . '/' . substr($key, 0, 2);
        if (!isset(self::$shard[$k])) {
            if (count(self::$shard) >= 32) { // a journal with half a million references must not fill the memory
                self::flush($cid);
                self::$shard = [];
            }
            self::$shard[$k] = self::load(self::dir($cid) . '/' . substr($key, 0, 2) . '.json');
        }
        return self::$shard[$k][$key] ?? null;
    }

    private static array $shard = [];
    private static array $dirty = [];
    private static array $gone = [];
    private static bool $brief = false;

    /** The links that somebody took away: [key => [DOI, day, text]]. A file of its own: it wins over whatever is found later. */
    private static function gone(int $cid): array
    {
        return self::$gone[$cid] ??= self::load(self::dir($cid) . '/removed.json');
    }

    private static function learn(int $cid, string $key, string $doi, string $src): void
    {
        self::known($cid, $key);
        $k = $cid . '/' . substr($key, 0, 2);
        self::$shard[$k][$key] = [$doi, date('Y-m-d'), $src];
        self::$dirty[$k] = true;
    }

    private static function flush(int $cid): void
    {
        foreach (array_keys(self::$dirty) as $k) {
            self::put(self::dir($cid) . '/' . explode('/', $k)[1] . '.json', self::$shard[$k]);
            unset(self::$dirty[$k]);
        }
    }

    private static function write(int $id, string $doi): void
    {
        $w = fn () => DB::table('citation_settings')->where('citation_id', $id)->where('locale', '')->where('setting_name', self::DOI);
        if ($doi === '') {
            $w()->delete();
        } elseif ($w()->exists()) {
            $w()->update(['setting_value' => $doi]);
        } elseif (DB::table('citations')->where('citation_id', $id)->exists()) { // the list may have been saved anew meanwhile
            DB::table('citation_settings')->insertOrIgnore(['citation_id' => $id, 'locale' => '', 'setting_name' => self::DOI, 'setting_value' => $doi] + (Compat::hasColumn('citation_settings', 'setting_type') ? ['setting_type' => 'string'] : []));
        }
    }

    /** OJS wrote the references of a publication anew: what was known of them comes back at once. */
    private static function back($plugin, int $pid): bool
    {
        $cid = (int) DB::table('publications as p')->join('submissions as s', 's.submission_id', '=', 'p.submission_id')->where('p.publication_id', $pid)->value('s.context_id');
        if (!$cid || !self::works($plugin, $cid)) {
            return false;
        }
        foreach (self::rows([$pid])[$pid] ?? [] as [$id, $raw, $doi]) {
            $k = self::known($cid, self::key($raw));
            if ($doi === '' && $k && $k[0] !== '' && $k[2] !== 'x') {
                self::write($id, $k[0]);
            }
        }
        @touch(self::dir($cid) . '/.dirty');
        return false;
    }

    // ---------------------------------------------------------------- finding

    /**
     * Pure (tested): the DOI of the record that this reference surely names, or ''. Its whole title stands in the reference, the year fits, its first author is
     * named, and no second record fits as well (a preprint and its article): a missing link does no harm, a wrong one does.
     */
    public static function pick(string $raw, array $items): string
    {
        $ref = self::tokens(self::plain($raw));
        $year = strtr($raw, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        preg_match_all('/(?<!\d)(?:18|19|20)\d{2}(?!\d)/', $year, $y);
        $hit = [];
        foreach ($items as $w) {
            $t = self::tokens(self::plain((string) ($w['title'][0] ?? '')))[0];
            $then = array_map(fn ($x) => self::tokens(self::plain((string) $x))[0], array_merge((array) ($w['subtitle'] ?? []), (array) ($w['container-title'] ?? []), (array) ($w['short-container-title'] ?? [])));
            $of = (int) ($w['issued']['date-parts'][0][0] ?? 0);
            $by = array_filter(array_map(fn ($a) => implode(' ', self::tokens((string) ($a['family'] ?? $a['name'] ?? ''))[0]), (array) ($w['author'] ?? [])));
            if (mb_strlen(implode(' ', $t)) < 25 || !($rest = self::around($ref, $t, $then)) || !$of || !array_filter($y[0], fn ($v) => abs((int) $v - $of) <= 1)
                || !$by || !str_contains(' ' . implode(' ', $rest) . ' ', ' ' . reset($by) . ' ')
                || in_array((string) ($w['type'] ?? ''), ['journal', 'journal-issue', 'journal-volume', 'proceedings', 'proceedings-series', 'book-series', 'book-set', 'component', 'peer-review', 'grant'], true)) {
                continue;
            }
            $hit[strtolower((string) ($w['DOI'] ?? ''))] = true;
        }
        $d = count($hit) === 1 ? (string) array_key_first($hit) : '';
        return preg_match('#^10\.\d{4,9}/\S+$#', $d) ? $d : '';
    }

    /** After the page was sent, at most once a minute. */
    private static function tick($plugin): void
    {
        $ctx = Application::get()->getRequest()->getContext();
        if (!$ctx) {
            return;
        }
        $cid = (int) $ctx->getId();
        $f = self::dir($cid) . '/state.json';
        $age = time() - (int) @filemtime($f);
        if ($age < 60 || !is_writable(dirname($f))) {
            return;
        }
        $s = self::load($f);
        if (($s['pause'] ?? 0) > time() || (!empty($s['end']) && $age < self::LOOK && !is_file(self::dir($cid) . '/.dirty'))) {
            return;
        }
        Safe::later(function () use ($plugin, $ctx, $cid) {
            self::$brief = !Safe::detach(); // where the visitor has to wait for us: a short turn, and no question to Crossref
            $sec = Safe::budget(self::$brief ? 1.5 : 8.0);
            $sec > 1 && Safe::run('reference links', fn () => self::work($plugin, $ctx, $sec));
        });
    }

    public static function state(int $cid): array
    {
        return self::load(self::dir($cid) . '/state.json');
    }

    /** Seconds that must lie between two questions to Crossref: its rules allow more to those who leave an address. */
    private static function gap(string $mail): float
    {
        return getenv('MINI_MANAGER_CROSSREF_API') ? 0.0 : ($mail !== '' ? 0.4 : 1.1);
    }

    /**
     * Look for DOIs for at most $sec seconds, from the newest article on; the rest goes on from there next time.
     * Returns {state: done | more | busy | wait, done, all}.
     */
    public static function work($plugin, $ctx, float $sec, bool $now = false): array
    {
        $cid = (int) $ctx->getId();
        $d = self::dir($cid);
        $lock = @fopen($d . '/.lock', 'c');
        if (!$lock) {
            throw new \RuntimeException(self::t('err.save', ['d' => $d]));
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            return ['state' => 'busy'];
        }
        self::$shard = self::$dirty = self::$gone = []; // read anew: another visit may have written since
        $end = microtime(true) + $sec;
        $s = self::state($cid);
        try {
            if (($s['pause'] ?? 0) > time() && !$now) {
                return ['state' => 'wait'];
            }
            @unlink($d . '/.dirty');
            $want = self::cfg($plugin, $cid)['find'] && !CrossrefClient::closed();
            $find = $want && !self::$brief;
            $mail = (string) $ctx->getData('contactEmail');
            $mail = filter_var($mail, FILTER_VALIDATE_EMAIL) ? $mail : '';
            unset($s['pause'], $s['why'], $s['err']);
            $s['tries'] = ($s['tries'] ?? 0) + 1; // a server that stops us in the middle leaves the number behind
            if ($s['tries'] > 3) {
                $s['tries'] = 0;
                throw new \RuntimeException(self::t('e.stop'));
            }
            $s['end'] = 0;
            self::put($d . '/state.json', $s);
            $s['begun'] ??= time();
            $all = self::plan($cid);
            $s['done'] = array_intersect_key($s['done'] ?? [], $all); // articles that are no longer there
            $old = date('Y-m-d', time() - self::AGAIN);
            $todo = array_filter($all, fn ($a) => ($x = $s['done'][$a['pid']] ?? null) === null || !in_array($x[0], $find ? [$a['sig'] . 'f'] : [$a['sig'], $a['sig'] . 'f'], true) || ($x[1] < $old && $x[4] > 0));
            $s['end'] = 0;
            $s['of'] = array_sum(array_column($all, 'n'));
            $saved = microtime(true);
            foreach ($todo as $pid => $a) {
                if (microtime(true) >= $end) {
                    break;
                }
                $n = self::article($cid, $a, $find, $mail, $end, $s);
                if (microtime(true) > $saved + 2) { // a server that stops us later does not lose the answers
                    self::flush($cid);
                    $saved = microtime(true);
                }
                if (!$n) {
                    break;
                }
                $s['done'][$pid] = [$a['sig'] . ($find ? 'f' : ''), date('Y-m-d'), $n[0], $n[1], $n[2]];
                unset($todo[$pid]);
            }
            self::flush($cid);
            $s['tries'] = 0;
            $s['end'] = $todo ? 0 : time();
            $s['hand'] = $want && !$find && (bool) array_filter($s['done'], fn ($x) => !str_ends_with($x[0], 'f'));
            return ['state' => !empty($s['pause']) ? 'wait' : ($todo ? 'more' : 'done'), 'done' => count($all) - count($todo), 'all' => count($all)];
        } catch (\Throwable $e) {
            $s['tries'] = 0;
            $s['pause'] = time() + 3600;
            $s['why'] = 'own';
            $s['err'] = mb_substr($e->getMessage(), 0, 300);
            throw $e;
        } finally {
            Safe::run('reference links', fn () => self::put($d . '/state.json', $s));
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** The published articles with references, the newest first: [publication => {pid, sid, sig, n}]. */
    private static function plan(int $cid): array
    {
        $o = [];
        foreach (DB::table('submissions as s')->join('publications as p', 'p.publication_id', '=', 's.current_publication_id')->join('citations as c', 'c.publication_id', '=', 'p.publication_id')
            ->where('s.context_id', $cid)->where('s.status', 3)->groupBy('p.publication_id', 's.submission_id', 'p.date_published', 'p.doi_id')->orderByDesc('p.date_published')->orderByDesc('p.publication_id')
            ->get(['p.publication_id as pid', 's.submission_id as sid', 'p.doi_id as doi', DB::raw('COUNT(*) as n'), DB::raw('MAX(c.citation_id) as m')]) as $r) {
            $o[(int) $r->pid] = ['pid' => (int) $r->pid, 'sid' => (int) $r->sid, 'n' => (int) $r->n, 'doi' => (int) $r->doi, 'sig' => $r->n . '-' . $r->m];
        }
        return $o;
    }

    /** One article: [references with a DOI of their own, with one we added, without], or null when the time was over (it goes on there). */
    private static function article(int $cid, array $a, bool $find, string $mail, float $end, array &$s): ?array
    {
        $n = [0, 0, 0];
        $ask = [];
        $rows = self::rows([$a['pid']])[$a['pid']] ?? [];
        $old = date('Y-m-d', time() - self::AGAIN);
        $use = function (int $id, string $key, string $doi, string $src) use ($cid, &$n) {
            self::write($id, $doi);
            self::learn($cid, $key, $doi, $src);
            $n[1]++;
        };
        foreach ($rows as [$id, $raw, $doi]) {
            $key = self::key($raw);
            $k = self::known($cid, $key);
            if (CrossrefClient::findDoi($raw) !== '') {
                $n[0]++;
            } elseif ($k && $k[2] === 'x') {
                $doi !== '' && self::write($id, '');
                $n[2]++;
            } elseif ($doi !== '') {
                $k && $k[0] === $doi || self::learn($cid, $key, $doi, 'o');
                $n[1]++;
            } elseif ($k && $k[0] !== '') {
                self::write($id, $k[0]);
                $n[1]++;
            } elseif ($k && $k[1] >= $old || mb_strlen(self::plain($raw)) < 30) {
                $n[2]++;
            } else {
                $ask[$id] = [$key, $raw];
            }
        }
        if ($ask && $find && $a['doi'] && ($s['rec'] ?? 0) !== $a['pid']) { // what Crossref itself matched when the article was deposited with its references
            $doi = (string) DB::table('dois')->where('doi_id', $a['doi'])->where('status', 3)->value('doi'); // 3 = registered
            if ($doi !== '') {
                $j = self::ask('/works/' . rawurlencode($doi), $mail, $s);
                if ($j === null) {
                    return null;
                }
                $have = [];
                foreach ((array) ($j['message']['reference'] ?? []) as $r) {
                    if (!empty($r['DOI']) && !empty($r['unstructured'])) {
                        $have[self::key((string) $r['unstructured'])] = strtolower((string) $r['DOI']);
                    }
                }
                foreach ($ask as $id => [$key, $raw]) {
                    if (preg_match('#^10\.\d{4,9}/\S+$#', $have[$key] ?? '')) {
                        $use($id, $key, $have[$key], 'c');
                        unset($ask[$id]);
                    }
                }
            }
            $s['rec'] = $a['pid'];
        }
        foreach ($find ? $ask : [] as $id => [$key, $raw]) {
            if (microtime(true) >= $end) {
                return null;
            }
            $j = self::ask('/works?rows=5&select=DOI,title,subtitle,type,author,issued,container-title,short-container-title&query.bibliographic=' . rawurlencode(mb_substr(self::plain($raw), 0, 400)), $mail, $s);
            if ($j === null) {
                return null;
            }
            $doi = self::pick($raw, (array) ($j['message']['items'] ?? []));
            if ($doi !== '') {
                $use($id, $key, $doi, 'q');
            } else {
                self::learn($cid, $key, '', 'q');
                $n[2]++;
            }
        }
        return $n;
    }

    /** One question to the public record of Crossref; [] = it knows nothing; null = no answer, and a rest of an hour begins. */
    private static function ask(string $path, string $mail, array &$s): ?array
    {
        static $cr = null, $last = 0.0;
        $cr ??= new CrossrefClient($mail);
        for ($try = 0; $try < 2; $try++) {
            $wait = $last + ($try ? 2.0 : self::gap($mail)) - microtime(true);
            $wait > 0 && usleep((int) ($wait * 1e6));
            [$code, $body] = $cr->ask($path);
            $last = microtime(true);
            $j = $code === 200 ? json_decode($body, true) : null;
            if (is_array($j)) {
                return $j;
            }
            if ($code >= 400 && $code < 500 && $code !== 429 && $code !== 403) {
                return []; // 404: no such record; 400: a text it cannot read
            }
        }
        $s['pause'] = time() + 3600;
        $s['why'] = $code === 429 ? 'many' : 'net';
        return null;
    }

    // ---------------------------------------------------------------- the page of settings

    private static function added(int $cid)
    {
        return DB::table('citation_settings as x')->join('citations as c', 'c.citation_id', '=', 'x.citation_id')->join('submissions as s', 's.current_publication_id', '=', 'c.publication_id')
            ->where('x.setting_name', self::DOI)->where('x.setting_value', '<>', '')->where('s.context_id', $cid)->where('s.status', 3);
    }

    /** Take a wrong link away, or put it back: everywhere this reference stands in the journal. */
    public static function change(int $cid, int $id, string $key, bool $back): bool
    {
        $d = self::dir($cid);
        $lock = @fopen($d . '/.lock', 'c');
        if (!$lock) {
            throw new \RuntimeException(self::t('err.save', ['d' => $d]));
        }
        for ($i = 0; !flock($lock, LOCK_EX | LOCK_NB); $i++) { // the search may be at work with what it read before
            if ($i > 100) {
                throw new \RuntimeException(self::t('e.wait'));
            }
            usleep(100000);
        }
        try {
            self::$shard = self::$dirty = self::$gone = [];
            $gone = self::load($d . '/removed.json');
            $q = DB::table('citations as c')->join('publications as p', 'p.publication_id', '=', 'c.publication_id')->join('submissions as s', 's.submission_id', '=', 'p.submission_id')->where('s.context_id', $cid);
            if ($back) {
                if (!isset($gone[$key])) {
                    return false;
                }
                [$doi, , $text] = $gone[$key];
                unset($gone[$key]);
                self::put($d . '/removed.json', $gone);
                self::$gone = [];
                self::learn($cid, $key, $doi, 'q');
                self::flush($cid);
                preg_match_all('/[\p{L}\p{N}]{4,}/u', $text, $m); // the longest words find the reference in the database, however it is numbered
                usort($m[0], fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
                foreach (array_slice($m[0], 0, 3) as $w) {
                    $q->where('c.raw_citation', 'like', '%' . $w . '%');
                }
                foreach ($q->get(['c.citation_id as id', 'c.raw_citation as raw']) as $c) {
                    self::key((string) $c->raw) === $key && self::write((int) $c->id, $doi);
                }
                return true;
            }
            $q->join('citation_settings as x', 'x.citation_id', '=', 'c.citation_id')->where('x.setting_name', self::DOI);
            $one = (clone $q)->where('c.citation_id', $id)->first(['c.raw_citation as raw', 'x.setting_value as doi']);
            if (!$one) {
                return false;
            }
            $key = self::key((string) $one->raw);
            $gone[$key] = [(string) $one->doi, date('Y-m-d'), mb_substr(self::plain((string) $one->raw), 0, 300)];
            self::put($d . '/removed.json', $gone);
            self::$gone = [];
            foreach ($q->where('x.setting_value', $one->doi)->get(['c.citation_id as id', 'c.raw_citation as raw']) as $c) {
                self::key((string) $c->raw) === $key && self::write((int) $c->id, '');
            }
            return true;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function body($plugin, $request, int $cid, array $msg): string
    {
        $h = fn ($s) => Ui::h($s);
        $ar = Ui::ar();
        $T = fn ($k, $a = []) => self::t($k, $a, $ar);
        $c = self::cfg($plugin, $cid);
        $s = self::state($cid);
        $csrf = '<input type="hidden" name="csrfToken" value="' . $h(Compat::csrfToken($request)) . '">';
        $o = '<div class="miniRelA miniRlA"><p class="miniEd__lead">' . $h($T('lead')) . '</p>' . ($msg ? '<p role="status" class="miniEd__' . ($msg[1] ? 'err' : 'ok') . '">' . $h($msg[2] ?? $T($msg[0])) . '</p>' : '') . OldPlugins::html(self::TOOL, $cid, $csrf, $ar)
            . (OldPlugins::state(self::TOOL, $cid) ? '<p>' . $h($T('wait')) . '</p>' : '');
        $n = ['all' => (int) DB::table('citations as c')->join('submissions as s', 's.current_publication_id', '=', 'c.publication_id')->where('s.context_id', $cid)->where('s.status', 3)->count(), 'got' => self::added($cid)->count(), 'own' => 0, 'no' => 0];
        foreach ($s['done'] ?? [] as $x) {
            $n['own'] += $x[2];
            $n['no'] += $x[4];
        }
        $n['left'] = max(0, $n['all'] - $n['own'] - $n['no'] - $n['got']);
        $st = ($s['pause'] ?? 0) > time() ? 'fail' : (empty($s) ? 'none' : (!empty($s['end']) && empty($s['hand']) && !is_file(self::dir($cid) . '/.dirty') ? 'ok' : 'wait'));
        $st = $st === 'ok' && $n['left'] && (!$c['find'] || CrossrefClient::closed()) ? 'not' : $st;
        $o .= '<section class="miniRelA__st"><h2>' . $h($T('st.h')) . ($n['all'] ? ' <span class="miniRelA__pill is-' . $st . '">' . $h($T('st.' . $st)) . '</span>' : '') . '</h2>';
        if (!$n['all']) {
            $o .= '<p>' . $h($T('st.zero')) . '</p></section>';
        } else {
            $o .= '<dl>';
            foreach (['all', 'own', 'got', 'no', 'left'] as $k) {
                $o .= '<div><dd>' . number_format($n[$k]) . '</dd><dt>' . $h($T('n.' . $k)) . '</dt></div>';
            }
            $o .= '</dl>' . (!empty($s['hand']) ? '<p class="miniEd__warn">' . $h($T('st.hand')) . '</p>' : ($st === 'not' ? '' : '<p class="miniEd__muted">' . $h($T('st.auto')) . '</p>'))
                . ($st === 'fail' ? '<p class="miniEd__err">' . $h($T('st.why', ['e' => $T('e.' . $s['why'], ['e' => "\u{2068}" . ($s['err'] ?? '') . "\u{2069}"]), 'd' => "\u{2068}" . date('H:i', (int) $s['pause']) . "\u{2069}"])) . '</p>' : '')
                . ($c['find'] && CrossrefClient::closed() ? '<p class="miniEd__warn">' . $h($T('e.off')) . '</p>' : '')
                . '<div class="miniRelA__run"><button type="button" class="pkpButton" id="miniRlGo">' . $h($T('go')) . '</button><progress id="miniRlBar" max="100" value="0" hidden></progress><span id="miniRlSay" role="status"></span></div></section>';
        }
        $o .= '<form method="post" id="miniRlForm">' . $csrf . '<fieldset><legend>' . $h($T('f.h')) . '</legend>';
        foreach (array_keys(self::DEF) as $k) {
            $o .= '<div class="miniRlA__row"><label><input type="checkbox" name="' . $k . '" value="1"' . ($c[$k] ? ' checked' : '') . '> <b>' . $h($T('f.' . $k)) . '</b></label><p class="miniEd__muted">' . $h($T('f.' . $k . '_d')) . '</p></div>';
        }
        $o .= '</fieldset><button class="pkpButton miniRs__send" name="act" value="save">' . $h($T('save')) . '</button></form><section class="miniRelA__ex"><h2>' . $h($T('l.h')) . '</h2>';
        $pages = max(1, (int) ceil($n['got'] / self::PAGE));
        $p = $request->getUserVar('p');
        $p = min($pages, max(1, is_scalar($p) ? (int) $p : 1));
        $list = self::added($cid)->orderByDesc('c.publication_id')->orderBy('c.seq')->orderBy('c.citation_id')->offset(($p - 1) * self::PAGE)->limit(self::PAGE)->get(['c.citation_id as id', 'c.raw_citation as raw', 'x.setting_value as doi', 's.submission_id as sid']);
        if (!count($list)) {
            $o .= '<p>' . $h($T('l.none')) . '</p>';
        } else {
            $titles = Ui::titles($list->pluck('sid')->unique()->map(fn ($v) => (int) $v)->values()->all(), $ar);
            $o .= '<p class="miniEd__muted">' . $h($T('l.d')) . '</p><table><tbody>';
            foreach ($list as $r) {
                $src = self::known($cid, self::key((string) $r->raw))[2] ?? 'o';
                $o .= '<tr><td><bdi dir="auto">' . $h(self::plain((string) $r->raw)) . '</bdi><small><a dir="ltr" target="_blank" rel="noopener" href="' . $h(self::url((string) $r->doi)) . '">' . $h($r->doi) . '</a>' . ($ar ? '، ' : ', ') . $h($T('l.src.' . (in_array($src, ['c', 'q'], true) ? $src : 'o'))) . '</small>'
                    . '<small class="miniEd__muted">' . $h($T('l.of', ['t' => "\u{2068}" . mb_substr($titles[(int) $r->sid] ?? '#' . $r->sid, 0, 120) . "\u{2069}"])) . '</small></td>'
                    . '<td><form method="post">' . $csrf . '<input type="hidden" name="id" value="' . (int) $r->id . '"><input type="hidden" name="p" value="' . $p . '"><button class="pkpButton" name="act" value="drop">' . $h($T('l.x')) . '</button></form></td></tr>';
            }
            $o .= '</tbody></table>';
            if ($pages > 1) {
                $url = fn ($i) => $h($request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'minimanager', 'reflinks', null, ['p' => $i]));
                $o .= '<p class="miniEd__bar">' . ($p > 1 ? '<a class="pkpButton" href="' . $url($p - 1) . '">' . $h($T('l.prev')) . '</a> ' : '') . '<span>' . $h($T('l.page', ['a' => $p, 'b' => $pages])) . '</span>' . ($p < $pages ? ' <a class="pkpButton" href="' . $url($p + 1) . '">' . $h($T('l.next')) . '</a>' : '') . '</p>';
            }
        }
        $o .= '</section>';
        $x = '';
        foreach (self::gone($cid) as $key => $r) {
            $x .= '<tr><td><bdi dir="auto">' . $h($r[2]) . '</bdi><small dir="ltr">' . $h($r[0]) . '</small></td><td><form method="post">' . $csrf . '<input type="hidden" name="key" value="' . $h($key) . '"><button class="pkpButton" name="act" value="restore">' . $h($T('x.back')) . '</button></form></td></tr>';
        }
        return $o . ($x === '' ? '' : '<section class="miniRelA__ex"><h2>' . $h($T('x.h')) . '</h2><table><tbody>' . $x . '</tbody></table></section>') . '</div>';
    }
}
