<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BuildProposal extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'build_proposal_id',
        'draft_case_id',
        'status',
        'valid_date',
        'build',
        'price',
        'approved_at',
    ];

    protected $dates = ['valid_date', 'approved_at', 'deleted_at'];

    public function draftCase()
    {
        return $this->belongsTo(DraftCase::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'build_proposal_id');
    }
}
