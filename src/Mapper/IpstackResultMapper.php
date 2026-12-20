<?php

declare(strict_types=1);

namespace Ipstack\Mapper;

use Ipstack\Model\Attributes\MapFrom;
use Ipstack\Model\{
    Country,
    Region,
    Location,
    Connection,
    Security,
    Routing,
    Continent,
    TimeZone,
    Currency,
    IpstackResult
};
use ReflectionClass;
use ReflectionNamedType;

final class IpstackResultMapper
{
    /** @param array<string,mixed> $data */
    public function map(array $data): IpstackResult
    {
        $locationData = is_array($data['location'] ?? null) ? $data['location'] : [];

        // The flag and calling code are part of the "location" block.
        $locationKeys = array_flip(['country_flag', 'calling_code']);
        $countrySource = array_diff_key($data, $locationKeys) + array_intersect_key($locationData, $locationKeys);

        /** @var Country $country */
        $country = $this->hydrate(Country::class, $countrySource);

        /** @var Region $region */
        $region = $this->hydrate(Region::class, $data);

        $location = null;
        if ($locationData !== []) {
            $languages = [];
            foreach (is_array($locationData['languages'] ?? null) ? $locationData['languages'] : [] as $language) {
                if (!is_array($language)) {
                    continue;
                }

                $languages[] = array_filter([
                    'code' => self::string($language['code'] ?? null),
                    'name' => self::string($language['name'] ?? null),
                    'native' => self::string($language['native'] ?? null),
                ], static fn (?string $v): bool => $v !== null);
            }

            $location = new Location(
                capital: self::string($locationData['capital'] ?? null),
                languages: $languages,
                geonameId: self::int($locationData['geoname_id'] ?? null),
                countryFlagEmoji: self::string($locationData['country_flag_emoji'] ?? null),
                countryFlagEmojiUnicode: self::string($locationData['country_flag_emoji_unicode'] ?? null),
                isEu: self::bool($locationData['is_eu'] ?? null),
            );
        }

        $connection = null;
        if (is_array($data['connection'] ?? null)) {
            $c = $data['connection'];
            $connection = new Connection(
                asn: self::int($c['asn'] ?? null),
                isp: self::string($c['isp'] ?? null),
                sld: self::string($c['sld'] ?? null),
                tld: self::string($c['tld'] ?? null),
                carrier: self::string($c['carrier'] ?? null),
                home: self::bool($c['home'] ?? null),
                organizationType: self::string($c['organization_type'] ?? null),
                isicCode: self::string($c['isic_code'] ?? null),
                naicsCode: self::string($c['naics_code'] ?? null),
            );
        }

        $security = null;
        if (is_array($data['security'] ?? null)) {
            $s = $data['security'];
            $security = new Security(
                isProxy: self::bool($s['is_proxy'] ?? null),
                isTor: self::bool($s['is_tor'] ?? null),
                proxyLastDetected: self::string($s['proxy_last_detected'] ?? null),
                proxyLevel: self::string($s['proxy_level'] ?? null),
                vpnService: self::string($s['vpn_service'] ?? null),
                anonymizerStatus: self::string($s['anonymizer_status'] ?? null),
                hostingFacility: self::bool($s['hosting_facility'] ?? null),
                proxyType: self::string($s['proxy_type'] ?? null),
                isCrawler: self::bool($s['is_crawler'] ?? null),
                crawlerName: self::string($s['crawler_name'] ?? null),
                crawlerType: self::string($s['crawler_type'] ?? null),
                threatLevel: self::string($s['threat_level'] ?? null),
                threatTypes: is_array($s['threat_types'] ?? null)
                    ? array_values(array_filter($s['threat_types'], is_string(...)))
                    : [],
            );
        }

        $timeZone = null;
        if (is_array($data['time_zone'] ?? null)) {
            $t = $data['time_zone'];
            $timeZone = new TimeZone(
                id: self::string($t['id'] ?? null),
                currentTime: self::string($t['current_time'] ?? null),
                gmtOffset: self::int($t['gmt_offset'] ?? null),
                code: self::string($t['code'] ?? null),
                isDaylightSaving: self::bool($t['is_daylight_saving'] ?? null),
            );
        }

        $currency = null;
        if (is_array($data['currency'] ?? null)) {
            $cu = $data['currency'];
            $currency = new Currency(
                code: self::string($cu['code'] ?? null),
                name: self::string($cu['name'] ?? null),
                plural: self::string($cu['plural'] ?? null),
                symbol: self::string($cu['symbol'] ?? null),
                symbolNative: self::string($cu['symbol_native'] ?? null),
            );
        }

        /** @var Continent $continent */
        $continent = $this->hydrate(Continent::class, $data);

        // Routing fields are top-level in the response.
        $routing = new Routing(
            msa: self::string($data['msa'] ?? null),
            dma: self::string($data['dma'] ?? null),
            radius: self::float($data['radius'] ?? null),
            ipRoutingType: self::string($data['ip_routing_type'] ?? null),
            connectionType: self::string($data['connection_type'] ?? null),
        );

        return new IpstackResult(
            ip: self::string($data['ip'] ?? null) ?? '',
            type: self::string($data['type'] ?? null),
            city: self::string($data['city'] ?? null),
            zip: self::string($data['zip'] ?? null),
            latitude: self::float($data['latitude'] ?? null),
            longitude: self::float($data['longitude'] ?? null),

            country: $country,
            region: $region,
            location: $location,
            connection: $connection,
            security: $security,
            routing: $routing,
            hostname: self::string($data['hostname'] ?? null),
            continent: $continent,
            timeZone: $timeZone,
            currency: $currency,

            raw: $data
        );
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @param array<string,mixed> $data
     * @return T
     */
    private function hydrate(string $class, array $data): object
    {
        $rc = new ReflectionClass($class);
        $args = [];

        foreach ($rc->getConstructor()?->getParameters() ?? [] as $p) {
            $name = $p->getName();
            $prop = $rc->hasProperty($name) ? $rc->getProperty($name) : null;

            $key = $name;
            if ($prop instanceof \ReflectionProperty) {
                $attrs = $prop->getAttributes(MapFrom::class);
                if ($attrs !== []) {
                    $key = $attrs[0]->newInstance()->key;
                }
            }

            $type = $p->getType();
            $args[$name] = $type instanceof ReflectionNamedType
                ? match ($type->getName()) {
                    'string' => self::string($data[$key] ?? null),
                    'int' => self::int($data[$key] ?? null),
                    'float' => self::float($data[$key] ?? null),
                    'bool' => self::bool($data[$key] ?? null),
                    default => $p->getDefaultValue(),
                }
                : $p->getDefaultValue();
        }

        return $rc->newInstanceArgs($args);
    }

    private static function string(mixed $value): ?string
    {
        return is_scalar($value) && !is_bool($value) ? (string) $value : null;
    }

    private static function int(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^-?\d+$/', trim($value)) === 1) {
            return (int) $value;
        }

        return null;
    }

    private static function float(mixed $value): ?float
    {
        return is_int($value) || is_float($value) || (is_string($value) && is_numeric($value))
            ? (float) $value
            : null;
    }

    private static function bool(mixed $value): ?bool
    {
        return is_bool($value) || is_int($value) || is_string($value)
            ? filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE)
            : null;
    }
}
