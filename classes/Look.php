<?php

/**
 * @file plugins/generic/miniManager/classes/Look.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class Look
 *
 * The designed look of the tools on the article page: one family in the colour of the journal. It is added after the plain style of
 * each tool, so a browser that does not know it, or a journal that turns it off (setting «look» = 0), keeps the plain one.
 * No files: the drawings are in the style itself. The keyword cloud has looks of its own (KeywordCloud).
 */

namespace APP\plugins\generic\miniManager\classes;

class Look
{
    public const FLAG = 'look';

    private const DRAW = [
        'quote' => '<path d="M4 17V11a5 5 0 0 1 5-5M4 12h5v5H4zM14 17v-6a5 5 0 0 1 5-5M14 12h5v5h-5z"/>',
        'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h8"/>',
        'down' => '<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>',
        'link' => '<path d="M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1-5 4-7 8-7s7 2 8 7"/>',
        'same' => '<path d="M12 3l9 5-9 5-9-5zM3 13l9 5 9-5"/>',
        'list' => '<path d="M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01"/>',
        'star' => '<path d="M12 3l2.7 5.800 6.300.8-4.600 4.300 1.200 6.300L12 17.100 6.400 20.200l1.200-6.300L3 9.600l6.300-.8z"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.500 8-8 9-4.500-1-8-4-8-9V6zM8.500 12l2.500 2.500 4.500-5"/>',
    ];

    /** Does the journal use the designed look? Yes, until somebody turns it off. */
    public static function on($plugin, int $cid): bool
    {
        return (string) $plugin->getSetting($cid, self::FLAG) !== '0';
    }

    /** The colour of the journal, dark enough for white letters. */
    public static function colour($ctx, array $c = ['color' => 'theme']): string
    {
        return KeywordCloud::deep(TransparencyCard::colour($c, $ctx));
    }

    /**
     * --k from --k0 for a selector. deep() has made a stored colour dark enough; a colour that a theme keeps in --pa-primary is known
     * to the browser alone, which holds it to the same darkness.
     */
    public static function vars(string $s): string
    {
        return "$s{--k:var(--k0)}@supports(color:oklch(from red l c h)){{$s}{--k:oklch(from var(--k0) min(l,.53) c h)}}";
    }

