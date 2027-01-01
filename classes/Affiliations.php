<?php

/**
 * @file plugins/generic/miniManager/classes/Affiliations.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class Affiliations
 *
 * Affiliation suggestions: while somebody types the name of an institution, names from ROR (the Research Organization Registry) are offered.
 * The browser of the one who types asks api.ror.org; the typed text is sent, ROR also sees the address of the site (not of the page), and nothing goes through the server of the journal.
 */

namespace APP\plugins\generic\miniManager\classes;

class Affiliations
{
    public const TOOL = 'ror_lookup';
    public const FLAG = 'rorOn';

    private const S = [
        'title' => ['Affiliation suggestions', 'اقتراح اسم المؤسسة'],
        'foot' => ['Suggestions from the Research Organization Registry (ROR). What you type here is sent to api.ror.org.', 'الاقتراحات من سجل المؤسسات البحثية ROR، وما تكتبه هنا يُرسل إلى api.ror.org.'],
        'lead' => ['Nothing has to be set. From the third letter on, a list of institutions opens under the field “Affiliation”, and the chosen name is written in full. Any other name can still be typed.',
            'لا تحتاج هذه الأداة إلى إعداد. بعد الحرف الثالث تُفتح تحت حقل «الانتماء» قائمة بأسماء المؤسسات، ويُكتب الاسم المختار كاملًا. ويمكن دائمًا كتابة أي اسم آخر.'],
        'w34' => ['It works when registering, in the profile, and in the form of each contributor.', 'تعمل عند التسجيل، وفي الملف الشخصي، وفي نموذج كل مساهم.'],
        'w35' => ['It works when registering and in the profile. In the form of each contributor OJS 3.5 has such a list of its own, which stays as it is.', 'تعمل عند التسجيل وفي الملف الشخصي. أما نموذج المساهم ففي OJS 3.5 قائمة خاصة به، وتبقى كما هي.'],
        'try' => ['Try it here', 'جرّبها هنا'], 'lab' => ['Affiliation', 'الانتماء'], 'ph' => ['for example: Tikrit', 'مثلًا: جامعة تكريت'],
        'fail' => ['ROR did not answer. The field goes on working as before.', 'لم يستجب سجل ROR، ويبقى الحقل يعمل كالمعتاد.'], 'none' => ['ROR knows no such name.', 'لا يوجد هذا الاسم في سجل ROR.'],
        'why' => ['One spelling for each institution helps Scopus, Web of Science and Crossref count the papers of a university together.', 'كتابة اسم المؤسسة بصورة واحدة تساعد Scopus وWeb of Science وCrossref على جمع بحوث الجامعة الواحدة معًا.'],
        'priv' => ['What is typed in this field goes from the browser of the user to api.ror.org, a free service without a sign-in. The list says so each time it opens. You may want to add a line to the privacy statement of the journal.',
            'ما يُكتب في هذا الحقل يذهب من متصفح المستخدم إلى api.ror.org، وهي خدمة مجانية بلا تسجيل. وتقول القائمة ذلك كلما فُتحت. وقد ترغب في إضافة سطر عنها إلى بيان الخصوصية في مجلتك.'],
        'ar' => ['ROR has an Arabic name for many institutions, but not for all. When the field is Arabic and there is none, the English name is offered.', 'في سجل ROR اسم عربي لمؤسسات كثيرة، لا لجميعها. فإن كان الحقل عربيًا ولم يوجد اسم عربي عُرض الاسم الإنكليزي.'],
    ];

    private static function t(string $k): string
    {
        return self::S[$k][Ui::ar() ? 1 : 0];
    }

    public static function on($plugin): bool
    {
        return Ui::on($plugin, self::FLAG);
    }

    public static function register($plugin, bool $bg): void
    {
        Safe::add('TemplateManager::display', function ($hook, $args) use ($plugin) {
            static $done = false;
            if (!$done && !str_starts_with((string) ($args[1] ?? ''), 'controllers/')) {
                $done = true;
                self::assets($plugin, $args[0]);
            }
            return false;
        });
    }

    private static function assets($plugin, $tm): void
    {
        $p = $plugin->getPluginPath();
        $base = \APP\core\Application::get()->getRequest()->getBaseUrl() . '/' . $p;
        $c = ['contexts' => ['backend', 'frontend']];
        $words = ['foot' => self::t('foot'), 'fail' => self::t('fail'), 'none' => self::t('none')];
        $tm->addStyleSheet('miniRor', $base . '/css/ror.css?v=' . @filemtime($p . '/css/ror.css'), $c);
        $tm->addJavaScript('miniRorCfg', 'window.MINI_ROR=' . json_encode($words, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';', $c + ['inline' => true]);
        $tm->addJavaScript('miniRor', $base . '/js/ror.js?v=' . @filemtime($p . '/js/ror.js'), $c);
    }

    public static function title(): string
    {
        return self::t('title');
    }

    public static function body(): string
    {
        $T = fn ($k) => Ui::h(self::t($k));
        return '<div class="miniRelA"><p class="miniEd__lead">' . $T('lead') . '</p><p>' . $T(Compat::is35() ? 'w35' : 'w34') . '</p><div class="miniRor__try"><label for="miniTryAffiliation">' . $T('try') . '</label><input type="text" id="miniTryAffiliation" autocomplete="off" placeholder="' . $T('ph') . '"></div>'
            . '<p class="miniEd__muted">' . $T('why') . '</p><p class="miniEd__muted">' . $T('ar') . '</p><p class="miniEd__muted">' . $T('priv') . '</p></div>';
    }
}
