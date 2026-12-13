<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRuanganRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama_gedung' => ['bail', 'required', 'string', 'max:255'],
            'kode_ruangan' => ['bail', 'required', 'string', 'max:255', Rule::unique('ruangans', 'kode_ruangan')->ignore($this->route('ruangan'))],
        ];
    }
}
