<?php

declare(strict_types=1);

namespace Ipstack\Tests;

use Ipstack\Mapper\IpstackResultMapper;
use PHPUnit\Framework\TestCase;

/**
 * Maps a response that carries every field of the published ipstack
 * response schema, so a renamed or dropped field shows up here.
 */
final class IpstackSpecContractTest extends TestCase
{
    /** @return array<string,mixed> */
    private static function fullPayload(): array
    {
        return [
            'ip' => '134.201.250.155',
            'hostname' => 'host.example.com',
            'type' => 'ipv4',
            'continent_code' => 'NA',
            'continent_name' => 'North America',
            'country_code' => 'US',
            'country_name' => 'United States',
            'region_code' => 'CA',
            'region_name' => 'California',
            'city' => 'Los Angeles',
            'zip' => '90013',
            'latitude' => 34.0453,
            'longitude' => -118.2413,
            'msa' => '31100',
            'dma' => '803',
            'radius' => '0',
            'ip_routing_type' => 'fixed',
            'connection_type' => 'tx',
            'location' => [
                'geoname_id' => 5368361,
                'capital' => 'Washington D.C.',
                'languages' => [['code' => 'en', 'name' => 'English', 'native' => 'English']],
                'country_flag' => 'https://assets.ipstack.com/flags/us.svg',
                'country_flag_emoji' => "\u{1F1FA}\u{1F1F8}",
                'country_flag_emoji_unicode' => 'U+1F1FA U+1F1F8',
                'calling_code' => '1',
                'is_eu' => false,
            ],
            'time_zone' => [
                'id' => 'America/Los_Angeles',
                'current_time' => '2018-03-29T07:35:08-07:00',
                'gmt_offset' => -25200,
                'code' => 'PDT',
                'is_daylight_saving' => true,
            ],
            'currency' => [
                'code' => 'USD',
                'name' => 'US Dollar',
                'plural' => 'US dollars',
                'symbol' => '$',
                'symbol_native' => '$',
            ],
            'connection' => [
                'asn' => 25876,
                'isp' => 'Los Angeles Department of Water & Power',
                'sld' => 'example',
                'tld' => 'com',
                'carrier' => 'Carrier',
                'home' => false,
                'organization_type' => 'Utility',
                'isic_code' => 'D3510',
                'naics_code' => '221122',
            ],
            'security' => [
                'is_proxy' => false,
                'proxy_type' => 'vpn',
                'is_crawler' => false,
                'crawler_name' => 'Googlebot',
                'crawler_type' => 'search',
                'is_tor' => false,
                'threat_level' => 'low',
                'threat_types' => ['spam'],
                'proxy_last_detected' => '2024-01-01',
                'proxy_level' => 'elite',
                'vpn_service' => 'Example VPN',
                'anonymizer_status' => 'active',
                'hosting_facility' => true,
            ],
        ];
    }

    public function testEveryDocumentedFieldIsMapped(): void
    {
        $r = (new IpstackResultMapper())->map(self::fullPayload());

        $this->assertSame('134.201.250.155', $r->ip);
        $this->assertSame('host.example.com', $r->hostname);
        $this->assertSame('ipv4', $r->type);
        $this->assertSame('NA', $r->continent->code);
        $this->assertSame('North America', $r->continent->name);
        $this->assertSame('US', $r->country->code);
        $this->assertSame('United States', $r->country->name);
        $this->assertSame('CA', $r->region->code);
        $this->assertSame('California', $r->region->name);
        $this->assertSame('Los Angeles', $r->city);
        $this->assertSame('90013', $r->zip);
        $this->assertSame(34.0453, $r->latitude);
        $this->assertSame(-118.2413, $r->longitude);

        $this->assertSame('31100', $r->routing?->msa);
        $this->assertSame('803', $r->routing->dma);
        $this->assertSame(0.0, $r->routing->radius);
        $this->assertSame('fixed', $r->routing->ipRoutingType);
        $this->assertSame('tx', $r->routing->connectionType);

        $this->assertSame(5368361, $r->location?->geonameId);
        $this->assertSame('Washington D.C.', $r->location->capital);
        $this->assertCount(1, $r->location->languages);
        $this->assertSame('https://assets.ipstack.com/flags/us.svg', $r->country->flag);
        $this->assertSame('1', $r->country->callingCode);
        $this->assertSame('U+1F1FA U+1F1F8', $r->location->countryFlagEmojiUnicode);
        $this->assertFalse($r->location->isEu);

        $this->assertSame('America/Los_Angeles', $r->timeZone?->id);
        $this->assertSame(-25200, $r->timeZone->gmtOffset);
        $this->assertSame('PDT', $r->timeZone->code);
        $this->assertTrue($r->timeZone->isDaylightSaving);

        $this->assertSame('USD', $r->currency?->code);
        $this->assertSame('US Dollar', $r->currency->name);
        $this->assertSame('US dollars', $r->currency->plural);
        $this->assertSame('$', $r->currency->symbol);
        $this->assertSame('$', $r->currency->symbolNative);

        $this->assertSame(25876, $r->connection?->asn);
        $this->assertSame('Los Angeles Department of Water & Power', $r->connection->isp);
        $this->assertSame('example', $r->connection->sld);
        $this->assertSame('com', $r->connection->tld);
        $this->assertSame('Carrier', $r->connection->carrier);
        $this->assertFalse($r->connection->home);
        $this->assertSame('Utility', $r->connection->organizationType);
        $this->assertSame('D3510', $r->connection->isicCode);
        $this->assertSame('221122', $r->connection->naicsCode);

        $this->assertFalse($r->security?->isProxy);
        $this->assertSame('vpn', $r->security->proxyType);
        $this->assertFalse($r->security->isCrawler);
        $this->assertSame('Googlebot', $r->security->crawlerName);
        $this->assertSame('search', $r->security->crawlerType);
        $this->assertFalse($r->security->isTor);
        $this->assertSame('low', $r->security->threatLevel);
        $this->assertSame(['spam'], $r->security->threatTypes);
        $this->assertSame('2024-01-01', $r->security->proxyLastDetected);
        $this->assertSame('elite', $r->security->proxyLevel);
        $this->assertSame('Example VPN', $r->security->vpnService);
        $this->assertSame('active', $r->security->anonymizerStatus);
        $this->assertTrue($r->security->hostingFacility);
    }

    public function testEveryFieldSurvivesTheRawPayload(): void
    {
        $payload = self::fullPayload();

        $this->assertSame($payload, (new IpstackResultMapper())->map($payload)->raw());
    }
}
