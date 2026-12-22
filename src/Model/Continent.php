<?php

declare(strict_types=1);

namespace Ipstack\Model;

use Ipstack\Model\Attributes\MapFrom;

final class Continent
{
    public function __construct(
        #[MapFrom('continent_code')] public readonly ?string $code = null,
        #[MapFrom('continent_name')] public readonly ?string $name = null,
    ) {}
}
