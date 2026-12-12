<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePengeluaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'tanggal_pengeluaran' => ['required', 'date'],
            'kode_coa_beban' => [
                'required',
                Rule::in(['501', '502', '503', '504', '505', '506', '507']),
                Rule::exists('coa', 'kode_coa')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'nominal_pengeluaran' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'kode_akun_sumber' => [
                'required',
                Rule::in(['101', '102']),
                Rule::exists('coa', 'kode_coa')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'bukti_pengeluaran' => ['required', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:5120'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $amount = $this->input('nominal_pengeluaran');
        if (is_string($amount) && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $amount)) {
            $this->merge(['nominal_pengeluaran' => str_replace('.', '', $amount)]);
        }
    }
}
