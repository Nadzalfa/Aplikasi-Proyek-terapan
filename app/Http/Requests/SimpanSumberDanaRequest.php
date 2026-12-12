<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SimpanSumberDanaRequest extends FormRequest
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
            'jenis' => ['required', 'in:Dana BOS,Donatur'],
            'nama' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'metode_pembayaran' => ['nullable', 'in:Cash,Transfer'],
            'nama_bank' => ['required_if:metode_pembayaran,Transfer', 'nullable', 'string', 'max:100'],
            'nomor_rekening' => ['required_if:metode_pembayaran,Transfer', 'nullable', 'string', 'max:50'],
            'bukti_transfer' => [
                $this->routeIs('sumber-dana.store') ? 'required_if:metode_pembayaran,Transfer' : 'nullable',
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
            'aktif' => ['sometimes', 'boolean'],
        ];
    }
}
