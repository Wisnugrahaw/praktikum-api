<?php

use App\Models\BookRental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('menolak akses daftar penyewaan jika belum login', function () {
    $this->getJson('/api/rentals')
        ->assertStatus(401);
});

test('user dapat membuat data penyewaan buku baru', function () {
    $user = User::factory()->create(['role' => 'user']);
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/rentals', [
        'book_title' => 'Clean Architecture',
        'borrower_name' => 'Wisnu Nugraha',
        'rental_days' => 3,
        'daily_rate' => 5000,
    ]);

    $response->assertStatus(201)
        ->assertJsonPath('data.book_title', 'Clean Architecture')
        ->assertJsonPath('data.total_cost', 15000)
        ->assertJsonPath('data.status', 'borrowed');

    $this->assertDatabaseHas('book_rentals', [
        'user_id' => $user->id,
        'book_title' => 'Clean Architecture',
        'total_cost' => 15000,
    ]);
});

test('validasi gagal 422 jika payload penyewaan kosong atau tidak valid', function () {
    $user = User::factory()->create(['role' => 'user']);
    Sanctum::actingAs($user);

    $this->postJson('/api/rentals', [
        'book_title' => '',
        'borrower_name' => '',
        'rental_days' => 0,
    ])->assertStatus(422)
        ->assertJsonValidationErrors(['book_title', 'borrower_name', 'rental_days']);

    $this->postJson('/api/rentals', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors([
            'book_title' => 'Judul buku wajib diisi.',
            'borrower_name' => 'Nama peminjam wajib diisi.',
            'rental_days' => 'Durasi sewa wajib diisi.',
        ]);

    $this->assertDatabaseCount('book_rentals', 0);
});

test('user hanya melihat daftar penyewaan miliknya sendiri', function () {
    $userA = User::factory()->create(['role' => 'user']);
    $userB = User::factory()->create(['role' => 'user']);

    BookRental::create([
        'user_id' => $userA->id,
        'book_title' => 'Buku Milik A',
        'borrower_name' => 'User A',
        'rental_days' => 2,
        'daily_rate' => 5000,
        'total_cost' => 10000,
        'status' => 'borrowed',
    ]);

    BookRental::create([
        'user_id' => $userB->id,
        'book_title' => 'Buku Milik B',
        'borrower_name' => 'User B',
        'rental_days' => 2,
        'daily_rate' => 5000,
        'total_cost' => 10000,
        'status' => 'borrowed',
    ]);

    Sanctum::actingAs($userA);

    $this->getJson('/api/rentals')
        ->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.book_title', 'Buku Milik A');
});

test('pemilik dapat melihat, mengubah, dan menghapus data penyewaannya', function () {
    $user = User::factory()->create(['role' => 'user']);
    Sanctum::actingAs($user);

    $rental = BookRental::create([
        'user_id' => $user->id,
        'book_title' => 'Design Patterns',
        'borrower_name' => 'Wisnu',
        'rental_days' => 2,
        'daily_rate' => 5000,
        'total_cost' => 10000,
        'status' => 'borrowed',
    ]);

    $this->getJson("/api/rentals/{$rental->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.book_title', 'Design Patterns');

    $this->putJson("/api/rentals/{$rental->id}", [
        'rental_days' => 5,
        'status' => 'returned',
    ])->assertStatus(200)
        ->assertJsonPath('data.total_cost', 25000)
        ->assertJsonPath('data.status', 'returned');

    $this->deleteJson("/api/rentals/{$rental->id}")
        ->assertStatus(200);

    $this->assertDatabaseMissing('book_rentals', ['id' => $rental->id]);
});

test('user lain ditolak 403 saat mencoba melihat, mengubah, atau menghapus data bukan miliknya', function () {
    $owner = User::factory()->create(['role' => 'user']);
    $otherUser = User::factory()->create(['role' => 'user']);

    $rental = BookRental::create([
        'user_id' => $owner->id,
        'book_title' => 'Laravel Up & Running',
        'borrower_name' => 'Owner',
        'rental_days' => 3,
        'daily_rate' => 5000,
        'total_cost' => 15000,
        'status' => 'borrowed',
    ]);

    Sanctum::actingAs($otherUser);

    $this->getJson("/api/rentals/{$rental->id}")->assertStatus(403);
    $this->putJson("/api/rentals/{$rental->id}", ['status' => 'returned'])->assertStatus(403);
    $this->deleteJson("/api/rentals/{$rental->id}")->assertStatus(403);

    $this->assertDatabaseHas('book_rentals', [
        'id' => $rental->id,
        'status' => 'borrowed',
    ]);
});

test('admin dapat melihat dan menghapus data penyewaan milik user lain', function () {
    $owner = User::factory()->create(['role' => 'user']);
    $admin = User::factory()->create(['role' => 'admin']);

    $rental = BookRental::create([
        'user_id' => $owner->id,
        'book_title' => 'Refactoring',
        'borrower_name' => 'Owner',
        'rental_days' => 4,
        'daily_rate' => 5000,
        'total_cost' => 20000,
        'status' => 'borrowed',
    ]);

    Sanctum::actingAs($admin);

    $this->getJson('/api/rentals')
        ->assertStatus(200)
        ->assertJsonCount(1, 'data');

    $this->deleteJson("/api/rentals/{$rental->id}")
        ->assertStatus(200);

    $this->assertDatabaseMissing('book_rentals', ['id' => $rental->id]);
});
