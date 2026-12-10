<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Proposal extends Model
{
    public const STATUSES = ['submitted', 'under_negotiation', 'accepted', 'rejected', 'withdrawn'];

    protected $fillable = ['project_id', 'freelancer_id', 'bid_amount', 'deadline', 'cover_note', 'status', 'last_offer_by'];

    protected $casts = ['deadline' => 'date', 'bid_amount' => 'decimal:2'];

    public function project() { return $this->belongsTo(Project::class); }
    public function freelancer() { return $this->belongsTo(User::class, 'freelancer_id'); }
    public function revisions() { return $this->hasMany(ProposalRevision::class)->latest(); }
}