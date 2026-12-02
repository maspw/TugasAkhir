<?php

namespace App\Http\Requests;

use App\Models\Asset;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePostAcquisitionCostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $tenantId = auth()->user()?->tenant_id;

        return [
            'asset_id' => [
                'required',
                'integer',
                Rule::exists('assets', 'asset_id')
                    ->where('tenant_id', $tenantId)
                    ->where('status', 'active'),
            ],
            'transaction_date' => ['required', 'date'],
            'cost_type'        => ['required', Rule::in(['opex', 'capex'])],
            'amount'           => ['required', 'numeric', 'min:1'],
            'description'      => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * Tanggal transaksi tidak boleh mendahului tanggal perolehan aset terpilih.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $asset = Asset::find($this->input('asset_id'));

                if (! $asset) {
                    return;
                }

                if (Carbon::parse($this->input('transaction_date'))->lt($asset->acquisition_date)) {
                    $validator->errors()->add(
                        'transaction_date',
                        'Tanggal transaksi tidak boleh sebelum tanggal perolehan aset (' .
                        $asset->acquisition_date->format('d/m/Y') . ').'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'asset_id.required' => 'Aset wajib dipilih.',
            'asset_id.exists'   => 'Aset tidak ditemukan, bukan milik tenant Anda, atau tidak berstatus aktif.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_date.date'     => 'Format tanggal transaksi tidak valid.',
            'cost_type.required' => 'Jenis pengeluaran wajib dipilih.',
            'cost_type.in'       => 'Jenis pengeluaran harus OpEx atau CapEx.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.numeric'  => 'Nominal pengeluaran harus berupa angka.',
            'amount.min'      => 'Nominal pengeluaran minimal Rp 1.',
            'description.required' => 'Deskripsi pekerjaan / pengeluaran wajib diisi.',
            'description.max'      => 'Deskripsi maksimal 1000 karakter.',
        ];
    }
}
