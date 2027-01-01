<?php

/**
 * @file plugins/generic/miniManager/classes/Reports.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class Reports
 *
 * What this plugin tells its authors, once a week for each journal, and the card that says so to journal managers.
 *
 * 1. The count: a random number and the versions of this plugin, OJS and PHP. No name, no address. It begins a day after the plugin first runs, so that
 *    there is time to stop it, and one button stops it. Nothing leaves a site whose config.inc.php has «enable_beacon = Off» or «sandbox = On».
 * 2. The full report, only after a manager of the journal has agreed: the name and address of the journal, the tools that are on, and the faults of the
 *    tools of this plugin (the type of the error and its place in our code; never its text). One button takes it back.
 *
 * The answer is never waited for while a page is made, and a server that does not answer is left alone for a day.
 */

namespace APP\plugins\generic\miniManager\classes;

use APP\core\Application;
use PKP\config\Config;

class Reports
{
    public const OP = 'report';
    public const HOST = 'manager.isnra.net';
    private const URL = 'https://' . self::HOST . '/api/mini';
    private const DAY = 86400;
    private const FAULTS = 10;

    /** Settings of a journal: the count ('0' = stopped), the full report ('1' = agreed, '0' = refused, no row = not asked yet), the random number. */
    public const COUNT = 'rpCount';
    public const FULL = 'rpFull';
    public const ID = 'rpId';
    /** The address of the journal as the manager saw it when agreeing: the one that is sent, whatever name a visitor asks the server for. */
    public const AT = 'rpAt';

    private const S = [
        'h' => ['What Mini Manager tells its authors', 'ما يخبرنا به مني منجر'],
        'count' => ['Mini Manager counts the journals that use it. Once a week it sends a random number and the versions of Mini Manager, OJS and PHP to {h}. The name and address of your journal are not in it. The first count leaves a day after installing. As with any connection, that server sees the network address of yours.',
            'يعدّ مني منجر المجلات التي تستعمله. يرسل مرة في الأسبوع رقمًا عشوائيًا وإصدارات مني منجر وOJS وPHP إلى {h}، وليس فيها اسم مجلتك ولا رابطها. تُرسل أول مرة بعد يوم من التثبيت. وكما في أي اتصال، يرى ذلك الخادم العنوان الشبكي لخادمك.'],
        'ask' => ['May the report also hold the following? It helps us find faults and repair them.', 'هل توافق على أن يتضمن التقرير ما يلي أيضًا؟ هذا يساعدنا على اكتشاف الأعطال وإصلاحها.'],
        'agreed' => ['You agreed that the report also holds the following.', 'وافقت على أن يتضمن التقرير ما يلي أيضًا.'],
        'name' => ['Name of the journal', 'اسم المجلة'], 'url' => ['Its address', 'رابطها'], 'tools' => ['Tools that are on', 'الأدوات المشغّلة'], 'none' => ['none yet', 'لا شيء بعد'],
        'full' => ['Is OJS Manager installed', 'هل المدير الكامل مثبّت'], 'y' => ['yes', 'نعم'], 'n' => ['no', 'لا'],
        'faults' => ['Faults of these tools', 'أعطال هذه الأدوات'], 'faults_p' => ['the type of the error and its place in our code; now: {n}', 'نوع الخطأ وموضعه في شيفرتنا، وعددها الآن: {n}'],
        'never' => ['Names of people, articles, e-mail addresses and the texts of errors are never sent.', 'لا تُرسل أبدًا أسماء الأشخاص ولا البحوث ولا عناوين البريد ولا نصوص الأخطاء.'],
        'yes' => ['I agree, send it', 'أوافق، أرسلوه'], 'no' => ['No, the count only', 'لا، العدّ فقط'], 'back' => ['Take my consent back', 'أسحب موافقتي'], 'stop' => ['Send nothing at all', 'لا ترسل شيئًا'], 'start' => ['Take part in the count again', 'أشارك في العدّ من جديد'],
        'off' => ['Nothing is sent from this journal. Our server is asked to delete what it had of it.', 'لا يُرسل شيء من هذه المجلة، ونطلب من خادمنا حذف ما كان لديه عنها.'],
        'home' => ['This looks like a copy on somebody’s own computer, so nothing is sent from here.', 'يبدو هذا الموقع نسخة تجريبية على حاسوب، فلا يُرسل منه شيء.'],
        'closed' => ['Nothing is sent, because the config.inc.php of this site says so (enable_beacon or sandbox).', 'لا يُرسل شيء، لأن ملف config.inc.php في هذا الموقع يمنع ذلك (enable_beacon أو sandbox).'],
        'last' => ['Last sent: {d}.', 'آخر إرسال: {d}.'],
    ];

