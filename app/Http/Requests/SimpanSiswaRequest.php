<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanSiswaRequest extends FormRequest
{
    public const KELAS_BY_JENJANG = [
        'SDLB' => ['1', '2', '3', '4', '5', '6'],
        'SMPLB' => ['1', '2', '3'],
        'SMALB' => ['1', '2', '3'],
    ];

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
            'nis' => ['required', 'string', 'max:30', 'unique:siswa,nis,' . $this->route('siswa')?->id],
            'nama' => ['required', 'string', 'max:255'],
            'jenjang' => ['required', 'string', Rule::in(array_keys(self::KELAS_BY_JENJANG))],
            'kelas' => ['required', 'string', Rule::in(self::KELAS_BY_JENJANG[$this->input('jenjang')] ?? [])],
            'jenis_kelamin' => ['nullable', 'string', 'max:20'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'nomor_telepon' => ['nullable', 'string', 'max:15', 'regex:/^[0-9]+$/'],
            'periode_mulai' => ['nullable', 'date'],
            'periode_selesai' => ['nullable', 'date', 'after_or_equal:periode_mulai'],
            'aktif' => ['sometimes', 'boolean'],
        ];
    }
}
