<?php

/**
 * @file plugins/generic/miniManager/classes/KeywordPages.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class KeywordPages
 *
 * The settings page of the keyword cloud.
 */

namespace APP\plugins\generic\miniManager\classes;

trait KeywordPages
{
    public function keywords($args, $request)
    {
        if (!KeywordCloud::on($this->plugin)) {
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
            } elseif ($act === 'save') {
                $c = KeywordCloud::clean(array_combine($k = array_keys(KeywordCloud::DEF), array_map(fn ($x) => $request->getUserVar($x), $k)));
                $this->plugin->updateSetting($cid, 'kwCfg', json_encode($c, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), 'string');
                $msg = ['saved', false];
            } elseif ($act === 'put' || $act === 'out') {
                KeywordCloud::put($request, $act === 'put');
                $msg = [$act === 'put' ? 'pl.done' : 'pl.gone', false];
            } elseif ($act === 'again') {
                KeywordCloud::count($cid);
                $msg = ['did.again', false];
            } elseif (($say = OldPlugins::act(KeywordCloud::TOOL, $cid, $act, Ui::ar())) !== '') {
                $msg = [$say, false];
            }
        }
        $this->readerCss($request, KeywordCloud::CSS . implode('', array_map([KeywordCloud::class, 'lookCss'], KeywordCloud::LOOKS)));
        $f = $this->plugin->getPluginPath() . '/js/keywords.js';
        \APP\template\TemplateManager::getManager($request)->addJavaScript('miniKw', $request->getBaseUrl() . '/' . $f . '?v=' . @filemtime($f), ['contexts' => 'backend']);
        return $this->page($request, KeywordCloud::t('title'), KeywordCloud::body($this->plugin, $request, $msg));
    }
}
