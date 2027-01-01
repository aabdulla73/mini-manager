<?php

/**
 * @file plugins/generic/miniManager/classes/HowToCitePages.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class HowToCitePages
 *
 * The settings page of the citation formats.
 */

namespace APP\plugins\generic\miniManager\classes;

trait HowToCitePages
{
    public function howcite($args, $request)
    {
        if (!HowToCite::on($this->plugin)) {
            return $this->first($request);
        }
        if (!$this->isManager()) {
            http_response_code(403);
            exit;
        }
        $cid = (int) $request->getContext()->getId();
        $msg = [];
        if ($request->isPost()) {
            $tok = $request->getUserVar('csrfToken');
            $act = $request->getUserVar('act');
            if (!is_string($tok) || $tok === '' || !hash_equals((string) Compat::csrfToken($request), $tok)) {
                $msg = ['stale', true];
            } elseif ($act === 'save' && HowToCite::csl()) {
                HowToCite::save($request, $cid);
                $msg = ['saved', false];
            } elseif (($say = OldPlugins::act(HowToCite::TOOL, $cid, $act, Ui::ar())) !== '') {
                $msg = [$say, false];
            }
        }
        $this->readerCss($request, HowToCite::CSS . Look::css('cite'));
        $body = HowToCite::body($this->plugin, $request, $cid, $msg);
        if (HowToCite::$data !== '') {
            $tm = \APP\template\TemplateManager::getManager($request);
            $f = $this->plugin->getPluginPath() . '/js/howcite.js';
            $tm->addJavaScript('miniHcData', 'window.MINI_HC=' . HowToCite::$data . ';', ['inline' => true, 'contexts' => 'backend']);
            $tm->addJavaScript('miniHc', $request->getBaseUrl() . '/' . $f . '?v=' . @filemtime($f), ['contexts' => 'backend']);
        }
        return $this->page($request, HowToCite::t('title'), $body);
    }
}
