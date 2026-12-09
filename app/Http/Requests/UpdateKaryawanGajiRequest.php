<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateKaryawanGajiRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan untuk membuat permintaan ini.
     */
    public function authorize(): bool
    {
        return $this->user()?->isSuperadmin() ?? false;
    }

    /**
     * Dapatkan aturan validasi yang berlaku untuk permintaan ini.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'gaji_pokok' => ['required', 'numeric', 'min:0'],
            'uang_harian' => ['required', 'numeric', 'min:0'],
            'bonus_produksi' => ['required', 'numeric', 'min:0'],
            'kerajinan' => ['required', 'numeric', 'min:0'],
            'tunjangan_kesehatan_keluarga' => ['required', 'numeric', 'min:0'],
            'tunjangan_bpjs' => ['required', 'numeric', 'min:0'],
        ];
    }

    /**
     * Kustomisasi nama atribut untuk pesan kesalahan.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'gaji_pokok' => 'Gaji Pokok',
            'uang_harian' => 'Uang Harian',
            'bonus_produksi' => 'Bonus Produksi',
            'kerajinan' => 'Kerajinan',
            'tunjangan_kesehatan_keluarga' => 'Tunjangan Kesehatan & Keluarga',
            'tunjangan_bpjs' => 'Tunjangan BPJS',
        ];
    }
}
