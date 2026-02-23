<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendMessageRequest;
use App\Http\Requests\StoreConversationRequest;
use App\Models\Agent;
use App\Models\Conversation;
use App\Services\Chat\ChatOrchestrator;
use App\Services\Security\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConversationController extends Controller
{
    public function index(): Response
    {
        $conversations = Conversation::query()
            ->where('user_id', Auth::id())
            ->with('agent:id,name,icon')
            ->withCount('messages')
            ->latest()
            ->get();

        $agents = Agent::where('is_active', true)
            ->get(['id', 'name', 'slug', 'icon', 'description', 'supported_data_source_types']);

        return Inertia::render('Conversations/Index', [
            'conversations' => $conversations,
            'agents' => $agents,
        ]);
    }

    public function store(StoreConversationRequest $request): RedirectResponse
    {
        $agent = Agent::findOrFail($request->validated('agent_id'));

        $conversation = Conversation::create([
            'user_id' => Auth::id(),
            'agent_id' => $agent->id,
            'title' => $request->validated('title') ?? $agent->name.' conversation',
        ]);

        app(AuditService::class)->logCreated($conversation, 'conversation.created');

        return redirect()->route('conversations.show', $conversation);
    }

    public function show(Conversation $conversation): Response
    {
        $conversation->load(['agent:id,name,icon,slug', 'messages' => fn ($q) => $q->orderBy('created_at')]);

        $conversations = Conversation::query()
            ->where('user_id', Auth::id())
            ->with('agent:id,name,icon')
            ->withCount('messages')
            ->latest()
            ->get();

        $agents = Agent::where('is_active', true)->get(['id', 'name', 'slug', 'icon', 'description']);

        return Inertia::render('Conversations/Show', [
            'conversation' => $conversation,
            'conversations' => $conversations,
            'agents' => $agents,
        ]);
    }

    public function destroy(Conversation $conversation): RedirectResponse
    {
        app(AuditService::class)->logDeleted($conversation, 'conversation.deleted');

        $conversation->delete();

        return redirect()->route('conversations.index');
    }

    public function sendMessage(SendMessageRequest $request, Conversation $conversation, ChatOrchestrator $orchestrator): StreamedResponse
    {
        $userMessage = $request->validated('message');

        return new StreamedResponse(function () use ($conversation, $userMessage, $orchestrator) {
            try {
                foreach ($orchestrator->handleStreamingMessage($conversation, $userMessage) as $event) {
                    echo 'data: '.json_encode($event)."\n\n";

                    if (ob_get_level() > 0) {
                        ob_flush();
                    }

                    flush();
                }
            } catch (\Throwable $e) {
                echo 'data: '.json_encode(['type' => 'error', 'message' => $e->getMessage()])."\n\n";

                if (ob_get_level() > 0) {
                    ob_flush();
                }

                flush();
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
