<?php

namespace app\domain;

/**
 * Товар каталога.
 */
final readonly class Product
{
    /**
     * @param string[] $categoryIds
     */
    public function __construct(
        public string $id,
        public string $name,
        public int $price,
        public array $categoryIds,
        public string $legalEntity,
    ) {
    }
}
