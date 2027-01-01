<?php

namespace App\Http\Requests\Admin;

use App\Models\Coa;
use App\Services\PendanaanService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePendanaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kunci_permohonan' => ['nullable', 'uuid', Rule::unique('transaksi_pendanaan', 'kunci_permohonan')],
            'tanggal_transaksi' => ['required', 'date'],
            'jenis_transaksi' => ['required', Rule::in(PendanaanService::ALLOWED_TYPES)],
            'nominal_transaksi' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'kode_akun_kas_bank' => [
                'required',
                Rule::in(Coa::CASH_BANK_CODES),
                Rule::exists('coa', 'kode_coa')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'bukti_transaksi' => ['nullable', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kunci_permohonan.unique' => 'Transaksi pendanaan ini sudah pernah dikirim.',
            'nominal_transaksi.gt' => 'Nominal transaksi harus lebih besar dari nol.',
            'bukti_transaksi.mimes' => 'Bukti transaksi harus berformat PNG, JPG, JPEG, atau PDF.',
            'bukti_transaksi.max' => 'Ukuran bukti transaksi maksimal 5 MB.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        $type = $this->input('jenis_transaksi');
        if (is_string($type)) {
            $merge['jenis_transaksi'] = PendanaanService::normalizeType($type);
        }

        $amount = $this->input('nominal_transaksi');
        if (is_string($amount) && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $amount)) {
            $merge['nominal_transaksi'] = str_replace('.', '', $amount);
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }
}
