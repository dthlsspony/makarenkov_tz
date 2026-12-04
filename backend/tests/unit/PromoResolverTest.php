<?php

declare(strict_types=1);

namespace app\tests\unit;

use app\services\exception\InvalidPromoException;
use app\tests\support\ServiceFactory;
use PHPUnit\Framework\TestCase;

final class PromoResolverTest extends TestCase
{
    public function testNoPromoCodeResolvesToNothing(): void
    {
        $this->assertSame([], ServiceFactory::promoResolver()->resolve(null, 1000));
        $this->assertSame([], ServiceFactory::promoResolver()->resolve('   ', 1000));
    }

    public function testValidPromoResolves(): void
    {
        $promo = ServiceFactory::promoResolver()->resolve('winter15', 1000);

        $this->assertSame('WINTER15', $promo['code']);
        $this->assertSame(15, $promo['percent']);
    }

    public function testUnknownPromoIsRejected(): void
    {
        $this->expectException(InvalidPromoException::class);
        $this->expectExceptionMessage('не найден');
        ServiceFactory::promoResolver()->resolve('NOPE', 10000);
    }

    public function testNotStartedPromoIsRejected(): void
    {
        $this->expectException(InvalidPromoException::class);
        ServiceFactory::promoResolver()->resolve('SPRING20', 10000);
    }

    public function testPromoValidityIsInclusiveOnBoundaries(): void
    {
        // WINTER15 действует с 15.11 по 31.12 включительно
        $resolver = ServiceFactory::promoResolver(clock: ServiceFactory::clock('2026-11-15 00:00:00'));
        $this->assertNotSame([], $resolver->resolve('WINTER15', 1000));

        $resolver = ServiceFactory::promoResolver(clock: ServiceFactory::clock('2026-12-31 23:59:59'));
        $this->assertNotSame([], $resolver->resolve('WINTER15', 1000));

        $resolver = ServiceFactory::promoResolver(clock: ServiceFactory::clock('2027-01-01 00:00:00'));
        $this->expectException(InvalidPromoException::class);
        $resolver->resolve('WINTER15', 1000);
    }

    public function testMinOrderAmountBlocksSmallOrders(): void
    {
        $resolver = ServiceFactory::promoResolver();

        // GREET10 от 3000 ₽: 2999 не проходит, 3000 — проходит (граница включена)
        try {
            $resolver->resolve('GREET10', 2999);
            $this->fail('Ожидался InvalidPromoException');
        } catch (InvalidPromoException $e) {
            $this->assertStringContainsString('3000', $e->getMessage());
        }

        $this->assertNotSame([], $resolver->resolve('GREET10', 3000));
    }

    public function testPromoWithoutMinAmountWorksOnAnyTotal(): void
    {
        $this->assertNotSame([], ServiceFactory::promoResolver()->resolve('WINTER15', 0));
    }
}
