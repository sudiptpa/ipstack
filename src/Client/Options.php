<?php

declare(strict_types=1);

namespace Ipstack\Client;

final class Options
{
    /** @param array<string,string|int> $query */
    private function __construct(private readonly array $query = []) {}

    public static function create(): self
    {
        return new self();
    }

    /** @param list<string>|string $fields */
    public function fields(array|string $fields): self
    {
        return $this->with('fields', is_array($fields) ? implode(',', $fields) : $fields);
    }

    public function language(string $lang): self
    {
        return $this->with('language', $lang);
    }

    public function security(bool $enabled = true): self
    {
        return $this->with('security', $enabled ? 1 : 0);
    }

    public function hostname(bool $enabled = true): self
    {
        return $this->with('hostname', $enabled ? 1 : 0);
    }

    /** @return array<string,string|int> */
    public function toQuery(): array
    {
        return $this->query;
    }

    private function with(string $key, string|int $value): self
    {
        if ($value === '') {
            return $this;
        }

        return new self([...$this->query, $key => $value]);
    }
}
