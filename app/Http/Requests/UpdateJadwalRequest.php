<?php

namespace App\Http\Requests;

class UpdateJadwalRequest extends StoreJadwalRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('jadwal') ?? $this->route('pengajuan')?->jadwal);
    }

    public function rules(): array
    {
        return array_replace(parent::rules(), ['tanggal_jadwal' => 'required|date_format:Y-m-d']);
    }
}
