<?php

namespace App\Http\Requests\SubKegiatan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubKegiatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(auth()->user()->role, ['super_admin', 'admin_bappeda'], true);
    }

    public function rules(): array
    {
        $record = $this->route('subkegiatan');
        $code = Rule::unique('subkegiatan', 'kode')->where('kegiatan_id', $this->input('kegiatan_id'))->ignore($record);

        return [
            'kegiatan_id' => 'required|integer|exists:kegiatan,id',
            'kode'        => ['nullable', 'string', 'max:30', ...($record->kode !== $this->input('kode') || (int) $record->kegiatan_id !== $this->integer('kegiatan_id') ? [$code] : [])],
            'nama'        => 'required|string|max:1000',
            'indikator'   => 'nullable|string|max:255',
            'satuan'      => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'kegiatan_id.required' => 'Kegiatan wajib dipilih.',
            'nama.required'        => 'Nama sub kegiatan wajib diisi.',
        ];
    }
}