<?php

/**
 * @file plugins/generic/miniManager/classes/ReferencePages.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class ReferencePages
 *
 * The settings page of the reference links.
 */

namespace APP\plugins\generic\miniManager\classes;

trait ReferencePages
{
    public function reflinks($args, $request)
    {
        if (!ReferenceLinks::on($this->plugin)) {
            return $this->first($request);
        }
        if (!$this->isManager()) {
            http_response_code(403);
            exit;
        }
        $ctx = $request->getContext();
        $cid = (int) $ctx->getId();
        $msg = [];
        if ($request->isPost()) {
            $tok = $request->getUserVar('csrfToken');
            $act = $request->getUserVar('act');
            $good = is_string($tok) && $tok !== '' && hash_equals((string) Compat::csrfToken($request), $tok);
            if ($act === 'step') {
                header('Content-Type: application/json; charset=utf-8');
                try {
                    session_status() === PHP_SESSION_ACTIVE && session_write_close(); // the person can go on working in another window
                    $r = $good ? ReferenceLinks::work($this->plugin, $ctx, Safe::budget(4.0), $request->getUserVar('first') === '1') : ['state' => 'error', 'say' => ReferenceLinks::t('stale')];
                } catch (\Throwable $e) {
                    Safe::record('reference links', $e);
                    $r = ['state' => 'error', 'say' => $e->getMessage()];
                }
                echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                exit;
            }
            $s = fn ($k) => is_scalar($v = $request->getUserVar($k)) ? (string) $v : '';
            try {
                if (!$good) {
                    $msg = ['stale', true];
                } elseif ($act === 'save') {
                    $this->plugin->updateSetting($cid, 'rlCfg', json_encode(array_map(fn ($k) => $s($k) === '1', array_combine($k = array_keys(ReferenceLinks::DEF), $k))), 'string');
                    $msg = ['saved', false];
                } elseif (($act === 'drop' || $act === 'restore') && ReferenceLinks::change($cid, (int) $s('id'), $s('key'), $act === 'restore')) {
                    $msg = [$act === 'drop' ? 'dropped' : 'restored', false];
                } elseif (($say = OldPlugins::act(ReferenceLinks::TOOL, $cid, $act, Ui::ar())) !== '') {
                    $msg = ['', false, $say];
                }
            } catch (\Throwable $e) {
                Safe::record('reference links', $e);
                $msg = ['', true, $e->getMessage()];
            }
        }
        $say = [];
        foreach (['p.go', 'p.done', 'p.busy', 'p.net', 'p.n'] as $k) {
            $say[$k] = ReferenceLinks::t($k);
        }
        $tm = \APP\template\TemplateManager::getManager($request);
        $f = $this->plugin->getPluginPath() . '/js/reflinks.js';
        $tm->addJavaScript('miniRlCfg', 'window.MINI_RL=' . json_encode(['say' => $say, 'csrf' => Compat::csrfToken($request)], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';', ['inline' => true, 'contexts' => 'backend']);
        $tm->addJavaScript('miniRl', $request->getBaseUrl() . '/' . $f . '?v=' . @filemtime($f), ['contexts' => 'backend']);
        return $this->page($request, ReferenceLinks::t('title'), ReferenceLinks::body($this->plugin, $request, $cid, $msg));
    }
}
