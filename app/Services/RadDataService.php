<?php

namespace App\Services;

use App\Models\RadIndicator;
use App\Models\RadOpd;
use App\Models\User;
use App\Traits\LogsAudit;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RadDataService
{
    use LogsAudit;

    public function validatePatch(array $input, User $user, bool $creating = false): array
    {
        $fields = $user->isRadOperator()
            ? RadIndicator::operatorFields()
            : array_merge(array_diff(array_keys(RadIndicator::TEXT_FIELDS), ['opd_instansi']),
                array_keys(RadIndicator::VALUE_FIELDS), ['no_opd', 'rad_opd_id', 'id_master']);
        if (! $creating) {
            $fields = array_diff($fields, ['id_master']);
        }
        abort_if(array_diff(array_keys($input), array_merge($fields, ['revision'])), 403, 'Kolom tersebut hanya dapat diubah oleh admin RAD.');

        $rules = [];
        foreach ($fields as $field) {
            $rules[$field] = ['sometimes', 'nullable', 'string', 'max:30000'];
        }
        foreach (RadIndicator::VALUE_FIELDS as $field => $label) {
            if (array_key_exists($field, $input)) {
                $input[$field] = $this->number($input[$field], $field);
            }
            $rules[$field] = ['sometimes', 'nullable', 'numeric'];
        }
        if (! $user->isRadOperator()) {
            $presence = $creating ? 'required' : 'sometimes';
            $rules['rad_opd_id'] = [$presence, 'required', 'integer', 'exists:rad_opds,id'];
            $rules['no_opd'] = [$presence, 'required', 'integer', 'min:1'];
            $rules['indikator_kebutuhan_data'] = [$presence, 'required', 'string', 'max:10000'];
            $rules['id_master'] = $creating
                ? ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]*$/', Rule::unique('rad_pgbpsdl', 'id_master')]
                : ['prohibited'];
        }
        $data = Validator::make($input, $rules, [], RadIndicator::TEXT_FIELDS + RadIndicator::VALUE_FIELDS)->validate();
        if (isset($data['rad_opd_id'])) {
            $data['opd_instansi'] = RadOpd::findOrFail($data['rad_opd_id'])->nama;
        }

        return $data;
    }

    public function validateCompleteValues(array $patch, ?RadIndicator $record = null): void
    {
        $values = array_replace($record?->getAttributes() ?? [], $patch);
        $rules = array_fill_keys(RadIndicator::INPUT_VALUE_FIELDS, ['required', 'numeric']);
        Validator::make($values, $rules, [
            'required' => ':attribute wajib diisi. Isi 0 jika data belum tersedia.',
        ], RadIndicator::VALUE_FIELDS)->validate();
    }

    public function create(User $user, array $input): RadIndicator
    {
        abort_if($user->isRadOperator(), 403);

        return DB::transaction(function () use ($user, $input) {
            $data = $this->validatePatch($input, $user, true);
            $this->validateCompleteValues($data);
            $record = RadIndicator::create($data + [
                'revision' => 1, 'updated_by' => $user->id,
            ]);
            $this->logAudit('create', $record);

            return $record;
        });
    }

    public function update(User $user, int $id, array $input): RadIndicator
    {
        Validator::make($input, ['revision' => 'required|integer|min:1'])->validate();

        return DB::transaction(function () use ($user, $id, $input) {
            $record = RadIndicator::visibleTo($user)->lockForUpdate()->findOrFail($id);
            $this->checkRevision($record, (int) $input['revision']);
            $data = $this->validatePatch($input, $user);
            $this->validateCompleteValues($data, $record);
            $before = $record->getAttributes();
            $record->fill($data)->forceFill(['revision' => $record->revision + 1, 'updated_by' => $user->id])->save();
            $this->logAudit('update', $record, $before);

            return $record;
        });
    }

    public function delete(User $user, int $id, int $revision): void
    {
        abort_if($user->isRadOperator(), 403);
        DB::transaction(function () use ($user, $id, $revision) {
            $record = RadIndicator::visibleTo($user)->lockForUpdate()->findOrFail($id);
            $this->checkRevision($record, $revision);
            $this->logAudit('delete', $record, $record->getAttributes());
            $record->delete();
        });
    }

    public function applyImport(User $user, array $plan): void
    {
        DB::transaction(function () use ($user, $plan) {
            foreach ($plan as $row) {
                if ($row['create']) {
                    $this->create($user, $row['patch']);
                } else {
                    $this->update($user, $row['id'], $row['patch'] + ['revision' => $row['revision']]);
                }
            }
        });
    }

    private function checkRevision(RadIndicator $record, int $revision): void
    {
        abort_if($record->revision !== $revision, 409,
            "Data {$record->id_master} sudah berubah. Muat ulang data atau unggah kembali Excel sebelum menyimpan.");
    }

    private function number(mixed $value, string $field): ?string
    {
        if ($value !== null && ! is_string($value) && ! is_int($value) && ! is_float($value)) {
            throw ValidationException::withMessages([$field => 'Isi angka. Gunakan 0 jika data belum tersedia.']);
        }
        if ($value === null || trim((string) $value) === '' || in_array(trim((string) $value), ['-', '–', '—'], true)) {
            return null;
        }
        $raw = preg_replace('/[\s\x{00A0}\x{202F}]/u', '', trim((string) $value));
        $raw = preg_replace('/%$/', '', $raw);
        if (preg_match('/^[+-]?\d{1,3}(?:\.\d{3})+,\d+$/', $raw)) {
            $raw = str_replace(',', '.', str_replace('.', '', $raw));
        } elseif (preg_match('/^[+-]?\d{1,3}(?:,\d{3})+\.\d+$/', $raw)) {
            $raw = str_replace(',', '', $raw);
        } elseif (preg_match('/^[+-]?\d+(?:[.,]\d+)?$/', $raw)) {
            $raw = str_replace(',', '.', $raw);
        } elseif (preg_match('/^[+-]?\d{1,3}(?:([.,])\d{3}){2,}$/', $raw)) {
            $raw = str_replace(['.', ','], '', $raw);
        } else {
            throw ValidationException::withMessages([$field => 'Isi satu angka yang valid, misalnya 23,50. Rentang atau catatan ditulis pada bukti sumber.']);
        }
        $number = BigDecimal::of($raw)->toScale(2, RoundingMode::HALF_UP);
        if ($number->abs()->isGreaterThan('9999999999999999.99')) {
            throw ValidationException::withMessages([$field => 'Angka melampaui kapasitas 16 digit sebelum koma.']);
        }

        return (string) $number;
    }
}
