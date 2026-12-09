<?php

namespace App\Http\Requests\OrderPayment;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id_meja' => ['nullable', 'integer', 'min:1'],
            'metode_bayar' => ['required', 'string', Rule::in([Order::METODE_QRIS, Order::METODE_TUNAI])],
            'nama_pembeli' => ['nullable', 'string', 'max:100'],
            'nomor_hp_pembeli' => ['nullable', 'string', 'max:20'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'catatan_tenant' => ['nullable', 'array'],
            'catatan_tenant.*' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.id_menu' => ['required_with:items', 'integer', 'min:1'],
            'items.*.qty' => ['required_with:items', 'integer', 'min:1', 'max:99'],
            'items.*.catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'metode_bayar.required' => 'Metode pembayaran wajib dipilih (qris atau tunai).',
            'metode_bayar.in' => 'Metode pembayaran harus qris atau tunai.',
            'items.array' => 'Format daftar item tidak valid.',
            'items.min' => 'Minimal harus ada 1 item pesanan.',
            'items.*.id_menu.required_with' => 'Setiap item wajib mencantumkan id_menu.',
            'items.*.qty.min' => 'Kuantitas item minimal 1.',
            'items.*.qty.max' => 'Kuantitas item maksimal 99 per menu.',
        ];
    }
}
