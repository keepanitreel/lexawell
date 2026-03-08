<?php

beforeEach(function () {
    $this->withoutVite();
});

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertSee('background-color: hsl(233 77% 7%);', false);
    $response->assertSee('background-color: hsl(231 30% 95%);', false);
    $response->assertSee('rel="icon" href="/favicon.svg" type="image/svg+xml"', false);
    $response->assertSee('rel="icon" href="/favicon-32x32.png" sizes="32x32" type="image/png"', false);
    $response->assertSee('rel="icon" href="/favicon-16x16.png" sizes="16x16" type="image/png"', false);
    $response->assertSee('rel="shortcut icon" href="/favicon.ico"', false);
    $response->assertSee('rel="apple-touch-icon" href="/apple-touch-icon.png"', false);
});

test('welcome page renders product branding', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Welcome')
    );
});

test('favicon assets exist on disk', function () {
    expect(public_path('favicon.svg'))->toBeFile();
    expect(public_path('favicon-32x32.png'))->toBeFile();
    expect(public_path('favicon-16x16.png'))->toBeFile();
    expect(public_path('favicon.ico'))->toBeFile();
    expect(public_path('apple-touch-icon.png'))->toBeFile();
});
