<?php

namespace App\Http\Requests;

use App\Services\DepreciationService;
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

    public function after(): array
    {
        return [
            function ($validator): void {
                if ($validator->errors()->has('period')) {
                    return;
                }

                $minPeriod = app(DepreciationService::class)
                    ->minimumPeriod((int) $this->user()?->tenant_id);

                if ((string) $this->input('period') < $minPeriod) {
                    $validator->errors()->add(
                        'period',
                        'Periode penyusutan tidak boleh mundur dari periode tutup buku terakhir atau sebelum tanggal perolehan aset.'
                    );
                }
            },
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
