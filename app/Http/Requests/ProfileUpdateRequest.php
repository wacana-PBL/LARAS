<?php

namespace App\Http\Requests;

use App\Models\Dosen;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();

        $rules = [
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
        ];

        if ($user->role === 'mahasiswa' && $user->mahasiswa) {
            $rules += [
                'nama_mahasiswa' => ['required', 'string', 'max:255'],
                'program_studi' => ['required', 'string', 'max:255'],
                'no_hp' => ['nullable', 'string', 'max:30'],
                'kontak_darurat' => ['nullable', 'string', 'max:150'],
                'alamat' => ['nullable', 'string', 'max:1000'],
            ];
        }

        if ($user->role === 'dosen' && $user->dosen) {
            $rules += [
                'nama_dosen' => ['required', 'string', 'max:255'],
                'nidn' => [
                    'nullable',
                    'string',
                    'max:20',
                    Rule::unique(Dosen::class)->ignore($user->dosen->id),
                ],
                'kuota_bimbingan' => ['required', 'integer', 'min:1', 'max:100'],
                'no_hp' => ['nullable', 'string', 'max:30'],
                'alamat' => ['nullable', 'string', 'max:1000'],
                'keahlian' => ['nullable', 'string', 'max:1000'],
            ];
        }

        return $rules;
    }
}
