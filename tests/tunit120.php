<?php
/** php tunit120.php OJS_DIR : faults kept for the report, folders, 1.2.0. */
require __DIR__ . '/boot.php';
\PKP\plugins\PluginRegistry::loadPlugin('generic', 'miniManager', 1);
use APP\plugins\generic\miniManager\classes\{CrossrefReady as C, Reports as R, Safe as S};
$ok = $bad = 0;
$t = function ($n, $c, $x = null) use (&$ok, &$bad) { $c ? $ok++ : ($bad++ . print("BAD  unit-120: $n " . json_encode($x) . "\n")); };
$f = S::dir('reports') . '/faults.json';
@unlink($f);
S::run('related articles', fn () => throw new \RuntimeException('secret of Dr. Name someone@example.org /home/site/private'));
S::tool('highlights', fn () => S::add('Mini::trial', fn () => C::issn(...(array) [[]])));
$log = ini_set('error_log', '/dev/null');
\PKP\plugins\Hook::call('Mini::trial', []);
$all = array_values((array) json_decode((string) file_get_contents($f), true));
$t('two kinds', count($all) === 2, $all);
$t('no text of the error', !str_contains(file_get_contents($f), 'secret') && !str_contains(file_get_contents($f), '/home') && !str_contains(file_get_contents($f), $ojs), $all);
$t('the tool and the type', $all[1]['tool'] === 'highlights' && $all[1]['type'] === 'TypeError' && str_starts_with($all[1]['f'], 'plugins/generic/miniManager/classes/CrossrefReady.php:'), $all[1]);
$t('closed to others', (fileperms(dirname($f)) & 0077) === 0);
$n = $all[1]['n']; 
S::run('related articles', fn () => throw new \RuntimeException('again')); // once in a request
for ($i = 0; $i < 80; $i++) R::fault('trial ' . $i, new \Exception('x'), '');
$t('a limit', count((array) json_decode((string) file_get_contents($f), true)) === 30);
file_put_contents($f, '{broken'); R::fault('after', new \Exception('x'), ''); $t('a broken file is begun anew', count((array) json_decode((string) file_get_contents($f), true)) === 1);
$x = sys_get_temp_dir() . '/minilink' . getmypid(); mkdir("$x/a", 0755, true); symlink($x, "$x.l"); $m = new ReflectionMethod(S::class, 'shut'); $m->setAccessible(true); $m->invoke(null, "$x.l"); clearstatcache(); $t('a link is left alone', (fileperms("$x/a") & 0777) === 0755 && (fileperms($x) & 0777) === 0755); $m->invoke(null, $x); clearstatcache(); $t('our own folder is closed', (fileperms("$x/a") & 0777) === 0700); unlink("$x.l"); rmdir("$x/a"); rmdir($x);
@unlink($f); @unlink(S::dir('') . '/plugin-errors.log');
echo ($bad ? 'BAD ' : 'ok   ') . "unit-120: $ok right, $bad wrong\n";
