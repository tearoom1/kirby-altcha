<?php

error_reporting(E_ALL);
ini_set('display_errors', 'on');

// Local PHP may be newer than Kirby's checked upper bound
define('KIRBY_PHP_VERSION_CHECK', false);

// A standalone checkout has its own vendor folder; inside a Kirby site
// (site/plugins/kirby-altcha) the site's autoloader provides Kirby and ALTCHA
$autoloadFiles = [
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../../../../vendor/autoload.php',
];

foreach ($autoloadFiles as $autoloadFile) {
    if (is_file($autoloadFile)) {
        require_once $autoloadFile;
        break;
    }
}

if (class_exists(\Kirby\Cms\App::class) !== true) {
    throw new RuntimeException('Unable to locate a Composer autoloader with Kirby CMS classes.');
}

spl_autoload_register(function (string $class): void {
    $prefix = 'TearoomOne\\Altcha\\Tests\\';

    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';

        if (is_file($file)) {
            require_once $file;
        }
    }
});

// Registers the plugin (options, routes, snippet, translations)
require_once __DIR__ . '/../index.php';
