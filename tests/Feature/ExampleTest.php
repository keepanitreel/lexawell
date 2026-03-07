<?php

beforeEach(function () {
    $this->withoutVite();
});

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertSee('background-color: hsl(233 77% 7%);', false);
    $response->assertSee('background-color: hsl(231 30% 95%);', false);
});

test('welcome page renders product branding', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Welcome')
    );
});
