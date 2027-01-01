<?php

/**
 * @file plugins/generic/miniManager/classes/TransparencyCard.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class TransparencyCard
 *
 * Transparency card, a replacement for PKP's Publication Facts Label.
 *
 * On the article page: how the article went through the journal (received, revisions, accepted, published, reviewers, rounds, review
 * type), the authors' declarations (competing interests, funding, data, CRediT) and the journal's own figures (acceptance rate,
 * median days to publication), the indexes and the licence. Everything comes from this journal's records; nothing is sent anywhere.
 *
 * When it applies, per article, in this order: 1. the editor's choice for that article; 2. the sections included (peer-reviewed
 * sections by default); 3. the date the journal started running peer review in OJS; 4. archive articles added later (no completed
 * review, or a submission date that does not precede the publication date). An article excluded by 3 or 4 gets a short note, or
 * nothing, or only its dates and declarations.
 *
 * Settings (per journal): tcCfg (JSON) and tcOverride (JSON {submissionId: show|hide}).
 * Journal figures are kept 12 hours in files_dir/miniManager/transp/c<context>.json.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use APP\facades\Repo;
use Illuminate\Support\Facades\DB;
use PKP\core\Core;
use PKP\security\Role;
use PKP\security\Validation;

class TransparencyCard
{
    public const STYLES = ['card', 'strip', 'time'];
    private const ACCEPT = [2, 17];
    public const ITEMS = ['dates', 'review', 'speed', 'rate', 'decl', 'index', 'licence'];
    public const LEGACY = ['note', 'dates', 'none'];

    /** Indexes offered with a ready link (built from the journal's ISSN where the index allows it). */
    public const PRESETS = [
        'doaj' => ['DOAJ', 'https://doaj.org/toc/{issn}'],
        'scholar' => ['Google Scholar', 'https://scholar.google.com/scholar?q={issn}'],
        'crossref' => ['Crossref', 'https://search.crossref.org/?q={issn}&from_ui=yes'],
        'arcif' => ['ARCIF (أرسيف)', ''],
        'iasj' => ['IASJ', ''],
        'almanhal' => ['Al Manhal (المنهل)', ''],
        'mandumah' => ['Dar Almandumah (دار المنظومة)', ''],
        'scopus' => ['Scopus', ''],
        'wos' => ['Web of Science', ''],
        'latindex' => ['Latindex', 'https://latindex.org/latindex/Solr/Busqueda?idModBus=0&buscar={issn}&submit=Buscar'],
        'medline' => ['Medline', 'https://www.ncbi.nlm.nih.gov/nlmcatalog/?term={issn}[ISSN]'],
    ];

    public const S = [
        'menu' => ['Transparency card', 'بطاقة الشفافية'],
        'title' => ['Transparency card', 'بطاقة الشفافية'],
        'lead' => ['A card on each article page showing how the article went through the journal, from this journal\'s own records. You decide which articles get it, so archive articles added later do not show "0 reviewers".',
            'بطاقة في صفحة كل بحث تبيّن كيف مرّ البحث بالمجلة، من سجلات المجلة نفسها. أنت تحدد البحوث التي تظهر عليها، فلا تظهر «0 محكّمين» على بحوث الأرشيف المضافة لاحقًا.'],
        'tab.rules' => ['Which articles', 'أي البحوث'], 'tab.look' => ['Look and content', 'الشكل والمحتوى'], 'tab.articles' => ['Statistics and articles', 'الإحصائية والبحوث'],
        // rules
        'q1' => ['From when does the card apply?', 'من أي وقت تبدأ البطاقة؟'],
        'q1_h' => ['The card describes peer review done in OJS. Articles older than this are “older articles”: question 3 says what they show.', 'البطاقة تصف التحكيم الذي جرى داخل OJS. البحوث الأقدم من ذلك تسمّى «بحوثًا أقدم»، والسؤال 3 يحدّد ما يظهر عليها.'],
        'r.ref.all' => ['No start date: all published articles', 'بلا تاريخ بدء: كل البحوث المنشورة'],
        'r.ref.pub' => ['Articles published from this month on', 'البحوث المنشورة من هذا الشهر فصاعدًا'], 'r.ref.sub' => ['Articles submitted from this month on', 'البحوث المقدَّمة من هذا الشهر فصاعدًا'],
        'r.ref.iss' => ['This issue and later ones', 'من هذا العدد فصاعدًا'],
        'r.month' => ['Month', 'الشهر'], 'r.issue' => ['Issue', 'العدد'], 'r.issue_none' => ['choose an issue', 'اختر العدد'],
        'r.nosec' => ['No section was ticked, so the card covers every peer-reviewed section.', 'لم تؤشّر أي قسم، لذلك تشمل البطاقة كل الأقسام المحكّمة.'],
        'r.empty' => ['No month or issue was chosen, so there is no start date: every published article counts.', 'لم تختر شهرًا أو عددًا، لذلك لا يوجد تاريخ بدء وتُحسب كل البحوث المنشورة.'],
        'q2' => ['Which articles does it cover?', 'أي البحوث تشمل؟'],
        'r.sec.all' => ['Every peer-reviewed section', 'كل الأقسام المحكّمة'], 'r.sec.some' => ['Only the sections I choose', 'الأقسام التي أختارها فقط'],
        'r.auto' => ['Treat an article as an older one, whatever its date, when:', 'اعدّ البحث من البحوث الأقدم، مهما كان تاريخه، إذا:'],
        'r.noReview' => ['no review of it was completed in OJS', 'لم يكتمل له أي تقرير تحكيم في OJS'],
        'r.dates' => ['OJS says it was submitted after the day it was published, and it has no completed review', 'تاريخ تقديمه في OJS بعد تاريخ نشره، وليس له تقرير تحكيم مكتمل'],
        'r.reviewed' => ['peer reviewed', 'محكّم'], 'r.not_reviewed' => ['not peer reviewed', 'غير محكّم'],
        'q3' => ['What do older articles show?', 'ماذا يظهر على البحوث الأقدم؟'],
        'q3_h' => ['Their peer review did not happen in OJS, so the card would have no figures for it.', 'لم يجرِ تحكيمها داخل OJS، لذلك لا تملك البطاقة أرقامًا عنه.'],
        'r.legacy.note' => ['A short note that says why', 'ملاحظة قصيرة تبيّن السبب'], 'r.legacy.dates' => ['A shorter card: dates and declarations, no review figures', 'بطاقة أقصر: التواريخ والإقرارات بلا أرقام تحكيم'], 'r.legacy.none' => ['Nothing', 'لا شيء'],
        'r.note_ar' => ['Your own text in Arabic (optional)', 'نصّك بالعربية (اختياري)'], 'r.note_en' => ['Your own text in English (optional)', 'نصّك بالإنجليزية (اختياري)'],
        'r.note_h' => ['Leave empty for the standard note. {date} becomes the start month.', 'اتركه فارغًا لتظهر الملاحظة الجاهزة. تتحوّل {date} إلى شهر البدء.'],
        'save' => ['Save', 'حفظ'], 'saved' => ['Saved.', 'حُفظ.'],
        'card' => ['Preview the card', 'معاينة البطاقة'], 'preview' => ['Count without saving', 'احسب دون حفظ'], 'stats' => ['Statistics', 'الإحصائية'],
        'pv.h' => ['Saved settings now', 'الإعدادات المحفوظة الآن'], 'pv.h2' => ['The settings on this page', 'الإعدادات التي في هذه الصفحة'],
        'pv.sum' => ['Of {n} published articles: {a} show the full card, {l} count as older articles, and {o} show nothing.', 'عدد البحوث المنشورة: {n}. البطاقة كاملة: {a}، بحوث أقدم: {l}، لا يظهر شيء: {o}.'],
        'pv.unsaved' => ['Not saved yet. Press “Save” to use these settings.', 'لم تُحفظ بعد. اضغط «حفظ» لاعتماد هذه الإعدادات.'],
        'pv.year' => ['Year published', 'سنة النشر'], 'pv.full' => ['Full card', 'بطاقة كاملة'], 'pv.leg' => ['Older', 'أقدم'], 'pv.off' => ['Nothing', 'لا شيء'],
        'cp.h' => ['Preview: what readers will see', 'المعاينة: ما سيراه القارئ'], 'cp.d' => ['The real card with the settings on this page. The fonts on the article page are those of your theme.', 'البطاقة الحقيقية بالإعدادات التي في هذه الصفحة. أما الخطوط في صفحة البحث فهي خطوط الثيم.'],
        'cp.art' => ['Article', 'البحث'], 'cp.show' => ['Show this article', 'اعرض هذا البحث'], 'cp.full' => ['When it gets the full card', 'إذا ظهرت عليه البطاقة كاملة'], 'cp.leg' => ['When it counts as an older article', 'إذا عُدّ من البحوث الأقدم'],
        'cp.now' => ['With these settings this article shows: {s} ({w}).', 'بهذه الإعدادات يظهر على هذا البحث: {s} ({w}).'], 'cp.none' => ['Nothing appears on the article page.', 'لا يظهر شيء في صفحة البحث.'],
        'cp.empty' => ['There is no published article to preview yet.', 'لا يوجد بحث منشور لمعاينته بعد.'],
        // look
        'l.style' => ['Style', 'الشكل'], 'l.style.card' => ['Full card', 'بطاقة كاملة'], 'l.style.strip' => ['Compact strip that opens into the card', 'شريط مختصر يتوسع إلى البطاقة'], 'l.style.time' => ['Timeline (suits the side column)', 'خط زمني (يناسب العمود الجانبي)'],
        'l.place' => ['Place on the article page', 'المكان في صفحة البحث'], 'l.place.main' => ['in the main column, after the abstract and the article\'s details', 'في العمود الرئيسي، بعد الملخص وتفاصيل البحث'], 'l.place.details' => ['in the side column (details)', 'في العمود الجانبي (التفاصيل)'],
        'l.color' => ['Colour', 'اللون'], 'l.color.theme' => ['from the active theme', 'من الثيم المفعّل'], 'l.color.own' => ['this colour', 'هذا اللون'],
        'l.items' => ['Show', 'اعرض'],
        'i.dates' => ['Dates: received, revisions, accepted, published', 'التواريخ: الاستلام، التعديل، القبول، النشر'],
        'i.review' => ['Peer review: reviewers, rounds, review type', 'التحكيم: المحكّمون والجولات ونوع التحكيم'],
        'i.speed' => ['Days to publication, beside the journal\'s median', 'الأيام حتى النشر، بجانب وسيط المجلة'],
        'i.rate' => ['The journal\'s acceptance rate (last 12 months)', 'نسبة القبول في المجلة (آخر 12 شهرًا)'],
        'i.decl' => ['Declarations: competing interests, funding, data, author contributions', 'الإقرارات: تضارب المصالح، التمويل، البيانات، إسهامات المؤلفين'],
        'i.index' => ['Indexes', 'الفهارس'], 'i.licence' => ['Licence, DOI, editorial team, publisher', 'الترخيص وDOI وهيئة التحرير والناشر'],
        'l.indexes' => ['Indexes', 'الفهارس'], 'l.indexes_h' => ['Tick the indexes the journal is in. A link is needed where none is built from the ISSN; add others as "Name | link", one per line.', 'حدّد الفهارس التي تُدرج فيها المجلة. يلزم رابط حيث لا يُبنى من ISSN؛ وأضف غيرها بصيغة «الاسم | الرابط» سطرًا لكل فهرس.'],
        'l.link' => ['link', 'الرابط'], 'l.auto' => ['link built from the ISSN (or paste one)', 'رابط يُبنى من ISSN (أو الصق رابطًا)'], 'l.others' => ['Other indexes', 'فهارس أخرى'],
        'l.cope' => ['The journal is a member of COPE', 'المجلة عضو في COPE'],
        'l.society' => ['Society or institution that appoints the editors (optional)', 'الجمعية أو المؤسسة التي تعيّن المحررين (اختياري)'], 'l.society_url' => ['its link', 'رابطها'],
        // articles
        'a.lead' => ['How many articles show the card, and why the others do not. Press a number to see its articles. To change one article, choose in its row, then save: your choice wins over the rules.', 'كم بحثًا تظهر عليه البطاقة، ولماذا لا تظهر على غيره. اضغط أي رقم لترى بحوثه. ولتغيير بحث بعينه اختر من صفّه ثم احفظ: اختيارك يسبق القواعد.'],
        'a.reason' => ['Reason', 'السبب'], 'a.n' => ['Articles', 'عدد البحوث'], 'a.all' => ['All published articles', 'كل البحوث المنشورة'], 'a.filter' => ['Showing: {w}', 'المعروض: {w}'], 'a.clear' => ['Show all', 'اعرض الكل'],
        'a.zero' => ['No article matches.', 'لا يوجد بحث مطابق.'], 'a.years' => ['By year of publication', 'حسب سنة النشر'],
        'a.search' => ['Search by title or number', 'ابحث بالعنوان أو الرقم'], 'a.go' => ['Search', 'بحث'],
        'a.id' => ['No.', 'الرقم'], 'a.art' => ['Article', 'البحث'], 'a.pub' => ['Published', 'النشر'], 'a.state' => ['Shows', 'يظهر'], 'a.why' => ['Why', 'السبب'], 'a.choice' => ['Your choice', 'اختيارك'],
        'a.auto' => ['by the rules', 'حسب القواعد'], 'a.show' => ['always the card', 'البطاقة دائمًا'], 'a.hide' => ['never', 'لا شيء دائمًا'],
        'a.save' => ['Save the choices on this page', 'احفظ اختيارات هذه الصفحة'], 'a.more' => ['Next page', 'الصفحة التالية'], 'a.prev' => ['Previous page', 'الصفحة السابقة'],
        'st.full' => ['full card', 'البطاقة كاملة'], 'st.legacy' => ['older article', 'بحث أقدم'], 'st.off' => ['nothing', 'لا شيء'],
        'why.ok' => ['it keeps the rules of this journal', 'يوافق قواعد المجلة'], 'why.manual_show' => ['your choice: always the card', 'اختيارك: البطاقة دائمًا'], 'why.manual_hide' => ['your choice: never', 'اختيارك: لا شيء دائمًا'],
        'why.section' => ['section not included', 'القسم غير مشمول'], 'why.before' => ['before the start date', 'قبل تاريخ البدء'],
        'why.noreview' => ['no completed review', 'بلا تقرير تحكيم مكتمل'],
        'why.dates' => ['submitted after publication', 'تاريخ التقديم بعد النشر'],
        // PKP's label
        'pfl.on' => ['PKP\'s Publication Facts Label is turned on in this journal, so readers would see both labels.', 'إضافة ⁨PKP⁩ «⁨Publication Facts Label⁩» مفعّلة في هذه المجلة، فسيرى القارئ البطاقتين معًا.'],
        'pfl.off' => ['PKP\'s Publication Facts Label is installed but turned off.', 'إضافة ⁨PKP⁩ «⁨Publication Facts Label⁩» منصّبة ومعطّلة.'],
        'pfl.import' => ['Take over its settings', 'انقل إعداداتها'], 'pfl.disable' => ['Turn it off', 'أوقفها'], 'pfl.enable' => ['Turn it back on', 'أعد تشغيلها'],
        'pfl.imported' => ['Its start date, indexes and society were copied here. Check them and save.', 'نُقل تاريخ البدء والفهارس والجمعية إلى هنا. راجعها ثم احفظ.'],
        'pfl.disabled' => ['PKP\'s label is off. You can turn it back on here.', 'أُوقفت بطاقة PKP. يمكنك إعادة تشغيلها من هنا.'], 'pfl.enabled' => ['PKP\'s label is on again.', 'أُعيد تشغيل بطاقة PKP.'],
        // the card
        'c.title' => ['Transparency card', 'بطاقة الشفافية'],
        'c.received' => ['Received', 'الاستلام'], 'c.revised' => ['Revisions requested', 'طلب التعديل'], 'c.accepted' => ['Accepted', 'القبول'], 'c.published' => ['Published', 'النشر'],
        'c.days' => ['{n} days', '{n} يومًا'], 'c.day1' => ['1 day', 'يوم واحد'], 'c.day2' => ['2 days', 'يومان'],
        'c.review' => ['Peer review', 'التحكيم'], 'c.rev_n' => ['{n} reviewers', '{n} محكّمين'], 'c.rev_1' => ['1 reviewer', 'محكّم واحد'], 'c.rev_2' => ['2 reviewers', 'محكّمان'],
        'c.rounds_n' => ['{n} rounds', '{n} جولات'], 'c.rounds_1' => ['1 round', 'جولة واحدة'], 'c.rounds_2' => ['2 rounds', 'جولتان'],
        'm.1' => ['anonymous reviewers', 'تحكيم بتعمية المحكّم'], 'm.2' => ['double anonymous', 'تحكيم مزدوج التعمية'], 'm.3' => ['open review', 'تحكيم مفتوح'],
        'c.speed' => ['Days to publication', 'الأيام حتى النشر'], 'c.median' => ['journal median {n}', 'وسيط المجلة {n}'],
        'c.rate' => ['Acceptance rate', 'نسبة القبول في المجلة'], 'c.rate_s' => ['of {n} decisions, last 12 months', 'من {n} قرارًا في آخر 12 شهرًا'],
        'c.ci' => ['Competing interests', 'تضارب المصالح'], 'c.ci_yes' => ['declared', 'مُصرَّح به'], 'c.ci_none' => ['none declared', 'لا يوجد'],
        'c.fund' => ['Funding', 'التمويل'], 'c.fund_none' => ['none listed', 'لا يوجد'],
        'c.data' => ['Data availability', 'إتاحة البيانات'], 'c.data_yes' => ['statement given', 'يوجد بيان'],
        'c.credit' => ['Author contributions', 'إسهامات المؤلفين'], 'c.credit_yes' => ['CRediT roles given', 'أدوار CRediT محددة'],
        'c.indexed' => ['Indexed in', 'مفهرسة في'], 'c.team' => ['Editorial team', 'هيئة التحرير'], 'c.cope' => ['COPE member', 'عضو COPE'],
        'c.src' => ['From the journal\'s records', 'من سجلات المجلة'], 'c.more' => ['Show the full card', 'عرض البطاقة كاملة'],
        'c.decl_1' => ['1 declaration', 'إقرار واحد'], 'c.decl_2' => ['2 declarations', 'إقراران'], 'c.decl_n' => ['{n} declarations', '{n} إقرارات'],
        'c.idx_1' => ['1 index', 'فهرس واحد'], 'c.idx_2' => ['2 indexes', 'فهرسان'], 'c.idx_n' => ['{n} indexes', '{n} فهارس'],
        'note.before' => ['This article was published before the journal started running peer review online ({date}), so its review record is not available online.',
            'نُشر هذا البحث قبل اعتماد المجلة نظام التحكيم الإلكتروني ({date})، لذلك لا تتوفر بيانات تحكيمه إلكترونيًا.'],
        'note.after' => ['This article was added to the site without going through the online review workflow, so its review record is not available online.',
            'أُضيف هذا البحث إلى الموقع دون المرور بمسار التحكيم الإلكتروني، لذلك لا تتوفر بيانات تحكيمه إلكترونيًا.'],
        'adm.why' => ['Only journal managers see this line: {s} ({w}).', 'هذا السطر يراه مديرو المجلة فقط: {s} ({w}).'], 'adm.cfg' => ['Settings', 'الإعدادات'],
    ];

    public static function t(string $k, array $a = [], ?bool $ar = null): string
    {
        $ar ??= Ui::ar();
        $s = self::S[$k][$ar ? 1 : 0] ?? $k;
        foreach ($a as $x => $v) {
            $s = str_replace('{' . $x . '}', (string) $v, $s);
        }
        return $s;
    }

    public static function on($plugin): bool
    {
        return Ui::on($plugin, 'tcOn');
    }

    public static function register($plugin, bool $bg): void
    {
        foreach (['Templates::Article::Main' => 'main', 'Templates::Article::Details' => 'details'] as $name => $where) {
            Safe::add($name, function ($hook, $args) use ($plugin, $where) {
                $args[2] .= self::hook($plugin, $args[1], $where);
                return false;
            });
        }
    }

    /* ------------------------------------------------------------------ settings */

    public static function defaults(): array
    {
        return ['ref' => 'pub', 'start' => '', 'issueId' => 0, 'noReview' => 1, 'dates' => 1, 'sections' => [], 'legacy' => 'note',
            'note_ar' => '', 'note_en' => '', 'style' => 'card', 'place' => 'main', 'color' => 'theme', 'hex' => '#14284b', 'items' => self::ITEMS,
            'idx' => [], 'idxUrl' => [], 'others' => '', 'cope' => 0, 'society' => '', 'societyUrl' => ''];
    }

    public static function cfg($plugin, int $cid): array
    {
        $c = json_decode((string) $plugin->getSetting($cid, 'tcCfg'), true);
        return self::clean(is_array($c) ? $c : []);
    }

    /** Normalise a settings array (saved JSON or the posted form). */
    public static function clean(array $c): array
    {
        $d = self::defaults();
        $c = array_filter($c, fn ($v, $k) => in_array($k, ['sections', 'items', 'idx', 'idxUrl'], true) || is_scalar($v), ARRAY_FILTER_USE_BOTH);
        $o = [];
        $o['ref'] = in_array($c['ref'] ?? '', ['sub', 'pub', 'iss'], true) ? $c['ref'] : $d['ref'];
        $o['start'] = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) ($c['start'] ?? '')) ? (string) $c['start'] : '';
        $o['issueId'] = max(0, (int) ($c['issueId'] ?? 0));
        foreach (['noReview', 'dates', 'cope'] as $k) {
            $o[$k] = array_key_exists($k, $c) ? (int) (bool) $c[$k] : $d[$k];
        }
        $o['sections'] = array_values(array_unique(array_filter(array_map('intval', (array) ($c['sections'] ?? [])))));
        $o['legacy'] = in_array($c['legacy'] ?? '', self::LEGACY, true) ? $c['legacy'] : $d['legacy'];
        foreach (['note_ar', 'note_en'] as $k) {
            $o[$k] = mb_substr(trim((string) ($c[$k] ?? '')), 0, 600);
        }
        $o['style'] = in_array($c['style'] ?? '', self::STYLES, true) ? $c['style'] : $d['style'];
        $o['place'] = in_array($c['place'] ?? '', ['main', 'details'], true) ? $c['place'] : $d['place'];
        $o['color'] = ($c['color'] ?? '') === 'own' ? 'own' : 'theme';
        $o['hex'] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($c['hex'] ?? '')) ? strtolower((string) $c['hex']) : $d['hex'];
        $o['items'] = array_key_exists('items', $c) ? array_values(array_intersect(self::ITEMS, (array) $c['items'])) : $d['items'];
        $o['idx'] = array_values(array_intersect(array_keys(self::PRESETS), (array) ($c['idx'] ?? [])));
        $o['idxUrl'] = [];
        foreach ((array) ($c['idxUrl'] ?? []) as $k => $u) {
            $u = is_scalar($u) ? trim((string) $u) : '';
            if (isset(self::PRESETS[$k]) && $u !== '' && preg_match('#^https?://#i', $u)) {
                $o['idxUrl'][$k] = mb_substr($u, 0, 500);
            }
        }
        $o['others'] = mb_substr(trim((string) ($c['others'] ?? '')), 0, 2000);
        $o['society'] = mb_substr(trim((string) ($c['society'] ?? '')), 0, 200);
        $u = trim((string) ($c['societyUrl'] ?? ''));
        $o['societyUrl'] = preg_match('#^https?://#i', $u) ? mb_substr($u, 0, 500) : '';
        return $o;
    }

    public static function overrides($plugin, int $cid): array
    {
        $o = json_decode((string) $plugin->getSetting($cid, 'tcOverride'), true);
        $out = [];
        foreach (is_array($o) ? $o : [] as $sid => $v) {
            if (in_array($v, ['show', 'hide'], true)) {
                $out[(int) $sid] = $v;
            }
        }
        return $out;
    }

    /* ------------------------------------------------------------------ which articles */

    /** Sections of a journal: id => [title, reviewed]. */
    public static function sections(int $cid, bool $ar): array
    {
        $rev = Compat::hasColumn('sections', 'meta_reviewed');
        $rows = DB::table('sections')->where('journal_id', $cid)->orderBy('seq')->get($rev ? ['section_id', 'meta_reviewed'] : ['section_id']);
        $names = [];
        foreach (DB::table('section_settings')->whereIn('section_id', $rows->pluck('section_id')->all())->where('setting_name', 'title')->get(['section_id', 'locale', 'setting_value']) as $r) {
            if (!isset($names[(int) $r->section_id]) || str_starts_with((string) $r->locale, $ar ? 'ar' : 'en')) {
                $names[(int) $r->section_id] = (string) $r->setting_value;
            }
        }
        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r->section_id] = [$names[(int) $r->section_id] ?? ('#' . $r->section_id), $rev ? (bool) $r->meta_reviewed : true];
        }
        return $out;
    }

    /**
     * Every published article of the journal with what the rules need:
     * [sid, pubId, submitted, published (first version), section, issue date, completed reviews, title].
     */
    public static function rows(int $cid, ?array $only = null): array
    {
        $q = DB::table('submissions as s')->join('publications as p', 'p.publication_id', '=', 's.current_publication_id')
            ->where('s.context_id', $cid)->where('s.status', 3)->where('p.status', 3);
        if ($only !== null) {
            $q->whereIn('s.submission_id', $only ?: [0]);
        }
        $subs = $q->orderByDesc('s.submission_id')->get(['s.submission_id', 's.date_submitted', 'p.publication_id', 'p.section_id', 'p.date_published']);
        if (!count($subs)) {
            return [];
        }
        $sids = $subs->pluck('submission_id')->map(fn ($v) => (int) $v)->all();
        $first = [];
        foreach (DB::table('publications')->whereIn('submission_id', $sids)->whereNotNull('date_published')->groupBy('submission_id')
            ->selectRaw('submission_id, MIN(date_published) as d')->get() as $r) {
            $first[(int) $r->submission_id] = (string) $r->d;
        }
        $rev = [];
        foreach (DB::table('review_assignments')->whereIn('submission_id', $sids)->whereNotNull('date_completed')->where('cancelled', 0)->where('declined', 0)
            ->groupBy('submission_id')->selectRaw('submission_id, COUNT(DISTINCT reviewer_id) as n')->get() as $r) {
            $rev[(int) $r->submission_id] = (int) $r->n;
        }
        $iss = Compat::issuesOf($subs->pluck('publication_id')->all());
        $idate = [];
        if ($iss) {
            foreach (DB::table('issues')->whereIn('issue_id', array_values(array_unique($iss)))->get(['issue_id', 'date_published']) as $r) {
                $idate[(int) $r->issue_id] = (string) $r->date_published;
            }
        }
        $out = [];
        foreach ($subs as $s) {
            $sid = (int) $s->submission_id;
            $pid = (int) $s->publication_id;
            $out[$sid] = ['sid' => $sid, 'pid' => $pid, 'sub' => (string) $s->date_submitted, 'pub' => $first[$sid] ?? (string) $s->date_published,
                'sec' => (int) $s->section_id, 'issue' => (int) ($iss[$pid] ?? 0), 'idate' => $idate[(int) ($iss[$pid] ?? 0)] ?? '', 'rev' => $rev[$sid] ?? 0];
        }
        return $out;
    }

    /**
     * What one article shows: ['full'|'legacy'|'off', reason]. $issueStart = date of the first OJS issue (ref 'iss').
     */
    public static function decide(array $c, array $row, array $over, array $secs, string $issueStart = ''): array
    {
        $sid = (int) $row['sid'];
        if (($over[$sid] ?? '') === 'show') {
            return ['full', 'manual_show'];
        }
        if (($over[$sid] ?? '') === 'hide') {
            return ['off', 'manual_hide'];
        }
        $inc = $c['sections'] ?: array_keys(array_filter($secs, fn ($x) => $x[1]));
        if (!in_array((int) $row['sec'], $inc, true)) {
            return ['off', 'section'];
        }
        $legacy = $c['legacy'] === 'none' ? 'off' : 'legacy';
        $d = fn ($s) => substr((string) $s, 0, 10);
        if ($c['ref'] === 'iss') {
            if ($issueStart !== '') {
                $at = $row['idate'] !== '' ? $row['idate'] : $row['pub'];
                if ($d($at) < $d($issueStart)) {
                    return [$legacy, 'before'];
                }
            }
        } elseif ($c['start'] !== '') {
            $at = $c['ref'] === 'sub' ? $row['sub'] : $row['pub'];
            if ($at === '' || $d($at) < $c['start'] . '-01') {
                return [$legacy, 'before'];
            }
        }
        if ($c['noReview'] && (int) $row['rev'] === 0) {
            return [$legacy, 'noreview'];
        }
        // only without a completed review: a paper reviewed here went through the online workflow, however short its days, and one shared day says nothing
        if ($c['dates'] && (int) $row['rev'] === 0 && $row['sub'] !== '' && $row['pub'] !== '' && $d($row['sub']) > $d($row['pub'])) {
            return [$legacy, 'dates'];
        }
        return ['full', 'ok'];
    }

    /** Every reason, in the order decide() looks at them. */
    public const WHY = ['ok', 'manual_show', 'before', 'noreview', 'dates', 'section', 'manual_hide'];

    /** The posted first tab laid over the settings. $in: reads one posted field. */
    public static function fromRules(array $c, callable $in): array
    {
        $ref = (string) $in('ref');
        $c['ref'] = $ref === 'all' ? 'pub' : $ref;
        $c['start'] = $ref === 'pub' || $ref === 'sub' ? $in('start_' . $ref) : '';
        $c['issueId'] = $ref === 'iss' ? $in('issueId') : 0;
        foreach (['legacy', 'note_ar', 'note_en'] as $k) {
            $c[$k] = $in($k);
        }
        foreach (['noReview', 'dates'] as $k) {
            $c[$k] = (int) (bool) $in($k);
        }
        $c['sections'] = $in('secmode') === 'some' ? (array) $in('sections') : [];
        return self::clean($c);
    }

    /** The posted look laid over the settings. */
    public static function fromLook(array $c, callable $in): array
    {
        foreach (['style', 'place', 'color', 'hex', 'others', 'society', 'societyUrl'] as $k) {
            $c[$k] = $in($k);
        }
        foreach (['items', 'idx', 'idxUrl'] as $k) {
            $c[$k] = (array) $in($k);
        }
        $c['cope'] = (int) (bool) $in('cope');
        return self::clean($c);
    }

    /** The real card on one article, as the full card and as an older article, with the given settings (saved or not). */
    public static function cardPreview($plugin, array $c, $ctx, int $sid, $request, bool $ar): string
    {
        $h = fn ($s) => Ui::h($s);
        $T = fn ($k, $a = []) => self::t($k, $a, $ar);
        $cid = (int) $ctx->getId();
        $rows = self::rows($cid);
        $o = '<section class="miniTcA__cp" id="miniTcCp"><h3>' . $h($T('cp.h')) . '</h3>';
        if (!$rows) {
            return $o . '<p class="miniEd__muted">' . $h($T('cp.empty')) . '</p></section>';
        }
        $over = self::overrides($plugin, $cid);
        $secs = self::sections($cid, $ar);
        $is = self::issueStart($c);
        if (!isset($rows[$sid])) { // first time: an article with the full card says the most
            $sid = (int) array_key_first($rows);
            foreach ($rows as $id => $r) {
                if (self::decide($c, $r, $over, $secs, $is)[0] === 'full') {
                    $sid = (int) $id;
                    break;
                }
            }
        }
        $ids = array_slice(array_keys($rows), 0, 200);
        if (!in_array($sid, $ids, true)) {
            $ids[] = $sid;
        }
        $titles = Ui::titles($ids, $ar);
        $o .= '<p class="miniEd__muted">' . $h($T('cp.d')) . '</p><p class="miniEd__bar"><label for="miniTcSid">' . $h($T('cp.art')) . '</label> <select id="miniTcSid" name="sid">';
        foreach ($ids as $id) {
            $o .= '<option value="' . (int) $id . '"' . ((int) $id === $sid ? ' selected' : '') . '>' . (int) $id . ' · ' . $h(mb_substr($titles[$id] ?? '', 0, 90)) . '</option>';
        }
        $o .= '</select> <button class="pkpButton" name="act" value="card" formaction="#miniTcCp">' . $h($T('cp.show')) . '</button></p>';
        [$st, $why] = self::decide($c, $rows[$sid], $over, $secs, $is);
        $o .= '<p><b>' . $h($T('cp.now', ['s' => $T('st.' . $st), 'w' => $T('why.' . $why)])) . '</b></p>';
        $pub = \APP\facades\Repo::publication()->get((int) $rows[$sid]['pid']);
        $full = self::card($plugin, $c, $ctx, $pub, $sid, $ar, true, $request);
        $leg = $c['legacy'] === 'dates' ? self::card($plugin, $c, $ctx, $pub, $sid, $ar, false, $request)
            : ($c['legacy'] === 'note' ? self::note($plugin, $c, in_array($why, ['noreview', 'dates'], true) ? $why : 'before', $ctx, $ar) : '');
        // the backend page drops <style> inside its content (it is a Vue template), so the card's own style goes to the head
        \APP\template\TemplateManager::getManager($request)->addStyleSheet('miniTcCard', self::css() . Look::css('card'), ['inline' => true, 'contexts' => 'backend']);
        return $o . '<div class="miniTcA__two"><div data-cp="full"><h4>' . $h($T('cp.full')) . '</h4>' . $full . '</div><div data-cp="old"><h4>' . $h($T('cp.leg')) . '</h4>'
            . ($leg !== '' ? $leg : '<p class="miniEd__muted">' . $h($T('cp.none')) . '</p>') . '</div></div></section>';
    }

    public static function issueStart(array $c): string
    {
        if ($c['ref'] !== 'iss' || !$c['issueId']) {
            return '';
        }
        return (string) DB::table('issues')->where('issue_id', $c['issueId'])->value('date_published');
    }

    /** Counts for the preview: totals and per year published. */
    public static function preview($plugin, int $cid, array $c): array
    {
        $rows = self::rows($cid);
        $over = self::overrides($plugin, $cid);
        $secs = self::sections($cid, Ui::ar());
        $is = self::issueStart($c);
        $tot = ['full' => 0, 'legacy' => 0, 'off' => 0];
        $years = $why = [];
        foreach ($rows as $r) {
            [$st, $w] = self::decide($c, $r, $over, $secs, $is);
            $tot[$st]++;
            $why[$w] = [$st, ($why[$w][1] ?? 0) + 1];
            $y = (int) substr($r['pub'], 0, 4);
            $years[$y] ??= ['full' => 0, 'legacy' => 0, 'off' => 0];
            $years[$y][$st]++;
        }
        krsort($years);
        return ['n' => count($rows), 'tot' => $tot, 'years' => $years, 'why' => $why];
    }

    /* ------------------------------------------------------------------ journal figures */

    public static function file(int $cid): string
    {
        $d = Safe::filesDir() . '/miniManager/transp';
        if (!is_dir($d)) {
            @mkdir($d, 0700, true);
        }
        return $d . '/c' . $cid . '.json';
    }

    /** Journal median of days from submission to publication (articles that show the full card) and the acceptance rate. */
    public static function journal($plugin, int $cid, bool $fresh = false): array
    {
        $f = self::file($cid);
        $d = is_file($f) ? (array) json_decode((string) @file_get_contents($f), true) : [];
        if (!$fresh && !empty($d['at']) && $d['at'] > time() - 12 * 3600) {
            return $d;
        }
        if (!$fresh && !empty($d['at'])) { // a reader sees the older figures, the new ones are made after the page
            Safe::later(function () use ($plugin, $cid) {
                Safe::detach();
                Safe::run('transparency card', fn () => self::journal($plugin, $cid, true));
            });
            return $d;
        }
        if (!$fresh && !is_writable(dirname($f))) { // nothing can be kept: no reader waits for figures that would be made anew for each
            return ['at' => 0, 'median' => null, 'n' => 0, 'rate' => null, 'decisions' => 0];
        }
        $c = self::cfg($plugin, $cid);
        $over = self::overrides($plugin, $cid);
        $secs = self::sections($cid, false);
        $is = self::issueStart($c);
        $days = [];
        foreach (self::rows($cid) as $r) {
            if (self::decide($c, $r, $over, $secs, $is)[0] === 'full') {
                $n = self::days($r['sub'], $r['pub']);
                if ($n !== null) {
                    $days[] = $n;
                }
            }
        }
        sort($days);
        $med = null;
        if ($days) {
            $m = intdiv(count($days), 2);
            $med = count($days) % 2 ? $days[$m] : (int) round(($days[$m - 1] + $days[$m]) / 2);
        }
        $rate = null;
        $dec = 0;
        try {
            [$yes, $no] = self::decisions($cid, date('Y-m-d', strtotime('-365 days')));
            $dec = $yes + $no;
            $rate = $dec ? (int) round(100 * $yes / $dec) : null;
        } catch (\Throwable $e) {
        }
        $d = ['at' => time(), 'median' => $med, 'n' => count($days), 'rate' => $dec >= 5 ? $rate : null, 'decisions' => $dec];
        @file_put_contents($f, (string) json_encode($d), LOCK_EX);
        return $d;
    }

    /** Final decisions since a day: [accepted, declined]. The last one of each submission counts. */
    private static function decisions(int $cid, string $from): array
    {
        $last = [];
        foreach (DB::table('edit_decisions as d')->join('submissions as s', 's.submission_id', '=', 'd.submission_id')->where('s.context_id', $cid)->where('d.date_decided', '>=', $from)
            ->whereIn('d.decision', [2, 6, 8, 15, 16, 17])->orderBy('d.date_decided')->orderBy('d.edit_decision_id')->get(['d.submission_id as id', 'd.decision as k']) as $r) { // 2 accept, 17 accept without review, 6 decline, 8 declined at once, 15 and 16 a decline taken back
            $last[(int) $r->id] = in_array((int) $r->k, [15, 16], true) ? null : in_array((int) $r->k, self::ACCEPT, true);
        }
        $last = array_filter($last, fn ($x) => $x !== null);
        $yes = count(array_filter($last));
        return [$yes, count($last) - $yes];
    }

    public static function forget(int $cid): void
    {
        @unlink(self::file($cid));
    }

    /** Whole days from a to b; null when b is not after a. */
    public static function days(string $a, string $b): ?int
    {
        if ($a === '' || $b === '') {
            return null;
        }
        $x = strtotime(substr($a, 0, 10));
        $y = strtotime(substr($b, 0, 10));
        if (!$x || !$y || $y <= $x) {
            return null;
        }
        return (int) round(($y - $x) / 86400);
    }

    /* ------------------------------------------------------------------ one article's facts */


    public static function facts(int $sid, $publication, $context): array
    {
        $f = ['sid' => $sid];
        $f['received'] = (string) DB::table('submissions')->where('submission_id', $sid)->value('date_submitted');
        $f['published'] = (string) DB::table('publications')->where('submission_id', $sid)->whereNotNull('date_published')->min('date_published');
        $f['revised'] = $f['accepted'] = '';
        foreach (DB::table('edit_decisions')->where('submission_id', $sid)->orderBy('date_decided')->get(['decision', 'date_decided']) as $d) {
            $k = (int) $d->decision;
            if ($f['revised'] === '' && in_array($k, [4, 5], true)) {
                $f['revised'] = (string) $d->date_decided;
            }
            if ($f['accepted'] === '' && in_array($k, self::ACCEPT, true)) {
                $f['accepted'] = (string) $d->date_decided;
            }
        }
        $ra = DB::table('review_assignments')->where('submission_id', $sid)->whereNotNull('date_completed')->where('cancelled', 0)->where('declined', 0)->get(['reviewer_id', 'review_method', 'round']);
        $f['reviewers'] = $ra->pluck('reviewer_id')->unique()->count();
        $f['reports'] = count($ra);
        $f['rounds'] = (int) DB::table('review_rounds')->where('submission_id', $sid)->where('stage_id', 3)->max('round');
        $m = array_count_values($ra->pluck('review_method')->map(fn ($v) => (int) $v)->all());
        arsort($m);
        $f['method'] = (int) (array_key_first($m) ?? 0);
        // declarations
        $ci = false;
        $credit = false;
        foreach ($publication->getData('authors') ?? [] as $a) {
            $v = $a->getData('competingInterests');
            foreach (is_array($v) ? $v : [(string) $v] as $x) {
                if (trim(strip_tags((string) $x)) !== '') {
                    $ci = true;
                }
            }
            if (array_filter((array) $a->getData('creditRoles'))) { // the plugin CRediT of OJS
                $credit = true;
            }
        }
        $f['ci'] = $ci ? 'yes' : ($context->getData('requireAuthorCompetingInterests') ? 'none' : '');
        $f['credit'] = $credit;
        $data = false;
        foreach (['dataAvailability'] as $k) {
            $v = $publication->getData($k);
            foreach (is_array($v) ? $v : [(string) $v] as $x) {
                if (trim(strip_tags((string) $x)) !== '') {
                    $data = true;
                }
            }
        }
        $f['data'] = $data;
        $f['funders'] = null; // null = the Funding plugin is not used
        try {
            if (Compat::hasTable('funders')) {
                $ids = DB::table('funders')->where('submission_id', $sid)->pluck('funder_id')->all();
                $names = [];
                if ($ids) {
                    $ar = Ui::ar();
                    foreach (DB::table('funder_settings')->whereIn('funder_id', $ids)->where('setting_name', 'funderName')->get(['funder_id', 'locale', 'setting_value']) as $r) {
                        if (!isset($names[(int) $r->funder_id]) || str_starts_with((string) $r->locale, $ar ? 'ar' : 'en')) {
                            $names[(int) $r->funder_id] = trim((string) $r->setting_value);
                        }
                    }
                }
                $enabled = (string) DB::table('plugin_settings')->where('plugin_name', 'fundingplugin')->where('setting_name', 'enabled')
                    ->where(fn ($q) => $q->where('context_id', (int) $context->getId())->orWhereRaw('COALESCE(context_id, 0) = 0'))->max('setting_value') === '1';
                if ($enabled || $names) {
                    $f['funders'] = array_values(array_filter($names));
                }
            }
        } catch (\Throwable $e) {
        }
        $f['doi'] = '';
        try {
            $doi = $publication->getData('doiObject');
            $f['doi'] = $doi ? (string) $doi->getData('doi') : (string) $publication->getStoredPubId('doi');
        } catch (\Throwable $e) {
        }
        $f['licence'] = (string) ($publication->getData('licenseUrl') ?: $context->getData('licenseUrl'));
        return $f;
    }

    public static function licenceName(string $u): string
    {
        if (preg_match('#creativecommons\.org/licenses/([a-z\-]+)/([\d.]+)#i', $u, $m)) {
            return 'CC ' . strtoupper(str_replace('-', '-', $m[1])) . ' ' . $m[2];
        }
        if (preg_match('#creativecommons\.org/publicdomain/zero#i', $u)) {
            return 'CC0';
        }
        return $u !== '' ? (string) parse_url($u, PHP_URL_HOST) : '';
    }

    /** Index links for the card: [[name, url], ...]. */
    public static function indexes(array $c, $context): array
    {
        $issn = (string) ($context->getData('onlineIssn') ?: $context->getData('printIssn'));
        $out = [];
        foreach ($c['idx'] as $k) {
            [$name, $tpl] = self::PRESETS[$k];
            $u = $c['idxUrl'][$k] ?? ($tpl !== '' && $issn !== '' ? str_replace('{issn}', rawurlencode($issn), $tpl) : '');
            $out[] = [$name, $u];
        }
        foreach (preg_split('/\R/u', $c['others']) as $line) {
            $p = array_map('trim', explode('|', $line, 2));
            if ($p[0] !== '') {
                $out[] = [$p[0], isset($p[1]) && preg_match('#^https?://#i', $p[1]) ? $p[1] : ''];
            }
        }
        return $out;
    }

    /** The colour the card uses: the theme's own (CSS variable of the Professional themes, else the theme's base colour). */
    public static function colour(array $c, $context): string
    {
        if ($c['color'] === 'own') {
            return $c['hex'];
        }
        static $kept = []; // four tools ask for it on one page
        $cid = (int) $context->getId();
        if (isset($kept[$cid])) {
            return $kept[$cid];
        }
        $base = '#14284b';
        try {
            $path = (string) $context->getData('themePluginPath');
            if ($path !== '') {
                $v = (string) DB::table('plugin_settings')->where('plugin_name', strtolower($path) . 'themeplugin')->where('context_id', (int) $context->getId())
                    ->where('setting_name', 'baseColour')->value('setting_value');
                if (preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
                    $base = $v;
                }
            }
        } catch (\Throwable $e) {
        }
        return $kept[$cid] = 'var(--pa-primary,' . $base . ')';
    }

    /* ------------------------------------------------------------------ the card */

    /** Article page hook: Templates::Article::Main or ::Details (whichever the journal chose). */
    public static function hook($plugin, $smarty, string $where): string
    {
        $request = Application::get()->getRequest();
        $ctx = $request->getContext();
        $pub = $smarty->getTemplateVars('publication');
        $art = $smarty->getTemplateVars('article');
        if (!$ctx || !$pub || !$art) {
            return '';
        }
        $cid = (int) $ctx->getId();
        $c = self::cfg($plugin, $cid);
        if ($c['place'] !== $where) {
            return '';
        }
        $sid = (int) $art->getId();
        // only the article's own published record (a preview of an unpublished version shows nothing)
        $rows = self::rows($cid, [$sid]);
        if (!isset($rows[$sid])) {
            return '';
        }
        $ar = Ui::ar();
        [$st, $why] = self::decide($c, $rows[$sid], self::overrides($plugin, $cid), self::sections($cid, $ar), self::issueStart($c));
        $mgr = false;
        if ($u = $request->getUser()) {
            $mgr = Validation::isSiteAdmin() || $u->hasRole([Role::ROLE_ID_MANAGER], $cid);
        }
        $o = '';
        if ($st === 'full' || ($st === 'legacy' && $c['legacy'] === 'dates')) {
            $o = self::card($plugin, $c, $ctx, $pub, $sid, $ar, $st === 'full', $request);
        } elseif ($st === 'legacy') {
            $o = self::note($plugin, $c, $why, $ctx, $ar);
        }
        if ($mgr) {
            $cfgUrl = $request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'minimanager', 'transparency', null, ['tab' => 'articles', 'q' => $sid]);
            $o .= '<div class="item miniTc__admW"><p class="miniTc__adm">' . Ui::h(self::t('adm.why', ['s' => self::t('st.' . $st, [], $ar), 'w' => self::t('why.' . $why, [], $ar)], $ar))
                . ' <a href="' . Ui::h($cfgUrl) . '">' . Ui::h(self::t('adm.cfg', [], $ar)) . '</a></p></div>';
        }
        return $o === '' ? '' : '<style>' . self::css() . (Look::on($plugin, $cid) ? Look::css('card') : '') . '</style>' . $o;
    }

    public static function fmtDate(string $d, bool $ar): string
    {
        $t = strtotime(substr($d, 0, 10));
        if (!$t) {
            return '';
        }
        if ($ar) {
            $m = ['كانون الثاني', 'شباط', 'آذار', 'نيسان', 'أيار', 'حزيران', 'تموز', 'آب', 'أيلول', 'تشرين الأول', 'تشرين الثاني', 'كانون الأول'];
            return (int) date('j', $t) . ' ' . $m[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
        }
        return date('j M Y', $t);
    }

    private static function plural(string $base, int $n, bool $ar): string
    {
        if ($n === 1) {
            return self::t($base . '_1', [], $ar);
        }
        if ($n === 2) {
            return self::t($base . '_2', [], $ar);
        }
        return self::t($base . '_n', ['n' => $n], $ar);
    }

    private static function daysTxt(int $n, bool $ar): string
    {
        return $n === 1 ? self::t('c.day1', [], $ar) : ($n === 2 ? self::t('c.day2', [], $ar) : self::t('c.days', ['n' => $n], $ar));
    }

    /** Classes and colour of a section that holds the card or the note. */
    private static function box($plugin, array $c, $ctx, string $class): string
    {
        $look = Look::on($plugin, (int) $ctx->getId());
        return '<section class="item miniTc miniTc--' . Ui::h($class) . ($look ? ' is-look' : '') . '" style="--tc:' . Ui::h(self::colour($c, $ctx)) . ($look ? ';--k0:' . Ui::h(Look::colour($ctx, $c)) : '') . '"';
    }

    private static function note($plugin, array $c, string $why, $ctx, bool $ar): string
    {
        $date = '';
        if ($c['ref'] === 'iss' && $c['issueId']) {
            $date = self::fmtDate(self::issueStart($c), $ar);
            $date = preg_replace('/^\d+ /u', '', $date);
        } elseif ($c['start'] !== '') {
            $date = preg_replace('/^\d+ /u', '', self::fmtDate($c['start'] . '-01', $ar));
        }
        $custom = trim($c[$ar ? 'note_ar' : 'note_en']) ?: trim($c[$ar ? 'note_en' : 'note_ar']);
        $txt = $custom !== '' ? str_replace('{date}', $date, $custom) : self::t($why === 'before' && $date !== '' ? 'note.before' : 'note.after', ['date' => $date], $ar);
        return self::box($plugin, $c, $ctx, 'note') . ' dir="' . ($ar ? 'rtl' : 'ltr') . '">'
            . '<div class="miniTc__note"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/></svg><p>' . Ui::h($txt) . '</p></div></section>';
    }

    private static function card($plugin, array $c, $ctx, $pub, int $sid, bool $ar, bool $full, $request): string
    {
        $h = fn ($s) => Ui::h($s);
        $T = fn ($k, $a = []) => self::t($k, $a, $ar);
        $f = self::facts($sid, $pub, $ctx);
        $show = array_flip($c['items']);
        if (!$full) {
            unset($show['review'], $show['speed'], $show['rate']);
        }
        $j = (isset($show['speed']) || isset($show['rate'])) ? self::journal($plugin, (int) $ctx->getId()) : [];
        $dir = $ar ? 'rtl' : 'ltr';
        // timeline
        $steps = [];
        if (isset($show['dates'])) {
            foreach (['received', 'revised', 'accepted', 'published'] as $k) {
                if ($f[$k] !== '') {
                    $steps[] = [$k, $f[$k]];
                }
            }
        }
        $tl = '';
        if (count($steps) >= 2) {
            $tl = '<ol class="miniTc__tl">';
            foreach ($steps as $i => [$k, $d]) {
                $gap = $i > 0 ? self::days($steps[$i - 1][1], $d) : null;
                $tl .= '<li>' . ($gap !== null ? '<span class="miniTc__gap">' . $h(self::daysTxt($gap, $ar)) . '</span>' : '')
                    . '<b>' . $h($T('c.' . $k)) . '</b><time datetime="' . $h(substr($d, 0, 10)) . '">' . $h(self::fmtDate($d, $ar)) . '</time></li>';
            }
            $tl .= '</ol>';
        }
        // figures
        $cells = [];
        $stripBits = [];
        if (isset($show['review']) && $f['reviewers'] > 0) {
            $sub = implode($ar ? '، ' : ', ', array_filter([$f['rounds'] > 0 ? self::plural('c.rounds', $f['rounds'], $ar) : '', $f['method'] && isset(self::S['m.' . $f['method']]) ? $T('m.' . $f['method']) : '']));
            $cells[] = [$T('c.review'), self::plural('c.rev', $f['reviewers'], $ar), $sub];
            $stripBits[] = ['rev', self::plural('c.rev', $f['reviewers'], $ar) . ($f['method'] === 2 ? ($ar ? '، ' : ', ') . $T('m.2') : '')];
        }
        $days = self::days($f['received'], $f['published']);
        if (isset($show['speed']) && $days !== null) {
            $cells[] = [$T('c.speed'), self::daysTxt($days, $ar), !empty($j['median']) ? $T('c.median', ['n' => $j['median']]) : ''];
            $stripBits[] = ['cal', self::daysTxt($days, $ar)];
        }
        if (isset($show['rate']) && isset($j['rate']) && $j['rate'] !== null) {
            $cells[] = [$T('c.rate'), (int) $j['rate'] . '%', $T('c.rate_s', ['n' => (int) $j['decisions']])];
        }
        $grid = '';
        if ($cells) {
            $grid = '<div class="miniTc__grid">';
            foreach ($cells as [$l, $v, $s]) {
                $grid .= '<div><small>' . $h($l) . '</small><strong>' . $h($v) . '</strong>' . ($s !== '' ? '<em>' . $h($s) . '</em>' : '') . '</div>';
            }
            $grid .= '</div>';
        }
        // declarations
        $chips = [];
        if (isset($show['decl'])) {
            if ($f['ci'] !== '') {
                $chips[] = [$T('c.ci') . ': ' . $T($f['ci'] === 'yes' ? 'c.ci_yes' : 'c.ci_none'), true];
            }
            if ($f['funders'] !== null) {
                $chips[] = [$T('c.fund') . ': ' . ($f['funders'] ? implode($ar ? '، ' : ', ', array_slice($f['funders'], 0, 3)) : $T('c.fund_none')), (bool) $f['funders']];
            }
            if ($f['data']) {
                $chips[] = [$T('c.data') . ': ' . $T('c.data_yes'), true];
            }
            if ($f['credit']) {
                $chips[] = [$T('c.credit') . ': ' . $T('c.credit_yes'), true];
            }
            if ($chips) {
                $stripBits[] = ['doc', self::plural('c.decl', count($chips), $ar)];
            }
        }
        $decl = '';
        if ($chips) {
            $decl = '<ul class="miniTc__chips">';
            foreach ($chips as [$t, $y]) {
                $decl .= '<li class="' . ($y ? 'y' : '') . '">' . $h($t) . '</li>';
            }
            $decl .= '</ul>';
        }
        $idx = '';
        if (isset($show['index'])) {
            $list = self::indexes($c, $ctx);
            if ($list) {
                $idx = '<div class="miniTc__idx"><small>' . $h($T('c.indexed')) . '</small><ul>';
                foreach ($list as [$n, $u]) {
                    $idx .= '<li>' . ($u !== '' ? '<a href="' . $h($u) . '" target="_blank" rel="noopener">' . $h($n) . '</a>' : $h($n)) . '</li>';
                }
                $idx .= '</ul></div>';
                $stripBits[] = ['idx', self::plural('c.idx', count($list), $ar)];
            }
        }
        $foot = [];
        if (isset($show['licence'])) {
            if ($c['cope']) {
                $foot[] = $h($T('c.cope'));
            }
            if ($f['licence'] !== '') {
                $foot[] = '<a href="' . $h($f['licence']) . '" target="_blank" rel="noopener">' . $h(self::licenceName($f['licence'])) . '</a>';
            }
            $foot[] = '<a href="' . $h($request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'about', Compat::is35() ? 'editorialMasthead' : 'editorialTeam')) . '">' . $h($T('c.team')) . '</a>';
            if ($c['society'] !== '') {
                $foot[] = $c['societyUrl'] !== '' ? '<a href="' . $h($c['societyUrl']) . '" target="_blank" rel="noopener">' . $h($c['society']) . '</a>' : $h($c['society']);
            }
        }
        $publisher = trim((string) $ctx->getData('publisherInstitution'));
        $headSub = $f['doi'] !== '' ? 'DOI ' . $f['doi'] : $publisher;
        $head = '<header class="miniTc__h"><b>' . $h($T('c.title')) . '</b>' . ($headSub !== '' ? '<span dir="ltr">' . $h($headSub) . '</span>' : '') . '</header>';
        $tail = '<footer class="miniTc__f"><span>' . implode(' · ', $foot) . '</span><span>' . $h($T('c.src')) . '</span></footer>';
        $style = $c['style'];
        if ($style === 'time') {
            $body = '';
            if ($steps) {
                $body .= '<ol class="miniTc__vt">';
                foreach ($steps as $i => [$k, $d]) {
                    $extra = '';
                    if ($k === 'accepted' && isset($show['review']) && $f['reviewers'] > 0) {
                        $extra = self::plural('c.rev', $f['reviewers'], $ar) . ($f['rounds'] > 0 ? ($ar ? '، ' : ', ') . self::plural('c.rounds', $f['rounds'], $ar) : '');
                    }
                    if ($k === 'published' && isset($show['speed']) && $days !== null) {
                        $extra = self::daysTxt($days, $ar) . (!empty($j['median']) ? ' (' . $T('c.median', ['n' => $j['median']]) . ')' : '');
                    }
                    $body .= '<li><b>' . $h($T('c.' . $k)) . '</b><small>' . $h(self::fmtDate($d, $ar)) . ($extra !== '' ? ' · ' . $h($extra) : '') . '</small></li>';
                }
                $body .= '</ol>';
            }
            $inner = $head . $body . $decl . $idx . $tail;
        } else {
            $inner = $head . $tl . $grid . $decl . $idx . $tail;
        }
        $wrap = self::box($plugin, $c, $ctx, $style) . ' dir="' . $dir . '" aria-label="' . $h($T('c.title')) . '">';
        if ($style === 'strip' && $stripBits) {
            $icons = ['rev' => '<path d="M12 3l7 4v5c0 4-3 7-7 9-4-2-7-5-7-9V7z"/><path d="M9 12l2 2 4-4"/>', 'cal' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
                'doc' => '<path d="M6 3h9l4 4v14H6z"/><path d="M9 12h7M9 16h7"/>', 'idx' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>'];
            $pills = '';
            foreach ($stripBits as [$i, $t]) {
                $pills .= '<span><svg viewBox="0 0 24 24" aria-hidden="true">' . $icons[$i] . '</svg>' . $h($t) . '</span>';
            }
            return $wrap . '<details><summary><b>' . $h($T('c.title')) . '</b><span class="miniTc__pills">' . $pills . '</span><i>' . $h($T('c.more')) . '</i></summary>'
                . '<div class="miniTc__in">' . $tl . $grid . $decl . $idx . $tail . '</div></details></section>';
        }
        return $wrap . '<div class="miniTc__in">' . $inner . '</div></section>';
    }

    public static function css(): string
    {
        return '.miniTc{--tc:#14284b;margin:1.5em 0;font-size:.95em;line-height:1.55;clear:both}'
            . '.miniTc__in,.miniTc details{border:1px solid #e1dccd;border-radius:12px;overflow:hidden;background:#fff;color:#1b2436}'
            . '.miniTc__h{background:var(--tc);color:#fff!important;padding:10px 14px;display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}.miniTc__h b{font-size:1.08em}.miniTc__h span{font-size:.85em;opacity:.88}'
            . '.miniTc__tl{display:flex;list-style:none;margin:0;padding:16px 8px 8px}.miniTc ol.miniTc__tl>li{flex:1;text-align:center!important;position:relative;font-size:.85em;padding-top:18px}'
            . '.miniTc__tl li::before{content:"";position:absolute;top:0;inset-inline-start:calc(50% - 6px);width:12px;height:12px;border-radius:50%;background:var(--tc);z-index:1;box-shadow:0 0 0 3px #fff}'
            . '.miniTc__tl li+li::after{content:"";position:absolute;top:5px;inset-inline-end:50%;width:100%;height:2px;background:#d9d3c2}'
            . '.miniTc__tl b,.miniTc__tl time{display:block;text-align:inherit}.miniTc__tl time{color:#7a6f55}.miniTc__gap{position:absolute;top:-14px;inset-inline-end:50%;width:100%;text-align:center;font-size:.85em;color:#7a6f55;transform:translateX(0)}'
            . '.miniTc__grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));border-top:1px solid #eee7d6}.miniTc__grid div{padding:10px 14px;border-bottom:1px solid #eee7d6;border-inline-end:1px solid #eee7d6}'
            . '.miniTc__grid small,.miniTc__idx small{display:block;color:#7a6f55;font-size:.85em}.miniTc__grid strong{display:block;font-size:1.15em}.miniTc__grid em{display:block;font-style:normal;font-size:.85em;color:#5c6a85}'
            . '.miniTc ul,.miniTc ol,.miniTc li,.miniTc p{margin-top:0;margin-bottom:0}.miniTc__chips,.miniTc__idx ul{list-style:none;margin:0;padding:10px 14px 0;display:flex;flex-wrap:wrap;gap:6px}.miniTc__chips li,.miniTc__idx li{font-size:.85em;border-radius:14px;padding:2px 10px;background:#f2f2f2;color:#555}'
            . '.miniTc__chips li.y{background:#e3f1e8;color:#1d6a40}.miniTc__idx{padding:10px 14px 0}.miniTc__idx ul{padding:4px 0 0}.miniTc__idx li{background:#f1ede1;color:#3b3422}.miniTc__idx a{color:inherit}'
            . '.miniTc__f{display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;margin-top:12px;padding:8px 14px;background:#faf8f2;font-size:.82em;color:#6b6250}.miniTc__f a{color:inherit}'
            . '.miniTc__vt{list-style:none;margin:0;padding:14px 16px 0}.miniTc__vt li{position:relative;padding:0 0 12px;padding-inline-start:22px;border-inline-start:2px solid #e1dccd;margin-inline-start:6px}'
            . '.miniTc__vt li::before{content:"";position:absolute;inset-inline-start:-7px;top:5px;width:12px;height:12px;border-radius:50%;background:var(--tc)}.miniTc__vt b,.miniTc__vt small{display:block}.miniTc__vt small{color:#7a6f55}'
            . '.miniTc details .miniTc__in{border:0;border-radius:0}.miniTc details summary{cursor:pointer;list-style:none;display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:10px 12px}.miniTc details summary::-webkit-details-marker{display:none}'
            . '.miniTc details summary>b{color:var(--tc)}.miniTc details summary i{font-style:normal;font-size:.85em;color:var(--tc);margin-inline-start:auto}.miniTc details[open] summary{border-bottom:1px solid #eee7d6}'
            . '.miniTc__pills{display:flex;flex-wrap:wrap;gap:6px}.miniTc__pills span{display:inline-flex;align-items:center;gap:5px;border:1px solid #e1dccd;border-radius:20px;padding:2px 10px;font-size:.85em}'
            . '.miniTc svg{width:16px;height:16px;fill:none;stroke:var(--tc);stroke-width:2;flex:none}'
            . '.miniTc__note{display:flex;gap:10px;align-items:flex-start;border:1px solid #e1dccd;border-radius:12px;padding:12px 14px;background:#fbfaf6;color:#4c4636}.miniTc--note svg{width:22px;height:22px;margin-top:2px}.miniTc--note p{margin:0}'
            . '.item.miniTc__admW{padding-top:0;padding-bottom:0}.miniTc__adm{font-size:.82em;color:#8a6d0f;background:#fff8e1;border:1px dashed #c9a227;border-radius:8px;padding:4px 10px;margin:.4em 0 1.2em}'
            . '@media(max-width:560px){.miniTc__tl{flex-direction:column;gap:6px;padding:12px 14px}.miniTc ol.miniTc__tl>li{text-align:start!important;padding:0;padding-inline-start:20px}.miniTc__tl li::before{inset-inline-start:0;top:4px}.miniTc__tl li+li::after{display:none}.miniTc__gap{position:static;display:inline;width:auto;margin-inline-start:6px}}';
    }

    /* ------------------------------------------------------------------ PKP's Publication Facts Label */

    public static function pflState(int $cid): ?array
    {
        try {
            $rows = DB::table('plugin_settings')->where('plugin_name', 'pflplugin')->where('context_id', $cid)->pluck('setting_value', 'setting_name')->all();
        } catch (\Throwable $e) {
            return null;
        }
        if (!$rows && !is_dir(\PKP\core\Core::getBaseDir() . '/plugins/generic/pflPlugin')) {
            return null;
        }
        return ['enabled' => (string) ($rows['enabled'] ?? '') === '1', 's' => $rows];
    }

    /** Settings taken over from PKP's label. */
    public static function fromPfl(array $c, array $s): array
    {
        if (!empty($s['dateStart']) && ($t = strtotime((string) $s['dateStart']))) {
            $c['ref'] = 'sub';
            $c['start'] = date('Y-m', $t);
        }
        foreach (['includeDoaj' => 'doaj', 'includeScholar' => 'scholar', 'includeLatindex' => 'latindex', 'includeMedline' => 'medline'] as $k => $p) {
            if ((string) ($s[$k] ?? '') === '1' && !in_array($p, $c['idx'], true)) {
                $c['idx'][] = $p;
            }
        }
        foreach (['scopusUrl' => 'scopus', 'wosUrl' => 'wos'] as $k => $p) {
            if (!empty($s[$k]) && preg_match('#^https?://#i', (string) $s[$k])) {
                $c['idxUrl'][$p] = (string) $s[$k];
                if (!in_array($p, $c['idx'], true)) {
                    $c['idx'][] = $p;
                }
            }
        }
        if (!empty($s['academicSociety']) && $c['society'] === '') {
            $c['society'] = (string) $s['academicSociety'];
            $c['societyUrl'] = (string) ($s['academicSocietyUrl'] ?? '');
        }
        return self::clean($c);
    }
}
