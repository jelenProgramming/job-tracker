<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('a user can register and receives a token', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'secret123',
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);

    $this->assertDatabaseHas('users', [
        'email' => 'ada@example.com',
        'name' => 'Ada Lovelace',
    ]);
});

test('registration requires a unique email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->postJson('/api/register', [
        'name' => 'Someone Else',
        'email' => 'taken@example.com',
        'password' => 'secret123',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors('email');
});

test('a user can log in with correct credentials and receives a token', function () {
    User::factory()->create([
        'email' => 'ada@example.com',
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'secret123',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);
});

test('login fails with the wrong password', function () {
    User::factory()->create([
        'email' => 'ada@example.com',
        'password' => Hash::make('secret123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'ada@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors('email');
});
