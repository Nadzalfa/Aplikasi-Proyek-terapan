<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SimpanKasMasukRequest extends FormRequest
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
            'jenis_sumber' => [
                'required',
                $this->routeIs('pembayaran-spp.store') ? 'in:SPP' : 'in:SPP,Dana BOS,Donatur',
            ],
            'siswa_id' => ['required_if:jenis_sumber,SPP', 'nullable', 'exists:siswa,id'],
            'periode_spp' => ['required_if:jenis_sumber,SPP', 'nullable', 'date_format:Y-m-d'],
            'sumber_dana_id' => ['required_unless:jenis_sumber,SPP', 'nullable', 'exists:sumber_dana,id'],
            'tanggal' => ['required', 'date'],
            'nominal' => ['required_unless:jenis_sumber,SPP', 'nullable', 'numeric', 'gt:0'],
            'metode_pembayaran' => ['nullable', 'in:Cash,Transfer'],
            'nama_bank' => ['nullable', 'string', 'max:100'],
            'nomor_rekening' => ['nullable', 'string', 'max:50'],
            'bukti_transfer' => ['required_if:metode_pembayaran,Transfer', 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }
}
