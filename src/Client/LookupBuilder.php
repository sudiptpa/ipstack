<?php

declare(strict_types=1);

namespace Ipstack\Client;

use Ipstack\Model\IpstackResult;

final class LookupBuilder
{
    public function __construct(
        private readonly IpstackClient $client,
        private readonly string $ip,
        private readonly Options $options,
    ) {}

    /** @param list<string>|string $fields */
    public function fields(array|string $fields): self
    {
        return $this->withOptions($this->options->fields($fields));
    }

    public function language(string $language): self
    {
        return $this->withOptions($this->options->language($language));
    }

    public function security(bool $enabled = true): self
    {
        return $this->withOptions($this->options->security($enabled));
    }

    public function hostname(bool $enabled = true): self
    {
        return $this->withOptions($this->options->hostname($enabled));
    }

    public function get(): IpstackResult
    {
        return $this->client->lookup($this->ip, $this->options);
    }

    private function withOptions(Options $options): self
    {
        return new self($this->client, $this->ip, $options);
    }
}
