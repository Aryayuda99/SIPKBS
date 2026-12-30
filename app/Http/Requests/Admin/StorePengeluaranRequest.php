<?php

namespace App\Http\Requests\Admin;

use App\Models\Coa;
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
            'kunci_permohonan' => ['nullable', 'uuid', Rule::unique('pengeluaran', 'kunci_permohonan')],
            'tanggal_pengeluaran' => ['required', 'date'],
            'kode_coa_beban' => [
                'required',
                Rule::in(Coa::EXPENSE_CODES),
                Rule::exists('coa', 'kode_coa')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'nominal_pengeluaran' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:9999999999999.99'],
            'kode_akun_sumber' => [
                'required',
                Rule::in(Coa::CASH_BANK_CODES),
                Rule::exists('coa', 'kode_coa')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'keterangan' => ['required', 'string', 'max:1000'],
            'bukti_pengeluaran' => ['nullable', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:5120'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if (! $this->filled('kode_coa_beban') && $this->filled('coa_beban_id')) {
            $kodeCoa = Coa::query()
                ->where('id_coa', $this->input('coa_beban_id'))
                ->value('kode_coa');

            if ($kodeCoa !== null) {
                $merge['kode_coa_beban'] = (string) $kodeCoa;
            }
        }

        $amount = $this->input('nominal_pengeluaran');
        if (is_string($amount) && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $amount)) {
            $merge['nominal_pengeluaran'] = str_replace('.', '', $amount);
        }

        if (is_string($this->input('keterangan'))) {
            $merge['keterangan'] = trim($this->input('keterangan'));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kunci_permohonan.unique' => 'Transaksi pengeluaran ini sudah pernah dikirim.',
            'kode_coa_beban.in' => 'Akun beban hanya boleh memilih 501 (Beban Langsung) atau 502 (Beban Operasional).',
            'nominal_pengeluaran.gt' => 'Nominal pengeluaran harus lebih besar dari nol.',
            'keterangan.required' => 'Keterangan pengeluaran wajib diisi.',
            'bukti_pengeluaran.mimes' => 'Bukti pengeluaran harus berformat PNG, JPG, JPEG, atau PDF.',
            'bukti_pengeluaran.max' => 'Ukuran bukti pengeluaran maksimal 5 MB.',
        ];
    }
}
