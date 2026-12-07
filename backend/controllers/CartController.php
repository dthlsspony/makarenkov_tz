<?php

namespace app\controllers;

use app\models\CartCalculateForm;
use app\services\CatalogRepository;
use app\services\CartCalculator;
use app\services\exception\InvalidPromoException;
use yii\filters\VerbFilter;
use yii\web\Controller;
use Yii;

/**
 * POST api/cart/calculate — принимает корзину, возвращает расчёт.
 *
 * Ошибки валидации и невалидный промокод возвращаются как
 * 422 {"errors": {...}}, прочее обрабатывает errorHandler Yii.
 * Ответ всегда JSON — формат задан в config/web.php.
 *
 * CORS не настроен осознанно: фронтенд ходит через Vite-прокси
 * (same-origin). Для кросс-доменного доступа потребуется фильтр
 * yii\filters\Cors с явным списком Origin и OPTIONS-маршруты.
 */
final class CartController extends Controller
{
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['calculate' => ['POST']],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function actionCalculate(): array
    {
        /** @var CatalogRepository $catalog */
        $catalog = Yii::createObject(CatalogRepository::class);
        /** @var CartCalculator $calculator */
        $calculator = Yii::createObject(CartCalculator::class);

        $form = new CartCalculateForm($catalog, Yii::$app->request->bodyParams);
        if (!$form->validate()) {
            return $this->errorsResponse($form->getErrors());
        }

        try {
            $result = $calculator->calculate($form->toCartRequest());
        } catch (InvalidPromoException $e) {
            return $this->errorsResponse(['promoCode' => [$e->getMessage()]]);
        }

        return $result->toResponse();
    }

    /**
     * @param array<string, array<int, string>> $errors
     * @return array<string, array<string, array<int, string>>>
     */
    private function errorsResponse(array $errors): array
    {
        Yii::$app->response->setStatusCode(422);
        return ['errors' => $errors];
    }
}
