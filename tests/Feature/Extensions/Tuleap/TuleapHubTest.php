<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\Tuleap\Contracts\TuleapServiceInterface;
use App\Extensions\Tuleap\Exceptions\TuleapApiException;
use App\Extensions\Tuleap\Exceptions\TuleapUnavailableException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IntegrationHub\HubFixture;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    if (! Schema::hasTable('tuleap_cache')) {
        app(ExtensionMigrationRunner::class)->migrate('tuleap');
    }
    Http::preventStrayRequests();
    HubFixture::connect('tuleap', 'https://tuleap.example.com/api/v1', [
        'type' => 'api_key',
        'header_name' => 'X-Auth-AccessKey',
        'api_key' => 'tlp-k1-test',
    ]);
});

function tuleap(): TuleapServiceInterface
{
    return app(TuleapServiceInterface::class);
}

it('follows pagination and authenticates with the access key header', function (): void {
    Http::fake(function (Request $request) {
        $offset = str_contains($request->url(), 'offset=50') ? 50 : 0;

        return Http::response(
            [['id' => $offset + 1, 'label' => "Project {$offset}"]],
            200,
            ['X-Pagination-Size' => '60'],
        );
    });

    expect(tuleap()->getProjectsFromTuleap())->toHaveCount(2);

    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://tuleap.example.com/api/v1/projects?')
        && $request->hasHeader('X-Auth-AccessKey', 'tlp-k1-test'));
});

it('maps a Tuleap error to its message and status', function (): void {
    Http::fake(['*' => Http::response(['error' => ['message' => 'Forbidden project']], 403)]);

    try {
        tuleap()->getProjectFromTuleap(7);
        $this->fail('Expected a TuleapApiException.');
    } catch (TuleapApiException $e) {
        expect($e->getMessage())->toBe('Forbidden project');
    }
});

it('reports an unreachable server', function (): void {
    Http::fake(['*' => Http::failedConnection()]);

    expect(tuleap()->ping()['status'])->toBe('unreachable');
    expect(fn () => tuleap()->getProjectFromTuleap(7))->toThrow(TuleapUnavailableException::class);
});

it('reports the ping outcome', function (int $http, array $expected): void {
    Http::fake(['*' => Http::response([], $http)]);

    expect(tuleap()->ping())->toMatchArray($expected);
})->with([
    [200, ['ok' => true, 'status' => 'connected']],
    [401, ['ok' => false, 'status' => 'error', 'httpStatus' => 401]],
]);

it('says when no connection is configured', function (): void {
    IntegrationConnection::query()->delete();
    Http::fake();

    expect(tuleap()->isConnected())->toBeFalse();
    expect(tuleap()->ping()['status'])->toBe('not_configured');
    expect(fn () => tuleap()->getProjectFromTuleap(7))->toThrow(TuleapUnavailableException::class);
    Http::assertNothingSent();
});
