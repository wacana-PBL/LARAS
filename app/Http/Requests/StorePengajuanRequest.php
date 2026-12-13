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
        if ($this->input('jenis_pengajuan') === 'sidang skripsi') {
            // Metadata skripsi selalu diturunkan dari sempro milik mahasiswa pada server.
            return ['jenis_pengajuan' => ['required', Rule::in(['sidang skripsi'])]];
        }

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
     * Pesan ditulis langsung dalam bahasa Indonesia agar tidak bergantung pada APP_LOCALE server.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'string' => ':Attribute harus berupa teks.',
            'integer' => ':Attribute tidak valid.',
            'max' => ':Attribute maksimal :max karakter.',
            'in' => ':Attribute yang dipilih tidak valid.',
            'exists' => ':Attribute yang dipilih tidak ditemukan.',
            'judul_penelitian.required_without' => 'Judul penelitian wajib diisi bila tidak memilih judul tawaran dosen.',
            'id_judul_tawaran.prohibited_unless' => 'Judul tawaran dosen hanya dapat dipilih pada pengajuan pembimbing.',
            'usulan_dosen_pembimbing.*.distinct' => 'Dosen usulan tidak boleh sama. Pilih dosen yang berbeda untuk setiap usulan.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'semester' => 'semester',
            'tahun_ajaran' => 'tahun ajaran',
            'status_pengajuan' => 'status pengajuan',
            'judul_penelitian' => 'judul penelitian',
            'jenis_pengajuan' => 'jenis pengajuan',
            'id_mahasiswa' => 'mahasiswa',
            'id_judul_tawaran' => 'judul tawaran',
            'usulan_dosen_pembimbing.*' => 'dosen usulan',
        ];
    }
}
