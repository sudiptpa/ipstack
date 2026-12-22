<?php

declare(strict_types=1);

namespace Ipstack\Model;

final class TimeZone
{
    public function __construct(
        public readonly ?string $id = null,
        public readonly ?string $currentTime = null,
        public readonly ?int $gmtOffset = null,
        public readonly ?string $code = null,
        public readonly ?bool $isDaylightSaving = null,
    ) {}
}