    private static function t(string $k, array $a = []): string
    {
        $s = self::S[$k][Ui::ar() ? 1 : 0];
        foreach ($a as $x => $v) {
            $s = str_replace('{' . $x . '}', (string) $v, $s);
        }
        return $s;
    }

    /** This site asks for silence: nothing at all is sent. */
    public static function closed(): bool
    {
        return !Config::getVar('general', 'enable_beacon', true) || (bool) Config::getVar('general', 'sandbox', false);
    }

    /** Straight from the database: what OJS keeps in memory may be older than a button that was just pressed. */
    private static function is(int $cid, string $k): string
    {
        return (string) Compat::getPluginSetting('minimanagerplugin', $cid, $k);
    }

    private static function agreed(int $cid): bool
    {
        return self::is($cid, self::FULL) === '1' && self::is($cid, self::COUNT) !== '0';
    }

    private static function counted(int $cid): bool
    {
        return self::is($cid, self::COUNT) !== '0';
    }

    // ---------------------------------------------------------------- what is kept between two reports

    /** Read and change a small file of ours while nobody else does; $fn gets what it holds and returns what it shall hold, or null to leave it. */
    private static function file(string $name, callable $fn, bool $wait = false): void
    {
        $d = Safe::dir('reports');
        $h = $d === '' ? false : @fopen("$d/$name.lock", 'c');
        if (!$h) {
            return;
        }
        if (flock($h, $wait ? LOCK_EX : LOCK_EX | LOCK_NB)) {
            try {
                $new = $fn(self::read($name));
                if ($new !== null) { // whole or not at all, also on a full disk
                    $json = (string) json_encode($new, JSON_UNESCAPED_SLASHES);
                    @file_put_contents("$d/$name.new", $json) === strlen($json) ? @rename("$d/$name.new", "$d/$name.json") : @unlink("$d/$name.new");
                }
            } finally {
                flock($h, LOCK_UN);
            }
        }
        fclose($h);
    }

    private static function read(string $name): array
    {
        $f = Safe::filesDir() . '/miniManager/reports/' . $name . '.json';
        return is_file($f) ? (array) json_decode((string) @file_get_contents($f), true) : [];
    }

    /** A fault of one of our tools, for the next report: counted, never with its text. Kept on the site until somebody agrees. */
    public static function fault(string $where, \Throwable $e, string $tool): void
    {
        $cid = (int) Application::get()->getRequest()->getContext()?->getId();
        $root = dirname(__DIR__) . '/';
        $at = '';
        foreach (array_merge([['file' => $e->getFile(), 'line' => $e->getLine()]], $e->getTrace()) as $s) { // the place in our own code, also when OJS stopped below it
            $f = (string) ($s['file'] ?? '');
            if (str_starts_with($f, $root) && basename($f) !== 'Safe.php') {
                $at = 'plugins/generic/miniManager/' . substr($f, strlen($root)) . ':' . (int) ($s['line'] ?? 0);
                break;
            }
        }
        $row = ['tool' => mb_substr($tool !== '' ? $tool : (string) preg_replace('/^hook /', '', $where), 0, 60), 'type' => mb_substr((string) preg_replace('/@anonymous.*/s', '', get_class($e)), 0, 120), 'f' => mb_substr($at, 0, 120)];
        $key = $cid . ':' . md5(implode('|', $row));
        self::file('faults', function (array $all) use ($key, $row, $cid) {
            $all = array_filter($all, fn ($x) => is_array($x) && (int) ($x['t'] ?? 0) > time() - 30 * self::DAY); // a fault that nobody was told of is forgotten after a month
            if (!isset($all[$key]) && count(array_filter($all, fn ($x) => (int) $x['c'] === $cid)) >= 30) {
                return null;
            }
            $all[$key] = ['c' => $cid, 't' => time(), 'n' => (int) ($all[$key]['n'] ?? 0) + 1] + $row;
            return $all;
        });
    }

