<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBookRentalRequest;
use App\Http\Requests\Api\UpdateBookRentalRequest;
use App\Models\BookRental;
use App\Support\RentalCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookRentalController extends Controller
{
    /**
     * Display a listing of rentals. Admins see all rentals, other users only their own.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = BookRental::with('user:id,name');

        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }

        return response()->json([
            'message' => 'Daftar penyewaan buku berhasil ditampilkan.',
            'data' => $query->latest()->get(),
        ]);
    }

    /**
     * Store a newly created rental.
     */
    public function store(StoreBookRentalRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $dailyRate = $validated['daily_rate'] ?? RentalCalculator::DEFAULT_DAILY_RATE;

        $rental = BookRental::create([
            'user_id' => $request->user()->id,
            'book_title' => $validated['book_title'],
            'borrower_name' => $validated['borrower_name'],
            'rental_days' => $validated['rental_days'],
            'daily_rate' => $dailyRate,
            'total_cost' => RentalCalculator::calculateTotalCost($validated['rental_days'], $dailyRate),
            'status' => 'borrowed',
        ]);

        return response()->json([
            'message' => 'Data penyewaan buku berhasil dibuat.',
            'data' => $rental,
        ], 201);
    }

    /**
     * Display the specified rental.
     */
    public function show(Request $request, BookRental $rental): JsonResponse
    {
        if (! $this->canAccess($request, $rental)) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin mengakses data ini.',
            ], 403);
        }

        return response()->json([
            'message' => 'Detail penyewaan buku berhasil ditampilkan.',
            'data' => $rental->load('user:id,name'),
        ]);
    }

    /**
     * Update the specified rental and recalculate its total cost.
     */
    public function update(UpdateBookRentalRequest $request, BookRental $rental): JsonResponse
    {
        if (! $this->canAccess($request, $rental)) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin mengubah data ini.',
            ], 403);
        }

        $validated = $request->validated();
        $rentalDays = $validated['rental_days'] ?? $rental->rental_days;
        $dailyRate = $validated['daily_rate'] ?? $rental->daily_rate;

        $validated['total_cost'] = RentalCalculator::calculateTotalCost($rentalDays, $dailyRate);

        $rental->update($validated);

        return response()->json([
            'message' => 'Data penyewaan buku berhasil diperbarui.',
            'data' => $rental->fresh(),
        ]);
    }

    /**
     * Remove the specified rental.
     */
    public function destroy(Request $request, BookRental $rental): JsonResponse
    {
        if (! $this->canAccess($request, $rental)) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin menghapus data ini.',
            ], 403);
        }

        $rental->delete();

        return response()->json([
            'message' => 'Data penyewaan buku berhasil dihapus.',
        ]);
    }

    /**
     * Determine whether the authenticated user may access the rental (admin or owner).
     */
    private function canAccess(Request $request, BookRental $rental): bool
    {
        $user = $request->user();

        return $user->role === 'admin'
            || RentalCalculator::isOwnedBy($rental->user_id, $user->id);
    }
}
