<?php

/**
 * @file plugins/generic/miniManager/classes/CrossrefClient.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class CrossrefClient
 *
 * Questions to the public service of Crossref (api.crossref.org).
 */

namespace APP\plugins\generic\miniManager\classes;

use PKP\config\Config;

class CrossrefClient
{
    private const API = 'https://api.crossref.org';
    private const TIMEOUT = 20;

    private string $mailto;

    public function __construct(string $mailto = '')
    {
        $this->mailto = filter_var($mailto, FILTER_VALIDATE_EMAIL) ? $mailto : '';
    }

    /** The address of Crossref; automatic tests set their own. */
    public static function api(): string
    {
        return rtrim((string) (getenv('MINI_MANAGER_CROSSREF_API') ?: self::API), '/');
    }

    /** config.inc.php says «sandbox»: a copy that is only tried out asks nobody outside. */
    public static function closed(): bool
    {
        return (bool) Config::getVar('general', 'sandbox', false);
    }

    /** A reference without its HTML tags. An old DOI may hold «<422::AID-JBM10>», which is no tag. */
    public static function text(string $t): string
    {
        $t = preg_replace(['~<(?:br|/?p|/?div|/?li)\b[^<>]*>~i', '~</?[a-z][a-z0-9]*(?:\s[^<>]*)?/?>~i'], [' ', ''], mb_scrub($t, 'UTF-8'));
        return mb_scrub(html_entity_decode((string) $t, ENT_QUOTES | ENT_HTML5, 'UTF-8'), 'UTF-8');
    }

    /** The first DOI in a text, or ''. */
    public static function findDoi(string $t): string
    {
        if (!preg_match('~(?:doi\.org/|doi:\s*)?(10\.\d{4,9}/(?:<[^\s"<>]{1,40}>|[^\s"<>\x{A0}،؛«»])+)~iu', self::text($t), $m)) {
            return '';
        }
        $d = $m[1];
        do { // what follows the DOI in the sentence, and a bracket that was opened before it
            $was = $d;
            $d = rtrim($d, '.,;');
            foreach (['(' => ')', '[' => ']', '{' => '}'] as $open => $close) {
                if (str_ends_with($d, $close) && substr_count($d, $close) > substr_count($d, $open)) {
                    $d = substr($d, 0, -1);
                }
            }
        } while ($d !== $was);
        return strtolower($d);
    }

    /** One question: [HTTP status, 0 for no answer; the answer]. */
    public function ask(string $path): array
    {
        if (self::closed() || !function_exists('curl_init')) {
            return [0, ''];
        }
        $mail = $this->mailto !== '' ? (str_contains($path, '?') ? '&' : '?') . 'mailto=' . rawurlencode($this->mailto) : '';
        $ch = curl_init(self::api() . $path . $mail);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => self::TIMEOUT, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
            CURLOPT_USERAGENT => 'MiniManager-OJS-plugin/1.0' . ($this->mailto !== '' ? ' (mailto:' . $this->mailto . ')' : ''), CURLOPT_HTTPHEADER => ['Accept: application/json']]);
        if ($proxy = (string) Config::getVar('proxy', 'https_proxy', '')) {
            curl_setopt($ch, CURLOPT_PROXY, $proxy);
        }
        $body = (string) curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [$code, $body];
    }
}
