<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config()->set('killswitch.enabled', true);
    config()->set('killswitch.cache_seconds', 0);
    Cache::forget('kill-switch:service-status');
});

afterEach(function () {
    Cache::forget('kill-switch:service-status');
});

test('every request is allowed when the status api reports ok', function () {
    Http::fake([
        'jesselzapanta.github.io/*' => Http::response(['status' => 'ok']),
    ]);

    $this->get('/')->assertOk();
    $this->get('/')->assertOk();

    Http::assertSentCount(2);
});

test('a stale cached ok does not bypass the offline check', function () {
    Cache::put('kill-switch:service-status', true, now()->addMinutes(10));

    Http::fake([
        'jesselzapanta.github.io/*' => Http::failedConnection(),
    ]);

    $this->get('/')->assertNotFound();
});

test('requests return 404 when the status api reports false', function () {
    Http::fake([
        'jesselzapanta.github.io/*' => Http::response(['status' => 'false']),
    ]);

    $this->get('/')->assertNotFound();
});

test('api requests return a 404 json response when the kill switch is on', function () {
    Http::fake([
        'jesselzapanta.github.io/*' => Http::response(['status' => 'false']),
    ]);

    $this->postJson('/api/login', [])->assertNotFound();
});

test('requests return 404 when there is no internet connection', function () {
    Http::fake([
        'jesselzapanta.github.io/*' => Http::failedConnection(),
    ]);

    $this->get('/')->assertNotFound();
});

test('requests return 404 when the status api is unreachable or invalid', function () {
    Http::fake([
        'jesselzapanta.github.io/*' => Http::response('Service Unavailable', 503),
    ]);

    $this->get('/')->assertNotFound();
});

test('status can be cached when explicitly configured', function () {
    config()->set('killswitch.cache_seconds', 60);

    Http::fake([
        'jesselzapanta.github.io/*' => Http::response(['status' => 'ok']),
    ]);

    $this->get('/')->assertOk();
    $this->get('/')->assertOk();

    Http::assertSentCount(1);
});

test('requests bypass the kill switch when it is disabled', function () {
    config()->set('killswitch.enabled', false);

    Http::preventStrayRequests();

    $this->get('/')->assertOk();

    Http::assertNothingSent();
});
