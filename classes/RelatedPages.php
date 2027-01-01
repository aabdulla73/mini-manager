<?php

/**
 * @file plugins/generic/miniManager/classes/RelatedPages.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class RelatedPages
 *
 * The settings page of «Related articles».
 */

namespace APP\plugins\generic\miniManager\classes;

trait RelatedPages
{
    public function related($args, $request)
    {
        if (!RelatedArticles::on($this->plugin)) {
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
            $good = is_string($tok) && $tok !== '' && hash_equals((string) Compat::csrfToken($request), $tok);
            if ($act === 'step') {
                header('Content-Type: application/json; charset=utf-8');
                try {
                    session_status() === PHP_SESSION_ACTIVE && session_write_close(); // the person can go on working in another window
                    $r = $good ? RelatedArticles::work($cid, Safe::budget(4.0), $request->getUserVar('first') === '1') : ['state' => 'error', 'say' => RelatedArticles::t('stale')];
                } catch (\Throwable $e) {
                    Safe::record('related articles', $e);
                    $r = ['state' => 'error', 'say' => $e->getMessage()];
                }
                echo json_encode($r, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
                exit;
            }
            if (!$good) {
                $msg = ['stale', true];
            } elseif ($act === 'save') {
                $n = fn ($k) => min(RelatedArticles::MAX, max(1, (int) $request->getUserVar($k)));
                $this->plugin->updateSetting($cid, 'relCfg', json_encode(['a' => $request->getUserVar('a') === '1', 'an' => $n('an'), 's' => $request->getUserVar('s') === '1', 'sn' => $n('sn')]), 'string');
                $msg = ['saved', false];
            } elseif (($say = OldPlugins::act('related_articles', $cid, $act, Ui::ar())) !== '') {
                $msg = [$say, false];
            }
        }
        $tm = \APP\template\TemplateManager::getManager($request);
        $f = $this->plugin->getPluginPath();
        $say = [];
        foreach (['p.read', 'p.write', 'p.done', 'p.busy', 'p.net'] as $k) {
            $say[$k] = RelatedArticles::t($k);
        }
        $tm->addJavaScript('miniRelCfg', 'window.MINI_REL=' . json_encode(['say' => $say, 'csrf' => Compat::csrfToken($request)], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';', ['inline' => true, 'contexts' => 'backend']);
        $tm->addJavaScript('miniRel', $request->getBaseUrl() . '/' . $f . '/js/related.js?v=' . @filemtime($f . '/js/related.js'), ['contexts' => 'backend']);
        $tm->addStyleSheet('miniRelList', RelatedArticles::CSS . Look::css('rel'), ['inline' => true, 'contexts' => 'backend']); // the page is a template of Vue, which drops the one beside the list
        return $this->page($request, RelatedArticles::t('title'), RelatedArticles::body($this->plugin, $request, $cid, $msg));
    }
}
