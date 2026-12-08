<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePenilaianRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
        'dosen_1' => ['required', 'exists:dosens,id', 'different:dosen_2', 'different:dosen_3'],
        'dosen_2' => [
            'required', 
            'exists:dosens,id', 
            'different:dosen_1', 
            'different:dosen_3'],
        'dosen_3' => [
            'required', 
            'exists:dosens,id', 
            'different:dosen_1', 
            'different:dosen_2'
        ],
        ];
    }
}
