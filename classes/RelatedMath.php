<?php

/**
 * @file plugins/generic/miniManager/classes/RelatedMath.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class RelatedMath
 *
 * «Related articles»: the arithmetic, without OJS and without a database.
 *
 * Similar papers: every paper becomes a list of weighted words (title and keywords count more than the abstract; words that most
 * papers of the journal share count for little), and two papers are compared by the angle between their lists. Arabic words and
 * words in Latin letters are compared apart. Same authors: ORCID decides when both have one; otherwise the name. A name of only
 * two words needs something more to agree: the e-mail, the institution or another author.
 */

namespace APP\plugins\generic\miniManager\classes;

class RelatedMath
{
    /** Most words kept of one paper, for each of the two alphabets. */
    private const WORDS = 90;
    /** Below this the two papers are not called similar. */
    public const MIN = 0.12;
    /** Words that say nothing about where a person works. */
    private const PLACE = ['university', 'college', 'faculty', 'department', 'dept', 'institute', 'school', 'center', 'centre', 'sciences', 'science', 'engineering', 'education', 'medicine', 'medical', 'arts',
        'law', 'computer', 'technology', 'technical', 'research', 'ministry', 'higher', 'general', 'directorate', 'iraq', 'republic', 'pure', 'human', 'humanities', 'administration', 'economics',
        'agriculture', 'physics', 'chemistry', 'biology', 'mathematics', 'pharmacy', 'nursing', 'dentistry', 'univ', 'and', 'for', 'the', 'of', 'girls', 'women', 'basic', 'state', 'management', 'national', 'city',
        'egypt', 'syria', 'jordan', 'lebanon', 'palestine', 'saudi', 'arabia', 'kuwait', 'qatar', 'bahrain', 'oman', 'yemen', 'emirates', 'uae', 'libya', 'tunisia', 'algeria', 'morocco', 'sudan', 'iran', 'turkey', 'turkiye',
        'malaysia', 'indonesia', 'india', 'pakistan', 'china', 'nigeria', 'russia', 'ukraine', 'germany', 'france', 'italy', 'spain', 'usa', 'united', 'kingdom', 'states', 'america', 'australia', 'canada', 'kurdistan', 'region',
        'مصر', 'سوريا', 'سوريه', 'الاردن', 'لبنان', 'فلسطين', 'السعوديه', 'المملكه', 'العربيه', 'الكويت', 'قطر', 'البحرين', 'عمان', 'اليمن', 'الامارات', 'المتحده', 'ليبيا', 'تونس', 'الجزاير', 'الجزائر', 'المغرب', 'السودان', 'ايران', 'تركيا', 'جمهوريه', 'اقليم', 'كوردستان', 'كردستان',
        'جامعه', 'كليه', 'قسم', 'معهد', 'مركز', 'وزاره', 'مديريه', 'العامه', 'التربيه', 'تربيه', 'للعلوم', 'العلوم', 'علوم', 'الهندسه', 'هندسه', 'الطب', 'طب', 'الاداب', 'اداب', 'القانون', 'الزراعه', 'زراعه', 'التعليم',
        'العالي', 'العراق', 'والبحث', 'العلمي', 'الانسانيه', 'الصرفه', 'الاداره', 'والاقتصاد', 'للبنات', 'الاساسيه', 'التقنيه', 'الحاسوب'];
    private const TITLES = ['dr', 'prof', 'professor', 'mr', 'mrs', 'ms', 'phd', 'msc', 'assist', 'asst', 'assoc', 'lecturer', 'م', 'د', 'ا', 'أ', 'دكتور', 'الدكتور', 'استاذ', 'مدرس', 'مساعد'];

    /** The papers read so far; kept between two runs. */
    public array $w = ['dict' => [], 'ids' => [], 'date' => [], 'title' => [], 'vec' => [], 'au' => []];

    /* made from $w when the reading is over */
    private array $post = [];
    private array $unit = [];
    private array $byName = [];
    private array $byOrcid = [];

    // ---------------------------------------------------------------- reading

    /** Words of a paper with their weights: ['L' => Latin letters and all others, 'A' => Arabic]. */
    public static function words(array $titles, array $keywords, array $abstracts): array
    {
        $o = ['L' => [], 'A' => []];
        $put = function (string $t, float $n) use (&$o) {
            $s = preg_match('/\p{Arabic}/u', $t) ? 'A' : 'L';
            $o[$s][$t] = ($o[$s][$t] ?? 0) + $n;
        };
        foreach ([[$titles, 3.0], [$abstracts, 1.0]] as [$list, $n]) {
            foreach ($list as $x) {
                foreach (TextWords::tokens(mb_substr((string) $x, 0, 12000)) as $t) {
                    $put($t, $n);
                }
            }
        }
        foreach ($keywords as $x) {
            $t = TextWords::tokens(mb_substr((string) $x, 0, 200));
            foreach ($t as $k) {
                $put($k, 2.0);
            }
            if (count($t) > 1 && count($t) < 6) {
                $put(implode(' ', $t), 3.0); // the whole keyword: two papers that share it are close
            }
        }
        foreach ([['L', 'A'], ['A', 'L']] as [$few, $many]) {
            if (count($o[$few]) * 5 < count($o[$many])) {
                $o[$few] = []; // «SPSS» and «ANOVA» in an Arabic paper: two such words would make it equal to every other one that has them
            }
        }
        foreach ($o as $s => $l) {
            if (count($l) > self::WORDS) {
                arsort($l);
                $o[$s] = array_slice($l, 0, self::WORDS, true);
            }
        }
        return $o;
    }

