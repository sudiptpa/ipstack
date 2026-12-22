# Security Policy

## Reporting a vulnerability

Please do not open a public issue for a security problem. Report it privately through GitHub: open the repository's **Security** tab and choose **Report a vulnerability**.

## Supported versions

Security fixes go into the latest release.

## Handling your access key

- The ipstack documentation passes the key as an `access_key` query parameter, so it appears in the request URL.
- This package removes the key from exception messages and hides it from stack trace arguments (PHP 8.2 and later). Your own logging, proxy or HTTP client middleware may still record full URLs. Turn off URL logging for requests to `api.ipstack.com`.
- Keep the key in an environment variable or a secrets manager. Never commit it.
