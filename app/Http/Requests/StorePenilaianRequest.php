<?php

namespace App\Http\Requests;

use App\Services\PenilaianSidang;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePenilaianRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'dosen';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'scores' => ['required', 'array', 'min:1'],
            'scores.*' => ['required', 'integer', 'min:0', 'max:100'],
            'keputusan' => ['required', Rule::in(PenilaianSidang::KEPUTUSAN)],
            'catatan_revisi' => ['required_if:keputusan,lulus bersyarat', 'nullable', 'string', 'max:255'],
        ];
    }
}
