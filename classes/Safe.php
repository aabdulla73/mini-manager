<?php

/**
 * @file plugins/generic/miniManager/classes/Safe.php
 *
 * Copyright (c) 2026 Aziz I. Abdulla
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @class Safe
 *
 * Everything the plugin hooks into OJS goes through here: an error is caught, written to the log of PHP and to
 * files_dir/miniManager/plugin-errors.log, and OJS carries on. Work in the background starts only after a normal page has been sent.
 */

namespace APP\plugins\generic\miniManager\classes;

use PKP\config\Config;
use PKP\plugins\Hook;

class Safe
{
    private const MAX_LOG = 262144;
    private static array $seen = [];
    private static ?string $logFile = null;
    /** The tool whose hooks are being added: add() and later() keep it, and ask before each use whether the full manager runs it. */
    private static string $tool = '';
    /** The file whose time says when work was last done after a page. */
    private static string $tick = '';

    /** Add the hooks of a tool. They do nothing while the full manager shows the same tool. */
    public static function tool(string $id, callable $fn): void
    {
        self::$tool = $id;
        self::run($id, $fn);
        self::$tool = '';
    }

    /** Work for after the page, unless the full manager does it. */
    public static function later(callable $fn): void
    {
        self::$tick !== '' && @touch(self::$tick);
        $tool = self::$tool;
        register_shutdown_function(static function () use ($fn, $tool) {
            if ($tool === '' || !FullManager::runs($tool)) {
                $fn();
            }
        });
    }

    public static function add(string $hookName, callable $callback, int $sequence = Hook::SEQUENCE_NORMAL): void
    {
        $tool = self::$tool;
        $safe = static function ($name, ...$args) use ($callback, $hookName, $tool) {
            try {
                if ($tool !== '' && FullManager::runs($tool)) {
                    return Hook::CONTINUE;
                }
                return $callback($name, ...$args);
            } catch (\Throwable $e) {
                if (self::passThrough($e)) {
                    throw $e;
                }
                self::record('hook ' . $hookName, $e, $tool);
                return Hook::CONTINUE;
            }
        };
        try {
            Hook::add($hookName, $safe, $sequence);
        } catch (\Throwable $e) {
            // OJS 3.5 refuses hooks it removed (Template::Workflow) with an exception. That one feature is
            // not available there; it must not stop the registration of everything after it.
            if (strpos($e->getMessage(), 'is not supported') === false) {
                self::record('hook ' . $hookName, $e);
            }
        }
    }

    /** Exceptions OJS itself uses for HTTP answers (redirects, 403/404) are not failures. */
    private static function passThrough(\Throwable $e): bool
    {
        return $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
            || $e instanceof \Illuminate\Http\Exceptions\HttpResponseException;
    }

