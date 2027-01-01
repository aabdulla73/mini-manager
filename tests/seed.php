<?php
/**
 * php seed.php OJS_DIR [corpus.json]   Papers for the tests of «Related articles», written straight into the database of a TEST site:
 * the invented ones of papers.php, and for the speed test those of a file [{t, a, d, v, n, k, au: [{g, n, o, f}]}]. Prints {key: submission id}.
 */
require __DIR__ . '/boot.php';

use Illuminate\Support\Facades\DB;

$v35 = DB::getSchemaBuilder()->hasTable('author_affiliations');
$sec = (int) DB::table('sections')->where('journal_id', 1)->value('section_id');
$ug = (int) DB::table('user_groups')->where('context_id', 1)->where('role_id', 65536)->value('user_group_id');
foreach (DB::table('submission_settings')->where('setting_name', 'qaRel')->pluck('submission_id') as $sid) {
    $pids = DB::table('publications')->where('submission_id', $sid)->pluck('publication_id');
    $cv = DB::table('controlled_vocabs')->where('assoc_type', 0x010000C)->whereIn('assoc_id', $pids)->pluck('controlled_vocab_id');
    DB::table('controlled_vocabs')->whereIn('controlled_vocab_id', $cv)->delete();
    DB::table('submissions')->where('submission_id', $sid)->delete();
}
if (($argv[2] ?? '') === 'clear') {
    exit("cleared\n");
}
$issues = [];
$issue = function ($v, $n, $y) use (&$issues, $v35) {
    return $issues["$v/$n/$y"] ??= DB::table('issues')->where(['journal_id' => 1, 'volume' => (int) $v, 'number' => (string) $n, 'year' => (int) $y])->value('issue_id')
        ?? DB::table('issues')->insertGetId(['journal_id' => 1, 'volume' => (int) $v, 'number' => (string) $n, 'year' => (int) $y, 'published' => 1, 'date_published' => "$y-01-01", 'last_modified' => "$y-01-01", 'show_volume' => 1, 'show_number' => 1, 'show_year' => 1], 'issue_id');
};
$add = function (string $key, array $x) use ($sec, $ug, $v35, $issue) {
    $st = $x['st'] ?? 3;
    $loc = isset($x['en']) ? 'en' : 'ar';
    $now = date('Y-m-d H:i:s');
    $sid = DB::table('submissions')->insertGetId(['context_id' => 1, 'status' => $st, 'submission_progress' => '', 'stage_id' => 5, 'locale' => $loc, 'date_submitted' => ($x['d'] ?? '2024-01-01'), 'date_last_activity' => $now, 'last_modified' => $now], 'submission_id');
    $iss = $issue($x['v'] ?? substr($x['d'] ?? '2024', 2, 2), $x['n'] ?? 1, substr($x['d'] ?? '2024', 0, 4));
    $pid = DB::table('publications')->insertGetId(['submission_id' => $sid, 'section_id' => $sec, 'status' => $st, 'version' => 1, 'date_published' => $x['d'] ?? null, 'last_modified' => $now] + ($v35 ? ['issue_id' => $iss] : []), 'publication_id');
    DB::table('submissions')->where('submission_id', $sid)->update(['current_publication_id' => $pid]);
    DB::table('submission_settings')->insert(['submission_id' => $sid, 'locale' => '', 'setting_name' => 'qaRel', 'setting_value' => $key]);
    $set = $v35 ? [] : [['publication_id' => $pid, 'locale' => '', 'setting_name' => 'issueId', 'setting_value' => (string) $iss]];
    foreach (['en', 'ar'] as $l) {
        if (isset($x[$l])) {
            $set[] = ['publication_id' => $pid, 'locale' => $l, 'setting_name' => 'title', 'setting_value' => $x[$l][0]];
            $set[] = ['publication_id' => $pid, 'locale' => $l, 'setting_name' => 'abstract', 'setting_value' => '<p>' . $x[$l][1] . '</p>'];
        }
    }
    DB::table('publication_settings')->insert($set);
    foreach ($x['au'] as $i => [$g, $f, $m, $o, $a, $ga, $fa]) {
        $aid = DB::table('authors')->insertGetId(['publication_id' => $pid, 'email' => $m, 'seq' => $i, 'include_in_browse' => 1, 'user_group_id' => $ug], 'author_id');
        $as = [];
        foreach ([['en', 'givenName', $g], ['en', 'familyName', $f], ['ar', 'givenName', $ga], ['ar', 'familyName', $fa], ['', 'orcid', $o === '' ? '' : 'https://orcid.org/' . $o], ['en', 'affiliation', $v35 ? '' : $a]] as [$l, $k, $v]) {
            $v !== '' && $as[] = ['author_id' => $aid, 'locale' => $l, 'setting_name' => $k, 'setting_value' => $v];
        }
        DB::table('author_settings')->insert($as);
        if ($v35 && $a !== '') {
            $af = DB::table('author_affiliations')->insertGetId(['author_id' => $aid], 'author_affiliation_id');
            DB::table('author_affiliation_settings')->insert(['author_affiliation_id' => $af, 'locale' => 'en', 'setting_name' => 'name', 'setting_value' => $a]);
        }
    }
    if ($x['k']) {
        $cv = DB::table('controlled_vocabs')->insertGetId(['symbolic' => 'submissionKeyword', 'assoc_type' => 0x010000C, 'assoc_id' => $pid], 'controlled_vocab_id');
        foreach ($x['k'] as $i => $k) {
            $e = DB::table('controlled_vocab_entries')->insertGetId(['controlled_vocab_id' => $cv, 'seq' => $i + 1], 'controlled_vocab_entry_id');
            DB::table('controlled_vocab_entry_settings')->insert(['controlled_vocab_entry_id' => $e, 'locale' => preg_match('/\p{Arabic}/u', $k) ? 'ar' : 'en', 'setting_name' => $v35 ? 'name' : 'submissionKeyword', 'setting_value' => $k] + ($v35 ? [] : ['setting_type' => 'string']));
        }
    }
    return $sid;
};
$ids = [];
DB::beginTransaction();
foreach (isset($argv[2]) ? json_decode(file_get_contents($argv[2]), true) : [] as $i => $c) {
    $add("c$i", ['en' => [$c['t'], $c['a']], 'k' => $c['k'], 'd' => $c['d'], 'v' => (int) $c['v'], 'n' => (string) $c['n'], 'au' => array_map(fn ($a) => [$a['g'], $a['n'], '', preg_match('/[\dX-]{19}/', $a['o'], $m) ? $m[0] : '', $a['f'], '', ''], $c['au'])]);
}
foreach (require __DIR__ . '/papers.php' as $k => $x) {
    $ids[$k] = $add($k, $x);
}
DB::commit();
echo json_encode($ids), "\n";
