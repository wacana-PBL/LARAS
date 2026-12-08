<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateDetail_PenilaianRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_penilaian' => ['required', 'exists:penilaians,id'],
            'id_dosen' => ['required', 'exists:dosens,id'],
            'nilai' => ['required', 'numeric', 'between:0,100'],
            'status_kelulusan' => ['required', 'in:lulus,tidak lulus, lulus ( revisi )'],
            'catatan_revisi' => ['nullable', 'string'],
            'jenis_penilaian' => ['required', 'in:seminar proposal,sidang skripsi, testing'],
        ];
    }
}
