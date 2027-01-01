<?php
/** Stands in for api.crossref.org (1.120.0): PHP_CLI_SERVER_WORKERS is not needed; php -S 127.0.0.1:PORT fakecr.php. A file fakecr.down in the temporary folder makes it fail. */
header('Content-Type: application/json');
$u = (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
file_put_contents(sys_get_temp_dir() . '/fakecr-' . $_SERVER['SERVER_PORT'] . '.log', rawurldecode($_SERVER['REQUEST_URI']) . "\n", FILE_APPEND);
if (is_file(sys_get_temp_dir() . '/fakecr-' . $_SERVER['SERVER_PORT'] . '.down')) {
    http_response_code((int) file_get_contents(sys_get_temp_dir() . '/fakecr-' . $_SERVER['SERVER_PORT'] . '.down') ?: 503);
    exit;
}
$w = fn ($doi, $t, $y, $a, $type = 'journal-article') => ['DOI' => $doi, 'title' => [$t], 'issued' => ['date-parts' => [[$y]]], 'author' => array_map(fn ($f) => ['family' => $f], (array) $a), 'type' => $type];
$all = [
    $w('10.5555/Barley2015', 'Response of barley cultivars to irrigation with saline water', 2015, ['Smith', 'Brown']),
    $w('10.5555/maize.a', 'Nitrogen response of maize hybrids under deficit irrigation', 2018, ['Garcia']),
    $w('10.5555/maize.pre', 'Nitrogen response of maize hybrids under deficit irrigation', 2017, ['Garcia'], 'posted-content'),
    $w('10.5555/other', 'Mapping of groundwater salinity in coastal aquifers', 2014, ['Zimmer']),
    $w('10.5555/intro', 'Introduction', 2016, ['Young']),
];
if (preg_match('#^/works/(.+)$#', $u, $m)) {
    if (rawurldecode($m[1]) !== '10.5555/soil1') {
        http_response_code(404);
        exit('Resource not found.');
    }
    exit(json_encode(['message' => ['DOI' => '10.5555/soil1', 'reference' => [['key' => 'ref4', 'unstructured' => 'Lee C.  Sodium uptake by roots of cereal crops grown on saline land. Plant Roots. 2012', 'DOI' => '10.5555/ROOTS12', 'doi-asserted-by' => 'crossref'], ['key' => 'x', 'unstructured' => 'No DOI here']]]]));
}
$q = strtolower((string) ($_GET['query_bibliographic'] ?? ''));
echo json_encode(['message' => ['items' => array_values(array_filter($all, fn ($x) => str_contains($q, strtolower(substr($x['title'][0], 0, 30)))))]]);
