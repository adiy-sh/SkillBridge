<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Milestone;
use App\Models\Task;
use App\Services\TaskService;
use DomainException;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function __construct(private TaskService $service)
    {
    }

    /** Task board for one milestone. Client and accepted freelancer can view it. */
    public function index(Request $request, Milestone $milestone)
    {
        $milestone->load('project.client', 'project.freelancer');

        abort_unless($this->service->canView($milestone, $request->user()), 403);

        $tasks = $milestone->tasks()->with('assignee')->orderBy('due_date')->get();
        $canManage = $this->service->canManage($milestone, $request->user());

        return view('tasks.index', compact('milestone', 'tasks', 'canManage'));
    }

    public function create(Request $request, Milestone $milestone)
    {
        $milestone->load('project.freelancer');

        abort_unless($this->service->canManage($milestone, $request->user()), 403);

        return view('tasks.form', [
            'milestone' => $milestone,
            'task'      => new Task(),
            'assignees' => $this->service->assignableUsers($milestone),
        ]);
    }

    public function store(TaskRequest $request, Milestone $milestone)
    {
        $milestone->load('project.freelancer');

        try {
            $this->service->create($milestone, $request->user(), $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['task' => $e->getMessage()]);
        }

        return redirect()->route('milestones.tasks.index', $milestone)->with('success', 'Task created.');
    }

    public function edit(Request $request, Task $task)
    {
        $task->load('milestone.project.freelancer');

        abort_unless($this->service->canManage($task->milestone, $request->user()), 403);

        return view('tasks.form', [
            'milestone' => $task->milestone,
            'task'      => $task,
            'assignees' => $this->service->assignableUsers($task->milestone),
        ]);
    }

    public function update(TaskRequest $request, Task $task)
    {
        $task->load('milestone.project.freelancer');

        try {
            $this->service->update($task, $request->user(), $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['task' => $e->getMessage()]);
        }

        return redirect()->route('milestones.tasks.index', $task->milestone_id)->with('success', 'Task updated.');
    }

    public function destroy(Request $request, Task $task)
    {
        $task->load('milestone.project.freelancer');

        try {
            $this->service->delete($task, $request->user());
        } catch (DomainException $e) {
            return back()->withErrors(['task' => $e->getMessage()]);
        }

        return redirect()->route('milestones.tasks.index', $task->milestone_id)->with('success', 'Task deleted.');
    }
}