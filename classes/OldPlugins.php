<?php

/**
 * @file plugins/generic/miniManager/classes/OldPlugins.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class OldPlugins
 *
 * A tool that takes the place of a plugin: while the old plugin is still on in the journal, the page of the tool says that it has to
 * be turned off, with a button; afterwards it offers the way back.
 *
 * On the page of a tool:  $say = OldPlugins::act('tool_id', $cid, $act, $ar);   (only after the token of the form was checked)
 *                         echo OldPlugins::html('tool_id', $cid, $csrfInput, $ar);
 */

namespace APP\plugins\generic\miniManager\classes;

use PKP\core\Core;

class OldPlugins
{
    /** Tool => the old plugins that do the same work: name => [title, folder, its name in the list of plugins of OJS in English, in Arabic]. */
    public const REPLACES = [
        'related_articles' => ['recommendbyauthorplugin' => ['Recommend Articles by Author', 'generic/recommendByAuthor', 'Recommend Articles by Author', 'أعمال أخرى للمؤلف'], 'recommendbysimilarityplugin' => ['Recommend Similar Articles', 'generic/recommendBySimilarity', 'Recommend Similar Articles', 'التوصية بمؤلفات مشابهة']],
        'keyword_cloud' => ['keywordcloudblockplugin' => ['Keyword Cloud', 'blocks/keywordCloud', 'Keyword Cloud Block', 'كتلة سحابة الكلمات']],
        'citation_formats' => ['citationstylelanguageplugin' => ['Citation Style Language', 'generic/citationStyleLanguage', 'Citation Style Language', 'لغة نمط الاقتباس']],
        'reference_links' => ['crossrefreferencelinkingplugin' => ['Crossref Reference Linking', 'generic/crossrefReferenceLinking', 'Crossref Reference Linking', 'ربط المراجع Crossref']],
        'transparency_card' => ['pflplugin' => ['Publication Facts Label', 'generic/pflPlugin', 'Publication Facts Label plugin', 'Publication Facts Label plugin']],
    ];

    private const S = [
        'h1' => ['Turn the old plugin off', 'أوقف الإضافة القديمة'],
        'h2' => ['Turn the old plugins off', 'أوقف الإضافات القديمة'],
        'on' => ['{n}: still on in this journal, and the tool on this page does the same work. Keep one of them: with both, readers may see the same thing twice, and the old one goes on slowing the pages.',
            '{n}: ما زالت تعمل في هذه المجلة، والأداة في هذه الصفحة تقوم بالعمل نفسه. أبقِ واحدة فقط: مع الاثنتين قد يرى القارئ الشيء مرتين، وتستمر القديمة في إبطاء الصفحات.'],
        'off' => ['Turn off now', 'أوقفها الآن'],
        'was' => ['Old plugin turned off: {n}.', 'إضافة قديمة متوقفة: {n}.'],
        'back' => ['Turn it back on', 'أعد تشغيلها'],
        'did.old_off' => ['Turned off. You can turn it back on here.', 'أُوقفت. يمكنك إعادة تشغيلها من هنا.'],
        'did.old_on' => ['It is on again.', 'عادت إلى العمل.'],
        'sep' => [', ', '، '],
    ];

    private static function t(string $k, bool $ar, string $n = ''): string
    {
        return str_replace('{n}', $n, self::S[$k][$ar ? 1 : 0]);
    }

    /** The old plugins of a tool that are on in the journal; with $off, those that are there and were turned off. Plugin name => its title. */
    public static function state(string $tool, int $cid, bool $off = false): array
    {
        $o = [];
        foreach (self::REPLACES[$tool] ?? [] as $name => [$title, $dir]) {
            if (Compat::getPluginSetting($name, $cid, 'enabled') === ($off ? '0' : '1') && is_dir(Core::getBaseDir() . '/plugins/' . $dir)) {
                $o[$name] = $title;
            }
        }
        return $o;
    }

    /** Every old plugin, for the note on the first page: [tool, title, name in the list of OJS, 'on' | 'off' | 'none' (not on this site)]. */
    public static function all(int $cid, bool $ar): array
    {
        $o = [];
        foreach (self::REPLACES as $tool => $l) {
            $on = self::state($tool, $cid);
            foreach ($l as $name => $x) {
                $o[] = [$tool, $x[0], $x[$ar ? 3 : 2], isset($on[$name]) ? 'on' : (is_dir(Core::getBaseDir() . '/plugins/' . $x[1]) ? 'off' : 'none')];
            }
        }
        return $o;
    }

    /** A button of html() was pressed: what to say, or '' when $act is not ours. */
    public static function act(string $tool, int $cid, $act, bool $ar): string
    {
        if ($act !== 'old_off' && $act !== 'old_on') {
            return '';
        }
        foreach (self::state($tool, $cid, $act === 'old_on') as $name => $title) {
            Compat::putPluginSetting($name, $cid, 'enabled', $act === 'old_on' ? '1' : '0', 'bool');
        }
        return self::t('did.' . $act, $ar);
    }

    /** The warning, or the way back, or nothing. $csrf: the hidden field with the token. */
    public static function html(string $tool, int $cid, string $csrf, bool $ar): string
    {
        $names = fn (array $l) => implode(self::t('sep', $ar), array_map(fn ($t) => '<bdi dir="ltr">' . Ui::h($t) . '</bdi>', $l));
        if ($on = self::state($tool, $cid)) {
            return '<form method="post" class="miniEd__warn miniOld" role="alert">' . $csrf . '<b>' . self::t(count($on) > 1 ? 'h2' : 'h1', $ar) . '</b><p>' . self::t('on', $ar, $names($on)) . '</p>'
                . '<button class="pkpButton" name="act" value="old_off">' . self::t('off', $ar) . '</button></form>';
        }
        $off = self::state($tool, $cid, true);
        return $off ? '<form method="post" class="miniEd__bar miniOld">' . $csrf . '<span class="miniEd__muted">' . self::t('was', $ar, $names($off)) . '</span> <button class="pkpButton" name="act" value="old_on">' . self::t('back', $ar) . '</button></form>' : '';
    }
}
