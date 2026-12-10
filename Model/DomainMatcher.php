<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Model;

class DomainMatcher
{
    /**
     * Second-level labels that form a public suffix together with a country code TLD (E.g.: co.uk, com.au)
     */
    private const SECOND_LEVEL_LABELS = ['co', 'com', 'net', 'org', 'gov', 'edu', 'ac'];

    /**
     * Check if an origin (E.g.: https://www.google.com) is covered by a whitelist entry
     * (E.g.: https://www.google.com, www.google.com, *.google.com)
     *
     * @param string $origin
     * @param string $entry
     * @return bool
     */
    public function matches(string $origin, string $entry): bool
    {
        $originScheme = parse_url($origin, PHP_URL_SCHEME);
        $originHost = parse_url($origin, PHP_URL_HOST);

        if (str_contains($entry, '://')) {
            [$entryScheme, $entry] = explode('://', $entry, 2);
            if ($entryScheme !== $originScheme) {
                return false;
            }
        }
        $entryHost = explode(':', $entry)[0];

        if (str_starts_with($entryHost, '*.')) {
            return str_ends_with($originHost, substr($entryHost, 1));
        }

        return $originHost === $entryHost;
    }

    /**
     * Get the wildcard of the registrable domain of a host
     * (E.g.: www.google.com => *.google.com, static.example.co.uk => *.example.co.uk)
     *
     * @param string $host
     * @return string|null null if the host has no subdomain or is an IP
     */
    public function getWildcard(string $host): ?string
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return null;
        }

        $labels = explode('.', $host);
        $count = count($labels);
        $length = 2;
        if ($count > 2 && strlen($labels[$count - 1]) === 2
            && in_array($labels[$count - 2], self::SECOND_LEVEL_LABELS, true)
        ) {
            $length = 3;
        }

        if ($count <= $length) {
            return null;
        }

        return '*.' . implode('.', array_slice($labels, -$length));
    }
}
