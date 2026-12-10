@php
    $badge = [
        'submitted'         => 'bg-blue-100 text-blue-800',
        'under_negotiation' => 'bg-yellow-100 text-yellow-800',
        'accepted'          => 'bg-green-100 text-green-800',
        'rejected'          => 'bg-red-100 text-red-700',
        'withdrawn'         => 'bg-gray-100 text-gray-700',
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Proposals: {{ $project->title }}</h2>
            <a href="{{ route('projects.show', $project) }}" class="text-sm text-gray-600 hover:underline">Back to project</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm text-gray-600 flex flex-wrap gap-6">
                <p>Your budget: <strong>{{ $project->budget ? '৳' . number_format($project->budget, 2) : 'not set' }}</strong></p>
                <p>Your deadline: <strong>{{ $project->deadline ? $project->deadline->format('M j, Y') : 'not set' }}</strong></p>
                <p>Proposals received: <strong>{{ $proposals->count() }}</strong></p>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-medium uppercase text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Freelancer</th>
                            <th class="px-4 py-3">Bid</th>
                            <th class="px-4 py-3">Deadline</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Latest offer</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($proposals as $p)
                            <tr>
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $p->freelancer->name }}</td>
                                <td class="px-4 py-3 text-gray-700">৳{{ number_format($p->bid_amount, 2) }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ $p->deadline->format('M j, Y') }}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded-full text-xs {{ $badge[$p->status] }}">{{ str_replace('_', ' ', $p->status) }}</span>
                                </td>
                                <td class="px-4 py-3 text-gray-600">
                                    @if (in_array($p->status, ['submitted', 'under_negotiation'], true))
                                        by the {{ $p->last_offer_by }}
                                        @if ($p->last_offer_by === 'freelancer') <strong class="text-gray-800">· needs your response</strong> @endif
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('proposals.show', $p) }}" class="text-indigo-600 hover:underline">Open</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-6 text-center text-gray-500">No proposals yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>