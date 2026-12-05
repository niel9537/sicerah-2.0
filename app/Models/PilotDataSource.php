<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PilotDataSource extends Model
{
    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $casts = ['attributes' => 'array'];

    public function records(): HasMany
    {
        return $this->hasMany(PilotDataRecord::class, 'source_id');
    }
}
