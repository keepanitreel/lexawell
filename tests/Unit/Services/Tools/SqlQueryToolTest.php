<?php

use App\Models\DataSource;
use App\Services\Tools\SqlQueryTool;

beforeEach(function () {
    $this->tool = new SqlQueryTool;
});

it('rejects insert query', function () {
    $result = $this->tool->execute(['query' => 'INSERT INTO users (name) VALUES ("test")', 'data_source_id' => 1]);

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('Only SELECT queries are allowed');
});

it('rejects delete query', function () {
    $result = $this->tool->execute(['query' => 'DELETE FROM users WHERE id = 1', 'data_source_id' => 1]);

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('Only SELECT queries are allowed');
});

it('rejects drop query', function () {
    $result = $this->tool->execute(['query' => 'DROP TABLE users', 'data_source_id' => 1]);

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('Only SELECT queries are allowed');
});

it('rejects update query', function () {
    $result = $this->tool->execute(['query' => 'UPDATE users SET name = "test" WHERE id = 1', 'data_source_id' => 1]);

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('Only SELECT queries are allowed');
});

it('rejects truncate query', function () {
    $result = $this->tool->execute(['query' => 'TRUNCATE TABLE users', 'data_source_id' => 1]);

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('Only SELECT queries are allowed');
});

it('requires a database data source for select queries', function () {
    $result = $this->tool->execute(['query' => 'SELECT * FROM users', 'data_source_id' => 1]);

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('valid database data source');
});

it('returns error for empty query', function () {
    $result = $this->tool->execute(['query' => '', 'data_source_id' => 1]);

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('SQL query is required');
});

it('blocks queries to tables not in the allowed list', function () {
    $dataSource = Mockery::mock(DataSource::class)->makePartial();
    $dataSource->shouldReceive('getAttribute')->with('type')->andReturn('database');
    $dataSource->shouldReceive('getAttribute')->with('configuration')->andReturn(['driver' => 'pgsql', 'host' => 'localhost', 'port' => 5432, 'database' => 'test', 'username' => 'user', 'password' => 'pass']);
    $dataSource->shouldReceive('getAttribute')->with('allowed_tables')->andReturn(['users', 'posts']);

    $result = $this->tool->execute(
        ['query' => 'SELECT * FROM orders', 'data_source_id' => 1],
        $dataSource,
    );

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('Access denied')
        ->and($result->content)->toContain('orders');
});

it('blocks queries with joins to disallowed tables', function () {
    $dataSource = Mockery::mock(DataSource::class)->makePartial();
    $dataSource->shouldReceive('getAttribute')->with('type')->andReturn('database');
    $dataSource->shouldReceive('getAttribute')->with('configuration')->andReturn(['driver' => 'pgsql', 'host' => 'localhost', 'port' => 5432, 'database' => 'test', 'username' => 'user', 'password' => 'pass']);
    $dataSource->shouldReceive('getAttribute')->with('allowed_tables')->andReturn(['users']);

    $result = $this->tool->execute(
        ['query' => 'SELECT u.name, o.total FROM users u JOIN orders o ON u.id = o.user_id', 'data_source_id' => 1],
        $dataSource,
    );

    expect($result->success)->toBeFalse()
        ->and($result->content)->toContain('Access denied')
        ->and($result->content)->toContain('orders');
});

it('allows queries when all tables are in the allowed list', function () {
    $dataSource = Mockery::mock(DataSource::class)->makePartial();
    $dataSource->shouldReceive('getAttribute')->with('type')->andReturn('database');
    $dataSource->shouldReceive('getAttribute')->with('configuration')->andReturn(['driver' => 'pgsql', 'host' => 'localhost', 'port' => 5432, 'database' => 'test', 'username' => 'user', 'password' => 'pass']);
    $dataSource->shouldReceive('getAttribute')->with('allowed_tables')->andReturn(['users', 'posts']);
    $dataSource->shouldReceive('getAttribute')->with('id')->andReturn(1);

    // This will pass guardrails but fail on DB connection (no Laravel app in unit tests)
    // Catching the RuntimeException confirms we passed the guardrail check
    try {
        $result = $this->tool->execute(
            ['query' => 'SELECT * FROM users', 'data_source_id' => 1],
            $dataSource,
        );
        // If we somehow get a result, it should not be an access denied error
        expect($result->content)->not->toContain('Access denied');
    } catch (\RuntimeException $e) {
        // Expected in unit test context - facade root not set means we passed guardrails
        expect($e->getMessage())->toContain('facade root');
    }
});

it('skips guardrail check when allowed_tables is empty', function () {
    $dataSource = Mockery::mock(DataSource::class)->makePartial();
    $dataSource->shouldReceive('getAttribute')->with('type')->andReturn('database');
    $dataSource->shouldReceive('getAttribute')->with('configuration')->andReturn(['driver' => 'pgsql', 'host' => 'localhost', 'port' => 5432, 'database' => 'test', 'username' => 'user', 'password' => 'pass']);
    $dataSource->shouldReceive('getAttribute')->with('allowed_tables')->andReturn(null);
    $dataSource->shouldReceive('getAttribute')->with('id')->andReturn(1);

    // This will pass guardrails but fail on DB connection (no Laravel app in unit tests)
    // Catching the RuntimeException confirms we passed the guardrail check
    try {
        $result = $this->tool->execute(
            ['query' => 'SELECT * FROM anything', 'data_source_id' => 1],
            $dataSource,
        );
        expect($result->content)->not->toContain('Access denied');
    } catch (\RuntimeException $e) {
        // Expected in unit test context - facade root not set means we passed guardrails
        expect($e->getMessage())->toContain('facade root');
    }
});
