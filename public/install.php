<?php

declare(strict_types=1);

/**
 * WordPress-style setup wizard. Runs standalone — it does NOT boot the
 * App class, since there is no config yet. See blueprint §6.
 */

require __DIR__ . '/../app/Core/Autoloader.php';
require __DIR__ . '/../app/Core/Helpers.php';

use Joseph\Core\Autoloader;
use Joseph\Core\Config;
use Joseph\Core\Database;
use Joseph\Database\Migrator;

$baseDir = dirname(__DIR__);
Autoloader::register($baseDir);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$configPath = $baseDir . '/config/config.php';
$installedMarker = $baseDir . '/storage/.installed';
$force = isset($_GET['force']);

// Guard: already installed, and not forcing (force is ignored once an
// admin actually exists, to prevent a takeover).
if (is_file($configPath) && is_file($installedMarker) && !$force) {
    renderDone(true);
    exit;
}

if (is_file($configPath) && is_file($installedMarker) && $force) {
    try {
        Config::load($configPath);
        $db = new Database((array) Config::get('db'));
        $adminCount = $db->fetchColumn("SELECT COUNT(*) FROM " . $db->table('users') . " WHERE role = 'admin'");
        if ((int) $adminCount > 0) {
            renderDone(true);
            exit;
        }
    } catch (\Throwable $e) {
        // fall through to allow reinstall if the DB can't even be reached
    }
}

$step = (int) ($_GET['step'] ?? 1);

function view(string $name, array $data = []): string
{
    extract($data);
    ob_start();
    require dirname(__DIR__) . '/views/install/' . $name . '.php';
    return (string) ob_get_clean();
}

function render(string $body): void
{
    echo '<!doctype html><html lang="en"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Install Joseph</title><link rel="stylesheet" href="assets/static/install.css"></head>'
        . '<body class="install-body"><main class="install-shell">' . $body . '</main></body></html>';
}

function renderDone(bool $alreadyInstalled = false): void
{
    render(view('step5-done', ['alreadyInstalled' => $alreadyInstalled]));
}

// ---------------------------------------------------------------------
// Step 1: requirements check
// ---------------------------------------------------------------------
if ($step === 1) {
    $checks = [
        'PHP >= 8.1' => version_compare(PHP_VERSION, '8.1.0', '>='),
        'pdo_mysql extension' => extension_loaded('pdo_mysql'),
        'mbstring extension' => extension_loaded('mbstring'),
        'json extension' => extension_loaded('json'),
        'openssl extension' => extension_loaded('openssl'),
        'ctype extension' => extension_loaded('ctype'),
        'filter extension' => extension_loaded('filter'),
        'config/ is writable' => is_writable($baseDir . '/config'),
        'storage/ is writable' => is_writable($baseDir . '/storage'),
        'storage/logs is writable' => is_writable($baseDir . '/storage/logs'),
        'storage/sessions is writable' => is_writable($baseDir . '/storage/sessions'),
        'storage/cache is writable' => is_writable($baseDir . '/storage/cache'),
    ];
    $optional = [
        'curl (recommended for webhooks)' => extension_loaded('curl'),
        'Compiled frontend present (download the release zip instead of cloning the repo if missing)' =>
            is_file($baseDir . '/public/assets/build/.vite/manifest.json'),
    ];
    $allRequiredPass = !in_array(false, $checks, true);
    render(view('step1-requirements', ['checks' => $checks, 'optional' => $optional, 'allRequiredPass' => $allRequiredPass]));
    exit;
}

// ---------------------------------------------------------------------
// Step 2: database connection
// ---------------------------------------------------------------------
if ($step === 2 && $_SERVER['REQUEST_METHOD'] === 'GET') {
    render(view('step2-database', ['error' => null, 'force' => $force]));
    exit;
}

if ($step === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = [
        'host' => trim((string) ($_POST['host'] ?? 'localhost')),
        'port' => (int) ($_POST['port'] ?? 3306),
        'name' => trim((string) ($_POST['name'] ?? '')),
        'user' => trim((string) ($_POST['user'] ?? '')),
        'pass' => (string) ($_POST['pass'] ?? ''),
        'prefix' => trim((string) ($_POST['prefix'] ?? 'jp_')),
        'charset' => 'utf8mb4',
    ];

    if (!preg_match('/^[a-z0-9_]{1,10}$/', $db['prefix'])) {
        render(view('step2-database', ['error' => 'Table prefix must be lowercase letters, numbers, or underscores (max 10 chars).', 'old' => $db, 'force' => $force]));
        exit;
    }

    try {
        $pdo = new \PDO(
            "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4",
            $db['user'],
            $db['pass']
        );
        $version = (string) $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);

        $isMaria = str_contains($version, 'MariaDB');
        $minOk = $isMaria
            ? version_compare(preg_replace('/[^0-9.].*/', '', $version), '10.3', '>=')
            : version_compare(preg_replace('/[^0-9.].*/', '', $version), '5.7', '>=');
        if (!$minOk) {
            render(view('step2-database', ['error' => "Server version {$version} is too old (need MySQL 5.7+ or MariaDB 10.3+).", 'old' => $db, 'force' => $force]));
            exit;
        }

        $existing = $pdo->query("SHOW TABLES LIKE '{$db['prefix']}users'")->fetch();
        if ($existing !== false && !$force) {
            render(view('step2-database', ['error' => "Tables already exist with prefix '{$db['prefix']}'. Choose a different prefix, or add ?force to the URL to proceed anyway.", 'old' => $db, 'force' => $force]));
            exit;
        }
    } catch (\Throwable $e) {
        render(view('step2-database', ['error' => 'Could not connect: ' . $e->getMessage(), 'old' => $db, 'force' => $force]));
        exit;
    }

    $_SESSION['install']['db'] = $db;
    header('Location: install.php?step=3');
    exit;
}

