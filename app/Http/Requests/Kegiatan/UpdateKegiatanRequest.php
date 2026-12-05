<?php

namespace App\Http\Requests\Kegiatan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKegiatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(auth()->user()->role, ['super_admin', 'admin_bappeda'], true);
    }

    public function rules(): array
    {
        $record = $this->route('kegiatan');
        $code = Rule::unique('kegiatan', 'kode')->where('program_id', $this->input('program_id'))->ignore($record);

        return [
            'program_id' => 'required|integer|exists:program,id',
            'kode'       => ['nullable', 'string', 'max:30', ...($record->kode !== $this->input('kode') || (int) $record->program_id !== $this->integer('program_id') ? [$code] : [])],
            'nama'       => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'program_id.required' => 'Program wajib dipilih.',
            'nama.required'       => 'Nama kegiatan wajib diisi.',
        ];
    }
}