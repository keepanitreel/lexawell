<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAgentRequest;
use App\Http\Requests\UpdateAgentRequest;
use App\Models\Agent;
use App\Models\DataSource;
use App\Models\Tool;
use App\Services\Security\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AgentController extends Controller
{
    public function index(): Response
    {
        $agents = Agent::query()
            ->with(['tools', 'dataSources:data_sources.id,data_sources.name,data_sources.type'])
            ->latest()
            ->get();

        return Inertia::render('Agents/Index', [
            'agents' => $agents,
        ]);
    }

    public function create(): Response
    {
        $tools = Tool::where('is_active', true)->get(['id', 'slug', 'name', 'description']);
        $dataSources = DataSource::query()
            ->where('status', 'ready')
            ->get(['id', 'name', 'type', 'status']);

        return Inertia::render('Agents/Create', [
            'availableTools' => $tools,
            'availableDataSources' => $dataSources,
        ]);
    }

    public function store(StoreAgentRequest $request): RedirectResponse
    {
        $agent = Agent::create([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'icon' => $request->validated('icon'),
            'is_active' => $request->validated('is_active', true),
            'system_prompt' => $request->validated('system_prompt'),
            'prompt_persona' => $request->validated('prompt_persona'),
            'prompt_instructions' => $request->validated('prompt_instructions'),
            'prompt_constraints' => $request->validated('prompt_constraints'),
            'prompt_output_format' => $request->validated('prompt_output_format'),
        ]);

        $this->syncTools($agent, $request->validated('tools', []));
        $this->syncDataSources($agent, $request->validated('data_sources', []));

        app(AuditService::class)->logCreated($agent, 'agent.created');

        return redirect()->route('agents.edit', $agent)
            ->with('success', 'Agent created successfully.');
    }

    public function edit(Agent $agent): Response
    {
        Gate::authorize('view', $agent);

        $agent->load(['tools', 'dataSources']);
        $tools = Tool::where('is_active', true)->get(['id', 'slug', 'name', 'description']);
        $dataSources = DataSource::query()
            ->where('status', 'ready')
            ->get(['id', 'name', 'type', 'status']);

        return Inertia::render('Agents/Edit', [
            'agent' => $agent,
            'availableTools' => $tools,
            'availableDataSources' => $dataSources,
        ]);
    }

    public function update(UpdateAgentRequest $request, Agent $agent): RedirectResponse
    {
        Gate::authorize('update', $agent);

        $agent->update([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'icon' => $request->validated('icon'),
            'is_active' => $request->validated('is_active', true),
            'system_prompt' => $request->validated('system_prompt'),
            'prompt_persona' => $request->validated('prompt_persona'),
            'prompt_instructions' => $request->validated('prompt_instructions'),
            'prompt_constraints' => $request->validated('prompt_constraints'),
            'prompt_output_format' => $request->validated('prompt_output_format'),
        ]);

        $this->syncTools($agent, $request->validated('tools', []));
        $this->syncDataSources($agent, $request->validated('data_sources', []));

        return redirect()->route('agents.edit', $agent)
            ->with('success', 'Agent updated successfully.');
    }

    public function destroy(Agent $agent): RedirectResponse
    {
        Gate::authorize('delete', $agent);

        app(AuditService::class)->logDeleted($agent, 'agent.deleted');

        $agent->delete();

        return redirect()->route('agents.index')
            ->with('success', 'Agent deleted successfully.');
    }

    /**
     * @param  array<int, array{data_source_id: int, priority?: int}>  $dataSources
     */
    private function syncDataSources(Agent $agent, array $dataSources): void
    {
        $syncData = [];
        foreach ($dataSources as $ds) {
            $syncData[$ds['data_source_id']] = ['priority' => $ds['priority'] ?? 0];
        }
        $agent->dataSources()->sync($syncData);
    }

    /**
     * @param  array<int, array{tool_id: int, configuration?: array<string, mixed>|null}>  $tools
     */
    private function syncTools(Agent $agent, array $tools): void
    {
        $syncData = [];

        foreach ($tools as $tool) {
            $config = $tool['configuration'] ?? null;

            $syncData[$tool['tool_id']] = [
                'configuration' => $config,
            ];
        }

        $agent->tools()->sync($syncData);
    }
}
