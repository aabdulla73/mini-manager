<?php
/** php set.php OJS_DIR plugin:setting=value …   Plugin settings of journal 1 («mini:» = Mini Manager, «full:» = the switches of the full manager for the whole site). */
require __DIR__ . '/boot.php';
\PKP\plugins\PluginRegistry::loadPlugin('generic', 'miniManager', 1);
use APP\plugins\generic\miniManager\classes\Compat;
foreach (array_slice($argv, 2) as $a) {
    [$n, $v] = explode('=', $a, 2);
    [$p, $k] = explode(':', $n);
    Compat::putPluginSetting(['mini' => 'minimanagerplugin', 'full' => 'ojsmanagerplugin'][$p] ?? $p, $p === 'full' ? (Compat::is35() ? null : 0) : 1, $k, $v, $k === 'enabled' ? 'bool' : 'string');
}
