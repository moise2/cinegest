<?php

declare(strict_types=1);

use App\Core\App;
use App\Core\Config;
use App\Core\Env;
use App\Core\ErrorHandler;

defined('BASE_PATH') || define('BASE_PATH', dirname(__DIR__));

// Autoload : Composer si présent, sinon autoloader PSR-4 intégré (aucune dépendance requise).
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
} else {
    spl_autoload_register(static function (string $class): void {
        if (str_starts_with($class, 'App\\')) {
            $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });
    require_once BASE_PATH . '/app/helpers.php';
}

// Premier lancement (ex. XAMPP) : .env créé depuis .env.example et clé de chiffrement générée automatiquement.
$envFile = BASE_PATH . '/.env';
if (!is_file($envFile) && is_file(BASE_PATH . '/.env.example')) {
    @copy(BASE_PATH . '/.env.example', $envFile);
}
Env::load($envFile);
if ((string) Env::get('APP_KEY', '') === '' && is_file($envFile) && is_writable($envFile)) {
    Env::write($envFile, 'APP_KEY', \App\Support\Crypt::generateKey());
}
Config::load(BASE_PATH . '/config');

date_default_timezone_set((string) Config::get('app.timezone', 'UTC'));
mb_internal_encoding('UTF-8');

ErrorHandler::register((bool) Config::get('app.debug', false));

return new App();
