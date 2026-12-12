<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePendanaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tanggal_transaksi' => ['required', 'date'],
            'jenis_transaksi' => ['required', Rule::in([
                'Tambahan Modal Pemilik',
                'Penerimaan Pinjaman Bank',
                'Pembayaran Pokok Pinjaman',
            ])],
            'nominal_transaksi' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'kode_akun_kas_bank' => [
                'required',
                Rule::in(['101', '102']),
                Rule::exists('coa', 'kode_coa')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'bukti_transaksi' => ['required', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:5120'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $amount = $this->input('nominal_transaksi');
        if (is_string($amount) && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $amount)) {
            $this->merge(['nominal_transaksi' => str_replace('.', '', $amount)]);
        }
    }
}
