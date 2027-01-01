<?php
/** php refs.php OJS_DIR   After qa1119b/seed.php: references for two of its papers, and a registered DOI for «soil1». */
require __DIR__ . '/boot.php';

use Illuminate\Support\Facades\DB;

$pid = fn ($k) => (int) DB::table('submissions as s')->join('submission_settings as x', 'x.submission_id', '=', 's.submission_id')->where('x.setting_name', 'qaRel')->where('x.setting_value', $k)->value('s.current_publication_id');
$soil = [
    '[1] Smith J, Brown K. Response of barley cultivars to irrigation with saline water. Field Crops. 2015;12(3):45-52.',
    '[2] Adams P. Gypsum amendment of sodic soils in arid regions. Soil Letters. 2011. https://doi.org/10.5555/own1',
    '[3] Khan R. Drainage design for heavy clay soils under irrigation. Water. 2009. doi: 10.5555/plain2.',
    '[4] Lee C. Sodium uptake by roots of cereal crops grown on saline land. Plant Roots. 2012.',
    '[5] Garcia M. Nitrogen response of maize hybrids under deficit irrigation. Agronomy. 2018.',
    '[6] Unknown A. Mapping of groundwater salinity in coastal aquifers. Hydrology. 2014.',
    '[7] الجبوري أحمد. أثر الري بالمياه المالحة في نمو نبات الشعير. مجلة العلوم الزراعية. 2010.',
    "[8] O'Neil T & <script>alert(1)</script> Hostile characters in the lists of references. 2013.",
];
$heart = ['Smith J, Brown K. Response of barley cultivars to irrigation with saline water. Field Crops. 2015;12(3):45-52.', 'Young B. Introduction. Medicine. 2016. Chapter one of a long book.'];
DB::table('citations')->delete(); // references of earlier tests: the numbers below are those of this file alone
foreach (['soil1' => $soil, 'heart1' => $heart] as $k => $l) {
    $p = $pid($k);
    DB::table('citations')->where('publication_id', $p)->delete();
    DB::table('publication_settings')->updateOrInsert(['publication_id' => $p, 'locale' => '', 'setting_name' => 'citationsRaw'], ['setting_value' => implode("\n", $l)]);
    foreach ($l as $i => $t) {
        DB::table('citations')->insert(['publication_id' => $p, 'raw_citation' => $t, 'seq' => $i + 1]);
    }
}
DB::table('dois')->where('doi', '10.5555/soil1')->delete();
$d = DB::table('dois')->insertGetId(['context_id' => 1, 'doi' => '10.5555/soil1', 'status' => 3], 'doi_id');
DB::table('publications')->where('publication_id', $pid('soil1'))->update(['doi_id' => $d]);
DB::table('journal_settings')->updateOrInsert(['journal_id' => 1, 'locale' => '', 'setting_name' => 'citations'], ['setting_value' => 'enable']);
foreach (['enableDois' => '1', 'enabledDoiTypes' => '["publication"]', 'doiPrefix' => '10.5555', 'printIssn' => '1234-5679', 'publisherInstitution' => 'Northgate Press', 'abbreviation' => ''] as $k => $v) {
    DB::table('journal_settings')->updateOrInsert(['journal_id' => 1, 'locale' => $k === 'abbreviation' ? 'en' : '', 'setting_name' => $k], ['setting_value' => $v ?: 'Test J.']);
}
echo 'references: ', DB::table('citations')->count(), "\n";
