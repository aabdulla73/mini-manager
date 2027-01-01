<?php
/** Starts OJS for a test on the command line, in journal «tj»: $argv[1] = folder of OJS. */
error_reporting(E_ALL & ~E_DEPRECATED);
$ojs = rtrim($argv[1] ?? '', '/');
chdir($ojs);
require $ojs . '/tools/bootstrap.php';
$_SERVER['PATH_INFO'] = '/tj/index';
$_SERVER['REQUEST_URI'] = '/index.php/tj/index';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['HTTP_HOST'] = '127.0.0.1';
new class (['qa1119b']) extends \PKP\cliTool\CommandLineTool {
    public function execute() {}
};
$__req = \APP\core\Application::get()->getRequest();
$__router = new \APP\core\PageRouter();
$__router->setApplication(\APP\core\Application::get());
$__req->setRouter($__router);
