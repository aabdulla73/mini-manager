<?php

/**
 * @file plugins/generic/miniManager/classes/CrossrefReady.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class CrossrefReady
 *
 * Crossref readiness: what an article still lacks before its DOI is registered. It follows what the Crossref plugin of OJS 3.4 and 3.5
 * really writes into a deposit: names are taken in the language of the article alone, and an empty name makes Crossref refuse the file.
 * Only reads, and asks nobody outside.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use APP\facades\Repo;
use Illuminate\Support\Facades\DB;

class CrossrefReady
{
    public const TOOL = 'crossref_ready';
    public const FLAG = 'crossrefCheckOn';
    private const PAGE = 100;

    private const S = [
        'title' => ['Crossref readiness', 'جاهزية Crossref'],
        'lead' => ['What each article still lacks before its DOI is registered. Errors stop the deposit or make Crossref refuse it; advice makes the record, or the page that the DOI leads to, richer. Nothing is changed or sent from here.',
            'ما ينقص كل بحث قبل تسجيل معرّف DOI له. الخطأ يمنع الإيداع أو يجعل Crossref يرفضه، والنصيحة تغني السجل أو الصفحة التي يقود إليها المعرّف. لا يتغير شيء من هنا ولا يُرسل شيء.'],
        'f.new' => ['Not registered yet', 'لم تُسجّل بعد'], 'f.all' => ['All articles', 'كل البحوث'],
        'j.h' => ['The journal', 'المجلة'], 'j.ok' => ['The settings of the journal are ready.', 'إعدادات المجلة جاهزة.'],
        'n.err' => ['with errors', 'فيها خطأ'], 'n.adv' => ['with advice only', 'فيها نصيحة فقط'], 'n.ok' => ['ready', 'جاهزة'],
        'sev.e' => ['Error', 'خطأ'], 'sev.w' => ['Advice', 'نصيحة'],
        'art' => ['Article', 'البحث'], 'lack' => ['What it lacks', 'ما ينقصه'], 'range' => ['Articles {a} to {b} of {n}, newest first', 'البحوث من {a} إلى {b}، والمجموع {n}، الأحدث أولًا'], 'prev' => ['Newer', 'الأحدث'], 'next' => ['Older', 'الأقدم'],
        'none' => ['All the articles here are ready.', 'كل البحوث هنا جاهزة.'], 'zero' => ['There is no article here.', 'لا بحوث هنا.'],
        'st.prod' => ['in production', 'في الإنتاج'], 'st.sch' => ['scheduled', 'مجدول'], 'st.sent' => ['sent to Crossref', 'أُرسل إلى Crossref'], 'st.reg' => ['registered', 'مسجّل'], 'st.bad' => ['refused by Crossref', 'رفضه Crossref'], 'st.old' => ['changed after registration', 'تغيّر بعد التسجيل'],
        // the journal
        'j.plugin' => ['The Crossref plugin of OJS is off, or its registration agency is not chosen. (Settings, Distribution, DOIs, Registration)', 'إضافة Crossref في OJS متوقفة، أو لم تُختر جهة التسجيل. (الإعدادات، التوزيع، DOIs، التسجيل)'],
        'j.dois' => ['DOIs are not turned on. (Settings, Distribution, DOIs)', 'معرّفات DOI غير مفعّلة. (الإعدادات، التوزيع، DOIs)'],
        'j.prefix' => ['The DOI prefix that Crossref gave you is missing or wrong. (Settings, Distribution, DOIs)', 'البادئة التي منحك إياها Crossref ناقصة أو خاطئة. (الإعدادات، التوزيع، DOIs)'],
        'j.issn' => ['The journal has no ISSN. (Settings, Journal, Masthead)', 'لا رقم ISSN للمجلة. (الإعدادات، المجلة، بيانات المجلة)'],
        'j.issn_bad' => ['The ISSN {x} is not valid: its last character does not fit the others.', 'رقم ISSN {x} غير صحيح: خانته الأخيرة لا تطابق بقية الأرقام.'],
        'j.pub' => ['The name of the publisher is missing. (Settings, Journal, Masthead)', 'اسم الناشر ناقص. (الإعدادات، المجلة، بيانات المجلة)'],
        'j.dep' => ['The depositor has no name or no mail. (the settings of the Crossref plugin, or the technical support contact of the journal)', 'اسم المودِع أو بريده ناقص. (إعدادات إضافة Crossref، أو جهة الدعم الفني في إعدادات المجلة)'],
        'j.abbr' => ['The journal has no abbreviation and no initials in its main language. (Settings, Journal, Masthead)', 'لا اختصار للمجلة ولا أحرف أولى بلغتها الرئيسة. (الإعدادات، المجلة، بيانات المجلة)'],
        'j.refs' => ['OJS alone sends no references to Crossref. Turn on Reference links in Mini Manager, or the plugin Crossref Reference Linking.', 'لا يرسل OJS وحده المصادر إلى Crossref. شغّل «روابط المصادر» في مني منجر، أو إضافة Crossref Reference Linking.'],
        'j.lic' => ['{n} of these articles have no licence address, so the record says nothing of the licence. A licence set for the journal reaches only the articles published after it. (Settings, Distribution, License)', '{n} من هذه البحوث بلا رابط ترخيص، فلا يذكر السجل ترخيصها. والترخيص الذي يُضبط للمجلة يصل إلى البحوث المنشورة بعده فقط. (الإعدادات، التوزيع، الترخيص)'],
        // an article
        'e.doi' => ['No DOI is assigned', 'لا معرّف DOI له'], 'e.doi_bad' => ['The DOI is not valid: {x}', 'معرّف DOI غير صحيح: {x}'], 'e.doi_pre' => ['The DOI {x} does not begin with the prefix of the journal', 'المعرّف {x} لا يبدأ ببادئة المجلة'],
        'e.title' => ['No title', 'لا عنوان'],
        'w.title' => ['No title in the language of the article', 'لا عنوان بلغة البحث'],
        'e.given' => ['Author {x}: no first name in the language of the article', 'المؤلف {x}: لا اسم أول بلغة البحث'],
        'e.noname' => ['number {n}', 'رقم {n}'],
        'e.orcid' => ['Author {x}: the ORCID is not valid ({y})', 'المؤلف {x}: رقم ORCID غير صحيح ({y})'],
        'e.date' => ['No date of publication', 'لا تاريخ نشر'], 'e.issue' => ['Not in any issue', 'غير مسند إلى عدد'],
        'w.authors' => ['No authors', 'لا مؤلفين'],
        'w.family' => ['Author {x}: no family name in the language of the article', 'المؤلف {x}: لا اسم عائلة بلغة البحث'],
        'w.aff' => ['Author {x}: no affiliation', 'المؤلف {x}: بلا انتماء'],
        'w.galley' => ['No file (PDF or HTML), so the DOI leads to a page without the paper', 'لا ملف (PDF أو HTML)، فيقود المعرّف إلى صفحة بلا البحث'],
        'w.abstract' => ['No abstract', 'لا خلاصة'], 'w.refs' => ['No references, so nobody sees whom it cites', 'لا مصادر، فلا تُحسب استشهاداته لغيره'], 'w.pages' => ['No page numbers', 'لا أرقام صفحات'],
    ];

    public static function t(string $k, array $a = []): string
    {
        $s = self::S[$k][Ui::ar() ? 1 : 0];
        foreach ($a as $x => $v) {
            $s = str_replace('{' . $x . '}', "\u{2068}" . $v . "\u{2069}", $s); // a DOI keeps its order in an Arabic line
        }
        return $s;
    }

    public static function on($plugin): bool
    {
        return Ui::on($plugin, self::FLAG);
    }

    /** Readers see nothing of it, and it does nothing in the background. */
    public static function register($plugin, bool $bg): void
    {
    }

    public static function issn(string $s): bool
    {
        if (!preg_match('/^\d{4}-?\d{3}[\dXx]$/', $s)) {
            return false;
        }
        $s = strtoupper(str_replace('-', '', $s));
        $n = 0;
        for ($i = 0; $i < 7; $i++) {
            $n += (8 - $i) * (int) $s[$i];
        }
        $c = (11 - $n % 11) % 11;
        return $s[7] === ($c === 10 ? 'X' : (string) $c);
    }

    /** What the settings of the journal lack: [[severity, text]]. */
    public static function journal($ctx): array
    {
        $cid = (int) $ctx->getId();
        $o = [];
        if (!$ctx->getData('enableDois')) {
            $o[] = ['e', self::t('j.dois')];
        }
        if (!preg_match('~^10\.\d{4,9}$~', trim((string) $ctx->getData('doiPrefix')))) {
            $o[] = ['e', self::t('j.prefix')];
        }
        if (Compat::getPluginSetting('crossrefplugin', $cid, 'enabled') !== '1' || stripos((string) $ctx->getData('registrationAgency'), 'crossref') === false) {
            $o[] = ['e', self::t('j.plugin')];
        }
        $issn = array_filter(array_map(fn ($k) => trim((string) $ctx->getData($k)), ['onlineIssn', 'printIssn']));
        if (!$issn) {
            $o[] = ['e', self::t('j.issn')];
        }
        foreach ($issn as $x) {
            self::issn($x) || $o[] = ['e', self::t('j.issn_bad', ['x' => $x])];
        }
        if (trim((string) $ctx->getData('publisherInstitution')) === '') {
            $o[] = ['e', self::t('j.pub')];
        }
        $l = $ctx->getPrimaryLocale();
        if (trim((string) $ctx->getData('abbreviation', $l)) === '' && trim((string) $ctx->getData('acronym', $l)) === '') {
            $o[] = ['e', self::t('j.abbr')];
        }
        foreach (['depositorName' => 'supportName', 'depositorEmail' => 'supportEmail'] as $k => $k2) {
            if (trim((string) Compat::getPluginSetting('crossrefplugin', $cid, $k)) === '' && trim((string) $ctx->getData($k2)) === '') {
                $o[] = ['e', self::t('j.dep')];
                break;
            }
        }
        return $o;
    }

    /** What an article lacks: [[severity, text]], errors first. $early: it is still in production, so that a date and an issue may come later. */
    public static function article($pub, string $prefix, bool $early): array
    {
        $e = $w = [];
        $l = (string) $pub->getData('locale');
        $doi = trim((string) $pub->getDoi());
        if ($doi === '') {
            $e[] = self::t('e.doi');
        } elseif (!preg_match('~^10\.\d{4,9}/[-._;()/:<>\[\]a-zA-Z0-9]+$~', $doi)) {
            $e[] = self::t('e.doi_bad', ['x' => $doi]);
        } elseif ($prefix !== '' && !str_starts_with($doi, $prefix . '/')) {
            $e[] = self::t('e.doi_pre', ['x' => $doi]);
        }
        if (trim(strip_tags((string) $pub->getData('title', $l))) === '') {
            trim(strip_tags(implode('', array_filter((array) $pub->getData('title'), 'is_string')))) === '' ? $e[] = self::t('e.title') : $w[] = self::t('w.title');
        }
        $n = 0;
        $authors = $pub->getData('authors') ?? [];
        $authors = is_array($authors) ? $authors : iterator_to_array($authors, false);
        $aff = Compat::affiliations(array_map(fn ($a) => (int) $a->getId(), $authors));
        foreach ($authors as $a) {
            $n++;
            $name = trim((string) $a->getFullName()) ?: self::t('e.noname', ['n' => $n]);
            if (trim((string) $a->getData('givenName', $l)) === '') {
                $e[] = self::t('e.given', ['x' => $name]);
            } elseif (trim((string) $a->getData('familyName', $l)) === '') {
                $w[] = self::t('w.family', ['x' => $name]);
            }
            $orcid = trim((string) $a->getData('orcid'));
            if ($orcid !== '' && !preg_match('~^https?://orcid\.org/\d{4}-\d{4}-\d{4}-\d{3}[\dX]$~', $orcid)) {
                $e[] = self::t('e.orcid', ['x' => $name, 'y' => $orcid]);
            }
            if (Compat::is35() && empty($aff[(int) $a->getId()])) { // 3.4 sends no affiliation
                $w[] = self::t('w.aff', ['x' => $name]);
            }
        }
        if (!$n) {
            $w[] = self::t('w.authors');
        }
        if (!$early && !$pub->getData('datePublished')) {
            $e[] = self::t('e.date');
        }
        if (!$early && !$pub->getData('issueId')) {
            $e[] = self::t('e.issue');
        }
        $g = $pub->getData('galleys');
        if (!$g || !count(is_array($g) ? $g : iterator_to_array($g))) {
            $w[] = self::t('w.galley');
        }
        if (trim(strip_tags(implode('', array_filter((array) $pub->getData('abstract'), 'is_string')))) === '') {
            $w[] = self::t('w.abstract');
        }
        if (trim((string) $pub->getData('citationsRaw')) === '') {
            $w[] = self::t('w.refs');
        }
        if (trim((string) $pub->getData('pages')) === '') {
            $w[] = self::t('w.pages');
        }
        return array_merge(array_map(fn ($x) => ['e', $x], $e), array_map(fn ($x) => ['w', $x], $w));
    }

    public static function body($plugin, $request): string
    {
        $ctx = $request->getContext();
        $cid = (int) $ctx->getId();
        $h = fn ($s) => Ui::h($s);
        $all = $request->getUserVar('show') === 'all';
        $q = DB::table('submissions as s')->join('publications as p', 'p.publication_id', '=', 's.current_publication_id')->leftJoin('dois as d', 'd.doi_id', '=', 'p.doi_id')
            ->where('s.context_id', $cid)->where('s.submission_progress', '')->where(fn ($x) => $x->whereIn('s.status', [3, 5])->orWhere(fn ($y) => $y->where('s.status', 1)->where('s.stage_id', 5)));
        if (!$all) { // neither sent nor registered
            $q->where(fn ($x) => $x->whereNull('d.status')->orWhereNotIn('d.status', [2, 3]));
        }
        $n = (clone $q)->count();
        $last = max(1, (int) ceil($n / self::PAGE));
        $pg = min($last, max(1, (int) (is_string($v = $request->getUserVar('pg')) ? $v : 1)));
        $rows = $q->orderByDesc('s.submission_id')->offset(($pg - 1) * self::PAGE)->limit(self::PAGE)->get(['s.submission_id', 's.status', 'p.publication_id', 'd.status as doi']);
        $prefix = trim((string) $ctx->getData('doiPrefix'));
        $noLic = $ready = 0;
        $list = [];
        foreach ($rows as $r) {
            $pub = Repo::publication()->get((int) $r->publication_id);
            if (!$pub) {
                continue;
            }
            $noLic += (int) ((int) $r->status !== 1 && !$pub->getData('licenseUrl')); // OJS fills it in when it publishes
            if ($x = self::article($pub, $prefix, (int) $r->status === 1)) {
                $list[(int) $r->submission_id] = [$x, $r];
            } else {
                $ready++;
            }
        }
        uasort($list, fn ($a, $b) => ($a[0][0][0] <=> $b[0][0][0]) ?: count($b[0]) <=> count($a[0])); // errors first
        $err = count(array_filter($list, fn ($x) => $x[0][0][0] === 'e'));
        $j = self::journal($ctx);
        if (!ReferenceLinks::on($plugin) && Compat::getPluginSetting('crossrefreferencelinkingplugin', $cid, 'enabled') !== '1') {
            $j[] = ['w', self::t('j.refs')];
        }
        if ($noLic) {
            $j[] = ['w', self::t('j.lic', ['n' => $noLic])];
        }
        $item = fn (array $x) => '<li><span class="miniSev is-' . $x[0] . '">' . $h(self::t('sev.' . $x[0])) . '</span> <span>' . $h($x[1]) . '</span></li>';
        $url = fn (array $a) => $h($plugin->url($request, 'crossref', $a + ($all ? ['show' => 'all'] : [])));
        $o = '<div class="miniRelA"><p class="miniEd__lead">' . $h(self::t('lead')) . '</p><nav class="miniEd__tabs"><a' . ($all ? '' : ' class="on" aria-current="page"') . ' href="' . $h($plugin->url($request, 'crossref')) . '">' . $h(self::t('f.new')) . '</a><a' . ($all ? ' class="on" aria-current="page"' : '') . ' href="' . $h($plugin->url($request, 'crossref', ['show' => 'all'])) . '">' . $h(self::t('f.all')) . '</a></nav>'
            . '<h2>' . $h(self::t('j.h')) . '</h2>' . ($j ? '<ul class="miniSevs">' . implode('', array_map($item, $j)) . '</ul>' : '<p class="miniGood">' . $h(self::t('j.ok')) . '</p>');
        if (!$n) {
            return $o . '<p class="miniEd__muted">' . $h(self::t('zero')) . '</p></div>';
        }
        $o .= '<h2>' . $h(self::t('range', ['a' => ($pg - 1) * self::PAGE + 1, 'b' => min($n, $pg * self::PAGE), 'n' => $n])) . '</h2>' . Ui::sums([[$err ? 'bad' : '', $err, self::t('n.err')], ['mid', count($list) - $err, self::t('n.adv')], ['ok', $ready, self::t('n.ok')]], false);
        if (!$list) {
            $o .= '<p class="miniGood">' . $h(self::t('none')) . '</p>';
        } else {
            $t = Ui::titles(array_keys($list), Ui::ar());
            $o .= '<table class="miniEd__table miniCr"><thead><tr><th>#</th><th>' . $h(self::t('art')) . '</th><th>' . $h(self::t('lack')) . '</th></tr></thead><tbody>';
            foreach ($list as $sid => [$x, $r]) {
                $st = [1 => 'st.prod', 5 => 'st.sch'][(int) $r->status] ?? ([2 => 'st.sent', 3 => 'st.reg', 4 => 'st.bad', 5 => 'st.old'][(int) $r->doi] ?? '');
                $o .= '<tr><td>' . $sid . '</td><td><a target="_blank" rel="noopener" dir="auto" href="' . $h($request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'workflow', 'access', [$sid])) . '">' . $h($t[$sid] ?? '#' . $sid) . '</a>' . ($st ? '<small>' . $h(self::t($st)) . '</small>' : '') . '</td><td><ul class="miniSevs">' . implode('', array_map($item, $x)) . '</ul></td></tr>';
            }
            $o .= '</tbody></table>';
        }
        if ($last > 1) {
            $o .= '<p class="miniEd__bar">' . ($pg > 1 ? '<a class="pkpButton" href="' . $url(['pg' => $pg - 1]) . '">' . $h(self::t('prev')) . '</a>' : '') . ($pg < $last ? '<a class="pkpButton" href="' . $url(['pg' => $pg + 1]) . '">' . $h(self::t('next')) . '</a>' : '') . '</p>';
        }
        return $o . '</div>';
    }
}
