<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Indikator extends Model
{
    public const BANK_DATA_PER_PAGE = 10;

    protected $table = 'indikator';
    public $timestamps = true;
    public const CREATED_AT = null;
    public const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'jenis', 'opd_id', 'urusan_id', 'sasaran_rpjmd_id',
        'kode', 'nama', 'satuan', 'sumber_data', 'keterangan', 'aspek',
        'is_iku', 'is_makro', 'bank_data_row', 'urutan',
    ];

    protected $casts = [
        'is_iku' => 'boolean',
        'is_makro' => 'boolean',
        'bank_data_row' => 'integer',
        'baris_bank_rpjmd' => 'integer',
        'urutan' => 'integer',
        'is_ikd' => 'boolean',
        'is_ikk' => 'boolean',
        'diarsipkan' => 'boolean',
    ];

    public function opd(): BelongsTo         { return $this->belongsTo(Opd::class, 'opd_id'); }
    public function urusan(): BelongsTo      { return $this->belongsTo(Urusan::class, 'urusan_id'); }
    public function sasaranRpjmd(): BelongsTo{ return $this->belongsTo(SasaranRpjmd::class, 'sasaran_rpjmd_id'); }

    public function targets(): HasMany       { return $this->hasMany(IndikatorTarget::class, 'indikator_id'); }
    public function realisasis(): HasMany    { return $this->hasMany(IndikatorRealisasi::class, 'indikator_id'); }

    public static function catalogReady(): bool
    {
        return Schema::hasColumn('indikator', 'identitas_katalog') && self::whereNotNull('identitas_katalog')->exists();
    }

    public function scopeAktif($query)
    {
        return Schema::hasColumn('indikator', 'diarsipkan') ? $query->where('diarsipkan', false) : $query;
    }

    public function scopeKategori($query, string $jenis)
    {
        return match ($jenis) {
            'IKD' => $query->ikd(),
            'IKK' => $query->ikk(),
            'IKU' => $query->iku(),
            'MAKRO' => $query->makro(),
            default => $query,
        };
    }

    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'indikator_induk_id');
    }

    public function getPerangkatDaerahAttribute(): ?string
    {
        return $this->nama_opd_sumber ?: ($this->lingkup === 'daerah' ? null : $this->opd?->nama);
    }

    public function getKategoriUtamaAttribute(): string
    {
        return $this->jenis ?? ($this->is_makro ? 'MAKRO' : 'IKD');
    }

    public function getKodeTampilanAttribute(): ?string
    {
        if ($this->baris_bank_rpjmd && preg_match('/^RPJMD-((?:IKD|IKK)-\d+)-/', $this->kode ?? '', $matches)) {
            return $matches[1];
        }

        return $this->kode;
    }

    public function getDokumenSumberAttribute(): string
    {
        return str_contains(mb_strtoupper((string) $this->sumber_data), 'RENSTRA') || ($this->lingkup === 'opd' && ! $this->sumber_data)
            ? 'RENSTRA'
            : 'RPJMD';
    }

    public function scopeIku($q)
    {
        if (Schema::hasColumn('indikator', 'identitas_katalog') || ! RpjmdIndicatorSource::tersedia()) {
            return $q->where(fn ($query) => $query->where('jenis', 'IKU')->orWhere('is_iku', true));
        }
        return $q->where(function ($query) {
            $query->where('jenis', 'IKU')->orWhere(function ($legacy) {
                $legacy->where('is_iku', true)->whereNotExists(function ($source) {
                    $source->selectRaw('1')->from('rpjmd_indicator_sources')->where('jenis', 'IKU')->whereNull('perangkat_daerah');
                });
            });
        });
    }
    public function scopeIkk($q)
    {
        return Schema::hasColumn('indikator', 'is_ikk')
            ? $q->where(fn ($query) => $query->where('jenis', 'IKK')->orWhere('is_ikk', true))
            : $q->where('jenis', 'IKK');
    }

    public function scopeIkuDaerah($query)
    {
        return $query->iku()->lingkupDaerah();
    }

    public function scopeLingkupDaerah($query)
    {
        return Schema::hasColumn('indikator', 'lingkup')
            ? $query->where(fn ($q) => $q->where('lingkup', 'daerah')->orWhere(fn ($old) => $old->whereNull('lingkup')->whereNull('opd_id')))
            : $query->whereNull('opd_id');
    }

    public function scopeIkuOpd($query)
    {
        return $query->iku()->lingkupOpd();
    }

    public function scopeLingkupOpd($query)
    {
        return Schema::hasColumn('indikator', 'lingkup')
            ? $query->where(fn ($q) => $q->where('lingkup', 'opd')->orWhere(fn ($old) => $old->whereNull('lingkup')->whereNotNull('opd_id')))
            : $query->whereNotNull('opd_id');
    }

    public function scopeIkuUntuk($query, string $lingkup)
    {
        return $lingkup === 'opd' ? $query->ikuOpd() : $query->ikuDaerah();
    }

    public function scopeIkd($q)
    {
        return Schema::hasColumn('indikator', 'is_ikd')
            ? $q->where(fn ($query) => $query->where('jenis', 'IKD')->orWhere('is_ikd', true))
            : $q->where('jenis', 'IKD');
    }
    public function scopeMakro($q){ return $q->where('is_makro', true); }
    public function scopeBankData($q){ return $q->whereNotNull('bank_data_row'); }

    public function scopeUrutBankData($query)
    {
        return $query->orderByRaw("CASE WHEN jenis = 'IKK' THEN 1 ELSE 0 END")
            ->orderByRaw('CASE WHEN aspek IS NULL THEN 1 ELSE 0 END')
            ->orderBy('aspek');
    }

    public function scopeKatalogBankData($query)
    {
        return $query->whereIn('jenis', ['IKD', 'IKK']);
    }
}
