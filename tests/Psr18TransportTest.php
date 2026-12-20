<?php

declare(strict_types=1);

namespace Ipstack\Tests;

use Ipstack\Exception\InvalidResponseException;
use Ipstack\Exception\TransportException;
use Ipstack\Transport\Psr18Transport;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

final class Psr18TransportTest extends TestCase
{
    public function testGetBuildsRequestWithQueryAndReturnsDecodedArray(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $requests = $this->createMock(RequestFactoryInterface::class);
        $http = $this->createMock(ClientInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $stream = $this->createMock(StreamInterface::class);

        $requests->expects($this->once())
            ->method('createRequest')
            ->with(
                'GET',
                'https://api.ipstack.com/8.8.8.8?access_key=KEY&language=en'
            )
            ->willReturn($request);

        $http->expects($this->once())
            ->method('sendRequest')
            ->with($request)
            ->willReturn($response);

        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);
        $stream->method('__toString')->willReturn('{"ip":"8.8.8.8"}');

        $transport = new Psr18Transport($http, $requests);
        $data = $transport->get('https://api.ipstack.com/8.8.8.8', [
            'access_key' => 'KEY',
            'language' => 'en',
        ]);

        $this->assertSame('8.8.8.8', $data['ip']);
    }

    public function testGetThrowsTransportExceptionOnNonSuccessfulStatus(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $requests = $this->createMock(RequestFactoryInterface::class);
        $http = $this->createMock(ClientInterface::class);
        $response = $this->createMock(ResponseInterface::class);

        $requests->method('createRequest')->willReturn($request);
        $http->method('sendRequest')->willReturn($response);
        $response->method('getStatusCode')->willReturn(403);

        $transport = new Psr18Transport($http, $requests);

        try {
            $transport->get('https://api.ipstack.com/8.8.8.8', ['access_key' => 'KEY']);
            $this->fail('Expected TransportException');
        } catch (TransportException $e) {
            $this->assertSame('Unexpected HTTP status: 403', $e->getMessage());
            $this->assertSame(403, $e->statusCode);
        }
    }

    /** @return iterable<string, array{int}> */
    public static function failureStatusProvider(): iterable
    {
        foreach ([401, 403, 404, 422, 429, 500, 502, 503] as $status) {
            yield "http {$status}" => [$status];
        }
    }

    #[DataProvider('failureStatusProvider')]
    public function testStatusWithoutErrorBodyKeepsTheStatusCode(int $status): void
    {
        $transport = $this->transportReturning($status, '');

        try {
            $transport->get('https://api.ipstack.com/8.8.8.8', ['access_key' => 'KEY']);
            $this->fail('Expected TransportException');
        } catch (TransportException $e) {
            $this->assertSame($status, $e->statusCode);
            $this->assertStringNotContainsString('KEY', $e->getMessage());
        }
    }

    #[DataProvider('failureStatusProvider')]
    public function testStatusWithApiErrorBodyReturnsTheBody(int $status): void
    {
        $body = '{"success":false,"error":{"code":106,"type":"rate_limit_reached","info":"x"}}';

        $data = $this->transportReturning($status, $body)
            ->get('https://api.ipstack.com/8.8.8.8', ['access_key' => 'KEY']);

        $this->assertIsArray($data['error']);
        $this->assertSame(106, $data['error']['code']);
    }

