<?php

declare(strict_types=1);

use App\Core\Extensions\Database\ExtensionMigrationRunner;
use App\Extensions\IntegrationHub\Models\IntegrationConnection;
use App\Extensions\IntegrationHub\Providers\IntegrationHubServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    app(ExtensionMigrationRunner::class)->migrate('integration-hub');
    app()->register(IntegrationHubServiceProvider::class);
});

test('integration hub api lists and manages connections', function () {
    $user = User::factory()->create();

    $connection = IntegrationConnection::create([
        'uuid' => 'b0eebc99-9c0b-4ef8-bb6d-6bb9bd380a22',
        'name' => 'Test API',
        'base_url' => 'https://api.example.com',
        'connector_type' => 'http_rest',
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->getJson('/api/v1/integration-hub/connections');

    $response->assertStatus(200)
        ->assertJsonFragment(['name' => 'Test API']);
});
