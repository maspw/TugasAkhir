<?php

namespace App\Http\Requests;

use App\Models\Acquisition;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;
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
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'amount'       => ['required', 'numeric', 'gt:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $acquisition = Acquisition::withoutGlobalScopes()
                    ->where('tenant_id', auth()->user()?->tenant_id)
                    ->where('acquisition_id', $this->input('acquisition_id'))
                    ->first();

                if (! $acquisition || ! $acquisition->acquisition_date) {
                    return;
                }

                $paymentDate = Carbon::parse($this->input('payment_date'))->startOfDay();
                $acqDate = $acquisition->acquisition_date->copy()->startOfDay();

                if ($paymentDate->lt($acqDate)) {
                    $validator->errors()->add(
                        'payment_date',
                        'Tanggal pembayaran tidak boleh lebih awal dari tanggal perolehan faktur (' . $acqDate->format('d/m/Y') . ').'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'acquisition_id.required'       => 'Faktur wajib dipilih.',
            'acquisition_id.exists'         => 'Faktur tidak ditemukan atau bukan milik tenant Anda.',
            'payment_date.required'         => 'Tanggal pembayaran wajib diisi.',
            'payment_date.date'             => 'Format tanggal pembayaran tidak valid.',
            'payment_date.before_or_equal'  => 'Tanggal pembayaran tidak boleh melebihi tanggal hari ini.',
            'amount.required'               => 'Nominal pembayaran wajib diisi.',
            'amount.numeric'                => 'Nominal pembayaran harus berupa angka.',
            'amount.gt'                     => 'Nominal pembayaran harus lebih besar dari Rp 0.',
        ];
    }
}
