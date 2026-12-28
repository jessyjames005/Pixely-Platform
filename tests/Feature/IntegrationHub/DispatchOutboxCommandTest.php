<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Contracts\OutboxDispatcherServiceInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
});

test('artisan command integration-hub dispatch-outbox is registered and runs once', function () {
    $dispatcherMock = Mockery::mock(OutboxDispatcherServiceInterface::class);
    $dispatcherMock->shouldReceive('recoverExpiredLeases')->once()->andReturn(0);
    $dispatcherMock->shouldReceive('claimBatch')->once()->andReturn(Collection::make());

    $this->app->instance(OutboxDispatcherServiceInterface::class, $dispatcherMock);

    $this->artisan('integration-hub:dispatch-outbox', ['--once' => true])
        ->assertExitCode(0);
});

test('artisan command dispatches claimed messages in once mode', function () {
    $msgMock = new \App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage([
        'uuid' => 'test-msg-uuid',
    ]);

    $dispatcherMock = Mockery::mock(OutboxDispatcherServiceInterface::class);
    $dispatcherMock->shouldReceive('recoverExpiredLeases')->once()->andReturn(0);
    $dispatcherMock->shouldReceive('claimBatch')->once()->andReturn(Collection::make([$msgMock]));
    $dispatcherMock->shouldReceive('dispatch')->once()->with($msgMock, Mockery::type('string'))->andReturn(true);

    $this->app->instance(OutboxDispatcherServiceInterface::class, $dispatcherMock);

    $this->artisan('integration-hub:dispatch-outbox', ['--once' => true, '--limit' => 10])
        ->assertExitCode(0);
});
