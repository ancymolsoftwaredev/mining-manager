<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts stratum+tcp://host:port or stratum+ssl://host:port and nothing else.
 *
 * A plain regex on the prefix isn't enough: "stratum+tcp://evil@host" or a
 * URL with a query string would still pass it, so the rest is checked too.
 */
class StratumUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('#^stratum\+(tcp|ssl)://#', $value)) {
            $fail('The :attribute must start with stratum+tcp:// or stratum+ssl://.');

            return;
        }

        if (preg_match('/[\s\x00-\x1F\x7F]/', $value)) {
            $fail('The :attribute must not contain spaces or control characters.');

            return;
        }

        $parts = parse_url($value);

        if ($parts === false || empty($parts['host']) || ! isset($parts['port'])) {
            $fail('The :attribute must include a host and port, e.g. stratum+tcp://pool.example.com:3333.');

            return;
        }

        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || (isset($parts['path']) && $parts['path'] !== '/')) {
            $fail('The :attribute must only contain a host and port.');

            return;
        }

        if ($parts['port'] < 1 || $parts['port'] > 65535) {
            $fail('The :attribute port must be between 1 and 65535.');

            return;
        }

        $host = trim($parts['host'], '[]');

        $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
        $isHostname = str_contains($host, '.')
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;

        if (! $isIp && ! $isHostname) {
            $fail('The :attribute host is not a valid hostname or IP address.');
        }
    }
}
