<?php

/**
 * @file plugins/generic/miniManager/classes/MiniManagerHandler.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class MiniManagerHandler
 *
 * The pages of the plugin in the dashboard, for journal managers: the first page (index) and one page for each tool.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use APP\handler\Handler;
use APP\plugins\generic\miniManager\MiniManagerPlugin;
use APP\template\TemplateManager;
use PKP\security\authorization\ContextAccessPolicy;
use PKP\security\Role;

class MiniManagerHandler extends Handler
{
    use AccessibilityPages;
    use ArticleToolPages;
    use HowToCitePages;
    use KeywordPages;
    use ReferencePages;
    use RelatedPages;
    use TransparencyPages;

    public $_isBackendPage = true;

    private MiniManagerPlugin $plugin;

    public function __construct(MiniManagerPlugin $plugin)
    {
        parent::__construct();
        $this->plugin = $plugin;
        $this->addRoleAssignment([Role::ROLE_ID_SITE_ADMIN, Role::ROLE_ID_MANAGER], array_merge(['index'], array_column(Tools::ALL, 'page')));
    }

    public function authorize($request, &$args, $roleAssignments)
    {
        $this->addPolicy(new ContextAccessPolicy($request, $roleAssignments));
        return parent::authorize($request, $args, $roleAssignments);
    }

    /** The first page: the free tools, the full manager, about. */
    public function index($args, $request)
    {
        $cid = (int) $request->getContext()->getId();
        $ar = Ui::ar();
        $say = '';
        if ($request->isPost()) {
            $tok = $request->getUserVar('csrfToken');
            $act = $request->getUserVar('act');
            $tool = $request->getUserVar('tool');
            $tool = is_string($tool) && isset(Tools::ALL[$tool]) ? $tool : '';
            if (!is_string($tok) || $tok === '' || !hash_equals(Compat::csrfToken($request), $tok)) {
                $say = 'stale';
            } elseif ($tool && ($act === 'on' || $act === 'off')) {
                $this->plugin->updateSetting($cid, Tools::ALL[$tool]['flag'], $act === 'on' ? '1' : '0', 'string');
                $say = $act === 'on' ? 'is_on' : 'is_off';
            } elseif ($tool && OldPlugins::act($tool, $cid, $act, $ar) !== '') {
                $say = $act;
            } elseif ($act === 'look_on' || $act === 'look_off') {
                $this->plugin->updateSetting($cid, Look::FLAG, $act === 'look_on' ? '1' : '0', 'string');
                $say = $act;
            } elseif ($act === 'hide' || $act === 'show') {
                $this->plugin->updateSetting($cid, 'hideFull', $act === 'hide' ? '1' : '0', 'string');
                $say = $act === 'hide' ? 'hidden' : 'shown';
            } elseif (($rp = Reports::act($this->plugin, $cid, $act)) !== '') {
                $say = $rp;
            } elseif ($act === 'leave' && FullManager::here()) {
                $this->plugin->setEnabled(false);
                return $request->redirectUrl($request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, 'management', 'settings', ['website'], null, 'plugins'));
            }
            // the answer to a form is a new page, so that loading it again sends nothing twice
            $tab = in_array($act, ['hide', 'show', 'rp_start'], true) || ($rp ?? '') !== '' && $request->getUserVar('from') === 'about' ? 'about' : 'free';
            return $request->redirectUrl($this->plugin->url($request, null, ['tab' => $tab, 'say' => $say] + ($tool ? ['tool' => $tool] : [])) . ($tool ? '#' . $tool : ($say === 'look_on' || $say === 'look_off' ? '#look' : ''))); // back to the card that was pressed
        }
        return $this->page($request, __('plugins.generic.miniManager.displayName'), FirstPage::html($this->plugin, $request, $cid, $ar), true);
    }

    /** Every page is for journal managers alone: the roles above see to it before the page begins. */
    private function isManager(): bool
    {
        return (bool) array_intersect([Role::ROLE_ID_SITE_ADMIN, Role::ROLE_ID_MANAGER], array_map('intval', (array) $this->getAuthorizedContextObject(Application::ASSOC_TYPE_USER_ROLES)));
    }

    /** The page of a tool that is off: back to the first page, where it is turned on. */
    private function first($request)
    {
        return $request->redirectUrl($this->plugin->url($request));
    }

    private function page($request, string $title, string $html, bool $first = false)
    {
        $tm = TemplateManager::getManager($request);
        $this->setupTemplate($request);
        $css = $this->plugin->getPluginPath() . '/css/pages.css';
        $tm->addStyleSheet('miniManagerPages', $request->getBaseUrl() . '/' . $css . '?v=' . @filemtime($css), ['contexts' => 'backend']);
        if ($first) {
            $js = $this->plugin->getPluginPath() . '/js/panel.js';
            $tm->addJavaScript('miniPanel', $request->getBaseUrl() . '/' . $js . '?v=' . @filemtime($js), ['contexts' => 'backend']);
        } else { // opened under its tool on the first page: without the menus of OJS (css/pages.css)
            $tm->addJavaScript('miniInPanel', 'try{if(window.frameElement&&frameElement.classList.contains("miniP__frame"))document.documentElement.classList.add("miniIn")}catch(e){}'
                // after saving the button is faded (Ui::save) until something is changed
                . '["input","change"].forEach(function(t){document.addEventListener(t,function(e){var s=e.target.form&&e.target.form.querySelector(".miniSave");if(s){s.querySelector("button").disabled=false;s=s.querySelector(".miniEd__ok");s&&s.remove();}});});', ['inline' => true, 'contexts' => 'backend']);
        }
        $back = $first ? '' : '<p class="miniBack"><a href="' . Ui::h($this->plugin->url($request)) . '">' . (Ui::ar() ? '→ كل أدوات مني منجر' : '← All tools of Mini Manager') . '</a></p><h1 class="app__pageHeading">' . Ui::h($title) . '</h1>';
        // below the settings of each tool: what the full manager adds, and how to ask for it
        $tool = $first ? false : array_search(strtolower((string) $request->getRequestedOp()), array_column(Tools::ALL, 'page'), true);
        $foot = $tool === false ? '' : FirstPage::pointer($this->plugin, $request, array_keys(Tools::ALL)[$tool]);
        $tm->assign(['pageTitle' => $title, 'miniHtml' => $back . $html . $foot]);
        return $tm->display($this->plugin->getTemplateResource('page.tpl'));
    }

    /** What readers see, shown again as an example on a page of settings: Vue drops a style beside it, so it goes to the head. */
    private function readerCss($request, string $css): void
    {
        TemplateManager::getManager($request)->addStyleSheet('miniManagerReader', $css, ['inline' => true, 'contexts' => 'backend']);
    }
}
