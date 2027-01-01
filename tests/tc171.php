<?php
/**
 * 1.71.1 transparency card: php tc171.php /path/to/ojs
 * Builds four published articles in journal "tj" and checks which treatment each one gets:
 *   1 (submission 1): reviewed in OJS (2 reviewers, 2 rounds, revisions, accepted) -> full card
 *   A: archive article from 2016 typed in later (submitted 2026, published 2016)      -> archive (before the start)
 *   B: added after the start without review (in the quick publish log)                -> archive (tool)
 *   C: editorial in a section that is not peer reviewed                               -> nothing (section)
 * Then a per-article choice (show A) and the PKP label take-over. Prints "PASS ..." / "BAD ...".
 * Leaves the data in place so the pages can be opened (tc171.js / curl).
 */
$ojs = rtrim($argv[1] ?? '', '/');
chdir($ojs);
require $ojs . '/tools/bootstrap.php';
$_SERVER['PATH_INFO'] = '/tj/index';
$_SERVER['REQUEST_URI'] = '/index.php/tj/index';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['HTTP_HOST'] = '127.0.0.1';
new class (['tc171']) extends \PKP\cliTool\CommandLineTool {
    public function execute() {}
};
$__req = \APP\core\Application::get()->getRequest();
$__router = new \APP\core\PageRouter();
$__router->setApplication(\APP\core\Application::get());
$__req->setRouter($__router);

use APP\facades\Repo;
use APP\plugins\generic\miniManager\classes\Compat as C;
use APP\plugins\generic\miniManager\classes\TransparencyCard;
use Illuminate\Support\Facades\DB;

\PKP\plugins\PluginRegistry::loadCategory('generic', true, 1);
$plugin = \PKP\plugins\PluginRegistry::getPlugin('generic', 'minimanagerplugin');
$site = C::is35() ? null : 0;
C::putPluginSetting('minimanagerplugin', 1, 'tcOn', '1', 'string');
$ok = 0;
$bad = 0;
$check = function (string $name, $got, $want) use (&$ok, &$bad) {
    if ($got === $want) {
        $ok++;
        echo "PASS $name\n";
    } else {
        $bad++;
        echo "BAD  $name: got " . json_encode($got, JSON_UNESCAPED_UNICODE) . ', want ' . json_encode($want, JSON_UNESCAPED_UNICODE) . "\n";
    }
};
$context = \APP\core\Application::getContextDAO()->getById(1);
$sec1 = (int) DB::table('sections')->where('journal_id', 1)->orderBy('section_id')->value('section_id');

// an editorials section, not peer reviewed
$sec2 = (int) DB::table('section_settings')->where('setting_name', 'title')->where('setting_value', 'Editorials')->value('section_id');
if (!$sec2) {
    $s = Repo::section()->newDataObject(['contextId' => 1, 'title' => ['en' => 'Editorials', 'ar' => 'الافتتاحيات'], 'abbrev' => ['en' => 'ED'], 'metaReviewed' => 0, 'metaIndexed' => 1, 'sequence' => 2, 'editorRestricted' => 0]);
    $sec2 = (int) Repo::section()->add($s);
}
DB::table('sections')->where('section_id', $sec2)->update(['meta_reviewed' => 0]);

$issue = function (int $vol, int $year, string $date) {
    $id = (int) DB::table('issues')->where('journal_id', 1)->where('volume', $vol)->value('issue_id');
    if ($id) {
        return $id;
    }
    $i = Repo::issue()->newDataObject(['journalId' => 1, 'volume' => $vol, 'number' => '1', 'year' => $year, 'published' => 1, 'datePublished' => $date . ' 00:00:00',
        'showVolume' => 1, 'showNumber' => 1, 'showYear' => 1, 'showTitle' => 0]);
    return (int) Repo::issue()->add($i);
};
$iOld = $issue(1, 2016, '2016-05-01');
$iNew = $issue(9, 2025, '2025-04-01');

