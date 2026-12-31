<?php

declare(strict_types=1);

use App\Extensions\IntegrationHub\Contracts\OutboxDispatcherServiceInterface;
use App\Extensions\IntegrationHub\Models\IntegrationOutboxMessage;
use App\Extensions\IntegrationHub\Services\OutboxDispatcherService;
use Illuminate\Console\Signals;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

/*
 * The dispatcher is mocked: these tests cover the command orchestration only.
 * Sleeping is faked and continuous mode is ended by a real SIGTERM.
 */

const OUTBOX_COMMAND = 'integration-hub:dispatch-outbox';

beforeEach(function (): void {
    Sleep::fake();
    // Laravel disables signal trapping while running tests.
    Signals::resolveAvailabilityUsing(fn (): bool => extension_loaded('pcntl'));
    $this->dispatcher = Mockery::mock(OutboxDispatcherServiceInterface::class);
    $this->app->instance(OutboxDispatcherServiceInterface::class, $this->dispatcher);
});

afterEach(function (): void {
    Signals::resolveAvailabilityUsing(fn (): bool => false);
});

function outboxMessage(string $uuid): IntegrationOutboxMessage
{
    return (new IntegrationOutboxMessage())->forceFill(['uuid' => $uuid]);
}

function stopWorker(): void
{
    posix_kill(posix_getpid(), SIGTERM);
}

function requiresSignals(): bool
{
    return ! extension_loaded('pcntl') || ! extension_loaded('posix');
}

test('the command is registered with its options', function (): void {
    $command = Artisan::all()[OUTBOX_COMMAND] ?? null;

    expect($command)->not->toBeNull();
    expect($command->getDefinition()->getOption('limit')->getDefault())->toBe('50');
    expect($command->getDefinition()->getOption('sleep')->getDefault())->toBe('1');
    expect($command->getDefinition()->hasOption('once'))->toBeTrue();
});

test('the dispatcher contract resolves to the service', function (): void {
    $this->app->forgetInstance(OutboxDispatcherServiceInterface::class);

    expect(app(OutboxDispatcherServiceInterface::class))->toBeInstanceOf(OutboxDispatcherService::class);
});

test('once mode dispatches one batch with the claim token and default limit', function (): void {
    $claimToken = null;
    $this->dispatcher->shouldReceive('recoverExpiredLeases')->once()->andReturn(0);
    $this->dispatcher->shouldReceive('claimBatch')->once()
        ->andReturnUsing(function (int $limit, string $token) use (&$claimToken): Collection {
            expect($limit)->toBe(50);
            $claimToken = $token;

            return collect([outboxMessage('m-1')]);
        });
    $this->dispatcher->shouldReceive('dispatch')->once()
        ->withArgs(function ($message, string $token) use (&$claimToken): bool {
            return $token === $claimToken;
        })
        ->andReturn(true);

    $this->artisan(OUTBOX_COMMAND, ['--once' => true])->assertExitCode(0);

    Sleep::assertNeverSlept();
});

test('once mode succeeds on an empty queue without waiting', function (): void {
    $this->dispatcher->shouldReceive('recoverExpiredLeases')->once()->andReturn(0);
    $this->dispatcher->shouldReceive('claimBatch')->once()->andReturn(collect());
    $this->dispatcher->shouldNotReceive('dispatch');

    $this->artisan(OUTBOX_COMMAND, ['--once' => true])->assertExitCode(0);

    Sleep::assertNeverSlept();
});

test('invalid limit and sleep values are refused', function (string $option, string $value): void {
    $this->dispatcher->shouldNotReceive('recoverExpiredLeases');
    $this->dispatcher->shouldNotReceive('claimBatch');

    $this->artisan(OUTBOX_COMMAND, ['--once' => true, $option => $value])->assertExitCode(2);
})->with([
    ['--limit', '0'],
    ['--limit', '-5'],
    ['--limit', 'abc'],
    ['--limit', '1.5'],
    ['--sleep', '-1'],
    ['--sleep', 'abc'],
    ['--sleep', ''],
]);

