<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePekerjaanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tanggal_pekerjaan' => ['required', 'date'],
            'alamat_lokasi_pekerjaan' => ['required', 'string'],
            'nilai_jasa' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'keterangan' => ['nullable', 'string'],
        ];
    }
}
