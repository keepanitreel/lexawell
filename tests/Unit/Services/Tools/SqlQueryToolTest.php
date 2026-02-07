<?php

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
