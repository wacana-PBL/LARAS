<?php

namespace App\Http\Requests;

use App\Models\Pengajuan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePengajuanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Pengajuan::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'semester' => ['required', 'string', 'max:255'],
            'tahun_ajaran' => ['required', 'string', 'max:255'],
            'status_pengajuan' => ['required', Rule::in(['pending', 'approved', 'rejected'])],
            'judul_penelitian' => ['required', 'string', 'max:255'],
            'jenis_pengajuan' => ['required', Rule::in(['bimbingan', 'sidang skripsi', 'seminar proposal', 'pembimbing', 'preferensi', 'skripsi', 'dokumen'])],
            'id_mahasiswa' => ['required', 'exists:mahasiswas,id'],
            'usulan_dosen_pembimbing' => ['nullable'],
            'usulan_dosen_pembimbing.*' => ['nullable', 'string', 'max:255', 'distinct:ignore_case'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'usulan_dosen_pembimbing.*.distinct' => 'Dosen usulan tidak boleh sama. Pilih dosen yang berbeda untuk setiap usulan.',
        ];
    }
}
