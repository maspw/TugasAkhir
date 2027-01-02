<?php

namespace App\Http\Requests;

use App\Services\DepreciationService;
use App\Services\PeriodLockService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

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

                try {
                    app(PeriodLockService::class)->ensureDepreciationPeriodAvailable($tenantId, $period, $minPeriod);
                } catch (ValidationException $e) {
                    foreach ($e->errors() as $field => $messages) {
                        foreach ($messages as $message) {
                            $validator->errors()->add($field, $message);
                        }
                    }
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
