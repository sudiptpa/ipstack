<?php

declare(strict_types=1);

namespace Ipstack\Client;

use Ipstack\Exception\ApiErrorException;
use Ipstack\Exception\AuthenticationException;
use Ipstack\Exception\BatchNotSupportedException;
use Ipstack\Exception\InvalidFieldsException;
use Ipstack\Exception\InvalidIpException;
use Ipstack\Exception\PlanRestrictedException;
use Ipstack\Exception\InvalidResponseException;
use Ipstack\Exception\RateLimitException;
use Ipstack\Exception\TooManyIpsException;
use Ipstack\Mapper\IpstackResultMapper;
use Ipstack\Model\IpstackCollection;
use Ipstack\Model\IpstackResult;
use Ipstack\Transport\TransportInterface;

final class IpstackClient
{
    public function __construct(
        private readonly Config $config,
        private readonly Endpoint $endpoint,
        private readonly TransportInterface $transport,
        private readonly IpstackResultMapper $mapper
    ) {}

    public function lookup(string $ip, ?Options $options = null): IpstackResult
    {
        $ip = trim($ip);
        $this->assertIp($ip);

        $data = $this->transport->get(
            $this->endpoint->standard($ip),
            $this->buildQuery($options)
        );

        return $this->mapSingle($data);
    }

    public function query(string $ip): LookupBuilder
    {
        return new LookupBuilder($this, $ip, Options::create());
    }

    public function lookupRequester(?Options $options = null): IpstackResult
    {
        $data = $this->transport->get(
            $this->endpoint->requester(),
            $this->buildQuery($options)
        );

        return $this->mapSingle($data);
    }

    /** @param list<mixed> $ips */
    public function lookupBulk(array $ips, ?Options $options = null): IpstackCollection
    {
        if ($ips === []) {
            return new IpstackCollection([]);
        }

        if (count($ips) > 50) {
            throw new TooManyIpsException(null, 'Bulk lookup supports up to 50 IPs per request.');
        }

        $normalizedIps = [];
        foreach ($ips as $ip) {
            if (!is_string($ip)) {
                throw new InvalidIpException('Each bulk lookup item must be a string IP address.');
            }

            $ip = trim($ip);
            $this->assertIp($ip);
            $normalizedIps[] = $ip;
        }

        $ips = $normalizedIps;

        /** @var array<mixed> $data */
        $data = $this->transport->get(
            $this->endpoint->bulk($ips),
            $this->buildQuery($options)
        );

        // A single object means an API error, or one result when the list had one IP.
        if (!array_is_list($data)) {
            /** @var array<string,mixed> $assoc */
            $assoc = $data;
            $single = $this->mapSingle($assoc);

            if (count($ips) > 1) {
                throw new InvalidResponseException('Bulk response is a single object, a list was expected.');
            }

            return new IpstackCollection([$single]);
        }

        $out = [];
        foreach ($data as $row) {
            if (!is_array($row)) {
                throw new InvalidResponseException('Bulk response contains a row that is not an object.');
            }

            /** @var array<string,mixed> $rowAssoc */
            $rowAssoc = $row;

            $out[] = $this->mapSingle($rowAssoc);
        }

        return new IpstackCollection($out);
    }

    private function assertIp(string $ip): void
    {
        if (trim($ip) === '') {
            throw new InvalidIpException('IP address must not be empty.');
        }
    }

    /** @param array<mixed> $data */
    private function mapSingle(array $data): IpstackResult
    {
        $object = array_filter($data, is_string(...), ARRAY_FILTER_USE_KEY);

        if ($object === []) {
            throw new InvalidResponseException('Expected a result object in the response.');
        }

        $this->throwIfApiError($object);

        return $this->mapper->map($object);
    }

    /**
     * @return array<string, string|int>
     */
    private function buildQuery(?Options $options): array
    {
        return array_merge(
            ['access_key' => $this->config->accessKey],
            $options?->toQuery() ?? []
        );
    }

    /** @param array<string,mixed> $data */
    private function throwIfApiError(array $data): void
    {
        $failed = ($data['success'] ?? null) === false;
        $error = $data['error'] ?? null;

        if (!is_array($error)) {
            if ($failed) {
                throw new ApiErrorException(null, 'Unknown API error');
            }

            return;
        }

        $code = is_int($error['code'] ?? null) || is_string($error['code'] ?? null) ? $error['code'] : null;
        $info = is_scalar($error['info'] ?? null) ? (string) $error['info'] : 'Unknown API error';
        $type = is_string($error['type'] ?? null) ? $error['type'] : null;

        throw match (true) {
            in_array((int) $code, [101, 102], true) => new AuthenticationException($code, $info, $type),
            (int) $code === 104, $type === 'rate_limit_reached' => new RateLimitException($code, $info, $type),
            (int) $code === 105 => new PlanRestrictedException($code, $info, $type),
            (int) $code === 106 => new InvalidIpException($info, $code, $type),
            (int) $code === 301 => new InvalidFieldsException($code, $info, $type),
            (int) $code === 302 => new TooManyIpsException($code, $info, $type),
            (int) $code === 303 => new BatchNotSupportedException($code, $info, $type),
            default => new ApiErrorException($code, $info, $type),
        };
    }
}