    /** One paper. $people: list of RelatedMath::person(). */
    public function add(int $sid, string $date, string $title, array $words, array $people): void
    {
        $this->w['title'][] = ($t = TextWords::norm($title)) === '' ? 0 : crc32($t);
        $v = [];
        foreach (['L', 'A'] as $s) {
            $ids = $n = [];
            foreach ($words[$s] ?? [] as $t => $x) {
                $ids[] = $this->w['dict'][$t] ??= count($this->w['dict']);
                $n[] = 1 + log($x);
            }
            $v[] = $ids ? pack('V*', ...$ids) : '';
            $v[] = $n ? pack('f*', ...$n) : '';
        }
        $this->w['ids'][] = $sid;
        $this->w['date'][] = $date;
        $this->w['vec'][] = $v;
        $this->w['au'][] = $people;
    }

    // ---------------------------------------------------------------- people

    /** Names as they are compared: [words of the name in one order, how many, its single letters, the words as they stood]. */
    public static function name(string $given, string $family): ?array
    {
        $s = TextWords::norm($given . ' ' . $family);
        $s = (string) preg_replace(['/\bعبد (?=\p{Arabic})/u', '/\b(al|el|abd|abdul|abu|bin|ibn) (?=\p{L}{2})/u', '/\b(al|el)(?=\p{Latin}{4})/u'], ['عبد', '$1', ''], $s);
        $w = $i = [];
        foreach (array_diff(explode(' ', $s), self::TITLES) as $t) {
            if (mb_strlen($t) > 1) {
                $w[] = $t;
            } elseif ($t !== '') {
                $i[] = $t;
            }
        }
        if (!$w) {
            return null;
        }
        $as = crc32(implode(' ', $w));
        sort($w);
        sort($i);
        return [implode(' ', $w), count($w), implode('', $i), $as];
    }

    /** $names: [[given, family], …], one for each language. */
    public static function person(array $names, string $orcid, string $mail, array $places): array
    {
        $k = [];
        foreach ($names as [$g, $f]) {
            if ($n = self::name((string) $g, (string) $f)) {
                $k[$n[0]] = $n;
            }
        }
        $f = [];
        foreach ($places as $p) {
            foreach (array_diff(explode(' ', TextWords::norm((string) $p)), self::PLACE) as $t) {
                if (mb_strlen($t) > 2) {
                    $f[crc32($t)] = true;
                }
            }
        }
        $mail = mb_strtolower(trim($mail));
        return ['k' => array_values($k), 'o' => preg_match('/(\d{4}-\d{4}-\d{4}-\d{3}[\dX])/i', $orcid, $m) ? strtoupper($m[1]) : '', 'm' => $mail === '' ? 0 : crc32($mail), 'f' => array_slice(array_keys($f), 0, 12)];
    }

    /** Is it the same person? $others: do the two papers share another name too? */
    public static function same(array $a, array $b, bool $others): bool
    {
        if ($a['o'] !== '' && $b['o'] !== '') {
            return $a['o'] === $b['o'];
        }
        foreach ($a['k'] as [$k, $n, $i, $as]) {
            foreach ($b['k'] as [$k2, , $i2, $as2]) {
                if ($k !== $k2 || ($i !== '' && $i2 !== '' && $i !== $i2)) {
                    continue;
                }
                $mail = $a['m'] !== 0 && $a['m'] === $b['m'];
                if ($mail || ($n > 2 && $as === $as2)) { // «Ahmed Mohammed Ali» is not «Mohammed Ali Ahmed»
                    return true;
                }
                if ($n > 1 && ($others || array_intersect($a['f'], $b['f']))) {
                    return true;
                }
            }
        }
        return false;
    }

    // ---------------------------------------------------------------- comparing

