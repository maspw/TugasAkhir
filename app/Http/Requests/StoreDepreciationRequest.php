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

                $tenantId = (int) $this->user()?->tenant_id;
                $period = (string) $this->input('period');
                $minPeriod = app(DepreciationService::class)->minimumPeriod($tenantId);
                $alreadyPosted = app(\App\Services\PeriodLockService::class)->isDepreciationPeriodPosted($tenantId, $period);

                if ($alreadyPosted || $period < $minPeriod) {
                    $validator->errors()->add(
                        'period',
                        'Periode penyusutan ini sudah diposting / terkunci atau tidak boleh mundur dari periode penyusutan sebelumnya.'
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
