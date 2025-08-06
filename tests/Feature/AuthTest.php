<?php

use App\Models\User;

test('user can register', function () {
    $response = $this->postJson('/api/auth/register', [
        'name' => 'Test User',
        'email' => 'test'.time().'@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'user',
            'token',
        ]);
});

test('user can login', function () {
    $user = User::factory()->create([
        'email' => 'login'.time().'@example.com',
        'password' => bcrypt('password'),
    ]);

    $response = $this->postJson('/api/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'message',
            'user',
            'token',
        ]);
});

test('user can access protected route with token', function () {
    $user = User::factory()->create();
    $token = auth()->login($user);

    $response = $this->withHeaders([
        'Authorization' => 'Bearer '.$token,
    ])->getJson('/api/auth/me');

    $response->assertStatus(200)
        ->assertJsonStructure(['user']);
});
