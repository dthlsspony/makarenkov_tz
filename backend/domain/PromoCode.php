<?php

namespace app\domain;

/**
 * Промокод: процент скидки на заказ, срок действия и опциональная
 * минимальная сумма заказа. Даты включительны, московское время.
 */
final readonly class PromoCode
{
    public function __construct(
        public string $code,
        public int $percent,
        public \DateTimeImmutable $validFrom,
        public \DateTimeImmutable $validTo,
        public ?int $minOrderAmount,
    ) {
    }

    public function activeOn(\DateTimeImmutable $now): bool
    {
        return $now >= $this->validFrom && $now <= $this->validTo;
    }

    public function meetsMinOrderAmount(int $orderAmount): bool
    {
        return $this->minOrderAmount === null || $orderAmount >= $this->minOrderAmount;
    }
}
