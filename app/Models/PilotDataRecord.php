<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PilotDataRecord extends Model
{
    public const VERIFICATION_STATUSES = [
        'Belum diverifikasi', 'Dalam verifikasi', 'Terverifikasi', 'Perlu perbaikan', 'Tidak berlaku',
    ];

    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $casts = ['metadata' => 'array', 'is_public' => 'boolean', 'reviewed_at' => 'datetime'];

    public function source(): BelongsTo
    {
        return $this->belongsTo(PilotDataSource::class, 'source_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    public function scopeMatching(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['section'] ?? null, fn (Builder $q, string $section) => $q->where('section', $section))
            ->when($filters['year'] ?? null, fn (Builder $q, int $year) => $q->where('year', $year))
            ->when($filters['q'] ?? null, function (Builder $q, string $search) {
                $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

                $q->where(fn (Builder $match) => $match
                    ->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("region LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("opd LIKE ? ESCAPE '!'", [$pattern]));
            });
    }

    public function publicFields(): array
    {
        return [
            'id' => $this->id,
            'kategori' => $this->section,
            'jenis' => $this->record_type,
            'nama' => $this->name,
            'tahun' => $this->year,
            'wilayah' => $this->region,
            'satuan' => $this->metadata['satuan'] ?? null,
            'target' => $this->metadata['target'] ?? null,
            'realisasi' => $this->metadata['realisasi'] ?? null,
            'capaian' => $this->metadata['capaian'] ?? null,
            'sumber' => $this->source->title,
            'versi' => $this->source->version,
            'halaman_pdf' => $this->page,
            'tabel' => $this->metadata['tabel'] ?? null,
            'status_verifikasi' => $this->verification_status,
        ];
    }
}
