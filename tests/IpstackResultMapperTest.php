<?php

declare(strict_types=1);

namespace Ipstack\Tests;

use Ipstack\Mapper\IpstackResultMapper;
use PHPUnit\Framework\TestCase;

final class IpstackResultMapperTest extends TestCase
{
    public function testNumericValuesWhereStringsAreExpectedDoNotThrow(): void
    {
        $result = (new IpstackResultMapper())->map([
            'ip' => '8.8.8.8',
            'zip' => 94035,
            'msa' => 31100,
            'country_code' => 'US',
            'location' => ['capital' => 'Washington D.C.'],
        ]);

        $this->assertSame('94035', $result->zip);
        $this->assertSame('31100', $result->routing?->msa);
        $this->assertSame('US', $result->country->code);
    }

    public function testConnectionValuesAreCoercedSafely(): void
    {
        $result = (new IpstackResultMapper())->map([
            'ip' => '8.8.8.8',
            'connection' => ['asn' => 'AS15169', 'home' => 'false'],
            'security' => ['is_proxy' => 0, 'is_vpn' => true, 'is_tor' => 'maybe'],
        ]);

        $this->assertSame(15169, $result->connection?->asn);
        $this->assertFalse($result->connection->home);
        $this->assertFalse($result->security?->isProxy);
        $this->assertTrue($result->security->isVpn);
        $this->assertNull($result->security->isTor);
    }

    public function testSignedStringNumbersAreKept(): void
    {
        $result = (new IpstackResultMapper())->map([
            'ip' => '8.8.8.8',
            'time_zone' => ['id' => 'America/New_York', 'gmt_offset' => '-18000'],
        ]);

        $this->assertSame(-18000, $result->timeZone?->gmtOffset);
    }

    public function testNonNumericAsnBecomesNull(): void
    {
        $result = (new IpstackResultMapper())->map([
            'ip' => '8.8.8.8',
            'connection' => ['asn' => 'unknown'],
        ]);

        $this->assertNull($result->connection?->asn);
    }

    public function testFlagAndCallingCodeAreReadFromLocationBlock(): void
    {
        $result = (new IpstackResultMapper())->map([
            'ip' => '8.8.8.8',
            'location' => ['country_flag' => 'https://example.test/us.svg', 'calling_code' => '1'],
        ]);

        $this->assertSame('https://example.test/us.svg', $result->country->flag);
        $this->assertSame('1', $result->country->callingCode);
    }

    public function testRoutingTypeAcceptsBothSpellings(): void
    {
        $mapper = new IpstackResultMapper();

        $this->assertSame('fixed', $mapper->map(['ip' => '1', 'ip_routing_type' => 'fixed'])->routing?->ipRoutingTyp);
        $this->assertSame('fixed', $mapper->map(['ip' => '1', 'ip_routing_typ' => 'fixed'])->routing?->ipRoutingTyp);
    }

    public function testMissingIpMapsToEmptyString(): void
    {
        $this->assertSame('', (new IpstackResultMapper())->map(['city' => 'X'])->ip);
    }

    public function testMapsFullDocumentedResponse(): void
    {
        $result = (new IpstackResultMapper())->map([
            'ip' => '134.201.250.155',
            'hostname' => '134.201.250.155',
            'type' => 'ipv4',
            'continent_code' => 'NA',
            'continent_name' => 'North America',
            'country_code' => 'US',
            'country_name' => 'United States',
            'region_code' => 'CA',
            'region_name' => 'California',
            'city' => 'Los Angeles',
            'zip' => '90013',
            'latitude' => 34.0655,
            'longitude' => -118.2405,
            'msa' => '31100',
            'dma' => '803',
            'radius' => null,
            'ip_routing_type' => null,
            'connection_type' => null,
            'location' => [
                'geoname_id' => 5368361,
                'capital' => 'Washington D.C.',
                'languages' => [['code' => 'en', 'name' => 'English', 'native' => 'English']],
                'country_flag' => 'https://assets.ipstack.com/images/assets/flags_svg/us.svg',
                'country_flag_emoji' => 'US',
                'country_flag_emoji_unicode' => 'U+1F1FA U+1F1F8',
                'calling_code' => '1',
                'is_eu' => false,
            ],
            'time_zone' => [
                'id' => 'America/Los_Angeles',
                'current_time' => '2024-06-14T01:45:35-07:00',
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
            'connection' => ['asn' => 25876, 'isp' => 'Los Angeles Department of Water & Power', 'home' => null],
            'security' => [
                'is_proxy' => false,
                'proxy_type' => null,
                'is_crawler' => false,
                'crawler_name' => null,
                'crawler_type' => null,
                'is_tor' => true,
                'threat_level' => 'high',
                'threat_types' => ['tor'],
                'hosting_facility' => false,
            ],
        ]);

        $this->assertSame('134.201.250.155', $result->hostname);
        $this->assertSame('NA', $result->continent->code);
        $this->assertSame('North America', $result->continent->name);
        $this->assertSame('1', $result->country->callingCode);
        $this->assertSame('https://assets.ipstack.com/images/assets/flags_svg/us.svg', $result->country->flag);
        $this->assertSame(5368361, $result->location?->geonameId);
        $this->assertFalse($result->location->isEu);
        $this->assertSame('en', $result->location->languages[0]['code'] ?? null);
        $this->assertSame('America/Los_Angeles', $result->timeZone?->id);
        $this->assertSame(-25200, $result->timeZone->gmtOffset);
        $this->assertTrue($result->timeZone->isDaylightSaving);
        $this->assertSame('USD', $result->currency?->code);
        $this->assertSame('high', $result->security?->threatLevel);
        $this->assertSame(['tor'], $result->security->threatTypes);
        $this->assertFalse($result->security->hostingFacility);
        $this->assertTrue($result->security->isTor);
        $this->assertSame('31100', $result->routing?->msa);
        $this->assertNull($result->routing->ipRoutingTyp);
    }
}