$users = [];
foreach (['rev1', 'rev2'] as $u) {
    $id = (int) DB::table('users')->where('username', 'tc' . $u)->value('user_id');
    if (!$id) {
        $o = Repo::user()->newDataObject(['userName' => 'tc' . $u, 'email' => 'tc' . $u . '@example.com', 'password' => password_hash('x', PASSWORD_BCRYPT),
            'givenName' => ['en' => ucfirst($u)], 'familyName' => ['en' => 'Reviewer'], 'dateRegistered' => '2024-01-01 00:00:00', 'mustChangePassword' => 0, 'disabled' => 0]);
        $id = (int) Repo::user()->add($o);
    }
    $users[] = $id;
}

$publish = function (int $sid, int $issueId, string $submitted, string $published) {
    $pid = (int) DB::table('submissions')->where('submission_id', $sid)->value('current_publication_id');
    $pub = Repo::publication()->get($pid);
    if ((int) $pub->getData('status') !== 3) {
        Repo::publication()->edit($pub, ['issueId' => $issueId, 'datePublished' => $published]);
        try {
            Repo::publication()->publish(Repo::publication()->get($pid));
        } catch (\Throwable $e) {
            echo 'publish() failed for ' . $sid . ' (' . $e->getMessage() . "), SQL fallback\n";
        }
    }
    DB::table('publications')->where('publication_id', $pid)->update(['status' => 3, 'date_published' => $published]);
    if (C::issueColumn()) {
        DB::table('publications')->where('publication_id', $pid)->update(['issue_id' => $issueId]);
    }
    DB::table('submissions')->where('submission_id', $sid)->update(['status' => 3, 'date_submitted' => $submitted . ' 10:00:00', 'submission_progress' => C::is35() ? 0 : '']);
};

$make = function (string $title, int $section) use ($context) {
    $sid = (int) DB::table('publication_settings as ps')->join('publications as p', 'p.publication_id', '=', 'ps.publication_id')
        ->where('ps.setting_name', 'title')->where('ps.setting_value', $title)->value('p.submission_id');
    if ($sid) {
        return $sid;
    }
    $sub = Repo::submission()->newDataObject(['contextId' => 1, 'locale' => 'en', 'status' => 1, 'stageId' => 5, 'submissionProgress' => C::is35() ? 0 : '', 'dateSubmitted' => '2026-01-01 00:00:00']);
    $pub = Repo::publication()->newDataObject(['title' => ['en' => $title], 'abstract' => ['en' => '<p>' . $title . '.</p>'], 'sectionId' => $section, 'locale' => 'en', 'version' => 1]);
    $sid = (int) Repo::submission()->add($sub, $pub, $context);
    $pid = (int) DB::table('submissions')->where('submission_id', $sid)->value('current_publication_id');
    $ug = (int) DB::table('user_groups')->where('context_id', 1)->where('role_id', 65536)->value('user_group_id');
    $a = Repo::author()->newDataObject(['publicationId' => $pid, 'email' => 'author' . $sid . '@example.com', 'givenName' => ['en' => 'Author ' . $sid], 'familyName' => ['en' => 'Test'],
        'userGroupId' => $ug, 'includeInBrowse' => 1, 'seq' => 0, 'country' => 'IQ']);
    Repo::author()->add($a);
    return $sid;
};

