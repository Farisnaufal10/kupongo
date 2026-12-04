<?php

namespace App\Http\Requests\Tenant;

use Illuminate\Foundation\Http\FormRequest;

class SaveMenuRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'nama_menu' => ['required', 'string', 'max:150'],
            'kategori' => ['nullable', 'string', 'max:50'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'harga' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['sometimes', 'boolean', 'prohibits:foto'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'nama_menu.max' => 'Nama menu maksimal 150 karakter.',
            'kategori.max' => 'Kategori maksimal 50 karakter.',
            'deskripsi.max' => 'Deskripsi maksimal 5.000 karakter.',
            'harga.*' => 'Masukkan harga antara 0 dan 9.999.999.999,99 dengan paling banyak dua angka desimal.',
            'foto.*' => 'Pilih foto JPG, PNG, atau WebP berukuran maksimal 2 MB.',
            'hapus_foto.*' => 'Pilih salah satu tindakan untuk foto.',
        ];
    }
}
