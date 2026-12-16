<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RadIndicator extends Model
{
    protected $table = 'rad_pgbpsdl';

    public const TEXT_FIELDS = [
        'opd_instansi' => 'OPD / instansi',
        'indikator_kebutuhan_data' => 'Indikator / kebutuhan data',
        'satuan' => 'Satuan',
        'definisi_operasional_rancangan' => 'Definisi operasional',
        'alternatif_data_utama_tidak_tersedia' => 'Alternatif bila data utama belum tersedia',
        'status_keterisian_capaian' => 'Ketersediaan capaian',
        'sumber_data_periode_bukti' => 'Sumber data, periode, dan bukti',
        'sumber_eksternal_periode_bukti_tambahan' => 'Sumber eksternal / bukti tambahan',
        'penempatan_data_bab_subbab_rad_pgbpsdl' => 'Penempatan bab / subbab RAD',
        'status_verifikasi_dinkes_file_3' => 'Catatan verifikasi sumber',
    ];

    public const VALUE_FIELDS = [
        'capaian_2020' => 'Capaian 2020', 'capaian_2021' => 'Capaian 2021',
        'capaian_2022' => 'Capaian 2022', 'capaian_2023' => 'Capaian 2023',
        'capaian_2024' => 'Capaian 2024', 'capaian_2025' => 'Capaian 2025',
        'capaian_2026_ansit_draft' => 'Capaian 2026 (Ansit / draf)',
        'realisasi_tw_iii_2026_dilaporkan' => 'Realisasi TW III 2026 (dilaporkan)',
        'target_2026' => 'Target 2026', 'target_2027' => 'Target 2027',
        'target_2028' => 'Target 2028', 'target_2029' => 'Target 2029',
        'target_evaluasi_2026_e60' => 'Target evaluasi 2026 (E.60)',
    ];

    public const OPERATOR_TEXT_FIELDS = [
        'status_keterisian_capaian', 'sumber_data_periode_bukti',
        'sumber_eksternal_periode_bukti_tambahan',
    ];

    public const INPUT_VALUE_FIELDS = [
        'capaian_2020', 'capaian_2021', 'capaian_2022', 'capaian_2023', 'capaian_2024', 'capaian_2025',
        'capaian_2026_ansit_draft', 'realisasi_tw_iii_2026_dilaporkan',
        'target_2026', 'target_2027', 'target_2028', 'target_2029',
    ];

    protected $guarded = ['id'];
    protected $attributes = ['revision' => 1];

    protected function casts(): array
    {
        return ['revision' => 'integer', 'rad_opd_id' => 'integer', 'no_opd' => 'integer'];
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isRadOperator()
            ? $query->where('rad_opd_id', $user->rad_opd_id ?? 0)
            : $query;
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(RadOpd::class, 'rad_opd_id');
    }

    public static function operatorFields(): array
    {
        return array_merge(self::INPUT_VALUE_FIELDS, self::OPERATOR_TEXT_FIELDS);
    }

    public function missingValueFields(): array
    {
        return array_filter(array_intersect_key(self::VALUE_FIELDS, array_flip(self::INPUT_VALUE_FIELDS)), fn ($label, $field) => $this->getAttribute($field) === null
            || trim((string) $this->getAttribute($field)) === '', ARRAY_FILTER_USE_BOTH);
    }
}
