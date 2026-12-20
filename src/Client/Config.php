<?php

declare(strict_types=1);

namespace Ipstack\Client;

final class Config
{
    public function __construct(
        #[\SensitiveParameter]
        public readonly string $accessKey,
        public readonly string $baseUrl = 'https://api.ipstack.com'
    ) {}

    /** @return array<string,string> */
    public function __debugInfo(): array
    {
        return ['accessKey' => '***', 'baseUrl' => $this->baseUrl];
    }

    /** @return never */
    public function __serialize(): array
    {
        throw new \LogicException('Config holds the access key and cannot be serialized.');
    }
}
