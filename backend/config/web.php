<?php

$params = require __DIR__ . '/params.php';

$config = [
    'id' => 'cart-service',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'components' => [
        'request' => [
            // API принимает тело запроса в JSON
            'parsers' => [
                'application/json' => \yii\web\JsonParser::class,
            ],
            // Stateless JSON API без cookie/форм: CSRF-защита не применима,
            // авторизация не входит в объём задания
            'enableCsrfValidation' => false,
            // !!! insert a secret key in the following (if it is empty) - this is required by cookie validation
            'cookieValidationKey' => 'jW6mI29tcLvgemgHZxbxNNtD5i88QInK',
        ],
        'response' => [
            'format' => \yii\web\Response::FORMAT_JSON,
            'formatters' => [
                \yii\web\Response::FORMAT_JSON => [
                    'class' => \yii\web\JsonResponseFormatter::class,
                    'prettyPrint' => YII_DEBUG, // удобнее для ручной проверки
                    'encodeOptions' => JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
                ],
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'POST api/cart/calculate' => 'cart/calculate',
                'GET api/catalog' => 'catalog/index',
            ],
        ],
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => \yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        /*
         * Сервисы расчёта корзины живут в DI-контейнере (не в компонентах
         * приложения): ссылки между ними — по именам классов. Контейнер
         * Yii2 не умеет автосвязывание по типам, зависимости прописаны явно.
         */
    ],
    'container' => [
        'definitions' => [
            // Магазин живёт по московскому времени; в тестах подменяется на FixedClock
            \app\services\Clock::class => \app\services\SystemClock::class,
        ],
        'singletons' => [
            \app\services\CatalogRepository::class => [
                '__construct()' => [
                    dirname(__DIR__) . '/data/catalog.json',
                ],
            ],
            \app\services\DiscountCalculator::class => [
                '__construct()' => [
                    \yii\di\Instance::of(\app\services\CatalogRepository::class),
                    \yii\di\Instance::of(\app\services\Clock::class),
                ],
            ],
            \app\services\PromoResolver::class => [
                '__construct()' => [
                    \yii\di\Instance::of(\app\services\CatalogRepository::class),
                    \yii\di\Instance::of(\app\services\Clock::class),
                ],
            ],
            \app\services\GiftDeliveryCalculator::class => [
                '__construct()' => [
                    \yii\di\Instance::of(\app\services\CatalogRepository::class),
                ],
            ],
            \app\services\PaymentSplitter::class => [
                '__construct()' => [
                    \yii\di\Instance::of(\app\services\CatalogRepository::class),
                ],
            ],
            \app\services\CartCalculator::class => [
                '__construct()' => [
                    \yii\di\Instance::of(\app\services\CatalogRepository::class),
                    \yii\di\Instance::of(\app\services\DiscountCalculator::class),
                    \yii\di\Instance::of(\app\services\PromoResolver::class),
                    \yii\di\Instance::of(\app\services\GiftDeliveryCalculator::class),
                    \yii\di\Instance::of(\app\services\PaymentSplitter::class),
                ],
            ],
        ],
    ],
    'params' => $params,
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => \yii\debug\Module::class,
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;
