@php
    $columns = [
        'todo'        => 'To do',
        'in_progress' => 'In progress',
        'done'        => 'Done',
    ];
    $priorityBadge = [
        'low'    => 'bg-gray-100 text-gray-700',
        'medium' => 'bg-yellow-100 text-yellow-800',
        'high'   => 'bg-red-100 text-red-700',
    ];
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tasks: {{ $milestone->title }}</h2>
            <a href="{{ route('projects.milestones.index', $milestone->project) }}" class="text-sm text-gray-600 hover:underline">Back to milestones</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</div>
            @endif
            @error('task')
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>
            @enderror

            <div class="bg-white shadow-sm sm:rounded-lg p-6 flex items-center justify-between">
                <div class="text-sm text-gray-600">
                    <p>Project: <strong>{{ $milestone->project->title }}</strong></p>
                    <p>Milestone due: <strong>{{ $milestone->due_date->format('M j, Y') }}</strong> · {{ $tasks->count() }} task(s)</p>
                    @if (! $milestone->project->freelancer_id)
                        <p class="text-yellow-700 mt-1">No freelancer has been accepted for this project yet, so tasks can't be added.</p>
                    @endif
                </div>
                @if ($canManage)
                    <a href="{{ route('milestones.tasks.create', $milestone) }}"
                       class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">Add task</a>
                @endif
            </div>

            <div class="grid md:grid-cols-3 gap-4">
                @foreach ($columns as $status => $label)
                    @php $items = $tasks->where('status', $status); @endphp
                    <div class="bg-gray-50 rounded-lg p-3">
                        <h3 class="text-sm font-semibold text-gray-700 mb-3">{{ $label }} <span class="text-gray-400">({{ $items->count() }})</span></h3>

                        <div class="space-y-3">
                            @forelse ($items as $task)
                                <div class="bg-white shadow-sm rounded-md p-3 text-sm">
                                    <p class="font-medium text-gray-900">{{ $task->title }}</p>
                                    @if ($task->description)
                                        <p class="text-gray-600 mt-1">{{ $task->description }}</p>
                                    @endif

                                    <div class="flex flex-wrap items-center gap-2 mt-2">
                                        <span class="px-2 py-0.5 rounded-full text-xs {{ $priorityBadge[$task->priority] }}">{{ $task->priority }}</span>
                                        @if ($task->is_overdue)
                                            <span class="px-2 py-0.5 rounded-full text-xs bg-red-100 text-red-700 font-semibold">OVERDUE</span>
                                        @endif
                                    </div>

                                    <p class="text-xs text-gray-500 mt-2">
                                        Assigned to: {{ $task->assignee?->name ?? 'Unassigned' }}<br>
                                        Due: {{ $task->due_date->format('M j, Y') }}
                                    </p>

                                    @if ($canManage)
                                        <div class="mt-2 text-right">
                                            <a href="{{ route('tasks.edit', $task) }}" class="text-indigo-600 hover:underline">Edit</a>
                                            <form method="POST" action="{{ route('tasks.destroy', $task) }}" class="inline"
                                                  onsubmit="return confirm('Delete this task?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="ml-3 text-red-600 hover:underline">Delete</button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-gray-400">No tasks.</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>