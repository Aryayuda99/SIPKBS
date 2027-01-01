<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $activeCashBank = [
            'required',
            Rule::in(['101', '102']),
            Rule::exists('coa', 'kode_coa')->where(fn ($query) => $query->where('is_active', true)),
        ];

        return [
            'pekerjaan_id' => ['required', 'integer', 'exists:pekerjaan,id_pekerjaan'],
            'tanggal_pembayaran' => ['required', 'date'],
            'nominal_pembayaran' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'metode_pembayaran' => ['required', Rule::in(['Tunai', 'Transfer'])],
            'kode_akun_penerimaan' => $activeCashBank,
            'kode_akun_biaya' => $activeCashBank,
            'bukti_pembayaran' => ['nullable', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:5120'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        $amount = $this->input('nominal_pembayaran');
        if (is_string($amount) && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $amount)) {
            $merge['nominal_pembayaran'] = str_replace('.', '', $amount);
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pekerjaan_id.exists' => 'Pekerjaan yang dipilih tidak tersedia.',
            'metode_pembayaran.required' => 'Metode pembayaran wajib dipilih.',
            'metode_pembayaran.in' => 'Metode pembayaran harus Tunai atau Transfer.',
            'kode_akun_penerimaan.in' => 'Sumber penerimaan harus Kas Tunai atau Bank Operasional.',
            'kode_akun_biaya.required' => 'Sumber pembayaran biaya otomatis wajib dipilih.',
            'kode_akun_biaya.in' => 'Sumber pembayaran biaya otomatis harus Kas Tunai atau Bank Operasional.',
            'bukti_pembayaran.mimes' => 'Bukti pembayaran harus berformat PNG, JPG, JPEG, atau PDF.',
            'bukti_pembayaran.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ];
    }
}
