<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransaksiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|integer|min:1',
            'tanggal' => 'required|date',
            'bentuk' => 'required|string|max:50',
            'deskripsi' => 'required|string|max:1000',
            'kategori' => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Kolom :attribute wajib diisi.',
            'jenis.in' => 'Jenis harus masuk atau keluar.',
            'jumlah.integer' => 'Jumlah harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah minimal 1.',
            'tanggal.date' => 'Tanggal tidak valid.',
            'max' => 'Kolom :attribute terlalu panjang.',
        ];
    }
}
