<?php

declare(strict_types=1);

namespace Ipstack\Exception;

/**
 * The IP address is empty or was rejected by the API.
 */
final class InvalidIpException extends ApiErrorException
{
    public function __construct(string $message, int|string|null $apiCode = null, ?string $apiType = null)
    {
        parent::__construct($apiCode, $message, $apiType);
    }
}
