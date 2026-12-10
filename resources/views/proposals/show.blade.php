@php
    $badge = [
        'submitted'         => 'bg-blue-100 text-blue-800',
        'under_negotiation' => 'bg-yellow-100 text-yellow-800',
        'accepted'          => 'bg-green-100 text-green-800',
        'rejected'          => 'bg-red-100 text-red-700',
        'withdrawn'         => 'bg-gray-100 text-gray-700',
    ];
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    $isOpen = in_array($proposal->status, ['submitted', 'under_negotiation'], true);
    $myTurn = $isOpen && $proposal->last_offer_by !== $role;   // the other side made the latest offer
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Proposal: {{ $proposal->project->title }}</h2>
            <a href="{{ $role === 'client' ? route('projects.proposals.index', $proposal->project) : route('projects.show', $proposal->project) }}"
               class="text-sm text-gray-600 hover:underline">Back</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @error('proposal')
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>
            @enderror

            {{-- Current terms --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <span class="px-3 py-1 rounded-full text-sm font-medium {{ $badge[$proposal->status] }}">
                        {{ str_replace('_', ' ', ucfirst($proposal->status)) }}
                    </span>
                    @if ($isOpen)
                        <span class="text-sm text-gray-500">
                            Latest offer by the {{ $proposal->last_offer_by }}
                            @if ($myTurn) · <strong class="text-gray-800">your turn to respond</strong> @endif
                        </span>
                    @endif
                </div>

                <div class="grid sm:grid-cols-3 gap-4">
                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase">Freelancer</p>
                        <p class="text-gray-800">{{ $proposal->freelancer->name }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase">Current bid</p>
                        <p class="text-gray-800">৳{{ number_format($proposal->bid_amount, 2) }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500 uppercase">Delivery deadline</p>
                        <p class="text-gray-800">{{ $proposal->deadline->format('M j, Y') }}</p>
                    </div>
                </div>

                <p class="mt-4 text-xs font-medium text-gray-500 uppercase">Cover note</p>
                <p class="text-gray-700 whitespace-pre-line">{{ $proposal->cover_note }}</p>
            </div>

            {{-- Actions --}}
            @if ($isOpen)
                <div class="bg-white shadow-sm sm:rounded-lg p-6 space-y-5">
                    <h3 class="font-semibold text-gray-700">Actions</h3>

                    <div class="flex flex-wrap gap-3">
                        @if ($role === 'freelancer' && $proposal->status === 'submitted')
                            <a href="{{ route('proposals.edit', $proposal) }}"
                               class="px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">Edit proposal</a>
                        @endif

                        @if ($myTurn)
                            <form method="POST" action="{{ route('proposals.transition', $proposal) }}"
                                  onsubmit="return confirm('Accept these terms? This starts the project and rejects all other proposals.')">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="accepted">
                                <button class="px-4 py-2 bg-green-600 text-white text-sm rounded-md hover:bg-green-700">Accept terms</button>
                            </form>
                        @endif

                        @if ($role === 'client')
                            <form method="POST" action="{{ route('proposals.transition', $proposal) }}"
                                  onsubmit="return confirm('Reject this proposal?')">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="rejected">
                                <button class="px-4 py-2 bg-red-600 text-white text-sm rounded-md hover:bg-red-700">Reject</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('proposals.transition', $proposal) }}"
                                  onsubmit="return confirm('Withdraw your proposal?')">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="withdrawn">
                                <button class="px-4 py-2 bg-gray-600 text-white text-sm rounded-md hover:bg-gray-700">Withdraw</button>
                            </form>
                        @endif
                    </div>

                    @if ($myTurn)
                        <form method="POST" action="{{ route('proposals.counter', $proposal) }}" class="border-t pt-4 space-y-3">
                            @csrf
                            <h4 class="text-sm font-semibold text-gray-700">Send a counteroffer</h4>
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Revised budget (৳)</label>
                                    <input name="budget" class="{{ $input }}" value="{{ old('budget', $proposal->bid_amount) }}">
                                    @error('budget') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Revised deadline</label>
                                    <input type="date" name="deadline" class="{{ $input }}"
                                           value="{{ old('deadline', $proposal->deadline->format('Y-m-d')) }}">
                                    @error('deadline') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Note (optional)</label>
                                <textarea name="note" rows="2" class="{{ $input }}">{{ old('note') }}</textarea>
                                @error('note') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <button class="px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">Send counteroffer</button>
                        </form>
                    @else
                        <p class="text-sm text-gray-500 border-t pt-4">Waiting for the other side to respond to your latest offer.</p>
                    @endif
                </div>
            @endif

            {{-- History --}}
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-gray-700 mb-3">Negotiation history</h3>
                <ul class="space-y-3 text-sm">
                    @foreach ($proposal->revisions as $rev)
                        <li class="border-l-2 border-gray-200 pl-3">
                            <p class="text-gray-800">
                                <strong>{{ $rev->actor->name }}</strong> ({{ $rev->actor_role }})
                                @if ($rev->type === 'status_change')
                                    changed the status from {{ str_replace('_', ' ', $rev->from_status) }} to {{ str_replace('_', ' ', $rev->to_status) }}
                                @elseif ($rev->type === 'counteroffer')
                                    sent a counteroffer: ৳{{ number_format($rev->budget, 2) }}, deadline {{ $rev->deadline->format('M j, Y') }}
                                @else
                                    offered ৳{{ number_format($rev->budget, 2) }}, deadline {{ $rev->deadline->format('M j, Y') }}
                                @endif
                            </p>
                            @if ($rev->note) <p class="text-gray-600">"{{ $rev->note }}"</p> @endif
                            <p class="text-xs text-gray-400">{{ $rev->created_at->format('M j, Y g:i A') }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</x-app-layout>