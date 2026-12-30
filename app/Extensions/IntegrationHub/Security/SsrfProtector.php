<?php

declare(strict_types=1);

namespace App\Extensions\IntegrationHub\Security;

use InvalidArgumentException;

class SsrfProtector
{
    private const ALLOWED_SCHEMES = ['http', 'https'];
    private const FORBIDDEN_PORTS = [22, 25, 3306, 6379, 5432, 27017, 11211, 6379, 9200];

    /**
     * Validate a target URL against SSRF threats.
     *
     * @throws InvalidArgumentException if the URL is invalid or unsafe.
     */
    public function validateUrl(string $url): string
    {
        $result = $this->validateAndResolve($url);
        return $result['url'];
    }

    /**
     * Validate a target URL against SSRF threats and resolve host for DNS pinning.
     *
     * @return array{url: string, host: string, port: int, ip: string}
     * @throws InvalidArgumentException if the URL is invalid or unsafe.
     */
    public function validateAndResolve(string $url, bool $allowPrivateNetwork = false): array
    {
        $parsed = parse_url($url);
        if ($parsed === false || !isset($parsed['scheme'], $parsed['host'])) {
            throw new InvalidArgumentException('Invalid or malformed URL.');
        }

        $scheme = strtolower($parsed['scheme']);
        if (!in_array($scheme, self::ALLOWED_SCHEMES, true)) {
            throw new InvalidArgumentException(sprintf('Protocol [%s] is not allowed.', $scheme));
        }

        $host = $parsed['host'];
        $port = $parsed['port'] ?? ($scheme === 'https' ? 443 : 80);

        if (in_array($port, self::FORBIDDEN_PORTS, true)) {
            throw new InvalidArgumentException(sprintf('Port [%d] is forbidden.', $port));
        }

        // Check if host is a direct IP literal or a hostname requiring DNS resolution
        $resolvedIps = $this->resolveHost($host);
        if (empty($resolvedIps)) {
            throw new InvalidArgumentException(sprintf('Could not resolve host [%s].', $host));
        }

        // Reject if any resolved address violates SSRF policy (DNS rebinding / split-horizon defense)
        foreach ($resolvedIps as $ip) {
            if ($this->isPrivateOrReservedIp($ip) && ! ($allowPrivateNetwork && $this->isLanAddress($ip))) {
                throw new InvalidArgumentException(sprintf('Resolved IP [%s] for host [%s] is private or reserved (DNS rebinding protection).', $ip, $host));
            }
        }

        // Select the first approved resolved IP for transport connection pinning
        $selectedIp = $resolvedIps[0];

        return [
            'url' => $url,
            'host' => $host,
            'port' => $port,
            'ip' => $selectedIp,
        ];
    }

    /**
     * Resolve host to IPv4 and IPv6 addresses.
     *
     * @return list<string>
     */
    public function resolveHost(string $host): array
    {
        // If host is already an IP address
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        $ips = [];
        // IPv4
        $ipv4s = gethostbynamel($host);
        if (is_array($ipv4s)) {
            $ips = array_merge($ips, $ipv4s);
        }

        // IPv6
        $records = dns_get_record($host, DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        return array_unique($ips);
    }

    /**
     * Addresses a connection may opt in to reach: RFC 1918 and IPv6 unique local.
     * Loopback, link-local and multicast are never included.
     */
    private function isLanAddress(string $ip): bool
    {
        // The IPv6 cloud metadata endpoint sits inside the unique local range.
        if (@inet_pton($ip) === inet_pton('fd00:ec2::254')) {
            return false;
        }

        return $this->isIpInRanges($ip, ['10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', 'fc00::/7']);
    }

    /**
     * Check whether an IP address is private, loopback, link-local, or reserved.
     */
    public function isPrivateOrReservedIp(string $ip): bool
    {
        // Validate IP
        $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        if (!filter_var($ip, FILTER_VALIDATE_IP, $flags)) {
            return true;
        }

        // Additional checks for specific reserved / loopback / link-local / metadata ranges
        if (
            $this->isIpInRanges($ip, [
            '127.0.0.0/8',      // Loopback
            '10.0.0.0/8',       // Private A
            '172.16.0.0/12',    // Private B
            '192.168.0.0/16',   // Private C
            '169.254.0.0/16',   // Link-local / AWS Metadata
            '100.64.0.0/10',    // CGNAT
            '192.0.2.0/24',     // TEST-NET-1
            '198.51.100.0/24',  // TEST-NET-2
            '203.0.113.0/24',   // TEST-NET-3
            '224.0.0.0/4',      // Multicast
            '255.255.255.255/32', // Broadcast
            '::1/128',          // IPv6 Loopback
            'fc00::/7',         // IPv6 Unique Local
            'fe80::/10',        // IPv6 Link-Local
            ])
        ) {
            return true;
        }

        return false;
    }

    /**
     * Check if IP falls within CIDR ranges.
     */
    private function isIpInRanges(string $ip, array $ranges): bool
    {
        $packedIp = @inet_pton($ip);
        if ($packedIp === false) {
            return true; // treat invalid IP as unsafe
        }

        foreach ($ranges as $range) {
            if (str_contains($range, '/')) {
                [$subnet, $mask] = explode('/', $range);
                $packedSubnet = @inet_pton($subnet);
                if ($packedSubnet === false) {
                    continue;
                }
                $maskBits = (int)$mask;
                if ($this->ipMatchCidr($packedIp, $packedSubnet, $maskBits)) {
                    return true;
                }
            } else {
                if ($ip === $range) {
                    return true;
                }
            }
        }

        return false;
    }

    private function ipMatchCidr(string $packedIp, string $packedSubnet, int $maskBits): bool
    {
        $bytes = strlen($packedIp);
        if ($bytes !== strlen($packedSubnet)) {
            return false;
        }

        $fullBytes = (int)floor($maskBits / 8);
        $extraBits = $maskBits % 8;

        for ($i = 0; $i < $fullBytes; $i++) {
            if ($packedIp[$i] !== $packedSubnet[$i]) {
                return false;
            }
        }

        if ($extraBits > 0 && $fullBytes < $bytes) {
            $shift = 8 - $extraBits;
            $maskByte = chr((0xFF << $shift) & 0xFF);
            if ((ord($packedIp[$fullBytes]) & ord($maskByte)) !== (ord($packedSubnet[$fullBytes]) & ord($maskByte))) {
                return false;
            }
        }

        return true;
    }
}
