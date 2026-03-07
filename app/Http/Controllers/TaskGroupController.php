<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskGroupRequest;
use App\Http\Requests\UpdateTaskGroupRequest;
use App\Models\Agent;
use App\Models\Conversation;
use App\Models\TaskGroup;
use App\Services\Security\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TaskGroupController extends Controller
{
    public function index(): Response
    {
        $taskGroups = TaskGroup::query()
            ->withoutGlobalScopes()
            ->availableFor(Auth::user())
            ->with('agents:id,name,icon')
            ->withCount('agents')
            ->latest()
            ->get();

        $agents = Agent::where('is_active', true)->get(['id', 'name', 'icon', 'description']);

        return Inertia::render('TaskGroups/Index', [
            'taskGroups' => $taskGroups,
            'agents' => $agents,
        ]);
    }

    public function create(): Response
    {
        $agents = Agent::where('is_active', true)->get(['id', 'name', 'icon', 'description']);

        return Inertia::render('TaskGroups/Create', [
            'agents' => $agents,
        ]);
    }

    public function store(StoreTaskGroupRequest $request): RedirectResponse
    {
        $taskGroup = TaskGroup::create([
            'user_id' => Auth::id(),
            'team_id' => $request->validated('is_shared') ? Auth::user()->currentTeam()?->id : null,
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'orchestrator_prompt' => $request->validated('orchestrator_prompt'),
            'icon' => $request->validated('icon') ?? 'Layers',
            'is_shared' => $request->validated('is_shared', false),
        ]);

        $agents = collect($request->validated('agents', []))->mapWithKeys(fn (array $agent, int $index) => [
            $agent['agent_id'] => [
                'role_description' => $agent['role_description'] ?? null,
                'sort_order' => $index,
            ],
        ]);

        $taskGroup->agents()->attach($agents);

        app(AuditService::class)->logCreated($taskGroup, 'task_group.created');

        return redirect()->route('task-groups.show', $taskGroup)
            ->with('success', 'Task group created successfully.');
    }

    public function show(TaskGroup $taskGroup): Response
    {
        Gate::authorize('view', $taskGroup);

        $taskGroup->load(['agents:id,name,icon,description', 'user:id,name']);

        return Inertia::render('TaskGroups/Show', [
            'taskGroup' => $taskGroup,
        ]);
    }

    public function edit(TaskGroup $taskGroup): Response
    {
        Gate::authorize('update', $taskGroup);

        $taskGroup->load('agents:id,name,icon,description');
        $agents = Agent::where('is_active', true)->get(['id', 'name', 'icon', 'description']);

        return Inertia::render('TaskGroups/Edit', [
            'taskGroup' => $taskGroup,
            'agents' => $agents,
        ]);
    }

    public function update(UpdateTaskGroupRequest $request, TaskGroup $taskGroup): RedirectResponse
    {
        Gate::authorize('update', $taskGroup);

        $taskGroup->update([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'orchestrator_prompt' => $request->validated('orchestrator_prompt'),
            'icon' => $request->validated('icon'),
            'is_shared' => $request->validated('is_shared', $taskGroup->is_shared),
        ]);

        if ($request->has('agents')) {
            $agents = collect($request->validated('agents', []))->mapWithKeys(fn (array $agent, int $index) => [
                $agent['agent_id'] => [
                    'role_description' => $agent['role_description'] ?? null,
                    'sort_order' => $index,
                ],
            ]);

            $taskGroup->agents()->sync($agents);
        }

        app(AuditService::class)->logUpdated($taskGroup, 'task_group.updated');

        return redirect()->route('task-groups.show', $taskGroup)
            ->with('success', 'Task group updated successfully.');
    }

    public function destroy(TaskGroup $taskGroup): RedirectResponse
    {
        Gate::authorize('delete', $taskGroup);

        app(AuditService::class)->logDeleted($taskGroup, 'task_group.deleted');

        $taskGroup->delete();

        return redirect()->route('task-groups.index')
            ->with('success', 'Task group deleted successfully.');
    }

    public function start(TaskGroup $taskGroup): RedirectResponse
    {
        Gate::authorize('view', $taskGroup);

        $firstAgent = $taskGroup->agents()->first();

        $conversation = Conversation::create([
            'user_id' => Auth::id(),
            'agent_id' => $firstAgent?->id ?? $taskGroup->agents->first()?->id,
            'task_group_id' => $taskGroup->id,
            'title' => $taskGroup->name.' conversation',
        ]);

        return redirect()->route('conversations.show', $conversation);
    }
}
