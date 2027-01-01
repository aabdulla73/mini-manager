<?php

/**
 * @file plugins/generic/miniManager/classes/AccessibilityPages.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class AccessibilityPages
 *
 * The check and the settings of the accessibility tool.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;

trait AccessibilityPages
{
    public function access($args, $request)
    {
        if (!Accessibility::on($this->plugin)) {
            return $this->first($request);
        }
        if (!$this->isManager()) {
            http_response_code(403);
            exit;
        }
        $ar = Ui::ar();
        $T = fn ($k, $a = []) => Accessibility::t($k, $a, $ar);
        $h = fn ($s) => Ui::h($s);
        $ctx = $request->getContext();
        $cid = (int) $ctx->getId();
        $d = $request->getDispatcher();
        $self = fn ($q = []) => $d->url($request, Application::ROUTE_PAGE, null, 'minimanager', 'access', null, $q);
        $tab = (string) $request->getUserVar('tab') === 'cfg' ? 'cfg' : 'check';
        $msg = '';
        if ($request->isPost()) {
            $tok = (string) $request->getUserVar('csrfToken');
            if (!$tok || !hash_equals((string) Compat::csrfToken($request), $tok)) {
                http_response_code(403);
                exit('csrf');
            }
            if ((string) $request->getUserVar('act') === 'run') {
                Accessibility::run($this->plugin, $request, $ctx);
                $tab = 'check';
            } elseif ((string) $request->getUserVar('act') === 'save') {
                $side = (string) $request->getUserVar('side');
                $this->plugin->updateSetting($cid, 'a11yCfg', json_encode(['toolbar' => (int) (bool) $request->getUserVar('toolbar'), 'fixes' => (int) (bool) $request->getUserVar('fixes'),
                    'side' => in_array($side, ['auto', 'left', 'right'], true) ? $side : 'auto', 'link' => (int) (bool) $request->getUserVar('link'),
                    'extra_ar' => mb_substr(trim((string) $request->getUserVar('extra_ar')), 0, 3000), 'extra_en' => mb_substr(trim((string) $request->getUserVar('extra_en')), 0, 3000),
                    'email' => filter_var(trim((string) $request->getUserVar('email')), FILTER_VALIDATE_EMAIL) ?: ''], JSON_UNESCAPED_UNICODE), 'string');
                $msg = $T('saved');
                $tab = 'cfg';
            }
        }
        $csrf = '<input type="hidden" name="csrfToken" value="' . $h(Compat::csrfToken($request)) . '">';
        $st = $d->url($request, Application::ROUTE_PAGE, null, 'minimanager', Accessibility::PAGE);
        $o = '<div class="miniAx"><p class="miniEd__lead">' . $h($T('lead')) . '</p><nav class="miniEd__tabs">';
        foreach (['check', 'cfg'] as $k) {
            $o .= '<a class="' . ($tab === $k ? 'on' : '') . '" href="' . $h($self(['tab' => $k])) . '">' . $h($T('tab.' . $k)) . '</a>';
        }
        $o .= '<a href="' . $h($st) . '" target="_blank" rel="noopener">' . $h($T('open_statement')) . ' ↗</a></nav>';
        if ($tab === 'check') {
            $r = Accessibility::last($cid);
            $o .= '<form method="post" class="miniEd__bar" onsubmit="this.querySelector(\'span\').textContent=this.dataset.wait" data-wait="' . $h($T('wait')) . '" action="' . $h($self()) . '">' . $csrf . '<button class="pkpButton miniRs__send" name="act" value="run">' . $h($T('run')) . '</button> <span class="miniEd__muted">'
                . $h(!empty($r['at']) ? $T('last', ['d' => $r['at']]) : $T('never')) . '</span></form>';
            if (!empty($r['at'])) {
                $sc = (int) $r['score'];
                $whole = !array_filter($r['pages'], fn ($p) => !empty($p['fail'])); // no score for a check that is not whole
                $o .= '<div class="miniAx__sum"><div class="miniAx__score s' . ($whole && $sc >= 85 ? 'ok' : ($whole && $sc < 60 ? 'bad' : 'mid')) . '"><b>' . ($whole ? $sc : '–') . '</b><span>' . $h($T('score')) . '</span></div>'
                    . '<div><b>' . count(array_filter($r['pages'], fn ($p) => $p['key'] !== 'all' && empty($p['fail']))) . '</b><span>' . $h($T('pages')) . '</span></div>'
                    . '<div class="sev-high"><b>' . (int) $r['count']['high'] . '</b><span>' . $h($T('sev.high')) . '</span></div>'
                    . '<div class="sev-med"><b>' . (int) $r['count']['med'] . '</b><span>' . $h($T('sev.med')) . '</span></div>'
                    . '<div class="sev-low"><b>' . (int) $r['count']['low'] . '</b><span>' . $h($T('sev.low')) . '</span></div>'
                    . '<div class="live"><b>' . (int) $r['live'] . '</b><span>' . $h($T('fixed_live')) . '</span></div></div>';
                $row = function (array $it) use ($T, $h): string {
                    $a = ['n' => $it[2], 't' => $it[5] ?? '', 'l' => $it[3][0] ?? '', 'c' => $it[3][0] ?? '', 'r' => $it[3][1] ?? ''];
                    $ex = in_array($it[0], ['alt', 'link', 'button', 'label', 'zoom'], true) && $it[3] ? '<details><summary>…</summary><pre dir="ltr">' . $h(implode("\n", array_slice($it[3], 0, 3))) . '</pre></details>' : '';
                    return '<tr><td><span class="miniAx__sev ' . $it[1] . '">' . $h($T('sev.' . $it[1])) . '</span></td><td>' . $h($T('c.' . $it[0], $a)) . $ex . '</td><td>'
                        . ($it[4] ? '<span class="miniAx__auto">✓ ' . $h($T('auto')) . '</span> ' : '') . $h($T('f.' . $it[0])) . '</td></tr>';
                };
                foreach ($r['pages'] as $p) {
                    $o .= '<h3 class="miniAx__page">' . $h($T('p.' . $p['key'])) . ($p['url'] !== '' ? ' <a href="' . $h($p['url']) . '" target="_blank" rel="noopener"><bdi dir="ltr">' . $h(preg_replace('#^https?://[^/]+#', '', $p['url'])) . '</bdi></a>' : '') . '</h3>';
                    if (!empty($p['fail'])) {
                        $o .= '<div class="miniEd__err">' . $h($T('c.fail', ['e' => $p['fail']])) . '</div>';
                    } elseif (!$p['items']) {
                        $o .= '<p class="miniGood">' . $h($T('ok')) . '</p>';
                    } else {
                        $o .= '<table class="miniEd__table miniAx__tbl"><tbody>' . implode('', array_map($row, $p['items'])) . '</tbody></table>';
                    }
                }
                $o .= '<h3 class="miniAx__page">' . $h($T('content')) . '</h3>' . ($r['content'] ? '<table class="miniEd__table miniAx__tbl"><tbody>' . implode('', array_map($row, $r['content'])) . '</tbody></table>' : '<p class="miniGood">' . $h($T('ok')) . '</p>');
            }
        } else {
            $c = Accessibility::cfg($this->plugin, $cid);
            $chk = fn ($k) => !empty($c[$k]) ? ' checked' : '';
            $o .= '<form method="post" class="miniAx__cfg" action="' . $h($self(['tab' => 'cfg'])) . '">' . $csrf
                . '<label class="miniAx__chk"><input type="checkbox" name="toolbar" value="1"' . $chk('toolbar') . '> <b>' . $h($T('cfg.toolbar')) . '</b></label><p class="miniEd__muted">' . $h($T('cfg.toolbar_d')) . '</p>'
                . '<label class="miniAx__chk"><input type="checkbox" name="fixes" value="1"' . $chk('fixes') . '> <b>' . $h($T('cfg.fixes')) . '</b></label><p class="miniEd__muted">' . $h($T('cfg.fixes_d')) . '</p>'
                . '<label>' . $h($T('cfg.side')) . ' <select name="side">';
            foreach (['auto', 'left', 'right'] as $s) {
                $o .= '<option value="' . $s . '"' . ($c['side'] === $s ? ' selected' : '') . '>' . $h($T('side.' . $s)) . '</option>';
            }
            $o .= '</select></label><h3>' . $h($T('cfg.statement')) . '</h3><p class="miniEd__muted">' . $h($T('cfg.statement_d')) . '</p>'
                . '<label class="miniAx__chk"><input type="checkbox" name="link" value="1"' . $chk('link') . '> ' . $h($T('cfg.statement_link')) . '</label>'
                . '<label class="miniAx__wide">' . $h($T('cfg.email')) . '<input type="email" name="email" dir="ltr" value="' . $h($c['email']) . '"></label>'
                . '<label class="miniAx__wide">' . $h($T('cfg.extra_ar')) . '<textarea name="extra_ar" rows="3" dir="rtl">' . $h($c['extra_ar']) . '</textarea></label>'
                . '<label class="miniAx__wide">' . $h($T('cfg.extra_en')) . '<textarea name="extra_en" rows="3" dir="ltr">' . $h($c['extra_en']) . '</textarea></label>'
                . Ui::save($h($T('save')), $h($msg)) . '</form>';
        }
        return $this->page($request, $T('title'), $o . '</div>');
    }
}
