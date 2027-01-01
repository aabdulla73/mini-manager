<?php
/** php export.php OJS_DIR   Prints the file that OJS itself makes for Crossref of the paper «soil1». */
require __DIR__ . '/boot.php';

use APP\facades\Repo;
use Illuminate\Support\Facades\DB;
use PKP\plugins\PluginRegistry;

$ctx = \APP\core\Application::get()->getRequest()->getContext();
PluginRegistry::loadPlugin('generic', 'miniManager', 1);
$cr = PluginRegistry::loadPlugin('generic', 'crossref', 1);
$x = PluginRegistry::getPlugin('importexport', 'CrossRefExportPlugin');
if (!$x) {
    $x = new \APP\plugins\generic\crossref\CrossrefExportPlugin($cr);
    $x->register('importexport', $cr->getPluginPath(), 1);
}
foreach (['depositorName' => 'Test', 'depositorEmail' => 'test@example.com'] as $k => $v) {
    $x->updateSetting(1, $k, $v, 'string');
}
$sid = DB::table('submission_settings')->where('setting_name', 'qaRel')->where('setting_value', 'soil1')->value('submission_id');
$err = [];
echo $x->exportXML([Repo::submission()->get((int) $sid)], 'article=>crossref-xml', $ctx, true, $err);
fwrite(STDERR, json_encode($err));
