<?php

namespace app\services;

/**
 * Часы с фиксированным временем — для тестов расчёта на конкретную дату.
 */
final class FixedClock implements Clock
{
    public function __construct(private readonly \DateTimeImmutable $now)
    {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
