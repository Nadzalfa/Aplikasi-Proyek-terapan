<?php

namespace App\Http\Requests;

use App\Services\NomorIndukPegawaiService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanPegawaiRequest extends FormRequest
{
    public const BANK_OPTIONS = [
        'BCA',
        'BRI',
        'BNI',
        'Bank Mandiri',
        'BTN',
        'BSI',
        'CIMB Niaga',
        'Bank Danamon',
    ];

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'metode_pembayaran' => $this->input('metode_pembayaran', 'Cash'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $bankDiizinkan = self::BANK_OPTIONS;
        $pegawai = $this->route('pegawai');
        if ($pegawai?->nama_bank && ! in_array($pegawai->nama_bank, $bankDiizinkan, true)) {
            $bankDiizinkan[] = $pegawai->nama_bank;
        }

        return [
            'nama' => ['required', 'string', 'max:255'],
            'jabatan' => ['required', Rule::in(array_keys(NomorIndukPegawaiService::PREFIX_NIP))],
            'metode_pembayaran' => ['required', Rule::in(['Cash', 'Transfer'])],
            'nomor_rekening' => ['exclude_unless:metode_pembayaran,Transfer', 'required', 'string', 'max:50'],
            'nama_bank' => ['exclude_unless:metode_pembayaran,Transfer', 'required', 'string', 'max:50', Rule::in($bankDiizinkan)],
            'periode_mulai' => ['nullable', 'date'],
            'periode_selesai' => ['nullable', 'date', 'after_or_equal:periode_mulai'],
            'aktif' => ['sometimes', 'boolean'],
        ];
    }
}
