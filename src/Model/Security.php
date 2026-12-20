<?php

declare(strict_types=1);

namespace Ipstack\Model;

final class Security
{
    /**
     * @param list<string> $threatTypes
     * @param bool|null $isVpn Not part of the documented response, kept for older callers.
     */
    public function __construct(
        public readonly ?bool $isProxy = null,
        public readonly ?bool $isVpn = null,
        public readonly ?bool $isTor = null,
        public readonly ?string $proxyLastDetected = null,
        public readonly ?string $proxyLevel = null,
        public readonly ?string $vpnService = null,
        public readonly ?string $anonymizerStatus = null,
        public readonly ?bool $hostingFacility = null,
        public readonly ?string $proxyType = null,
        public readonly ?bool $isCrawler = null,
        public readonly ?string $crawlerName = null,
        public readonly ?string $crawlerType = null,
        public readonly ?string $threatLevel = null,
        public readonly array $threatTypes = [],
    ) {}
}
