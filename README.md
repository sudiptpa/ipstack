# ipstack PHP Client

[![CI](https://github.com/sudiptpa/ipstack/actions/workflows/ci.yml/badge.svg)](https://github.com/sudiptpa/ipstack/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/sudiptpa/ipstack)](https://packagist.org/packages/sudiptpa/ipstack)
[![Downloads](https://img.shields.io/packagist/dt/sudiptpa/ipstack)](https://packagist.org/packages/sudiptpa/ipstack)
[![License](https://img.shields.io/packagist/l/sudiptpa/ipstack)](https://packagist.org/packages/sudiptpa/ipstack)
[![PHP Version](https://img.shields.io/packagist/php-v/sudiptpa/ipstack)](https://packagist.org/packages/sudiptpa/ipstack)

---

[![Sponsor](https://img.shields.io/badge/Sponsor-GitHub%20Sponsors-ea4aaa?logo=githubsponsors&logoColor=white)](https://github.com/sponsors/sudiptpa)

If this package has been useful to you, GitHub Sponsors is a simple way to support ongoing maintenance, improvements, and future releases.

A modern, PSR-based PHP client for the [ipstack](https://ipstack.com) API.

## Highlights

- PSR-18 transport architecture
- Factory-based client construction
- Typed result models (`IpstackResult`, `Country`, `Region`, etc.)
- Bulk lookup support (up to 50 IPs per request)
- Domain exceptions mapped from ipstack API error codes

## Requirements

- PHP `8.3` to `8.6`
- `ext-json`
- `psr/http-client`
- `psr/http-factory`
- `psr/http-message`
- A concrete PSR-18 client + PSR-17 factory implementation (for example `symfony/http-client` + `nyholm/psr7`)

## Installation

```bash
composer require sudiptpa/ipstack
```

Optional (for the PSR-18 quick-start adapter stack shown below):

```bash
composer require symfony/http-client nyholm/psr7
```

## Architecture

Core layers:

- `Ipstack::factory()` configures and builds the client
- `IpstackClient` runs lookup operations
- `TransportInterface` abstracts HTTP transport (`Psr18Transport` included)
- `IpstackResultMapper` maps API payloads to typed models

Main entry points:

- `Ipstack\Ipstack`
- `Ipstack\Factory\IpstackFactory`
- `Ipstack\Client\IpstackClient`
- `Ipstack\Client\Options`

## Quick Start (PSR-18)

```php
<?php

declare(strict_types=1);

use Ipstack\Ipstack;
use Nyholm\Psr7\Factory\Psr17Factory;
use Symfony\Component\HttpClient\Psr18Client;

$client = Ipstack::factory()
    ->withAccessKey('YOUR_ACCESS_KEY')
    ->withPsr18(new Psr18Client(), new Psr17Factory())
    ->build();

$result = $client->lookup('8.8.8.8');

echo $result->formatted();
```

## Full Usage Examples

### 1) Reusable bootstrap

```php
use Ipstack\Client\IpstackClient;
use Ipstack\Ipstack;
use Nyholm\Psr7\Factory\Psr17Factory;
use Symfony\Component\HttpClient\Psr18Client;

function ipstackClient(string $accessKey): IpstackClient
{
    return Ipstack::factory()
        ->withAccessKey($accessKey)
        ->withPsr18(new Psr18Client(), new Psr17Factory())
        ->build();
}
```

### 2) Override base URL (advanced)

```php
$client = Ipstack::factory()
    ->withAccessKey('YOUR_ACCESS_KEY')
    ->withBaseUrl('https://api.ipstack.com')
    ->withPsr18(new Psr18Client(), new Psr17Factory())
    ->build();
```

### 3) Single IP lookup + options

```php
use Ipstack\Client\Options;

$options = Options::create()
    ->fields(['ip', 'country_name', 'region_name', 'city', 'zip'])
    ->language('en')
    ->security(true)
    ->hostname(true);

$result = $client->lookup('8.8.8.8', $options);

echo $result->ip . PHP_EOL;
echo $result->formatted() . PHP_EOL;
echo ($result->country->name ?? 'unknown') . PHP_EOL;
```

For a single lookup, the same options can be written as an immutable fluent query:

```php
$result = $client->query('8.8.8.8')
    ->fields(['ip', 'country_name'])
    ->language('de')
    ->get();
```

The target can be an IPv4 address, an IPv6 address or a hostname such as `example.com`. The client only rejects an empty value and leaves other checks to the API, which answers an invalid address with `InvalidIpException`.

### 4) Requester IP (`/check`)

```php
$result = $client->lookupRequester();

echo $result->ip . PHP_EOL;
```

### 5) Bulk lookup

```php
$results = $client->lookupBulk(['8.8.8.8', '1.1.1.1']);

echo 'count=' . count($results) . PHP_EOL;

foreach ($results as $row) {
    echo $row->ip . ' => ' . $row->formatted() . PHP_EOL;
}
```

Notes:

- Empty list returns an empty `Ipstack\Model\IpstackCollection`
- More than 50 IPs throws `Ipstack\Exception\TooManyIpsException`
- Bulk lookup needs a paid plan. On the free plan it throws `BatchNotSupportedException` (error 303)
- If the API returns an error row, the client throws for that row. The official API docs do not define mixed success/error batch responses.

### 6) Access raw payload and JSON output

```php
$result = $client->lookup('8.8.8.8');

$raw = $result->raw();
$json = json_encode($result, JSON_PRETTY_PRINT);

echo $json . PHP_EOL;
```

### 7) Custom transport (local smoke test)

```php
use Ipstack\Ipstack;
use Ipstack\Transport\TransportInterface;

final class DemoTransport implements TransportInterface
{
    public function get(string $url, array $query): array
    {
        return [
            'ip' => '8.8.8.8',
            'country_name' => 'United States',
            'country_code' => 'US',
            'region_name' => 'California',
            'region_code' => 'CA',
            'city' => 'Mountain View',
            'zip' => '94035',
        ];
    }
}

$client = Ipstack::factory()
    ->withAccessKey('DUMMY_KEY')
    ->withTransport(new DemoTransport())
    ->build();

echo $client->lookup('8.8.8.8')->formatted();
```

### 8) Typed exception handling

```php
use Ipstack\Exception\ApiErrorException;
use Ipstack\Exception\AuthenticationException;
use Ipstack\Exception\BatchNotSupportedException;
use Ipstack\Exception\InvalidFieldsException;
use Ipstack\Exception\InvalidIpException;
use Ipstack\Exception\InvalidResponseException;
use Ipstack\Exception\IpstackException;
use Ipstack\Exception\PlanRestrictedException;
use Ipstack\Exception\RateLimitException;
use Ipstack\Exception\TooManyIpsException;
use Ipstack\Exception\TransportException;

try {
    $result = $client->lookup('8.8.8.8');
} catch (AuthenticationException $e) {
    // 101 invalid key, 102 inactive account
} catch (RateLimitException $e) {
    // 104 monthly quota, or 106 rate_limit_reached (too many calls per second)
} catch (PlanRestrictedException $e) {
    // 105 feature not included in your plan
} catch (InvalidIpException $e) {
    // empty IP, or 106 invalid_ip_address
} catch (InvalidFieldsException $e) {
    // 301
} catch (TooManyIpsException $e) {
    // 302
} catch (BatchNotSupportedException $e) {
    // 303
} catch (TransportException | InvalidResponseException $e) {
    // network/HTTP/JSON transport failure
} catch (ApiErrorException $e) {
    // other API-side errors
} catch (IpstackException $e) {
    // any other library-level exception
}
```

## Models

`lookup*()` returns `Ipstack\Model\IpstackResult` with nested typed objects:

- `country` (`Country`)
- `region` (`Region`)
- `location` (`Location|null`)
- `connection` (`Connection|null`)
- `security` (`Security|null`)
- `routing` (`Routing|null`)

Helpers:

- `$result->formatted()` returns a readable location string
- `$result->raw()` returns original decoded payload
- `json_encode($result)` serializes raw payload (`JsonSerializable`)

## Error Model

All package exceptions extend `Ipstack\Exception\IpstackException`.

Transport/response exceptions:

- `TransportException`
- `InvalidResponseException`

API exceptions (all extend `ApiErrorException`, which exposes `$e->apiCode` and `$e->apiType`):

| Code | Type | Exception |
| --- | --- | --- |
| 101 | `missing_access_key`, `invalid_access_key` | `AuthenticationException` |
| 102 | `inactive_user` | `AuthenticationException` |
| 103 | `invalid_api_function` | `ApiErrorException` |
| 104 | `usage_limit_reached` | `RateLimitException` |
| 105 | `function_access_restricted`, `https_access_restricted` | `PlanRestrictedException` |
| 106 | `rate_limit_reached` | `RateLimitException` |
| 106 | `invalid_ip_address` | `InvalidIpException` |
| 301 | `invalid_fields` | `InvalidFieldsException` |
| 302 | `too_many_ips` | `TooManyIpsException` |
| 303 | `batch_not_supported_on_plan` | `BatchNotSupportedException` |
| other | any | `ApiErrorException` |

An empty IP also throws `InvalidIpException`, before any request is sent.

## Real API Smoke Test

Use an environment variable and run this one-liner:

```bash
IPSTACK_ACCESS_KEY=your_key php -r 'require "vendor/autoload.php"; $c=Ipstack\Ipstack::factory()->withAccessKey(getenv("IPSTACK_ACCESS_KEY"))->withPsr18(new Symfony\Component\HttpClient\Psr18Client(), new Nyholm\Psr7\Factory\Psr17Factory())->build(); echo $c->lookup("8.8.8.8")->formatted(), PHP_EOL;'
```

## Troubleshooting

- `InvalidArgumentException: Access key is required.`
  - Call `->withAccessKey('...')` before `->build()`.
- `InvalidArgumentException: No transport configured...`
  - Configure either `->withPsr18(...)` or `->withTransport(...)`.
- `TransportException: Unexpected HTTP status ...`
  - Check network access, endpoint, and ipstack key validity.
- `InvalidResponseException: Invalid JSON response`
  - Usually an upstream/proxy response issue; inspect raw HTTP response.
- `RateLimitException`
  - Code `104`: monthly quota reached. Code `106` (`rate_limit_reached`): too many calls in a short time. The free plan allows very few calls per second, so space calls out.
- `AuthenticationException` (`101`) with a key that looks right
  - The API did not accept the key. Check that it is the key of an active ipstack subscription.
- `PlanRestrictedException` (`105`)
  - The option you used (for example `security`) is not part of your plan.

## API Plan Notes

Some ipstack fields/features may depend on plan tier (for example `security`, bulk lookup, and parts of connection data). If a field is unavailable on your plan, ipstack may omit it or return an API error.

## Plans and Limits

Checked against the live API on the free plan:

| Feature | Free plan |
| --- | --- |
| `lookup()` over https | Works |
| `lookupRequester()` (`/check`) | Works |
| IPv6 | Works |
| `fields()`, `language()`, `hostname()` | Work |
| `security()` | Error 105, needs a paid plan |
| `lookupBulk()` | Error 303, needs a paid plan |

Other plan limits (for example the `time_zone` and `currency` modules) follow the [ipstack plan table](https://ipstack.com/product). A module your plan does not include returns an API error or is left out of the response. Error 105 also comes with the type `https_access_restricted` when a plan does not allow HTTPS (listed in the ipstack OpenAPI spec, not seen on the free plan). If you see it on a plain lookup, check the plan before changing the base URL.

The free plan allows only a few calls per second. A short burst can return error `106`.

## Scope

- The package parses JSON responses only. It does not expose the API's `output=xml` or `callback` (JSONP) parameters.
- The API documents these `language()` values: `en`, `de`, `es`, `fr`, `ja`, `pt-br`, `ru`, `zh`. The SDK forwards the value without validation; the API decides whether it is accepted.
- The access key goes in the query string, which is how ipstack works. The key is removed from exception messages. See `SECURITY.md`.
- Optional fields are `null` when ipstack does not return them (for example `security` without `->security()`, or a plan that excludes the module).

## Result Fields

| Property | Source in the API response |
| --- | --- |
| `ip`, `type`, `city`, `zip`, `latitude`, `longitude`, `hostname` | top level (`hostname` needs `->hostname()`) |
| `country` | `country_code`, `country_name`, plus `country_flag` and `calling_code` from `location` |
| `region` | `region_code`, `region_name` |
| `continent` | `continent_code`, `continent_name` |
| `location` | `location` block (capital, languages, geoname id, flag emoji, `isEu`) |
| `timeZone` | `time_zone` block |
| `currency` | `currency` block |
| `connection` | `connection` block (asn, isp, and more) |
| `security` | `security` block (needs `->security()` and a plan that includes it) |
| `routing` | `msa`, `dma`, `radius`, `ip_routing_type`, `connection_type` |

`$result->raw()` always holds the full decoded response.

## Production Tips

- Build the client once and reuse it.
- Set timeouts on your HTTP client, for example `new Psr18Client(HttpClient::create(['timeout' => 5]))`.
- Cache results per IP in your app (a PSR-16 cache works) to save API calls.
- Catch `RateLimitException` and retry later. The package does not retry on its own.
- A private address such as `192.168.1.1` does not throw. The API returns a result for it.

## Laravel

```php
// app/Providers/AppServiceProvider.php
use Ipstack\Client\IpstackClient;
use Ipstack\Ipstack;
use Nyholm\Psr7\Factory\Psr17Factory;
use Symfony\Component\HttpClient\Psr18Client;

$this->app->singleton(IpstackClient::class, fn () => Ipstack::factory()
    ->withAccessKey(config('services.ipstack.key'))
    ->withPsr18(new Psr18Client(), new Psr17Factory())
    ->build());
```

Symfony works the same way: register the built client as a service and read the key from an environment variable.

## Testing Your Own Code

Implement `TransportInterface` to return fixed arrays, so tests never call the network:

```php
final class FakeTransport implements \Ipstack\Transport\TransportInterface
{
    public function __construct(private array $response) {}

    public function get(string $url, array $query): array
    {
        return $this->response;
    }
}

$client = Ipstack::factory()
    ->withAccessKey('test')
    ->withTransport(new FakeTransport(['ip' => '8.8.8.8', 'country_name' => 'United States']))
    ->build();
```

## Upgrading to 3.0

- `Options` is now immutable. Use the returned object: `$options = $options->fields('ip');`.
- `Security::$hostingFacility` is now `?bool`.
- `ApiErrorException` now has `$apiType`.
- `Routing::$ipRoutingTyp` is renamed to `Routing::$ipRoutingType`.
- `Config` accepts only the access key. Configure the base URL through the factory.
- `IpstackClient::query()` provides an immutable fluent single-lookup builder.

See `CHANGELOG.md` for the full list.

## Breaking Changes (v1 to v2)

Compared to the legacy API style:

- `Sujip\Ipstack\Ipstack` is replaced by `Ipstack\Ipstack`
- Constructor-style usage is replaced by factory-style configuration
- Legacy root convenience accessors are replaced by typed result objects from lookup methods
- `secure()` is no longer the documented toggle pattern
- Transport wiring is explicit and PSR-based
- Bulk lookup is now `lookupBulk(array $ips)` with a strict max of 50 IPs/request

## Migration Guide (v1 -> v2)

Use this quick mapping to migrate legacy usage to the current API.

| v1 (legacy) | v2 (current) |
| --- | --- |
| `new Sujip\Ipstack\Ipstack($ip)` | Build once, then call lookup: `Ipstack::factory()->withAccessKey(...)->withPsr18(...)->build()->lookup($ip)` |
| `new Sujip\Ipstack\Ipstack($ip, $apiKey)` | `Ipstack::factory()->withAccessKey($apiKey)->withPsr18(...)->build()` |
| `$ipstack->country()` | `$client->lookup($ip)->country->name` |
| `$ipstack->region()` | `$client->lookup($ip)->region->name` |
| `$ipstack->city()` | `$client->lookup($ip)->city` |
| `$ipstack->formatted()` | `$client->lookup($ip)->formatted()` |
| `$ipstack->secure()` | Use configured base URL + transport: `withBaseUrl(...)` + `withPsr18(...)` |
| N/A (or ad-hoc loops) | Native bulk call: `$client->lookupBulk([$ip1, $ip2])` |
| Generic runtime/API failures | Typed exception model (`RateLimitException`, `InvalidFieldsException`, `TransportException`, etc.) |

### Suggested migration steps

1. Replace direct constructor usage with factory-based client construction.
2. Create one reusable `IpstackClient` service and inject it where needed.
3. Replace legacy convenience getters with `lookup()` result model access.
4. Add typed exception handling around lookup calls.
5. Add a smoke test (local fake transport + real API env test) before release.

## Quality Gates

CI runs the following checks across PHP `8.3`, `8.4`, `8.5`, and `8.6`:

- `composer test`
- `composer stan` at PHPStan level `max` (on `prefer-stable` matrix jobs)
- `composer rector:check`
- Coverage report on PHP 8.4

## Development

```bash
composer test
composer stan
composer rector
composer rector:check
```

## Changelog

See `CHANGELOG.md` for release notes (upcoming: `v3.0.0`).

## Author

- Sujip Thapa (`sudiptpa@gmail.com`)

## License

MIT. See `LICENSE`.
