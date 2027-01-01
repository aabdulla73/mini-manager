<?php
/** php tunit1110.php OJS_DIR : parts of 1.1.0 that need no browser. */
require __DIR__ . '/boot.php';
\PKP\plugins\PluginRegistry::loadPlugin('generic', 'miniManager', 1);
use APP\plugins\generic\miniManager\classes\{Accessibility as A, CrossrefReady as C, Highlights as H};
$ok = $bad = 0;
$t = function ($n, $c) use (&$ok, &$bad) { $c ? $ok++ : ($bad++ . print("BAD  unit-1110: $n\n")); };
$b = rtrim(\PKP\config\Config::getVar('general', 'base_url'), '/');
foreach ([$b . '/index.php/tj' => 1, 'http://127.0.0.1/' => 1, 'https://www.127.0.0.1/x' => 1, 'http://127.0.0.1:9200/' => 0, 'http://169.254.169.254/' => 0, 'http://evil.example/' => 0, 'file:///etc/passwd' => 0, 'gopher://127.0.0.1/' => 0, 'http://x@127.0.0.1/' => 0, '' => 0] as $u => $w) $t("own $u", A::own($u) === (bool) $w);
foreach (['2049-3630' => 1, '0317-8471' => 1, '1050-124X' => 1, '2049-3631' => 0, '12345678' => 0, 'x' => 0] as $i => $w) $t("issn $i", C::issn((string) $i) === (bool) $w);
$t('one language missing', array_column(A::checkHtml('<html><head><title>x</title></head><body><h1>a</h1><a href="#m">Skip to content</a></body></html>', ''), 0) === ['lang']);
$t('a clean page', A::checkHtml('<html lang="ar"><head><title>x</title></head><body><h1>a</h1><a href="#m">انتقل إلى المحتوى</a></body></html>', '') === []);
echo ($bad ? 'BAD ' : 'ok   ') . "unit-1110: $ok right, $bad wrong\n";
