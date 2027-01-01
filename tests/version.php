<?php
/** php version.php OJS_DIR SUBMISSION   A new version of an article, as OJS makes it; prints {id}. */
require __DIR__ . '/boot.php';
\PKP\plugins\PluginRegistry::loadPlugin('generic', 'miniManager', 1);
$s = \APP\facades\Repo::submission()->get((int) $argv[2]);
$u = \APP\facades\Repo::user()->get(1);
\PKP\core\Registry::set('user', $u);
echo json_encode(['id' => (int) \APP\facades\Repo::publication()->version($s->getCurrentPublication())]), "\n";
