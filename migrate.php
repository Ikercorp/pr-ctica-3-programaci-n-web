<?php

/**
 * Autocargador simple compatible con PSR-4.
 */
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $base_dir = __DIR__ . '/app/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

spl_autoload_register(function ($class) {
    $prefix = 'Core\\';
    $base_dir = __DIR__ . '/src/';
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

require_once __DIR__ . '/app/helpers.php';
(new App\Framework\DotEnv(__DIR__ . '/.env'))->load();

use App\Framework\Migrator;

if (php_sapi_name() === 'cli') {
    $migrator = new Migrator();
    
    $command = $argv[1] ?? 'migrate';
    $argument = $argv[2] ?? null;

    if ($command === 'create' || $command === 'make:migration') {
        if (!$argument) {
            echo "Error: Migration name required.\nUsage: php migrate.php make:migration <name>" . PHP_EOL;
            exit(1);
        }
        $migrator->createMigration($argument);
    } elseif ($command === 'migrate:fresh') {
        $migrator->fresh();
    } elseif ($command === 'db:drop') {
        $migrator->drop();
    } else {
        $migrator->init();
    }
} else {
    echo "Migrations can only be run from the command line.";
}
