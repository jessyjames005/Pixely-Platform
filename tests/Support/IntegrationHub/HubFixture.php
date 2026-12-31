<?php

declare(strict_types=1);

namespace Tests\Support\IntegrationHub;

/** Function-style tests use this to get the same live Hub as class-based tests. */
final class HubFixture
{
    /** @param array<string, string>|null $credentials */
    public static function connect(string $key, string $baseUrl, ?array $credentials = null): void
    {
        (new class () {
            use UsesHubConnection {
                useHubConnection as public;
            }
        })->useHubConnection($key, $baseUrl, $credentials);
    }

    /** The YouTube connection as an administrator would configure it. */
    public static function youtube(): void
    {
        self::connect('youtube', 'https://www.googleapis.com/youtube/v3', [
            'type' => 'api_key',
            'header_name' => 'X-Goog-Api-Key',
            'api_key' => 'test-youtube-api-key',
        ]);
    }
}
