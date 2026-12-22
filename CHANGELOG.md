# Changelog

## v3.0.0 - Unreleased

### Breaking

- `Options` is now immutable. Each method (`fields()`, `language()`, `security()`, `hostname()`) returns a new instance, so use the returned value.
- `Routing::$ipRoutingTyp` is renamed to `Routing::$ipRoutingType`.
- `Config` now stores only the access key. Base URL ownership stays with the endpoint builder.
- `Security::$hostingFacility` is now `?bool` (it was `?string`), matching the API.
- `Security::$isVpn` and the `is_vpn` key are removed. They are not in the ipstack docs or OpenAPI spec.
- `IpstackResult` has new constructor parameters (`hostname`, `continent`, `timeZone`, `currency`) before the last one. Use named arguments when you build it yourself.
- `ApiErrorException` takes an optional third argument, the API error `type`, available as `$e->apiType`.
- Minimum `psr/http-message` is `^1.1 || ^2.0`.

### Added

- New models: `Continent`, `TimeZone`, `Currency`, plus `IpstackResult::$hostname`.
- Added an immutable fluent builder for single lookups via `IpstackClient::query()`.
- New `Location` fields: `geonameId`, `countryFlagEmoji`, `countryFlagEmojiUnicode`, `isEu`.
- New `Security` fields: `proxyType`, `isCrawler`, `crawlerName`, `crawlerType`, `threatLevel`, `threatTypes`.
- New exceptions: `AuthenticationException` (101, 102), `PlanRestrictedException` (105) and `InvalidIpException` (106, or an empty IP).
- `RateLimitException` now also covers error 106 with type `rate_limit_reached`.
- `TransportException::$statusCode` holds the HTTP status when a response had no API error body.
- PHP 8.6 is tested in CI.
- Local checks for empty IPs and for more than 50 IPs in a bulk call.

### Fixed

- The API access key is removed from transport exception messages and is hidden from stack trace arguments (PHP 8.2 and later).
- `var_dump()` and `print_r()` of `Config` mask the access key, and `Config` cannot be serialized.
- Request query strings always use `&` and RFC 3986 encoding, whatever `arg_separator.output` is set to.
- Spaces around an IP are trimmed before the request.
- A negative number sent as a string, such as `gmt_offset`, is mapped correctly.
- A bulk response that contains a row that is not an object throws `InvalidResponseException` instead of dropping the row.
- A bulk call for several IPs that gets a single object back throws `InvalidResponseException`.
- Empty option values, such as `fields([])`, are left out of the request.
- API error bodies sent with HTTP 4xx/5xx now become typed exceptions instead of a generic status error.
- A `success: false` response without an error body now throws.
- The mapper no longer fails on unexpected scalar types (for example an integer `zip`, or a string boolean).
- `country_flag` and `calling_code` are read from the `location` block, where the API returns them.
- `ip_routing_type` is read from the response. The misspelled key `ip_routing_typ` is no longer read.

### Changed

- PHPStan runs at level `max`. PHPUnit fails on warnings, risky tests and deprecations.
- Removed the duplicate `phpunit.xml.dist`. CI now runs a Rector check and a coverage job.

### Not verified against the live API

These follow the ipstack docs and OpenAPI spec and are covered by unit tests, but need a paid plan key to check live: successful bulk responses, and the `security`, `time_zone`, `currency` and `connection` payloads.

## v2.1.0 - 2026-02-20

- Added test coverage for `IpstackClient` requester and bulk edge cases, `IpstackFactory` failure and success paths, and `Psr18Transport` request building, HTTP errors, invalid JSON and exception wrapping.
- CI runs `rector:check` in the matrix builds.

## v2.0.0 - 2026-02-20

- Rewritten as a PSR-18 client with a factory, typed models, a transport interface and typed exceptions.
- PHP 8.3 or newer is required.
- `lookupBulk()` accepts up to 50 IPs per request.
- See the migration guide in the README.

## v1.3.0 - 2018-07-18

- Added more convenience methods.

## v1.2.0 - 2018-07-08

- Added HTTPS mode.

## v1.0.1 - 2018-07-06

- Added support for API key based requests.

## v1.0.0 - 2018-07-06

- Initial release.