    private function transportReturning(int $status, string $body): Psr18Transport
    {
        $requests = $this->createMock(RequestFactoryInterface::class);
        $http = $this->createMock(ClientInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $stream = $this->createMock(StreamInterface::class);

        $requests->method('createRequest')->willReturn($this->createMock(RequestInterface::class));
        $http->method('sendRequest')->willReturn($response);
        $response->method('getStatusCode')->willReturn($status);
        $response->method('getBody')->willReturn($stream);
        $stream->method('__toString')->willReturn($body);

        return new Psr18Transport($http, $requests);
    }

    public function testGetThrowsInvalidResponseExceptionWhenJsonIsInvalid(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $requests = $this->createMock(RequestFactoryInterface::class);
        $http = $this->createMock(ClientInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $stream = $this->createMock(StreamInterface::class);

        $requests->method('createRequest')->willReturn($request);
        $http->method('sendRequest')->willReturn($response);
        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($stream);
        $stream->method('__toString')->willReturn('not-json');

        $transport = new Psr18Transport($http, $requests);

        $this->expectException(InvalidResponseException::class);
        $this->expectExceptionMessage('Invalid JSON response');

        $transport->get('https://api.ipstack.com/8.8.8.8', ['access_key' => 'KEY']);
    }

    public function testGetWrapsUnderlyingClientThrowable(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $requests = $this->createMock(RequestFactoryInterface::class);
        $http = $this->createMock(ClientInterface::class);

        $requests->method('createRequest')->willReturn($request);
        $http->method('sendRequest')->willThrowException(new \RuntimeException('network down'));

        $transport = new Psr18Transport($http, $requests);

        $this->expectException(TransportException::class);
        $this->expectExceptionMessage('HTTP request failed: network down');

        $transport->get('https://api.ipstack.com/8.8.8.8', ['access_key' => 'KEY']);
    }

    public function testStackTraceDoesNotHoldTheAccessKey(): void
    {
        ini_set('zend.exception_ignore_args', '0');

        $request = $this->createMock(RequestInterface::class);
        $requests = $this->createMock(RequestFactoryInterface::class);
        $http = $this->createMock(ClientInterface::class);

        $requests->method('createRequest')->willReturn($request);
        $http->method('sendRequest')->willThrowException(new \RuntimeException('network down'));

        $transport = new Psr18Transport($http, $requests);

        try {
            $transport->get('https://api.ipstack.com/8.8.8.8', ['access_key' => 'SECRET-KEY-123']);
            $this->fail('Expected TransportException');
        } catch (TransportException $e) {
            $frames = array_filter($e->getTrace(), static fn (array $f): bool => $f['function'] === 'get');
            $this->assertNotEmpty($frames);
            $this->assertStringNotContainsString('SECRET-KEY-123', print_r($frames, true));
        }
    }

    public function testGetRedactsAccessKeyFromClientErrorMessage(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $requests = $this->createMock(RequestFactoryInterface::class);
        $http = $this->createMock(ClientInterface::class);

        $requests->method('createRequest')->willReturn($request);
        $http->method('sendRequest')->willThrowException(
            new \RuntimeException('Could not connect to "https://api.ipstack.com/8.8.8.8?access_key=SECRET123&fields=ip"')
        );

        $transport = new Psr18Transport($http, $requests);

        try {
            $transport->get('https://api.ipstack.com/8.8.8.8', ['access_key' => 'SECRET123']);
            $this->fail('Expected TransportException');
        } catch (TransportException $e) {
            $this->assertStringNotContainsString('SECRET123', $e->getMessage());
            $this->assertStringContainsString('access_key=***&fields=ip', $e->getMessage());
            $this->assertNull($e->getPrevious());
        }
    }

    public function testGetReturnsErrorBodyOnClientErrorStatus(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $requests = $this->createMock(RequestFactoryInterface::class);
        $http = $this->createMock(ClientInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $stream = $this->createMock(StreamInterface::class);

        $requests->method('createRequest')->willReturn($request);
        $http->method('sendRequest')->willReturn($response);
        $response->method('getStatusCode')->willReturn(401);
        $response->method('getBody')->willReturn($stream);
        $stream->method('__toString')->willReturn('{"success":false,"error":{"code":101,"type":"invalid_access_key","info":"bad"}}');

        $transport = new Psr18Transport($http, $requests);
        $data = $transport->get('https://api.ipstack.com/8.8.8.8', ['access_key' => 'KEY']);

        $this->assertIsArray($data['error']);
        $this->assertSame(101, $data['error']['code']);
    }
}
