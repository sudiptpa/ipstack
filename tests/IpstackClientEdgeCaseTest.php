<?php

declare(strict_types=1);

namespace Ipstack\Tests;

use Ipstack\Client\Config;
use Ipstack\Client\Endpoint;
use Ipstack\Client\IpstackClient;
use Ipstack\Exception\BatchNotSupportedException;
use Ipstack\Exception\InvalidFieldsException;
use Ipstack\Exception\IpstackException;
use Ipstack\Exception\TooManyIpsException;
use Ipstack\Mapper\IpstackResultMapper;
use Ipstack\Tests\Fakes\FakeTransport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IpstackClientEdgeCaseTest extends TestCase
{
    public function testLookupRequesterMapsResponse(): void
    {
        $client = new IpstackClient(
            new Config('KEY'),
            new Endpoint('https://api.ipstack.com'),
            new FakeTransport([
                'ip' => '127.0.0.1',
                'country_name' => 'Local',
                'region_name' => 'Loopback',
            ]),
            new IpstackResultMapper()
        );

        $result = $client->lookupRequester();

        $this->assertSame('127.0.0.1', $result->ip);
        $this->assertSame('Local', $result->country->name);
    }

    public function testLookupBulkReturnsEmptyCollectionForEmptyInput(): void
    {
        $client = new IpstackClient(
            new Config('KEY'),
            new Endpoint('https://api.ipstack.com'),
            new FakeTransport(['ip' => 'unused']),
            new IpstackResultMapper()
        );

        $results = $client->lookupBulk([]);

        $this->assertCount(0, $results);
    }

    public function testLookupBulkThrowsWhenMoreThanFiftyIpsAreProvided(): void
    {
        $client = new IpstackClient(
            new Config('KEY'),
            new Endpoint('https://api.ipstack.com'),
            new FakeTransport(['ip' => 'unused']),
            new IpstackResultMapper()
        );

        $ips = [];
        for ($i = 0; $i < 51; $i++) {
            $ips[] = "203.0.113.{$i}";
        }

        $this->expectException(IpstackException::class);
        $this->expectExceptionMessage('Bulk lookup supports up to 50 IPs per request.');

        $client->lookupBulk($ips);
    }

    public function testLookupBulkRejectsNonArrayRows(): void
    {
        $client = new IpstackClient(
            new Config('KEY'),
            new Endpoint('https://api.ipstack.com'),
            new FakeTransport([
                [
                    'ip' => '8.8.8.8',
                    'country_name' => 'United States',
                ],
                'ignore-me',
                [
                    'ip' => '1.1.1.1',
                    'country_name' => 'Australia',
                ],
            ]),
            new IpstackResultMapper()
        );

        $this->expectException(\Ipstack\Exception\InvalidResponseException::class);

        $client->lookupBulk(['8.8.8.8', '1.1.1.1']);
    }

    public function testLookupBulkRejectsSingleObjectForSeveralIps(): void
    {
        $client = new IpstackClient(
            new Config('KEY'),
            new Endpoint('https://api.ipstack.com'),
            new FakeTransport(['ip' => '8.8.8.8', 'country_name' => 'United States']),
            new IpstackResultMapper()
        );

        $this->expectException(\Ipstack\Exception\InvalidResponseException::class);

        $client->lookupBulk(['8.8.8.8', '1.1.1.1']);
    }

    public function testLookupBulkAcceptsSingleObjectForOneIp(): void
    {
        $client = new IpstackClient(
            new Config('KEY'),
            new Endpoint('https://api.ipstack.com'),
            new FakeTransport(['ip' => '8.8.8.8', 'country_name' => 'United States']),
            new IpstackResultMapper()
        );

        self::assertCount(1, $client->lookupBulk(['8.8.8.8']));
    }

    /**
     * @param class-string<\Throwable> $class
     */
    #[DataProvider('apiErrorInBulkProvider')]
    public function testLookupBulkMapsTypedApiErrors(int $code, string $class): void
    {
        $client = new IpstackClient(
            new Config('KEY'),
            new Endpoint('https://api.ipstack.com'),
            new FakeTransport([
                'error' => ['code' => $code, 'info' => 'error'],
            ]),
            new IpstackResultMapper()
        );

        $this->expectException($class);

        $client->lookupBulk(['8.8.8.8']);
    }

    public function testLookupTrimsSurroundingSpaces(): void
    {
        $transport = new FakeTransport(['ip' => '8.8.8.8']);
        $client = new IpstackClient(
            new Config('KEY'),
            new Endpoint('https://api.ipstack.com'),
            $transport,
            new IpstackResultMapper()
        );

        $client->lookup(' 8.8.8.8 ');

        $this->assertSame('https://api.ipstack.com/8.8.8.8', $transport->calls[0]['url'] ?? null);
    }

    /**
     * @return array<string,array{int,class-string<\Throwable>}>
     */
    public static function apiErrorInBulkProvider(): array
    {
        return [
            'invalid-fields' => [301, InvalidFieldsException::class],
            'too-many-ips' => [302, TooManyIpsException::class],
            'batch-not-supported' => [303, BatchNotSupportedException::class],
        ];
    }
}
