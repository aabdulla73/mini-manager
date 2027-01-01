<?php

/**
 * @file plugins/generic/miniManager/classes/KeywordBlock.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class KeywordBlock
 *
 * The block of the keyword cloud, as OJS knows blocks. It needs no folder of its own among the plugins of OJS.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use PKP\plugins\BlockPlugin;

class KeywordBlock extends BlockPlugin
{
    private static ?KeywordBlock $one = null;
    private $main;

    public static function get($plugin): KeywordBlock
    {
        if (!self::$one) {
            self::$one = new KeywordBlock();
            self::$one->main = $plugin;
        }
        return self::$one;
    }

    public function getName()
    {
        return KeywordCloud::BLOCK;
    }

    public function getDisplayName()
    {
        return KeywordCloud::t('name');
    }

    public function getDescription()
    {
        return KeywordCloud::t('desc');
    }

    public function getEnabled($contextId = null)
    {
        return true;
    }

    /** Turned on and off on the page of Mini Manager, not in the list of plugins. */
    public function getCanEnable()
    {
        return false;
    }

    public function getCanDisable()
    {
        return false;
    }

    public function getContents($templateMgr, $request = null)
    {
        return (string) Safe::run('keyword cloud', function () use ($request) {
            $request = $request ?: Application::get()->getRequest();
            $ctx = $request->getContext();
            return $ctx ? KeywordCloud::html($this->main, $request, KeywordCloud::cfg($this->main, (int) $ctx->getId())) : '';
        }, '');
    }
}
