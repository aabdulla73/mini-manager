<?php

/**
 * @file plugins/generic/miniManager/classes/PublicHandler.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class PublicHandler
 *
 * The pages of the plugin that everybody may read: the accessibility statement of the journal, and the proof that a report came from it (Reports).
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\handler\Handler;
use APP\plugins\generic\miniManager\MiniManagerPlugin;
use APP\template\TemplateManager;

class PublicHandler extends Handler
{
    public function __construct(private MiniManagerPlugin $plugin)
    {
        parent::__construct();
    }

    public function report($args, $request)
    {
        $ctx = $request->getContext();
        $a = $ctx ? Reports::proof((int) $ctx->getId(), $request->getUserVar('c')) : null;
        if (!$a) {
            $this->none();
        }
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        echo json_encode($a);
        exit;
    }

    private function none(): void
    {
        if (method_exists('PKP\core\Dispatcher', 'handle404')) {
            \PKP\core\Dispatcher::handle404(); // 3.4: answers 404 and ends
        }
        throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    public function accessibility($args, $request)
    {
        $ctx = $request->getContext();
        if (!$ctx || !Accessibility::on($this->plugin)) {
            $this->none();
        }
        $this->setupTemplate($request);
        $tm = TemplateManager::getManager($request);
        $tm->assign(['miniTitle' => Accessibility::t('st.title'), 'miniHtml' => Accessibility::statement($this->plugin, $request, $ctx, Ui::ar())]);
        return $tm->display($this->plugin->getTemplateResource('public.tpl'));
    }
}
