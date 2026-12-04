<?php

namespace app\controllers;

use app\services\CatalogRepository;
use app\services\GiftDeliveryCalculator;
use yii\filters\Cors;
use yii\filters\VerbFilter;
use yii\web\Controller;
use Yii;

/**
 * GET api/catalog — каталог для страницы корзины: товары, категории,
 * юрлица и настройки порогов/доставки.
 */
final class CatalogController extends Controller
{
    public function behaviors(): array
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['index' => ['GET']],
            ],
            'cors' => ['class' => Cors::class],
        ];
    }

    public function actionIndex(): array
    {
        /** @var CatalogRepository $catalog */
        $catalog = Yii::createObject(CatalogRepository::class);

        /*
         * Скрытая категория скрывает только свою акцию, а не товары:
         * поэтому отдаём все товары и все категории (без промо-данных —
         * акции считает и применяет только сервер).
         */
        return [
            'legalEntities' => $catalog->getLegalEntities(),
            'products' => array_map(
                static fn ($product) => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'categoryIds' => $product->categoryIds,
                    'legalEntity' => $product->legalEntity,
                ],
                $catalog->getProducts(),
            ),
            'categories' => array_values(array_map(
                static fn ($category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'parentId' => $category->parentId,
                ],
                $catalog->getCategories(),
            )),
            'settings' => [
                'deliveryPrices' => [
                    GiftDeliveryCalculator::DELIVERY_REGULAR => $catalog->getDeliveryPrice(GiftDeliveryCalculator::DELIVERY_REGULAR),
                    GiftDeliveryCalculator::DELIVERY_EXPRESS => $catalog->getDeliveryPrice(GiftDeliveryCalculator::DELIVERY_EXPRESS),
                ],
                'freeDeliveryThreshold' => $catalog->getFreeDeliveryThreshold(),
                'giftThreshold' => $catalog->getGiftThreshold(),
            ],
        ];
    }
}
