<?php

declare(strict_types=1);

use App\Extensions\IntegrationHub\Security\SsrfProtector;

test('ssrf protector allows public valid https url and provides resolution', function () {
    $protector = new SsrfProtector();
    // Test direct IP literal or validation logic
    $result = $protector->validateAndResolve('https://93.184.216.34/path');
    expect($result)->toBeArray()
        ->and($result['host'])->toBe('93.184.216.34')
        ->and($result['ip'])->toBe('93.184.216.34')
        ->and($result['port'])->toBe(443);
});

test('ssrf protector blocks private and loopback ip addresses', function () {
    $protector = new SsrfProtector();

    expect($protector->isPrivateOrReservedIp('127.0.0.1'))->toBeTrue();
    expect($protector->isPrivateOrReservedIp('10.0.0.1'))->toBeTrue();
    expect($protector->isPrivateOrReservedIp('192.168.1.1'))->toBeTrue();
    expect($protector->isPrivateOrReservedIp('172.16.0.1'))->toBeTrue();
    expect($protector->isPrivateOrReservedIp('169.254.169.254'))->toBeTrue(); // AWS Metadata
    expect($protector->isPrivateOrReservedIp('::1'))->toBeTrue();
    expect($protector->isPrivateOrReservedIp('fc00::1'))->toBeTrue();
});

test('ssrf protector rejects forbidden ports and invalid schemes', function () {
    $protector = new SsrfProtector();

    expect(fn () => $protector->validateUrl('ftp://example.com/file'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $protector->validateUrl('http://example.com:22/'))->toThrow(InvalidArgumentException::class); // SSH port
    expect(fn () => $protector->validateUrl('http://127.0.0.1/'))->toThrow(InvalidArgumentException::class); // Loopback IP
});

test('ssrf protector detects and rejects private ip literals in validateUrl', function () {
    $protector = new SsrfProtector();

    expect(fn () => $protector->validateUrl('http://10.0.0.5/api'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $protector->validateUrl('https://169.254.169.254/latest/meta-data/'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $protector->validateUrl('http://[::1]/'))->toThrow(InvalidArgumentException::class);
});
