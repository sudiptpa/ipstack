<?php

declare(strict_types=1);

namespace Ipstack\Exception;

final class TransportException extends IpstackException
{
    /**
     * @param int|null $statusCode HTTP status of the response, when one was received.
     */
    public function __construct(string $message, public readonly ?int $statusCode = null)
    {
        parent::__construct($message);
    }
}
