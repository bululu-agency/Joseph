<?php

declare(strict_types=1);

/**
 * Agent background worker (cron / Docker).
 *   php cli/agent-worker.php --max-seconds=55          one pass, for a every-minute cron
 *   php cli/agent-worker.php --run=ID                  process a single run
 *   php cli/agent-worker.php --loop --max-seconds=55   keep polling for new runs until the time is up
 */

require __DIR__ . '/../app/Core/Autoloader.php';
require __DIR__ . '/../app/Core/Helpers.php';

use Joseph\App;
use Joseph\Core\Autoloader;

Autoloader::register(dirname(__DIR__));

if (!is_file(dirname(__DIR__) . '/config/config.php')) {
    fwrite(STDERR, "No config/config.php found. Run the installer first.\n");
    exit(1);
}

$maxSeconds = 55;
$runId = null;
$loop = false;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--max-seconds=')) {
        $maxSeconds = max(5, (int) substr($arg, 14));
    } elseif (str_starts_with($arg, '--run=')) {
        $runId = (int) substr($arg, 6);
    } elseif ($arg === '--loop') {
        $loop = true;
    }
}

$stop = false;
if (function_exists('pcntl_async_signals')) {
    pcntl_async_signals(true);
    pcntl_signal(SIGTERM, static function () use (&$stop): void {
        $stop = true;
    });
}

$app = new App(dirname(__DIR__));
$agent = $app->agent();
$app->settings->set('agent.cron_last_seen', time());

$deadline = time() + $maxSeconds;
$total = 0;
do {
    $remaining = $deadline - time();
    if ($remaining < 1) {
        break;
    }
    $total += $agent->worker()->tick($runId, $remaining);
    if (!$loop || $runId !== null) {
        break;
    }
    if ($stop) {
        break;
    }
    sleep(2);
} while (time() < $deadline);

$agent->housekeeping()->runIfDue();
echo "processed: {$total}\n";
