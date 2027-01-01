<?php

/**
 * @file plugins/generic/miniManager/classes/FirstPage.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class FirstPage
 *
 * The first page of the plugin, in three tabs: the free tools, the full manager (words and pictures kept in this plugin; nothing is loaded
 * from outside, nothing is sent), and about.
 */

namespace APP\plugins\generic\miniManager\classes;

class FirstPage
{
    /** Where a journal asks for the full manager. */
    private const ASK = 'https://wa.me/9647708450730';
    private const NUMBER = '+964 770 845 0730';

    private const S = [
        'sub' => ['Ten light tools for your journal. Five of them take the place of six older plugins.', 'عشر أدوات خفيفة لمجلتك، خمس منها بديلة عن ست إضافات قديمة.'],
        'free' => ['Free tools', 'الأدوات المجانية'], 'full' => ['The full manager', 'المدير الكامل'], 'about' => ['About', 'عن الإضافة'],
        // why
        'w.h' => ['Why replace the old plugins?', 'لماذا نستبدل الإضافات القديمة؟'],
        'w.p' => ['These plugins served journals for years, but some of them do their whole work while the reader waits, and the wait grows with the archive. The tools here do it once, mostly in the background, and keep the result for every reader.',
            'خدمت هذه الإضافات المجلات سنوات، لكن بعضها يقوم بعمله كله والقارئ ينتظر، ويطول الانتظار كلما كبر الأرشيف. الأدوات هنا تنجزه مرة واحدة، وأغلبه في الخلفية، وتحفظ النتيجة لكل القرّاء.'],
        'w.b' => ['Seconds added to one article page', 'الثواني المضافة إلى فتح صفحة بحث واحدة'], 'w.s' => ['{n} s', '{n} ث'], 'w.mini' => ['Mini Manager, the tools that replace them', 'أدوات مني منجر البديلة'], 'w.none' => ['no delay we could measure', 'لا تأخير يمكن قياسه'],
        'w.c' => ['Our own measurement, each plugin alone: a test site with OJS 3.4.0-13 and about 2,000 articles, where the page itself takes 0.04 seconds. Your figures depend on your archive and your server.',
            'قياسنا نحن، وكل إضافة وحدها: موقع اختبار بإصدار OJS 3.4.0-13 فيه نحو 2,000 بحث، وصفحة البحث نفسها تستغرق 0.04 ثانية. تختلف الأرقام عندك بحسب أرشيفك وخادمك.'],
        // the settings of a tool, opened under it on this page
        'p.load' => ['Opening the settings…', 'تُفتح الإعدادات…'], 'p.close' => ['Close the settings', 'إغلاق الإعدادات'], 'p.saved' => ['Saved.', 'حُفظت الإعدادات.'],
        'p.ask' => ['Your changes are not saved yet.', 'لم تُحفظ تغييراتك بعد.'], 'p.save' => ['Save', 'حفظ'], 'p.drop' => ['Go on without saving', 'المتابعة دون حفظ'], 'p.stay' => ['Back to the settings', 'العودة إلى الإعدادات'],
        'p.lost' => ['Nothing was saved: your sign-in has ended, or this page was open for too long. Load the page again, then change the settings once more.', 'لم يُحفظ شيء: انتهى تسجيل دخولك، أو بقيت الصفحة مفتوحة مدة طويلة. أعد تحميل الصفحة ثم غيّر الإعدادات من جديد.'],
        'p.work' => ['The work goes on. Keep this page open.', 'العمل مستمر، فأبقِ هذه الصفحة مفتوحة.'], 'p.done' => ['The work has finished. The settings show the result.', 'انتهى العمل، والنتيجة في الإعدادات.'],
        // the note: the old plugins have to be turned off
        'n.h' => ['Turn the old plugins off', 'يجب إلغاء تفعيل الإضافات القديمة'],
        'n.p' => ['When a tool here is on, turn off the old plugin that it replaces. With both on, readers may see the same thing twice, and the old plugin goes on working in every article page.', 'حين تشغّل أداة هنا، ألغِ تفعيل الإضافة القديمة التي تحل محلها. إن بقيت الاثنتان فقد يرى القارئ الشيء مرتين، وتبقى القديمة تعمل في كل صفحة بحث.'],
        'n.raw' => ['', 'لا اسم عربيًا لها، فقد تراها في القائمة هكذا: {t}'],
        'n.for' => ['replaced by: {t}', 'بديلها: {t}'], 'n.on' => ['Still on', 'ما زالت تعمل'], 'n.off' => ['Off', 'متوقفة'], 'n.none' => ['Not installed', 'غير منصّبة'],
        'n.how' => ['How to turn one off', 'طريقة إلغاء التفعيل'],
        'n.how1' => ['In the menu of OJS open Settings, then Website.', 'من قائمة OJS افتح «الإعدادات» ثم «الموقع».'],
        'n.how2' => ['Open the tab Plugins, then Installed Plugins.', 'افتح تبويب «الإضافات» ثم «الإضافات المنصبة».'],
        'n.how3' => ['Find the plugin by its name and clear the tick in its row.', 'ابحث عن الإضافة باسمها وأزل علامة الصح من سطرها.'],
        'n.how4' => ['Press OK in the question that appears.', 'اضغط «تمام» في نافذة التأكيد.'],
        'n.btn' => ['Or quicker: while an old plugin is on, its tool below shows a button that turns it off.', 'والأسرع: ما دامت الإضافة القديمة تعمل، يظهر عند أداتها في الأسفل زر يوقفها.'],
        'n.keep' => ['Leave Crossref Manager Plugin on: it registers your DOIs, and nothing here replaces it.', 'أبقِ «إضافة مدير Crossref» تعمل: فهي تسجّل معرّفات DOI، ولا بديل عنها هنا.'],
        // the ten, at the top
        'g.nav' => ['The tools on this page', 'أدوات هذه الصفحة'], 'g.old' => ['Five tools in place of older plugins', 'خمس أدوات بديلة عن إضافات قديمة'], 'g.new' => ['Five more tools for readers, authors and DOIs', 'خمس أدوات أخرى للقرّاء والمؤلفين ومعرّفات DOI'],
        // one look for the tools on the article page
        'l.h' => ['Designed look', 'الشكل المصمَّم'],
        'l.p' => ['Related articles, citation formats, reference links, the transparency card and highlights appear as one family of cards in the colour of your journal, and the accessibility button takes that colour too. Turn it off for a plain look that takes the style of your theme. The keyword cloud has its own looks in its settings.',
            'تظهر البحوث ذات الصلة وصيغ الاستشهاد وروابط المراجع وبطاقة الشفافية وأبرز النتائج عائلة واحدة من البطاقات بلون مجلتك، ويأخذ زر إمكانية الوصول اللون نفسه. أوقفه إن أردت شكلًا بسيطًا يتبع قالب موقعك. ولسحابة الكلمات أشكالها الخاصة في إعداداتها.'],
        // a tool
        't.old' => ['In place of', 'بديل عن'], 't.was' => ['Before', 'قبل'], 't.now' => ['Here', 'هنا'], 't.set' => ['Settings', 'الإعدادات'], 't.show' => ['Open', 'افتحها'], 't.gives' => ['What it gives', 'ماذا تقدّم'], 't.on' => ['On', 'تعمل'], 't.off' => ['Off', 'متوقفة'],
        't.sw' => ['Turn on or off: {t}', 'تشغيل أو إيقاف: {t}'], 't.more' => ['In the full manager too:', 'وفي المدير الكامل أيضًا:'], 't.ask' => ['To get the full manager, write to us:', 'للحصول على المدير الكامل راسلنا:'], 't.msg' => ['Hello, I would like the full OJS Manager for my journal. I am writing from Mini Manager: {t}', 'السلام عليكم، أرغب في الحصول على المدير الكامل OJS Manager لمجلتي. أكتب من مني منجر: {t}'], 't.fm' => ['The full manager shows it', 'يعرضها المدير الكامل'],
        'o.1' => ['{n} is still on in this journal.', '{n}: ما زالت تعمل في هذه المجلة.'], 'o.2' => ['{n} are still on in this journal.', '{n}: ما زالتا تعملان في هذه المجلة.'],
        'o.why' => ['Turn it off when this tool is on, or readers may see the same thing twice.', 'أوقف القديم حين تعمل هذه الأداة، وإلا فقد يرى القارئ الشيء مرتين.'], 'o.off' => ['Turn off', 'أوقفها'], 'o.off2' => ['Turn both off', 'أوقفهما'], 'o.was' => ['Turned off: {n}.', 'متوقفة: {n}.'], 'o.back' => ['Turn back on', 'أعد تشغيلها'],
        // the full manager beside this plugin
        'b.h' => ['OJS Manager works on this site', 'المدير الكامل يعمل في هذا الموقع'],
        'b.all' => ['It shows all the tools you use, so Mini Manager shows nothing more in this journal. You can turn it off now, and delete it later on the page of plugins.', 'وهو يعرض كل الأدوات التي تستعملها، فلم يعد مني منجر يعرض شيئًا في هذه المجلة. يمكنك إيقافه الآن، ثم حذفه لاحقًا من صفحة الإضافات.'],
        'b.some' => ['These still come from Mini Manager: {t}. Turn each on in the full manager when you like; it then stands aside here by itself, and readers never see it twice.', 'ما زالت هذه الأدوات من مني منجر: {t}. شغّل كلًا منها في المدير الكامل متى شئت، فتتوقف هنا وحدها، ولا يراها القارئ مرتين.'],
        'b.cloud' => ['For the keyword cloud, also put the block of the full manager in the sidebar.', 'ولسحابة الكلمات ضع أيضًا مربع المدير الكامل في الشريط الجانبي.'],
        'b.go' => ['Turn Mini Manager off in this journal', 'أوقف مني منجر في هذه المجلة'],
        // the full manager
        'f.h' => ['{n} tools for your journal in one place', '{n} أداة لمجلتك في مكان واحد'],
        'f.p' => ['Mini Manager is a small part of OJS Manager. The full manager protects and updates the site, checks manuscripts and publishes issues, in Arabic and English.', 'مني منجر جزء صغير من OJS Manager. المدير الكامل يحمي الموقع ويحدّثه، ويدقق البحوث، وينشر الأعداد، بالعربية والإنكليزية.'],
        'f.ask' => ['Ask for the full manager', 'اطلب المدير الكامل'], 'f.see' => ['See the pictures', 'شاهد الصور'], 'f.more' => ['Details and pictures', 'الشرح والصور'], 'f.here' => ['Free here', 'مجانية هنا'],
        'f.priv' => ['This page is stored in the plugin and sends nothing to anyone. Readers and authors never see it.', 'هذه الصفحة محفوظة داخل الإضافة ولا ترسل شيئًا إلى أحد، ولا يراها القرّاء ولا المؤلفون.'],
        'f.hide' => ['Hide this page', 'أخفِ هذه الصفحة'], 'f.not' => ['These tools are part of the full manager, not of this plugin.', 'هذه الأدوات في المدير الكامل وليست في هذه الإضافة.'], 'f.some' => ['Apart from those marked “Free here”, these tools are part of the full manager, not of this plugin.', 'عدا ما كُتب عليه «مجانية هنا»، هذه الأدوات في المدير الكامل وليست في هذه الإضافة.'],
        'f.wa' => ['WhatsApp', 'واتساب'],
        'f.all' => ['All groups', 'كل المجموعات'], 'f.pics' => ['The pictures are drawings with sample data, not screenshots.', 'الصور رسوم توضيحية ببيانات تجريبية، وليست لقطات من الشاشة.'],
        'n.1' => ['1 tool', 'أداة واحدة'], 'n.few' => ['{n} tools', '{n} أدوات'], 'n.many' => ['{n} tools', '{n} أداة'],
        // about
        'a.what' => ['What it is', 'ما هي'], 'a.what_p' => ['Mini Manager {v} for OJS 3.4 and 3.5, in English and Arabic. Free software under the GNU General Public License, version 3.', 'مني منجر {v} لنظام OJS 3.4 و3.5، بالعربية والإنكليزية. برنامج حر برخصة GNU العمومية، الإصدار 3.'],
        'a.by' => ['Developed by Dr. Aziz I. Abdulla.', 'تطوير الدكتور عزيز ابراهيم عبدالله.'],
        'a.out' => ['What leaves your site', 'ما يخرج من موقعك'], 'a.out_p' => ['Two tools ask an outside service. “Reference links” sends the text of a reference, and the contact address of the journal, to api.crossref.org to find its DOI, and the DOI of the article itself, if it has one, to read the references that Crossref holds; you can switch that off in its settings. It also adds the references to the deposits that OJS sends to Crossref; this has a switch of its own there. “Affiliation suggestions” sends what somebody types in an affiliation field from their browser to api.ror.org, which also sees the address of your site, but not of the page. The other tools ask nobody outside. What Mini Manager itself tells its authors stands on the card “What Mini Manager tells its authors”, with a button to stop it.',
            'أداتان تسألان خدمة خارجية. «روابط المصادر» ترسل نص المصدر وبريد الاتصال بالمجلة إلى api.crossref.org لتجد رابط DOI، وترسل رقم DOI للبحث نفسه إن وُجد لتقرأ المصادر المحفوظة لدى Crossref، ويمكنك إيقاف ذلك من إعداداتها. وهي تضيف المصادر إلى ما يودعه OJS لدى Crossref، ولهذا مفتاح مستقل هناك. و«اقتراح اسم المؤسسة» ترسل ما يُكتب في حقل الانتماء من متصفح المستخدم إلى api.ror.org، وهو يرى أيضًا عنوان موقعك دون عنوان الصفحة. وبقية الأدوات لا تسأل أحدًا في الخارج. وما يرسله مني منجر نفسه إلينا مكتوب في بطاقة «ما يخبرنا به مني منجر»، ومعه زر لإيقافه.'],
        'a.up' => ['Moving to the full manager', 'الانتقال إلى المدير الكامل'],
        'a.up1' => ['Delete nothing first. Install OJS Manager while Mini Manager goes on working.', 'لا تحذف شيئًا أولًا. ثبّت المدير الكامل ومني منجر يعمل.'],
        'a.up2' => ['Turn your tools on there. Each one that runs there stands aside here by itself, so readers never see it twice. From version 1.137.0 of OJS Manager on, the settings of the five tools that replace older plugins move by themselves. The highlights that authors wrote are found there too; the accessibility settings are typed once more.', 'شغّل أدواتك فيه. كل أداة تعمل هناك تتوقف هنا وحدها، فلا يراها القارئ مرتين. وابتداءً من إصداره 1.137.0 تنتقل وحدها إعدادات الأدوات الخمس البديلة عن الإضافات القديمة. ويجد المدير أيضًا ما كتبه المؤلفون من أبرز النتائج، أما إعدادات إمكانية الوصول فتُكتب فيه مرة أخرى.'],
        'a.up3' => ['Then this page offers a button that turns Mini Manager off. Delete it when you are content.', 'بعدها يظهر في هذه الصفحة زر لإيقاف مني منجر، واحذفه حين تطمئن.'],
        'a.up4' => ['If the full manager is ever removed, the tools here are back at once.', 'وإن أُزيل المدير الكامل يومًا عادت الأدوات هنا فورًا.'],
        'a.show' => ['Show the page of the full manager again', 'أظهر صفحة المدير الكامل من جديد'], 'a.off' => ['Turning Mini Manager off', 'إيقاف مني منجر'], 'a.off_p' => ['Nothing in OJS is changed for good: turn the plugin off, or a tool, and turn the old plugin on again with one button. The links and settings you made are kept.', 'لا يتغير شيء في OJS تغييرًا دائمًا: أوقف الإضافة أو إحدى أدواتها، وأعد تشغيل الإضافة القديمة بزر واحد. وتبقى الروابط والإعدادات التي عملتها محفوظة.'],
        // answers
        's.is_on' => ['It is on.', 'شُغّلت.'], 's.is_off' => ['It is off.', 'أُوقفت.'], 's.old_off' => ['The old plugin is off. You can turn it back on here.', 'أُوقفت الإضافة القديمة. يمكنك إعادة تشغيلها من هنا.'], 's.old_on' => ['The old plugin is on again.', 'عادت الإضافة القديمة إلى العمل.'],
        's.look_on' => ['The designed look is on.', 'شُغّل الشكل المصمَّم.'], 's.look_off' => ['The plain look is back.', 'عاد الشكل البسيط.'],
        's.rp_yes' => ['Thank you. The report is on its way.', 'شكرًا لك. التقرير في طريقه إلينا.'], 's.rp_no' => ['Only the count is sent.', 'يُرسل العدّ فقط.'],
        's.rp_stop' => ['Nothing is sent from this journal any more.', 'لن يُرسل شيء من هذه المجلة بعد الآن.'], 's.rp_start' => ['The journal takes part in the count again.', 'عادت المجلة إلى المشاركة في العدّ.'],
        's.hidden' => ['The page is hidden. You can bring it back here.', 'أُخفيت الصفحة. يمكنك إعادتها من هنا.'], 's.shown' => ['The page is back.', 'عادت الصفحة.'], 's.stale' => ['Nothing was changed: the page was open for too long. Try again.', 'لم يتغير شيء: بقيت الصفحة مفتوحة مدة طويلة. حاول مرة أخرى.'],
    ];

