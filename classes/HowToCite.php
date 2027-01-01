<?php

/**
 * @file plugins/generic/miniManager/classes/HowToCite.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class HowToCite
 *
 * «Citation formats»: «How to cite» on the article page, with the choice of the style, in place of the plugin «Citation Style Language».
 *
 * That plugin writes the citation anew at every view of the page, and puts about 24 addresses into every article, which search
 * robots open one by one. Here every style is written once for an article and kept in files_dir/miniManager/howcite; the page carries
 * all of them and changes between them in the browser, without a question to the server.
 *
 * The styles themselves, and the settings, stay those of the plugin (CitationStyles works with its files while it is off), so the
 * citations come out the same, and turning the old plugin on again finds what was chosen here.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use APP\facades\Repo;
use APP\plugins\generic\citationStyleLanguage\CitationStyleLanguagePlugin;
use Illuminate\Support\Facades\DB;
use PKP\core\Core;
use PKP\facades\Locale;

class HowToCite
{
    public const TOOL = 'citation_formats';
    public const OLD = 'citationstylelanguageplugin';
    private const DIR = 'plugins/generic/citationStyleLanguage';
    /** Raised when the same article would be written otherwise. */
    private const REV = 2;
    /** The citations of the example on the page of settings, for its script. */
    public static string $data = '';

    private const S = [
        'title' => ['Citation formats', 'صيغ الاستشهاد'],
        'lead' => ['“How to cite” on each article page: the reader chooses the style, copies the citation, or takes a file for EndNote, Zotero or Mendeley. Each citation is written once and kept, and the page has no extra addresses for search robots to open.',
            '«كيفية الاستشهاد» في صفحة كل بحث: يختار القارئ النمط، أو ينسخ الاستشهاد، أو يأخذ ملفًا لبرامج EndNote وZotero وMendeley. يُكتب كل استشهاد مرة واحدة ويُحفظ، ولا عناوين إضافية في الصفحة تفتحها روبوتات البحث.'],
        'h' => ['How to cite', 'كيفية الاستشهاد'],
        'style' => ['Style', 'النمط'], 'copy' => ['Copy', 'انسخ'], 'copied' => ['Copied', 'نُسخ'],
        'files' => ['Take it to EndNote, Zotero or Mendeley:', 'خذه إلى EndNote أو Zotero أو Mendeley:'],
        'miss' => ['The files of the citation styles are not in this OJS (folder plugins/generic/citationStyleLanguage), so there is nothing to show. Take the folder from the package of your OJS version, or install “Citation Style Language” from the plugin gallery; it may stay off.',
            'ملفات أنماط الاستشهاد ليست في هذا الموقع (المجلد plugins/generic/citationStyleLanguage)، فلا شيء يُعرض. خذ المجلد من حزمة إصدار OJS لديك، أو ثبّت «Citation Style Language» من معرض الإضافات، ويمكن أن تبقى متوقفة.'],
        'wait' => ['Readers go on seeing the box of the old plugin until you turn it off. The new one then takes its place at once.', 'يبقى القارئ يرى صندوق الإضافة القديمة حتى توقفها، فيحل الجديد مكانه فورًا.'],
        'f.h' => ['What readers see', 'ما يراه القارئ'],
        'f.first' => ['The style shown first', 'النمط الذي يظهر أولًا'], 'f.styles' => ['Styles to choose from', 'الأنماط التي يختار منها القارئ'], 'f.files' => ['Files for reference managers', 'ملفات برامج إدارة المراجع'],
        'f.more' => ['More', 'المزيد'],
        'f.place' => ['Place of the publisher', 'مدينة الناشر'], 'f.place_d' => ['Some styles name it. Leave it empty if you do not know what to write.', 'تذكرها بعض الأنماط. اتركها فارغة إن لم تعرف ما تكتبه.'],
        'f.au' => ['Roles counted as authors', 'الأدوار التي تُعد مؤلفين'], 'f.tr' => ['Roles counted as translators', 'الأدوار التي تُعد مترجمين'],
        'f.au_no' => ['No role is ticked, so the citations would be without names. Tick “Author” at least.', 'لم تُختر أي صفة، فستخرج الاستشهادات بلا أسماء. اختر «مؤلف» على الأقل.'],
        'save' => ['Save', 'حفظ'], 'saved' => ['Saved. Readers see it at once.', 'حُفظ، ويراه القارئ فورًا.'],
        'stale' => ['Nothing was saved: the page was open for too long. Try again.', 'لم يُحفظ شيء: بقيت الصفحة مفتوحة مدة طويلة. حاول مرة أخرى.'],
        'ex.h' => ['How it looks', 'كيف يظهر'], 'ex.d' => ['For the article “{t}”.', 'للبحث «{t}».'], 'ex.open' => ['Open the article', 'افتح البحث'], 'ex.none' => ['No article is published yet.', 'لا يوجد بحث منشور بعد.'],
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
        return Ui::on($plugin, 'hcOn');
    }

    private static function oldOn(int $cid): bool
    {
        return Compat::getPluginSetting(self::OLD, $cid, 'enabled') === '1' && is_dir(Core::getBaseDir() . '/' . self::DIR);
    }

    /** The styles of the plugin of OJS, at work without it; null when its folder is not there. */
    public static function csl(): ?CitationStyles
    {
        static $c = false;
        if ($c === false) {
            $c = null;
            if (is_file(Core::getBaseDir() . '/' . self::DIR . '/CitationStyleLanguagePlugin.php') && class_exists('APP\plugins\generic\citationStyleLanguage\CitationStyleLanguagePlugin')) {
                $c = new CitationStyles(self::DIR);
            }
        }
        return $c;
    }

    // ---------------------------------------------------------------- the article page

    public static function register($plugin, bool $bg): void
    {
        Safe::add('Templates::Article::Details', function ($hook, $args) use ($plugin) {
            $args[2] .= self::hook($plugin, $args[1]);
            return false;
        });
        Safe::add('LoadHandler', fn ($hook, $args) => self::oldPages((string) $args[0]));
    }

    /** Addresses of the old plugin that search robots still hold: to the article itself. */
    private static function oldPages(string $page): bool
    {
        $request = Application::get()->getRequest();
        $ctx = $page === 'citationstylelanguage' ? $request->getContext() : null;
        $sid = $request->getUserVar('submissionId');
        if (!$ctx || !is_scalar($sid) || self::oldOn((int) $ctx->getId())) {
            return false;
        }
        $s = Repo::submission()->get((int) $sid);
        if (!$s || (int) $s->getData('contextId') !== (int) $ctx->getId() || (int) $s->getData('status') !== 3) { // 3 = published
            return false;
        }
        header('Location: ' . $request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'article', 'view', [$s->getBestId()]), true, 301);
        exit;
    }

    public static function hook($plugin, $smarty): string
    {
        $request = Application::get()->getRequest();
        $ctx = $request->getContext();
        $art = $smarty->getTemplateVars('article');
        $pub = $smarty->getTemplateVars('publication');
        if (!$ctx || !$art || !$pub || self::oldOn((int) $ctx->getId())) { // never two boxes
            return '';
        }
        return self::html($plugin, $request, $art, $pub, $smarty->getTemplateVars('issue'));
    }

    private static function file(int $cid, int $pid, string $loc): string
    {
        $d = Safe::filesDir() . '/miniManager/howcite/c' . $cid . '/' . ($pid % 50);
        if (!is_dir($d)) {
            @mkdir($d, 0700, true);
        }
        return $d . '/' . $pid . '-' . preg_replace('/[^\w-]/', '', $loc) . '.json';
    }

    /** What the citations of an article are made of. All of it is in memory already when its page is shown: no question to the database. */
    private static function mark(CitationStyles $csl, $request, $art, $pub, $issue): string
    {
        $ctx = $request->getContext();
        $cid = (int) $ctx->getId();
        $who = [];
        foreach ($pub->getData('authors') ?? [] as $a) {
            $who[] = [$a->getData('givenName'), $a->getData('familyName'), $a->getData('userGroupId')];
        }
        $x = fn ($o, array $l) => array_map(fn ($k) => $o->getData($k), $l);
        $dates = [];
        foreach ($art->getPublishedPublications() as $p) {
            $dates[] = [$p->getId(), $p->getData('datePublished')];
        }
        return md5((string) json_encode([self::REV, $csl->key($cid), $request->getBaseUrl(), $who, $dates, $pub->getId(), $art->getId(), $x($pub, ['title', 'subtitle', 'prefix', 'abstract', 'pages', 'datePublished', 'urlPath', 'keywords', 'sectionId']),
            (string) $pub->getDoi(), $x($ctx, ['name', 'abbreviation', 'acronym', 'urlPath', 'onlineIssn', 'printIssn', 'publisherInstitution']), $issue ? $x($issue, ['id', 'volume', 'number', 'year', 'title', 'datePublished', 'published']) : 0], JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /** {mark, day, dated: [styles that name today], styles: {id: html}, files: {id: text}} */
    private static function kept($request, CitationStyles $csl, $art, $pub, $issue): array
    {
        $cid = (int) $request->getContext()->getId();
        $f = self::file($cid, (int) $pub->getId(), (string) Locale::getLocale());
        $mark = self::mark($csl, $request, $art, $pub, $issue);
        $day = date('Y-m-d');
        $k = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        $old = is_array($k) && ($k['mark'] ?? '') === $mark ? $k : null;
        if ($old && ($old['day'] === $day || (!$old['dated'] && !$old['datedFiles']))) {
            return $old;
        }
        $k = $old ?: ['mark' => $mark, 'styles' => [], 'files' => [], 'dated' => [], 'datedFiles' => []];
        $k['day'] = $day;
        foreach ($old ? $old['dated'] : $csl->ids($cid) as $id) { // on another day only what names the day of reading
            $h = Safe::run('citation formats: ' . $id, fn () => $csl->write($request, $art, $pub, $issue, $id));
            if ($h !== null && $h !== '') {
                $k['styles'][$id] = $h;
                if (!$old && $csl->dated($id, $h)) {
                    $k['dated'][] = $id;
                }
            }
        }
        foreach ($old ? $old['datedFiles'] : $csl->fileIds($cid) as $id) {
            $t = Safe::run('citation formats: ' . $id, fn () => $csl->text($request, $art, $pub, $issue, $id));
            if ($t !== null && $t !== '') {
                $k['files'][$id] = $t;
                if (!$old && str_contains($t, date('Y/m/d'))) { // RIS names the day of reading
                    $k['datedFiles'][] = $id;
                }
            }
        }
        $j = (string) json_encode($k, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($k['styles'] && (@file_put_contents("$f.new", $j, LOCK_EX) !== strlen($j) || !@rename("$f.new", $f))) {
            @unlink("$f.new");
        }
        return $k;
    }

    public static function html($plugin, $request, $art, $pub, $issue): string
    {
        $csl = self::csl();
        $cid = (int) $request->getContext()->getId();
        $k = $csl ? self::kept($request, $csl, $art, $pub, $issue) : [];
        $names = $csl ? $csl->names() : [];
        $l = array_intersect_key($k['styles'] ?? [], $names);
        if (!$l) {
            return '';
        }
        $h = fn ($s) => Ui::h($s);
        $ar = Ui::ar();
        $T = fn ($x) => $h(self::t($x, [], $ar));
        $first = isset($l[$p = $csl->getPrimaryStyleName($cid)]) ? $p : (string) array_key_first($l);
        $opts = $files = '';
        foreach ($l as $id => $x) {
            $opts .= '<option value="' . $h($id) . '"' . ($id === $first ? ' selected' : '') . '>' . $h($names[$id]) . '</option>';
        }
        foreach ($k['files'] ?? [] as $id => $x) {
            $files .= '<button type="button" data-file="' . $h($id) . '">' . $h($names[$id] ?? $id) . '</button>';
        }
        $name = trim(mb_substr((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', strip_tags((string) $pub->getLocalizedTitle())), 0, 60), '-') ?: 'article-' . $art->getId();
        $data = json_encode(['styles' => $l, 'files' => $k['files'] ?? [], 'ext' => $csl->ext(), 'name' => $name], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
        $js = $plugin->getPluginPath() . '/js/howcite.js';
        $look = Look::on($plugin, $cid);
        return '<style>' . self::CSS . ($look ? Look::css('cite') : '') . '</style><div class="item citation miniHc' . ($look ? ' is-look" style="--k0:' . $h(Look::colour($request->getContext())) : '') . '" dir="' . ($ar ? 'rtl' : 'ltr') . '"><section class="sub_item citation_display"><h2 class="label">' . $T('h') . '</h2><div class="value">'
            . '<div id="citationOutput" role="region" aria-live="polite" dir="auto">' . $l[$first] . '</div>'
            . '<div class="miniHc__bar" hidden>' . (count($l) > 1 ? '<label>' . $T('style') . ' <select>' . $opts . '</select></label>' : '') . '<button type="button" data-copy data-done="' . $T('copied') . '">' . $T('copy') . '</button></div>'
            . ($files === '' ? '' : '<div class="miniHc__files" hidden><span>' . $T('files') . '</span> ' . $files . '</div>') . '</div></section>'
            . '<script type="application/json" class="miniHc__data">' . $data . '</script><script src="' . $h($request->getBaseUrl() . '/' . $js . '?v=' . @filemtime($js)) . '" defer></script></div>';
    }

    /** The colours are those of the theme. The class names of the old plugin are kept: themes look for them. */
    public const CSS = '.miniHc{text-align:start}.miniHc .csl-left-margin,.miniHc #citationOutput [aria-hidden=true]{display:none}.miniHc #citationOutput{overflow-wrap:anywhere}.miniHc [hidden]{display:none!important}'
        . '.miniHc__bar,.miniHc__files{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;margin:.8rem 0 0}.miniHc__bar label{display:flex;align-items:center;gap:.4rem;flex:1 1 11rem;min-width:0;margin:0;font-size:.9em;font-weight:400}'
        . '.miniHc__bar select{flex:1;width:auto;min-width:0;max-width:100%;height:auto;margin:0;padding:.4rem .5rem;border:1px solid rgba(128,128,128,.55);border-radius:6px;background:transparent;color:inherit;font:inherit}.miniHc__bar option{color:#111;background:#fff}'
        . '.miniHc button{width:auto;height:auto;min-height:0;margin:0;padding:.4rem .8rem;border:1px solid rgba(128,128,128,.55);border-radius:6px;background:transparent;box-shadow:none;color:inherit;font:inherit;font-size:.9em;line-height:1.4;text-transform:none;letter-spacing:0;cursor:pointer}'
        . '.miniHc button:hover{background:rgba(128,128,128,.14);color:inherit}.miniHc :is(button,select):focus-visible{outline:2px solid currentColor;outline-offset:2px}.miniHc__files span{flex:1 1 100%;font-size:.85em;opacity:.85}';

    // ---------------------------------------------------------------- the page of settings

    /** Roles of the journal that stand among the authors of an article: id => [name, OJS's own key]. */
    public static function groups(int $cid): array
    {
        $o = [];
        $loc = (string) Locale::getLocale();
        foreach (DB::table('user_groups as g')->leftJoin('user_group_settings as x', 'x.user_group_id', '=', 'g.user_group_id')->where('g.context_id', $cid)->where('g.role_id', 0x00010000)
            ->whereIn('x.setting_name', ['name', 'nameLocaleKey'])->orderBy('g.user_group_id')->get(['g.user_group_id as id', 'x.locale', 'x.setting_name as k', 'x.setting_value as v']) as $r) {
            $o[(int) $r->id] ??= ['', ''];
            if ($r->k === 'nameLocaleKey') {
                $o[(int) $r->id][1] = (string) $r->v;
            } elseif ((string) $r->v !== '' && ($o[(int) $r->id][0] === '' || $r->locale === $loc)) {
                $o[(int) $r->id][0] = (string) $r->v;
            }
        }
        return $o;
    }

    public static function save($request, int $cid): void
    {
        $csl = self::csl();
        $names = $csl->names();
        $files = array_keys($csl->ext());
        $styles = array_values(array_diff(array_keys($names), $files));
        $in = fn ($k, array $ok) => array_values(array_intersect($ok, array_map('strval', array_filter((array) $request->getUserVar($k), 'is_scalar'))));
        $first = $request->getUserVar('first');
        $first = in_array($first, $styles, true) ? $first : $csl->getPrimaryStyleName($cid);
        $l = $in('styles', $styles);
        in_array($first, $l, true) || $l[] = $first; // the first one can always be chosen
        $ids = array_map('strval', array_keys(self::groups($cid)));
        $csl->updateSetting($cid, 'primaryCitationStyle', $first, 'string');
        $csl->updateSetting($cid, 'enabledCitationStyles', $l, 'object');
        $csl->updateSetting($cid, 'enabledCitationDownloads', $in('files', $files), 'object');
        $place = $request->getUserVar('place');
        $csl->updateSetting($cid, 'publisherLocation', mb_substr(trim(strip_tags(is_scalar($place) ? (string) $place : '')), 0, 120), 'string');
        $csl->updateSetting($cid, 'groupAuthor', array_map('intval', $in('au', $ids)), 'object');
        $csl->updateSetting($cid, 'groupTranslator', array_map('intval', $in('tr', $ids)), 'object');
    }

    public static function body($plugin, $request, int $cid, array $msg): string
    {
        $h = fn ($s) => Ui::h($s);
        $ar = Ui::ar();
        $T = fn ($k, $a = []) => self::t($k, $a, $ar);
        $csrf = '<input type="hidden" name="csrfToken" value="' . $h(Compat::csrfToken($request)) . '">';
        $o = '<div class="miniRelA miniHcA"><p class="miniEd__lead">' . $h($T('lead')) . '</p>' . ($msg ? '<p role="status" class="miniEd__' . ($msg[1] ? 'err' : 'ok') . '">' . $h($T($msg[0])) . '</p>' : '') . OldPlugins::html(self::TOOL, $cid, $csrf, $ar)
            . (self::oldOn($cid) ? '<p>' . $h($T('wait')) . '</p>' : '');
        $csl = self::csl();
        if (!$csl) {
            return $o . '<p class="miniEd__warn">' . $h($T('miss')) . '</p></div>';
        }
        $names = $csl->names();
        $files = array_intersect_key($names, $csl->ext());
        $styles = array_diff_key($names, $files);
        $first = $csl->getPrimaryStyleName($cid);
        $box = function (string $n, array $all, array $on) use ($h) {
            $x = '';
            foreach ($all as $id => $t) {
                $x .= '<label><input type="checkbox" name="' . $n . '[]" value="' . $h($id) . '"' . (in_array((string) $id, array_map('strval', $on), true) ? ' checked' : '') . '> <bdi>' . $h($t) . '</bdi></label>';
            }
            return '<div class="miniLite__boxes">' . $x . '</div>';
        };
        $opt = '';
        foreach ($styles as $id => $t) {
            $opt .= '<option value="' . $h($id) . '"' . ($id === $first ? ' selected' : '') . '>' . $h($t) . '</option>';
        }
        $g = array_map(fn ($x) => $x[0] !== '' ? $x[0] : $x[1], self::groups($cid));
        $au = $csl->getAuthorGroups($cid);
        $o .= '<form method="post" id="miniHcForm">' . $csrf . '<fieldset><legend>' . $h($T('f.h')) . '</legend><label class="miniLite__one"><b>' . $h($T('f.first')) . '</b> <select name="first">' . $opt . '</select></label>'
            . '<h3>' . $h($T('f.styles')) . '</h3>' . $box('styles', $styles, $csl->ids($cid)) . '<h3>' . $h($T('f.files')) . '</h3>' . $box('files', $files, $csl->fileIds($cid)) . '</fieldset>'
            . '<fieldset><legend>' . $h($T('f.more')) . '</legend><label class="miniLite__one"><b>' . $h($T('f.place')) . '</b> <input type="text" name="place" dir="auto" maxlength="120" value="' . $h((string) $csl->getSetting($cid, 'publisherLocation')) . '"></label><p class="miniEd__muted">' . $h($T('f.place_d')) . '</p>'
            . '<h3>' . $h($T('f.au')) . '</h3>' . (array_intersect($au, array_keys($g)) ? '' : '<p class="miniEd__warn">' . $h($T('f.au_no')) . '</p>') . $box('au', $g, $au) . '<h3>' . $h($T('f.tr')) . '</h3>' . $box('tr', $g, $csl->getTranslatorGroups($cid)) . '</fieldset>'
            . '<button class="pkpButton miniRs__send" name="act" value="save">' . $h($T('save')) . '</button></form><section class="miniRelA__ex"><h2>' . $h($T('ex.h')) . '</h2>';
        $sid = (int) DB::table('submissions as s')->join('publications as p', 'p.publication_id', '=', 's.current_publication_id')->where('s.context_id', $cid)->where('s.status', 3)->orderByDesc('p.date_published')->value('s.submission_id');
        $art = $sid ? Repo::submission()->get($sid) : null;
        $pub = $art ? $art->getCurrentPublication() : null;
        if (!$pub) {
            return $o . '<p>' . $h($T('ex.none')) . '</p></section></div>';
        }
        $iid = Compat::issueOf((int) $pub->getId());
        $x = self::html($plugin, $request, $art, $pub, $iid ? Repo::issue()->get($iid) : null);
        self::$data = preg_match('#<script type="application/json" class="miniHc__data">(.*?)</script>#s', $x, $m) ? $m[1] : '';
        $x = preg_replace(['#<style>.*?</style>#s', '#<script.*?</script>#s'], '', $x); // Vue drops them; howcite() brings them
        return $o . '<p>' . $h($T('ex.d', ['t' => "\u{2068}" . mb_substr(strip_tags((string) $pub->getLocalizedTitle()), 0, 160) . "\u{2069}"])) . ' <a target="_blank" rel="noopener" href="' . $h($request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'article', 'view', [$art->getBestId()])) . '">' . $h($T('ex.open')) . '</a></p>'
            . $x . '</section></div>';
    }
}
