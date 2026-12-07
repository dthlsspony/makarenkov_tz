<?php

namespace app\services;

/**
 * Рассчитанная строка корзины.
 */
final readonly class CalculatedItem
{
    public function __construct(
        public string $productId,
        public string $productName,
        public int $qty,
        public int $unitPrice,
        public int $discountPercent,
        public int $unitDiscount,
        public int $lineTotal,
        /** @var string[] */
        public array $discountReasons,
        public string $legalEntity,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toResponse(): array
    {
        return [
            'productId' => $this->productId,
            'name' => $this->productName,
            'qty' => $this->qty,
            'unitPrice' => $this->unitPrice,
            'discountPercent' => $this->discountPercent,
            'unitDiscount' => $this->unitDiscount,
            'lineTotal' => $this->lineTotal,
            'discountReasons' => $this->discountReasons,
            'legalEntity' => $this->legalEntity,
        ];
    }
}
