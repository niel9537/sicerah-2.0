<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitizenProposalComment extends Model
{
    protected $fillable = ['citizen_proposal_id', 'name', 'body', 'status'];

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(CitizenProposal::class, 'citizen_proposal_id');
    }
}
