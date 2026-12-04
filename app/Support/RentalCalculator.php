<?php

namespace App\Support;

use InvalidArgumentException;

class RentalCalculator
{
    public const DEFAULT_DAILY_RATE = 5000;

    public const LATE_FINE_PER_DAY = 2000;

    /**
     * Calculate the total rental cost for the given duration and daily rate.
     *
     * @throws InvalidArgumentException
     */
    public static function calculateTotalCost(int $days, int $dailyRate = self::DEFAULT_DAILY_RATE): int
    {
        if ($days < 1) {
            throw new InvalidArgumentException('Durasi sewa minimal 1 hari.');
        }

        if ($dailyRate < 0) {
            throw new InvalidArgumentException('Tarif harian tidak boleh negatif.');
        }

        return $days * $dailyRate;
    }

    /**
     * Calculate the late return fine for the given number of late days.
     */
    public static function calculateLateFine(int $lateDays): int
    {
        if ($lateDays <= 0) {
            return 0;
        }

        return $lateDays * self::LATE_FINE_PER_DAY;
    }

    /**
     * Determine whether the given user owns the rental.
     */
    public static function isOwnedBy(?int $ownerId, ?int $userId): bool
    {
        if ($ownerId === null || $userId === null) {
            return false;
        }

        return $ownerId === $userId;
    }
}
