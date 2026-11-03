<?php

declare(strict_types=1);

/**
 * CLI entry point: php cli/migrate.php [status|up|down|fresh] [--steps=N]
 */

require __DIR__ . '/../app/Core/Autoloader.php';

use Joseph\Core\Autoloader;
use Joseph\Core\Config;
use Joseph\Core\Database;
use Joseph\Database\Migrator;

Autoloader::register(dirname(__DIR__));

$configPath = dirname(__DIR__) . '/config/config.php';
if (!is_file($configPath)) {
    fwrite(STDERR, "No config/config.php found. Run the installer first.\n");
    exit(1);
}

Config::load($configPath);
$db = new Database((array) Config::get('db', []));
$migrator = new Migrator($db, dirname(__DIR__) . '/database/migrations');

$command = $argv[1] ?? 'status';
$steps = 1;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--steps=')) {
        $steps = max(1, (int) substr($arg, 8));
    }
}

$log = static function (string $line): void {
    echo $line . "\n";
};

switch ($command) {
    case 'status':
        foreach ($migrator->status() as $row) {
            echo ($row['applied'] ? '[x] ' : '[ ] ') . $row['version'] . "\n";
        }
        break;

    case 'up':
        $count = $migrator->up($log);
        echo $count === 0 ? "Nothing to migrate.\n" : "Migrated {$count} file(s).\n";
        break;

    case 'down':
        $count = $migrator->down($steps);
        echo "Rolled back {$count} migration(s).\n";
        break;

    case 'fresh':
        echo "This will drop and recreate all tables. Type 'yes' to continue: ";
        $confirm = trim((string) fgets(STDIN));
        if ($confirm !== 'yes') {
            echo "Aborted.\n";
            exit(0);
        }
        $count = $migrator->fresh($log);
        echo "Fresh migration complete, {$count} file(s) applied.\n";
        break;

    default:
        fwrite(STDERR, "Unknown command: {$command}\nUsage: php cli/migrate.php [status|up|down|fresh] [--steps=N]\n");
        exit(1);
}
