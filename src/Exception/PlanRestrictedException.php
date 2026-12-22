<?php

declare(strict_types=1);

namespace Ipstack\Exception;

/**
 * The request uses a feature the current subscription plan does not include.
 */
final class PlanRestrictedException extends ApiErrorException {}