test('a business failure is not a command failure', function (): void {
    $this->dispatcher->shouldReceive('recoverExpiredLeases')->once()->andReturn(0);
    $this->dispatcher->shouldReceive('claimBatch')->once()->andReturn(collect([outboxMessage('m-1')]));
    $this->dispatcher->shouldReceive('dispatch')->once()->andReturn(false);

    $this->artisan(OUTBOX_COMMAND, ['--once' => true])->assertExitCode(0);
});

test('a thrown dispatch fails the run without stopping the batch or leaking data', function (): void {
    Log::spy();
    $this->dispatcher->shouldReceive('recoverExpiredLeases')->once()->andReturn(0);
    $this->dispatcher->shouldReceive('claimBatch')->once()
        ->andReturn(collect([outboxMessage('m-1'), outboxMessage('m-2')]));
    $this->dispatcher->shouldReceive('dispatch')->twice()
        ->andReturnUsing(function (IntegrationOutboxMessage $message): bool {
            if ($message->uuid === 'm-1') {
                throw new RuntimeException('Bearer super-secret-token');
            }

            return true;
        });

    $exit = Artisan::call(OUTBOX_COMMAND, ['--once' => true]);

    expect($exit)->toBe(1);
    expect(Artisan::output())->toContain('m-1', RuntimeException::class)
        ->not->toContain('super-secret-token');
    Log::shouldHaveReceived('error')->once()
        ->withArgs(fn (string $message, array $context): bool => ! str_contains(
            $message . json_encode($context),
            'super-secret-token',
        ));
});

test('a failing cycle returns a failure code without leaking data', function (): void {
    $this->dispatcher->shouldReceive('recoverExpiredLeases')->once()
        ->andThrow(new RuntimeException('password=hunter2'));

    $exit = Artisan::call(OUTBOX_COMMAND, ['--once' => true]);

    expect($exit)->toBe(1);
    expect(Artisan::output())->not->toContain('hunter2');
});

test('continuous mode loops, waits on an empty queue and stops on SIGTERM', function (): void {
    $tokens = [];
    $cycles = 0;
    $this->dispatcher->shouldReceive('recoverExpiredLeases')->andReturn(0);
    $this->dispatcher->shouldReceive('claimBatch')->times(3)
        ->andReturnUsing(function (int $limit, string $token) use (&$tokens, &$cycles): Collection {
            $tokens[] = $token;
            if (++$cycles === 3) {
                stopWorker();
            }

            return collect();
        });

    $this->artisan(OUTBOX_COMMAND, ['--sleep' => '0'])->assertExitCode(0);

    expect(array_unique($tokens))->toHaveCount(3);
    Sleep::assertSleptTimes(2);
})->skip(requiresSignals(...), 'pcntl and posix are required');

test('consecutive failures back off progressively', function (): void {
    $cycles = 0;
    $this->dispatcher->shouldReceive('recoverExpiredLeases')->times(4)
        ->andReturnUsing(function () use (&$cycles): int {
            if (++$cycles === 4) {
                stopWorker();
            }
            throw new RuntimeException('down');
        });

    $this->artisan(OUTBOX_COMMAND)->assertExitCode(0);

    // 1 + 2 + 4 one-second steps; no wait once stopped.
    Sleep::assertSleptTimes(7);
})->skip(requiresSignals(...), 'pcntl and posix are required');

test('a stop signal finishes the current message and leaves the rest', function (): void {
    $this->dispatcher->shouldReceive('recoverExpiredLeases')->once()->andReturn(0);
    $this->dispatcher->shouldReceive('claimBatch')->once()
        ->andReturn(collect([outboxMessage('m-1'), outboxMessage('m-2')]));
    $this->dispatcher->shouldReceive('dispatch')->once()->andReturnUsing(function (): bool {
        stopWorker();

        return true;
    });

    $this->artisan(OUTBOX_COMMAND)->assertExitCode(0);

    Sleep::assertNeverSlept();
})->skip(requiresSignals(...), 'pcntl and posix are required');
