<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProposalRevision extends Model
{
    protected $fillable = [
        'proposal_id', 'actor_id', 'actor_role', 'type',
        'budget', 'deadline', 'from_status', 'to_status', 'note',
    ];

    protected $casts = ['deadline' => 'date'];

    public function proposal() { return $this->belongsTo(Proposal::class); }
    public function actor() { return $this->belongsTo(User::class, 'actor_id'); }
}