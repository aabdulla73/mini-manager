<?php

/**
 * @file plugins/generic/miniManager/MiniManagerPlugin.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class MiniManagerPlugin
 *
 * Mini Manager: ten light tools for a journal, five of them in place of six older plugins. Each tool is off until a journal manager turns it on.
 */

namespace APP\plugins\generic\miniManager;

use APP\core\Application;
use APP\plugins\generic\miniManager\classes\Accessibility;
use APP\plugins\generic\miniManager\classes\Compat;
use APP\plugins\generic\miniManager\classes\Highlights;
use APP\plugins\generic\miniManager\classes\MiniManagerHandler;
use APP\plugins\generic\miniManager\classes\PublicHandler;
use APP\plugins\generic\miniManager\classes\ReferenceLinks;
use APP\plugins\generic\miniManager\classes\Reports;
use APP\plugins\generic\miniManager\classes\Safe;
use APP\plugins\generic\miniManager\classes\Tools;
use APP\plugins\generic\miniManager\classes\Ui;
use APP\template\TemplateManager;
use PKP\linkAction\LinkAction;
use PKP\linkAction\request\RedirectAction;
use PKP\plugins\GenericPlugin;
use PKP\security\Role;
use PKP\security\Validation;

class MiniManagerPlugin extends GenericPlugin
{
    public const PAGE = 'minimanager';

    /**
     * @copydoc Plugin::register()
     *
     * @param null|mixed $mainContextId
     */
    public function register($category, $path, $mainContextId = null)
    {
        $ok = parent::register($category, $path, $mainContextId);
        if (!$ok || Application::isUnderMaintenance()) {
            return $ok;
        }
        Safe::tool(ReferenceLinks::TOOL, fn () => ReferenceLinks::always($this));
        Safe::tool(Highlights::TOOL, fn () => Highlights::always());
        if (!$this->getEnabled($mainContextId)) {
            return $ok;
        }
        $cid = (int) ($mainContextId ?? $this->getCurrentContextId());
        Safe::add('LoadHandler', fn ($hook, $args) => $this->page($args));
        Safe::add('TemplateManager::setupBackendPage', fn () => $this->menu());
        $on = $cid ? array_filter(Tools::ALL, fn ($t) => Ui::on($this, $t['flag'], $cid)) : [];
        $bg = $cid && Safe::backgroundOk();
        $bg && Safe::run('report', fn () => Reports::tick($this, $cid));
        foreach ($on as $id => $t) {
            Safe::tool($id, fn () => $t['class']::register($this, $bg));
        }
        return $ok;
    }

    public function getDisplayName()
    {
        return __('plugins.generic.miniManager.displayName');
    }

    public function getDescription()
    {
        return __('plugins.generic.miniManager.description');
    }

    /** The pages of the plugin: <journal>/minimanager/… */
    private function page(array $args): bool
    {
        if (strtolower((string) $args[0]) !== self::PAGE || !Application::get()->getRequest()->getContext()) {
            return false;
        }
        $args[3] = in_array(strtolower((string) $args[1]), [Accessibility::PAGE, Reports::OP], true) ? new PublicHandler($this) : new MiniManagerHandler($this);
        return true;
    }

    /** One entry in the side menu of the dashboard, for journal managers. */
    private function menu(): bool
    {
        $request = Application::get()->getRequest();
        $ctx = $request->getContext();
        $user = $request->getUser();
        if (!$ctx || !$user || !(Validation::isSiteAdmin() || $user->hasRole([Role::ROLE_ID_MANAGER], $ctx->getId()))) {
            return false;
        }
        $tm = TemplateManager::getManager($request);
        $menu = $tm->getState('menu');
        if (is_array($menu) && $menu) {
            $menu['miniManager'] = ['name' => $this->getDisplayName(), 'url' => $this->url($request), 'isCurrent' => $request->getRequestedPage() === self::PAGE] + (Compat::is35() ? ['icon' => 'Tools'] : []);
            $tm->setState(['menu' => $menu]);
        }
        return false;
    }

    public function url($request, ?string $op = null, array $query = []): string
    {
        return $request->getDispatcher()->url($request, Application::ROUTE_PAGE, null, self::PAGE, $op, null, $query);
    }

    /**
     * @copydoc Plugin::getActions()
     */
    public function getActions($request, $actionArgs)
    {
        $actions = parent::getActions($request, $actionArgs);
        if ($this->getEnabled() && $request->getContext()) {
            array_unshift($actions, new LinkAction('settings', new RedirectAction($this->url($request)), __('plugins.generic.miniManager.open'), null));
        }
        return $actions;
    }
}
