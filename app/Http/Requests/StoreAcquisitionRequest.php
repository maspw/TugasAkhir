<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAcquisitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $tenantId = auth()->user()?->tenant_id;

        return [
            'asset_name' => ['required', 'string', 'max:255'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('asset_categories', 'category_id')->where('tenant_id', $tenantId),
            ],
            'acquisition_date' => ['required', 'date'],
            'acquisition_cost' => ['required', 'numeric', 'gt:0'],
            'residual_value' => ['nullable', 'numeric', 'min:0', 'lte:acquisition_cost'],
            'depreciation_method' => ['nullable', Rule::in(['straight_line', 'declining_balance'])],
            'vendor_name' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', Rule::in(['tunai', 'kredit', 'hibah'])],
        ];
    }

    public function messages(): array
    {
        return [
            'asset_name.required' => 'Nama aset wajib diisi.',
            'category_id.required' => 'Kategori aset wajib dipilih.',
            'category_id.exists' => 'Kategori aset tidak valid untuk tenant ini.',
            'acquisition_date.required' => 'Tanggal perolehan wajib diisi.',
            'acquisition_cost.required' => 'Harga perolehan wajib diisi.',
            'acquisition_cost.gt' => 'Harga perolehan harus lebih besar dari Rp 0.',
            'vendor_name.required' => 'Nama vendor / pemasok wajib diisi.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
        ];
    }
}
