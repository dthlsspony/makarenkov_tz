<?php

namespace app\services;

use app\domain\Product;

/**
 * Оркестратор расчёта корзины.
 *
 * Порядок: скидки строк (регистрация + лучшая акция категорий) →
 * промокод к сумме заказа → подарок и доставка → деление на два
 * платежа по юрлицам → итог.
 *
 * Округление: скидка строки считается на единицу товара
 * (математическое округление до целого рубля), затем умножается
 * на количество. Все деньги — целые рубли.
 */
final class CartCalculator
{
    public function __construct(
        private readonly CatalogRepository $catalog,
        private readonly DiscountCalculator $discounts,
        private readonly PromoResolver $promo,
        private readonly GiftDeliveryCalculator $giftDelivery,
        private readonly PaymentSplitter $payments,
    ) {
    }

    public function calculate(CartRequest $request): CartCalculationResult
    {
        $items = [];
        $entityTotals = [];

        // 1. Строки корзины: скидка на единицу, потом умножаем на количество.
        foreach ($request->lines as $line) {
            $item = $this->calculateLine($line['product'], $line['qty'], $request->registered);
            $items[] = $item;
            $entityTotals[$item->legalEntity] = ($entityTotals[$item->legalEntity] ?? 0) + $item->lineTotal;
        }

        $itemsTotal = array_sum(array_map(fn (CalculatedItem $item) => $item->lineTotal, $items));

        // 2. Промокод — процент скидки на заказ; между юрлицами делится
        //    пропорционально их суммам с округлением по каждому.
        $promo = $this->promo->resolve($request->promoCode, $itemsTotal);
        $entityPromoDiscounts = [];
        $promoDiscount = 0;
        if ($promo !== []) {
            foreach ($entityTotals as $entityKey => $entityTotal) {
                $share = (int) round($entityTotal * $promo['percent'] / 100);
                $entityPromoDiscounts[$entityKey] = $share;
                $promoDiscount += $share;
            }
        }

        $goodsTotal = $itemsTotal - $promoDiscount;

        // 3. Подарок и доставка от суммы товаров после скидок.
        $benefits = $this->giftDelivery->resolve($goodsTotal, $request->deliveryType);
        $deliveryPrice = $benefits['deliveryPrice'];

        // 4. Два платежа по юрлицам, доставка — к большему платежу.
        $payments = $this->payments->split($entityTotals, $entityPromoDiscounts, $deliveryPrice);
        $total = $goodsTotal + $deliveryPrice;

        return new CartCalculationResult(
            items: $items,
            itemsTotal: $itemsTotal,
            promo: $promo === [] ? null : ['code' => $promo['code'], 'percent' => $promo['percent'], 'discount' => $promoDiscount],
            goodsTotal: $goodsTotal,
            gift: $benefits['gift'],
            deliveryType: $benefits['deliveryType'],
            deliveryPrice: $deliveryPrice,
            deliveryFree: $benefits['deliveryFree'],
            payments: $payments,
            total: $total,
        );
    }

    private function calculateLine(Product $product, int $qty, bool $registered): CalculatedItem
    {
        $discount = $this->discounts->lineDiscount($product, $registered);
        $unitDiscount = (int) round($product->price * $discount['percent'] / 100);

        return new CalculatedItem(
            productId: $product->id,
            productName: $product->name,
            qty: $qty,
            unitPrice: $product->price,
            discountPercent: $discount['percent'],
            unitDiscount: $unitDiscount,
            lineTotal: ($product->price - $unitDiscount) * $qty,
            discountReasons: $discount['reasons'],
            legalEntity: $product->legalEntity,
        );
    }
}
