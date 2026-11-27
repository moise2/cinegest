<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

/** @var \App\Core\App $app */
$app = require BASE_PATH . '/app/bootstrap.php';
$app->run();