    private static bool $ar = false;
    /** What the last press did, by the id of its card. */
    private static array $said = [];

    private static function t(string $k, array $a = []): string
    {
        $s = self::S[$k][self::$ar ? 1 : 0];
        foreach ($a as $x => $v) {
            $s = str_replace('{' . $x . '}', (string) $v, $s);
        }
        return $s;
    }

    /** Escaped, with the runs of Latin words in an Arabic text held together. */
    public static function x(string $s): string
    {
        $s = Ui::h($s);
        return self::$ar ? (string) preg_replace('/(?<![&\w#;])[A-Za-z](?:[\w.\-]*\w)?(?: [A-Za-z0-9](?:[\w.\-]*\w)?)*/', '<bdi>$0</bdi>', $s) : $s;
    }

    public static function html($plugin, $request, int $cid, bool $ar): string
    {
        self::$ar = $ar;
        Safe::run('report', fn () => Reports::moved($plugin, $cid));
        $here = FullManager::here();
        $hidden = $here || (string) $plugin->getSetting($cid, 'hideFull') === '1';
        $tab = (string) (is_string($v = $request->getUserVar('tab')) ? $v : '');
        $tab = $tab === 'about' || ($tab === 'full' && !$hidden) ? $tab : 'free';
        $csrf = '<input type="hidden" name="csrfToken" value="' . Ui::h(Compat::csrfToken($request)) . '">';
        $say = $request->getUserVar('say');
        $post = Ui::h($plugin->url($request));
        $words = [];
        foreach (['load', 'close', 'saved', 'ask', 'save', 'drop', 'stay', 'work', 'done', 'lost'] as $k) {
            $words[$k] = self::t('p.' . $k);
        }
        $o = '<div class="miniH" dir="' . ($ar ? 'rtl' : 'ltr') . '" data-words="' . Ui::h(json_encode($words, JSON_UNESCAPED_UNICODE)) . '"><header class="miniH__hd"><span class="miniH__logo">' . Ui::icon('bulb') . '</span><div><h1>' . Ui::h(__('plugins.generic.miniManager.displayName')) . '</h1><p>' . self::x(self::t('sub')) . '</p></div></header><nav class="miniH__tabs">';
        foreach ($hidden ? ['free', 'about'] : ['free', 'full', 'about'] as $k) {
            $o .= '<a href="' . Ui::h($plugin->url($request, null, ['tab' => $k])) . '"' . ($k === $tab ? ' class="on" aria-current="page"' : '') . '>' . Ui::h(self::t($k)) . '</a>';
        }
        // the answer stands in the card that was pressed; for everything else above
        $say = is_string($say) && isset(self::S['s.' . $say]) ? $say : '';
        $at = is_string($v = $request->getUserVar('tool')) && isset(Tools::ALL[$v]) ? $v : ($say === 'look_on' || $say === 'look_off' ? 'look' : '');
        self::$said = $say !== '' && $at !== '' && $tab === 'free' ? [$at => '<p role="status" class="miniP__say' . ($say === 'stale' ? ' is-err' : '') . '">' . self::x(self::t('s.' . $say)) . '</p>'] : [];
        $o .= '</nav>' . ($say !== '' && !self::$said ? '<p role="status" class="miniEd__' . ($say === 'stale' ? 'err' : 'ok') . '">' . self::x(self::t('s.' . $say)) . '</p>' : '');
        return $o . ($tab === 'free' ? self::free($plugin, $request, $cid, $csrf, $post, $here) : ($tab === 'full' ? self::full($plugin, $request, $csrf, $post) : self::about($plugin, $csrf, $post, $hidden && !$here, Reports::open($cid) ? '' : Reports::card($plugin, $request, $cid, $csrf, $post, self::tools(), true)))) . '</div>';
    }

