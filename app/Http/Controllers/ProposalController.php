<?php

namespace App\Http\Controllers;

use App\Http\Requests\CounterOfferRequest;
use App\Http\Requests\ProposalRequest;
use App\Models\Project;
use App\Models\Proposal;
use App\Services\ProposalService;
use DomainException;
use Illuminate\Http\Request;

class ProposalController extends Controller
{
    public function __construct(private ProposalService $service)
    {
    }

    /** Client: all proposals on their own project, side by side. */
    public function index(Request $request, Project $project)
    {
        abort_unless($project->client_id === $request->user()->id, 403);

        $proposals = $project->proposals()->with('freelancer')->latest()->get();

        return view('proposals.index', compact('project', 'proposals'));
    }

    /** Freelancer: the bid form (or their existing proposal). */
    public function create(Request $request, Project $project)
    {
        $user = $request->user();
        abort_unless($user->isFreelancer(), 403);

        $existing = $project->proposals()->where('freelancer_id', $user->id)->first();
        if ($existing) {
            return redirect()->route('proposals.show', $existing);
        }

        return view('proposals.form', ['project' => $project, 'proposal' => new Proposal()]);
    }

    public function store(ProposalRequest $request, Project $project)
    {
        abort_unless($request->user()->isFreelancer(), 403);

        try {
            $proposal = $this->service->submit($project, $request->user(), $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['proposal' => $e->getMessage()]);
        }

        return redirect()->route('proposals.show', $proposal)->with('success', 'Proposal submitted.');
    }

    /** Both sides: the proposal, its history and the actions available to this user. */
    public function show(Request $request, Proposal $proposal)
    {
        $proposal->load('project.client', 'freelancer', 'revisions.actor');

        $role = $this->service->roleFor($proposal, $request->user());
        abort_if($role === null, 403);

        return view('proposals.show', compact('proposal', 'role'));
    }

    public function edit(Request $request, Proposal $proposal)
    {
        $proposal->load('project');

        abort_unless($this->service->roleFor($proposal, $request->user()) === 'freelancer', 403);

        if ($proposal->status !== 'submitted') {
            return redirect()->route('proposals.show', $proposal)
                ->withErrors(['proposal' => 'A proposal can only be edited before the client responds.']);
        }

        return view('proposals.form', ['project' => $proposal->project, 'proposal' => $proposal]);
    }

    public function update(ProposalRequest $request, Proposal $proposal)
    {
        $proposal->load('project');

        try {
            $this->service->update($proposal, $request->user(), $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['proposal' => $e->getMessage()]);
        }

        return redirect()->route('proposals.show', $proposal)->with('success', 'Proposal updated.');
    }

    /** Either side: revised budget and/or deadline. */
    public function counter(CounterOfferRequest $request, Proposal $proposal)
    {
        $proposal->load('project');

        try {
            $this->service->counterOffer(
                $proposal,
                $request->user(),
                (float) $request->input('budget'),
                $request->input('deadline'),
                $request->input('note')
            );
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['proposal' => $e->getMessage()]);
        }

        return redirect()->route('proposals.show', $proposal)->with('success', 'Counteroffer sent.');
    }

    /** Accept, reject or withdraw. */
    public function transition(Request $request, Proposal $proposal)
    {
        $data = $request->validate([
            'status' => ['required', 'in:accepted,rejected,withdrawn'],
            'note'   => ['nullable', 'string', 'max:1000'],
        ]);

        $proposal->load('project');

        try {
            $this->service->transition($proposal, $data['status'], $request->user(), $data['note'] ?? null);
        } catch (DomainException $e) {
            return back()->withErrors(['proposal' => $e->getMessage()]);
        }

        return redirect()->route('proposals.show', $proposal)->with('success', 'Proposal ' . $data['status'] . '.');
    }
}