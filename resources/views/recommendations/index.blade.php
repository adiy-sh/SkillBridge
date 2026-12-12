<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Recommended Projects
                </h2>
                <p class="text-xs text-gray-500 mt-0.5">
                    Top open projects ranked 0–100 by skill overlap, category, experience, deadline fit &amp; past interactions.
                </p>
            </div>
            <a href="{{ route('projects.index') }}"
               class="px-4 py-2 text-sm border border-gray-300 rounded-md hover:bg-gray-50">
                Browse All Projects
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(! $hasSkills)
                {{-- Empty state (a): freelancer has no skills yet --}}
                <div class="bg-white rounded-lg shadow p-8 text-center space-y-3">
                    <p class="text-gray-700 font-medium">Add your skills to get personalized project recommendations.</p>
                    <p class="text-sm text-gray-500">
                        We match open projects against your skills, proficiency levels, experience, and availability.
                    </p>
                    <a href="{{ route('freelancer.profile.edit') }}"
                       class="inline-block px-4 py-2 bg-indigo-600 text-white text-sm rounded-md hover:bg-indigo-700">
                        Add Skills to My Profile
                    </a>
                </div>
            @else

                {{-- Optional minimum score filter --}}
                <form method="GET" action="{{ route('recommendations.index') }}"
                      class="bg-white rounded-lg shadow p-4 flex flex-wrap items-end gap-4">
                    <div>
                        <label for="min_score" class="block text-xs font-medium text-gray-600 mb-1">
                            Minimum Score (0–100, optional)
                        </label>
                        <input id="min_score" type="number" name="min_score" min="0" max="100" step="1"
                               value="{{ $minScore !== null ? (int) $minScore : '' }}"
                               placeholder="e.g. 50"
                               class="w-44 border-gray-300 rounded-md shadow-sm text-sm">
                    </div>

                    <button type="submit"
                            class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                        Filter
                    </button>

                    @if($minScore !== null)
                        <a href="{{ route('recommendations.index') }}"
                           class="px-4 py-2 bg-gray-100 text-gray-700 text-sm rounded-md hover:bg-gray-200">
                            Reset
                        </a>
                    @endif
                </form>

                @if($totalCandidates === 0)
                    {{-- Empty state (b): skills exist, but no open/non-expired/unapplied projects remain --}}
                    <div class="bg-white rounded-lg shadow p-8 text-center text-gray-500">
                        No open projects are currently available to recommend. Check back soon or
                        <a href="{{ route('projects.index') }}" class="text-indigo-600 hover:underline">browse all projects</a>.
                    </div>
                @elseif($recommendations->isEmpty())
                    {{-- Empty state (c): projects exist, but none meet the minimum score --}}
                    <div class="bg-white rounded-lg shadow p-8 text-center space-y-2 text-gray-500">
                        <p>No recommendations meet your minimum score of <strong>{{ $minScore }}</strong>.</p>
                        <a href="{{ route('recommendations.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">
                            Show all recommendations
                        </a>
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach($recommendations as $rank => $entry)
                            @php
                                $project   = $entry['project'];
                                $breakdown = $entry['breakdown'];
                            @endphp
                            <div class="bg-white rounded-lg shadow p-6 space-y-4">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-xs font-bold text-gray-400">#{{ $rank + 1 }}</span>
                                            <a href="{{ route('projects.show', $project) }}"
                                               class="text-lg font-semibold text-gray-800 hover:text-indigo-600">
                                                {{ $project->title }}
                                            </a>
                                            @if($project->category)
                                                <span class="text-xs bg-indigo-50 text-indigo-700 px-2.5 py-0.5 rounded-full">
                                                    {{ config('skillbridge.categories')[$project->category] ?? $project->category }}
                                                </span>
                                            @endif
                                        </div>

                                        <div class="flex flex-wrap gap-4 text-xs text-gray-500">
                                            @if($project->budget !== null)
                                                <span class="font-medium text-gray-700">৳{{ number_format((float) $project->budget, 0) }}</span>
                                            @endif
                                            @if($project->deadline)
                                                <span>Due {{ $project->deadline->format('M j, Y') }}</span>
                                            @endif
                                            @if($project->experience_level)
                                                <span>{{ config('skillbridge.experience_levels')[$project->experience_level] ?? $project->experience_level }}</span>
                                            @endif
                                            @if($project->work_arrangement)
                                                <span>{{ config('skillbridge.work_arrangements')[$project->work_arrangement] ?? $project->work_arrangement }}</span>
                                            @endif
                                            <span>Posted by {{ $project->client->name }}</span>
                                        </div>
                                    </div>

                                    {{-- Total score badge --}}
                                    <div class="text-right shrink-0">
                                        <div class="inline-flex items-baseline gap-1 px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-800">
                                            <span class="text-2xl font-bold">{{ number_format($entry['total_score'], 1) }}</span>
                                            <span class="text-xs text-indigo-600">/ 100</span>
                                        </div>
                                        <div class="mt-2">
                                            <a href="{{ route('projects.show', $project) }}"
                                               class="text-xs text-indigo-600 hover:underline font-medium">
                                                View Project →
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                {{-- Plain-language reasons --}}
                                @if(! empty($entry['reasons']))
                                    <div class="flex flex-wrap gap-2">
                                        @foreach($entry['reasons'] as $reason)
                                            <span class="text-xs bg-emerald-50 text-emerald-800 px-2.5 py-1 rounded">
                                                ✓ {{ $reason }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Factor score breakdown --}}
                                <div class="grid sm:grid-cols-3 lg:grid-cols-5 gap-3 pt-3 border-t border-gray-100">
                                    @foreach($weights as $factor => $maxWeight)
                                        @php
                                            $pts = $breakdown[$factor] ?? 0;
                                            $pct = $maxWeight > 0 ? min(100, round(($pts / $maxWeight) * 100)) : 0;
                                        @endphp
                                        <div>
                                            <div class="flex justify-between text-xs text-gray-600 mb-1">
                                                <span class="capitalize">{{ $factor }}</span>
                                                <span class="font-medium">{{ $pts }}/{{ $maxWeight }}</span>
                                            </div>
                                            <div class="w-full bg-gray-100 rounded-full h-1.5">
                                                <div class="bg-indigo-600 h-1.5 rounded-full" style="width: {{ $pct }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

            @endif
        </div>
    </div>
</x-app-layout>
