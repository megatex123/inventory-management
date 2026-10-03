<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DraftCase extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'draft_case_id',
        'meeting_id',
        'status',
        'notes',
    ];

    public function meeting()
    {
        return $this->belongsTo(Meeting::class);
    }

    public function buildProposals()
    {
        return $this->hasMany(BuildProposal::class);
    }
}
