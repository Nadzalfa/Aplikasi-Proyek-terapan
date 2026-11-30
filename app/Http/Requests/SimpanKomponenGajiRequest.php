<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SimpanKomponenGajiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pegawai_id' => ['required', 'exists:pegawai,id'],
            'gaji_pokok' => ['required', 'numeric', 'min:0'],
            'tunjangan_transportasi' => ['required', 'numeric', 'min:0'],
            'tunjangan_bpjs' => ['required', 'numeric', 'min:0'],
            'tunjangan_lain' => ['required', 'numeric', 'min:0'],
            'berlaku_mulai' => ['required', 'date'],
            'berlaku_selesai' => ['nullable', 'date', 'after_or_equal:berlaku_mulai'],
            'aktif' => ['sometimes', 'boolean'],
        ];
    }
}