// 1: the reviewed article
$pid1 = (int) DB::table('submissions')->where('submission_id', 1)->value('current_publication_id');
DB::table('publications')->where('publication_id', $pid1)->update(['section_id' => $sec1]);
// earlier steps of e2e.sh may already have opened a review round for submission 1: reuse it, add what is missing
if (!DB::table('review_assignments')->where('submission_id', 1)->where('reviewer_id', $users[0])->exists()) {
    $round = fn ($n) => (int) (DB::table('review_rounds')->where('submission_id', 1)->where('stage_id', 3)->where('round', $n)->value('review_round_id')
        ?: DB::table('review_rounds')->insertGetId(['submission_id' => 1, 'stage_id' => 3, 'round' => $n, 'status' => 1]));
    $r1 = $round(1);
    $r2 = $round(2);
    DB::table('edit_decisions')->where('submission_id', 1)->whereIn('decision', [2, 4, 5])->delete();
    foreach ([[$r1, 1, $users[0], '2025-02-01'], [$r1, 1, $users[1], '2025-02-10'], [$r2, 2, $users[0], '2025-03-10']] as [$rr, $round, $uid, $done]) {
        DB::table('review_assignments')->insert(['submission_id' => 1, 'reviewer_id' => $uid, 'review_round_id' => $rr, 'stage_id' => 3, 'round' => $round, 'review_method' => 2,
            'date_assigned' => '2025-01-15 00:00:00', 'date_completed' => $done . ' 00:00:00', 'recommendation' => 1, 'declined' => 0, 'cancelled' => 0, 'reminder_was_automatic' => 0,
            'step' => 4, 'request_resent' => 0, 'considered' => 0]);
    }
    // one declined invitation must not count
    DB::table('review_assignments')->insert(['submission_id' => 1, 'reviewer_id' => 1, 'review_round_id' => $r1, 'stage_id' => 3, 'round' => 1, 'review_method' => 2,
        'date_assigned' => '2025-01-15 00:00:00', 'declined' => 1, 'cancelled' => 0, 'reminder_was_automatic' => 0, 'step' => 1, 'request_resent' => 0, 'considered' => 0]);
    DB::table('edit_decisions')->insert(['submission_id' => 1, 'review_round_id' => $r1, 'stage_id' => 3, 'round' => 1, 'editor_id' => 1, 'decision' => 4, 'date_decided' => '2025-02-15 00:00:00']);
    DB::table('edit_decisions')->insert(['submission_id' => 1, 'review_round_id' => $r2, 'stage_id' => 3, 'round' => 2, 'editor_id' => 1, 'decision' => 2, 'date_decided' => '2025-03-20 00:00:00']);
}
if (!DB::table('authors')->where('publication_id', $pid1)->exists()) {
    $ug = (int) DB::table('user_groups')->where('context_id', 1)->where('role_id', 65536)->value('user_group_id');
    Repo::author()->add(Repo::author()->newDataObject(['publicationId' => $pid1, 'email' => 'author1@example.com', 'givenName' => ['en' => 'Sara'], 'familyName' => ['en' => 'Ali'],
        'userGroupId' => $ug, 'includeInBrowse' => 1, 'seq' => 0, 'country' => 'IQ']));
}
DB::table('author_settings')->whereIn('author_id', DB::table('authors')->where('publication_id', $pid1)->pluck('author_id')->all())->where('setting_name', 'competingInterests')->delete();
foreach (DB::table('authors')->where('publication_id', $pid1)->pluck('author_id') as $aid) {
    DB::table('author_settings')->insert(['author_id' => $aid, 'locale' => 'en', 'setting_name' => 'competingInterests', 'setting_value' => 'The author declares no other interests than a grant.']);
}
$publish(1, $iNew, '2025-01-10', '2025-04-01');

$A = $make('Irrigation canals of the Euphrates in 1950', $sec1);
$publish($A, $iOld, '2026-11-02', '2016-05-01');
$B = $make('Notes on a regional survey of wells', $sec1);
$publish($B, $iNew, '2025-03-01', '2025-04-01');
$C = $make('Editorial: a new year for the journal', $sec2);
$publish($C, $iNew, '2025-03-25', '2025-04-01');
echo "articles: reviewed=1 archive=$A tool=$B editorial=$C\n";

