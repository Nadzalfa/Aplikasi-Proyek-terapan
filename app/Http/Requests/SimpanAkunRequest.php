<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SimpanAkunRequest extends FormRequest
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
            'kode' => ['required', 'string', 'max:20', 'unique:akun,kode,' . $this->route('akun')?->id],
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', 'in:aset,kewajiban,ekuitas,pendapatan,beban'],
            'posisi_normal' => ['required', 'in:debit,kredit'],
            'aktif' => ['sometimes', 'boolean'],
            'induk_akun_id' => ['nullable', 'exists:akun,id'],
        ];
    }
}
