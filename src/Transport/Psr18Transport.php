<?php

declare(strict_types=1);

namespace Ipstack\Transport;

use Ipstack\Exception\InvalidResponseException;
use Ipstack\Exception\TransportException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;

final class Psr18Transport implements TransportInterface
{
    public function __construct(
        private readonly ClientInterface $http,
        private readonly RequestFactoryInterface $requests
    ) {}

    /**
     * @param array<string,string|int> $query
     * @return array<mixed>
     */
    public function get(string $url, #[\SensitiveParameter] array $query): array
    {
        $full = $url . (str_contains($url, '?') ? '&' : '?') . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $req = $this->requests->createRequest('GET', $full);

        try {
            $res = $this->http->sendRequest($req);
        } catch (\Throwable $e) {
            // The original exception is not chained: HTTP clients put the full
            // URL, including the access key, in their messages.
            throw new TransportException(
                'HTTP request failed: ' . self::redact($e->getMessage())
            );
        }

        $code = $res->getStatusCode();
        $data = json_decode((string) $res->getBody(), true);

        if ($code < 200 || $code >= 300) {
            // ipstack sends its error details in a JSON body, even on 4xx/5xx.
            if (is_array($data) && isset($data['error']) && is_array($data['error'])) {
                return $data;
            }

            throw new TransportException("Unexpected HTTP status: {$code}", $code);
        }

        if (!is_array($data)) {
            throw new InvalidResponseException('Invalid JSON response');
        }

        return $data;
    }

    private static function redact(string $message): string
    {
        return preg_replace('/(access_key=)[^&\s"\'<>]+/i', '$1***', $message) ?? '';
    }
}
