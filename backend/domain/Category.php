<?php

namespace app\domain;

/**
 * Категория каталога.
 *
 * Акция задана, если $promoPercent !== null. Даты акции включительны
 * и интерпретируются по московскому времени.
 */
final readonly class Category
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $parentId,
        public bool $hidden,
        public ?int $promoPercent = null,
        public ?\DateTimeImmutable $promoFrom = null,
        public ?\DateTimeImmutable $promoTo = null,
    ) {
    }

    public function hasPromo(): bool
    {
        return $this->promoPercent !== null;
    }

    public function promoActiveOn(\DateTimeImmutable $now): bool
    {
        return !$this->hasPromo() || ($now >= $this->promoFrom && $now <= $this->promoTo);
    }
}
