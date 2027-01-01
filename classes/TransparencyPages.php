<?php

/**
 * @file plugins/generic/miniManager/classes/TransparencyPages.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class TransparencyPages
 *
 * The settings page of the transparency card.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use Illuminate\Support\Facades\DB;

trait TransparencyPages
{
    public function transparency($args, $request)
    {
        if (!TransparencyCard::on($this->plugin)) {
            return $this->first($request);
        }
        if (!$this->isManager()) {
            http_response_code(403);
            exit;
        }
        $ar = Ui::ar();
        $T = fn ($k, $a = []) => TransparencyCard::t($k, $a, $ar);
        $h = fn ($s) => Ui::h($s);
        $ctx = $request->getContext();
        $cid = (int) $ctx->getId();
        $d = $request->getDispatcher();
        $self = fn ($q = []) => $d->url($request, Application::ROUTE_PAGE, null, 'minimanager', 'transparency', null, $q);
        $tab = in_array((string) $request->getUserVar('tab'), ['rules', 'look', 'articles'], true) ? (string) $request->getUserVar('tab') : 'rules';
        $c = TransparencyCard::cfg($this->plugin, $cid);
        $msg = '';
        $unsaved = $card = false;
        $pfl = TransparencyCard::pflState($cid);
        if ($request->isPost()) {
            $tok = (string) $request->getUserVar('csrfToken');
            if (!$tok || !hash_equals((string) Compat::csrfToken($request), $tok)) {
                http_response_code(403);
                exit('csrf');
            }
            $act = (string) $request->getUserVar('act');
            $in = fn ($k) => $request->getUserVar($k);
            $which = $in('form') === 'look' ? 'look' : 'rules';
            if (in_array($act, ['rules', 'preview', 'look', 'card'], true)) {
                $tab = $act === 'look' || ($act === 'card' && $which === 'look') ? 'look' : 'rules';
                $c = $tab === 'look' ? TransparencyCard::fromLook($c, $in) : TransparencyCard::fromRules($c, $in);
                if ($tab === 'rules' && (($c['ref'] === 'iss' && !$c['issueId']) || (in_array($in('ref'), ['pub', 'sub'], true) && $c['start'] === ''))) {
                    $msg = '<div class="miniEd__warn">' . $h($T('r.empty')) . '</div>';
                }
                if ($tab === 'rules' && $in('secmode') === 'some' && !$c['sections']) {
                    $msg .= '<div class="miniEd__warn">' . $h($T('r.nosec')) . '</div>';
                }
                if ($act === 'rules' || $act === 'look') {
                    $this->plugin->updateSetting($cid, 'tcCfg', json_encode($c, JSON_UNESCAPED_UNICODE), 'string');
                    TransparencyCard::forget($cid);
                    $msg = '<div class="miniEd__ok" role="status">' . $h($T('saved')) . '</div>' . $msg;
                } else {
                    $unsaved = json_encode($c) !== json_encode(TransparencyCard::cfg($this->plugin, $cid));
                    $card = $act === 'card';
                }
            } elseif ($act === 'over') {
                $over = TransparencyCard::overrides($this->plugin, $cid);
                foreach ((array) $in('ov') as $sid => $v) {
                    $sid = (int) $sid;
                    if ($v === 'show' || $v === 'hide') {
                        $over[$sid] = $v;
                    } else {
                        unset($over[$sid]);
                    }
                }
                $this->plugin->updateSetting($cid, 'tcOverride', json_encode($over), 'string');
                TransparencyCard::forget($cid);
                $msg = '<div class="miniEd__ok">' . $h($T('saved')) . '</div>';
                $tab = 'articles';
            } elseif ($act === 'pfl_import' && $pfl) {
                $c = TransparencyCard::fromPfl($c, $pfl['s']);
                $this->plugin->updateSetting($cid, 'tcCfg', json_encode($c, JSON_UNESCAPED_UNICODE), 'string');
                TransparencyCard::forget($cid);
                $msg = '<div class="miniEd__ok">' . $h($T('pfl.imported')) . '</div>';
            } elseif (($act === 'pfl_off' || $act === 'pfl_on') && $pfl) {
                Compat::putPluginSetting('pflplugin', $cid, 'enabled', $act === 'pfl_on' ? '1' : '0', 'bool');
                $pfl = TransparencyCard::pflState($cid);
                $msg = '<div class="miniEd__ok">' . $h($T($act === 'pfl_on' ? 'pfl.enabled' : 'pfl.disabled')) . '</div>';
            }
        }
        $csrf = '<input type="hidden" name="csrfToken" value="' . $h(Compat::csrfToken($request)) . '">';
        $o = '<div class="miniTcA">' . $msg . '<p class="miniEd__lead">' . $h($T('lead')) . '</p>';
        if ($pfl) {
            $o .= '<form method="post" class="miniEd__' . ($pfl['enabled'] ? 'warn' : 'bar') . '" action="' . $h($self(['tab' => $tab])) . '">' . $csrf . '<span>' . $h($T($pfl['enabled'] ? 'pfl.on' : 'pfl.off')) . '</span> '
                . '<button class="pkpButton" name="act" value="pfl_import">' . $h($T('pfl.import')) . '</button> '
                . '<button class="pkpButton" name="act" value="' . ($pfl['enabled'] ? 'pfl_off' : 'pfl_on') . '">' . $h($T($pfl['enabled'] ? 'pfl.disable' : 'pfl.enable')) . '</button></form>';
        }
        $o .= '<nav class="miniEd__tabs">';
        foreach (['rules', 'look', 'articles'] as $k) {
            $o .= '<a class="' . ($tab === $k ? 'on' : '') . '" href="' . $h($self(['tab' => $k])) . '">' . $h($T('tab.' . $k)) . '</a>';
        }
        $o .= '</nav>';
        $chk = fn ($name, $on, $label, $val = '1') => '<label class="miniTcA__opt"><input type="checkbox" name="' . $h($name) . '" value="' . $h($val) . '"' . ($on ? ' checked' : '') . '> ' . $h($label) . '</label>';
        $rad = fn ($name, $val, $cur, $label) => '<label class="miniTcA__opt"><input type="radio" name="' . $h($name) . '" value="' . $h($val) . '"' . ($cur === $val ? ' checked' : '') . '> ' . $h($label) . '</label>';
        // one choice with the field it needs: the field is there only while the choice is on (css)
        $opt = function ($name, $val, $on, $label, $field = '') use ($h) {
            $id = 'miniTc-' . $name . '-' . $val;
            return '<div class="miniTcA__ch"><input type="radio" id="' . $h($id) . '" name="' . $h($name) . '" value="' . $h($val) . '"' . ($on ? ' checked' : '') . '><label for="' . $h($id) . '">' . $h($label) . '</label>'
                . ($field !== '' ? '<div class="miniTcA__fld">' . $field . '</div>' : '') . '</div>';
        };
        $statsUrl = $h($self(['tab' => 'articles']));
        $btns = fn (string $save, bool $count) => '<p class="miniEd__bar"><button class="pkpButton miniRs__send" name="act" value="' . $save . '">' . $h($T('save')) . '</button> <button class="pkpButton" name="act" value="card" formaction="#miniTcCp">' . $h($T('card')) . '</button> '
            . ($count ? '<button class="pkpButton" name="act" value="preview">' . $h($T('preview')) . '</button> ' : '') . '<a class="pkpButton" href="' . $statsUrl . '">' . $h($T('stats')) . '</a></p>';
        $cardBox = fn () => $card ? ($unsaved ? '<p class="miniEd__warnTxt">' . $h($T('pv.unsaved')) . '</p>' : '') . TransparencyCard::cardPreview($this->plugin, $c, $ctx, (int) $request->getUserVar('sid'), $request, $ar) : '';
        if ($tab === 'rules') {
            $secs = TransparencyCard::sections($cid, $ar);
            $issues = DB::table('issues')->where('journal_id', $cid)->where('published', 1)->orderBy('date_published')->get(['issue_id', 'volume', 'number', 'year', 'date_published']);
            $now = $c['ref'] === 'iss' ? ($c['issueId'] ? 'iss' : 'all') : ($c['start'] === '' ? 'all' : $c['ref']);
            $month = fn ($k) => '<label>' . $h($T('r.month')) . ' <input type="month" name="start_' . $k . '" value="' . $h($now === $k ? $c['start'] : '') . '"></label>';
            $sel = '<label>' . $h($T('r.issue')) . ' <select name="issueId"><option value="0">' . $h($T('r.issue_none')) . '</option>';
            foreach ($issues as $is) {
                $lbl = trim(($is->volume ? ($ar ? 'المجلد ' : 'Vol. ') . $is->volume . ' ' : '') . ($is->number !== null && $is->number !== '' ? ($ar ? 'العدد ' : 'No. ') . $is->number . ' ' : '') . ($is->year ? '(' . $is->year . ')' : ''));
                $sel .= '<option value="' . (int) $is->issue_id . '"' . ((int) $is->issue_id === $c['issueId'] ? ' selected' : '') . '>' . $h($lbl !== '' ? $lbl : '#' . $is->issue_id) . ' · ' . $h(substr((string) $is->date_published, 0, 10)) . '</option>';
            }
            $sel .= '</select></label>';
            $boxes = '';
            foreach ($secs as $id => [$name, $rev]) {
                $boxes .= $chk('sections[]', in_array($id, $c['sections'], true), $name . ' (' . $T($rev ? 'r.reviewed' : 'r.not_reviewed') . ')', (string) $id);
            }
            $notes = '<label>' . $h($T('r.note_ar')) . '<textarea name="note_ar" dir="rtl" rows="2">' . $h($c['note_ar']) . '</textarea></label><label>' . $h($T('r.note_en')) . '<textarea name="note_en" dir="ltr" rows="2">' . $h($c['note_en'])
                . '</textarea></label><span class="miniEd__muted">' . $h($T('r.note_h')) . '</span>';
            $q = fn (int $n, string $body) => '<fieldset class="miniTcA__q"><legend><b>' . $n . '</b> ' . $h($T('q' . $n)) . '</legend>' . (isset(TransparencyCard::S['q' . $n . '_h']) ? '<p class="miniEd__muted">' . $h($T('q' . $n . '_h')) . '</p>' : '') . $body . '</fieldset>';
            $t = TransparencyCard::preview($this->plugin, $cid, $c);
            $o .= '<div class="miniTcA__pv" id="miniTcCount"><h3>' . $h($T($unsaved ? 'pv.h2' : 'pv.h')) . '</h3><p class="miniTcA__sum">' . $h($T('pv.sum', ['a' => $t['tot']['full'], 'n' => $t['n'], 'l' => $t['tot']['legacy'], 'o' => $t['tot']['off']])) . '</p>'
                . ($unsaved && !$card ? '<p class="miniEd__warnTxt">' . $h($T('pv.unsaved')) . '</p>' : '') . '</div>'
                . '<form method="post" action="' . $h($self(['tab' => 'rules'])) . '">' . $csrf . '<input type="hidden" name="form" value="rules">'
                . $q(1, $opt('ref', 'all', $now === 'all', $T('r.ref.all')) . $opt('ref', 'pub', $now === 'pub', $T('r.ref.pub'), $month('pub')) . $opt('ref', 'sub', $now === 'sub', $T('r.ref.sub'), $month('sub')) . ($issues->count() ? $opt('ref', 'iss', $now === 'iss', $T('r.ref.iss'), $sel) : ''))
                . $q(2, $opt('secmode', 'all', !$c['sections'], $T('r.sec.all')) . $opt('secmode', 'some', (bool) $c['sections'], $T('r.sec.some'), $boxes)
                    . '<p class="miniTcA__sub">' . $h($T('r.auto')) . '</p>' . $chk('noReview', $c['noReview'], $T('r.noReview')) . $chk('dates', $c['dates'], $T('r.dates')))
                . $q(3, $opt('legacy', 'note', $c['legacy'] === 'note', $T('r.legacy.note'), $notes) . $opt('legacy', 'dates', $c['legacy'] === 'dates', $T('r.legacy.dates')) . $opt('legacy', 'none', $c['legacy'] === 'none', $T('r.legacy.none')))
                . $btns('rules', true) . $cardBox() . '</form>';
        } elseif ($tab === 'look') {
            $o .= '<form method="post" action="' . $h($self(['tab' => 'look'])) . '">' . $csrf . '<input type="hidden" name="form" value="look"><div class="miniTcA__grid"><div>'
                . '<fieldset><legend>' . $h($T('l.style')) . '</legend>';
            foreach (TransparencyCard::STYLES as $s) {
                $o .= $rad('style', $s, $c['style'], $T('l.style.' . $s));
            }
            $o .= '</fieldset><fieldset><legend>' . $h($T('l.place')) . '</legend>' . $rad('place', 'main', $c['place'], $T('l.place.main')) . $rad('place', 'details', $c['place'], $T('l.place.details')) . '</fieldset>'
                . '<fieldset><legend>' . $h($T('l.color')) . '</legend>' . $rad('color', 'theme', $c['color'], $T('l.color.theme'))
                . '<label class="miniTcA__opt"><input type="radio" name="color" value="own"' . ($c['color'] === 'own' ? ' checked' : '') . '> ' . $h($T('l.color.own')) . ' <input type="color" name="hex" value="' . $h($c['hex']) . '"></label></fieldset>'
                . '<fieldset><legend>' . $h($T('l.items')) . '</legend>';
            foreach (TransparencyCard::ITEMS as $i) {
                $o .= $chk('items[]', in_array($i, $c['items'], true), $T('i.' . $i), $i);
            }
            $o .= '</fieldset></div><div><fieldset><legend>' . $h($T('l.indexes')) . '</legend><p class="miniEd__muted">' . $h($T('l.indexes_h')) . '</p>';
            foreach (TransparencyCard::PRESETS as $k => [$name, $tpl]) {
                $o .= '<div class="miniTcA__ix">' . $chk('idx[]', in_array($k, $c['idx'], true), $name, $k)
                    . '<input type="url" name="idxUrl[' . $h($k) . ']" value="' . $h($c['idxUrl'][$k] ?? '') . '" placeholder="' . $h($tpl !== '' ? $T('l.auto') : $T('l.link')) . '" dir="ltr"></div>';
            }
            $o .= '<p><label>' . $h($T('l.others')) . '<textarea name="others" rows="3" dir="auto" placeholder="EBSCO | https://…">' . $h($c['others']) . '</textarea></label></p></fieldset>'
                . '<fieldset>' . $chk('cope', $c['cope'], $T('l.cope'))
                . '<p><label>' . $h($T('l.society')) . '<input type="text" name="society" value="' . $h($c['society']) . '"></label></p>'
                . '<p><label>' . $h($T('l.society_url')) . '<input type="url" name="societyUrl" value="' . $h($c['societyUrl']) . '" dir="ltr"></label></p></fieldset></div></div>'
                . $btns('look', false) . $cardBox() . '</form>';
        } else {
            $q = trim((string) $request->getUserVar('q'));
            $page = max(1, (int) $request->getUserVar('pg'));
            $f = (string) $request->getUserVar('why');
            $f = in_array($f, TransparencyCard::WHY, true) ? $f : '';
            $rows = TransparencyCard::rows($cid);
            $titles = Ui::titles(array_keys($rows), $ar);
            if ($q !== '') {
                $rows = array_filter($rows, fn ($r) => (string) $r['sid'] === $q || mb_stripos($titles[$r['sid']] ?? '', $q) !== false);
            }
            $per = 50;
            $over = TransparencyCard::overrides($this->plugin, $cid);
            $secs = TransparencyCard::sections($cid, $ar);
            $is = TransparencyCard::issueStart($c);
            $dec = array_map(fn ($r) => TransparencyCard::decide($c, $r, $over, $secs, $is), $rows);
            if ($f !== '') {
                $rows = array_filter($rows, fn ($r) => $dec[$r['sid']][1] === $f);
            }
            $all = count($rows);
            $page = min($page, max(1, (int) ceil($all / $per)));
            $rows = array_slice($rows, ($page - 1) * $per, $per, true);
            $keep = array_filter(['tab' => 'articles', 'q' => $q, 'why' => $f]);
            $pv = TransparencyCard::preview($this->plugin, $cid, $c);
            $o .= '<p>' . $h($T('a.lead')) . '</p><div class="miniTcA__grid"><table class="miniEd__table no-num miniTcA__why"><thead><tr><th>' . $h($T('a.state')) . '</th><th>' . $h($T('a.reason')) . '</th><th>' . $h($T('a.n')) . '</th></tr></thead><tbody>';
            foreach (TransparencyCard::WHY as $w) {
                [$st, $n] = $pv['why'][$w] ?? ['', 0];
                if ($n) {
                    $o .= '<tr' . ($f === $w ? ' class="on"' : '') . '><td><span class="miniTcA__st ' . $st . '">' . $h($T('st.' . $st)) . '</span></td><td>' . $h($T('why.' . $w)) . '</td><td><a class="miniTcA__n" data-why="' . $w . '" href="' . $h($self(['tab' => 'articles', 'why' => $w])) . '#miniTcList">' . $n . '</a></td></tr>';
                }
            }
            $o .= '<tr><td></td><td><b>' . $h($T('a.all')) . '</b></td><td><a class="miniTcA__n" data-why="" href="' . $h($self(['tab' => 'articles'])) . '#miniTcList">' . $pv['n'] . '</a></td></tr></tbody></table>';
            if ($pv['years']) {
                $max = max(1, ...array_map(fn ($y) => array_sum($y), array_values($pv['years'])));
                $o .= '<div class="miniTcA__pv"><h3>' . $h($T('a.years')) . '</h3><p class="miniTcA__legend"><span class="f"></span>' . $h($T('pv.full')) . ' <span class="l"></span>' . $h($T('pv.leg')) . ' <span class="o"></span>' . $h($T('pv.off')) . '</p><table class="miniTcA__yrs"><thead><tr><th>' . $h($T('pv.year')) . '</th><th></th><th></th></tr></thead><tbody>';
                foreach ($pv['years'] as $y => $v) {
                    $o .= '<tr><td>' . ($y ?: '—') . '</td><td class="miniTcA__bar"><i class="f" style="width:' . round(100 * $v['full'] / $max, 1) . '%"></i><i class="l" style="width:' . round(100 * $v['legacy'] / $max, 1)
                        . '%"></i><i class="o" style="width:' . round(100 * $v['off'] / $max, 1) . '%"></i></td><td><bdi dir="ltr">' . $v['full'] . ' / ' . $v['legacy'] . ' / ' . $v['off'] . '</bdi></td></tr>';
                }
                $o .= '</tbody></table></div>';
            }
            $o .= '</div>' . ($f !== '' ? '<p id="miniTcList" class="miniEd__bar"><b>' . $h($T('a.filter', ['w' => $T('why.' . $f)])) . '</b> <a href="' . $h($self(['tab' => 'articles'])) . '#miniTcList">' . $h($T('a.clear')) . '</a></p>' : '<span id="miniTcList"></span>');
            $o .= '<form method="get" class="miniEd__bar" action="' . $h($self()) . '"><input type="hidden" name="tab" value="articles"><input type="hidden" name="why" value="' . $f . '">'
                . '<input type="search" name="q" value="' . $h($q) . '" placeholder="' . $h($T('a.search')) . '"> <button class="pkpButton">' . $h($T('a.go')) . '</button></form>'
                . '<form method="post" action="' . $h($self($keep + ['pg' => $page])) . '">' . $csrf . '<table class="miniEd__table"><thead><tr><th>' . $h($T('a.id')) . '</th><th>' . $h($T('a.art')) . '</th><th>'
                . $h($T('a.pub')) . '</th><th>' . $h($T('a.state')) . '</th><th>' . $h($T('a.why')) . '</th><th>' . $h($T('a.choice')) . '</th></tr></thead><tbody>';
            foreach ($rows as $sid => $r) {
                [$st, $why] = $dec[$sid];
                $url = $d->url($request, Application::ROUTE_PAGE, null, 'article', 'view', [$sid]);
                $cur = $over[$sid] ?? '';
                $o .= '<tr><td>' . $sid . '</td><td><a href="' . $h($url) . '" target="_blank" rel="noopener">' . $h(mb_substr($titles[$sid] ?? ('#' . $sid), 0, 140)) . '</a></td><td dir="ltr">' . $h(substr($r['pub'], 0, 10))
                    . '</td><td><span class="miniTcA__st ' . $st . '">' . $h($T('st.' . $st)) . '</span></td><td>' . $h($T('why.' . $why)) . '</td><td><select name="ov[' . $sid . ']">'
                    . '<option value="">' . $h($T('a.auto')) . '</option><option value="show"' . ($cur === 'show' ? ' selected' : '') . '>' . $h($T('a.show')) . '</option><option value="hide"' . ($cur === 'hide' ? ' selected' : '') . '>' . $h($T('a.hide')) . '</option></select></td></tr>';
            }
            $o .= ($rows ? '' : '<tr><td colspan="6">' . $h($T('a.zero')) . '</td></tr>') . '</tbody></table><p class="miniEd__bar"><button class="pkpButton miniRs__send" name="act" value="over">' . $h($T('a.save')) . '</button> ';
            if ($page > 1) {
                $o .= '<a class="pkpButton" href="' . $h($self($keep + ['pg' => $page - 1])) . '">' . $h($T('a.prev')) . '</a> ';
            }
            if ($page * $per < $all) {
                $o .= '<a class="pkpButton" href="' . $h($self($keep + ['pg' => $page + 1])) . '">' . $h($T('a.more')) . '</a>';
            }
            $o .= ' <span class="miniEd__muted">' . (($page - 1) * $per + min(1, $all)) . '–' . min($all, $page * $per) . ' / ' . $all . '</span></p></form>';
        }
        $o .= '</div>';
        return $this->page($request, $T('title'), $o);
    }
}
