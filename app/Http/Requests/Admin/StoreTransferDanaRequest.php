<?php

namespace App\Http\Requests\Admin;

use App\Models\Coa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransferDanaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $validCashBankId = Rule::exists('coa', 'id_coa')
            ->where(fn ($query) => $query->whereIn('kode_coa', Coa::CASH_BANK_CODES)->where('is_active', true));

        return [
            'kunci_permohonan' => ['nullable', 'uuid', Rule::unique('transfer_dana', 'kunci_permohonan')],
            'tanggal_transfer' => ['required', 'date'],
            'akun_asal_id' => ['required', 'integer', $validCashBankId],
            'akun_tujuan_id' => ['required', 'integer', 'different:akun_asal_id', $validCashBankId],
            'nominal' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'bukti_transaksi' => ['nullable', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kunci_permohonan.unique' => 'Transfer dana ini sudah pernah dikirim.',
            'akun_asal_id.required' => 'Akun asal wajib dipilih.',
            'akun_asal_id.exists' => 'Akun asal harus berupa Kas Tunai (101) atau Bank Operasional (102).',
            'akun_tujuan_id.required' => 'Akun tujuan wajib dipilih.',
            'akun_tujuan_id.different' => 'Akun asal dan akun tujuan harus berbeda.',
            'akun_tujuan_id.exists' => 'Akun tujuan harus berupa Kas Tunai (101) atau Bank Operasional (102).',
            'nominal.required' => 'Nominal transfer wajib diisi.',
            'nominal.gt' => 'Nominal transfer harus lebih besar dari nol.',
            'bukti_transaksi.mimes' => 'Bukti transaksi harus berformat PNG, JPG, JPEG, atau PDF.',
            'bukti_transaksi.max' => 'Ukuran bukti transaksi maksimal 5 MB.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        $amount = $this->input('nominal');
        if (is_string($amount) && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $amount)) {
            $merge['nominal'] = str_replace('.', '', $amount);
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }
}
