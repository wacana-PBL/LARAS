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
     * Mahasiswa hanya boleh mengajukan atas nama dirinya sendiri dan status awal selalu pending.
     */
    protected function prepareForValidation(): void
    {
        if ($this->user()?->role === 'mahasiswa') {
            $this->merge([
                'id_mahasiswa' => $this->user()->mahasiswa?->id,
                'status_pengajuan' => 'pending',
            ]);
        }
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
            'judul_penelitian' => ['required_without:id_judul_tawaran', 'nullable', 'string', 'max:255'],
            'jenis_pengajuan' => ['required', Rule::in(['bimbingan', 'sidang skripsi', 'seminar proposal', 'pembimbing', 'preferensi', 'skripsi', 'dokumen'])],
            'id_mahasiswa' => ['required', 'exists:mahasiswas,id'],
            'id_judul_tawaran' => ['nullable', 'integer', 'prohibited_unless:jenis_pengajuan,pembimbing'],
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
            'id_judul_tawaran.prohibited_unless' => 'Judul tawaran dosen hanya dapat dipilih pada pengajuan pembimbing.',
            'usulan_dosen_pembimbing.*.distinct' => 'Dosen usulan tidak boleh sama. Pilih dosen yang berbeda untuk setiap usulan.',
        ];
    }
}
