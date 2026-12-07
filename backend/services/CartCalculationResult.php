<?php

namespace app\services;

/**
 * Полный результат расчёта корзины: строки, промокод, подарок,
 * доставка, платежи по юрлицам и итог.
 */
final readonly class CartCalculationResult
{
    /**
     * @param CalculatedItem[] $items
     * @param array{code: string, percent: int, discount: int}|null $promo
     * @param array<int, array{legalEntity: string, amount: int}> $payments
     */
    public function __construct(
        public array $items,
        public int $itemsTotal,
        public ?array $promo,
        public int $goodsTotal,
        public ?object $gift,
        public string $deliveryType,
        public int $deliveryPrice,
        public bool $deliveryFree,
        public array $payments,
        public int $total,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toResponse(): array
    {
        return [
            'items' => array_map(fn (CalculatedItem $item) => $item->toResponse(), $this->items),
            'itemsTotal' => $this->itemsTotal,
            'promo' => $this->promo,
            'goodsTotal' => $this->goodsTotal,
            'gift' => $this->gift === null ? null : [
                'productId' => $this->gift->id,
                'name' => $this->gift->name,
                'price' => 0,
            ],
            'delivery' => [
                'type' => $this->deliveryType,
                'price' => $this->deliveryPrice,
                'free' => $this->deliveryFree,
            ],
            'payments' => $this->payments,
            'total' => $this->total,
        ];
    }
}
