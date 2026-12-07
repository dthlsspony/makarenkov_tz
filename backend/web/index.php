<?php

declare(strict_types=1);

/*
 * Окружение задаётся переменными среды, по умолчанию — production.
 * Для разработки: YII_ENV=dev YII_DEBUG=true php yii serve --port=8080
 */
defined('YII_DEBUG') or define('YII_DEBUG', (bool) filter_var(getenv('YII_DEBUG') ?: 'false', FILTER_VALIDATE_BOOL));
defined('YII_ENV') or define('YII_ENV', getenv('YII_ENV') ?: 'prod');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

$config = require __DIR__ . '/../config/web.php';

(new yii\web\Application($config))->run();
