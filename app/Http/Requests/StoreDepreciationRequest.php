<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDepreciationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'period' => ['required', 'date_format:Y-m'],
        ];
    }

    public function messages(): array
    {
        return [
            'period.required'    => 'Periode penyusutan wajib dipilih.',
            'period.date_format' => 'Format periode harus YYYY-MM (contoh: 2026-12).',
        ];
    }
}
