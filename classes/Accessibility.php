<?php

/**
 * @file plugins/generic/miniManager/classes/Accessibility.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class Accessibility
 *
 * Accessibility, with any theme:
 *  - readers get a button on every public page (larger text, contrast, spacing, underlined links, no motion, a reading guide), kept in their
 *    browser; some faults of the page are repaired as it loads (js/a11y.js);
 *  - a public statement, <journal>/minimanager/accessibility, written from the state of the journal;
 *  - managers get a check that reads the public pages of this site as a visitor does, and the published content. Nobody outside is asked.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use APP\template\TemplateManager;
use Illuminate\Support\Facades\DB;

class Accessibility
{
    public const TOOL = 'accessibility';
    public const FLAG = 'a11yOn';
    public const PAGE = 'accessibility';
    /** Seconds for reading the public pages, all together. */
    private const TIME = 70;

    private const S = [
        'menu' => ['Accessibility', 'إمكانية الوصول'],
        'title' => ['Accessibility', 'إمكانية الوصول'],
        'lead' => ['Readers get an accessibility button on every page of the journal, and some faults of the pages are repaired as they load. The check reads the public pages as a visitor does, and the published content, and says what to repair in OJS.', 'يحصل القرّاء على زر «إمكانية الوصول» في كل صفحات المجلة، وتُصلَح بعض عيوب الصفحات عند تحميلها. والفحص يقرأ الصفحات العامة كما يراها الزائر، والمحتوى المنشور، ويقول ما يجب إصلاحه في OJS.'],
        'tab.check' => ['Check', 'الفحص'], 'tab.cfg' => ['Reader button and statement', 'زر القرّاء والبيان'],
        'run' => ['Check now', 'افحص الآن'], 'wait' => ['The pages are being read. This takes up to a minute.', 'تُقرأ الصفحات الآن، وقد يستغرق ذلك دقيقة.'], 'last' => ['Last check: {d}', 'آخر فحص: {d}'], 'never' => ['Not checked yet.', 'لم يُفحص بعد.'],
        'score' => ['Score', 'الدرجة'], 'pages' => ['Pages read', 'الصفحات المقروءة'], 'issues' => ['Issues', 'المشكلات'], 'fixed_live' => ['Repaired on the page by itself', 'تُصلَح تلقائيًا في الصفحة'],
        'sev.high' => ['Serious', 'خطيرة'], 'sev.med' => ['Moderate', 'متوسطة'], 'sev.low' => ['Minor', 'بسيطة'],
        'page' => ['Page', 'الصفحة'], 'found' => ['Found', 'ما وُجد'], 'fix' => ['How to fix', 'طريقة الإصلاح'], 'auto' => ['repaired on the page', 'تُصلَح في الصفحة'],
        'c.alt' => ['{n} image(s) with no text alternative (alt)', '{n} صورة بلا نص بديل (alt)'],
        'f.alt' => ['Give each picture a description: covers in Issues, Edit, Cover image; the logo in Settings, Website, Appearance. Until then pictures get an empty text, or that of their title.', 'أعطِ كل صورة وصفًا: الأغلفة من الأعداد، تحرير، صورة الغلاف؛ والشعار من الإعدادات، الموقع، المظهر. وحتى ذلك الحين تُعطى الصورة نصًا فارغًا أو نص عنوانها.'],
        'c.link' => ['{n} link(s) with no name (icon or image only)', '{n} رابط بلا اسم (أيقونة أو صورة فقط)'],
        'f.link' => ['A screen reader needs words to say. Until the theme or the block has them, the link is named after its title or address.', 'قارئ الشاشة يحتاج كلمات يقرؤها. وإلى أن تُضاف في القالب أو الكتلة يُسمّى الرابط من عنوانه أو وجهته.'],
        'c.button' => ['{n} button(s) with no name', '{n} زر بلا اسم'],
        'f.button' => ['As with links: the button gets a name from what it does.', 'كالروابط: يُعطى الزر اسمًا مما يقوم به.'],
        'c.label' => ['{n} form field(s) with no label', '{n} حقل إدخال بلا تسمية'],
        'f.label' => ['Each field needs a label. Until then its hint or title serves as one.', 'كل حقل يحتاج تسمية. وحتى ذلك الحين يُستعمل تلميحه أو عنوانه.'],
        'c.h1' => ['No main heading (h1)', 'لا يوجد عنوان رئيس (h1)'],
        'f.h1' => ['The theme should give each page one main heading: the name of the journal on the home page, the title on an article.', 'يجب أن يعطي القالب كل صفحة عنوانًا رئيسًا واحدًا: اسم المجلة في الرئيسة، وعنوان البحث في صفحته.'],
        'c.hskip' => ['Levels of headings are skipped (h2 and then h4, for example) {n} time(s)', 'تُتخطى مستويات العناوين (h2 ثم h4 مثلًا) {n} مرة'],
        'f.hskip' => ['Use headings in their order in custom blocks and pages (Settings, Website).', 'استعمل العناوين بترتيبها في الكتل والصفحات المخصصة (الإعدادات، الموقع).'],
        'c.lang' => ['The page does not say its language', 'لغة الصفحة غير محددة'],
        'f.lang' => ['It is set on the page; look at the header of the theme.', 'تُضبط في الصفحة؛ راجع قالب رأس الصفحة.'],
        'c.title' => ['The page has no title', 'الصفحة بلا عنوان'],
        'f.title' => ['Set the name of the journal in Settings, Journal.', 'حدّد اسم المجلة في الإعدادات، المجلة.'],
        'c.skip' => ['No “skip to content” link', 'لا يوجد رابط «انتقل إلى المحتوى»'],
        'f.skip' => ['One is added on the page.', 'يُضاف في الصفحة.'],
        'c.zoom' => ['The page blocks zooming on phones', 'الصفحة تمنع التكبير على الهاتف'],
        'f.zoom' => ['Allowed again on the page. Better: take maximum-scale and user-scalable=no out of the theme.', 'يُسمح به من جديد في الصفحة. والأفضل حذف maximum-scale وuser-scalable=no من القالب.'],
        'c.contrast' => ['Header colour {c} with white text: contrast {r}:1 (needs 4.5:1)', 'لون الرأس {c} مع نص أبيض: التباين {r}:1 (المطلوب 4.5:1)'],
        'f.contrast' => ['Choose a darker colour in Settings, Website, Appearance. Readers can turn on high contrast.', 'اختر لونًا أغمق من الإعدادات، الموقع، المظهر. ويستطيع القارئ تشغيل التباين العالي.'],
        'c.covers' => ['{n} issue cover(s) with no alt text', '{n} غلاف عدد بلا نص بديل'],
        'f.covers' => ['Issues, Edit, Cover image: write what the cover shows.', 'الأعداد، تحرير، صورة الغلاف: اكتب ما يظهر في الغلاف.'],
        'c.pdf' => ['{n} of the {t} newest PDF files have no tags, so a screen reader cannot follow their structure', '{n} من أحدث {t} ملفات PDF بلا وسوم، فلا يتتبع قارئ الشاشة بنيتها'],
        'f.pdf' => ['Word makes tagged files: Save as, PDF, Options, Document structure tags. Or add a full text in HTML beside the PDF.', 'يصنع Word ملفات موسومة: حفظ باسم، PDF، خيارات، علامات بنية المستند. أو أضف النص الكامل بصيغة HTML بجانب PDF.'],
        'c.html' => ['{n} of the {t} newest articles have a PDF only, and no full text in HTML', '{n} من أحدث {t} بحوث لها PDF فقط، بلا نص كامل HTML'],
        'f.html' => ['HTML reads well on telephones and with screen readers.', 'يُقرأ HTML جيدًا على الهاتف وبقارئ الشاشة.'],
        'c.slow' => ['the site answers too slowly for the whole check', 'الموقع أبطأ من أن يكتمل الفحص'],
        'c.fail' => ['The page could not be read ({e})', 'تعذّرت قراءة الصفحة ({e})'],
        'c.away' => ['it leads to another site', 'تقود إلى موقع آخر'],
        'c.host' => ['its address is not that of config.inc.php, base_url or allowed_hosts', 'عنوانها ليس في config.inc.php ضمن base_url أو allowed_hosts'],
        'ok' => ['Nothing to fix on this page.', 'لا مشكلات في هذه الصفحة.'],
        'content' => ['Published content', 'المحتوى المنشور'],
        'p.home' => ['Home page', 'الصفحة الرئيسة'], 'p.about' => ['About the journal', 'عن المجلة'], 'p.archive' => ['Archive', 'الأرشيف'], 'p.issue' => ['Current issue', 'العدد الحالي'],
        'p.article' => ['Article', 'صفحة بحث'], 'p.search' => ['Search', 'البحث'], 'p.login' => ['Sign in', 'تسجيل الدخول'],
        'p.all' => ['Every page (header, menu and footer)', 'كل الصفحات (الرأس والقائمة والتذييل)'],
        // settings
        'cfg.toolbar' => ['Accessibility button on public pages', 'زر إمكانية الوصول في الصفحات العامة'],
        'cfg.toolbar_d' => ['Text size, contrast, spacing, underlined links, no motion and a reading guide. Each reader\'s choice is kept in their browser.', 'حجم النص، والتباين، والتباعد، وتسطير الروابط، وإيقاف الحركة، ودليل القراءة. ويُحفظ اختيار كل قارئ في متصفحه.'],
        'cfg.fixes' => ['Repair pages as they load', 'إصلاح الصفحات عند تحميلها'],
        'cfg.fixes_d' => ['“Skip to content” link, visible keyboard focus, text alternatives for images and names for icon-only links, buttons and fields, page language.', 'رابط «انتقل إلى المحتوى»، وإبراز التركيز عند التنقل بلوحة المفاتيح، ونص بديل للصور وأسماء للروابط والأزرار والحقول التي بلا نص، ولغة الصفحة.'],
        'cfg.side' => ['Button side', 'جهة الزر'], 'side.auto' => ['Opposite the reading direction', 'عكس اتجاه القراءة'], 'side.left' => ['Left', 'يسار'], 'side.right' => ['Right', 'يمين'],
        'cfg.statement' => ['Accessibility statement', 'بيان إمكانية الوصول'],
        'cfg.statement_d' => ['A public page of the journal, written from its state and the last check. Add what you like below, for example a telephone number.', 'صفحة عامة في المجلة، تُكتب من حالتها ومن آخر فحص. أضف أدناه ما تريد، كرقم هاتف.'],
        'cfg.extra_ar' => ['Extra text (Arabic)', 'نص إضافي (عربي)'], 'cfg.extra_en' => ['Extra text (English)', 'نص إضافي (إنكليزي)'], 'cfg.email' => ['Contact for accessibility problems (empty: the journal contact)', 'جهة التواصل لمشكلات الوصول (فارغ: بريد المجلة)'],
        'cfg.statement_link' => ['Link to the statement in the reader button', 'رابط البيان في زر القرّاء'],
        'save' => ['Save', 'احفظ'], 'saved' => ['Saved.', 'حُفظت الإعدادات.'], 'open_statement' => ['Open the statement', 'افتح البيان'],
        // reader button (JS)
        'ui.open' => ['Accessibility', 'إمكانية الوصول'], 'ui.title' => ['Accessibility options', 'خيارات إمكانية الوصول'], 'ui.close' => ['Close', 'إغلاق'],
        'ui.size' => ['Text size', 'حجم النص'], 'ui.smaller' => ['Smaller text', 'تصغير النص'], 'ui.bigger' => ['Larger text', 'تكبير النص'],
        'ui.contrast' => ['High contrast', 'تباين عالٍ'], 'ui.spacing' => ['Readable spacing', 'تباعد مريح للقراءة'], 'ui.links' => ['Underline links', 'تسطير الروابط'],
        'ui.motion' => ['Stop motion', 'إيقاف الحركة'], 'ui.guide' => ['Reading guide', 'دليل القراءة'], 'ui.reset' => ['Reset', 'إعادة الضبط'],
        'ui.statement' => ['Accessibility statement', 'بيان إمكانية الوصول'], 'ui.skip' => ['Skip to content', 'انتقل إلى المحتوى'],
        'ui.search' => ['Search', 'بحث'], 'ui.menu' => ['Menu', 'القائمة'], 'ui.image' => ['Image', 'صورة'], 'ui.link' => ['Link', 'رابط'], 'ui.button' => ['Button', 'زر'],
        // statement
        'st.title' => ['Accessibility statement', 'بيان إمكانية الوصول'],
        'st.intro' => ['{j} wants everyone to be able to read and submit to the journal, including people who use a screen reader, the keyboard only, magnification or other assistive tools. We aim at the Web Content Accessibility Guidelines (WCAG) 2.2, level AA.',
            'تحرص {j} على أن يتمكن الجميع من القراءة والتقديم إليها، ومنهم من يستخدم قارئ الشاشة أو لوحة المفاتيح وحدها أو التكبير أو غيرها من الأدوات المساعدة. ونسعى إلى إرشادات إمكانية الوصول لمحتوى الويب (WCAG) 2.2، المستوى AA.'],
        'st.have' => ['What the site offers', 'ما يوفّره الموقع'],
        'st.h1' => ['An accessibility button on every page: larger text, high contrast, readable spacing, underlined links, no motion and a reading guide.', 'زر إمكانية الوصول في كل صفحة: تكبير النص، والتباين العالي، والتباعد المريح، وتسطير الروابط، وإيقاف الحركة، ودليل القراءة.'],
        'st.h2' => ['A “skip to content” link and visible focus for keyboard users.', 'رابط «انتقل إلى المحتوى» وإبراز واضح للتركيز لمستخدمي لوحة المفاتيح.'],
        'st.h3' => ['Pages in {l}, each with its language and direction set.', 'صفحات باللغات: {l}، ولكل منها لغتها واتجاهها.'],
        'st.h4' => ['{n} article(s) with an HTML full text that reads well with screen readers.', '{n} بحث له نص كامل بصيغة HTML يُقرأ جيدًا بقارئ الشاشة.'],
        'st.limits' => ['Known limits', 'حدود معروفة'],
        'st.l_pdf' => ['Some PDF files are not tagged, so screen readers may read them out of order. Ask us for an accessible copy.', 'بعض ملفات PDF غير موسومة، فقد يقرؤها قارئ الشاشة بترتيب غير صحيح. اطلب منا نسخة ميسّرة.'],
        'st.l_img' => ['Some figures inside articles have no description.', 'بعض الأشكال داخل البحوث بلا وصف.'],
        'st.l_none' => ['No known limits at the last check.', 'لا حدود معروفة في آخر فحص.'],
        'st.contact' => ['Tell us', 'أخبرنا'],
        'st.contact_t' => ['If something on the site is hard to use, or you need an article in another format, write to {e}.', 'إذا صعب عليك استخدام شيء في الموقع، أو احتجت بحثًا بصيغة أخرى، فاكتب إلى {e}.'],
        'st.checked' => ['Last checked: {d}.', 'آخر فحص: {d}.'],
    ];

    public static function t(string $k, array $a = [], ?bool $ar = null): string
    {
        $s = self::S[$k][$ar ?? Ui::ar() ? 1 : 0];
        foreach ($a as $x => $v) {
            $s = str_replace('{' . $x . '}', (string) $v, $s);
        }
        return $s;
    }

    public static function on($plugin): bool
    {
        return Ui::on($plugin, self::FLAG);
    }

    public static function cfg($plugin, int $cid): array
    {
        $c = json_decode((string) $plugin->getSetting($cid, 'a11yCfg'), true);
        $c = (is_array($c) ? $c : []) + ['toolbar' => 1, 'fixes' => 1, 'side' => 'auto', 'link' => 1, 'extra_ar' => '', 'extra_en' => '', 'email' => ''];
        if (!in_array($c['side'], ['auto', 'left', 'right'], true)) {
            $c['side'] = 'auto';
        }
        return $c;
    }

    /** The last check of a journal: files_dir/miniManager/a11y/c<journal>.json */
    private static function file(int $cid): string
    {
        return ($d = Safe::filesDir()) === '' ? '' : $d . '/miniManager/a11y/c' . $cid . '.json';
    }

    public static function last(int $cid): array
    {
        $f = self::file($cid);
        $r = $f !== '' && is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        return is_array($r) ? $r : [];
    }

    private static function keep(int $cid, array $r): void
    {
        $f = self::file($cid);
        if ($f !== '' && (is_dir(dirname($f)) || @mkdir(dirname($f), 0700, true)) && @file_put_contents($f . '.new', json_encode($r, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), LOCK_EX)) {
            @rename($f . '.new', $f);
        }
    }

    public static function register($plugin, bool $bg): void
    {
        Safe::add('TemplateManager::display', function ($hook, $args) use ($plugin) {
            static $done = false;
            if (!$done && !str_starts_with((string) ($args[1] ?? ''), 'controllers/')) {
                $done = true;
                self::assets($plugin, $args[0], Application::get()->getRequest()); // for the frontend alone
            }
            return false;
        });
    }

    /** Reader button + page fixes, on public pages. */
    public static function assets($plugin, $tm, $request): void
    {
        $ctx = $request->getContext();
        if (!$ctx) {
            return;
        }
        $cfg = self::cfg($plugin, (int) $ctx->getId());
        if (empty($cfg['toolbar']) && empty($cfg['fixes'])) {
            return;
        }
        $ar = Ui::ar();
        $rtl = $ar;
        try {
            $rtl = (bool) \PKP\facades\Locale::getMetadata(\PKP\facades\Locale::getLocale())?->isRightToLeft();
        } catch (\Throwable $e) {
        }
        $ui = [];
        foreach (self::S as $k => $v) {
            if (str_starts_with($k, 'ui.')) {
                $ui[substr($k, 3)] = $v[$ar ? 1 : 0];
            }
        }
        $js = ['toolbar' => (bool) $cfg['toolbar'], 'fixes' => (bool) $cfg['fixes'], 'side' => $cfg['side'], 'rtl' => $rtl, 'lang' => substr(\PKP\facades\Locale::getLocale(), 0, 2),
            'statement' => !empty($cfg['link']) ? $request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'minimanager', self::PAGE) : '', 'ui' => $ui];
        $p = $plugin->getPluginPath();
        $base = $request->getBaseUrl() . '/' . $p;
        $tm->addStyleSheet('miniA11y', $base . '/css/a11y.css?v=' . @filemtime($p . '/css/a11y.css'), ['contexts' => 'frontend', 'priority' => TemplateManager::STYLE_SEQUENCE_LAST]);
        if (Look::on($plugin, (int) $ctx->getId())) {
            $tm->addStyleSheet('miniA11yColour', '.miniAxBtn,.miniAxP{--k0:' . str_replace(['<', '{', '}', ';'], '', Look::colour($ctx)) . '}' . Look::vars('.miniAxBtn,.miniAxP'), ['inline' => true, 'contexts' => 'frontend', 'priority' => TemplateManager::STYLE_SEQUENCE_LAST]);
        }
        $tm->addJavaScript('miniA11yCfg', 'window.MINI_A11Y=' . json_encode($js, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . ';', ['inline' => true, 'contexts' => 'frontend']);
        $tm->addJavaScript('miniA11y', $base . '/js/a11y.js?v=' . @filemtime($p . '/js/a11y.js'), ['contexts' => 'frontend']);
    }

    /* ---------------------------------------------------------------- checker */

    /** Contrast ratio of two #rrggbb colours. */
    public static function contrast(string $a, string $b): float
    {
        $lum = function (string $hex): float {
            $hex = ltrim($hex, '#');
            $c = [];
            foreach ([0, 2, 4] as $i) {
                $v = hexdec(substr($hex, $i, 2)) / 255;
                $c[] = $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
            }
            return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
        };
        $l1 = $lum($a);
        $l2 = $lum($b);
        return round((max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05), 2);
    }

    /** Public pages to read: [key, url]. */
    public static function urls($request, $ctx): array
    {
        $d = $request->getDispatcher();
        $u = fn ($page, $op = null, $path = null) => $d->url($request, Application::ROUTE_PAGE, $ctx->getPath(), $page, $op, $path);
        $out = [['home', $u('index')], ['about', $u('about')], ['archive', $u('issue', 'archive')]];
        $cur = DB::table('issues')->where('journal_id', (int) $ctx->getId())->where('published', 1)->orderByDesc('date_published')->value('issue_id');
        if ($cur) {
            $out[] = ['issue', $u('issue', 'view', [(int) $cur])];
        }
        $subs = DB::table('submissions as s')->join('publications as p', 'p.publication_id', '=', 's.current_publication_id')
            ->where('s.context_id', (int) $ctx->getId())->where('s.status', 3)->orderByDesc('p.date_published')->limit(2)->pluck('s.submission_id')->all();
        foreach ($subs as $sid) {
            $out[] = ['article', $u('article', 'view', [(int) $sid])];
        }
        $out[] = ['search', $u('search', 'search')];
        $out[] = ['login', $u('login')];
        return $out;
    }

    /** A public page as an anonymous visitor gets it (no cookies): [status, body, error]. */
    private static function fetch(string $url, int $sec): array
    {
        if (!function_exists('curl_init')) {
            return [0, '', 'curl'];
        }
        $end = microtime(true) + $sec;
        for ($i = 0; $i < 5; $i++) {
            if (!self::own($url)) { // the address of a request is written by the visitor, and a page may lead anywhere
                return [0, '', self::t($i ? 'c.away' : 'c.host')];
            }
            $left = max(1, (int) ($end - microtime(true)));
            $body = '';
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_TIMEOUT => $left, CURLOPT_CONNECTTIMEOUT => min($left, 8),
                CURLOPT_USERAGENT => 'Mini-Manager-accessibility-check', CURLOPT_HTTPHEADER => ['Accept: text/html'],
                CURLOPT_WRITEFUNCTION => function ($c, $part) use (&$body) {
                    $body .= $part;
                    return strlen($body) > 4194304 ? 0 : strlen($part);
                }]);
            curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $to = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            $err = curl_error($ch);
            curl_close($ch);
            if ($code < 300 || $code > 399 || $to === '') {
                return [$code, $err === '' ? $body : '', $err];
            }
            $url = $to;
        }
        return [0, '', 'redirect'];
    }

    /** Is it an address of this site, by config.inc.php? */
    public static function own(string $url): bool
    {
        $u = parse_url($url);
        if (!in_array($u['scheme'] ?? '', ['http', 'https'], true) || empty($u['host']) || isset($u['user'])) {
            return false;
        }
        $bare = fn (string $h) => preg_replace('/^www\./', '', strtolower($h));
        $hosts = [];
        $ports = [80, 443, (int) ($_SERVER['SERVER_PORT'] ?? 0)];
        foreach ((array) \PKP\config\Config::getData()['general'] as $k => $v) {
            if (is_string($v) && str_starts_with((string) $k, 'base_url') && ($b = parse_url($v)) && !empty($b['host'])) {
                $hosts[] = $bare($b['host']);
                $ports[] = (int) ($b['port'] ?? 0);
            }
        }
        foreach ((array) json_decode((string) \PKP\config\Config::getVar('general', 'allowed_hosts'), true) as $x) {
            $hosts[] = $bare((string) $x);
        }
        return in_array($bare($u['host']), $hosts, true) && in_array($u['port'] ?? 80, $ports, true);
    }

    /** Problems in one page's HTML. Each: [key, sev, n, examples, autoFixed]. */
    public static function checkHtml(string $html, string $lang): array
    {
        $d = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $d->loadHTML('<?xml encoding="utf-8"?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $x = new \DOMXPath($d);
        $out = [];
        $ex = fn ($el) => mb_substr(trim(preg_replace('/\s+/', ' ', $d->saveHTML($el))), 0, 160);
        // images
        $bad = [];
        foreach ($x->query('//img[not(@alt)]') as $img) {
            $bad[] = $ex($img);
        }
        if ($bad) {
            $out[] = ['alt', 'high', count($bad), array_slice($bad, 0, 25), true];
        }
        // links without a name
        $name = function (\DOMElement $el) use ($x): string {
            $t = trim($el->textContent . ' ' . $el->getAttribute('aria-label') . ' ' . $el->getAttribute('title'));
            if ($t === '' && ($id = $el->getAttribute('aria-labelledby'))) {
                $t = 'x';
            }
            foreach ($x->query('.//img[@alt!=""]', $el) as $i) {
                $t .= 'x';
            }
            return $t;
        };
        $bad = [];
        foreach ($x->query('//a[@href]') as $a) {
            if ($name($a) === '' && $a->getAttribute('aria-hidden') !== 'true') {
                $bad[] = $ex($a);
            }
        }
        if ($bad) {
            $out[] = ['link', 'high', count($bad), array_slice($bad, 0, 25), true];
        }
        $bad = [];
        foreach ($x->query('//button') as $b) {
            if ($name($b) === '') {
                $bad[] = $ex($b);
            }
        }
        if ($bad) {
            $out[] = ['button', 'high', count($bad), array_slice($bad, 0, 25), true];
        }
        // fields without a label
        $bad = [];
        foreach ($x->query('//input[not(@type="hidden") and not(@type="submit") and not(@type="button") and not(@type="image")] | //select | //textarea') as $f) {
            $id = $f->getAttribute('id');
            $ok = trim($f->getAttribute('aria-label') . $f->getAttribute('title') . $f->getAttribute('aria-labelledby')) !== ''
                || ($id !== '' && $x->query('//label[@for="' . $id . '"]')->length)
                || $x->query('ancestor::label', $f)->length;
            if (!$ok) {
                $bad[] = $ex($f);
            }
        }
        if ($bad) {
            $out[] = ['label', 'high', count($bad), array_slice($bad, 0, 25), true];
        }
        // headings
        $hs = [];
        foreach ($x->query('//h1|//h2|//h3|//h4|//h5|//h6') as $hh) {
            $hs[] = (int) substr($hh->nodeName, 1);
        }
        if (!in_array(1, $hs, true)) {
            $out[] = ['h1', 'med', 1, [], false];
        }
        $skip = 0;
        for ($i = 1; $i < count($hs); $i++) {
            if ($hs[$i] > $hs[$i - 1] + 1) {
                $skip++;
            }
        }
        if ($skip) {
            $out[] = ['hskip', 'low', $skip, [], false];
        }
        // language, title, zoom, skip link
        $html0 = $x->query('//html')->item(0);
        $hl = $html0 ? strtolower(substr((string) $html0->getAttribute('lang'), 0, 2)) : '';
        if ($hl === '' || ($lang !== '' && $hl !== $lang)) {
            $out[] = ['lang', 'med', 1, [$hl ?: '—'], true];
        }
        $t = $x->query('//title')->item(0);
        if (!$t || trim($t->textContent) === '') {
            $out[] = ['title', 'med', 1, [], false];
        }
        foreach ($x->query('//meta[@name="viewport"]') as $m) {
            if (preg_match('/user-scalable\s*=\s*(no|0)|maximum-scale\s*=\s*1(\.0)?\b/i', $m->getAttribute('content'))) {
                $out[] = ['zoom', 'high', 1, [$m->getAttribute('content')], true];
            }
        }
        $skipLink = false;
        foreach ($x->query('//a[starts-with(@href,"#")]') as $a) {
            if (preg_match('/skip|main|content|محتوى|تخطّ|تخط/iu', $a->textContent . $a->getAttribute('class'))) {
                $skipLink = true;
                break;
            }
        }
        if (!$skipLink) {
            $out[] = ['skip', 'low', 1, [], true];
        }
        return $out;
    }

    /** Content checks from the database and files. */
    public static function checkContent($ctx): array
    {
        $cid = (int) $ctx->getId();
        $out = [];
        // issue covers with no alt text
        $set = fn (string $k) => DB::table('issue_settings as x')->join('issues as i', 'i.issue_id', '=', 'x.issue_id')->where('i.journal_id', $cid)->where('i.published', 1)->where('x.setting_name', $k)->where('x.setting_value', '<>', '')->distinct()->pluck('x.issue_id')->all();
        if ($n = count(array_diff($set('coverImage'), $set('coverImageAltText')))) {
            $out[] = ['covers', 'med', $n, [], false];
        }
        // PDF galleys: tagged or not (latest 20)
        $fdir = Safe::filesDir();
        $rows = DB::table('publication_galleys as g')->join('publications as p', 'p.publication_id', '=', 'g.publication_id')->join('submissions as s', 's.submission_id', '=', 'p.submission_id')
            ->join('submission_files as sf', 'sf.submission_file_id', '=', 'g.submission_file_id')->join('files as f', 'f.file_id', '=', 'sf.file_id')
            ->where('s.context_id', $cid)->where('s.status', 3)->whereColumn('p.publication_id', 's.current_publication_id')->where('f.mimetype', 'application/pdf')->orderByDesc('p.date_published')->limit(20)->get(['f.path']);
        $tot = 0;
        $untagged = 0;
        foreach ($rows as $r) {
            $p = $fdir . '/' . $r->path;
            if (!is_file($p) || filesize($p) > 15 * 1048576) {
                continue;
            }
            $tot++;
            $untagged += self::tagged((string) @file_get_contents($p)) ? 0 : 1;
        }
        if ($untagged) {
            $out[] = ['pdf', 'med', $untagged, [], false, $tot];
        }
        // recent articles with no HTML galley
        $pubs = DB::table('publications as p')->join('submissions as s', 's.submission_id', '=', 'p.submission_id')->where('s.context_id', $cid)->where('s.status', 3)->whereColumn('p.publication_id', 's.current_publication_id')
            ->orderByDesc('p.date_published')->limit(20)->pluck('p.publication_id')->all();
        $noHtml = 0;
        foreach ($pubs as $pid) {
            $has = DB::table('publication_galleys as g')->join('submission_files as sf', 'sf.submission_file_id', '=', 'g.submission_file_id')->join('files as f', 'f.file_id', '=', 'sf.file_id')
                ->where('g.publication_id', $pid)->whereIn('f.mimetype', ['text/html', 'text/xml', 'application/xml'])->exists();
            $noHtml += $has ? 0 : 1;
        }
        if ($pubs && $noHtml) {
            $out[] = ['html', 'low', $noHtml, [], false, count($pubs)];
        }
        // theme colour contrast with white text
        $col = '';
        foreach (['defaultthemeplugin' => 'baseColour', 'professionalathemeplugin' => 'primaryColor'] as $pl => $k) {
            if (strtolower((string) $ctx->getData('themePluginPath')) . 'themeplugin' !== $pl) {
                continue; // not the theme in use
            }
            $v = (string) Compat::whereCtx(DB::table('plugin_settings')->where('plugin_name', $pl), $cid)->where('setting_name', $k)->value('setting_value');
            if (preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
                $col = $v;
                break;
            }
        }
        if ($col !== '' && self::contrast($col, '#ffffff') < 4.5) {
            $out[] = ['contrast', 'med', 1, [$col, self::contrast($col, '#ffffff')], false];
        }
        return $out;
    }

    /** Has the PDF a tree of its structure? Newer files keep that word in packed parts. */
    public static function tagged(string $s): bool
    {
        if (str_contains($s, '/StructTreeRoot')) {
            return true;
        }
        for ($at = 0; ($at = strpos($s, '/ObjStm', $at)) !== false; $at += 7) {
            $a = strpos($s, 'stream', $at);
            $b = $a === false ? false : strpos($s, 'endstream', $a);
            if ($b === false) {
                break;
            }
            $x = @gzuncompress(ltrim(substr($s, $a + 6, $b - $a - 6), "\r\n"), 8388608);
            if (is_string($x) && str_contains($x, '/StructTreeRoot')) {
                return true;
            }
        }
        return false;
    }

    /** Run the whole check; saved for the page and the statement. */
    public static function run($plugin, $request, $ctx): array
    {
        $end = microtime(true) + Safe::budget(self::TIME);
        $live0 = !empty(self::cfg($plugin, (int) $ctx->getId())['fixes']);
        $pages = [];
        foreach (self::urls($request, $ctx) as [$key, $url]) {
            $left = (int) floor($end - microtime(true));
            [$code, $body, $err] = $left < 2 ? [0, '', self::t('c.slow')] : self::fetch($url, min(15, $left));
            if ($code !== 200 || $body === '') {
                $pages[] = ['key' => $key, 'url' => $url, 'fail' => $err ?: 'HTTP ' . $code, 'items' => []];
                continue;
            }
            $pages[] = ['key' => $key, 'url' => $url, 'items' => array_map(fn ($it) => array_replace($it, [4 => $it[4] && $live0]), self::checkHtml($body, ''))];
        }
        $pages = self::common($pages);
        $content = self::checkContent($ctx);
        // score: 100 minus weighted problems not fixed on the page (serious 6, moderate 3, minor 1 per kind and page)
        $w = ['high' => 6, 'med' => 3, 'low' => 1];
        $pen = 0;
        $cnt = ['high' => 0, 'med' => 0, 'low' => 0];
        $live = 0;
        foreach ($pages as $p) {
            foreach ($p['items'] as $it) {
                $cnt[$it[1]]++;
                if ($it[4]) {
                    $live++;
                    $pen += 1;
                } else {
                    $pen += $w[$it[1]];
                }
            }
        }
        foreach ($content as $it) {
            $cnt[$it[1]]++;
            $pen += $w[$it[1]];
        }
        $r = ['at' => date('Y-m-d H:i'), 'pages' => $pages, 'content' => $content, 'count' => $cnt, 'live' => $live, 'score' => max(0, 100 - $pen)];
        self::keep((int) $ctx->getId(), $r);
        return $r;
    }

    /** Problems that every page shares (header, menu, footer) are listed once, under "Every page". */
    public static function common(array $pages): array
    {
        $ok = array_values(array_filter($pages, fn ($p) => empty($p['fail'])));
        if (count($ok) < 2) {
            return $pages;
        }
        $common = [];
        foreach ($ok[0]['items'] as $it) {
            if (!$it[3]) {
                continue;
            }
            $set = $it[3];
            foreach ($ok as $p) {
                $ex = [];
                foreach ($p['items'] as $o) {
                    if ($o[0] === $it[0]) {
                        $ex = $o[3];
                    }
                }
                $set = array_values(array_intersect($set, $ex));
                if (!$set) {
                    continue 2;
                }
            }
            $c = $it;
            $c[2] = count($set);
            $c[3] = $set;
            $common[$it[0]] = $c;
        }
        if (!$common) {
            return $pages;
        }
        foreach ($pages as &$p) {
            if (!empty($p['fail'])) {
                continue;
            }
            $keep = [];
            foreach ($p['items'] as $it) {
                if (isset($common[$it[0]])) {
                    $it[3] = array_values(array_diff($it[3], $common[$it[0]][3]));
                    $it[2] -= $common[$it[0]][2];
                    if ($it[2] <= 0) {
                        continue;
                    }
                }
                $keep[] = $it;
            }
            $p['items'] = $keep;
        }
        unset($p);
        array_unshift($pages, ['key' => 'all', 'url' => '', 'items' => array_values($common)]);
        return $pages;
    }

    public static function htmlCount(int $cid): int
    {
        return (int) DB::table('publication_galleys as g')->join('publications as p', 'p.publication_id', '=', 'g.publication_id')->join('submissions as s', 's.submission_id', '=', 'p.submission_id')
            ->join('submission_files as sf', 'sf.submission_file_id', '=', 'g.submission_file_id')->join('files as f', 'f.file_id', '=', 'sf.file_id')
            ->where('s.context_id', $cid)->where('s.status', 3)->whereColumn('p.publication_id', 's.current_publication_id')->where('f.mimetype', 'text/html')->distinct()->count('p.publication_id');
    }

    /** The languages of the site, by their names. */
    private static function languages($ctx, bool $ar): string
    {
        $o = [];
        foreach ((array) $ctx->getData('supportedLocales') as $l) {
            $o[] = class_exists('Locale') ? \Locale::getDisplayLanguage(str_replace('@', '_', (string) $l), $ar ? 'ar' : 'en') : (string) $l;
        }
        return implode($ar ? '، ' : ', ', array_unique($o));
    }

    /** The public statement (HTML body). */
    public static function statement($plugin, $request, $ctx, bool $ar): string
    {
        $cid = (int) $ctx->getId();
        $cfg = self::cfg($plugin, $cid);
        $T = fn ($k, $a = []) => self::t($k, $a, $ar);
        $h = fn ($s) => Ui::h($s);
        $last = self::last($cid);
        $j = (string) $ctx->getLocalizedData('name');
        $email = trim((string) $cfg['email']) ?: (string) $ctx->getData('contactEmail');
        $o = '<div class="miniAxSt"><p>' . $h($T('st.intro', ['j' => $j])) . '</p><h2>' . $h($T('st.have')) . '</h2><ul>';
        if (!empty($cfg['toolbar'])) {
            $o .= '<li>' . $h($T('st.h1')) . '</li>';
        }
        if (!empty($cfg['fixes'])) {
            $o .= '<li>' . $h($T('st.h2')) . '</li>';
        }
        $o .= '<li>' . $h($T('st.h3', ['l' => self::languages($ctx, $ar)])) . '</li>';
        if ($n = self::htmlCount($cid)) {
            $o .= '<li>' . $h($T('st.h4', ['n' => $n])) . '</li>';
        }
        $o .= '</ul>';
        $limits = '';
        $lim = 0;
        foreach ((array) ($last['content'] ?? []) as $it) {
            if ($it[0] === 'pdf') {
                $limits .= '<li>' . $h($T('st.l_pdf')) . '</li>';
                $lim++;
            }
        }
        $altLeft = false;
        foreach ((array) ($last['pages'] ?? []) as $p) {
            foreach ($p['items'] as $it) {
                if ($it[0] === 'alt' && $p['key'] === 'article') {
                    $altLeft = true;
                }
            }
        }
        if ($altLeft) {
            $limits .= '<li>' . $h($T('st.l_img')) . '</li>';
            $lim++;
        }
        if (!$lim && !empty($last['at']) && empty($last['count']['high']) && empty($last['count']['med'])
            && !empty($last['pages']) && !array_filter($last['pages'], fn ($p) => !empty($p['fail']))) { // every page was read
            $limits .= '<li>' . $h($T('st.l_none')) . '</li>';
        }
        $o .= $limits !== '' ? '<h2>' . $h($T('st.limits')) . '</h2><ul>' . $limits . '</ul>' : '';
        $extra = trim((string) ($ar ? $cfg['extra_ar'] : $cfg['extra_en'])) ?: trim((string) ($ar ? $cfg['extra_en'] : $cfg['extra_ar']));
        if ($extra !== '') {
            $o .= '<div class="miniAxSt__extra" dir="auto">' . nl2br($h($extra)) . '</div>';
        }
        $o .= '<h2>' . $h($T('st.contact')) . '</h2><p>' . str_replace('{e}', $email !== '' ? '<a href="mailto:' . $h($email) . '" dir="ltr">' . $h($email) . '</a>' : '—', $h($T('st.contact_t'))) . '</p>';
        if (!empty($last['at'])) {
            $o .= '<p class="miniAxSt__date">' . $h($T('st.checked', ['d' => substr((string) $last['at'], 0, 10)])) . '</p>';
        }
        return $o . '</div>';
    }
}
