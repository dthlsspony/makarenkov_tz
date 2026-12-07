<?php

namespace app\controllers;

use yii\web\Controller;
use yii\web\ErrorAction;

/**
 * index — стартовая страница (заглушка для проверки, что сервис жив),
 * error — отдаёт ошибки (в том числе API) в формате JSON/HTML по negotiated format.
 */
final class SiteController extends Controller
{
    public function actions(): array
    {
        return [
            'error' => [
                'class' => ErrorAction::class,
            ],
        ];
    }

    public function actionIndex(): string
    {
        return $this->render('index');
    }
}
