<?php
declare(strict_types=1);

// On the hosting the code is in deploys/<version>/login, and every update replaces it. Settings and members' files are in
// members/, beside deploys/, so they stay. Anywhere else they are in this folder.
define('PRIVATE_DIR', basename(dirname(__DIR__, 3)) === 'deploys' ? dirname(__DIR__, 4) . '/members' : dirname(__DIR__));

// Settings come from members/app/config.local.php on the hosting (never committed), or from compose.yaml locally.
function config(string $key): string
{
    static $file = null;
    $file ??= is_file(PRIVATE_DIR . '/app/config.local.php') ? require PRIVATE_DIR . '/app/config.local.php' : [];
    $value = $file[$key] ?? getenv($key);
    if ($value === false || $value === '') throw new RuntimeException("Setting $key is missing");
    return (string) $value;
}

function is_local(): bool { return config('APP_ENV') === 'local'; }

function db(): PDO
{
    static $pdo = null;
    return $pdo ??= new PDO('mysql:host=' . config('DB_HOST') . ';dbname=' . config('DB_NAME') . ';charset=utf8mb4', config('DB_USER'), config('DB_PASS'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+05:30'",
    ]);
}

function query(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES); }

function lang(): string { return ($_COOKIE['lang'] ?? '') === 'hi' ? 'hi' : 'en'; }
function t(string $en, string $hi): string { return lang() === 'hi' ? $hi : $en; }

function redirect(string $to): never { header("Location: $to", true, 303); exit; }

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function check_csrf(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals($_SESSION['csrf'] ?? random_bytes(32), $sent)) {
        redirect('login.php?expired=1');
    }
}

set_exception_handler(function (Throwable $e) {
    error_log((string) $e);
    http_response_code(500);
    echo 'Something went wrong. Please try again later. / कुछ गड़बड़ हुई। कृपया बाद में पुनः प्रयास करें।';
});
ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Kolkata');

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
if (!is_local()) header('Strict-Transport-Security: max-age=31536000');

if (isset($_GET['lang'])) {
    setcookie('lang', $_GET['lang'] === 'hi' ? 'hi' : 'en', ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
    $rest = http_build_query(array_diff_key($_GET, ['lang' => 1]));
    redirect(basename($_SERVER['SCRIPT_NAME']) . ($rest ? "?$rest" : ''));
}

// Uploads and logins are kept outside public/, so nobody can open them by web address. On shared hosting the
// usual folder for logins may be shared with, or emptied by, other websites.
const STORAGE = PRIVATE_DIR . '/storage';
if (!is_dir(STORAGE . '/sessions')) @mkdir(STORAGE . '/sessions', 0700, true);

session_name('mpgstsa');
session_start([
    'save_path' => STORAGE . '/sessions',
    'gc_probability' => 1,
    'gc_divisor' => 100,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !is_local(),
    'use_strict_mode' => true,
    'gc_maxlifetime' => 7200,
]);

require __DIR__ . '/mail.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/application.php';
require __DIR__ . '/grievance.php';
require __DIR__ . '/document.php';
require __DIR__ . '/member.php';
require __DIR__ . '/layout.php';
