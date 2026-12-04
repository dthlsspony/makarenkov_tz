<?php

namespace app\services;

use app\domain\Category;
use app\domain\Product;
use app\domain\PromoCode;

/**
 * Репозиторий каталога, загруженного из JSON-файла.
 * Файл разбирается один раз и держится в памяти объекта.
 */
final class CatalogRepository
{
    private const TIMEZONE = 'Europe/Moscow';

    /** @var array<string, Category> */
    private array $categories = [];
    /** @var array<string, Product> */
    private array $products = [];
    /** @var array<string, PromoCode> */
    private array $promoCodes = [];
    /** @var array<string, string> */
    private array $legalEntities = [];
    private array $settings;

    public function __construct(string $jsonPath)
    {
        if (!is_file($jsonPath)) {
            throw new \RuntimeException("Каталог не найден: $jsonPath");
        }
        $data = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);
        $this->hydrate($data);
    }

    public function getProduct(string $id): ?Product
    {
        return $this->products[$id] ?? null;
    }

    public function getCategory(string $id): ?Category
    {
        return $this->categories[$id] ?? null;
    }

    /** @return Category[] */
    public function getCategories(): array
    {
        return $this->categories;
    }

    /** @return Product[] видимые товары для страницы каталога */
    public function getVisibleProducts(): array
    {
        return array_values(array_filter(
            $this->products,
            fn (Product $product) => $product->categoryIds !== [] && $this->hasVisibleCategory($product),
        ));
    }

    public function getPromoCode(string $code): ?PromoCode
    {
        return $this->promoCodes[strtoupper(trim($code))] ?? null;
    }

    public function getGiftProduct(): Product
    {
        $id = $this->settings['giftProductId'];
        return $this->products[$id] ?? throw new \RuntimeException("Подарочный товар не найден: $id");
    }

    public function getDeliveryPrice(string $deliveryType): int
    {
        return $this->settings['deliveryPrices'][$deliveryType]
            ?? throw new \RuntimeException("Неизвестный тип доставки: $deliveryType");
    }

    public function getFreeDeliveryThreshold(): int
    {
        return $this->settings['freeDeliveryThreshold'];
    }

    public function getGiftThreshold(): int
    {
        return $this->settings['giftThreshold'];
    }

    public function legalEntityName(string $key): string
    {
        return $this->legalEntities[$key] ?? $key;
    }

    /** @return array<string, string> ключ юрлица => название */
    public function getLegalEntities(): array
    {
        return $this->legalEntities;
    }

    private function hasVisibleCategory(Product $product): bool
    {
        foreach ($product->categoryIds as $categoryId) {
            $category = $this->categories[$categoryId] ?? null;
            if ($category !== null && !$category->hidden) {
                return true;
            }
        }
        return false;
    }

    private function hydrate(array $data): void
    {
        $this->legalEntities = $data['legalEntities'];
        $this->settings = $data['settings'];

        foreach ($data['categories'] as $row) {
            $this->categories[$row['id']] = new Category(
                id: $row['id'],
                name: $row['name'],
                parentId: $row['parentId'] ?? null,
                hidden: (bool) ($row['hidden'] ?? false),
                promoPercent: $row['promoPercent'] ?? null,
                promoFrom: isset($row['promoFrom']) ? $this->dateAtDayStart($row['promoFrom']) : null,
                promoTo: isset($row['promoTo']) ? $this->dateAtDayEnd($row['promoTo']) : null,
            );
        }

        foreach ($data['products'] as $row) {
            $this->products[$row['id']] = new Product(
                id: $row['id'],
                name: $row['name'],
                price: (int) $row['price'],
                categoryIds: $row['categoryIds'] ?? [],
                legalEntity: $row['legalEntity'],
            );
        }

        foreach ($data['promoCodes'] as $row) {
            $this->promoCodes[strtoupper($row['code'])] = new PromoCode(
                code: strtoupper($row['code']),
                percent: (int) $row['percent'],
                validFrom: $this->dateAtDayStart($row['validFrom']),
                validTo: $this->dateAtDayEnd($row['validTo']),
                minOrderAmount: $row['minOrderAmount'] !== null ? (int) $row['minOrderAmount'] : null,
            );
        }
    }

    private function dateAtDayStart(string $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date . ' 00:00:00', new \DateTimeZone(self::TIMEZONE));
    }

    private function dateAtDayEnd(string $date): \DateTimeImmutable
    {
        return new \DateTimeImmutable($date . ' 23:59:59', new \DateTimeZone(self::TIMEZONE));
    }
}
