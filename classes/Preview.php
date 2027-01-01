<?php

/**
 * @file plugins/generic/miniManager/classes/Preview.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class Preview
 *
 * @brief Draws the small picture of a tool of the full manager from a few words and numbers (data/previews.txt, which explains its own form): sharp at
 * every size, in the language of the page, with invented data, and light: no picture file is loaded.
 */

namespace APP\plugins\generic\miniManager\classes;

class Preview
{
    private const KIND = ['T' => 'tiles', 'H' => 'head', 'C' => 'cols', 'B' => 'bars', 'R' => 'rows', 'G' => 'rings', 'S' => 'say', 'P' => 'paper', 'M' => 'merge', 'K' => 'steps', 'Q' => 'text', 'A' => 'go'];
    /** Marks that come often: [English, Arabic, tone] */
    private const MARK = ['on' => ['on', 'تعمل', 'ok'], 'off' => ['off', 'متوقفة', 'navy'], 'fine' => ['fine', 'سليم', 'ok'], 'clean' => ['clean', 'نظيفة', 'ok'], 'done' => ['done', 'تم', 'ok'], 'safe' => ['safe', 'محفوظة', 'ok'],
        'yes' => ['yes', 'نعم', 'ok'], 'no' => ['no', 'لا', 'bad'], 'ready' => ['ready', 'جاهز', 'ok']];

    private static bool $ar = false;

    /** One side of «English = Arabic», escaped; one text without a second side is for both. */
    private static function t(string $s): string
    {
        $p = explode(' = ', $s, 2);
        $s = trim($p[self::$ar ? 1 : 0] ?? $p[0]);
        if (!self::$ar || !preg_match('~\p{Arabic}~u', $s)) { // words in Latin letters keep their own direction
            $o = Ui::h($s);
            $o = self::$ar ? '<bdi dir="ltr">' . $o . '</bdi>' : $o;
        } else {
            $o = implode('', array_map(fn ($x) => preg_match('~^</?[su]>$~', $x) ? Ui::h($x) : FirstPage::x($x), preg_split('~(</?[su]>)~', $s, -1, PREG_SPLIT_DELIM_CAPTURE)));
        }
        return preg_replace('~&lt;(/?[su])&gt;~', '<$1>', $o);
    }

    /** @return array<string,array<int,array{string,string}>> tool => [[kind, line], ...] */
    private static function all(): array
    {
        static $o = null;
        if ($o === null) {
            $o = [];
            $id = '';
            foreach (file(dirname(__DIR__) . '/data/previews.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) {
                if ($l[0] === '@') {
                    $o[$id = substr($l, 1)] = [];
                } elseif ($id !== '' && isset(self::KIND[$l[0]])) {
                    $o[$id][] = [$l[0], substr($l, 2)];
                }
            }
        }
        return $o;
    }

    /** The picture of one tool, '' when there is none. */
    public static function of(string $tool, bool $ar): string
    {
        self::$ar = $ar;
        $o = $was = '';
        foreach (self::all()[$tool] ?? [] as [$k, $l]) {
            if ($k !== $was) { // lines of one kind that follow each other are one part
                $o .= ($was === '' ? '' : '</div>') . '<div class="miniV__' . self::KIND[$k] . '">';
                $was = $k;
            }
            $o .= self::{self::KIND[$k]}(array_map('trim', explode('|', $l)));
        }
        return $o === '' ? '' : '<div class="miniV" aria-hidden="true">' . $o . '</div></div>';
    }

    private static function head(array $p): string
    {
        return '<span>' . self::t($p[0]) . '</span>';
    }

    private static function text(array $p): string
    {
        return '<p>' . self::t($p[0]) . '</p>';
    }

    private static function go(array $p): string
    {
        return '<span>' . self::t($p[0]) . '</span>';
    }

    /** value : name : tone */
    private static function tiles(array $p): string
    {
        return implode('', array_map(function ($x) {
            $x = explode(' : ', $x);
            return '<div class="is-' . ($x[2] ?? 'navy') . '"><b><bdi>' . Ui::h($x[0]) . '</bdi></b><span>' . self::t($x[1]) . '</span></div>';
        }, $p));
    }

    /** «name:number name:number = names in Arabic» */
    private static function cols(array $p): string
    {
        $x = explode(' = ', $p[0], 2);
        $l = array_map(fn ($c) => explode(':', $c), explode(' ', $x[0]));
        $names = self::$ar && isset($x[1]) ? explode(' ', $x[1]) : array_column($l, 0);
        $m = max(array_column($l, 1));
        return implode('', array_map(fn ($c, $n) => '<div><b>' . (int) $c[1] . '</b><i style="height:' . round(66 * $c[1] / $m) . 'px"></i><span>' . Ui::h($n) . '</span></div>', $l, $names));
    }

    /** name : percent : tone */
    private static function bars(array $p): string
    {
        $x = explode(' : ', $p[0]);
        return '<div class="is-' . $x[2] . '"><span>' . self::t($x[0]) . '</span><b><bdi>' . (int) $x[1] . '%</bdi></b><i><u style="width:' . (int) $x[1] . '%"></u></i></div>';
    }

    /** name | line | mark, a word of MARK or «English = Arabic *tone» */
    private static function rows(array $p): string
    {
        $m = self::MARK[$p[2]] ?? null;
        [$say, $tone] = $m ? [$m[self::$ar ? 1 : 0], $m[2]] : explode('*', $p[2], 2);
        return '<div><p><strong>' . self::t($p[0]) . '</strong>' . ($p[1] !== '' ? '<span>' . self::t($p[1]) . '</span>' : '') . '</p><em class="is-' . $tone . '">' . ($m ? Ui::h($say) : self::t($say)) . '</em></div>';
    }

    /** name:percent:tone */
    private static function rings(array $p): string
    {
        return implode('', array_map(function ($x) {
            [$n, $v, $tone] = explode(':', $x);
            return '<div class="is-' . $tone . '"><svg viewBox="0 0 42 42"><circle cx="21" cy="21" r="17"/><circle cx="21" cy="21" r="17" pathLength="100" stroke-dasharray="' . (int) $v . ' 100"/><text x="21" y="24.300">' . (int) $v . '%</text></svg><span>' . self::t($n) . '</span></div>';
        }, $p));
    }

    /** «me words» or «it words» */
    private static function say(array $p): string
    {
        return '<p class="is-' . substr($p[0], 0, 2) . '">' . self::t(substr($p[0], 3)) . '</p>';
    }

    /** title | text | name | foot */
    private static function paper(array $p): string
    {
        return '<strong>' . self::t($p[0]) . '</strong><span>' . self::t($p[1]) . '</span><b>' . self::t($p[2]) . '</b><small>' . self::t($p[3]) . '</small>';
    }

    /** name | line, twice, become name | line */
    private static function merge(array $p): string
    {
        $one = fn (int $i, string $c) => '<div class="' . $c . '"><strong>' . self::t($p[$i]) . '</strong><span>' . self::t($p[$i + 1]) . '</span></div>';
        return '<div>' . $one(0, 'is-old') . $one(2, 'is-old') . '</div><svg viewBox="0 0 24 24"><path d="M5 12h13M13 6l6 6-6 6"/></svg>' . $one(4, 'is-new');
    }

    /** +done, >now, -later */
    private static function steps(array $p): string
    {
        return implode('', array_map(fn ($x) => '<div class="' . ['+' => 'is-done', '>' => 'is-now', '-' => 'is-later'][$x[0]] . '"><i>' . ($x[0] === '+' ? '✓' : '') . '</i><span>' . self::t(substr($x, 1)) . '</span></div>', $p));
    }
}
