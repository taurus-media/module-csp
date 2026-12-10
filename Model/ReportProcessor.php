<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Model;

use Taurus\Csp\Helper\Data;
use Taurus\Csp\Model\ResourceModel\Report as ReportResource;
use Taurus\Csp\Model\ResourceModel\Whitelist as WhitelistResource;

/**
 * Stores the CSP violation reports sent by browsers.
 * Supports both formats: "report-uri" (application/csp-report) and "report-to" (application/reports+json)
 */
class ReportProcessor
{
    private const MAX_BODY_SIZE = 65536;

    /**
     * Only violations of these schemes can be whitelisted. Inline, eval, data:, blob:, browser extensions are ignored
     */
    private const SCHEMES = ['http', 'https', 'ws', 'wss'];

    /**
     * @var ReportResource
     */
    private ReportResource $reportResource;

    /**
     * @var WhitelistResource
     */
    private WhitelistResource $whitelistResource;

    /**
     * @var DomainMatcher
     */
    private DomainMatcher $domainMatcher;

    /**
     * @param ReportResource $reportResource
     * @param WhitelistResource $whitelistResource
     * @param DomainMatcher $domainMatcher
     */
    public function __construct(
        ReportResource $reportResource,
        WhitelistResource $whitelistResource,
        DomainMatcher $domainMatcher
    ) {
        $this->reportResource = $reportResource;
        $this->whitelistResource = $whitelistResource;
        $this->domainMatcher = $domainMatcher;
    }

    /**
     * Store the violations of a report request body
     *
     * @param string $body
     * @return void
     */
    public function process(string $body): void
    {
        if (strlen($body) > self::MAX_BODY_SIZE) {
            return;
        }

        $data = json_decode($body, true);
        if (!is_array($data)) {
            return;
        }

        foreach ($this->getViolations($data) as [$directive, $blockedUrl, $documentUrl]) {
            $directive = $this->normalizeDirective((string)$directive);
            $origin = $this->getOrigin((string)$blockedUrl);
            if ($directive && $origin && !$this->isWhitelisted($directive, $origin)) {
                $this->reportResource->saveViolation($directive, $origin, (string)$blockedUrl, (string)$documentUrl);
            }
        }
    }

    /**
     * Get violations from the report in either format
     *
     * @param array $data
     * @return array [[directive, blocked URL, document URL]]
     */
    private function getViolations(array $data): array
    {
        if (isset($data['csp-report']) && is_array($data['csp-report'])) {
            $report = $data['csp-report'];
            return [[
                $report['effective-directive'] ?? $report['violated-directive'] ?? '',
                $report['blocked-uri'] ?? '',
                $report['document-uri'] ?? '',
            ]];
        }

        $violations = [];
        foreach ($data as $report) {
            if (is_array($report) && ($report['type'] ?? '') === 'csp-violation' && is_array($report['body'] ?? null)) {
                $violations[] = [
                    $report['body']['effectiveDirective'] ?? '',
                    $report['body']['blockedURL'] ?? '',
                    $report['body']['documentURL'] ?? '',
                ];
            }
        }

        return $violations;
    }

    /**
     * Map the directive to one we have a whitelist for (E.g.: script-src-elem => script-src)
     *
     * @param string $directive
     * @return string|null
     */
    private function normalizeDirective(string $directive): ?string
    {
        // Older browsers send the whole violated directive with its values in "violated-directive"
        $directive = explode(' ', trim($directive))[0];
        $directive = preg_replace('/-(elem|attr)$/', '', $directive);

        return in_array($directive, Data::DIRECTIVES, true) ? $directive : null;
    }

    /**
     * Get the origin (scheme://host[:port]) of the blocked URL
     *
     * @param string $url
     * @return string|null
     */
    private function getOrigin(string $url): ?string
    {
        $parts = parse_url(strtolower($url));
        if (empty($parts['host']) || !in_array($parts['scheme'] ?? '', self::SCHEMES, true)) {
            return null;
        }

        return $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    /**
     * Check if the origin is already whitelisted (reports keep coming until the full page cache is flushed)
     *
     * @param string $directive
     * @param string $origin
     * @return bool
     */
    private function isWhitelisted(string $directive, string $origin): bool
    {
        foreach ($this->whitelistResource->getDomainsByDirective($directive) as $domain) {
            if ($this->domainMatcher->matches($origin, $domain)) {
                return true;
            }
        }

        return false;
    }
}
