<?php

namespace App\Http\Requests\Program;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(auth()->user()->role, ['super_admin', 'admin_bappeda'], true);
    }

    public function rules(): array
    {
        $record = $this->route('program');
        $code = Rule::unique('program', 'kode')->where('opd_id', $this->input('opd_id'))->ignore($record);

        return [
            'urusan_id'     => 'required|integer|exists:urusan,id',
            'opd_id'        => 'required|integer|exists:opd,id',
            'sasaran_pd_id' => 'nullable|integer|exists:sasaran_pd,id',
            'kode'          => ['nullable', 'string', 'max:30', ...($record->kode !== $this->input('kode') || (int) $record->opd_id !== $this->integer('opd_id') ? [$code] : [])],
            'nama'          => 'required|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'urusan_id.required' => 'Urusan wajib dipilih.',
            'opd_id.required'    => 'OPD wajib dipilih.',
            'nama.required'      => 'Nama program wajib diisi.',
        ];
    }
}