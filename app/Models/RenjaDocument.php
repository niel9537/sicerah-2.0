<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RenjaDocument extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['content' => 'array', 'provenance' => 'array', 'year' => 'integer'];
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }
}
