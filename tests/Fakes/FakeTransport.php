<?php

declare(strict_types=1);

namespace Ipstack\Tests\Fakes;

use Ipstack\Transport\TransportInterface;

final class FakeTransport implements TransportInterface
{
    /** @var list<array{url:string,query:array<string,string|int>}> */
    public array $calls = [];

    /** @param array<mixed> $next */
    public function __construct(private readonly array $next) {}

    /**
     * @param array<string,string|int> $query
     * @return array<mixed>
     */
    public function get(string $url, #[\SensitiveParameter] array $query): array
    {
        $this->calls[] = ['url' => $url, 'query' => $query];

        return $this->next;
    }
}
