<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVendorPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'acquisition_id' => [
                'required',
                'integer',
                Rule::exists('acquisitions', 'acquisition_id')
                    ->where('tenant_id', auth()->user()?->tenant_id),
            ],
            'payment_date' => ['required', 'date'],
            'amount'       => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'acquisition_id.required' => 'Faktur wajib dipilih.',
            'acquisition_id.exists'   => 'Faktur tidak ditemukan atau bukan milik tenant Anda.',
            'payment_date.required'   => 'Tanggal pembayaran wajib diisi.',
            'payment_date.date'       => 'Format tanggal pembayaran tidak valid.',
            'amount.required'         => 'Nominal pembayaran wajib diisi.',
            'amount.numeric'          => 'Nominal pembayaran harus berupa angka.',
            'amount.gt'               => 'Nominal pembayaran harus lebih besar dari Rp 0.',
        ];
    }
}
