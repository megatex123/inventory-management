<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DraftCase extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'draft_case_id',
        'uat_meeting_id',
        'status',
        'notes',
    ];

    public function uatMeeting()
    {
        return $this->belongsTo(UatMeeting::class, 'uat_meeting_id');
    }

    public function buildProposals()
    {
        return $this->hasMany(BuildProposal::class);
    }
}
