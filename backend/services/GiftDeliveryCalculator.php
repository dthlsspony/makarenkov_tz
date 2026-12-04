<?php

namespace app\services;

use app\domain\Product;

/**
 * Подарок и доставка.
 *
 * Решения по ТЗ:
 *  - пороги проверяются по сумме товаров после всех скидок (включая
 *    промокод), до доставки;
 *  - от порога покупатель получает один подарок — конкретный товар,
 *    добавляется к результату строкой с ценой 0;
 *  - обычная доставка от порога бесплатна; экспресс-доставка
 *    бесплатной не бывает никогда, подарок при этом всё равно даётся.
 */
final class GiftDeliveryCalculator
{
    public const DELIVERY_REGULAR = 'regular';
    public const DELIVERY_EXPRESS = 'express';

    public function __construct(private readonly CatalogRepository $catalog)
    {
    }

    /**
     * @return array{gift: ?Product, deliveryType: string, deliveryPrice: int, deliveryFree: bool}
     */
    public function resolve(int $goodsTotal, string $deliveryType): array
    {
        $gift = null;
        if ($goodsTotal >= $this->catalog->getGiftThreshold()) {
            $gift = $this->catalog->getGiftProduct();
        }

        $deliveryPrice = $this->catalog->getDeliveryPrice($deliveryType);
        $deliveryFree = $deliveryType === self::DELIVERY_REGULAR
            && $goodsTotal >= $this->catalog->getFreeDeliveryThreshold();

        return [
            'gift' => $gift,
            'deliveryType' => $deliveryType,
            'deliveryPrice' => $deliveryFree ? 0 : $deliveryPrice,
            'deliveryFree' => $deliveryFree,
        ];
    }
}
