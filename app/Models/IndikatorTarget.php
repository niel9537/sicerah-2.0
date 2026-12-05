<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class IndikatorTarget extends Model
{
    protected $table = 'indikator_target';
    protected $fillable = ['indikator_id', 'tahun', 'triwulan', 'target'];

    public function scopeTahunan($query)
    {
        return Schema::hasColumn($this->getTable(), 'triwulan') ? $query->where('triwulan', 0) : $query;
    }

    public static function periode(int $triwulan = 0): array
    {
        return Schema::hasColumn('indikator_target', 'triwulan') ? ['triwulan' => $triwulan] : [];
    }

    public function indikator(): BelongsTo
    {
        return $this->belongsTo(Indikator::class, 'indikator_id');
    }
}