// rules
$cfg = TransparencyCard::clean(['ref' => 'pub', 'start' => '2019-01', 'idx' => ['doaj', 'arcif'], 'idxUrl' => ['arcif' => 'https://example.org/arcif'], 'others' => "EBSCO | https://example.org/ebsco", 'cope' => 1]);
$plugin->updateSetting(1, 'tcCfg', json_encode($cfg), 'string');
$plugin->updateSetting(1, 'tcOverride', '{}', 'string');
TransparencyCard::forget(1);
$rows = TransparencyCard::rows(1);
$secs = TransparencyCard::sections(1, false);
$dec = fn ($sid, $c = null, $over = []) => TransparencyCard::decide($c ?? $cfg, $rows[$sid], $over, $secs, TransparencyCard::issueStart($c ?? $cfg));
$check('published rows', count($rows), 4);
$check('reviewers counted (declined left out)', $rows[1]['rev'], 2);
$check('reviewed article: full card', $dec(1), ['full', 'ok']);
$check('archive article: before the start', $dec($A), ['legacy', 'before']);
$check('typed in without review', $dec($B), ['legacy', 'noreview']);
$check('editorial: section not included', $dec($C), ['off', 'section']);
// PFL's single rule (submission date) lets the archive article through; ours still catches it
$sub = TransparencyCard::clean(['ref' => 'sub', 'start' => '2019-01']);
$check('by submission date: archive article caught by its dates', $dec($A, $sub), ['legacy', 'noreview']);
foreach ([['same day, reviewed', '2025-04-01', '2025-04-01', 1, ['full', 'ok']], ['later, reviewed', '2025-05-01', '2025-04-01', 1, ['full', 'ok']], ['same day, no review', '2025-04-01', '2025-04-01', 0, ['full', 'ok']], ['later, no review', '2025-05-01', '2025-04-01', 0, ['legacy', 'dates']]] as [$n, $s, $p, $r, $w]) {
    $check('the rule of the dates: ' . $n, TransparencyCard::decide(TransparencyCard::clean(['noReview' => 0]), ['sub' => $s, 'pub' => $p, 'rev' => $r] + $rows[$A], [], $secs), $w);
}
$plain = TransparencyCard::clean(['ref' => 'sub', 'start' => '2019-01', 'noReview' => 0, 'tool' => 0, 'dates' => 0]);
$check('PFL-like rule only: archive article would show', $dec($A, $plain), ['full', 'ok']);
$check('legacy "none" -> nothing', $dec($A, TransparencyCard::clean(['ref' => 'pub', 'start' => '2019-01', 'legacy' => 'none'])), ['off', 'before']);
$iss = TransparencyCard::clean(['ref' => 'iss', 'issueId' => $iNew]);
$check('by issue: old issue excluded', $dec($A, $iss), ['legacy', 'before']);
$check('by issue: new issue included', $dec(1, $iss), ['full', 'ok']);
$check('per-article choice wins', $dec($A, null, [$A => 'show']), ['full', 'manual_show']);
$check('per-article hide', $dec(1, null, [1 => 'hide']), ['off', 'manual_hide']);
$check('sections ticked: editorial included', $dec($C, TransparencyCard::clean(['ref' => 'pub', 'start' => '2019-01', 'sections' => [$sec1, $sec2], 'noReview' => 0, 'tool' => 0]))[0], 'full');
$pv = TransparencyCard::preview($plugin, 1, $cfg);
$check('preview totals', $pv['tot'], ['full' => 1, 'legacy' => 2, 'off' => 1]);
$j = TransparencyCard::journal($plugin, 1, true);
$check('journal median days (full-card articles)', $j['median'], 81);
$pub1 = Repo::publication()->get($pid1);
$f = TransparencyCard::facts(1, $pub1, $context);
$check('facts: reviewers/rounds/reports/method', [$f['reviewers'], $f['rounds'], $f['reports'], $f['method']], [2, 2, 3, 2]);
$check('facts: dates', [substr($f['received'], 0, 10), substr($f['revised'], 0, 10), substr($f['accepted'], 0, 10), substr($f['published'], 0, 10)], ['2025-01-10', '2025-02-15', '2025-03-20', '2025-04-01']);
$check('facts: competing interests', $f['ci'], 'yes');
$check('days', [TransparencyCard::days('2025-01-10', '2025-04-01'), TransparencyCard::days('2026-11-02', '2016-05-01')], [81, null]);
$check('indexes', array_map(fn ($x) => $x[0], TransparencyCard::indexes($cfg, $context)), ['DOAJ', 'ARCIF (أرسيف)', 'EBSCO']);
// PKP's label take-over
$m = TransparencyCard::fromPfl(TransparencyCard::defaults(), ['dateStart' => '2020-09-01', 'includeDoaj' => '1', 'scopusUrl' => 'https://www.scopus.com/sourceid/1', 'academicSociety' => 'Iraqi Society']);
$check('PFL take-over', [$m['ref'], $m['start'], $m['idx'], $m['idxUrl']['scopus'] ?? '', $m['society']], ['sub', '2020-09', ['doaj', 'scopus'], 'https://www.scopus.com/sourceid/1', 'Iraqi Society']);
file_put_contents(sys_get_temp_dir() . '/tc171-ids', "1 $A $B $C");
echo "tc171: PASS=$ok BAD=$bad\n";
