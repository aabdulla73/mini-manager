<?php

/**
 * @file plugins/generic/miniManager/classes/FullManager.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class FullManager
 *
 * Living beside the full OJS Manager. A tool that the full manager runs in this journal stands aside here, so that readers never see it
 * twice; the others go on. Nothing is written: when the full manager is turned off or removed, the tools of this plugin are back at once.
 * How settings and data are kept, for the full manager to take over: docs/MOVING.md.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use PKP\plugins\PluginRegistry;

class FullManager
{
    private const NAME = 'ojsmanagerplugin';
    private const BLOCK = 'ojsmkeywordsblock';

    /** The full manager, when it is installed and works on this site. */
    private static function plugin()
    {
        $p = PluginRegistry::getPlugin('generic', self::NAME);
        $safe = '\\APP\\plugins\\generic\\ojsManager\\OjsmSafe'; // in its safe mode it is on, and shows nothing
        return $p && $p->getEnabled() && !(is_callable([$safe, 'safeMode']) && $safe::safeMode()) ? $p : null;
    }

    public static function here(): bool
    {
        return (bool) Safe::run('full manager', fn () => self::plugin() !== null, false);
    }

    /** Does the full manager show this tool in the journal of this page? Asked when the page is made: by then every plugin is there. */
    public static function runs(string $tool): bool
    {
        return (bool) Safe::run('full manager', function () use ($tool) {
            $p = self::plugin();
            if (!$p) {
                return false;
            }
            if (method_exists($p, 'runsTool')) { // a later version may say so itself
                if ($p->runsTool($tool) || isset(OldPlugins::REPLACES[$tool])) {
                    return (bool) $p->runsTool($tool);
                }
                $ed = '\\APP\\plugins\\generic\\ojsManager\\OjsmEd'; // up to 1.139 it answers for the first five tools alone: then ask its own switch
                return is_callable([$ed, 'on']) && $ed::on($p, Tools::ALL[$tool]['flag']);
            }
            if ((string) $p->getSetting(Application::CONTEXT_SITE, Tools::ALL[$tool]['flag']) !== '1') {
                return false;
            }
            if ($tool === KeywordCloud::TOOL) { // our block goes on in its place until that of the full manager has one
                $side = (array) Application::get()->getRequest()->getContext()?->getData('sidebar');
                return !in_array(KeywordCloud::BLOCK, $side, true) || in_array(self::BLOCK, $side, true);
            }
            return true;
        }, false);
    }
}
