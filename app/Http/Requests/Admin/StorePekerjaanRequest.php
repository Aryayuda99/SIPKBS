<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePekerjaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $newCustomer = $this->input('pelanggan_id') === 'baru';

        return [
            'pelanggan_id' => $newCustomer
                ? ['required', 'in:baru']
                : ['required', 'integer', 'exists:pelanggan,id_pelanggan'],
            'nama_pelanggan' => [Rule::requiredIf($newCustomer), 'nullable', 'string', 'max:100'],
            'no_telp' => [Rule::requiredIf($newCustomer), 'nullable', 'string', 'max:20'],
            'alamat_pelanggan' => [Rule::requiredIf($newCustomer), 'nullable', 'string'],
            'tanggal_pekerjaan' => ['required', 'date'],
            'alamat_pekerjaan' => ['required', 'string'],
            'nilai_jasa' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if (! $this->filled('alamat_pekerjaan') && $this->filled('alamat_lokasi_pekerjaan')) {
            $merge['alamat_pekerjaan'] = $this->input('alamat_lokasi_pekerjaan');
        }

        $amount = $this->input('nilai_jasa');
        if (is_string($amount) && preg_match('/^\d{1,3}(?:\.\d{3})+$/', $amount)) {
            $merge['nilai_jasa'] = str_replace('.', '', $amount);
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'pelanggan_id.required' => 'Pilih pelanggan atau pilih opsi pelanggan baru.',
            'pelanggan_id.exists' => 'Pelanggan yang dipilih tidak tersedia.',
            'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
            'no_telp.required' => 'Nomor telepon wajib diisi.',
            'alamat_pelanggan.required' => 'Alamat pelanggan wajib diisi.',
            'tanggal_pekerjaan.required' => 'Tanggal pekerjaan wajib diisi.',
            'alamat_pekerjaan.required' => 'Alamat pekerjaan wajib diisi.',
            'nilai_jasa.required' => 'Nilai jasa wajib diisi.',
            'nilai_jasa.numeric' => 'Nilai jasa harus berupa angka.',
            'nilai_jasa.gt' => 'Nilai jasa harus lebih dari nol.',
        ];
    }
}