    /** [[tool, type, f, n]], the most frequent first. */
    private static function faults(int $cid): array
    {
        $l = array_filter(self::read('faults'), fn ($x) => is_array($x) && (int) ($x['c'] ?? 0) === $cid);
        usort($l, fn ($a, $b) => $b['n'] <=> $a['n']);
        return array_map(fn ($x) => ['tool' => (string) $x['tool'], 'type' => (string) $x['type'], 'f' => (string) $x['f'], 'n' => (int) $x['n']], array_slice($l, 0, self::FAULTS));
    }

    // ---------------------------------------------------------------- sending

    /** On a page that may carry work: is a report due? It leaves after the page has been sent. */
    public static function tick($plugin, int $cid): void
    {
        if (self::closed() || !function_exists('curl_init')) {
            return;
        }
        $s = self::read("c$cid");
        $now = time();
        $bye = !empty($s['byes']) && (int) ($s['bnext'] ?? 0) <= $now;
        if (!isset($s['next']) && self::counted($cid)) { // the first time: a day to say no
            self::file("c$cid", fn (array $s) => isset($s['next']) ? null : ['next' => $now + self::DAY] + $s);
        }
        if ((!$bye && (!isset($s['next']) || (int) $s['next'] > $now || !self::counted($cid))) || (getenv('MINI_MANAGER_PORTAL') === false && self::home())) {
            return;
        }
        Safe::later(function () use ($plugin, $cid) {
            $free = Safe::detach();
            Safe::run('report', fn () => self::send($plugin, $cid, $free));
        });
    }

    /** A copy on somebody's own computer is no journal. */
    private static function home(): bool
    {
        $h = strtolower((string) parse_url(self::address()['url'], PHP_URL_HOST));
        return $h === '' || $h === 'localhost' || !str_contains($h, '.') || filter_var(trim($h, '[]'), FILTER_VALIDATE_IP) || (bool) preg_match('/\.(localhost|local|test|example|invalid|internal)$/', $h);
    }

