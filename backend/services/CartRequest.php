<?php

namespace app\services;

use app\domain\Product;

/**
 * Запрос на расчёт корзины (уже валидированный).
 */
final readonly class CartRequest
{
    /**
     * @param array<int, array{product: Product, qty: int}> $lines
     * @param string $deliveryType self::DELIVERY_*
     */
    public function __construct(
        public array $lines,
        public bool $registered,
        public ?string $promoCode,
        public string $deliveryType,
    ) {
    }
}
