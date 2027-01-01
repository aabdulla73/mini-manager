<?php

/**
 * @file plugins/generic/miniManager/classes/PdfReader.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class PdfReader
 *
 * The PDF reader: a card in the article page («Read here», «Download») that opens the PDF in the page itself, with every theme.
 *
 * On a computer the paper shows itself when the reader of the page comes near it, unless the journal prefers the button (setting rdAuto); on a telephone,
 * with «save data», and for a large file the button stays. Until then nothing of the PDF and nothing of pdf.js is asked for.
 *
 * A paper that showed itself is not a download yet. It is fetched with ?miniReader=look, which OJS checks as any download but does not count, and
 * ?miniReader=count counts it once when it is really used. Opened by the button it counts at once, as the viewer of OJS counts it.
 *
 * Without JavaScript the two buttons are plain links to the viewer of OJS and to the file. The theme's own button of the same PDF is hidden by
 * js/reader.js, and only after the card is really seen on the page; the buttons of the other files stay. The tags for Google Scholar are not touched.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use APP\facades\Repo;
use Illuminate\Support\Facades\DB;
use PKP\facades\Locale;

class PdfReader
{
    public const TOOL = 'pdf_reader';
    public const FLAG = 'rdOn';
    /** '0': the paper waits for the button. */
    public const AUTO = 'rdAuto';
    /** A larger file waits for the button. */
    private const LARGE = 20971520;

    private const S = [
        'read' => ['Read the full paper', 'اقرأ البحث كاملًا هنا'], 'here' => ['Read here', 'قراءة هنا'], 'dl' => ['Download PDF', 'تنزيل PDF'], 'dls' => ['Download', 'تنزيل'],
        'fs' => ['Full screen', 'ملء الشاشة'], 'back' => ['Back to the page', 'العودة إلى الصفحة'], 'of' => ['of', 'من'], 'full' => ['Full text', 'النص الكامل'], 'close' => ['Close', 'إغلاق'],
        'page' => ['Page number', 'رقم الصفحة'], 'prev' => ['Previous page', 'الصفحة السابقة'], 'next' => ['Next page', 'الصفحة التالية'], 'in' => ['Zoom in', 'تكبير'], 'out' => ['Zoom out', 'تصغير'],
        'find' => ['Search in the paper', 'ابحث في البحث'], 'fprev' => ['Previous result', 'النتيجة السابقة'], 'fnext' => ['Next result', 'النتيجة التالية'], 'none' => ['Not found', 'لا نتيجة'], 'thumbs' => ['Pages', 'الصفحات'],
        'load' => ['Opening the file…', 'يُفتح الملف…'], 'scan' => ['The pages are images, so their text cannot be searched.', 'صفحات الملف صور، فلا يمكن البحث في نصها.'],
        'err' => ['The file could not be opened here.', 'تعذّر فتح الملف هنا.'], 'open' => ['Open it in its own page', 'افتحه في صفحة مستقلة'],
    ];

    /** The page for managers. */
    private const P = [
        'title' => ['PDF reader in the article page', 'قارئ PDF في صفحة البحث'],
        'lead' => ['Every published article with a PDF can be read in its own page, with search, zoom, small pages and full screen.',
            'كل بحث منشور له ملف PDF يُقرأ في صفحته نفسها، مع بحث وتكبير وصفحات مصغّرة وملء للشاشة.'],
        'auto' => ['Show the paper by itself, without pressing “Read here”', 'أظهر البحث مباشرة دون ضغط «قراءة هنا»'],
        'auto_d' => ['It is loaded when the reader of the page comes near it. On telephones, and for files larger than 20 MB, the button stays.', 'يُحمَّل الملف حين يقترب القارئ من مكانه في الصفحة. ويبقى الزر على الهاتف، وللملفات الأكبر من 20 ميغابايت.'],
        'save' => ['Save', 'احفظ'], 'saved' => ['Saved.', 'حُفظت الإعدادات.'],
        'here' => ['can be read in the page', 'يُقرأ في صفحة البحث'], 'away' => ['PDF on another site', 'ملف PDF في موقع آخر'], 'none' => ['no PDF', 'بلا ملف PDF'],
        'try' => ['Open the newest one', 'افتح أحدث بحث'],
        'away_p' => ['A PDF that is kept on another site cannot be opened here. Its button stays as it was.', 'ملف PDF المحفوظ في موقع آخر لا يمكن فتحه هنا، ويبقى زره كما كان.'],
        'list' => ['Published articles without a PDF', 'بحوث منشورة بلا ملف PDF'], 'first' => ['the newest {n}', 'أحدث {n}'],
        'keep' => ['Leave “PDF.JS PDF Viewer” on if you use it. It opens a PDF in a page of its own, and readers without JavaScript are led there.', 'أبقِ إضافة «PDF.JS PDF Viewer» تعمل إن كنت تستعملها. فهي تفتح الملف في صفحة مستقلة، وإليها يصل القارئ إن كان متصفحه بلا JavaScript.'],
        'count' => ['A paper that shows itself counts as one download in the statistics of OJS only when its reader stays on another page of it for five seconds or uses a button. Opened with “Read here” it counts at once, as in the viewer of OJS.', 'البحث الذي يظهر مباشرة يُحسب تنزيلًا واحدًا في إحصاءات OJS فقط حين يبقى القارئ خمس ثوانٍ في صفحة أخرى منه أو يستعمل أحد الأزرار. وعند فتحه بزر «قراءة هنا» يُحسب فورًا، كما في عارض OJS.'],
        'zero' => ['No article is published yet.', 'لا بحوث منشورة بعد.'],
    ];

    public static function on($plugin): bool
    {
        return Ui::on($plugin, self::FLAG);
    }

    public static function auto($plugin, int $cid): bool
    {
        return (string) $plugin->getSetting($cid, self::AUTO) !== '0';
    }

    public static function register($plugin, bool $bg): void
    {
        Safe::add('Templates::Article::Main', function ($hook, $args) use ($plugin) {
            $args[2] .= self::card($plugin, $args[1]);
            return false;
        });
        // OJS has checked by now that this visitor may read the file
        Safe::add('ArticleHandler::download', function ($hook, $args) {
            $how = Application::get()->getRequest()->getUserVar('miniReader');
            if (!in_array($how, ['look', 'count'], true) || !$args[1] || !$args[1]->isPdfGalley() || (int) $args[2] !== (int) $args[1]->getData('submissionFileId')) {
                return false;
            }
            $how === 'look' ? self::look((int) $args[2]) : self::count($args[0], $args[1], (int) $args[2]);
            return true;
        }, \PKP\plugins\Hook::SEQUENCE_LAST); // after what other plugins may forbid
    }

    /** The file as a download gives it, without the count. */
    private static function look(int $fileId): void
    {
        $files = Compat::is35() ? app()->get('file') : \APP\core\Services::get('file');
        $f = Repo::submissionFile()->get($fileId);
        header('X-Robots-Tag: noindex');
        $files->download($f->getData('fileId'), $files->formatFilename($f->getData('path'), $f->getLocalizedData('name')), true); // ends here
    }

    /** One download in the statistics, as ArticleHandler::download() writes it. */
    private static function count($article, $galley, int $fileId): void
    {
        $request = Application::get()->getRequest();
        $f = Repo::submissionFile()->get($fileId);
        $genre = \PKP\db\DAORegistry::getDAO('GenreDAO')->getById($f->getData('genreId'));
        $main = $genre && $genre->getCategory() == \PKP\submission\Genre::GENRE_CATEGORY_DOCUMENT && !$genre->getSupplementary() && !$genre->getDependent();
        event(new \APP\observers\events\UsageEvent($main ? Application::ASSOC_TYPE_SUBMISSION_FILE : Application::ASSOC_TYPE_SUBMISSION_FILE_COUNTER_OTHER, $request->getContext(), $article, $galley, $f,
            ($i = (int) Repo::publication()->get((int) $galley->getData('publicationId'))?->getData('issueId')) ? Repo::issue()->get($i) : null));
        header('Cache-Control: no-store');
        http_response_code(204);
        exit;
    }

    /** The PDF that the card opens: the one in the language of the page, else the first. Files on other sites cannot be read here. */
    private static function pick(iterable $galleys)
    {
        $first = null;
        foreach ($galleys as $g) {
            if ($g->getData('urlRemote') || !$g->isPdfGalley()) {
                continue;
            }
            if ((string) $g->getData('locale') === (string) Locale::getLocale()) {
                return $g;
            }
            $first ??= $g;
        }
        return $first;
    }

    /** «PDF · English · 795 KB» */
    private static function about($g, bool $ar, int $size): string
    {
        $o = ['PDF'];
        $l = (string) $g->getData('locale');
        if ($l !== '' && class_exists('Locale')) {
            $n = (string) \Locale::getDisplayLanguage(str_replace('@', '_', $l), $ar ? 'ar' : 'en');
            if ($n !== '' && $n !== $l) {
                $o[] = $n;
            }
        }
        if ($size) {
            $o[] = "\u{2066}" . ($size >= 1048576 ? number_format($size / 1048576, 1) . ' MB' : max(1, (int) round($size / 1024)) . ' KB') . "\u{2069}";
        }
        return implode(' · ', $o);
    }

    private static function size($g): int
    {
        return (int) Safe::run('reader: size', function () use ($g) {
            $f = $g->getFile();
            $f = $f ? Safe::filesDir() . '/' . $f->getData('path') : '';
            return is_file($f) ? (int) filesize($f) : 0;
        });
    }

    private static function card($plugin, $smarty): string
    {
        $request = Application::get()->getRequest();
        $ctx = $request->getContext();
        $art = $smarty->getTemplateVars('article');
        $pub = $smarty->getTemplateVars('publication');
        // the same rule as galley_link.tpl of OJS: a PDF that asks for a subscription keeps its own button, which says so
        if (!$ctx || !$art || !$pub || !$smarty->getTemplateVars('hasAccess')) {
            return '';
        }
        $g = self::pick($smarty->getTemplateVars('primaryGalleys') ?: []);
        if (!$g) {
            return '';
        }
        $gid = (string) $g->getBestGalleyId();
        $path = (int) $pub->getId() === (int) $art->getData('currentPublicationId') ? [$art->getBestId(), $gid] : [$art->getBestId(), 'version', $pub->getId(), $gid];
        $url = fn (string $op) => $request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'article', $op, $path);
        $h = fn ($s) => Ui::h($s);
        $ar = Ui::ar();
        $T = fn ($k) => $h(self::S[$k][$ar ? 1 : 0]);
        $p = $plugin->getPluginPath();
        $base = $request->getBaseUrl() . '/' . $p;
        $v = '?v=' . @filemtime($p . '/js/pdfjs/pdf.min.js');
        $size = self::size($g);
        // a journal that asks for signing in gives no file before it
        $data = json_encode(['auto' => self::auto($plugin, (int) $ctx->getId()) && $size <= self::LARGE && (!$ctx->getData('restrictArticleAccess') || $request->getUser()), 'pdf' => $url('download'), 'view' => $url('view'), 'lib' => $base . '/js/pdfjs/pdf.min.js' . $v, 'worker' => $base . '/js/pdfjs/pdf.worker.min.js' . $v, 'wasm' => $base . '/js/pdfjs/wasm/',
            'title' => strip_tags((string) $pub->getLocalizedTitle()), 'art' => array_values(array_unique(array_map('strval', array_filter([$art->getBestId(), $art->getId(), $pub->getData('urlPath')])))), 'gal' => [$gid, (string) $g->getId()],
            't' => array_map(fn ($x) => $x[$ar ? 1 : 0], self::S)], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
        $smarty->assign('ojsmReader', true); // the themes of the full manager: their own reader stays away
        $u = fn ($f) => $h($base . '/' . $f . '?v=' . @filemtime($p . '/' . $f));
        return '<link rel="stylesheet" href="' . $u('css/reader.css') . '"><script src="' . $u('js/reader.js') . '" defer></script>'
            . '<section class="miniPdf miniPal" dir="' . ($ar ? 'rtl' : 'ltr') . '" aria-label="' . $T('full') . '"><div class="miniPdf__card"><span class="miniPdf__ico" aria-hidden="true">' . self::svg('book', 28) . '</span><div class="miniPdf__t"><strong>'
            . $T('read') . '</strong><span>' . $h(self::about($g, $ar, $size)) . '</span></div><div class="miniPdf__b"><a class="miniPdf__btn miniPdf__btn--1" data-read href="' . $h($url('view')) . '">' . self::svg('book', 18) . $T('here') . '</a><a class="miniPdf__btn" href="' . $h($url('download')) . '">'
            . self::svg('dl', 18) . $T('dl') . '</a></div></div><script type="application/json" class="miniPdf__data">' . $data . '</script></section>';
    }

    private const SVG = [
        'book' => '<path d="M12 6.5C10 5 7 4.5 3.5 4.5v13.5c3.5 0 6.5.5 8.5 2 2-1.5 5-2 8.5-2V4.5C17 4.5 14 5 12 6.5zM12 6.5V20"/>', 'dl' => '<path d="M12 4v11M7.5 11 12 15.5 16.5 11M5 20h14"/>',
    ];

    private static function svg(string $k, int $s): string
    {
        return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . self::SVG[$k] . '</svg>';
    }

    // ---------------------------------------------------------------- the page for managers

    public static function title(): string
    {
        return self::P['title'][Ui::ar() ? 1 : 0];
    }

    public static function body($plugin, $request, int $cid): string
    {
        $saved = false;
        if ($request->isPost() && (string) $request->getUserVar('act') === 'save') {
            if (!hash_equals((string) Compat::csrfToken($request), (string) $request->getUserVar('csrfToken'))) {
                http_response_code(403);
                exit('csrf');
            }
            $plugin->updateSetting($cid, self::AUTO, $request->getUserVar('auto') ? '1' : '0', 'string');
            $saved = true;
        }
        $ar = Ui::ar();
        $T = fn ($k, $n = '') => Ui::h(str_replace('{n}', (string) $n, self::P[$k][$ar ? 1 : 0]));
        $all = DB::table('submissions')->where('context_id', $cid)->where('status', 3)->orderByDesc('submission_id')->pluck('current_publication_id', 'submission_id')->all();
        $has = [];
        foreach (array_chunk(array_values(array_filter($all)), 1000) as $l) {
            $rows = DB::table('publication_galleys as g')->leftJoin('submission_files as sf', 'sf.submission_file_id', '=', 'g.submission_file_id')->leftJoin('files as f', 'f.file_id', '=', 'sf.file_id')
                ->whereIn('g.publication_id', $l)->get(['g.publication_id', 'g.remote_url', 'f.mimetype', 'g.label']);
            foreach ($rows as $r) {
                $x = (string) $r->remote_url !== '' ? (stripos($r->label . ' ' . $r->remote_url, 'pdf') !== false ? 1 : 0) : ($r->mimetype === 'application/pdf' ? 2 : 0);
                $has[$r->publication_id] = max($has[$r->publication_id] ?? 0, $x);
            }
        }
        $n = [0, 0, 0];
        $new = 0;
        $without = [];
        foreach ($all as $sid => $pid) {
            $x = $has[$pid] ?? 0;
            $n[$x]++;
            $x === 2 && $new = $new ?: $sid;
            $x === 0 && count($without) < 30 && $without[] = $sid;
        }
        $url = fn ($sid) => Ui::h($request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'article', 'view', [$sid]));
        $o = '<div class="miniRelA"><p class="miniEd__lead">' . $T('lead') . '</p><form method="post" class="miniAx__cfg" action="' . Ui::h($plugin->url($request, 'reader')) . '"><input type="hidden" name="csrfToken" value="' . Ui::h(Compat::csrfToken($request)) . '">'
            . '<label class="miniAx__chk"><input type="checkbox" name="auto" value="1"' . (self::auto($plugin, $cid) ? ' checked' : '') . '> <b>' . $T('auto') . '</b></label><p class="miniEd__muted">' . $T('auto_d') . '</p>' . Ui::save($T('save'), $saved ? $T('saved') : '') . '</form>';
        if (!$all) {
            return $o . '<p class="miniEd__muted">' . $T('zero') . '</p></div>';
        }
        $o .= Ui::sums([['ok', $n[2], $T('here')], ['mid', $n[1], $T('away')], [$n[0] ? 'bad' : '', $n[0], $T('none')]])
            . ($new ? '<p><a class="pkpButton" target="_blank" rel="noopener" href="' . $url($new) . '">' . $T('try') . '</a></p>' : '')
            . '<p class="miniEd__muted">' . $T('count') . '</p><p class="miniEd__muted">' . $T('keep') . '</p>' . ($n[1] ? '<p class="miniEd__muted">' . $T('away_p') . '</p>' : '');
        if ($without) {
            $t = Ui::titles($without, $ar);
            $o .= '<h2>' . $T('list') . ($n[0] > count($without) ? ' (' . $T('first', count($without)) . ')' : '') . '</h2><ul class="miniList">';
            foreach ($without as $sid) {
                $o .= '<li><a target="_blank" rel="noopener" dir="auto" href="' . $url($sid) . '">' . Ui::h($t[$sid] ?? '#' . $sid) . '</a></li>';
            }
            $o .= '</ul>';
        }
        return $o . '</div>';
    }
}
