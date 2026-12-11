@php
    $input = 'mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $task->exists ? 'Edit task' : 'New task' }}: {{ $milestone->title }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @error('task')
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $message }}</div>
            @enderror

            <form method="POST"
                  action="{{ $task->exists ? route('tasks.update', $task) : route('milestones.tasks.store', $milestone) }}"
                  class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf
                @if ($task->exists) @method('PUT') @endif

                <div>
                    <label class="block text-sm font-medium text-gray-700">Title</label>
                    <input name="title" class="{{ $input }}" value="{{ old('title', $task->title) }}">
                    @error('title') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Description</label>
                    <textarea name="description" rows="3" class="{{ $input }}">{{ old('description', $task->description) }}</textarea>
                    @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Assign to</label>
                    <select name="assignee_id" class="{{ $input }}">
                        <option value="">Unassigned</option>
                        @foreach ($assignees as $person)
                            <option value="{{ $person->id }}" @selected((string) old('assignee_id', $task->assignee_id) === (string) $person->id)>{{ $person->name }}</option>
                        @endforeach
                    </select>
                    @error('assignee_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Status</label>
                        <select name="status" class="{{ $input }}">
                            @foreach (\App\Models\Task::STATUSES as $s)
                                <option value="{{ $s }}" @selected(old('status', $task->status ?: 'todo') === $s)>{{ str_replace('_', ' ', $s) }}</option>
                            @endforeach
                        </select>
                        @error('status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Priority</label>
                        <select name="priority" class="{{ $input }}">
                            @foreach (\App\Models\Task::PRIORITIES as $p)
                                <option value="{{ $p }}" @selected(old('priority', $task->priority ?: 'medium') === $p)>{{ $p }}</option>
                            @endforeach
                        </select>
                        @error('priority') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Due date</label>
                        <input type="date" name="due_date" class="{{ $input }}"
                               value="{{ old('due_date', optional($task->due_date)->format('Y-m-d')) }}">
                        @error('due_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="flex items-center gap-4">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 text-white text-xs font-semibold uppercase tracking-widest rounded-md hover:bg-gray-700">
                        {{ $task->exists ? 'Save changes' : 'Create task' }}
                    </button>
                    <a href="{{ route('milestones.tasks.index', $milestone) }}" class="text-sm text-gray-600 hover:underline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>