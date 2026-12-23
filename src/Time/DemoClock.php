<?php

namespace App\Time;

use Symfony\Component\Clock\ClockInterface;

final class DemoClock implements ClockInterface
{
    public function __construct(private readonly ?string $frozenNow = null)
    {
    }

    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable($this->frozenNow ?: 'now');
    }

    public function sleep(float|int $seconds): void
    {
        if ($this->frozenNow) {
            return;
        }

        time_nanosleep((int) $seconds, (int) (($seconds - (int) $seconds) * 1_000_000_000));
    }

    public function withTimeZone(\DateTimeZone|string $timezone): static
    {
        return $this;
    }
}