    // ---------------------------------------------------------------- the free tools

    private static function free($plugin, $request, int $cid, string $csrf, string $post, bool $here): string
    {
        $i = self::$ar ? 1 : 0;
        $full = self::tools();
        $on = array_filter(Tools::ALL, fn ($t) => Ui::on($plugin, $t['flag'], $cid));
        $left = array_filter(array_keys($on), fn ($id) => !$here || !FullManager::runs($id));
        $o = '';
        if ($here) {
            $o .= '<form method="post" action="' . $post . '" class="miniH__card miniH__here">' . $csrf . '<h2>' . self::x(self::t('b.h')) . '</h2><p>'
                . self::x($left ? self::t('b.some', ['t' => implode(self::$ar ? '، ' : ', ', array_map(fn ($id) => $full[$id][$i], $left))]) . (in_array(KeywordCloud::TOOL, $left, true) ? ' ' . self::t('b.cloud') : '') : self::t('b.all')) . '</p>'
                . ($left ? '' : '<button class="miniH__btn is-main" name="act" value="leave">' . self::x(self::t('b.go')) . '</button>') . '</form>';
        }
        $o .= '<nav class="miniH__jump" aria-label="' . Ui::h(self::t('g.nav')) . '">';
        foreach (Tools::ALL as $id => $t) {
            $o .= '<a href="#' . $id . '"' . (isset($on[$id]) ? ' class="is-on"' : '') . '>' . Ui::icon($t['icon']) . '<span>' . self::x($full[$id][$i]) . '</span><small>' . self::x(self::t(isset($on[$id]) ? 't.on' : 't.off')) . '</small></a>';
        }
        $o .= '</nav>';
        $o .= Reports::open($cid) ? Reports::card($plugin, $request, $cid, $csrf, $post, $full) : '';
        $max = max(array_column(Tools::MEASURED, 1));
        $o .= '<section class="miniH__card miniH__why"><div><h2>' . self::x(self::t('w.h')) . '</h2><p>' . self::x(self::t('w.p')) . '</p>' . self::note($cid, $full) . '</div><div><h3>' . self::x(self::t('w.b')) . '</h3><dl>';
        foreach (Tools::MEASURED as [$name, $sec, $en, $arabic]) {
            $note = self::$ar ? $arabic : $en;
            $o .= '<dt><bdi dir="ltr">' . Ui::h($name) . '</bdi>' . ($note !== '' ? ' <small>(' . self::x($note) . ')</small>' : '') . '</dt><dd><span class="miniH__bar" style="width:' . round(72 * $sec / $max, 1) . '%"></span><b>' . Ui::h(self::t('w.s', ['n' => $sec])) . '</b></dd>';
        }
        $o .= '<dt class="is-now">' . self::x(self::t('w.mini')) . '</dt><dd class="is-now"><span class="miniH__bar" style="width:3px"></span><b>' . self::x(self::t('w.none')) . '</b></dd></dl><p class="miniH__cond">' . self::x(self::t('w.c')) . '</p>' . self::how() . '</div></section>';
        $is = Look::on($plugin, $cid);
        $o .= '<section class="miniH__card miniH__look" id="look"><div class="miniH__top"><span class="miniH__sq">' . Ui::icon('palette') . '</span><div class="miniH__grow"><h2>' . self::x(self::t('l.h')) . '</h2><p>' . self::x(self::t('l.p')) . '</p></div><form method="post" action="' . $post . '">' . $csrf
            . '<button class="miniH__sw" role="switch" aria-checked="' . ($is ? 'true' : 'false') . '" aria-label="' . Ui::h(self::t('t.sw', ['t' => self::t('l.h')])) . '" name="act" value="' . ($is ? 'look_off' : 'look_on') . '"><i></i><span>' . self::x(self::t($is ? 't.on' : 't.off')) . '</span></button></form></div>' . (self::$said['look'] ?? '') . '</section>';
        $part = '';
        foreach (Tools::ALL as $id => $t) {
            $g = isset($t['gives']) ? 'g.new' : 'g.old';
            $o .= $g !== $part ? '<h2 class="miniH__part">' . self::x(self::t($part = $g)) . '</h2>' : '';
            $name = $full[$id][$i];
            $is = isset($on[$id]);
            $aside = $is && $here && !in_array($id, $left, true);
            $o .= '<section class="miniH__card miniH__tool" id="' . $id . '"><div class="miniH__top"><span class="miniH__sq">' . Ui::icon($t['icon']) . '</span><div class="miniH__grow"><h2>' . self::x($name) . '</h2><p>' . self::x($t['line'][$i]) . '</p></div>'
                . ($aside ? '<span class="miniH__tag">' . self::x(self::t('t.fm')) . '</span>' : '')
                . ($is ? '<a class="miniH__btn miniP__open" href="' . Ui::h($plugin->url($request, $t['page'])) . '">' . self::x(self::t(isset($t['plain']) ? 't.show' : 't.set')) . '</a>' : '')
                . '<form method="post" action="' . $post . '">' . $csrf . '<input type="hidden" name="tool" value="' . $id . '"><button class="miniH__sw" role="switch" aria-checked="' . ($is ? 'true' : 'false') . '" aria-label="' . Ui::h(self::t('t.sw', ['t' => $name])) . '" name="act" value="' . ($is ? 'off' : 'on') . '"><i></i><span>' . self::x(self::t($is ? 't.on' : 't.off')) . '</span></button></form></div>' . (self::$said[$id] ?? '');
            if (isset($t['gives'])) {
                $o .= '<div class="miniH__gives"><b>' . self::x(self::t('t.gives')) . '</b><ul>' . implode('', array_map(fn ($g) => '<li>' . self::x($g[$i]) . '</li>', $t['gives'])) . '</ul></div>';
            } else {
                $olds = array_map(fn ($x) => '<bdi dir="ltr">' . Ui::h($x[0]) . '</bdi>', OldPlugins::REPLACES[$id]);
                $o .= '<div class="miniH__ba"><p class="miniH__was"><b>' . self::x(self::t('t.old')) . ' ' . implode(self::$ar ? ' و' : ' and ', $olds) . '</b>' . self::x($t['was'][$i]) . '</p><p class="miniH__now"><b>' . self::x(self::t('t.now')) . '</b>' . self::x($t['now'][$i]) . '</p></div>';
            }
            $names = fn (array $l) => implode(self::$ar ? ' و' : ' and ', array_map(fn ($x) => '<bdi dir="ltr">' . Ui::h($x) . '</bdi>', $l));
            if ($run = OldPlugins::state($id, $cid)) {
                $o .= '<form method="post" action="' . $post . '" class="miniH__old">' . $csrf . '<input type="hidden" name="tool" value="' . $id . '">' . Ui::icon('warn') . '<span>' . str_replace('{n}', $names($run), Ui::h(self::t(count($run) > 1 ? 'o.2' : 'o.1'))) . ' ' . self::x(self::t('o.why'))
                    . '</span><button class="miniH__btn" name="act" value="old_off">' . self::x(self::t(count($run) > 1 ? 'o.off2' : 'o.off')) . '</button></form>';
            } elseif ($off = OldPlugins::state($id, $cid, true)) {
                $o .= '<form method="post" action="' . $post . '" class="miniH__old is-off">' . $csrf . '<input type="hidden" name="tool" value="' . $id . '"><span>' . str_replace('{n}', $names($off), Ui::h(self::t('o.was'))) . '</span><button class="miniH__link" name="act" value="old_on">' . self::x(self::t('o.back')) . '</button></form>';
            }
            $o .= self::pointer($plugin, $request, $id);
            $o .= '</section>';
        }
        return $o;
    }

