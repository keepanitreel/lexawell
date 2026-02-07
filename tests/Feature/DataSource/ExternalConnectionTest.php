<?php

use App\Models\DataSource;
use App\Services\Connectors\ConnectorFactory;
use App\Services\Connectors\DataSourceConnector;
use Illuminate\Support\Facades\DB;

test('user can create a database data source', function () {
    [$user, $team] = createUserWithTeam();

    $mockConnector = Mockery::mock(DataSourceConnector::class);
    $mockConnector->shouldReceive('testConnection')->once()->andReturn(true);
    $mockConnector->shouldReceive('getMetadata')->once()->andReturn(['tables' => []]);

    $this->mock(ConnectorFactory::class, function ($mock) use ($mockConnector) {
        $mock->shouldReceive('make')->twice()->andReturn($mockConnector);
    });

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('data-sources.store'), [
            'name' => 'Production DB',
            'description' => 'Read-only production database',
            'type' => 'database',
            'configuration' => [
                'driver' => 'pgsql',
                'host' => '10.0.0.1',
                'port' => 5432,
                'database' => 'production',
                'username' => 'readonly_user',
                'password' => 'secret123',
            ],
        ]);

    $response->assertRedirect();

    $dataSource = DataSource::first();

    expect($dataSource)->not->toBeNull();
    expect($dataSource->name)->toBe('Production DB');
    expect($dataSource->type)->toBe('database');
    expect($dataSource->status)->toBe('ready');
    expect($dataSource->team_id)->toBe($team->id);
});

test('test connection endpoint returns success for valid database', function () {
    [$user, $team] = createUserWithTeam();

    $mockConnector = Mockery::mock(DataSourceConnector::class);
    $mockConnector->shouldReceive('testConnection')->once()->andReturn(true);

    $this->mock(ConnectorFactory::class, function ($mock) use ($mockConnector) {
        $mock->shouldReceive('make')->once()->andReturn($mockConnector);
    });

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->postJson(route('data-sources.test-connection'), [
            'type' => 'database',
            'configuration' => [
                'driver' => 'pgsql',
                'host' => 'localhost',
                'port' => 5432,
                'database' => 'mydb',
                'username' => 'user',
                'password' => 'pass',
            ],
        ]);

    $response->assertSuccessful();
    $response->assertJson([
        'success' => true,
        'message' => 'Connection successful.',
    ]);
});

test('test connection endpoint returns failure for invalid config', function () {
    [$user, $team] = createUserWithTeam();

    $mockConnector = Mockery::mock(DataSourceConnector::class);
    $mockConnector->shouldReceive('testConnection')->once()->andReturn(false);

    $this->mock(ConnectorFactory::class, function ($mock) use ($mockConnector) {
        $mock->shouldReceive('make')->once()->andReturn($mockConnector);
    });

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->postJson(route('data-sources.test-connection'), [
            'type' => 'database',
            'configuration' => [
                'driver' => 'pgsql',
                'host' => 'bad-host',
                'port' => 5432,
                'database' => 'fake',
                'username' => 'user',
                'password' => 'pass',
            ],
        ]);

    $response->assertSuccessful();
    $response->assertJson([
        'success' => false,
    ]);
});

test('database configuration is stored encrypted', function () {
    [$user, $team] = createUserWithTeam();

    $mockConnector = Mockery::mock(DataSourceConnector::class);
    $mockConnector->shouldReceive('testConnection')->once()->andReturn(true);
    $mockConnector->shouldReceive('getMetadata')->once()->andReturn(['tables' => []]);

    $this->mock(ConnectorFactory::class, function ($mock) use ($mockConnector) {
        $mock->shouldReceive('make')->twice()->andReturn($mockConnector);
    });

    $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('data-sources.store'), [
            'name' => 'Encrypted DB',
            'type' => 'database',
            'configuration' => [
                'driver' => 'pgsql',
                'host' => 'localhost',
                'port' => 5432,
                'database' => 'mydb',
                'username' => 'user',
                'password' => 'supersecret',
            ],
        ]);

    $dataSource = DataSource::first();

    // The configuration attribute should be decrypted when accessed
    expect($dataSource->configuration)->toBeArray();
    expect($dataSource->configuration['password'])->toBe('supersecret');
    expect($dataSource->configuration['host'])->toBe('localhost');

    // The raw database value should NOT contain the plaintext password
    $raw = DB::table('data_sources')->where('id', $dataSource->id)->value('configuration');
    expect($raw)->not->toContain('supersecret');
});

test('user can create an s3 data source', function () {
    [$user, $team] = createUserWithTeam();

    $mockConnector = Mockery::mock(DataSourceConnector::class);
    $mockConnector->shouldReceive('testConnection')->once()->andReturn(true);

    $this->mock(ConnectorFactory::class, function ($mock) use ($mockConnector) {
        $mock->shouldReceive('make')->once()->andReturn($mockConnector);
    });

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->post(route('data-sources.store'), [
            'name' => 'Company Docs Bucket',
            'description' => 'S3 bucket with company documents',
            'type' => 's3',
            'configuration' => [
                'bucket' => 'my-docs-bucket',
                'region' => 'us-east-1',
                'access_key' => 'AKIAIOSFODNN7EXAMPLE',
                'secret_key' => 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY',
                'prefix' => 'documents/',
            ],
        ]);

    $response->assertRedirect();

    $dataSource = DataSource::first();

    expect($dataSource)->not->toBeNull();
    expect($dataSource->name)->toBe('Company Docs Bucket');
    expect($dataSource->type)->toBe('s3');
    expect($dataSource->status)->toBe('ready');
    expect($dataSource->configuration['bucket'])->toBe('my-docs-bucket');
});

test('test connection validates required fields for database', function () {
    [$user, $team] = createUserWithTeam();

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->postJson(route('data-sources.test-connection'), [
            'type' => 'database',
            'configuration' => [
                'driver' => 'pgsql',
                // missing host, port, database, username, password
            ],
        ]);

    $response->assertUnprocessable();
    $response->assertJsonValidationErrors([
        'configuration.host',
        'configuration.port',
        'configuration.database',
        'configuration.username',
    ]);
});
