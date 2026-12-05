<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

// Контейнер разработки задаёт APP_ENV=dev, поэтому принудительно переключаем
// PHPUnit на тестовое окружение до загрузки .env-файлов.
$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
$_SERVER['APP_DEBUG'] = $_ENV['APP_DEBUG'] = '1';

require dirname(__DIR__).'/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__).'/.env');

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}