    /** Always there: which old plugins have to be turned off, under the names that OJS shows, and how. */
    private static function note(int $cid, array $full): string
    {
        $o = '<div class="miniH__note" id="old-plugins"><h3>' . Ui::icon('warn') . self::x(self::t('n.h')) . '</h3><p>' . self::x(self::t('n.p')) . '</p><ul>';
        foreach (OldPlugins::all($cid, self::$ar) as [$tool, $title, $name, $state]) {
            $o .= '<li><span><b><bdi>' . Ui::h($name) . '</bdi></b>' . (self::$ar && !str_contains($name, $title) ? ' <small><bdi dir="ltr">' . Ui::h($title) . '</bdi></small>' : '') . '<small class="is-for">' . self::x(self::t('n.for', ['t' => $full[$tool][self::$ar ? 1 : 0]])) . '</small>' . (self::$ar && $tool === 'transparency_card' ? '<small class="is-for">' . str_replace('{t}', '<bdi dir="ltr">##plugins.generic.pfl.displayName##</bdi>', Ui::h(self::t('n.raw'))) . '</small>' : '') . '</span><i class="is-' . $state . '">' . self::x(self::t('n.' . $state)) . '</i></li>';
        }
        return $o . '</ul></div>';
    }

    /** Beside the names, under the figures. */
    private static function how(): string
    {
        $o = '<div class="miniH__note is-how"><h3>' . self::x(self::t('n.how')) . '</h3><ol>';
        foreach (['n.how1', 'n.how2', 'n.how3', 'n.how4'] as $k) {
            $o .= '<li>' . self::x(self::t($k)) . '</li>';
        }
        return $o . '</ol><p>' . self::x(self::t('n.btn')) . '</p><p>' . self::x(self::t('n.keep')) . '</p></div>';
    }