    /** One letter: first the wish to delete an old record, then the report. $free: nobody waits for this page any more. */
    private static function send($plugin, int $cid, bool $free): void
    {
        $body = null;
        $press = 0;
        self::file("c$cid", function (array $s) use ($plugin, $cid, &$body, &$press) { // taken before it leaves: a page opened at the same moment sends nothing. The choice is read here, where no button can be halfway
            $press = (int) ($s['press'] ?? 0);
            if (!empty($s['byes']) && (int) ($s['bnext'] ?? 0) <= time()) {
                $body = ['v' => 1, 'id' => (string) $s['byes'][0], 'off' => true];
                return ['bnext' => time() + self::DAY] + $s;
            }
            if (!isset($s['next']) || (int) $s['next'] > time() || !self::counted($cid)) {
                return null;
            }
            $body = self::body($plugin, $cid);
            return ['next' => time() + self::DAY, 'tried' => $body['id']] + $s;
        });
        if (!$body) {
            return;
        }
        [$code, $answer] = self::post($body, $free);
        $good = $code >= 200 && $code < 300;
        if (isset($body['off'])) {
            self::file("c$cid", function (array $s) use ($good, $body) {
                $s['bmiss'] = $good ? 0 : (int) ($s['bmiss'] ?? 0) + 1;
                $s['byes'] = array_values(array_filter((array) ($s['byes'] ?? []), fn ($x) => !$good || $x !== $body['id']));
                $s['bnext'] = $good ? 0 : time() + ($s['bmiss'] > 8 ? 30 : ($s['bmiss'] > 2 ? 7 : 1)) * self::DAY;
                return $s;
            }, true);
            return;
        }
        if ($good && !empty($body['errors'])) {
            self::file('faults', function (array $all) use ($cid, $body) { // what was told is taken off; what came meanwhile stays
                foreach ($all as $k => $x) {
                    foreach ((int) ($x['c'] ?? 0) === $cid ? $body['errors'] : [] as $e) {
                        if ($e['tool'] === $x['tool'] && $e['type'] === $x['type'] && $e['f'] === $x['f'] && ($all[$k]['n'] -= $e['n']) <= 0) {
                            unset($all[$k]);
                            break;
                        }
                    }
                }
                return $all;
            }, true);
        }
        self::file("c$cid", function (array $s) use ($good, $answer, $press) {
            if ((int) ($s['press'] ?? 0) !== $press) { // somebody pressed a button meanwhile: what that asked for stands
                return null;
            }
            $s['miss'] = $good ? 0 : (int) ($s['miss'] ?? 0) + 1;
            if ($good) {
                $s['sent'] = time();
            }
            $next = is_array($a = json_decode($answer, true)) && is_int($a['next'] ?? null) ? $a['next'] : 7 * self::DAY;
            $s['next'] = time() + ($good ? max(self::DAY, min(30 * self::DAY, $next)) : ($s['miss'] > 1 ? 7 : 1) * self::DAY);
            return $s;
        }, true);
    }

