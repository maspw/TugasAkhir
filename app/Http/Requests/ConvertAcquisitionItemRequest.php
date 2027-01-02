<?php

namespace App\Http\Requests;

use App\Models\AcquisitionItem;
use App\Services\AcquisitionConversionService;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\Validator;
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
        /** @var AcquisitionItem|null $item */
        $item = $this->route('acquisitionItem');
        $isFixedAsset = $item instanceof AcquisitionItem && $item->isFixedAsset();

        return [
            'quantity' => ['required', 'integer', 'min:1'],
            'conversion_date' => [
                $isFixedAsset ? 'required' : 'nullable',
                'date',
                'before_or_equal:today',
            ],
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

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var AcquisitionItem|null $item */
                $item = $this->route('acquisitionItem');
                if (! $item instanceof AcquisitionItem || ! $item->isFixedAsset()) {
                    return;
                }

                $item->loadMissing('acquisition');
                $acqDate = $item->acquisition?->acquisition_date;
                $convInput = $this->input('conversion_date');

                if ($acqDate && $convInput && Carbon::parse($convInput)->startOfDay()->lt($acqDate->copy()->startOfDay())) {
                    $validator->errors()->add(
                        'conversion_date',
                        'Tanggal konversi tidak boleh lebih awal dari tanggal akuisisi (' . $acqDate->format('d/m/Y') . ').'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.required'                  => 'Jumlah unit yang dikonversi wajib diisi.',
            'quantity.min'                       => 'Jumlah unit yang dikonversi minimal 1.',
            'conversion_date.required'           => 'Tanggal konversi aset wajib diisi.',
            'conversion_date.date'               => 'Format tanggal konversi tidak valid.',
            'conversion_date.before_or_equal'    => 'Tanggal konversi tidak boleh melebihi tanggal hari ini.',
            'condition.required'                 => 'Kondisi aset wajib dipilih.',
            'condition.in'                       => 'Kondisi aset harus baru atau bekas.',
            'useful_life_months.prohibited_unless' => 'Override umur ekonomis hanya diizinkan untuk kondisi bekas.',
            'useful_life_reason.required_with'   => 'Alasan wajib diisi saat mengubah umur ekonomis aset bekas.',
            'useful_life_months.max'             => 'Umur ekonomis maksimal 600 bulan.',
        ];
    }
}
