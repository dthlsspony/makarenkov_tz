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
    private array $_categories = [];
    /** @var array<string, Product> */
    private array $_products = [];
    /** @var array<string, PromoCode> */
    private array $_promoCodes = [];
    /** @var array<string, string> */
    private array $_legalEntities = [];

    /** @var array<string, mixed> */
    private array $_settings;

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
        return $this->_products[$id] ?? null;
    }

    public function getCategory(string $id): ?Category
    {
        return $this->_categories[$id] ?? null;
    }

    /** @return Category[] */
    public function getCategories(): array
    {
        return $this->_categories;
    }

    /** @return Product[] все товары каталога */
    public function getProducts(): array
    {
        return array_values($this->_products);
    }

    public function getPromoCode(string $code): ?PromoCode
    {
        return $this->_promoCodes[strtoupper(trim($code))] ?? null;
    }

    public function getGiftProduct(): Product
    {
        $id = $this->_settings['giftProductId'];
        return $this->_products[$id] ?? throw new \RuntimeException("Подарочный товар не найден: $id");
    }

    public function getDeliveryPrice(string $deliveryType): int
    {
        return $this->_settings['deliveryPrices'][$deliveryType]
            ?? throw new \RuntimeException("Неизвестный тип доставки: $deliveryType");
    }

    public function getFreeDeliveryThreshold(): int
    {
        return $this->_settings['freeDeliveryThreshold'];
    }

    public function getGiftThreshold(): int
    {
        return $this->_settings['giftThreshold'];
    }

    public function legalEntityName(string $key): string
    {
        return $this->_legalEntities[$key] ?? $key;
    }

    /** @return array<string, string> ключ юрлица => название */
    public function getLegalEntities(): array
    {
        return $this->_legalEntities;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function hydrate(array $data): void
    {
        $this->_legalEntities = $data['legalEntities'];
        $this->_settings = $data['settings'];

        foreach ($data['categories'] as $row) {
            $this->_categories[$row['id']] = new Category(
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
            $this->_products[$row['id']] = new Product(
                id: $row['id'],
                name: $row['name'],
                price: (int) $row['price'],
                categoryIds: $row['categoryIds'] ?? [],
                legalEntity: $row['legalEntity'],
            );
        }

        foreach ($data['promoCodes'] as $row) {
            $this->_promoCodes[strtoupper($row['code'])] = new PromoCode(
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