    // ---------------------------------------------------------------- the full manager

    /** The number written out: also for one who writes from a telephone, or keeps it for later. $about: the tool the letter begins with. */
    private static function wa(string $about = ''): string
    {
        return '<a class="miniH__wa" href="' . self::ASK . ($about !== '' ? '?text=' . rawurlencode(self::t('t.msg', ['t' => $about])) : '') . '" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#25d366" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2z"/><path fill="#fff" d="M8.6 6.9c-.2-.5-.4-.5-.6-.5h-.5c-.2 0-.5.1-.7.3-.3.3-.9.9-.9 2.200s.9 2.500 1.100 2.700c.1.2 1.800 2.900 4.500 3.900 2.200.9 2.700.7 3.200.7.500-.1 1.500-.6 1.700-1.200.2-.6.2-1.100.2-1.200-.1-.1-.3-.2-.5-.3l-1.700-.8c-.3-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1-.3-.1-1.100-.4-2-1.200-.8-.7-1.300-1.500-1.400-1.800-.2-.3 0-.4.1-.5l.4-.5.3-.4v-.4z"/></svg><span>' . self::x(self::t('f.wa')) . '</span> <bdi dir="ltr">' . self::NUMBER . '</bdi></a>';
    }

    /** With every tool, on its card and below its settings: what the full manager adds, and how to ask for it. For managers alone; gone with the page about the full manager. */
    public static function pointer($plugin, $request, string $tool): string
    {
        self::$ar = Ui::ar();
        $i = self::$ar ? 1 : 0;
        if (FullManager::here() || (string) $plugin->getSetting((int) $request->getContext()->getId(), 'hideFull') === '1') {
            return '';
        }
        $full = self::tools();
        return '<div class="miniH__more"><span>' . self::x(self::t('t.more')) . '</span>' . implode('', array_map(fn ($m) => '<a class="miniH__chip" href="' . Ui::h($plugin->url($request, null, ['tab' => 'full', 'g' => $full[$m]['g']])) . '#t-' . $m . '">' . Ui::icon($full[$m]['i']) . '<span>' . self::x($full[$m][$i]) . '</span></a>', Tools::ALL[$tool]['more']))
            . '<p class="miniH__ask">' . self::x(self::t('t.ask')) . ' ' . self::wa($full[$tool][$i]) . '</p></div>';
    }

