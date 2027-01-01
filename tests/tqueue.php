<?php
/** php tqueue.php OJS_DIR   After refs.php, with the tool on: a deposit from the queue, on the command line, with no journal at hand, has the references; and not when the plugin or the tool is off. */
error_reporting(E_ALL & ~E_DEPRECATED);
chdir($argv[1]);
require $argv[1] . '/tools/bootstrap.php';
new class (['tqueue']) extends \PKP\cliTool\CommandLineTool {
    public function execute() {}
};
use APP\plugins\generic\miniManager\classes\Compat;
use PKP\plugins\Hook;
use PKP\plugins\PluginRegistry;
PluginRegistry::loadCategory('generic', false);
$p = PluginRegistry::getPlugin('generic', 'minimanagerplugin') ?: exit("BAD  mini-queue: not loaded\n");
$n = function () {
    $x = new DOMDocument();
    $x->loadXML('<b xmlns="http://www.crossref.org/schema/5.3.1"><journal_article><doi_data><doi>10.5555/soil1</doi></doi_data></journal_article></b>');
    $a = [&$x];
    Hook::call('articlecrossrefxmlfilter::execute', $a);
    return $x->getElementsByTagName('citation')->length;
};
$bad = 0;
foreach ([['1', '1', 8], ['0', '1', 0], ['1', '0', 0], ['1', '1', 8]] as [$e, $r, $want]) {
    $p->updateSetting(1, 'enabled', $e === '1', 'bool');
    $p->updateSetting(1, 'rlOn', $r, 'string');
    ($g = $n()) === $want || $bad += print("BAD  mini-queue: on=$e tool=$r gives $g, not $want\n");
}
echo $bad ? "BAD  mini-queue\n" : "ok   mini-queue\n";
