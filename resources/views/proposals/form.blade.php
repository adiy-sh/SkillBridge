@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $proposal->exists ? 'Edit proposal' : 'Submit a proposal' }}: {{ $project->title }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @error('proposal')
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>
            @enderror

            <div class="bg-white shadow-sm sm:rounded-lg p-6 text-sm text-gray-600">
                <p>Client budget: <strong>{{ $project->budget ? '৳' . number_format($project->budget, 2) : 'not set' }}</strong></p>
                <p>Project deadline: <strong>{{ $project->deadline ? $project->deadline->format('M j, Y') : 'not set' }}</strong></p>
            </div>

            <form method="POST"
                  action="{{ $proposal->exists ? route('proposals.update', $proposal) : route('projects.proposals.store', $project) }}"
                  class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf
                @if ($proposal->exists) @method('PUT') @endif

                <div>
                    <label class="block text-sm font-medium text-gray-700">Your bid amount (৳)</label>
                    <input name="bid_amount" class="{{ $input }}" value="{{ old('bid_amount', $proposal->bid_amount) }}">
                    @error('bid_amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Proposed delivery deadline</label>
                    <input type="date" name="deadline" class="{{ $input }}"
                           value="{{ old('deadline', optional($proposal->deadline)->format('Y-m-d')) }}">
                    @error('deadline') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Cover note</label>
                    <textarea name="cover_note" rows="5" class="{{ $input }}">{{ old('cover_note', $proposal->cover_note) }}</textarea>
                    @error('cover_note') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center gap-4">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">
                        {{ $proposal->exists ? 'Save changes' : 'Submit proposal' }}
                    </button>
                    <a href="{{ route('projects.show', $project) }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>