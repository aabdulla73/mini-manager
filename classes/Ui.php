<?php

/**
 * @file plugins/generic/miniManager/classes/Ui.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class Ui
 *
 * Small things that every page of the plugin needs.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use Illuminate\Support\Facades\DB;
use PKP\facades\Locale;

class Ui
{
    /** Is the page shown in Arabic? The texts of the plugin are in Arabic and in English. */
    public static function ar(): bool
    {
        return str_starts_with((string) Locale::getLocale(), 'ar');
    }

    public static function h($s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Is a tool turned on in a journal (that of this request when none is named)? */
    public static function on($plugin, string $flag, ?int $cid = null): bool
    {
        $cid ??= (int) Application::get()->getRequest()->getContext()?->getId();
        return $cid > 0 && (string) $plugin->getSetting($cid, $flag) === '1';
    }

    /** A drawing from data/icons.php. */
    public static function icon(string $name): string
    {
        static $all = null;
        $all ??= require dirname(__DIR__) . '/data/icons.php';
        return '<svg class="miniI" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($all[$name] ?? '') . '</svg>';
    }

    /** The titles of articles, in the wanted language when there is one: [submission id => title]. */
    public static function titles(array $sids, bool $ar): array
    {
        $sids = array_values(array_unique(array_filter(array_map('intval', $sids))));
        if (!$sids) {
            return [];
        }
        $rows = DB::table('submissions as s')->join('publication_settings as p', 'p.publication_id', '=', 's.current_publication_id')
            ->whereIn('s.submission_id', $sids)->where('p.setting_name', 'title')->get(['s.submission_id', 'p.locale', 'p.setting_value']);
        $out = [];
        foreach ($rows as $r) {
            $t = trim(html_entity_decode(strip_tags((string) $r->setting_value), ENT_QUOTES, 'UTF-8'));
            if ($t !== '' && (!isset($out[(int) $r->submission_id]) || str_starts_with((string) $r->locale, $ar ? 'ar' : 'en'))) {
                $out[(int) $r->submission_id] = $t;
            }
        }
        return $out;
    }

    /** The save button. After saving it fades and says so beside itself, until something is changed. Both texts are ready for HTML. */
    public static function save(string $label, string $said): string
    {
        return '<p class="miniSave"><button class="pkpButton miniRs__send" name="act" value="save"' . ($said !== '' ? ' disabled' : '') . '>' . $label . '</button>'
            . ($said !== '' ? ' <span class="miniEd__ok" role="status">✓ ' . $said . '</span>' : '') . '</p>';
    }

    /** Numbers in a row of boxes: [[state: ok, mid, bad or '', number, what it counts]]. */
    public static function sums(array $l, bool $zero = true): string
    {
        $o = '';
        foreach ($l as [$st, $n, $what]) {
            $o .= $n || $zero ? '<div class="is-' . $st . '"><b>' . (int) $n . '</b><span>' . self::h($what) . '</span></div>' : '';
        }
        return '<div class="miniSum">' . $o . '</div>';
    }
}
