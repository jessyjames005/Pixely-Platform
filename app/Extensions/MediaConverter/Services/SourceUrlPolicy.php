<?php

declare(strict_types=1);

namespace App\Extensions\MediaConverter\Services;

use App\Extensions\MediaConverter\Exceptions\ConversionException;
use Illuminate\Support\Facades\Validator;

/**
 * Restricts direct-media URLs to administrator-reviewed HTTPS hosts.
 */
final class SourceUrlPolicy
{
    private const VIDEO_PLATFORM_DOMAINS = [
        'youtube.com',
        'youtu.be',
        'dailymotion.com',
        'dai.ly',
        'vimeo.com',
    ];

    /**
     * Check if host is a recognized video platform (YouTube, Dailymotion, Vimeo).
     */
    public function isVideoPlatform(string $host): bool
    {
        foreach (self::VIDEO_PLATFORM_DOMAINS as $domain) {
            if ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Reject unsafe schemes, IP literals, credentials, ports and unlisted hosts.
     */
    public function assertAllowed(string $url): string
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            throw new ConversionException('source_url_invalid');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if (
            ($parts['scheme'] ?? null) !== 'https'
            || $host === ''
            || isset($parts['user'])
            || isset($parts['pass'])
            || (isset($parts['port']) && $parts['port'] !== 443)
            || filter_var($host, FILTER_VALIDATE_IP) !== false
        ) {
            throw new ConversionException('source_host_not_allowed');
        }

        $isPlatform = $this->isVideoPlatform($host);
        $allowedHosts = config('media-converter.allowed_source_hosts', []);

        if (! $isPlatform) {
            if (
                ! is_array($allowedHosts)
                || ! in_array($host, $allowedHosts, true)
            ) {
                throw new ConversionException('source_host_not_allowed');
            }

            $records = @dns_get_record($host, DNS_A);
            $addresses = array_values(array_filter(
                array_map(static fn (array $record): mixed => $record['ip'] ?? null, is_array($records) ? $records : []),
                'is_string',
            ));

            if ($addresses === [] || ! extension_loaded('curl')) {
                throw new ConversionException('source_host_unresolved');
            }

            foreach ($addresses as $address) {
                if (
                    filter_var(
                        $address,
                        FILTER_VALIDATE_IP,
                        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
                    ) === false
                ) {
                    throw new ConversionException('source_host_not_public');
                }
            }

            $validUrl = Validator::make(['url' => $url], [
                'url' => ['required', 'url', 'max:2048'],
            ])->passes();
            if (! $validUrl) {
                throw new ConversionException('source_url_invalid');
            }

            // The worker pins this public address to prevent DNS rebinding after validation.
            return $addresses[0];
        }

        $validUrl = Validator::make(['url' => $url], [
            'url' => ['required', 'url', 'max:2048'],
        ])->passes();
        if (! $validUrl) {
            throw new ConversionException('source_url_invalid');
        }

        return 'video-platform';
    }
}
