<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;

it('registers a new user', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(201);
    $response->assertJsonPath('user.name', 'Jane Doe');
    $response->assertJsonPath('user.email', 'jane@example.com');

    $this->assertDatabaseHas('users', [
        'email' => 'jane@example.com',
        'role' => UserRole::Tenant->value,
    ]);
});

it('rejects registration with missing fields', function () {
    $response = $this->postJson('/api/register', []);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['name', 'email', 'password']);
});

it('rejects registration with duplicate email', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $response = $this->postJson('/api/register', [
        'name' => 'Another User',
        'email' => 'taken@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors(['email']);
});

it('logs in with valid credentials', function () {
    User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('secret123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'test@example.com',
        'password' => 'secret123',
    ]);

    $response->assertOk();
    $response->assertJsonPath('user.email', 'test@example.com');
});

it('rejects login with invalid credentials', function () {
    User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('secret123'),
    ]);

    $response = $this->postJson('/api/login', [
        'email' => 'test@example.com',
        'password' => 'wrongpassword',
    ]);

    $response->assertStatus(401);
    $response->assertJsonPath('message', 'Invalid credentials.');
});

it('logs out authenticated user', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->postJson('/api/logout');

    $response->assertOk();
    $response->assertJsonPath('message', 'Logged out.');
});

it('returns authenticated user', function () {
    $user = User::factory()->create([
        'name' => 'Auth User',
        'email' => 'auth@example.com',
    ]);

    $response = $this->actingAs($user)->getJson('/api/user');

    $response->assertOk();
    $response->assertJsonPath('user.name', 'Auth User');
    $response->assertJsonPath('user.email', 'auth@example.com');
});

it('rejects unauthenticated access to user endpoint', function () {
    $response = $this->getJson('/api/user');

    $response->assertStatus(401);
});
