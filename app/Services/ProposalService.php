<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Proposal;
use App\Models\ProposalRevision;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class ProposalService
{
    /**
     * Guarded state machine: from-status => [to-status => who may do it].
     * Moving INTO under_negotiation happens only through counterOffer().
     * Accepted, rejected and withdrawn are final (no entry = no way out).
     */
    private const TRANSITIONS = [
        'submitted' => [
            'accepted'  => 'client',
            'rejected'  => 'client',
            'withdrawn' => 'freelancer',
        ],
        'under_negotiation' => [
            'accepted'  => 'either',
            'rejected'  => 'client',
            'withdrawn' => 'freelancer',
        ],
    ];

    /** 'client', 'freelancer', or null if this user is not part of the proposal. */
    public function roleFor(Proposal $proposal, User $user): ?string
    {
        if ($proposal->freelancer_id === $user->id) {
            return 'freelancer';
        }
        if ($proposal->project->client_id === $user->id) {
            return 'client';
        }
        return null;
    }

    public function submit(Project $project, User $freelancer, array $data): Proposal
    {
        if ($project->status !== 'open') {
            throw new DomainException('This project is not open for proposals.');
        }
        if ($project->client_id === $freelancer->id) {
            throw new DomainException('You cannot bid on your own project.');
        }
        if (Proposal::where('project_id', $project->id)->where('freelancer_id', $freelancer->id)->exists()) {
            throw new DomainException('You have already submitted a proposal for this project.');
        }

        return DB::transaction(function () use ($project, $freelancer, $data) {
            $proposal = Proposal::create([
                'project_id'    => $project->id,
                'freelancer_id' => $freelancer->id,
                'bid_amount'    => $data['bid_amount'],
                'deadline'      => $data['deadline'],
                'cover_note'    => $data['cover_note'],
                'status'        => 'submitted',
                'last_offer_by' => 'freelancer',
            ]);

            $this->log($proposal, $freelancer, 'freelancer', 'offer', [
                'budget' => $data['bid_amount'], 'deadline' => $data['deadline'], 'note' => $data['cover_note'],
            ]);

            return $proposal;
        });
    }

    /** The freelancer may edit only until the client has responded. */
    public function update(Proposal $proposal, User $freelancer, array $data): Proposal
    {
        if ($this->roleFor($proposal, $freelancer) !== 'freelancer') {
            throw new DomainException('Only the freelancer who made the proposal can edit it.');
        }
        if ($proposal->status !== 'submitted') {
            throw new DomainException('A proposal can only be edited before the client responds.');
        }

        return DB::transaction(function () use ($proposal, $freelancer, $data) {
            $proposal->update([
                'bid_amount' => $data['bid_amount'],
                'deadline'   => $data['deadline'],
                'cover_note' => $data['cover_note'],
            ]);

            $this->log($proposal, $freelancer, 'freelancer', 'offer', [
                'budget' => $data['bid_amount'], 'deadline' => $data['deadline'], 'note' => 'Proposal edited',
            ]);

            return $proposal->refresh();
        });
    }

    /** Revised budget and/or deadline. A side cannot counter its own latest offer. */
    public function counterOffer(Proposal $proposal, User $actor, float $budget, string $deadline, ?string $note = null): Proposal
    {
        $role = $this->roleFor($proposal, $actor);

        if ($role === null) {
            throw new DomainException('You are not part of this proposal.');
        }
        if (! in_array($proposal->status, ['submitted', 'under_negotiation'], true)) {
            throw new DomainException('This proposal is closed, so it cannot be negotiated.');
        }
        if ($proposal->last_offer_by === $role) {
            throw new DomainException('Wait for the other side to respond to your latest offer.');
        }

        return DB::transaction(function () use ($proposal, $actor, $role, $budget, $deadline, $note) {
            $from = $proposal->status;

            $proposal->update([
                'bid_amount'    => $budget,
                'deadline'      => $deadline,
                'status'        => 'under_negotiation',
                'last_offer_by' => $role,
            ]);

            $this->log($proposal, $actor, $role, 'counteroffer', [
                'budget' => $budget, 'deadline' => $deadline,
                'from_status' => $from, 'to_status' => 'under_negotiation', 'note' => $note,
            ]);

            return $proposal->refresh();
        });
    }

    /** Accept, reject or withdraw. Invalid moves are blocked and every change is logged. */
    public function transition(Proposal $proposal, string $to, User $actor, ?string $note = null): Proposal
    {
        $role = $this->roleFor($proposal, $actor);
        $allowed = self::TRANSITIONS[$proposal->status][$to] ?? null;

        if ($role === null) {
            throw new DomainException('You are not part of this proposal.');
        }
        if ($allowed === null) {
            throw new DomainException("A proposal cannot move from {$proposal->status} to {$to}.");
        }
        if ($allowed !== 'either' && $allowed !== $role) {
            throw new DomainException("Only the {$allowed} can do this.");
        }
        if ($to === 'accepted' && $proposal->last_offer_by === $role) {
            throw new DomainException('You cannot accept your own offer. Wait for the other side.');
        }

        return DB::transaction(function () use ($proposal, $to, $actor, $role, $note) {
            $from = $proposal->status;
            $proposal->update(['status' => $to]);

            $this->log($proposal, $actor, $role, 'status_change', [
                'from_status' => $from, 'to_status' => $to, 'note' => $note,
            ]);

            if ($to === 'accepted') {
                $this->finalizeAcceptance($proposal, $actor, $role);
            }

            return $proposal->refresh();
        });
    }

    /** Runs inside the transaction: start the project and close out competing proposals. */
    private function finalizeAcceptance(Proposal $accepted, User $actor, string $role): void
    {
        $project = Project::whereKey($accepted->project_id)->lockForUpdate()->first();

        if ($project->status !== 'open') {
            throw new DomainException('This project is no longer open.'); // rolls everything back
        }

        $project->update([
            'status'        => 'in_progress',
            'freelancer_id' => $accepted->freelancer_id,
        ]);

        $others = Proposal::where('project_id', $project->id)
            ->where('id', '!=', $accepted->id)
            ->whereIn('status', ['submitted', 'under_negotiation'])
            ->get();

        foreach ($others as $other) {
            $from = $other->status;
            $other->update(['status' => 'rejected']);
            $this->log($other, $actor, $role, 'status_change', [
                'from_status' => $from, 'to_status' => 'rejected',
                'note' => 'Closed automatically: another proposal was accepted.',
            ]);
        }
    }

    private function log(Proposal $proposal, User $actor, string $role, string $type, array $extra = []): void
    {
        ProposalRevision::create([
            'proposal_id' => $proposal->id,
            'actor_id'    => $actor->id,
            'actor_role'  => $role,
            'type'        => $type,
            'budget'      => $extra['budget'] ?? null,
            'deadline'    => $extra['deadline'] ?? null,
            'from_status' => $extra['from_status'] ?? null,
            'to_status'   => $extra['to_status'] ?? null,
            'note'        => $extra['note'] ?? null,
        ]);
    }
}