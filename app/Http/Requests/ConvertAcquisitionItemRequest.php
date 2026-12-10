<?php

namespace App\Http\Requests;

use App\Services\AcquisitionConversionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConvertAcquisitionItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1'],
            'condition' => [
                'required',
                Rule::in([
                    AcquisitionConversionService::CONDITION_NEW,
                    AcquisitionConversionService::CONDITION_USED,
                ]),
            ],
            'depreciation_method' => [
                'nullable',
                Rule::in(['straight_line', 'declining_balance']),
            ],
            'useful_life_months' => [
                'nullable',
                'integer',
                'min:1',
                'max:600',
                'prohibited_unless:condition,' . AcquisitionConversionService::CONDITION_USED,
            ],
            'useful_life_reason' => [
                'nullable',
                'string',
                'max:500',
                'required_with:useful_life_months',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.required' => 'Jumlah unit yang dikonversi wajib diisi.',
            'quantity.min'      => 'Jumlah unit yang dikonversi minimal 1.',
            'condition.required' => 'Kondisi aset wajib dipilih.',
            'condition.in'       => 'Kondisi aset harus baru atau bekas.',
            'useful_life_months.prohibited_unless' => 'Override umur ekonomis hanya diizinkan untuk kondisi bekas.',
            'useful_life_reason.required_with'     => 'Alasan wajib diisi saat mengubah umur ekonomis aset bekas.',
            'useful_life_months.max' => 'Umur ekonomis maksimal 600 bulan.',
        ];
    }
}
