<?php

/**
 * @file plugins/generic/miniManager/classes/Compat.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class Compat
 *
 * Everything that differs between OJS 3.4 and 3.5 goes through here: the site context (0 or NULL), the issue of a publication
 * (publication_settings or publications.issue_id), the affiliations of authors, the session's token and the cache of plugin settings.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use Illuminate\Support\Facades\DB;
use PKP\core\Core;

class Compat
{
    private static ?bool $is35 = null;
    private static array $cols = [];

    /** The session's CSRF token (OJS 3.4: PKP Session::getCSRFToken; 3.5: Laravel Store::token). */
    public static function csrfToken($request): string
    {
        $s = $request->getSession();
        if (!$s) {
            return '';
        }
        return (string) (method_exists($s, 'getCSRFToken') ? $s->getCSRFToken() : $s->token());
    }

    public static function is35(): bool
    {
        if (self::$is35 === null) {
            // 3.5 made the site context NULL; that constant is the cheapest reliable test.
            self::$is35 = defined(Application::class . '::SITE_CONTEXT_ID') && constant(Application::class . '::SITE_CONTEXT_ID') === null;
        }
        return self::$is35;
    }

    /** The value a context id is stored with: the site (0/null) becomes NULL on 3.5, 0 on 3.4. */
    public static function ctx($contextId): ?int
    {
        $c = (int) $contextId;
        return ($c === 0 && self::is35()) ? null : $c;
    }

    /** where context = $contextId, for both 0 and NULL site rows. */
    public static function whereCtx($query, $contextId, string $col = 'context_id')
    {
        return $query->whereRaw('COALESCE(' . $col . ', 0) = ?', [(int) $contextId]);
    }

    /** Insert or update one plugin setting (also for other plugins), site = 0. */
    public static function putPluginSetting(string $plugin, $contextId, string $name, $value, string $type = 'string'): void
    {
        $plugin = strtolower($plugin);
        $q = self::whereCtx(DB::table('plugin_settings')->where('plugin_name', $plugin)->where('setting_name', $name), $contextId);
        if ((clone $q)->exists()) {
            $q->update(['setting_value' => (string) $value, 'setting_type' => $type]);
        } else {
            DB::table('plugin_settings')->insert(['plugin_name' => $plugin, 'context_id' => self::ctx($contextId),
                'setting_name' => $name, 'setting_value' => (string) $value, 'setting_type' => $type]);
        }
        self::forgetPluginSettings($plugin, $contextId);
    }

    public static function getPluginSetting(string $plugin, $contextId, string $name): ?string
    {
        $v = self::whereCtx(DB::table('plugin_settings')->where('plugin_name', strtolower($plugin))->where('setting_name', $name), $contextId)
            ->value('setting_value');
        return $v === null ? null : (string) $v;
    }

    /** Drop OJS's cached copy of a plugin's settings so a direct database change applies at once. */
    public static function forgetPluginSettings(string $plugin, $contextId): void
    {
        $plugin = strtolower($plugin);
        try {
            if (self::is35()) {
                \Illuminate\Support\Facades\Cache::forget('pluginSettings-' . (int) $contextId . '-' . $plugin);
            } else {
                $f = \PKP\core\Core::getBaseDir() . '/cache/fc-pluginSettings-' . (int) $contextId . '-' . $plugin . '.php';
                if (is_file($f)) {
                    @unlink($f);
                }
            }
        } catch (\Throwable $e) {
        }
    }

    /** Does a table have a column (cached). */
    public static function hasColumn(string $table, string $col): bool
    {
        $k = "$table.$col";
        if (!array_key_exists($k, self::$cols)) {
            try {
                self::$cols[$k] = \Illuminate\Support\Facades\Schema::hasColumn($table, $col);
            } catch (\Throwable $e) {
                self::$cols[$k] = false;
            }
        }
        return self::$cols[$k];
    }

    public static function hasTable(string $table): bool
    {
        $k = "$table.";
        if (!array_key_exists($k, self::$cols)) {
            try {
                self::$cols[$k] = \Illuminate\Support\Facades\Schema::hasTable($table);
            } catch (\Throwable $e) {
                self::$cols[$k] = false;
            }
        }
        return self::$cols[$k];
    }

    /** True when the issue lives in publications.issue_id (3.5). */
    public static function issueColumn(): bool
    {
        return self::hasColumn('publications', 'issue_id');
    }

    /** Issue id of one publication (0 = none). */
    public static function issueOf(int $publicationId): int
    {
        if (self::issueColumn()) {
            return (int) DB::table('publications')->where('publication_id', $publicationId)->value('issue_id');
        }
        return (int) DB::table('publication_settings')->where('publication_id', $publicationId)
            ->where('setting_name', 'issueId')->value('setting_value');
    }

    /** [publication_id => issue_id] for a list of publications (missing = no issue). */
    public static function issuesOf(array $publicationIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $publicationIds)));
        if (!$ids) {
            return [];
        }
        if (self::issueColumn()) {
            return DB::table('publications')->whereIn('publication_id', $ids)->whereNotNull('issue_id')
                ->pluck('issue_id', 'publication_id')->map(fn ($v) => (int) $v)->all();
        }
        return DB::table('publication_settings')->whereIn('publication_id', $ids)->where('setting_name', 'issueId')
            ->where('setting_value', '<>', '')->pluck('setting_value', 'publication_id')->map(fn ($v) => (int) $v)->all();
    }

    /** True when affiliations live in author_affiliations (3.5). */
    public static function affiliationTable(): bool
    {
        return self::hasTable('author_affiliations');
    }

    /**
     * Affiliation names per author: [author_id => [locale => "name; name2"]].
     * On 3.5 a ROR-only affiliation is named from the ROR cache.
     */
    public static function affiliations(array $authorIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $authorIds)));
        $out = [];
        if (!$ids) {
            return $out;
        }
        if (!self::affiliationTable()) {
            foreach (DB::table('author_settings')->whereIn('author_id', $ids)->where('setting_name', 'affiliation')
                ->get(['author_id', 'locale', 'setting_value']) as $r) {
                if (trim((string) $r->setting_value) !== '') {
                    $out[(int) $r->author_id][(string) $r->locale] = (string) $r->setting_value;
                }
            }
            return $out;
        }
        $rows = DB::table('author_affiliations as aa')
            ->leftJoin('author_affiliation_settings as s', function ($j) {
                $j->on('s.author_affiliation_id', '=', 'aa.author_affiliation_id')->where('s.setting_name', '=', 'name');
            })
            ->whereIn('aa.author_id', $ids)->orderBy('aa.author_affiliation_id')
            ->get(['aa.author_id', 'aa.author_affiliation_id', 'aa.ror', 's.locale', 's.setting_value']);
        $rorNames = [];
        $rors = $rows->filter(fn ($r) => $r->setting_value === null && $r->ror)->pluck('ror')->unique()->all();
        if ($rors && self::hasTable('rors')) {
            foreach (DB::table('rors as r')->join('ror_settings as rs', 'rs.ror_id', '=', 'r.ror_id')->whereIn('r.ror', $rors)
                ->where('rs.setting_name', 'name')->get(['r.ror', 'rs.locale', 'rs.setting_value']) as $n) {
                $rorNames[$n->ror][(string) $n->locale] = (string) $n->setting_value;
            }
        }
        $per = [];
        foreach ($rows as $r) {
            $a = (int) $r->author_id;
            if ($r->setting_value !== null && trim((string) $r->setting_value) !== '') {
                $per[$a][(string) $r->locale][(int) $r->author_affiliation_id] = (string) $r->setting_value;
            } elseif ($r->ror && isset($rorNames[$r->ror])) {
                foreach ($rorNames[$r->ror] as $loc => $name) {
                    $per[$a][$loc][(int) $r->author_affiliation_id] = $name;
                }
            }
        }
        foreach ($per as $a => $locs) {
            foreach ($locs as $loc => $names) {
                $out[$a][$loc] = implode('; ', array_unique(array_values($names)));
            }
        }
        return $out;
    }
}
