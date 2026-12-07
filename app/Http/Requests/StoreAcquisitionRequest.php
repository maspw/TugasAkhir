<?php

namespace App\Http\Requests;

use App\Models\Acquisition;
use Illuminate\Contracts\Validation\Validator;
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
        $requiresValuation = fn () => in_array(
            $this->input('source_type'),
            [Acquisition::SOURCE_GRANT, Acquisition::SOURCE_GIFT],
            true
        );

        return [
            'source_type' => ['required', Rule::in(Acquisition::SOURCES)],
            'invoice_no'  => ['nullable', 'string', 'max:100'],
            'vendor_name' => ['required', 'string', 'max:255'],
            'acquisition_date' => ['required', 'date'],

            'valuation_basis' => [
                'nullable',
                Rule::in(['appraisal', 'market_price']),
                Rule::requiredIf($requiresValuation),
            ],
            'valuation_reference' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf($requiresValuation),
            ],
            'reference_document_no' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn () => $this->input('source_type') === Acquisition::SOURCE_GRANT),
            ],

            // Biaya langsung wajib sudah masuk unit_cost per item.
            'shipping_cost'     => ['prohibited'],
            'freight_cost'      => ['prohibited'],
            'installation_cost' => ['prohibited'],
            'direct_cost'       => ['prohibited'],
            'other_cost'        => ['prohibited'],

            // Diturunkan oleh sistem dari source_type.
            'total_amount'   => ['prohibited'],
            'payment_status' => ['prohibited'],

            'items'   => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', Rule::in(['fixed_asset', 'consumable'])],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.category_id' => [
                'nullable',
                'integer',
                Rule::exists('asset_categories', 'category_id')->where('tenant_id', $tenantId),
            ],
            'items.*.quantity'      => ['required', 'integer', 'min:1'],
            'items.*.unit_cost'     => ['required', 'numeric', 'gt:0'],
            'items.*.converted_qty' => ['nullable', 'integer', 'min:1'],
            'items.*.residual_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.depreciation_method' => [
                'nullable',
                Rule::in(['straight_line', 'declining_balance']),
            ],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach ((array) $this->input('items', []) as $index => $item) {
                if (($item['item_type'] ?? null) === 'fixed_asset' && empty($item['category_id'])) {
                    $validator->errors()->add(
                        "items.{$index}.category_id",
                        'Kategori aset wajib dipilih untuk item aset tetap.'
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'source_type.required' => 'Sumber perolehan wajib dipilih.',
            'source_type.in'       => 'Sumber perolehan tidak valid.',
            'vendor_name.required' => 'Nama vendor / pemberi hibah wajib diisi.',
            'acquisition_date.required' => 'Tanggal perolehan wajib diisi.',
            'valuation_basis.required' => 'Dasar penilaian wajib diisi untuk hibah/sumbangan.',
            'valuation_basis.in'       => 'Dasar penilaian harus appraisal atau market_price.',
            'valuation_reference.required' => 'Referensi penilaian wajib diisi untuk hibah/sumbangan.',
            'reference_document_no.required' => 'Nomor dokumen referensi wajib diisi untuk hibah.',
            'items.required' => 'Minimal satu item perolehan wajib diisi.',
            'items.*.item_name.required' => 'Nama item wajib diisi.',
            'items.*.quantity.required'  => 'Jumlah item wajib diisi.',
            'items.*.quantity.min'       => 'Jumlah item minimal 1.',
            'items.*.unit_cost.required' => 'Harga satuan wajib diisi.',
            'items.*.unit_cost.gt'       => 'Harga satuan harus lebih besar dari 0.',
            'shipping_cost.prohibited'     => 'Ongkos kirim harus dimasukkan ke harga satuan per item.',
            'freight_cost.prohibited'      => 'Ongkos angkut harus dimasukkan ke harga satuan per item.',
            'installation_cost.prohibited' => 'Biaya instalasi harus dimasukkan ke harga satuan per item.',
            'direct_cost.prohibited'       => 'Biaya langsung harus dimasukkan ke harga satuan per item.',
            'other_cost.prohibited'        => 'Biaya tambahan harus dimasukkan ke harga satuan per item.',
            'total_amount.prohibited'      => 'Total dihitung otomatis oleh sistem.',
            'payment_status.prohibited'    => 'Status pembayaran ditentukan sistem dari sumber perolehan.',
        ];
    }
}