    /** The style to add after the plain one of a tool: cite, refs, rel, hl or card. */
    public static function css(string $tool): string
    {
        $k = fn (int $p, string $with) => "color-mix(in srgb,var(--k) $p%,$with)";
        $ink = $k(80, '#0a1420');
        $soft = $k(6, '#fff');
        $tint = $k(14, '#fff');
        $edge = $k(18, '#e6e9ed');
        $card = "background:#fff;color:#1b2436;border:1px solid $edge;border-radius:14px;box-shadow:0 1px 2px rgba(15,30,50,.05),0 6px 18px rgba(15,30,50,.06)";
        $draw = function (string $n): string {
            $u = "url(\"data:image/svg+xml," . strtr("<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='#000' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'>" . strtr(self::DRAW[$n], '"', "'") . '</svg>', ['<' => '%3C', '>' => '%3E', '#' => '%23']) . '")';
            return "-webkit-mask:$u center/contain no-repeat;mask:$u center/contain no-repeat";
        };
        // a heading with a drawing on a coloured square before it
        $head = fn (string $s, string $n) => "$s{position:relative;min-height:30px;line-height:30px;padding:0;padding-inline-start:40px}"
            . "$s::before{content:\"\";position:absolute;inset-inline-start:0;top:0;width:30px;height:30px;border-radius:9px;background:linear-gradient(145deg,var(--k),{$k(62, '#07131f')})}"
            . "$s::after{content:\"\";position:absolute;inset-inline-start:6.5px;top:6.5px;width:17px;height:17px;background:#fff;{$draw($n)}}";
        $small = fn (string $s, string $n) => "$s::before{content:\"\";display:inline-block;flex:none;width:15px;height:15px;background:currentColor;{$draw($n)}}";
        $o = '';
        if ($tool === 'cite') {
            $b = '.miniHc.is-look';
            $o = self::vars($b) . "$b .citation_display{{$card};padding:16px}$b.miniHc .citation_display h2.label{display:block;margin:0 0 12px;font-size:max(1.05rem,16px);font-weight:700;text-align:start;white-space:normal;color:$ink}" . $head("$b.miniHc .citation_display h2.label", 'quote')
                . "$b #citationOutput{background:$soft;border-inline-start:4px solid var(--k);border-radius:8px;padding:12px 14px;line-height:1.6}$b #citationOutput a{color:$ink}"
                . "$b .miniHc__bar{gap:8px}$b .miniHc__bar label{flex:1 1 100%;font-weight:600}$b .miniHc__bar select{padding:.5rem;border-color:{$k(35, '#8d99a6')};border-radius:9px;background:#fff;color:#1b2436}"
                . "$b button{display:inline-flex;align-items:center;justify-content:center;gap:7px;border-radius:9px;font-weight:600}$b :is(button,select):focus-visible{outline-color:$ink}"
                . "$b button[data-copy]{flex:1 1 100%;padding:.6rem;background:var(--k);border-color:var(--k);color:#fff}$b button[data-copy]:hover{background:$ink;color:#fff}" . $small("$b button[data-copy]", 'copy')
                . "$b .miniHc__files span{opacity:1;color:#4d5b6a}$b .miniHc__files button{flex:1 1 auto;background:$soft;border-color:{$k(35, '#aab4be')};color:$ink}$b .miniHc__files button:hover{background:$tint}" . $small("$b .miniHc__files button", 'down') . "@media print{{$b} :is(.miniHc__bar,.miniHc__files){display:none}}";
        } elseif ($tool === 'refs') { // each reference carries a mark of ours, so the frame is where the theme has put it
            $b = ':is(p,li,div):has(>.miniRlR)';
            $o = ".miniRlR{display:none}$b,.item.references{--k0:var(--miniK)}" . self::vars("$b,.item.references") . "$b{margin:0 0 8px;padding:12px 16px;border:1px solid $edge;border-radius:11px;background:#fff;color:#1b2436;line-height:1.6;unicode-bidi:plaintext;text-align:start}$b a{color:$ink}"
                . ":is(p,li,div):has(>.miniRl){background:$soft;border-color:{$k(38, '#e6e9ed')}}"
                . ".miniRl{display:inline-flex;align-items:center;gap:6px;max-width:100%;box-sizing:border-box;margin:4px 0 0;padding:2px 11px;border-radius:14px;background:$tint;color:$ink;font-size:.88em;font-weight:600;text-decoration:none}.miniRl:is(:hover,:focus){background:var(--k)}$b .miniRl:is(:hover,:focus){color:#fff}" . $small('.miniRl', 'link')
                . '.item.references:has(.miniRlR) h2.label{margin-bottom:12px}' . $head('.item.references:has(.miniRlR) h2.label', 'list');
        } elseif ($tool === 'rel') {
            $b = '.miniRel.is-look';
            $o = self::vars($b) . "{$b}{gap:26px;padding-top:.8rem;border-top:0}$b .miniRel__b{flex:1 1 100%}$b h2{margin:0 0 14px;font-size:max(1.15rem,17px)}" . $head("$b #miniRel-a", 'user') . $head("$b #miniRel-s", 'same')
                . "$b ul{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(230px,100%),1fr));gap:14px}$b li{{$card};border-top:4px solid var(--k);position:relative;display:flex;flex-direction:column;padding:14px 16px;transition:transform .15s,box-shadow .15s}$b li:last-child{border-bottom:1px solid $edge}"
                . "$b li a{margin-bottom:10px;font-weight:700;color:$ink}$b li a::after{content:\"\";position:absolute;inset:0;border-radius:14px}$b li a:focus-visible{outline:0}$b li a:focus-visible::after{outline:3px solid var(--k);outline-offset:3px}"
                . "$b small{opacity:1;color:#4d5b6a}$b li small.is-issue{margin-top:auto;align-self:flex-start;padding:2px 11px;border-radius:14px;background:$tint;color:$ink;font-weight:600}$b small:not(.is-issue){margin-bottom:10px}"
                . "@media(prefers-reduced-motion:no-preference){{$b} li:hover{transform:translateY(-3px);box-shadow:0 10px 24px rgba(15,30,50,.13)}}";
        } elseif ($tool === 'hl') {
            $b = '.miniHl.is-look';
            $o = self::vars($b) . "$b ul{{$card};background:linear-gradient(120deg,$soft,#fff);border-inline-start:4px solid var(--k);padding:16px 18px;counter-reset:miniHl}$b h2.label{display:block;margin:0 0 12px;color:$ink;font-size:max(1.286rem,18px);text-align:start;white-space:normal}" . $head("$b h2.label", 'star')
                . "$b li{margin:0 0 10px;padding-inline-start:38px;min-height:26px;counter-increment:miniHl}$b li:last-child{margin:0}$b li::before{content:counter(miniHl);top:0;inset-inline-start:0;width:26px;height:26px;border-radius:50%;background:$tint;color:$ink;font-weight:700;font-size:14px;line-height:26px;text-align:center}";
        } elseif ($tool === 'card') {
            $b = '.miniTc.is-look';
            $o = self::vars($b) . "$b{--tc:var(--k)!important}$b :is(.miniTc__in,details){{$card}}$b details .miniTc__in{border:0;border-radius:0;box-shadow:none}"
                . "$b .miniTc__h{position:relative;padding:14px 18px;padding-inline-start:58px;background:linear-gradient(120deg,var(--k),{$k(55, '#07131f')})}$b .miniTc__h span{opacity:1}"
                . "$b .miniTc__h::before{content:\"\";position:absolute;inset-inline-start:18px;top:50%;margin-top:-14px;width:28px;height:28px;background:#ffd166;{$draw('shield')}}"
                . "$b .miniTc__tl{padding:24px 10px 16px;background:$soft}$b ol.miniTc__tl>li{padding-top:24px}$b .miniTc__tl li::before{box-sizing:border-box;width:16px;height:16px;top:-2px;inset-inline-start:calc(50% - 8px);background:#fff;border:4px solid var(--k)}$b .miniTc__tl li:last-child::before{background:#1d8a57;border-color:#1d8a57}"
                . "$b .miniTc__tl li+li::after{height:3px;background:{$k(45, '#fff')}}$b :is(.miniTc__tl time,.miniTc__grid small,.miniTc__idx small,.miniTc__vt small,.miniTc__grid em){color:#4d5b6a}$b .miniTc__gap{color:$ink;font-weight:700}"
                . "$b .miniTc__grid{gap:10px;padding:14px;border:0}$b .miniTc__grid div{padding:12px 14px;border:0;border-radius:11px;background:$soft}$b .miniTc__grid strong{font-size:1.45em;line-height:1.35;color:$ink}"
                . "$b :is(.miniTc__chips,.miniTc__idx) li{padding:3px 12px;font-weight:600}$b .miniTc__idx li{background:$tint;color:$ink}$b .miniTc__idx a{text-decoration:none}$b .miniTc__idx a:is(:hover,:focus){text-decoration:underline}$b .miniTc__f{background:$soft;color:#4d5b6a}"
                . "$b .miniTc__vt{padding-top:18px}$b .miniTc__vt li{border-color:{$k(35, '#fff')}}$b .miniTc__vt li:last-child{border-color:transparent}$b .miniTc__vt li::before{box-sizing:border-box;width:16px;height:16px;top:3px;inset-inline-start:-9px;background:#fff;border:4px solid var(--k)}$b .miniTc__vt li:last-child::before{background:#1d8a57;border-color:#1d8a57}"
                . "$b details summary{padding:12px 16px;border-radius:14px}$b details summary:focus-visible{outline:3px solid var(--k);outline-offset:-3px}$b .miniTc__pills span{border-color:$edge;background:$soft;font-weight:600;color:$ink}$b details[open] summary{border-color:$edge}"
                . "$b .miniTc__note{{$card};background:$soft;border-inline-start:4px solid var(--k)}"
                . "@media(max-width:560px){{$b} .miniTc__tl{padding:16px 18px;gap:12px}$b ol.miniTc__tl>li{padding:0;padding-inline-start:30px}$b .miniTc__tl li::before{inset-inline-start:0;top:3px}}";
        }
        return "@supports(color:color-mix(in srgb,red,blue)) and selector(:has(a)){{$o}}";
    }
}
