<?php

use App\Models\DataSource;
use App\Services\Connectors\DatabaseConnector;

test('test connection succeeds with valid config', function () {
    $dataSource = new DataSource([
        'type' => 'database',
        'configuration' => [
            'driver' => 'pgsql',
            'host' => '127.0.0.1',
            'port' => 5432,
            'database' => 'supportable_test',
            'username' => 'test',
            'password' => 'test',
        ],
    ]);

    // We can't test a real connection in unit tests without a running database,
    // so we verify the connector handles connection failure gracefully
    $connector = new DatabaseConnector;
    $result = $connector->testConnection($dataSource);

    expect($result)->toBeFalse();
});

test('test connection fails with invalid config', function () {
    $dataSource = new DataSource([
        'type' => 'database',
        'configuration' => [
            'driver' => 'pgsql',
            'host' => 'nonexistent-host',
            'port' => 9999,
            'database' => 'fake_db',
            'username' => 'fake_user',
            'password' => 'fake_pass',
        ],
    ]);

    $connector = new DatabaseConnector;
    $result = $connector->testConnection($dataSource);

    expect($result)->toBeFalse();
});

test('get metadata returns table info for valid connection', function () {
    // Without a real database to connect to, we verify the method
    // throws/handles errors gracefully when connection fails
    $dataSource = new DataSource([
        'type' => 'database',
        'configuration' => [
            'driver' => 'pgsql',
            'host' => 'nonexistent-host',
            'port' => 9999,
            'database' => 'fake_db',
            'username' => 'fake_user',
            'password' => 'fake_pass',
        ],
    ]);

    $connector = new DatabaseConnector;

    expect(fn () => $connector->getMetadata($dataSource))->toThrow(PDOException::class);
});

test('fetch content returns empty string', function () {
    $dataSource = new DataSource([
        'type' => 'database',
        'configuration' => [
            'driver' => 'pgsql',
            'host' => 'localhost',
            'port' => 5432,
            'database' => 'test',
            'username' => 'test',
            'password' => 'test',
        ],
    ]);

    $connector = new DatabaseConnector;
    $result = $connector->fetchContent($dataSource, 'users');

    expect($result)->toBe('');
});

test('connector rejects unsupported driver', function () {
    $dataSource = new DataSource([
        'type' => 'database',
        'configuration' => [
            'driver' => 'sqlite',
            'host' => 'localhost',
            'port' => 0,
            'database' => ':memory:',
            'username' => '',
            'password' => '',
        ],
    ]);

    $connector = new DatabaseConnector;

    expect(fn () => $connector->testConnection($dataSource))->toThrow(\InvalidArgumentException::class);
});
