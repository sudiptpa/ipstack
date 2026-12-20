<?php

declare(strict_types=1);

namespace Ipstack\Tests;

use Ipstack\Client\Config;
use Ipstack\Client\Endpoint;
use Ipstack\Client\IpstackClient;
use Ipstack\Client\Options;
use Ipstack\Exception\ApiErrorException;
use Ipstack\Exception\AuthenticationException;
use Ipstack\Exception\BatchNotSupportedException;
use Ipstack\Exception\InvalidFieldsException;
use Ipstack\Exception\InvalidIpException;
use Ipstack\Exception\PlanRestrictedException;
use Ipstack\Exception\RateLimitException;
use Ipstack\Exception\TooManyIpsException;
use Ipstack\Mapper\IpstackResultMapper;
use Ipstack\Tests\Fakes\FakeTransport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IpstackClientRequestTest extends TestCase
{
    private function client(FakeTransport $transport): IpstackClient
    {
        return new IpstackClient(
            new Config('KEY'),
            new Endpoint('https://api.ipstack.com'),
            $transport,
            new IpstackResultMapper()
        );
    }

    public function testLookupSendsIpInPathAndKeyWithOptionsInQuery(): void
    {
        $transport = new FakeTransport(['ip' => '8.8.8.8']);

        $this->client($transport)->lookup(
            '8.8.8.8',
            Options::create()->fields(['ip', 'city'])->language('de')->security()->hostname(false)
        );

        $this->assertSame('https://api.ipstack.com/8.8.8.8', $transport->calls[0]['url']);
        $this->assertSame(
            ['access_key' => 'KEY', 'fields' => 'ip,city', 'language' => 'de', 'security' => 1, 'hostname' => 0],
            $transport->calls[0]['query']
        );
    }

    public function testLookupRequesterUsesCheckEndpoint(): void
    {
        $transport = new FakeTransport(['ip' => '1.2.3.4']);

        $this->client($transport)->lookupRequester();

        $this->assertSame('https://api.ipstack.com/check', $transport->calls[0]['url']);
    }

    public function testQueryBuilderReusesLookupWithFluentOptions(): void
    {
        $transport = new FakeTransport(['ip' => '8.8.8.8']);

        $result = $this->client($transport)
            ->query('8.8.8.8')
            ->fields(['ip', 'city'])
            ->language('de')
            ->security()
            ->hostname(false)
            ->get();

        $this->assertSame('8.8.8.8', $result->ip);
        $this->assertSame(
            ['access_key' => 'KEY', 'fields' => 'ip,city', 'language' => 'de', 'security' => 1, 'hostname' => 0],
            $transport->calls[0]['query']
        );
    }

    public function testBulkJoinsIpsWithCommas(): void
    {
        $transport = new FakeTransport([['ip' => '8.8.8.8'], ['ip' => '1.1.1.1']]);

        $this->client($transport)->lookupBulk(['8.8.8.8', '1.1.1.1']);

        $this->assertSame('https://api.ipstack.com/8.8.8.8,1.1.1.1', $transport->calls[0]['url']);
    }

    public function testEmptyIpIsRejectedBeforeAnyRequest(): void
    {
        $transport = new FakeTransport(['ip' => 'x']);

        try {
            $this->client($transport)->lookup('  ');
            $this->fail('Expected InvalidIpException');
        } catch (InvalidIpException) {
            $this->assertSame([], $transport->calls);
        }
    }

    public function testBulkRejectsEmptyIpEntry(): void
    {
        $this->expectException(InvalidIpException::class);

        $this->client(new FakeTransport([]))->lookupBulk(['8.8.8.8', '']);
    }

    public function testBulkRejectsNonStringIpEntryBeforeAnyRequest(): void
    {
        $transport = new FakeTransport([]);

        try {
            $this->client($transport)->lookupBulk(['8.8.8.8', 123]);
            $this->fail('Expected InvalidIpException');
        } catch (InvalidIpException) {
            $this->assertSame([], $transport->calls);
        }
    }

    public function testBulkOverLimitThrowsTooManyIps(): void
    {
        $this->expectException(TooManyIpsException::class);

        $this->client(new FakeTransport([]))->lookupBulk(array_fill(0, 51, '8.8.8.8'));
    }

    public function testInvalidKeyMapsToAuthenticationExceptionWithType(): void
    {
        $transport = new FakeTransport([
            'success' => false,
            'error' => ['code' => 101, 'type' => 'invalid_access_key', 'info' => 'bad key'],
        ]);

        try {
            $this->client($transport)->lookup('8.8.8.8');
            $this->fail('Expected AuthenticationException');
        } catch (AuthenticationException $e) {
            $this->assertSame(101, $e->apiCode);
            $this->assertSame('invalid_access_key', $e->apiType);
            $this->assertSame('bad key', $e->getMessage());
        }
    }

    /** @return iterable<string, array{int, string, class-string}> */
    public static function apiErrorProvider(): iterable
    {
        yield 'missing key' => [101, 'missing_access_key', AuthenticationException::class];
        yield 'invalid key' => [101, 'invalid_access_key', AuthenticationException::class];
        yield 'inactive user' => [102, 'inactive_user', AuthenticationException::class];
        yield 'invalid api function' => [103, 'invalid_api_function', ApiErrorException::class];
        yield 'usage limit' => [104, 'usage_limit_reached', RateLimitException::class];
        yield 'plan restricted' => [105, 'function_access_restricted', PlanRestrictedException::class];
        yield 'rate limit' => [106, 'rate_limit_reached', RateLimitException::class];
        yield 'invalid ip' => [106, 'invalid_ip_address', InvalidIpException::class];
        yield 'invalid fields' => [301, 'invalid_fields', InvalidFieldsException::class];
        yield 'too many ips' => [302, 'too_many_ips', TooManyIpsException::class];
        yield 'batch not supported' => [303, 'batch_not_supported_on_plan', BatchNotSupportedException::class];
        yield 'unmapped code' => [999, 'other', ApiErrorException::class];
    }

    /** @param class-string<ApiErrorException> $expected */
    #[DataProvider('apiErrorProvider')]
    public function testApiErrorCodesMapToTypedExceptions(int $code, string $type, string $expected): void
    {
        $transport = new FakeTransport(['success' => false, 'error' => ['code' => $code, 'type' => $type, 'info' => 'msg']]);

        try {
            $this->client($transport)->lookup('8.8.8.8');
            $this->fail('Expected an exception');
        } catch (ApiErrorException $e) {
            $this->assertSame($expected, $e::class);
            $this->assertSame($code, $e->apiCode);
            $this->assertSame($type, $e->apiType);
        }
    }

    public function testFailedResponseWithoutErrorBodyThrows(): void
    {
        $this->expectException(ApiErrorException::class);

        $this->client(new FakeTransport(['success' => false]))->lookup('8.8.8.8');
    }

    public function testOptionsAreImmutable(): void
    {
        $base = Options::create();
        $withFields = $base->fields('ip');

        $this->assertSame([], $base->toQuery());
        $this->assertSame(['fields' => 'ip'], $withFields->toQuery());
    }
}
