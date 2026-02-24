<?php

use App\Models\DataSource;
use App\Services\Connectors\ConnectorFactory;
use App\Services\Connectors\DataSourceConnector;

beforeEach(function () {
    $this->withoutVite();
});

test('refresh endpoint fetches tables from external database and persists to schema_cache', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'database',
        'status' => 'ready',
        'configuration' => [
            'driver' => 'pgsql',
            'host' => 'localhost',
            'port' => 5432,
            'database' => 'test_db',
            'username' => 'test_user',
        ],
    ]);

    $mockConnector = Mockery::mock(DataSourceConnector::class);
    $mockConnector->shouldReceive('getMetadata')->once()->andReturn([
        'tables' => [
            'users' => ['columns' => []],
            'orders' => ['columns' => []],
            'products' => ['columns' => []],
        ],
    ]);

    $this->mock(ConnectorFactory::class, function ($mock) use ($mockConnector) {
        $mock->shouldReceive('make')->once()->andReturn($mockConnector);
    });

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->postJson(route('data-sources.tables.refresh', $dataSource));

    $response->assertOk()
        ->assertJsonCount(3, 'tables')
        ->assertJson(['tables' => ['orders', 'products', 'users']]);

    $dataSource->refresh();
    expect($dataSource->schema_cache)->toHaveKey('tables')
        ->and(array_keys($dataSource->schema_cache['tables']))->toHaveCount(3);
});

test('refresh endpoint returns empty array for non-database sources', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'file_upload',
        'status' => 'ready',
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->postJson(route('data-sources.tables.refresh', $dataSource));

    $response->assertOk()
        ->assertJson(['tables' => []]);
});

test('refresh endpoint returns error when connection fails', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'database',
        'status' => 'ready',
        'configuration' => [
            'driver' => 'pgsql',
            'host' => 'localhost',
            'port' => 5432,
            'database' => 'test_db',
            'username' => 'test_user',
        ],
    ]);

    $mockConnector = Mockery::mock(DataSourceConnector::class);
    $mockConnector->shouldReceive('getMetadata')->once()->andThrow(new \PDOException('Connection refused'));

    $this->mock(ConnectorFactory::class, function ($mock) use ($mockConnector) {
        $mock->shouldReceive('make')->once()->andReturn($mockConnector);
    });

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->postJson(route('data-sources.tables.refresh', $dataSource));

    $response->assertOk()
        ->assertJson(['tables' => [], 'error' => 'Could not connect to database.']);
});

test('allowed_tables can be saved via update', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'database',
        'status' => 'ready',
        'configuration' => [
            'driver' => 'pgsql',
            'host' => 'localhost',
            'port' => 5432,
            'database' => 'test_db',
            'username' => 'test_user',
        ],
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('data-sources.update', $dataSource), [
            'name' => $dataSource->name,
            'allowed_tables' => ['users', 'orders'],
            'configuration' => [
                'driver' => 'pgsql',
                'host' => 'localhost',
                'port' => 5432,
                'database' => 'test_db',
                'username' => 'test_user',
            ],
        ]);

    $response->assertRedirect();

    $dataSource->refresh();
    expect($dataSource->allowed_tables)->toBe(['users', 'orders']);
});

test('allowed_tables can be set to null to allow all', function () {
    [$user, $team] = createUserWithTeam();

    $dataSource = DataSource::factory()->create([
        'team_id' => $team->id,
        'type' => 'database',
        'status' => 'ready',
        'allowed_tables' => ['users', 'orders'],
        'configuration' => [
            'driver' => 'pgsql',
            'host' => 'localhost',
            'port' => 5432,
            'database' => 'test_db',
            'username' => 'test_user',
        ],
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->put(route('data-sources.update', $dataSource), [
            'name' => $dataSource->name,
            'allowed_tables' => null,
            'configuration' => [
                'driver' => 'pgsql',
                'host' => 'localhost',
                'port' => 5432,
                'database' => 'test_db',
                'username' => 'test_user',
            ],
        ]);

    $response->assertRedirect();

    $dataSource->refresh();
    expect($dataSource->allowed_tables)->toBeNull();
});
