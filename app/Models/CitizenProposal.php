<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CitizenProposal extends Model
{
    protected $fillable = ['name', 'title', 'category', 'village', 'district', 'description', 'evidence_photo', 'evidence_mime', 'latitude', 'longitude', 'status'];

    public function comments(): HasMany
    {
        return $this->hasMany(CitizenProposalComment::class);
    }
}
