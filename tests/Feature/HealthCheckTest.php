<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

test('the health check passes when the app works', function () {
    $this->get('/up')->assertOk()->assertSee('Application up');
});

test('the health check fails when the database is down', function () {
    DB::shouldReceive('select')->andThrow(new \RuntimeException('Database is down'));

    $this->get('/up')->assertServerError();
});

test('the health check fails when the cache is down', function () {
    Cache::shouldReceive('get')->andThrow(new \RuntimeException('Cache is down'));

    $this->get('/up')->assertServerError();
});
