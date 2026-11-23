<?php

use App\Models\User;

test('redirects root url to admin login page for guests', function () {
    $response = $this->get('/');

    $response->assertRedirect('/admin/login');
});

test('redirects root url to admin dashboard for authenticated users', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get('/');

    $response->assertRedirect('/admin');
});
