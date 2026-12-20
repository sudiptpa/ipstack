<?php

declare(strict_types=1);

namespace Ipstack\Exception;

/**
 * The access key is missing, invalid or the account is inactive (codes 101, 102).
 */
final class AuthenticationException extends ApiErrorException {}
