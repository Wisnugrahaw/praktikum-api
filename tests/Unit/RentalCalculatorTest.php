<?php

use App\Support\RentalCalculator;

test('menghitung total biaya sewa sesuai durasi dan tarif harian', function (int $days, int $dailyRate, int $expected) {
    expect(RentalCalculator::calculateTotalCost($days, $dailyRate))->toBe($expected);
})->with([
    '3 hari x 5000' => [3, 5000, 15000],
    '1 hari x 7500' => [1, 7500, 7500],
    '30 hari x 1000' => [30, 1000, 30000],
    'tarif gratis' => [5, 0, 0],
]);

test('menggunakan tarif harian default jika tarif tidak diberikan', function () {
    expect(RentalCalculator::calculateTotalCost(4))
        ->toBe(4 * RentalCalculator::DEFAULT_DAILY_RATE)
        ->toBe(20000);
});

test('melempar exception jika durasi sewa kurang dari 1 hari', function (int $days) {
    RentalCalculator::calculateTotalCost($days, 5000);
})->with([0, -1])->throws(InvalidArgumentException::class, 'Durasi sewa minimal 1 hari.');

test('melempar exception jika tarif harian negatif', function () {
    RentalCalculator::calculateTotalCost(2, -1000);
})->throws(InvalidArgumentException::class, 'Tarif harian tidak boleh negatif.');

test('menghitung denda keterlambatan dengan benar', function (int $lateDays, int $expected) {
    expect(RentalCalculator::calculateLateFine($lateDays))->toBe($expected);
})->with([
    'tidak terlambat' => [0, 0],
    'hari negatif' => [-2, 0],
    'terlambat 1 hari' => [1, 2000],
    'terlambat 3 hari' => [3, 6000],
]);

test('memeriksa kepemilikan data penyewaan', function (?int $ownerId, ?int $userId, bool $expected) {
    expect(RentalCalculator::isOwnedBy($ownerId, $userId))->toBe($expected);
})->with([
    'pemilik' => [1, 1, true],
    'bukan pemilik' => [1, 2, false],
    'tanpa owner' => [null, 1, false],
    'tanpa user' => [1, null, false],
]);
