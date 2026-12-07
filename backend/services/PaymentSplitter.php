<?php

namespace app\services;

/**
 * Делит оплату на два платежа по юрлицам.
 *
 * Решения по ТЗ:
 *  - платёж юрлица = сумма его строк корзины минус доля промокода;
 *  - промокод (скидка на весь заказ) делится между юрлицами
 *    пропорционально суммам строк, округление по каждому юрлицу —
 *    тогда сумма платежей точно равна итогу;
 *  - доставка добавляется к платежу с наибольшей суммой
 *    (при равенстве — к «СпортПиту»).
 */
final class PaymentSplitter
{
    public function __construct(private readonly CatalogRepository $catalog)
    {
    }

    /**
     * @param array<string, int> $entityTotals юрлицо => сумма строк после товарных скидок
     * @param array<string, int> $entityPromoDiscounts юрлицо => доля скидки промокода
     * @return array<int, array{legalEntity: string, amount: int}>
     */
    public function split(array $entityTotals, array $entityPromoDiscounts, int $deliveryPrice): array
    {
        $payments = [];
        foreach ($entityTotals as $entityKey => $total) {
            $payments[$entityKey] = $total - ($entityPromoDiscounts[$entityKey] ?? 0);
        }

        if ($deliveryPrice > 0 && $payments !== []) {
            $payments[$this->largestPaymentEntity($payments)] += $deliveryPrice;
        }

        $result = [];
        foreach ($payments as $entityKey => $amount) {
            $result[] = ['legalEntity' => $this->catalog->legalEntityName($entityKey), 'amount' => $amount];
        }

        return $result;
    }

    /**
     * @param array<string, int> $payments
     */
    private function largestPaymentEntity(array $payments): string
    {
        $maxEntity = null;
        $maxAmount = -1;
        foreach ($payments as $entityKey => $amount) {
            // Документированное правило (README, DECISIONS §2.9): при равенстве
            // сумм доставка уходит «СпортПиту» (nutrition) — независимо от
            // порядка товаров в запросе.
            if ($amount > $maxAmount || ($amount === $maxAmount && $entityKey === 'nutrition')) {
                $maxAmount = $amount;
                $maxEntity = $entityKey;
            }
        }

        return (string) $maxEntity;
    }
}
