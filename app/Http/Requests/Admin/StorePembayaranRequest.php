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

    public function rules(): array
    {
        return [
            'pekerjaan_id' => ['required', 'integer', 'exists:pekerjaan,id_pekerjaan'],
            'tanggal_pembayaran' => ['required', 'date'],
            'nominal_pembayaran' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'kode_akun_penerimaan' => ['required', Rule::in(['101', '102']), Rule::exists('coa', 'kode_coa')->where(fn ($query) => $query->where('is_active', true))],
            'bukti_pembayaran' => ['required', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:5120'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'biaya' => ['required', 'array:501,503,502'],
            'biaya.501' => ['required', 'array:nominal,akun'],
            'biaya.501.nominal' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999999.99'],
            'biaya.501.akun' => ['required', Rule::in(['101', '102']), Rule::exists('coa', 'kode_coa')->where(fn ($query) => $query->where('is_active', true))],
            'biaya.503' => ['required', 'array:nominal,akun'],
            'biaya.503.nominal' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999999.99'],
            'biaya.503.akun' => ['required', Rule::in(['101', '102']), Rule::exists('coa', 'kode_coa')->where(fn ($query) => $query->where('is_active', true))],
            'biaya.502' => ['required', 'array:nominal,akun'],
            'biaya.502.nominal' => ['required', 'numeric', 'min:0', 'decimal:0,2', 'max:9999999999999.99'],
            'biaya.502.akun' => ['required', Rule::in(['101', '102']), Rule::exists('coa', 'kode_coa')->where(fn ($query) => $query->where('is_active', true))],
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['nominal_pembayaran', 'biaya.501.nominal', 'biaya.503.nominal', 'biaya.502.nominal'] as $field) {
            $amount = $this->input($field);
            if (is_string($amount) && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $amount)) {
                data_set($merge, $field, str_replace('.', '', $amount));
            }
        }

        $this->merge($merge);
    }

    public function messages(): array
    {
        return [
            'pekerjaan_id.exists' => 'Pekerjaan yang dipilih tidak tersedia.',
            'kode_akun_penerimaan.in' => 'Sumber penerimaan harus Kas Tunai atau Bank Operasional.',
            'bukti_pembayaran.required' => 'Bukti pembayaran wajib diunggah.',
            'bukti_pembayaran.mimes' => 'Bukti pembayaran harus berformat PNG, JPG, JPEG, atau PDF.',
            'bukti_pembayaran.max' => 'Ukuran bukti pembayaran maksimal 5 MB.',
        ];
    }
}
