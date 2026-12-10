<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImportLegacyAssetsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check()
            && in_array(auth()->user()->role, ['admin', 'staff_aset'], true);
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'File impor wajib dipilih.',
            'file.file'     => 'Upload tidak valid.',
            'file.max'      => 'Ukuran file maksimal 10 MB.',
        ];
    }
}
