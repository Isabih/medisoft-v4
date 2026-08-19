<?php
/**
 * ANC — application bootstrap.
 *
 * Every entry point (api/index.php, db/seed.php, db/install.php) starts by
 * requiring this file. It defines the project root, registers the autoloader
 * and nothing else — no side effects, no output.
 */

declare(strict_types=1);

// Guarded: one entry point may include another (install.php requires seed.php).
if (!defined('ANC_ROOT')) {
    define('ANC_ROOT', dirname(__DIR__));
    define('ANC_APP', __DIR__);
}

/**
 * PSR-4 style autoloader for the `ANC\` namespace, mapped onto app/.
 *   ANC\Http\Router          -> app/Http/Router.php
 *   ANC\Repository\Register  -> app/Repository/Register.php
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'ANC\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = ANC_APP . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});