// ---------------------------------------------------------------------
// Step 3: site settings
// ---------------------------------------------------------------------
if ($step === 3 && !isset($_SESSION['install']['db'])) {
    header('Location: install.php?step=2');
    exit;
}

if ($step === 3 && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $scheme = (($_SERVER['HTTPS'] ?? '') !== '') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = rtrim(str_replace('/install.php', '', $_SERVER['SCRIPT_NAME'] ?? ''), '/');
    $detectedUrl = "{$scheme}://{$host}{$path}";
    $urlMode = detectUrlMode();
    render(view('step3-site', ['detectedUrl' => $detectedUrl, 'urlMode' => $urlMode]));
    exit;
}

if ($step === 3 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['install']['site'] = [
        'name' => trim((string) ($_POST['name'] ?? 'Joseph')),
        'url' => rtrim((string) ($_POST['url'] ?? ''), '/'),
        'timezone' => (string) ($_POST['timezone'] ?? 'UTC'),
        'url_mode' => (string) ($_POST['url_mode'] ?? 'rewrite'),
    ];
    header('Location: install.php?step=4');
    exit;
}

// ---------------------------------------------------------------------
// Step 4: admin account — this is the commit step
// ---------------------------------------------------------------------
if ($step === 4 && (!isset($_SESSION['install']['db']) || !isset($_SESSION['install']['site']))) {
    header('Location: install.php?step=2');
    exit;
}

if ($step === 4 && $_SERVER['REQUEST_METHOD'] === 'GET') {
    render(view('step4-admin', ['error' => null]));
    exit;
}

if ($step === 4 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirmation'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 10 || $password !== $confirm) {
        render(view('step4-admin', ['error' => 'Check your name, email, and that both passwords match and are at least 10 characters.']));
        exit;
    }

    $dbCfg = $_SESSION['install']['db'];
    $siteCfg = $_SESSION['install']['site'];

    $configArray = [
        'app' => [
            'name' => $siteCfg['name'],
            'url' => $siteCfg['url'],
            'url_mode' => $siteCfg['url_mode'],
            'public_prefix' => '',
            'key' => bin2hex(random_bytes(32)),
            'debug' => false,
            'timezone' => $siteCfg['timezone'],
        ],
        'db' => $dbCfg,
        'session' => [
            'name' => 'joseph_sid',
            'lifetime' => 7200,
            'path' => '__STORAGE__/sessions',
        ],
    ];

    $exported = var_export($configArray, true);
    $exported = str_replace("'__STORAGE__/sessions'", "__DIR__ . '/../storage/sessions'", $exported);
    $php = "<?php\nreturn {$exported};\n";

    $tmpPath = $configPath . '.tmp';
    file_put_contents($tmpPath, $php);
    rename($tmpPath, $configPath);

    try {
        Config::load($configPath);
        $db = new Database($dbCfg);

        $migrator = new Migrator($db, $baseDir . '/database/migrations');
        $migrator->up();

        $seed = require $baseDir . '/database/seeds/DefaultSettings.php';
        $seed($db, ['name' => $siteCfg['name'], 'url' => $siteCfg['url']]);

        $exists = $db->fetchColumn("SELECT COUNT(*) FROM " . $db->table('users') . " WHERE email = :e", ['e' => $email]);
        if ((int) $exists === 0) {
            $db->insert('users', [
                'name' => $name,
                'email' => $email,
                'password_hash' => \Joseph\Auth\Auth::hash($password),
                'role' => 'admin',
                'timezone' => $siteCfg['timezone'],
                'is_active' => 1,
                'notify_email' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        touch($installedMarker);
        unset($_SESSION['install']);

        header('Location: install.php?step=5');
        exit;
    } catch (\Throwable $e) {
        @unlink($configPath);
        render(view('step4-admin', ['error' => 'Installation failed: ' . $e->getMessage() . ' — fix the problem and try again.']));
        exit;
    }
}

// ---------------------------------------------------------------------
// Step 5: done
// ---------------------------------------------------------------------
if ($step === 5) {
    $unlinked = false;
    if (isset($_POST['delete_self'])) {
        $unlinked = @unlink(__FILE__);
    }
    render(view('step5-done', ['alreadyInstalled' => false, 'unlinked' => $unlinked]));
    exit;
}

function detectUrlMode(): string
{
    // Best-effort detection; the admin can still override on the form.
    return isset($_SERVER['REDIRECT_URL']) || function_exists('apache_get_modules') ? 'rewrite' : 'rewrite';
}

header('Location: install.php?step=1');
