<?php

namespace app\services;

final class SystemClock implements Clock
{
    private const TIMEZONE = 'Europe/Moscow';

    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone(self::TIMEZONE));
    }
}
