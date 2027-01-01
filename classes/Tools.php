<?php

/**
 * @file plugins/generic/miniManager/classes/Tools.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class Tools
 *
 * The tools: the setting that turns each on, its page, and what the first page says of it.
 *
 * The first five take the place of older plugins (OldPlugins::REPLACES) and say what was wrong there («was», «now»); the others say what they give.
 *
 * The figures were measured by us with each old plugin alone on a test site: OJS 3.4.0-13, about 2,000 articles, one reader at a time;
 * the article page by itself takes 0.04 seconds there. Where a plugin hardly slowed the page, the text says so.
 */

namespace APP\plugins\generic\miniManager\classes;

class Tools
{
    /** Tool => flag, page, class, icon, more (tools of the full manager that go further), and texts [English, Arabic]. */
    public const ALL = [
        'related_articles' => ['flag' => 'relOn', 'page' => 'related', 'class' => RelatedArticles::class, 'icon' => 'layers', 'more' => ['cite', 'quick_publish', 'insights'],
            'line' => ['More papers of the same authors, and papers on the same subject, under every article.', 'بحوث أخرى للمؤلفين أنفسهم، وبحوث في الموضوع نفسه، تحت كل بحث.'],
            'was' => ['They search the whole journal each time somebody opens an article. We measured 2.6 seconds more for similar articles and 0.25 seconds for the same authors.', 'تبحثان في المجلة كلها كلما فُتح بحث. قسنا 2.6 ثانية إضافية للبحوث المشابهة، و0.25 ثانية لبحوث المؤلف.'],
            'now' => ['The lists are prepared beforehand in the background, and the page only reads them. We could measure no delay.', 'تُحضَّر القوائم مسبقًا في الخلفية، والصفحة تقرؤها فقط. لم نجد تأخيرًا يمكن قياسه.']],
        'keyword_cloud' => ['flag' => 'kwOn', 'page' => 'keywords', 'class' => KeywordCloud::class, 'icon' => 'grid', 'more' => ['arabic_search', 'indexing', 'bilingual_meta'],
            'line' => ['The words that your articles use most, in the sidebar. A word leads to its articles.', 'أكثر كلمات بحوثك ورودًا في الشريط الجانبي، وكل كلمة تقود إلى بحوثها.'],
            'was' => ['It reads the keywords article by article while the reader waits: 2 seconds at the first visit, and over 4 seconds at every visit when the journal has no keywords in the language of the page.', 'تقرأ الكلمات بحثًا بحثًا والقارئ ينتظر: ثانيتان عند أول زيارة، وأكثر من 4 ثوانٍ في كل زيارة إذا خلت المجلة من كلمات بلغة الصفحة.'],
            'now' => ['One question counts the words of the whole journal, once a day and after you publish.', 'سؤال واحد لقاعدة البيانات يعدّ كلمات المجلة كلها، مرة في اليوم وبعد كل نشر.']],
        'citation_formats' => ['flag' => 'hcOn', 'page' => 'howcite', 'class' => HowToCite::class, 'icon' => 'copy', 'more' => ['reference_style', 'citation_integrity'],
            'line' => ['The reader chooses the style, copies the citation, or takes it to Zotero and EndNote.', 'يختار القارئ النمط، وينسخ الاستشهاد أو يأخذه إلى Zotero وEndNote.'],
            'was' => ['It hardly slows the page (0.02 seconds), but puts about 24 addresses into every article. Search robots open them one by one, and each is made anew.', 'أثرها في سرعة الصفحة صغير (0.02 ثانية)، لكنها تضع في كل بحث نحو 24 عنوانًا تفتحها روبوتات البحث واحدًا واحدًا، ويُصنع كل منها من جديد.'],
            'now' => ['Each citation is written once and kept, and the page has no extra addresses.', 'يُكتب كل استشهاد مرة واحدة ويُحفظ، ولا عناوين إضافية في الصفحة.']],
        'reference_links' => ['flag' => 'rlOn', 'page' => 'reflinks', 'class' => ReferenceLinks::class, 'icon' => 'route', 'more' => ['ref_check', 'retract_watch', 'doi_doctor'],
            'line' => ['A DOI link after every reference, and the references sent to Crossref with the article.', 'رابط DOI بعد كل مصدر، وإرسال المصادر إلى Crossref مع البحث.'],
            'was' => ['It is not slow (0.02 seconds). But links come only after a deposit with the Crossref password of the journal, and a wrong link cannot be taken away.', 'ليست بطيئة (0.02 ثانية)، لكن الروابط لا تأتي إلا بعد إيداع البحث بكلمة مرور المجلة في Crossref، ولا يمكن إزالة رابط خاطئ.'],
            'now' => ['Links are found in the background without a password, and one click removes a wrong one for good.', 'تُجمع الروابط في الخلفية بلا كلمة مرور، وضغطة واحدة تزيل الرابط الخاطئ نهائيًا.']],
        'transparency_card' => ['flag' => 'tcOn', 'page' => 'transparency', 'class' => TransparencyCard::class, 'icon' => 'eye', 'more' => ['article_dates', 'public_metrics', 'integrity_signals'],
            'line' => ['How the article went through the journal: dates, reviewers, rounds and declarations.', 'كيف مرّ البحث بالمجلة: التواريخ والمحكّمون والجولات والإقرارات.'],
            'was' => ['It depends on a server outside your site: when that server did not answer and the kept copy was older than a day, the article page itself failed in our test (version 1.1.1.4).', 'تعتمد على خادم خارج موقعك: في اختبارنا (الإصدار 1.1.1.4) تعطلت صفحة البحث نفسها حين لم يستجب ذلك الخادم وكانت النسخة المحفوظة أقدم من يوم.'],
            'now' => ['Everything comes from the records of your own journal, and you choose which articles show the card.', 'كل شيء من سجلات مجلتك نفسها، وأنت تختار البحوث التي تظهر عليها البطاقة.']],
        PdfReader::TOOL => ['flag' => PdfReader::FLAG, 'page' => 'reader', 'class' => PdfReader::class, 'icon' => 'book', 'more' => ['fulltext_html', 'styled_pdf', 'file_doctor'],
            'line' => ['The paper shows in the article page itself. Nobody has to download it or leave the page.', 'يظهر البحث في صفحته نفسها، فلا يحتاج القارئ إلى تنزيله أو مغادرة الصفحة.'],
            'gives' => [['Search inside the paper, in Arabic too', 'بحث داخل الملف، وبالعربية أيضًا'], ['Zoom, small pages and full screen', 'تكبير وصفحات مصغّرة وملء للشاشة'], ['Fits telephones', 'يناسب الهاتف'], ['The file loads when the reader comes near it, and the page opens as quickly as before', 'يُحمَّل الملف حين يقترب القارئ منه، فتُفتح الصفحة بسرعتها المعتادة']]],
        Accessibility::TOOL => ['flag' => Accessibility::FLAG, 'page' => 'access', 'class' => Accessibility::class, 'icon' => 'users', 'more' => ['arabic_search', 'ui_translation', 'privacy_tools'],
            'line' => ['A button on every page for readers who see, read or move with difficulty, and a check of your pages.', 'زر في كل صفحة لمن يجد صعوبة في الرؤية أو القراءة أو الحركة، وفحص لصفحات مجلتك.'],
            'gives' => [['Larger text, high contrast, a reading guide', 'تكبير النص وتباين عالٍ ودليل للقراءة'], ['A public accessibility statement', 'بيان عام لإمكانية الوصول'], ['A check that says what to repair and where', 'فحص يقول ما يجب إصلاحه وأين'], ['Small faults of the page repaired by themselves', 'إصلاح تلقائي لعيوب صغيرة في الصفحة']]],
        Highlights::TOOL => ['flag' => Highlights::FLAG, 'page' => 'highlights', 'class' => Highlights::class, 'icon' => 'bulb', 'more' => ['quick_publish', 'bilingual_meta', 'pre_pub'], 'plain' => true,
            'line' => ['Three to five short points with the main findings, above the abstract.', 'من ثلاث إلى خمس نقاط قصيرة بأهم النتائج، فوق الخلاصة.'],
            'gives' => [['The author writes them when submitting', 'يكتبها المؤلف عند تقديم البحث'], ['The editor can correct them', 'ويستطيع المحرر تعديلها'], ['In each language of the journal', 'بكل لغات المجلة'], ['Nothing changes for articles without them', 'ولا يتغير شيء في البحوث التي لا نقاط لها']]],
        CrossrefReady::TOOL => ['flag' => CrossrefReady::FLAG, 'page' => 'crossref', 'class' => CrossrefReady::class, 'icon' => 'check', 'more' => ['doi_doctor', 'indexing', 'pre_pub'], 'plain' => true,
            'line' => ['Shows what each article lacks before you register its DOI.', 'تعرض ما ينقص كل بحث قبل أن تسجّل معرّف DOI له.'],
            'gives' => [['Errors that make Crossref refuse the deposit', 'الأخطاء التي تجعل Crossref يرفض الإيداع'], ['Advice for a richer record', 'نصائح تجعل السجل أغنى'], ['The settings of the journal too', 'وإعدادات المجلة أيضًا'], ['It only reads, and sends nothing', 'تقرأ فقط ولا ترسل شيئًا']]],
        Affiliations::TOOL => ['flag' => Affiliations::FLAG, 'page' => 'affiliations', 'class' => Affiliations::class, 'icon' => 'idcard', 'more' => ['authors_record', 'coauthor_confirm', 'dup_accounts'], 'plain' => true,
            'line' => ['Offers the right name of the university while the author types it.', 'تقترح الاسم الصحيح للجامعة بينما يكتبه المؤلف.'],
            'gives' => [['Names from ROR, the registry of research institutions', 'أسماء من ROR، سجل المؤسسات البحثية'], ['One spelling for each institution', 'كتابة واحدة لكل مؤسسة'], ['Arabic names where ROR has them', 'أسماء عربية حيث توجد في السجل'], ['Any other name can still be typed', 'ويمكن دائمًا كتابة أي اسم آخر']]],
    ];

    /** Seconds that an old plugin added to an article page, for the bars: [name, seconds, note in English, in Arabic]. */
    public const MEASURED = [
        ['Keyword Cloud', 4.3, 'no keywords in the language of the page', 'لا كلمات مفتاحية بلغة الصفحة'],
        ['Recommend Similar Articles', 2.6, '', ''],
        ['Recommend Articles by Author', 0.25, '', ''],
    ];
}
