<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBookRentalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'book_title' => ['sometimes', 'required', 'string', 'min:3', 'max:255'],
            'borrower_name' => ['sometimes', 'required', 'string', 'min:3', 'max:100'],
            'rental_days' => ['sometimes', 'required', 'integer', 'min:1', 'max:30'],
            'daily_rate' => ['sometimes', 'integer', 'min:1000'],
            'status' => ['sometimes', 'required', 'in:borrowed,returned'],
        ];
    }

    /**
     * Get the custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'book_title.required' => 'Judul buku wajib diisi.',
            'book_title.string' => 'Judul buku harus berupa teks.',
            'book_title.min' => 'Judul buku minimal 3 karakter.',
            'book_title.max' => 'Judul buku maksimal 255 karakter.',
            'borrower_name.required' => 'Nama peminjam wajib diisi.',
            'borrower_name.string' => 'Nama peminjam harus berupa teks.',
            'borrower_name.min' => 'Nama peminjam minimal 3 karakter.',
            'borrower_name.max' => 'Nama peminjam maksimal 100 karakter.',
            'rental_days.required' => 'Durasi sewa wajib diisi.',
            'rental_days.integer' => 'Durasi sewa harus berupa angka bulat.',
            'rental_days.min' => 'Durasi sewa minimal 1 hari.',
            'rental_days.max' => 'Durasi sewa maksimal 30 hari.',
            'daily_rate.integer' => 'Tarif harian harus berupa angka bulat.',
            'daily_rate.min' => 'Tarif harian minimal Rp1.000.',
            'status.required' => 'Status wajib diisi.',
            'status.in' => 'Status hanya boleh borrowed atau returned.',
        ];
    }
}
