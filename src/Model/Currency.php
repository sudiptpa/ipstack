<?php

declare(strict_types=1);

namespace Ipstack\Model;

final class Currency
{
    public function __construct(
        public readonly ?string $code = null,
        public readonly ?string $name = null,
        public readonly ?string $plural = null,
        public readonly ?string $symbol = null,
        public readonly ?string $symbolNative = null,
    ) {}
}