    /** After the last paper. $nobody: names that are no person, such as the name of the journal. */
    public function ready(array $nobody = []): void
    {
        $n = count($this->w['ids']);
        $df = [];
        foreach ($this->w['vec'] as $v) {
            foreach ([$v[0], $v[2]] as $p) {
                foreach ($p === '' ? [] : unpack('V*', $p) as $t) {
                    $df[$t] = ($df[$t] ?? 0) + 1;
                }
            }
        }
        $cap = max(20, (int) ($n * 0.12)); // a word in more papers than this says too little, and costs most of the time
        $docs = $wts = [];
        foreach ($this->w['vec'] as $d => $v) {
            foreach ([0, 2] as $s) {
                $ids = $v[$s] === '' ? [] : array_values(unpack('V*', $v[$s]));
                $tf = $v[$s] === '' ? [] : array_values(unpack('f*', $v[$s + 1]));
                $sum = 0.0;
                foreach ($ids as $i => $t) {
                    $tf[$i] *= log(1 + $n / $df[$t]);
                    $sum += $tf[$i] ** 2;
                }
                $len = sqrt($sum) ?: 1.0;
                $keepT = $keepW = [];
                foreach ($ids as $i => $t) {
                    if ($df[$t] < 2 || $df[$t] > $cap) {
                        continue;
                    }
                    $x = $tf[$i] / $len;
                    $keepT[] = $t;
                    $keepW[] = $x;
                    $docs[$t] = ($docs[$t] ?? '') . pack('V', $d);
                    $wts[$t] = ($wts[$t] ?? '') . pack('f', $x);
                }
                $this->unit[$d][$s] = $keepT ? [pack('V*', ...$keepT), pack('f*', ...$keepW)] : null;
            }
            foreach ($this->w['au'][$d] as $p) {
                foreach ($p['k'] as [$k]) {
                    $this->byName[$k][$d] = true;
                }
                if ($p['o'] !== '') {
                    $this->byOrcid[$p['o']][$d] = true;
                }
            }
        }
        foreach ($docs as $t => $p) {
            $this->post[$t] = [$p, $wts[$t]];
        }
        foreach ($nobody as $x) {
            unset($this->byName[self::name((string) $x, '')[0] ?? '']);
        }
        $most = max(50, (int) ($n * 0.05)); // a «name» on more papers than this is the journal, an editor or an office, not an author
        $this->byName = array_filter($this->byName, fn ($l) => count($l) <= $most);
    }

    /** The papers closest to paper number $d: [submission id => 0..1]. $not: submission ids left out. */
    public function similar(int $d, int $top, array $not = []): array
    {
        $best = [];
        foreach ([0, 2] as $s) {
            if (!($u = $this->unit[$d][$s] ?? null)) {
                continue;
            }
            $acc = $hits = [];
            $w = unpack('f*', $u[1]);
            foreach (unpack('V*', $u[0]) as $i => $t) {
                $x = $w[$i];
                $pw = unpack('f*', $this->post[$t][1]);
                foreach (unpack('V*', $this->post[$t][0]) as $j => $o) {
                    $acc[$o] = ($acc[$o] ?? 0.0) + $x * $pw[$j];
                    $hits[$o] = ($hits[$o] ?? 0) + 1;
                }
            }
            foreach ($acc as $o => $x) {
                if ($o !== $d && $x >= self::MIN && $hits[$o] > 1 && $x > ($best[$o] ?? 0)) {
                    $best[$o] = $x;
                }
            }
        }
        return $this->out($best, $top, $not, $this->w['title'][$d]);
    }

    /** Other papers of the authors of paper number $d, those with most of them first: [submission id => how many]. */
    public function byAuthors(int $d, int $top, array $not = []): array
    {
        $cand = [];
        $us = array_map(fn ($p) => ['k' => array_values(array_filter($p['k'], fn ($k) => isset($this->byName[$k[0]])))] + $p, $this->w['au'][$d]);
        foreach ($us as $p) {
            foreach ($p['k'] as [$k]) {
                $cand += $this->byName[$k] ?? [];
            }
            $cand += $p['o'] !== '' ? $this->byOrcid[$p['o']] ?? [] : [];
        }
        unset($cand[$d]);
        $n = [];
        foreach ($cand as $o => $x) {
            $names = fn ($l) => array_flip(array_merge([], ...array_map(fn ($p) => array_column($p['k'], 0), $l)));
            foreach ($us as $i => $a) {
                $others = (bool) array_intersect_key($names(array_diff_key($us, [$i => 1])), $names(array_filter($this->w['au'][$o], fn ($b) => !array_intersect(array_column($a['k'], 0), array_column($b['k'], 0)))));
                foreach ($this->w['au'][$o] as $b) {
                    if (self::same($a, $b, $others)) {
                        $n[$o] = ($n[$o] ?? 0) + 1;
                        break;
                    }
                }
            }
        }
        return $this->out($n, $top, $not, $this->w['title'][$d]);
    }

    /** The first ones: by number, then the newest, then the highest id, so that the same papers always give the same list. */
    private function out(array $x, int $top, array $not, int $title): array
    {
        $o = [];
        foreach ($x as $d => $n) {
            if (!isset($not[$this->w['ids'][$d]])) {
                $o[] = [round($n, 4), $this->w['date'][$d], $this->w['ids'][$d], $this->w['title'][$d]];
            }
        }
        rsort($o);
        $seen = [$title => true]; // a paper that is in the archive twice is named once, and never beside itself
        $o = array_filter($o, function ($r) use (&$seen) {
            $new = $r[3] === 0 || !isset($seen[$r[3]]);
            $seen[$r[3]] = true;
            return $new;
        });
        return array_column(array_slice($o, 0, $top), 0, 2);
    }
}
