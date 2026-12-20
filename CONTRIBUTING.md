# Contributing

## Setup

```bash
composer install
```

## Checks

Run these before opening a pull request:

```bash
composer test
composer stan
composer rector:check
```

## Guidelines

- Branch from `master`. Use Conventional Commit messages, for example `fix(client): reject empty IPs`.
- Add a test for every behavior change. Use `FakeTransport` so tests never call the network.
- Update `README.md` and `CHANGELOG.md` when behavior or usage changes.
- Keep the public API additive where possible. Mark breaking changes clearly in the changelog.
- Do not add a hard dependency on a framework or an HTTP client.
