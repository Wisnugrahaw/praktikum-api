<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('register dengan data valid berhasil membuat user baru', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Wisnu Nugraha',
        'email' => 'wisnu@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('message', 'User created successfully')
        ->assertJsonPath('user.email', 'wisnu@example.com')
        ->assertJsonMissingPath('user.password');

    $this->assertDatabaseHas('users', [
        'name' => 'Wisnu Nugraha',
        'email' => 'wisnu@example.com',
    ]);
});

test('register dengan data tidak valid gagal 422', function () {
    User::factory()->create(['email' => 'terpakai@example.com']);

    $this->postJson('/api/register', [
        'name' => '',
        'email' => 'terpakai@example.com',
        'password' => 'short',
        'password_confirmation' => 'beda',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email', 'password']);
});

test('login dengan kredensial valid mode manage mengembalikan token dan abilities', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password123',
        'mode' => 'manage',
    ])->assertStatus(200)
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('abilities', ['blogs:read', 'blogs:update', 'blogs:create', 'blogs:delete'])
        ->assertJsonStructure(['token_type', 'token', 'abilities']);

    $this->assertDatabaseHas('personal_access_tokens', [
        'tokenable_id' => $user->id,
        'name' => 'blog-manage',
    ]);
});

test('login dengan kredensial salah gagal 422', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password-salah',
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['email']);

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

test('akses profile dan logout dengan bearer token berhasil serta token terhapus', function () {
    $user = User::factory()->create(['name' => 'Wisnu']);
    $token = $user->createToken('blog-read', ['blogs:read']);

    $this->withToken($token->plainTextToken)
        ->getJson('/api/profile')
        ->assertStatus(200)
        ->assertJsonPath('message', 'User Wisnu');

    $this->withToken($token->plainTextToken)
        ->postJson('/api/logout')
        ->assertStatus(200)
        ->assertJsonPath('message', 'Logout');

    $this->assertDatabaseMissing('personal_access_tokens', [
        'id' => $token->accessToken->id,
    ]);
});

test('akses profile tanpa token ditolak 401', function () {
    $this->getJson('/api/profile')->assertStatus(401);
});
