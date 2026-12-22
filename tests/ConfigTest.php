<?php

declare(strict_types=1);

namespace Ipstack\Tests;

use Ipstack\Client\Config;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function testDebugOutputMasksTheAccessKey(): void
    {
        $config = new Config('SECRET-KEY-123');

        ob_start();
        var_dump($config);
        $dump = (string) ob_get_clean();

        $this->assertStringNotContainsString('SECRET-KEY-123', $dump);
        $this->assertStringNotContainsString('SECRET-KEY-123', print_r($config, true));
    }

    public function testConfigCannotBeSerialized(): void
    {
        $this->expectException(\LogicException::class);

        serialize(new Config('SECRET-KEY-123'));
    }
}
