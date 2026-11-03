<?php

declare(strict_types=1);

/**
 * Front controller. Every request enters here.
 */

require __DIR__ . '/../app/Core/Autoloader.php';
require __DIR__ . '/../app/Core/Helpers.php';

use Joseph\App;
use Joseph\Core\Autoloader;

Autoloader::register(dirname(__DIR__));

$configPath = dirname(__DIR__) . '/config/config.php';
if (!is_file($configPath)) {
    header('Location: install.php');
    exit;
}

$app = new App(dirname(__DIR__));
$app->run();
