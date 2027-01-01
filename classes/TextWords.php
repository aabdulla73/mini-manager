<?php

/**
 * @file plugins/generic/miniManager/classes/TextWords.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class TextWords
 *
 * The words of a text as they are compared: lower case, Arabic letters unified, common words left out, endings cut.
 */

namespace APP\plugins\generic\miniManager\classes;

class TextWords
{
    private const STOP_EN = ['a', 'an', 'the', 'and', 'or', 'of', 'in', 'on', 'for', 'to', 'with', 'by', 'from', 'at', 'as', 'is', 'are', 'was', 'were', 'be', 'been',
        'this', 'that', 'these', 'those', 'it', 'its', 'their', 'there', 'which', 'who', 'whom', 'than', 'then', 'into', 'about', 'between', 'among', 'also', 'such',
        'has', 'have', 'had', 'not', 'no', 'but', 'can', 'may', 'will', 'we', 'our', 'they', 'he', 'she', 'his', 'her', 'using', 'used', 'use', 'based', 'study',
        'paper', 'research', 'article', 'present', 'presents', 'show', 'shows', 'via', 'through', 'both', 'all', 'more', 'most', 'other', 'some', 'each', 'how',
        'what', 'when', 'where', 'while', 'within', 'without', 'under', 'over', 'two', 'one', 'new', 'well', 'however', 'thus', 'therefore', 'i', 'e', 'g', 'et', 'al'];
    private const STOP_AR = ['في', 'من', 'على', 'إلى', 'الى', 'عن', 'مع', 'هذا', 'هذه', 'ذلك', 'تلك', 'التي', 'الذي', 'الذين', 'اللذين', 'وهو', 'وهي', 'هو', 'هي', 'كان',
        'كانت', 'يكون', 'تكون', 'ان', 'أن', 'إن', 'او', 'أو', 'ثم', 'كما', 'قد', 'لقد', 'لا', 'لم', 'لن', 'ما', 'ماذا', 'بين', 'كل', 'بعض', 'أي', 'اي', 'حيث', 'عند',
        'عندما', 'بعد', 'قبل', 'حول', 'خلال', 'ضمن', 'دون', 'غير', 'منها', 'فيها', 'عليها', 'اليها', 'إليها', 'بها', 'لها', 'له', 'به', 'فيه', 'منه', 'عليه', 'ذات',
        'البحث', 'الدراسة', 'دراسة', 'بحث', 'هدف', 'يهدف', 'تهدف', 'وقد', 'وكذلك', 'كذلك', 'أيضا', 'ايضا', 'لدى', 'لذا', 'وفي', 'ومن', 'وعلى', 'والى'];

    /** Lower case, Arabic letters unified and diacritics removed, punctuation out. */
    public static function norm(string $s): string
    {
        $s = mb_strtolower(html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'UTF-8');
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $s); // tashkeel, superscript alef, tatweel
        $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي']);
        $s = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $s);
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    private static function stem(string $w): string
    {
        if (preg_match('/\p{Arabic}/u', $w)) {
            $w = preg_replace('/^(وال|بال|كال|فال|لل|ال)(?=\p{L}{2,})/u', '', $w);
            $w = preg_replace('/(?<=\p{L}{3})(ات|ون|ين|ان|يه|ها|هم)$/u', '', $w);
            return $w;
        }
        if (strlen($w) > 5) {
            $w = preg_replace('/(ational|ization|ations|ation|ments|ment|ness|ities|ity|ings|ing|ies|ied|ers|ed|es|ly)$/', '', $w);
        }
        if (strlen($w) > 3 && str_ends_with($w, 's') && !str_ends_with($w, 'ss')) {
            $w = substr($w, 0, -1);
        }
        return $w;
    }

    /** Content words, stemmed. */
    public static function tokens(string $s): array
    {
        static $stop = null;
        $stop ??= array_flip(array_map([self::class, 'norm'], array_merge(self::STOP_EN, self::STOP_AR)));
        $out = [];
        foreach (explode(' ', self::norm($s)) as $w) {
            if ($w === '' || isset($stop[$w]) || mb_strlen($w) < 2 || ctype_digit($w)) {
                continue;
            }
            $out[] = self::stem($w);
        }
        return $out;
    }
}
