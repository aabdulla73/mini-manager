<?php

/**
 * @file plugins/generic/miniManager/classes/RelatedArticles.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class RelatedArticles
 *
 * «Related articles»: under each article, more papers of its authors and papers on the same subject.
 *
 * One tool in place of two plugins of OJS, «Recommend Articles by Author» and «Recommend Similar Articles». Those search the
 * whole journal each time somebody opens an article. Here the lists are prepared beforehand, after a page has been sent, and an
 * article page only reads them: two reads by key, whatever the size of the journal.
 *
 * Kept in submission_settings: miniRelated {"a": [ids], "s": [ids]} (more of the authors, same subject) and miniRelCard (what the
 * line of an article shows). A list is read together with the state of its articles: one that is no longer published disappears at once.
 * Kept in files_dir/miniManager/related: c<journal>.json (when, how many), .dirty (something was published), .work (under way).
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use Illuminate\Support\Facades\DB;
use PKP\facades\Locale;
use PKP\plugins\PluginRegistry;

class RelatedArticles
{
    /** Raised when the lists would come out otherwise from the same articles: every journal prepares them again. */
    private const REV = 1;
    /** With more articles than this, comparing them is not done while a visitor waits. */
    private const BIG = 3000;
    private const LIST = 'miniRelated';
    private const CARD = 'miniRelCard';
    /** Kept of each list; the page shows fewer. */
    private const KEEP = 15;
    public const MAX = 10;
    public const DEF = ['a' => true, 'an' => 5, 's' => true, 'sn' => 5];
    private const LOOK = 3600;           // seconds between two looks for changes that no hook told us of
    private const CALM = 60;             // publishing an issue is many changes: wait until they are over
    private const WEEK = 7 * 86400;      // prepared again even when nothing seems to have changed
    /** The plugins of OJS that this tool replaces: name => the address parameter of their numbered pages. */
    public const OLD = ['recommendbyauthorplugin' => 'articlesBySameAuthorPage', 'recommendbysimilarityplugin' => 'articlesBySimilarityPage'];

    private const S = [
        'title' => ['Related articles', 'البحوث المقترحة'],
        'lead' => ['Under each article: more articles by its authors, and articles on the same subject. The lists are prepared in the background and kept ready, so they do not slow the journal down.',
            'تحت كل بحث: بحوث أخرى لمؤلفيه، وبحوث في موضوعه. تُحضَّر القوائم في الخلفية وتُحفظ جاهزة، فلا تبطئ المجلة.'],
        'h.a' => ['More by the same authors', 'بحوث أخرى للمؤلفين'],
        'h.s' => ['Articles on the same subject', 'بحوث في الموضوع نفسه'],
        'others' => ['{a} and others', '{a} وآخرون'],
        'vol' => ['Vol. {x}', 'المجلد {x}'], 'no' => ['No. {x}', 'العدد {x}'], 'sep' => [', ', '، '],
        'st.h' => ['Are the lists ready?', 'هل القوائم جاهزة؟'],
        'st.ok' => ['Ready', 'جاهزة'], 'st.wait' => ['Being prepared', 'قيد التحضير'], 'st.none' => ['Not prepared yet', 'لم تُحضَّر بعد'], 'st.fail' => ['Could not be prepared', 'تعذّر تحضيرها'],
        'st.n' => ['Published articles', 'بحوث منشورة'], 'st.a' => ['have more by the same authors', 'لها بحوث أخرى للمؤلفين'], 'st.s' => ['have articles on the same subject', 'لها بحوث في الموضوع نفسه'],
        'st.at' => ['Prepared on {d}, in {t} seconds of work.', 'حُضّرت في {d}، واستغرق العمل {t} ثانية.'],
        'st.auto' => ['They are prepared again by themselves after you publish or unpublish an article.', 'وتُحضَّر من جديد تلقائيًا بعد نشر بحث أو إلغاء نشره.'],
        'st.first' => ['Press “Prepare now”, or wait: they are prepared by themselves while people visit the journal.', 'اضغط «حضّرها الآن»، أو انتظر: تُحضَّر تلقائيًا أثناء زيارة المجلة.'],
        'st.why' => ['The site will try again later by itself. The reason: {e}', 'سيحاول الموقع مرة أخرى لاحقًا وحده. السبب: {e}'],
        'st.fin' => ['The site goes on by itself, a part at a time. To finish now, press the button.', 'يكمل الموقع العمل وحده، جزءًا بعد جزء. لإنهائه الآن اضغط الزر.'],
        'go' => ['Prepare now', 'حضّرها الآن'], 'again' => ['Prepare again now', 'حضّرها من جديد الآن'],
        'p.read' => ['Reading the articles', 'قراءة البحوث'], 'p.write' => ['Comparing and saving', 'المقارنة والحفظ'], 'p.done' => ['Done.', 'انتهى.'],
        'p.busy' => ['The site is preparing them at this moment. Try again in a minute.', 'الموقع يحضّرها في هذه اللحظة. حاول بعد دقيقة.'],
        'p.net' => ['The connection was lost. What was done is kept: press the button again to go on.', 'انقطع الاتصال. ما أُنجز محفوظ: اضغط الزر مرة أخرى للمتابعة.'],
        'f.h' => ['What readers see', 'ما يراه القارئ'],
        'f.a' => ['More by the same authors', 'بحوث أخرى للمؤلفين'],
        'f.a_d' => ['By ORCID, or by the name. A name of only two words also needs the same institution, e-mail or co-author.', 'حسب ORCID، وإلا فالاسم. والاسم من كلمتين فقط يحتاج أيضًا إلى تطابق المؤسسة أو البريد أو مؤلف مشارك.'],
        'f.s' => ['Articles on the same subject', 'بحوث في الموضوع نفسه'],
        'f.s_d' => ['By the title, the keywords and the abstract. An article marked “Retracted” in its title is never suggested.', 'حسب العنوان والكلمات المفتاحية والملخص. ولا يُقترح بحث كُتب في عنوانه أنه مسحوب.'],
        'f.n' => ['At most', 'بحد أقصى'], 'save' => ['Save', 'حفظ'], 'saved' => ['Saved.', 'حُفظ.'],
        'stale' => ['Nothing was saved: the page was open for too long. Try again.', 'لم يُحفظ شيء: بقيت الصفحة مفتوحة مدة طويلة. حاول مرة أخرى.'],
        'ex.h' => ['How it looks', 'كيف تظهر'], 'ex.d' => ['Under the article “{t}”.', 'تحت البحث «{t}».'], 'ex.open' => ['Open the article', 'افتح البحث'],
        'ex.none' => ['No article has a list yet.', 'لا توجد قائمة لأي بحث بعد.'], 'ex.off' => ['Both lists are off: readers see nothing.', 'القائمتان متوقفتان: لا يرى القارئ شيئًا.'],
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
        return Ui::on($plugin, 'relOn');
    }

    public static function cfg($plugin, int $cid): array
    {
        $j = json_decode((string) $plugin->getSetting($cid, 'relCfg'), true);
        $n = fn ($k) => min(self::MAX, max(1, (int) ($j[$k] ?? self::DEF[$k])));
        return ['a' => (bool) ($j['a'] ?? self::DEF['a']), 'an' => $n('an'), 's' => (bool) ($j['s'] ?? self::DEF['s']), 'sn' => $n('sn')];
    }

    // ---------------------------------------------------------------- the article page

    public static function register($plugin, bool $bg): void
    {
        Safe::add('Templates::Article::Footer::PageFooter', function ($hook, $args) use ($plugin) {
            $args[2] .= self::hook($plugin, $args[1]);
            return false;
        });
        Safe::add('LoadHandler', fn ($hook, $args) => self::oldPages((string) $args[0], (string) $args[1]));
        foreach (['Publication::publish', 'Publication::unpublish', 'Submission::delete', 'Issue::edit'] as $h) {
            Safe::add($h, fn () => self::changed());
        }
        Safe::add('Publication::edit', fn ($hook, $args) => (int) $args[1]->getData('status') === 3 && self::changed()); // 3 = published
        if ($bg) {
            self::tick();
        }
    }

    /** Addresses that the numbered pages of the old plugins left with search robots: to the article itself, once and for all. */
    private static function oldPages(string $page, string $op): bool
    {
        if ($page !== 'article' || $op !== 'view' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !array_intersect_key($_GET, array_flip(self::OLD))) {
            return false;
        }
        foreach (self::OLD as $name => $param) {
            if (isset($_GET[$param]) && ($p = PluginRegistry::getPlugin('generic', $name)) && $p->getEnabled()) {
                return false; // the old plugin still runs and answers for its pages
            }
        }
        $request = Application::get()->getRequest();
        header('Location: ' . $request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'article', 'view', $request->getRequestedArgs()), true, 301);
        exit;
    }

    public static function hook($plugin, $smarty): string
    {
        $request = Application::get()->getRequest();
        $ctx = $request->getContext();
        $art = $smarty->getTemplateVars('article');
        return $ctx && $art ? self::html($plugin, $request, (int) $ctx->getId(), (int) $art->getId(), self::cfg($plugin, (int) $ctx->getId())) : '';
    }

    /** The two lists under an article; '' when there is nothing to show. */
    public static function html($plugin, $request, int $cid, int $sid, array $c): string
    {
        $l = $c['a'] || $c['s'] ? json_decode((string) DB::table('submission_settings')->where('submission_id', $sid)->where('locale', '')->where('setting_name', self::LIST)->value('setting_value'), true) : null;
        $a = $c['a'] ? (array) ($l['a'] ?? []) : [];
        $s = $c['s'] ? (array) ($l['s'] ?? []) : [];
        $ids = array_values(array_unique(array_map('intval', array_merge($a, $s))));
        if (!$ids) {
            return '';
        }
        $card = [];
        foreach (DB::table('submissions as s')->join('submission_settings as x', 'x.submission_id', '=', 's.submission_id')->whereIn('s.submission_id', $ids)->where('s.context_id', $cid)->where('s.status', 3)
            ->where('x.locale', '')->where('x.setting_name', self::CARD)->pluck('x.setting_value', 's.submission_id') as $id => $j) {
            $card[(int) $id] = json_decode((string) $j, true);
        }
        $pick = fn (array $l, int $n) => array_slice(array_filter($l, fn ($id) => !empty($card[$id]['t'])), 0, $n);
        $a = $pick($a, $c['an']);
        $s = $pick(array_diff($s, $a), $c['sn']); // an article is named once
        $ar = Ui::ar();
        $o = '';
        foreach (['a' => $a, 's' => $s] as $k => $list) {
            if (!$list) {
                continue;
            }
            $li = '';
            foreach ($list as $id) {
                $li .= self::line($request, $id, $card[$id], $ar);
            }
            $o .= '<div class="miniRel__b"><h2 id="miniRel-' . $k . '">' . Ui::h(self::t('h.' . $k, [], $ar)) . '</h2><ul aria-labelledby="miniRel-' . $k . '">' . $li . '</ul></div>';
        }
        $look = Look::on($plugin, $cid);
        return $o === '' ? '' : '<style>' . self::CSS . ($look ? Look::css('rel') : '') . '</style><section class="miniRel' . ($look ? ' is-look" style="--k0:' . Ui::h(Look::colour($request->getContext())) : '') . '" dir="' . ($ar ? 'rtl' : 'ltr') . '" aria-label="' . Ui::h(self::t('title', [], $ar)) . '">' . $o . '</section>';
    }

    /** The colours are those of the theme: its text, and its links. */
    public const CSS = '.miniRel{clear:both;display:flex;flex-wrap:wrap;gap:1.5rem 2.5rem;margin:2rem 0 1rem;padding:1.4rem 0 0;border-top:1px solid rgba(128,128,128,.35);text-align:start}'
        . '.miniRel__b{flex:1 1 300px;min-width:0}.miniRel h2{margin:0 0 .5rem;padding:0;border:0;font-size:1.15rem;line-height:1.4;font-weight:700}'
        . '.miniRel ul{list-style:none;margin:0;padding:0}.miniRel li{margin:0;padding:.7rem 0;border-bottom:1px solid rgba(128,128,128,.2);line-height:1.5}.miniRel li::before{content:none}.miniRel li:last-child{border-bottom:0}'
        . '.miniRel a{font-weight:600;text-decoration:none;overflow-wrap:anywhere}.miniRel a:hover,.miniRel a:focus{text-decoration:underline}.miniRel small{display:block;font-size:.86em;opacity:.8}';

    private static function line($request, int $id, array $c, bool $ar): string
    {
        $h = fn ($s) => Ui::h($s);
        $url = $request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'article', 'view', [(string) ($c['u'] ?? '') !== '' ? $c['u'] : $id]);
        $who = self::pick($c['a'] ?? [], (string) ($c['l'] ?? ''));
        if ($who !== '' && !empty($c['m'])) {
            $who = self::t('others', ['a' => $who], $ar);
        }
        $i = $c['i'] ?? [];
        $is = implode(self::t('sep', [], $ar), array_filter([empty($i['v']) ? '' : self::t('vol', ['x' => $i['v']], $ar), empty($i['n']) ? '' : self::t('no', ['x' => $i['n']], $ar)]));
        $is = trim($is . (empty($i['y']) ? '' : ' (' . $i['y'] . ')')) ?: self::pick($i['t'] ?? [], (string) ($c['l'] ?? ''));
        return '<li><a href="' . $h($url) . '"><bdi>' . $h(self::pick($c['t'], (string) ($c['l'] ?? ''))) . '</bdi></a>' . ($who === '' ? '' : '<small><bdi>' . $h($who) . '</bdi></small>') . ($is === '' ? '' : '<small class="is-issue"><bdi>' . $h($is) . '</bdi></small>') . '</li>';
    }

    /** The text in the language of the page, else in that of the article, else any. */
    private static function pick(array $x, string $own): string
    {
        $l = (string) Locale::getLocale();
        return (string) ($x[$l] ?? $x[$own] ?? reset($x) ?: '');
    }

    // ---------------------------------------------------------------- when to prepare

    private static function file(int $cid, string $ext): string
    {
        $d = rtrim(Safe::filesDir(), '/') . '/miniManager/related';
        if (!is_dir($d)) {
            @mkdir($d, 0700, true);
        }
        return $d . '/c' . $cid . $ext;
    }

    /** {rev, sig, look, at, sec, n, a, s, tries, fail, why} */
    public static function state(int $cid): array
    {
        $f = self::file($cid, '.json');
        return is_file($f) ? (json_decode((string) @file_get_contents($f), true) ?: []) : [];
    }

    private static function save(int $cid, array $s): void
    {
        self::put(self::file($cid, '.json'), (string) json_encode($s));
    }

    private static function put(string $f, string $x): void
    {
        if (@file_put_contents("$f.new", $x, LOCK_EX) !== strlen($x) || !@rename("$f.new", $f)) {
            @unlink("$f.new");
            throw new \RuntimeException('The folder of the lists cannot be written: ' . basename(dirname($f)));
        }
    }

    /** Something that readers see was changed in the journal of this request. */
    private static function changed(): bool
    {
        $ctx = Application::get()->getRequest()->getContext();
        if ($ctx) {
            @touch(self::file((int) $ctx->getId(), '.dirty'));
        }
        return false;
    }

    /** From files alone, so that it costs an ordinary visit nothing. */
    private static function due(int $cid): bool
    {
        $s = self::state($cid);
        if (($s['fail'] ?? 0) > time() - min(self::WEEK, 3600 * 4 ** (min(9, (int) ($s['fails'] ?? 1)) - 1))) { // 1 hour, 4 hours, 16 hours … a week
            return false;
        }
        $d = self::file($cid, '.dirty');
        return !$s || ($s['rev'] ?? 0) !== self::REV || is_file(self::file($cid, '.work')) || (is_file($d) && (int) @filemtime($d) < time() - self::CALM) || ($s['look'] ?? 0) < time() - self::LOOK;
    }

    /** After a page of the journal has been sent, at most once a minute for the whole site (Safe::backgroundOk). */
    private static function tick(): void
    {
        $ctx = Application::get()->getRequest()->getContext();
        if (!$ctx || !self::due($cid = (int) $ctx->getId())) {
            return;
        }
        Safe::later(function () use ($cid) {
            $gone = Safe::detach();
            if (!$gone && (self::state($cid)['big'] ?? false)) {
                return; // the visitor would wait: this part is left to «Prepare now»
            }
            $sec = Safe::budget($gone ? 8.0 : 1.5); // where the visitor has to wait for us, a short turn
            if ($sec >= 1) {
                Safe::run('related articles', fn () => self::work($cid, $sec, false));
            }
        });
    }

    /** One cheap question: has anything changed that the lists are made of? */
    private static function sig(int $cid): string
    {
        $p = DB::table('submissions as s')->join('publications as p', 'p.publication_id', '=', 's.current_publication_id')->where('s.context_id', $cid)->where('s.status', 3)
            ->selectRaw('COUNT(*) AS n, MAX(p.last_modified) AS m, SUM(p.publication_id) AS x')->first();
        $i = DB::table('issues')->where('journal_id', $cid)->selectRaw('COUNT(*) AS n, MAX(last_modified) AS m')->first();
        return md5(json_encode([self::REV, $p, $i, array_keys(self::retracted($cid))]));
    }

    /** Submission ids of articles whose title says that they were retracted: they are never suggested. */
    private static function retracted(int $cid): array
    {
        $o = [];
        foreach (DB::table('publication_settings as x')->join('submissions as s', 's.current_publication_id', '=', 'x.publication_id')->where('s.context_id', $cid)->where('s.status', 3)->where('x.setting_name', 'title')
            ->where(function ($q) {
                foreach (['retracted:%', 'retracted article%', '[retracted%', 'withdrawn:%', '%بحث مسحوب%', 'مسحوب:%'] as $t) {
                    $q->orWhereRaw('LOWER(x.setting_value) LIKE ?', [$t]);
                }
            })->pluck('s.submission_id') as $sid) {
            $o[(int) $sid] = true;
        }
        return $o;
    }

    // ---------------------------------------------------------------- preparing

    /**
     * Prepare the lists of a journal, for at most $sec seconds; the rest goes on from there next time. $force: also when nothing changed.
     * Returns {state: done | more | same | busy, step: read | write, done, all}.
     */
    public static function work(int $cid, float $sec, bool $force): array
    {
        $lock = @fopen(self::file($cid, '.lock'), 'c');
        if (!$lock) {
            throw new \RuntimeException('The folder of the lists cannot be written: related');
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            return ['state' => 'busy'];
        }
        $t0 = microtime(true);
        if (preg_match('/^(\d+)([kmg]?)$/i', trim((string) ini_get('memory_limit')), $x) && $x[1] * ['' => 1, 'k' => 1024, 'm' => 1048576, 'g' => 1073741824][strtolower($x[2])] < 536870912) {
            @ini_set('memory_limit', '512M'); // some 20,000 articles need 350
        }
        $wf = self::file($cid, '.work');
        $s = self::state($cid);
        try {
            $j = is_file($wf) ? @unserialize((string) file_get_contents($wf), ['allowed_classes' => false]) : null;
            if (!is_array($j) || ($j['rev'] ?? 0) !== self::REV || ($j['begun'] ?? 0) < time() - 2 * 86400) {
                $dirty = self::file($cid, '.dirty');
                clearstatcache(true, $dirty);
                $sig = self::sig($cid);
                $s['look'] = time();
                if (!$force && !is_file($dirty) && ($s['sig'] ?? '') === $sig && ($s['at'] ?? 0) > time() - self::WEEK) {
                    unset($s['fail'], $s['fails'], $s['why']);
                    self::save($cid, $s);
                    return ['state' => 'same'];
                }
                @unlink($dirty); // before the reading: what changes from now on is seen next time
                $j = ['rev' => self::REV, 'begun' => time(), 'sig' => $sig, 'pos' => 0, 'step' => 'read', 'sec' => 0.0, 'n' => ['a' => 0, 's' => 0], 'w' => null,
                    'all' => DB::table('submissions')->where('context_id', $cid)->where('status', 3)->whereNotNull('current_publication_id')->orderBy('submission_id')->pluck('current_publication_id', 'submission_id')->map(fn ($v) => (int) $v)->all()];
            }
            // counted before, not after: a server that stops us in the middle leaves the number behind
            $s['tries'] = ($s['tries'] ?? 0) + 1;
            self::save($cid, $s);
            if ($s['tries'] > 3) {
                throw new \RuntimeException('The server stopped the work three times (time or memory limit).');
            }
            $m = new RelatedMath();
            if ($j['w']) {
                $m->w = $j['w'];
            }
            $n = count($j['all']);
            $go = true; // each turn does one part at least, or a slow server would never come to the end
            while ($j['step'] === 'read' && ($go || microtime(true) - $t0 < $sec)) {
                $part = array_slice($j['all'], $j['pos'], 100, true);
                if (!$part) {
                    $j['step'] = 'write';
                    $j['pos'] = 0;
                    break;
                }
                self::read($m, $part);
                $j['pos'] += count($part);
                $go = false;
            }
            if ($j['step'] === 'write' && ($go || microtime(true) - $t0 < $sec)) {
                $not = self::retracted($cid);
                $m->ready(DB::table('journal_settings')->where('journal_id', $cid)->whereIn('setting_name', ['name', 'publisherInstitution'])->pluck('setting_value')->all());
                $until = max($t0 + $sec, microtime(true) + min(3.0, 2 * $sec)); // getting ready takes seconds in a very large journal, and is done anew each turn
                do {
                    $ids = array_slice($m->w['ids'], $j['pos'], 50);
                    $new = [];
                    foreach ($ids as $i => $sid) {
                        $a = array_keys($m->byAuthors($j['pos'] + $i, self::KEEP, $not));
                        $l = array_keys($m->similar($j['pos'] + $i, self::KEEP, $not));
                        $j['n']['a'] += $a ? 1 : 0;
                        $j['n']['s'] += $l ? 1 : 0;
                        $new[$sid] = $a || $l ? (string) json_encode(['a' => $a, 's' => $l]) : '';
                    }
                    self::store(self::LIST, $new);
                    $j['pos'] += count($ids);
                } while ($j['pos'] < count($m->w['ids']) && microtime(true) < $until);
                if ($j['pos'] >= count($m->w['ids'])) {
                    self::forget($cid, $m->w['ids']);
                    @unlink($wf);
                    self::save($cid, ['rev' => self::REV, 'sig' => $j['sig'], 'look' => time(), 'at' => time(), 'sec' => round($j['sec'] + microtime(true) - $t0, 1), 'n' => count($m->w['ids'])] + $j['n']);
                    return ['state' => 'done', 'done' => $n, 'all' => $n];
                }
            }
            $j['w'] = $m->w;
            $j['sec'] += microtime(true) - $t0;
            self::put($wf, serialize($j));
            unset($s['tries'], $s['fail'], $s['fails'], $s['why']);
            $s['big'] = $j['step'] === 'write' && $n > self::BIG;
            self::save($cid, $s);
            return ['state' => 'more', 'step' => $j['step'], 'done' => $j['pos'], 'all' => $n];
        } catch (\Throwable $e) {
            @unlink($wf);
            @touch(self::file($cid, '.dirty')); // what was changed is still waiting
            Safe::run('related articles', fn () => self::save($cid, ['tries' => 0, 'fail' => time(), 'fails' => ($s['fails'] ?? 0) + 1, 'why' => mb_substr($e->getMessage(), 0, 300)] + $s));
            throw $e;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** [id => [setting => [locale => value]]] */
    private static function settings(string $table, string $key, array $ids, array $names): array
    {
        $o = [];
        foreach (DB::table($table)->whereIn($key, $ids)->whereIn('setting_name', $names)->get([$key . ' as id', 'locale', 'setting_name', 'setting_value']) as $r) {
            if (trim((string) $r->setting_value) !== '') {
                $o[(int) $r->id][$r->setting_name][(string) $r->locale] = (string) $r->setting_value;
            }
        }
        return $o;
    }

    private static function plain(string $s): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /** Read some articles: their words and people into $m, and their cards into the database. $part: [submission id => publication id]. */
    private static function read(RelatedMath $m, array $part): void
    {
        $pids = array_values($part);
        $pub = [];
        foreach (DB::table('publications')->whereIn('publication_id', $pids)->get(['publication_id', 'date_published', 'url_path']) as $r) {
            $pub[(int) $r->publication_id] = $r;
        }
        $ps = self::settings('publication_settings', 'publication_id', $pids, ['title', 'prefix', 'subtitle', 'abstract']);
        $own = DB::table('submissions')->whereIn('submission_id', array_keys($part))->pluck('locale', 'submission_id')->all();
        $kw = [];
        foreach (DB::table('controlled_vocabs as v')->join('controlled_vocab_entries as e', 'e.controlled_vocab_id', '=', 'v.controlled_vocab_id')
            ->join('controlled_vocab_entry_settings as x', 'x.controlled_vocab_entry_id', '=', 'e.controlled_vocab_entry_id')->whereIn('v.symbolic', ['submissionKeyword', 'submissionSubject'])
            ->whereIn('x.setting_name', ['submissionKeyword', 'submissionSubject', 'name'])->where('v.assoc_type', Application::ASSOC_TYPE_PUBLICATION)->whereIn('v.assoc_id', $pids)->get(['v.assoc_id', 'x.setting_value']) as $r) {
            $kw[(int) $r->assoc_id][] = (string) $r->setting_value;
        }
        $au = [];
        foreach (DB::table('authors')->whereIn('publication_id', $pids)->orderBy('seq')->orderBy('author_id')->get(['author_id', 'publication_id', 'email']) as $r) {
            $au[(int) $r->publication_id][(int) $r->author_id] = (string) $r->email;
        }
        $aids = array_keys(array_replace([], ...array_values($au)));
        $as = $aids ? self::settings('author_settings', 'author_id', $aids, ['givenName', 'familyName', 'orcid']) : [];
        $af = Compat::affiliations($aids);
        $iss = self::issues(Compat::issuesOf($pids));
        $cards = [];
        foreach ($part as $sid => $pid) {
            $p = $ps[$pid] ?? [];
            $title = $names = [];
            foreach ($p['title'] ?? [] as $l => $t) {
                $title[$l] = self::plain(($p['prefix'][$l] ?? '') . ' ' . $t . (isset($p['subtitle'][$l]) ? ': ' . $p['subtitle'][$l] : ''));
            }
            $title = array_filter($title, fn ($t) => $t !== '');
            $people = [];
            foreach ($au[$pid] ?? [] as $aid => $mail) {
                $x = $as[$aid] ?? [];
                $n = [];
                foreach (array_unique(array_merge(array_keys($x['givenName'] ?? []), array_keys($x['familyName'] ?? []))) as $l) {
                    $n[$l] = [self::plain($x['givenName'][$l] ?? ''), self::plain($x['familyName'][$l] ?? '')];
                    if (count($people) < 4) {
                        $names[$l][] = trim(implode(' ', $n[$l]));
                    }
                }
                $people[] = RelatedMath::person(array_values($n), (string) current($x['orcid'] ?? ['']), $mail, array_values($af[$aid] ?? []));
            }
            $m->add($sid, substr((string) ($pub[$pid]->date_published ?? ''), 0, 10), (string) reset($title), RelatedMath::words(array_values($title), $kw[$pid] ?? [], array_values($p['abstract'] ?? [])), $people);
            $cards[$sid] = $title ? (string) json_encode(array_filter(['t' => array_map(fn ($t) => mb_substr($t, 0, 400), $title), 'a' => array_map(fn ($n) => mb_substr(implode(', ', array_filter($n)), 0, 300), $names),
                'm' => count($people) > 4 ? 1 : 0, 'l' => (string) ($own[$sid] ?? ''), 'u' => (string) ($pub[$pid]->url_path ?? ''), 'i' => $iss[$pid] ?? []])) : '';
        }
        self::store(self::CARD, $cards);
    }

    /** What a line says of the issue: [publication id => {v, n, y} or {t: titles}]. */
    private static function issues(array $of): array
    {
        $o = $x = [];
        $ids = array_values(array_unique($of));
        if (!$ids) {
            return [];
        }
        $t = self::settings('issue_settings', 'issue_id', $ids, ['title']);
        foreach (DB::table('issues')->whereIn('issue_id', $ids)->get(['issue_id', 'volume', 'number', 'year', 'show_volume', 'show_number', 'show_year', 'show_title']) as $r) {
            $i = array_filter(['v' => $r->show_volume ? (string) $r->volume : '', 'n' => $r->show_number ? (string) $r->number : '', 'y' => $r->show_year ? (string) $r->year : ''], fn ($v) => $v !== '' && $v !== '0');
            $x[(int) $r->issue_id] = $i ?: ($r->show_title && isset($t[(int) $r->issue_id]['title']) ? ['t' => array_map([self::class, 'plain'], $t[(int) $r->issue_id]['title'])] : []);
        }
        foreach ($of as $pid => $iid) {
            $o[$pid] = $x[$iid] ?? [];
        }
        return $o;
    }

    /** Write only what is new: [submission id => value, '' for none]. */
    private static function store(string $name, array $new): void
    {
        $w = fn (array $ids) => DB::table('submission_settings')->whereIn('submission_id', $ids)->where('locale', '')->where('setting_name', $name);
        $had = $w(array_keys($new))->pluck('setting_value', 'submission_id')->all();
        $gone = $put = [];
        foreach ($new as $sid => $v) {
            if ($v === '') {
                isset($had[$sid]) && $gone[] = $sid;
            } elseif (($had[$sid] ?? null) !== $v) {
                $put[$sid] = ['submission_id' => $sid, 'locale' => '', 'setting_name' => $name, 'setting_value' => $v];
            }
        }
        $gone && $w($gone)->delete();
        if ($put) { // an article that was deleted since the reading began must not stop the others
            $here = DB::table('submissions')->whereIn('submission_id', array_keys($put))->pluck('submission_id')->flip()->all();
            $put = array_intersect_key($put, $here);
            DB::table('submission_settings')->insertOrIgnore(array_values(array_diff_key($put, $had)));
            foreach (array_intersect_key($put, $had) as $sid => $r) {
                $w([$sid])->update(['setting_value' => $r['setting_value']]);
            }
        }
    }

    /** Articles of the journal that are no longer published keep no list and no card. */
    private static function forget(int $cid, array $ids): void
    {
        $have = DB::table('submission_settings as x')->join('submissions as s', 's.submission_id', '=', 'x.submission_id')->where('s.context_id', $cid)->whereIn('x.setting_name', [self::LIST, self::CARD])->distinct()->pluck('x.submission_id')->all();
        foreach (array_chunk(array_diff(array_map('intval', $have), $ids), 500) as $l) {
            DB::table('submission_settings')->whereIn('submission_id', $l)->whereIn('setting_name', [self::LIST, self::CARD])->delete();
        }
    }

    // ---------------------------------------------------------------- the page of settings

    /** The newest article that has a list. */
    private static function example(int $cid, array $c): int
    {
        $q = DB::table('submissions as s')->join('submission_settings as x', 'x.submission_id', '=', 's.submission_id')->where('s.context_id', $cid)->where('s.status', 3)->where('x.setting_name', self::LIST)->orderByDesc('s.submission_id')->limit(200)->pluck('x.setting_value', 's.submission_id');
        $best = 0;
        foreach ($q as $sid => $v) {
            $l = json_decode((string) $v, true);
            [$a, $s] = [$c['a'] && !empty($l['a']), $c['s'] && !empty($l['s'])];
            if ($a && $s) {
                return (int) $sid;
            }
            $best = $best ?: ($a || $s ? (int) $sid : 0);
        }
        return $best;
    }

    public static function body($plugin, $request, int $cid, array $msg): string
    {
        $h = fn ($s) => Ui::h($s);
        $ar = Ui::ar();
        $T = fn ($k, $a = []) => self::t($k, $a, $ar);
        $c = self::cfg($plugin, $cid);
        $s = self::state($cid);
        $csrf = '<input type="hidden" name="csrfToken" value="' . $h(Compat::csrfToken($request)) . '">';
        $o = '<div class="miniRelA"><p class="miniEd__lead">' . $h($T('lead')) . '</p>' . ($msg ? '<p role="status" class="miniEd__' . ($msg[1] ? 'err' : 'ok') . '">' . $h($T($msg[0])) . '</p>' : '');
        $o .= OldPlugins::html('related_articles', $cid, $csrf, $ar);
        $ok = !empty($s['at']);
        $st = !empty($s['fail']) ? 'fail' : (is_file(self::file($cid, '.work')) || ($ok && is_file(self::file($cid, '.dirty'))) ? 'wait' : ($ok ? 'ok' : 'none'));
        $o .= '<section class="miniRelA__st"><h2>' . $h($T('st.h')) . ' <span class="miniRelA__pill is-' . $st . '">' . $h($T('st.' . $st)) . '</span></h2>';
        if ($ok) {
            $o .= '<dl>';
            foreach (['n', 'a', 's'] as $k) {
                $o .= '<div><dd>' . number_format((int) ($s[$k] ?? 0)) . '</dd><dt>' . $h($T('st.' . $k)) . '</dt></div>';
            }
            $o .= '</dl><p class="miniEd__muted">' . $h($T('st.at', ['d' => "\u{2068}" . date('Y-m-d H:i', (int) $s['at']) . "\u{2069}", 't' => (string) max(0.1, (float) ($s['sec'] ?? 0))])) . ' ' . $h($T('st.auto')) . '</p>';
        } else {
            $o .= '<p>' . $h($T('st.first')) . '</p>';
        }
        $o .= ($st === 'wait' && $ok ? '<p>' . $h($T('st.fin')) . '</p>' : '') . ($st === 'fail' ? '<p class="miniEd__err">' . $h($T('st.why', ['e' => "\u{2068}" . ($s['why'] ?? '') . "\u{2069}"])) . '</p>' : '')
            . '<div class="miniRelA__run"><button type="button" class="pkpButton' . ($ok ? '' : ' miniRs__send') . '" id="miniRelGo">' . $h($T($ok ? 'again' : 'go')) . '</button><progress id="miniRelBar" max="100" value="0" hidden></progress><span id="miniRelSay" role="status"></span></div></section>';
        $row = fn ($k) => '<div class="miniRelA__row"><label><input type="checkbox" name="' . $k . '" value="1"' . ($c[$k] ? ' checked' : '') . '> <b>' . $h($T('f.' . $k)) . '</b></label><p class="miniEd__muted">' . $h($T('f.' . $k . '_d')) . '</p>'
            . '<label>' . $h($T('f.n')) . ' <input type="number" name="' . $k . 'n" min="1" max="' . self::MAX . '" value="' . $c[$k . 'n'] . '"></label></div>';
        $o .= '<form method="post" id="miniRelForm">' . $csrf . '<fieldset><legend>' . $h($T('f.h')) . '</legend>' . $row('a') . $row('s') . '</fieldset><button class="pkpButton miniRs__send" name="act" value="save">' . $h($T('save')) . '</button></form>';
        $sid = $c['a'] || $c['s'] ? self::example($cid, $c) : 0;
        $o .= '<section class="miniRelA__ex"><h2>' . $h($T('ex.h')) . '</h2>';
        if (!$sid) {
            $o .= '<p>' . $h($T($c['a'] || $c['s'] ? 'ex.none' : 'ex.off')) . '</p>';
        } else {
            $title = Ui::titles([$sid], $ar)[$sid] ?? '#' . $sid;
            $o .= '<p>' . $h($T('ex.d', ['t' => "\u{2068}" . mb_substr($title, 0, 160) . "\u{2069}"])) . ' <a target="_blank" rel="noopener" href="' . $h($request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'article', 'view', [$sid])) . '">' . $h($T('ex.open')) . '</a></p>'
                . self::html($plugin, $request, $cid, $sid, $c);
        }
        return $o . '</section></div>';
    }
}