    /** Run a piece of work that must never break the request. */
    public static function run(string $where, callable $fn, $fallback = null)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            self::record($where, $e);
            return $fallback;
        }
    }

    public static function record(string $where, \Throwable $e, string $tool = ''): void
    {
        $file = (string) $e->getFile();
        $short = preg_replace('#^.*/plugins/#', 'plugins/', $file);
        $line = 'Mini Manager: ' . $where . ' failed: ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $short . ':' . $e->getLine();
        $key = md5($where . get_class($e) . $file . $e->getLine());
        if (isset(self::$seen[$key])) {
            return; // once per request
        }
        self::$seen[$key] = true;
        @error_log($line);
        self::append($line . ' | ' . strtok((string) ($_SERVER['REQUEST_URI'] ?? 'cli'), '?'));
        try {
            Reports::fault($where, $e, $tool);
        } catch (\Throwable $x) {
        }
    }

    /** A folder of ours in files_dir/miniManager, made when it is missing ('' when that fails). Only the account of the site may open it. */
    public static function dir(string $sub): string
    {
        $files = self::filesDir();
        if ($files === '') {
            return '';
        }
        $d = $files . '/miniManager' . ($sub !== '' ? '/' . $sub : '');
        is_dir($d) || @mkdir($d, 0700, true);
        return is_dir($d) ? $d : '';
    }

    /** Folders that versions before 1.2.0 made, closed to the other accounts of the server. Only our own, and never a link. */
    private static function shut(string $d): void
    {
        if (is_link($d)) {
            return;
        }
        foreach (array_merge([$d], (array) @glob($d . '/*', GLOB_ONLYDIR)) as $x) {
            if (!is_link($x) && (@fileperms($x) & 0077)) {
                @chmod($x, 0700);
            }
        }
    }

    /** files_dir as an absolute path ('' if unknown). */
    public static function filesDir(): string
    {
        try {
            $files = (string) Config::getVar('files', 'files_dir');
            if ($files !== '' && $files[0] !== '/' && !preg_match('#^[A-Za-z]:#', $files)) {
                $files = dirname(__DIR__, 4) . '/' . $files;
            }
            return $files !== '' && is_dir($files) ? rtrim($files, '/') : '';
        } catch (\Throwable $e) {
            return '';
        }
    }

    private static function logFile(): ?string
    {
        if (self::$logFile !== null) {
            return self::$logFile ?: null;
        }
        self::$logFile = '';
        try {
            $files = (string) Config::getVar('files', 'files_dir');
            if ($files !== '' && $files[0] !== '/' && !preg_match('#^[A-Za-z]:#', $files)) {
                $files = dirname(__DIR__, 4) . '/' . $files;
            }
            $dir = $files !== '' && is_dir($files) && is_writable($files) ? rtrim($files, '/') . '/miniManager' : '';
            if ($dir !== '' && (is_dir($dir) || @mkdir($dir, 0700, true))) {
                self::$logFile = $dir . '/plugin-errors.log';
            }
        } catch (\Throwable $e) {
        }
        return self::$logFile ?: null;
    }

    private static function append(string $line): void
    {
        $f = self::logFile();
        if (!$f) {
            return;
        }
        if (is_file($f) && @filesize($f) > self::MAX_LOG) {
            @rename($f, $f . '.1');
        }
        @file_put_contents($f, '[' . gmdate('Y-m-d H:i:s') . ' UTC] ' . $line . "\n", FILE_APPEND | LOCK_EX);
    }

    /** True on a normal page view: not CLI, not the REST API, not an AJAX/JSON call, GET only. */
    public static function backgroundOk(): bool
    {
        if (PHP_SAPI === 'cli') {
            return false;
        }
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '') . ' ' . (string) ($_SERVER['PATH_INFO'] ?? '');
        if (strpos($uri, '/api/v') !== false || strpos($uri, '/$$$call$$$/') !== false || strpos($uri, '%24%24%24call%24%24%24') !== false) {
            return false;
        }
        if (strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest') {
            return false;
        }
        if (stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') === 0) {
            return false;
        }
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') {
            return false;
        }
        // background work keeps this request's database connection open while it runs.
        // On shared hosting (max_user_connections) that must never add up: at most one page
        // view a minute, site-wide, may carry it; every other request ends at once.
        static $ok = null;
        if ($ok !== null) {
            return $ok;
        }
        $f = self::logFile();
        $tick = $f ? dirname($f) . '/bg.tick' : sys_get_temp_dir() . '/mini-bg-' . md5(__DIR__) . '.tick';
        clearstatcache(true, $tick);
        if (is_file($tick) && time() - (int) @filemtime($tick) < 60) {
            return $ok = false;
        }
        $f && self::shut(dirname($f));
        self::$tick = $tick; // taken when there is work: later()
        return $ok = true;
    }

    /**
     * Hand the answer to the browser before background work. PHP-FPM / LiteSpeed close the
     * connection; elsewhere (Apache mod_php, CGI) the buffers are flushed so the status and
     * headers are already sent: a later time-limit fatal can then no longer turn a finished
     * 200 answer into a 500. Returns true when the visitor no longer waits.
     */
    public static function detach(): bool
    {
        static $done = null;
        if ($done !== null) {
            return $done;
        }
        function_exists('ignore_user_abort') && @ignore_user_abort(true);
        if (function_exists('fastcgi_finish_request')) {
            return $done = (bool) @fastcgi_finish_request();
        }
        if (function_exists('litespeed_finish_request')) {
            return $done = (bool) @litespeed_finish_request();
        }
        try {
            while (ob_get_level() > 0 && @ob_end_flush()) {
            }
            @flush();
        } catch (\Throwable $e) {
        }
        return $done = false;
    }

    /**
     * Seconds of background work this request can still afford (at most $want): the time
     * limit is raised when the host allows it, otherwise what is left of it minus a margin.
     */
    public static function budget(float $want): float
    {
        if (function_exists('set_time_limit') && @set_time_limit((int) ceil($want) + 30)) {
            return $want;
        }
        $max = (int) ini_get('max_execution_time');
        if ($max <= 0) {
            return $want;
        }
        $used = microtime(true) - (float) ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true));
        return max(0.0, min($want, $max - $used - 6));
    }
}
