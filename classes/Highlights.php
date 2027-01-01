<?php

/**
 * @file plugins/generic/miniManager/classes/Highlights.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class Highlights
 *
 * Highlights: a few short points that the author writes beside the abstract, shown to readers above it.
 *
 * Kept in the data of the publication as «ojsmHighlights», the name that the full manager uses, so that there is nothing to move later.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use Illuminate\Support\Facades\DB;
use PKP\components\forms\FieldTextarea;
use PKP\facades\Locale;

class Highlights
{
    public const TOOL = 'highlights';
    public const FLAG = 'highlightsOn';
    public const FIELD = 'ojsmHighlights';
    private const MAX = 8;

    private const S = [
        'title' => ['Highlights', 'أبرز النتائج'],
        'desc' => ['3 to 5 short points that sum up the main findings. Write each on a line of its own, up to about 85 characters.', 'من 3 إلى 5 نقاط قصيرة تلخّص أهم النتائج. اكتب كل نقطة في سطر وحدها، وبحدود 85 حرفًا.'],
        'lead' => ['Nothing has to be set. Authors find the field “Highlights” under the abstract when they submit, and editors find it in the article under Publication, Title & Abstract. Readers see the points above the abstract.',
            'لا تحتاج هذه الأداة إلى إعداد. يجد المؤلف حقل «أبرز النتائج» تحت الخلاصة عند تقديم البحث، ويجده المحرر في صفحة البحث ضمن النشر، العنوان والملخص. ويرى القارئ النقاط فوق الخلاصة.'],
        'has' => ['published articles with highlights', 'بحث منشور فيه أبرز النتائج'], 'not' => ['published articles without them', 'بحث منشور بلا نقاط'], 'wait' => ['submissions in work that have them', 'طلب قيد العمل فيه نقاط'],
        'opt' => ['The field is optional. An article without highlights looks as it did before.', 'الحقل اختياري، والبحث الذي لا نقاط له يبقى شكله كما كان.'],
        'old' => ['For an article that is already published: unpublish it, write the points, and publish it again. Or make a new version.', 'للبحث المنشور سابقًا: ألغِ نشره، واكتب النقاط، ثم أعد نشره. أو أنشئ منه نسخة جديدة.'],
        'last' => ['Newest articles with highlights', 'أحدث البحوث التي فيها نقاط'], 'ex' => ['What readers see', 'ما يراه القارئ'], 'exn' => ['An example: no article has highlights yet.', 'مثال: لا يوجد بحث فيه نقاط بعد.'],
        'e1' => ['The new method halves the time of analysis.', 'الطريقة الجديدة تقلّل زمن التحليل إلى النصف.'], 'e2' => ['Results agree with the reference method within 2%.', 'النتائج تطابق الطريقة المرجعية بفارق لا يتجاوز 2%.'], 'e3' => ['It needs no special equipment.', 'ولا تحتاج إلى أجهزة خاصة.'],
    ];

    /** The plain look: the style of the theme, with points of our own. */
    public const CSS = '.miniHl ul{margin:0;padding:0;list-style:none}.miniHl li{position:relative;margin:0 0 .45em;padding-inline-start:1.3em;line-height:1.6}.miniHl li::before{content:"";position:absolute;inset-inline-start:.15em;top:.62em;width:.42em;height:.42em;border-radius:50%;background:currentColor}';

    /** Puts the points above the abstract; without JavaScript they stay where OJS gives plugins a place. */
    private const MOVE = '(function(){var h=document.querySelector(".miniHl"),a=document.querySelector(".item.abstract,.article-summary,.article-abstract,.article-details-abstract,section.abstract");if(h&&a&&!a.contains(h)&&!h.contains(a))a.parentNode.insertBefore(h,a)})()';

    private static function t(string $k): string
    {
        return self::S[$k][Ui::ar() ? 1 : 0];
    }

    public static function on($plugin): bool
    {
        return Ui::on($plugin, self::FLAG);
    }

    /** Also while the tool or the plugin is off: a new version of an article keeps what its author wrote. */
    public static function always(): void
    {
        Safe::add('Schema::get::publication', function ($hook, $args) {
            $s = $args[0];
            if (is_object($s) && isset($s->properties) && !isset($s->properties->{self::FIELD})) {
                $s->properties->{self::FIELD} = (object) ['type' => 'string', 'multilingual' => true, 'apiSummary' => true, 'validation' => ['nullable']];
            }
            return false;
        });
    }

    public static function register($plugin, bool $bg): void
    {
        Safe::add('Form::config::before', function ($hook, $form) {
            self::field($form);
            return false;
        });
        Safe::add('Templates::Article::Main', function ($hook, $args) use ($plugin) {
            $args[2] .= self::block($plugin, $args[1], (string) $args[2]);
            return false;
        });
    }

    private static function field($form): void
    {
        if (!is_object($form) || ($form->id ?? '') !== 'titleAbstract' || !method_exists($form, 'addField')) {
            return;
        }
        $group = 'default';
        $after = false;
        foreach ((array) $form->fields as $f) {
            if (($f->name ?? '') === self::FIELD) {
                return;
            }
            $after = $after || ($f->name ?? '') === 'abstract';
            $group = !empty($f->groupId) ? $f->groupId : $group;
        }
        $pub = $form->publication ?? null;
        $field = new FieldTextarea(self::FIELD, ['label' => self::t('title'), 'description' => self::t('desc'), 'isMultilingual' => true, 'size' => 'small', 'value' => is_object($pub) ? (array) $pub->getData(self::FIELD) : []]);
        $field->groupId = $group;
        $form->addField($field, $after ? ['after', 'abstract'] : []);
    }

    /** What somebody wrote, as points: one for each line, without the marks that people put before them. */
    public static function points($v): array
    {
        $o = [];
        foreach (preg_split('/\R/u', (string) $v) ?: [] as $l) {
            $l = trim((string) preg_replace('/^(?:[\s•·●▪◦*]+|[-–—]\s+|\d{1,2}[.)]\s+)+/u', '', $l));
            $l !== '' && $o[] = $l;
        }
        return array_slice($o, 0, self::MAX);
    }

    private static function block($plugin, $smarty, string $before): string
    {
        $pub = $smarty->getTemplateVars('publication');
        $theme = $smarty->getTemplateVars('A'); // a theme that shows the points itself
        if (!$pub || str_contains($before, 'ojsm-highlights') || (is_array($theme) && !empty($theme['highlights']))) {
            return '';
        }
        $all = (array) $pub->getData(self::FIELD);
        foreach (array_unique([Locale::getLocale(), (string) $pub->getData('locale'), ...array_keys($all)]) as $l) {
            if ($p = self::points($all[$l] ?? '')) {
                $ctx = Application::get()->getRequest()->getContext();
                return '<style>' . self::CSS . '</style>' . self::html($p, Look::on($plugin, (int) $ctx->getId()) ? $ctx : null) . '<script>' . self::MOVE . '</script>';
            }
        }
        return '';
    }

    private static function html(array $points, $look): string
    {
        return ($look ? '<style>' . Look::css('hl') . '</style>' : '') . '<section class="item miniHl' . ($look ? ' is-look" style="--k0:' . Ui::h(Look::colour($look)) : '') . '"><h2 class="label">' . Ui::h(self::t('title')) . '</h2><ul class="value">'
            . implode('', array_map(fn ($x) => '<li dir="auto">' . Ui::h($x) . '</li>', $points)) . '</ul></section>';
    }

    // ---------------------------------------------------------------- the page for managers

    public static function title(): string
    {
        return self::t('title');
    }

    /** [body, style for the head] */
    public static function body($plugin, $request, int $cid): array
    {
        $T = fn ($k) => Ui::h(self::t($k));
        $ar = Ui::ar();
        $n = fn (bool $pub) => DB::table('submissions as s')->where('s.context_id', $cid)->where('s.status', $pub ? '=' : '<>', 3)->where('s.status', '<>', 4)
            ->whereExists(fn ($q) => $q->from('publication_settings as p')->whereColumn('p.publication_id', 's.current_publication_id')->where('p.setting_name', self::FIELD)->where('p.setting_value', '<>', ''));
        $has = $n(true)->count();
        $all = DB::table('submissions')->where('context_id', $cid)->where('status', 3)->count();
        $new = $n(true)->orderByDesc('s.submission_id')->limit(15)->pluck('s.submission_id')->all();
        $o = '<div class="miniRelA"><p class="miniEd__lead">' . $T('lead') . '</p>' . Ui::sums([['ok', $has, $T('has')], ['', $all - $has, $T('not')], ['', $n(false)->count(), $T('wait')]])
            . '<p class="miniEd__muted">' . $T('opt') . '</p><p class="miniEd__muted">' . $T('old') . '</p>';
        $ctx = $request->getContext();
        $points = [];
        if ($new) {
            $rows = DB::table('publication_settings as p')->join('submissions as s', 's.current_publication_id', '=', 'p.publication_id')->where('s.submission_id', $new[0])->where('p.setting_name', self::FIELD)->pluck('p.setting_value', 'p.locale')->all();
            $points = self::points($rows[Locale::getLocale()] ?? reset($rows));
            $t = Ui::titles($new, $ar);
        }
        $o .= '<h2>' . $T('ex') . '</h2>' . ($points ? '' : '<p class="miniEd__muted">' . $T('exn') . '</p>') . '<div class="miniHl__ex">' . self::html($points ?: [self::t('e1'), self::t('e2'), self::t('e3')], null) . '</div>';
        if (Look::on($plugin, $cid)) {
            $o = str_replace('<section class="item miniHl"', '<section class="item miniHl is-look" style="--k0:' . Ui::h(Look::colour($ctx)) . '"', $o);
        }
        if ($new) {
            $o .= '<h2>' . $T('last') . '</h2><ul class="miniList">';
            foreach ($new as $sid) {
                $o .= '<li><a target="_blank" rel="noopener" dir="auto" href="' . Ui::h($request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'article', 'view', [$sid])) . '">' . Ui::h($t[$sid] ?? '#' . $sid) . '</a></li>';
            }
            $o .= '</ul>';
        }
        return [$o . '</div>', self::CSS . Look::css('hl')];
    }
}