    private static function groups(): array
    {
        static $g = null;
        return $g ??= require dirname(__DIR__) . '/data/tools.php';
    }

    /** Every tool: id => [name in English, in Arabic, line in English, in Arabic, g: group, i: icon]. */
    private static function tools(): array
    {
        $o = [];
        foreach (self::groups() as $g => $x) {
            foreach ($x[5] as $id => $t) {
                $o[$id] = $t + ['g' => $g, 'i' => $x[0]];
            }
        }
        return $o;
    }

    private static function count(int $n): string
    {
        return self::t($n === 1 ? 'n.1' : ($n > 10 ? 'n.many' : 'n.few'), ['n' => $n]);
    }

    private static function full($plugin, $request, string $csrf, string $post): string
    {
        $i = self::$ar ? 1 : 0;
        $all = self::groups();
        $url = fn (string $g) => Ui::h($plugin->url($request, null, ['tab' => 'full', 'g' => $g]));
        $ask = '<a class="miniH__btn is-gold" href="' . self::ASK . '" target="_blank" rel="noopener noreferrer">' . self::x(self::t('f.ask')) . '</a>';
        $wa = self::wa();
        $free = '<span class="miniH__free">' . self::x(self::t('f.here')) . '</span>';
        $g = $request->getUserVar('g');
        if (is_string($g) && isset($all[$g])) {
            [$icon, $en, $ara, $len, $lar, $tools] = $all[$g];
            $o = '<nav class="miniH__pills"><a href="' . Ui::h($plugin->url($request, null, ['tab' => 'full'])) . '">' . self::x(self::t('f.all')) . '</a>';
            foreach ($all as $k => $x) {
                $o .= '<a href="' . $url($k) . '"' . ($k === $g ? ' class="on" aria-current="page"' : '') . '>' . self::x($x[1 + $i]) . '</a>';
            }
            $o .= '</nav><header class="miniH__hd"><span class="miniH__sq">' . Ui::icon($icon) . '</span><div><h2>' . self::x($i ? $ara : $en) . '</h2><p>' . self::x($i ? $lar : $len) . '</p></div></header><div class="miniH__grid">';
            $mine = 0;
            foreach ($tools as $id => $t) {
                $mine += (int) isset(Tools::ALL[$id]);
                $o .= '<article class="miniH__card miniH__t" id="t-' . $id . '">' . Preview::of($id, (bool) $i) . '<h3>' . self::x($t[$i]) . (isset(Tools::ALL[$id]) ? $free : '') . '</h3><p>' . self::x($t[2 + $i]) . '</p></article>';
            }
            return $o . '</div><div class="miniH__card miniH__foot"><span>' . self::x(self::t($mine ? 'f.some' : 'f.not') . ' ' . self::t('f.pics')) . '</span>' . $wa . $ask . '</div>';
        }
        $n = array_sum(array_map(fn ($x) => count($x[5]), $all));
        $o = '<section class="miniH__hero"><div><h2>' . self::x(self::t('f.h', ['n' => $n])) . '</h2><p>' . self::x(self::t('f.p')) . '</p><p class="miniH__btns">' . $ask . '<a class="miniH__btn is-line" href="' . $url('checks') . '">' . self::x(self::t('f.see')) . '</a></p>' . $wa . '</div><div class="miniH__show">' . Preview::of('home', (bool) $i) . Preview::of('score', (bool) $i) . '</div></section><div class="miniH__cols">';
        foreach ($all as $k => $x) {
            $o .= '<article class="miniH__card miniH__g"><div class="miniH__top"><span class="miniH__sq">' . Ui::icon($x[0]) . '</span><h3>' . self::x($x[1 + $i]) . '</h3><small>' . self::x(self::count(count($x[5]))) . '</small></div><p>' . self::x($x[3 + $i]) . '</p><ul>';
            foreach ($x[5] as $id => $t) {
                $o .= '<li><span>' . self::x($t[$i]) . '</span>' . (isset(Tools::ALL[$id]) ? $free : '') . '</li>';
            }
            $o .= '</ul><a href="' . $url($k) . '">' . self::x(self::t('f.more')) . '</a></article>';
        }
        return $o . '</div><form method="post" action="' . $post . '" class="miniH__card miniH__foot">' . $csrf . Ui::icon('usershield') . '<span>' . self::x(self::t('f.priv')) . '</span><button class="miniH__btn" name="act" value="hide">' . self::x(self::t('f.hide')) . '</button></form>';
    }

    // ---------------------------------------------------------------- about

    private static function about($plugin, string $csrf, string $post, bool $hidden, string $reports): string
    {
        $v = $plugin->getCurrentVersion();
        $box = fn (string $h, string $b) => '<section class="miniH__card miniH__a"><h2>' . self::x(self::t($h)) . '</h2>' . $b . '</section>';
        $p = fn (string $k, array $a = []) => '<p>' . self::x(self::t($k, $a)) . '</p>';
        return $box('a.what', $p('a.what_p', ['v' => $v ? implode('.', array_slice(explode('.', $v->getVersionString()), 0, 3)) : '']) . $p('a.by')) . $box('a.out', $p('a.out_p')) . $reports
            . $box('a.up', '<ol><li>' . self::x(self::t('a.up1')) . '</li><li>' . self::x(self::t('a.up2')) . '</li><li>' . self::x(self::t('a.up3')) . '</li></ol>' . $p('a.up4'))
            . $box('a.off', $p('a.off_p')) . ($hidden ? '<form method="post" action="' . $post . '">' . $csrf . '<button class="miniH__btn" name="act" value="show">' . self::x(self::t('a.show')) . '</button></form>' : '');
    }
}
