<?php

namespace App\Http\Requests;

use App\Models\Jadwal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreJadwalRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', Jadwal::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_pengajuan' => 'required|integer|exists:pengajuans,id',
            'tanggal_jadwal' => 'required|date_format:Y-m-d|after_or_equal:today',
            'waktu_mulai' => 'required|date_format:H:i',
            'waktu_selesai' => 'required|date_format:H:i|after:waktu_mulai',
            'lokasi_jadwal' => 'required_without:id_ruangan|nullable|string|max:255',
            'id_ruangan' => 'nullable|integer|exists:ruangans,id',
            'pembimbing_hadir' => 'sometimes|boolean',
            'id_dosen' => 'nullable|integer|exists:dosens,id',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lokasi_jadwal.required_without' => 'Ruangan sidang wajib dipilih atau diisi secara manual.',
            'id_ruangan.exists' => 'Ruangan yang dipilih tidak ditemukan.',
        ];
    }
}
