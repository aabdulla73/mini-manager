<?php
/** php more.php OJS_DIR   After seed.php: files, and faults for «Crossref readiness», for the tests of the tools of 1.1.0. Prints {name: submission id}. */
require __DIR__ . '/boot.php';
use Illuminate\Support\Facades\DB;
$dir = rtrim(\PKP\config\Config::getVar('files', 'files_dir'), '/');
$id = fn ($k) => (int) DB::table('submission_settings')->where('setting_name', 'qaRel')->where('setting_value', $k)->value('submission_id');
$pub = fn ($s) => (int) DB::table('submissions')->where('submission_id', $s)->value('current_publication_id');
$all = DB::table('submission_settings as x')->join('submissions as s', 's.submission_id', '=', 'x.submission_id')->where('x.setting_name', 'qaRel')->where('s.status', 3)->orderByDesc('s.submission_id')->pluck('s.submission_id')->map(fn ($x) => (int) $x)->all();
$genre = (int) DB::table('genres')->where('context_id', 1)->where('entry_key', 'SUBMISSION')->value('genre_id');
$file = function (int $sid, string $loc, string $f, string $mime = 'application/pdf') use ($dir, $pub, $genre) {
    $rel = "journals/1/articles/$sid/qa-" . basename($f);
    @mkdir(dirname("$dir/$rel"), 0777, true);
    copy($f, "$dir/$rel");
    $now = date('Y-m-d H:i:s');
    $fid = DB::table('files')->insertGetId(['path' => $rel, 'mimetype' => $mime], 'file_id');
    $sf = DB::table('submission_files')->insertGetId(['submission_id' => $sid, 'file_id' => $fid, 'genre_id' => $genre, 'file_stage' => 10, 'viewable' => 1, 'created_at' => $now, 'updated_at' => $now, 'uploader_user_id' => 1], 'submission_file_id');
    DB::table('submission_file_settings')->insert(['submission_file_id' => $sf, 'locale' => 'en', 'setting_name' => 'name', 'setting_value' => basename($f)]);
    DB::table('submission_file_revisions')->insert(['submission_file_id' => $sf, 'file_id' => $fid]);
    $g = DB::table('publication_galleys')->insertGetId(['locale' => $loc, 'publication_id' => $pub($sid), 'label' => strtoupper(pathinfo($f, PATHINFO_EXTENSION)), 'submission_file_id' => $sf, 'seq' => 0, 'is_approved' => 1], 'galley_id');
    DB::table('submission_files')->where('submission_file_id', $sf)->update(['assoc_type' => 0x0000209, 'assoc_id' => $g]);
    return $g;
};
[$both, $far, $none, $bad, $clean] = $all;
foreach ([$both, $far, $none, $bad, $clean] as $s) {
    DB::table('publication_galleys')->where('publication_id', $pub($s))->delete();
}
$file($both, 'en', __DIR__ . '/pdf/en.pdf');
$file($both, 'ar', __DIR__ . '/pdf/ar.pdf');
DB::table('publication_galleys')->insert(['locale' => 'en', 'publication_id' => $pub($far), 'label' => 'PDF', 'remote_url' => 'https://example.org/paper.pdf', 'seq' => 0, 'is_approved' => 1]);
$file($clean, 'en', __DIR__ . '/pdf/en.pdf');
$doi = function (int $sid, string $d, int $st) use ($pub) {
    $x = DB::table('dois')->where('doi', $d)->value('doi_id') ?: DB::table('dois')->insertGetId(['context_id' => 1, 'doi' => $d, 'status' => $st], 'doi_id');
    DB::table('dois')->where('doi_id', $x)->update(['status' => $st]);
    DB::table('publications')->where('publication_id', $pub($sid))->update(['doi_id' => $x]);
};
$set = function (int $p, string $k, string $v, string $l = '') {
    DB::table('publication_settings')->updateOrInsert(['publication_id' => $p, 'setting_name' => $k, 'locale' => $l], ['setting_value' => $v]);
};
$authors = fn ($s) => DB::table('authors')->where('publication_id', $pub($s))->pluck('author_id')->all();
// «bad»: a first author without a first name in the language of the article, a wrong ORCID, a wrong DOI
$loc = DB::table('submissions')->where('submission_id', $bad)->value('locale');
$a = $authors($bad)[0];
DB::table('author_settings')->where('author_id', $a)->where('locale', $loc)->where('setting_name', 'givenName')->delete();
DB::table('author_settings')->updateOrInsert(['author_id' => $a, 'locale' => '', 'setting_name' => 'orcid'], ['setting_value' => '0000-0001']);
$doi($bad, '10.5555/qa bad', 1);
// «clean»: nothing missing
$doi($clean, '10.5555/qaclean', 1);
$set($pub($clean), 'pages', '1-8');
DB::getSchemaBuilder()->hasColumn('publications', 'x');
$set($pub($clean), 'citationsRaw', "Smith J. Soil. 2020.");
if (version_compare(\APP\core\Application::get()->getCurrentVersion()->getVersionString(), '3.5', '>=')) {
    \PKP\db\DAORegistry::getDAO('CitationDAO')->importCitations($pub($clean), "Smith J. Soil. 2020."); // 3.5 reads the table of references
}
$set($pub($clean), 'abstract', '<p>x</p>', 'en');
$lc = DB::table('submissions')->where('submission_id', $clean)->value('locale');
$set($pub($clean), 'title', 'Clean paper', $lc);
foreach ($authors($clean) as $i => $x) {
    foreach (['givenName' => 'Given', 'familyName' => 'Family'] as $k => $v) {
        DB::table('author_settings')->updateOrInsert(['author_id' => $x, 'locale' => $lc, 'setting_name' => $k], ['setting_value' => $v . $i]);
    }
    DB::table('author_settings')->where('author_id', $x)->where('setting_name', 'orcid')->delete();
    if (DB::getSchemaBuilder()->hasTable('author_affiliations')) {
        $f = DB::table('author_affiliations')->where('author_id', $x)->value('author_affiliation_id') ?: DB::table('author_affiliations')->insertGetId(['author_id' => $x], 'author_affiliation_id');
        DB::table('author_affiliation_settings')->updateOrInsert(['author_affiliation_id' => $f, 'locale' => 'en', 'setting_name' => 'name'], ['setting_value' => 'Uni']);
    } else {
        DB::table('author_settings')->updateOrInsert(['author_id' => $x, 'locale' => 'en', 'setting_name' => 'affiliation'], ['setting_value' => 'Uni']);
    }
}
$doi($none, '10.5555/qareg', 3);
echo json_encode(compact('both', 'far', 'none', 'bad', 'clean')), "\n";