    /** What is sent: the count, and the rest when somebody agreed. */
    private static function body($plugin, int $cid): array
    {
        $id = self::is($cid, self::ID);
        if (!preg_match('/^[0-9a-f]{32}$/', $id)) {
            $plugin->updateSetting($cid, self::ID, $id = bin2hex(random_bytes(16)), 'string');
        }
        $mine = $plugin->getCurrentVersion();
        $o = ['v' => 1, 'id' => $id, 'mini' => $mine ? implode('.', array_slice(explode('.', $mine->getVersionString()), 0, 3)) : '', 'ojs' => (string) Application::get()->getCurrentVersion()->getVersionString(), 'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION];
        $at = self::agreed($cid) ? json_decode(self::is($cid, self::AT), true) : null;
        return is_array($at) && isset($at['url'], $at['check']) ? $o + self::details($plugin, $cid, $at) : $o;
    }

    /** The journal and its page of proof, under the address of this request. */
    private static function address(): array
    {
        $request = Application::get()->getRequest();
        $at = fn (?string $page, ?string $op) => (string) $request->getDispatcher()->url($request, Application::ROUTE_PAGE, $request->getContext()->getPath(), $page, $op, null, null, null, false, ''); // 3.5: without a language
        return ['url' => $at(null, null), 'check' => $at('minimanager', self::OP)];
    }

    private static function details($plugin, int $cid, array $at): array
    {
        $ctx = Application::get()->getRequest()->getContext();
        $name = [];
        foreach ((array) $ctx->getData('name') as $l => $v) {
            $l = substr((string) $l, 0, 2);
            if (in_array($l, ['en', 'ar'], true) && is_string($v) && $v !== '' && !isset($name[$l])) {
                $name[$l] = mb_substr(mb_scrub($v), 0, 200);
            }
        }
        if (!$name) { // the format knows these two languages: another one goes as the first
            $name = ['en' => mb_substr(mb_scrub((string) $ctx->getLocalizedName()), 0, 200)];
        }
        return ['name' => $name, 'url' => (string) $at['url'], 'check' => (string) $at['check'],
            'tools' => array_keys(array_filter(Tools::ALL, fn ($t) => Ui::on($plugin, $t['flag'], $cid))), 'full' => FullManager::here(), 'errors' => self::faults($cid)];
    }

    /** [HTTP status, 0 for no answer; the answer]. */
    private static function post(array $body, bool $free): array
    {
        $ch = curl_init((string) (getenv('MINI_MANAGER_PORTAL') ?: self::URL)); // automatic tests set their own address
        $in = '';
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => (string) json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json', 'Expect:'],
            CURLOPT_USERAGENT => 'MiniManager-OJS-plugin', CURLOPT_TIMEOUT_MS => $free ? 5000 : 2000, CURLOPT_CONNECTTIMEOUT_MS => $free ? 3000 : 1000, // on servers that cannot let the visitor go first: a short turn
 CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_WRITEFUNCTION => function ($ch, $s) use (&$in) {
                $in .= $s;
                return strlen($in) > 4096 ? 0 : strlen($s);
            }]);
        if ($proxy = (string) Config::getVar('proxy', 'https_proxy', '')) {
            curl_setopt($ch, CURLOPT_PROXY, $proxy);
        }
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [$code, $in];
    }

    /** The public page that proves to the receiver that a full report came from this journal; null when there is none. */
    public static function proof(int $cid, $nonce): ?array
    {
        $id = self::is($cid, self::ID);
        $url = (string) (json_decode(self::is($cid, self::AT), true)['url'] ?? ''); // with the address in it, no other journal can answer in our place
        return !self::closed() && self::agreed($cid) && $id !== '' && $url !== '' && is_string($nonce) && preg_match('/^[0-9a-f]{32}$/', $nonce) ? ['a' => hash('sha256', $id . '|' . $nonce . '|' . $url)] : null;
    }

    // ---------------------------------------------------------------- the choice of the journal

    /** A button of the card. Returns what to say, or ''. */
    public static function act($plugin, int $cid, $act): string
    {
        if (!in_array($act, ['rp_yes', 'rp_no', 'rp_stop', 'rp_start'], true)) {
            return '';
        }
        $say = '';
        self::file("c$cid", function (array $s) use ($plugin, $cid, $act, &$say) { // the settings and the file change together, while no report can begin
            if (self::counted($cid) === ($act === 'rp_start')) { // an old page in another window: what was stopped is begun again by its own button alone
                return null;
            }
            $put = fn (string $k, string $v) => $plugin->updateSetting($cid, $k, $v, 'string');
            $had = self::agreed($cid);
            $act === 'rp_yes' && $put(self::AT, (string) json_encode(self::address(), JSON_UNESCAPED_SLASHES));
            $put(self::FULL, $act === 'rp_yes' ? '1' : '0');
            $put(self::COUNT, $act === 'rp_stop' ? '0' : '1');
            if ($act === 'rp_stop' || ($had && $act === 'rp_no')) { // the old number is given up, and the server asked to delete what came under it: later counts cannot be tied to the name
                $put(self::ID, '');
                $put(self::AT, '');
                if (!empty($s['tried'])) { // also when no answer came: it may have arrived
                    $s['byes'] = array_slice(array_values(array_unique(array_merge((array) ($s['byes'] ?? []), [(string) $s['tried']]))), -20);
                    $s['bnext'] = 0;
                }
                unset($s['tried'], $s['sent'], $s['next']);
            } elseif ($act === 'rp_yes') {
                $s['next'] = 0;
            }
            $s['press'] = (int) ($s['press'] ?? 0) + 1; // a report on its way meanwhile changes nothing of this
            $say = $act;
            return $s;
        }, true);
        $act === 'rp_stop' && $say !== '' && self::file('faults', fn (array $all) => array_filter($all, fn ($x) => (int) ($x['c'] ?? 0) !== $cid), true);
        return $say !== '' ? $say : 'stale';
    }

    /** A manager looks at a copy of the site, or the journal has moved: the consent was given for another address, so it is asked for again, under a new number. The old record stays, the first site may still use it. */
    public static function moved($plugin, int $cid): void
    {
        $plain = fn (string $u) => preg_replace('~^https?://(www\.)?~i', '', rtrim($u, '/'));
        $was = (string) (json_decode(self::is($cid, self::AT), true)['url'] ?? '');
        if (!self::agreed($cid) || $was === '' || $plain($was) === $plain(self::address()['url'])) {
            return;
        }
        self::file("c$cid", function (array $s) use ($plugin, $cid) {
            foreach ([self::FULL, self::ID, self::AT] as $k) {
                $plugin->updateSetting($cid, $k, '', 'string');
            }
            return ['press' => (int) ($s['press'] ?? 0) + 1];
        }, true);
    }

    /** Is the question still open? Then the card stands on the first page; afterwards on the page «About». */
    public static function open(int $cid): bool
    {
        return !self::closed() && self::is($cid, self::FULL) === '' && self::counted($cid);
    }

    public static function card($plugin, $request, int $cid, string $csrf, string $post, array $names, bool $about = false): string
    {
        $p = fn (string $k, array $a = []) => '<p>' . str_replace(["\x01", "\x02"], ['<bdi dir="ltr">' . self::HOST . '</bdi>', '<bdi dir="ltr">' . Ui::h($a['d'] ?? '') . '</bdi>'], FirstPage::x(self::t($k, ['h' => "\x01", 'd' => "\x02"]))) . '</p>';
        $b = fn (string $act, string $k, string $c = '') => '<button class="miniH__btn' . $c . '" name="act" value="' . $act . '">' . Ui::h(self::t($k)) . '</button>';
        $o = '<section class="miniH__card miniH__rp" id="reports"><form method="post" action="' . $post . '">' . $csrf . ($about ? '<input type="hidden" name="from" value="about">' : '') . '<h2>' . Ui::icon('shield') . FirstPage::x(self::t('h')) . '</h2>';
        if (self::closed()) {
            return $o . $p('closed') . '</form></section>';
        }
        if (!self::counted($cid)) {
            return $o . $p('off') . '<p class="miniH__rpb">' . $b('rp_start', 'start') . '</p></form></section>';
        }
        $yes = self::agreed($cid);
        $at = $yes ? json_decode(self::is($cid, self::AT), true) : null;
        $d = self::details($plugin, $cid, is_array($at) ? $at : self::address());
        $row = fn (string $k, string $v) => '<div><dt>' . Ui::h(self::t($k)) . '</dt><dd>' . $v . '</dd></div>';
        $i = Ui::ar() ? 1 : 0;
        $last = (int) (self::read("c$cid")['sent'] ?? 0);
        return $o . $p('count') . (self::home() ? $p('home') : '') . '<p><b>' . FirstPage::x(self::t($yes ? 'agreed' : 'ask')) . '</b></p><dl>'
            . $row('name', implode(' · ', array_map(fn ($n) => '<bdi>' . Ui::h($n) . '</bdi>', $d['name'])))
            . $row('url', '<bdi dir="ltr">' . Ui::h($d['url']) . '</bdi>')
            . $row('tools', $d['tools'] ? implode($i ? '، ' : ', ', array_map(fn ($t) => FirstPage::x($names[$t][$i]), $d['tools'])) : Ui::h(self::t('none')))
            . $row('full', Ui::h(self::t($d['full'] ? 'y' : 'n')))
            . $row('faults', Ui::h(self::t('faults_p', ['n' => array_sum(array_column($d['errors'], 'n'))]))) . '</dl>'
            . $p('never') . ($last ? $p('last', ['d' => gmdate('Y-m-d', $last)]) : '')
            . '<p class="miniH__rpb">' . ($yes ? $b('rp_no', 'back') : $b('rp_yes', 'yes', ' is-main') . (self::is($cid, self::FULL) === '' ? $b('rp_no', 'no') : '')) . $b('rp_stop', 'stop') . '</p></form></section>';
    }
}
