<?php

declare(strict_types=1);

namespace app\tests\support;

use app\services\CatalogRepository;
use app\services\CartCalculator;
use app\services\Clock;
use app\services\DiscountCalculator;
use app\services\FixedClock;
use app\services\GiftDeliveryCalculator;
use app\services\PaymentSplitter;
use app\services\PromoResolver;

/**
 * Собирает сервисы расчёта на реальном каталоге data/catalog.json
 * с фиксированным временем — для воспроизводимых тестов.
 */
final class ServiceFactory
{
    public const CATALOG_PATH = __DIR__ . '/../../data/catalog.json';

    /** Дата «сегодня» по умолчанию: акции питания действуют, акции футболок ещё нет */
    public const DEFAULT_NOW = '2026-12-04 12:00:00';

    public static function moscowDate(string $datetime): \DateTimeImmutable
    {
        return new \DateTimeImmutable($datetime, new \DateTimeZone('Europe/Moscow'));
    }

    public static function clock(string $datetime = self::DEFAULT_NOW): FixedClock
    {
        return new FixedClock(self::moscowDate($datetime));
    }

    public static function catalog(): CatalogRepository
    {
        return new CatalogRepository(self::CATALOG_PATH);
    }

    public static function discounts(?CatalogRepository $catalog = null, ?Clock $clock = null): DiscountCalculator
    {
        return new DiscountCalculator($catalog ?? self::catalog(), $clock ?? self::clock());
    }

    public static function promoResolver(?CatalogRepository $catalog = null, ?Clock $clock = null): PromoResolver
    {
        return new PromoResolver($catalog ?? self::catalog(), $clock ?? self::clock());
    }

    public static function giftDelivery(?CatalogRepository $catalog = null): GiftDeliveryCalculator
    {
        return new GiftDeliveryCalculator($catalog ?? self::catalog());
    }

    public static function payments(?CatalogRepository $catalog = null): PaymentSplitter
    {
        return new PaymentSplitter($catalog ?? self::catalog());
    }

    public static function calculator(?CatalogRepository $catalog = null, ?Clock $clock = null): CartCalculator
    {
        $catalog ??= self::catalog();
        $clock ??= self::clock();

        return new CartCalculator(
            $catalog,
            new DiscountCalculator($catalog, $clock),
            new PromoResolver($catalog, $clock),
            new GiftDeliveryCalculator($catalog),
            new PaymentSplitter($catalog),
        );
    }
}
