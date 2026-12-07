<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransferKasBankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kunci_permohonan' => ['required', 'uuid', Rule::unique('transaksi_transfer_kas_bank', 'kunci_permohonan')],
            'tanggal_transfer' => ['required', 'date'],
            'kode_akun_sumber' => ['required', Rule::in(['101', '102'])],
            'kode_akun_tujuan' => ['required', 'different:kode_akun_sumber', Rule::in(['101', '102'])],
            'nominal_transfer' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kunci_permohonan.unique' => 'Transfer ini sudah pernah dikirim.',
            'kode_akun_tujuan.different' => 'Akun sumber dan tujuan harus berbeda.',
            'nominal_transfer.gt' => 'Nominal transfer harus lebih besar dari nol.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $amount = $this->input('nominal_transfer');
        if (is_string($amount) && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $amount)) {
            $this->merge(['nominal_transfer' => str_replace('.', '', $amount)]);
        }
    }
}
