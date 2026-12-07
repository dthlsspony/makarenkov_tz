<?php

namespace app\services;

use app\services\exception\InvalidPromoException;

/**
 * Проверяет и резолвит промокод.
 *
 * Решения по ТЗ:
 *  - срок действия проверяется по московскому времени, даты включительны;
 *  - минимальная сумма заказа проверяется по сумме товаров ПОСЛЕ товарных
 *    скидок (до доставки);
 *  - невалидный промокод — это ошибка запроса, а не тихое игнорирование.
 */
final class PromoResolver
{
    public function __construct(
        private readonly CatalogRepository $catalog,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @return array{code: string, percent: int}|array{} пустой массив — промокод не передан
     */
    public function resolve(?string $promoCode, int $itemsTotalAfterDiscounts): array
    {
        if ($promoCode === null || trim($promoCode) === '') {
            return [];
        }

        $promo = $this->catalog->getPromoCode($promoCode);
        if ($promo === null) {
            // «» — часть идентификатора в PHP, поэтому переменная в кавычках-ёлочках: {$promoCode}
            throw new InvalidPromoException("Промокод «{$promoCode}» не найден");
        }

        $now = $this->clock->now();
        if (!$promo->activeOn($now)) {
            throw new InvalidPromoException(sprintf(
                'Промокод «%s» действует с %s по %s',
                $promo->code,
                $promo->validFrom->format('d.m.Y'),
                $promo->validTo->format('d.m.Y'),
            ));
        }

        if (!$promo->meetsMinOrderAmount($itemsTotalAfterDiscounts)) {
            throw new InvalidPromoException(sprintf(
                'Промокод «%s» действует от суммы заказа %d ₽',
                $promo->code,
                $promo->minOrderAmount,
            ));
        }

        return ['code' => $promo->code, 'percent' => $promo->percent];
    }
}
