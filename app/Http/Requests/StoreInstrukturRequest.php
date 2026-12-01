<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInstrukturRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => 'required|string|max:150|regex:/^[\pL\s.,\x27\-]+$/u',
            'bidang_keahlian' => 'required|array|min:1|max:3',
            'bidang_keahlian.*' => 'required|integer|distinct|exists:bidang_keahlian,id',
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama instruktur wajib diisi.',
            'nama.max' => 'Nama instruktur maksimal 150 karakter.',
            'nama.regex' => 'Nama instruktur hanya boleh berisi huruf, spasi, dan tanda . , - \'.',
            'bidang_keahlian.required' => 'Minimal satu bidang keahlian wajib dipilih.',
            'bidang_keahlian.max' => 'Bidang keahlian maksimal 3.',
            'bidang_keahlian.*.distinct' => 'Bidang keahlian tidak boleh sama.',
            'bidang_keahlian.*.exists' => 'Bidang keahlian tidak terdaftar di master data.',
        ];
    }
}
