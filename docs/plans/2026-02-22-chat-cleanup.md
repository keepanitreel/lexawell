# Chat Area Cleanup Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Clean up the chat sidebar — make conversations deletable via right-click context menu, show smart auto-generated titles, and display agent names as small badges.

**Architecture:** Three independent changes: (1) Backend destroy endpoint + frontend context menu with confirmation dialog, (2) Title auto-generation — first user message as initial title, then LLM-generated summary after first AI response, sent back via SSE event, (3) Sidebar redesign — conversation title is primary text, agent shown as a small muted badge.

**Tech Stack:** Laravel 12, Vue 3, Inertia.js v2, Tailwind CSS v4, Pest v4, shadcn-vue (Badge, DropdownMenu, Dialog components)

---

## Task 1: Backend — Add `destroy` Route and Controller Method

**Files:**
- Modify: `routes/web.php:35-36`
- Modify: `app/Http/Controllers/ConversationController.php`
- Test: `tests/Feature/ConversationTest.php`

**Step 1: Write the failing tests**

Add to `tests/Feature/ConversationTest.php`:

```php
test('user can delete own conversation', function () {
    [$user, $team] = createAuthUserWithTeam();

    $agent = Agent::factory()->create();

    $conversation = Conversation::factory()->create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'agent_id' => $agent->id,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->delete(route('conversations.destroy', $conversation));

    $response->assertRedirect(route('conversations.index'));
    expect(Conversation::find($conversation->id))->toBeNull();
});

test('user cannot delete other teams conversation', function () {
    [$user, $team] = createAuthUserWithTeam();

    $otherTeam = Team::factory()->create();
    $otherUser = User::factory()->create();
    $otherTeam->users()->attach($otherUser->id, ['role' => 'owner']);

    $agent = Agent::factory()->create();

    $otherConversation = Conversation::factory()->create([
        'team_id' => $otherTeam->id,
        'user_id' => $otherUser->id,
        'agent_id' => $agent->id,
    ]);

    $response = $this->actingAs($user)
        ->withSession(['current_team_id' => $team->id])
        ->delete(route('conversations.destroy', $otherConversation));

    $response->assertNotFound();
    expect(Conversation::find($otherConversation->id))->not->toBeNull();
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="can delete\|cannot delete other teams conversation"`
Expected: FAIL — route not defined

**Step 3: Add destroy route**

In `routes/web.php`, change the conversations resource from:
```php
Route::resource('conversations', ConversationController::class)
    ->only(['index', 'store', 'show']);
```
To:
```php
Route::resource('conversations', ConversationController::class)
    ->only(['index', 'store', 'show', 'destroy']);
```

**Step 4: Add destroy method to ConversationController**

Add to `app/Http/Controllers/ConversationController.php`:

```php
public function destroy(Conversation $conversation): RedirectResponse
{
    app(AuditService::class)->logDeleted($conversation, 'conversation.deleted');

    $conversation->delete();

    return redirect()->route('conversations.index');
}
```

**Step 5: Run tests to verify they pass**

Run: `php artisan test --compact --filter="can delete\|cannot delete other teams conversation"`
Expected: PASS

**Step 6: Run Pint and commit**

```bash
vendor/bin/pint --dirty --format agent
```
Then generate Wayfinder routes so the frontend `destroy` action becomes available:
```bash
php artisan wayfinder:generate
```
Commit: `feat: add conversation delete endpoint`

---

## Task 2: Backend — Smart Title Auto-Generation

**Files:**
- Modify: `app/Http/Controllers/ConversationController.php` (store method)
- Modify: `app/Services/Chat/ChatOrchestrator.php` (handleStreamingMessage)
- Test: `tests/Feature/ConversationTest.php`
- Test: `tests/Feature/Services/Chat/ChatOrchestratorTest.php`

The approach: When a conversation is created, default title is null (no title yet). When the first user message is sent, set the title to a truncated version of that message. After the first AI response completes, ask the LLM to generate a short summary title and emit it as an SSE event.

**Step 1: Write failing test for initial title from first message**

Add to `tests/Feature/Services/Chat/ChatOrchestratorTest.php` (follow the existing test pattern with `setupConversation()`):

```php
test('first user message sets conversation title', function () {
    [$conversation, $user, $team] = setupConversation();

    // Clear the factory-generated title to simulate a new conversation
    $conversation->update(['title' => null]);

    Http::fake([
        'api.openai.com/*' => Http::response([
            'id' => 'chatcmpl-test',
            'choices' => [['message' => ['role' => 'assistant', 'content' => 'Hello!']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
    ]);

    $orchestrator = app(ChatOrchestrator::class);
    $orchestrator->handleMessage($conversation, 'Show me all users in the database');

    $conversation->refresh();
    expect($conversation->title)->toBe('Show me all users in the database');
});

test('first user message title is truncated at 80 chars', function () {
    [$conversation, $user, $team] = setupConversation();

    $conversation->update(['title' => null]);

    Http::fake([
        'api.openai.com/*' => Http::response([
            'id' => 'chatcmpl-test',
            'choices' => [['message' => ['role' => 'assistant', 'content' => 'Sure!']]],
            'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 5],
        ]),
    ]);

    $longMessage = str_repeat('a', 120);
    $orchestrator = app(ChatOrchestrator::class);
    $orchestrator->handleMessage($conversation, $longMessage);

    $conversation->refresh();
    expect(strlen($conversation->title))->toBeLessThanOrEqual(83); // 80 + '...'
});
```

**Step 2: Run tests to verify they fail**

Run: `php artisan test --compact --filter="first user message"`
Expected: FAIL

**Step 3: Implement title setting in ChatOrchestrator**

In `app/Services/Chat/ChatOrchestrator.php`, add a private method:

```php
private function setInitialTitleIfNeeded(Conversation $conversation, string $userMessage): void
{
    if ($conversation->title !== null) {
        return;
    }

    $title = mb_strlen($userMessage) > 80
        ? mb_substr($userMessage, 0, 80) . '...'
        : $userMessage;

    $conversation->update(['title' => $title]);
}
```

Call it in both `handleMessage()` and `handleStreamingMessage()` right after storing the user message:

```php
$userMsg = $this->storeMessage($conversation, 'user', $userMessage);
$this->setInitialTitleIfNeeded($conversation, $userMessage);
```

**Step 4: Run tests to verify they pass**

Run: `php artisan test --compact --filter="first user message"`
Expected: PASS

**Step 5: Implement AI-generated title after first response**

In `handleStreamingMessage()`, after the `message_complete` yield, add title generation logic. Add a new method to ChatOrchestrator:

```php
private function generateSmartTitle(Conversation $conversation, string $userMessage, string $assistantResponse): ?string
{
    // Only generate for the first exchange (conversation has exactly 2-3 messages: user + assistant, possibly tool)
    $messageCount = $conversation->messages()->count();
    if ($messageCount > 5) {
        return null;
    }

    try {
        $provider = $this->resolveProvider($conversation);
        $response = $provider->chat([
            ['role' => 'system', 'content' => 'Generate a concise 3-8 word title for this conversation. Return ONLY the title text, nothing else. No quotes.'],
            ['role' => 'user', 'content' => "User asked: {$userMessage}\n\nAssistant replied: " . mb_substr($assistantResponse, 0, 500)],
        ]);

        $title = trim($response->content);
        if ($title && mb_strlen($title) <= 100) {
            $conversation->update(['title' => $title]);
            return $title;
        }
    } catch (\Throwable) {
        // Title generation is non-critical; keep the truncated message title
    }

    return null;
}
```

In `handleStreamingMessage()`, right before the `message_complete` yield, call the title generator and yield a title event:

```php
// After storing assistant message, before message_complete yield
$newTitle = $this->generateSmartTitle($conversation, $userMessage, $fullContent);
if ($newTitle) {
    yield ['type' => 'title_updated', 'title' => $newTitle];
}

yield ['type' => 'message_complete', 'content' => ''];
```

**Step 6: Update store method to not set default title**

In `ConversationController::store()`, change:
```php
'title' => $request->validated('title') ?? $agent->name.' conversation',
```
To:
```php
'title' => $request->validated('title'),
```

This way new conversations start with `null` title, triggering the auto-title on first message.

**Step 7: Run all conversation tests**

Run: `php artisan test --compact tests/Feature/ConversationTest.php tests/Feature/Services/Chat/ChatOrchestratorTest.php`
Expected: PASS

**Step 8: Run Pint and commit**

```bash
vendor/bin/pint --dirty --format agent
```
Commit: `feat: auto-generate conversation titles from user messages`

---

## Task 3: Frontend — Handle Title Updates via SSE

**Files:**
- Modify: `resources/js/composables/useChat.ts`

**Step 1: Add title_updated event handling**

In `useChat.ts`, add a `title` ref and handle the new SSE event:

Add to the return values:
```typescript
const title = ref<string | null>(null);
```

In the `handleSSEEvent` switch, add:
```typescript
case 'title_updated': {
    title.value = event.title as string;
    // Update the page title
    document.title = `${event.title} - Supportable`;
    break;
}
```

Return `title` from the composable alongside the existing values.

**Step 2: Commit**

Commit: `feat: handle title_updated SSE events in useChat`

---

## Task 4: Frontend — Redesign Sidebar Chat Items with Agent Badge

**Files:**
- Modify: `resources/js/components/chat/ChatSidebar.vue`

**Step 1: Redesign the chat list items**

Activate `tailwindcss-development` and `inertia-vue-development` skills.

Replace the current sidebar item layout. Current layout shows: `[icon] [title] [time]` where title is the conversation title and icon is the agent icon.

New layout should be:
```
[Conversation title (truncated)]          [time]
[Agent badge]
```

The agent badge is a small pill/bubble with tiny text, using the existing Badge component with `secondary` variant.

Updated `ChatSidebar.vue` template for each conversation link:

```vue
<Link
    v-for="conversation in group.conversations"
    :key="conversation.id"
    :href="conversationsShow.url(conversation.id)"
    class="group relative flex flex-col gap-0.5 rounded-md px-2.5 py-2 text-sm transition-colors hover:bg-sidebar-accent"
    :class="{
        'bg-primary/10 text-primary': activeConversationId === conversation.id,
        'text-sidebar-foreground': activeConversationId !== conversation.id,
    }"
>
    <div class="flex items-center justify-between gap-2">
        <span class="min-w-0 flex-1 truncate text-sm font-medium">
            {{ conversation.title || 'New conversation' }}
        </span>
        <span class="shrink-0 text-xs text-muted-foreground">
            {{ formatTime(conversation.updated_at) }}
        </span>
    </div>
    <div class="flex items-center gap-1.5">
        <Badge variant="secondary" class="h-4 px-1.5 text-[10px] font-normal opacity-70">
            {{ conversation.agent?.name ?? 'Assistant' }}
        </Badge>
    </div>
</Link>
```

Import Badge at the top:
```typescript
import { Badge } from '@/components/ui/badge';
```

Remove the `getAgentIcon` function — no longer needed.

**Step 2: Commit**

Commit: `refactor: redesign chat sidebar with agent badge`

---

## Task 5: Frontend — Add Right-Click Context Menu with Delete

**Files:**
- Modify: `resources/js/components/chat/ChatSidebar.vue`

**Step 1: Add context menu and delete confirmation**

Use the existing DropdownMenu component as a right-click context menu. Use the Dialog component for confirmation.

Add imports:
```typescript
import { router } from '@inertiajs/vue3';
import { Trash2, MoreHorizontal } from 'lucide-vue-next';
import { ref } from 'vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { destroy as conversationsDestroy } from '@/routes/conversations';
```

Add state:
```typescript
const conversationToDelete = ref<Conversation | null>(null);
const showDeleteDialog = ref(false);

function confirmDelete(conversation: Conversation) {
    conversationToDelete.value = conversation;
    showDeleteDialog.value = true;
}

function deleteConversation() {
    if (!conversationToDelete.value) return;

    router.delete(conversationsDestroy.url(conversationToDelete.value.id), {
        onFinish: () => {
            showDeleteDialog.value = false;
            conversationToDelete.value = null;
        },
    });
}
```

Update the template — add a three-dot menu button that appears on hover, positioned at the right side of the conversation item. Place it inside each `<Link>` alongside the time:

```vue
<div class="flex items-center gap-1">
    <span class="shrink-0 text-xs text-muted-foreground group-hover:hidden">
        {{ formatTime(conversation.updated_at) }}
    </span>
    <DropdownMenu>
        <DropdownMenuTrigger as-child>
            <button
                class="hidden size-6 items-center justify-center rounded text-muted-foreground hover:bg-sidebar-accent hover:text-foreground group-hover:flex"
                @click.prevent
            >
                <MoreHorizontal class="size-3.5" />
            </button>
        </DropdownMenuTrigger>
        <DropdownMenuContent align="end" class="w-40">
            <DropdownMenuItem
                class="text-destructive focus:text-destructive"
                @click.prevent="confirmDelete(conversation)"
            >
                <Trash2 class="mr-2 size-3.5" />
                Delete
            </DropdownMenuItem>
        </DropdownMenuContent>
    </DropdownMenu>
</div>
```

Add the delete confirmation dialog at the bottom of the template (outside the conversation list loop):

```vue
<Dialog v-model:open="showDeleteDialog">
    <DialogContent>
        <DialogHeader>
            <DialogTitle>Delete conversation?</DialogTitle>
            <DialogDescription>
                This will permanently delete "{{ conversationToDelete?.title || 'this conversation' }}" and all its messages.
            </DialogDescription>
        </DialogHeader>
        <DialogFooter>
            <Button variant="outline" @click="showDeleteDialog = false">Cancel</Button>
            <Button variant="destructive" @click="deleteConversation">Delete</Button>
        </DialogFooter>
    </DialogContent>
</Dialog>
```

**Step 2: Run Wayfinder generation to ensure destroy route is available**

```bash
php artisan wayfinder:generate
```

**Step 3: Commit**

Commit: `feat: add conversation delete with context menu and confirmation`

---

## Task 6: Frontend — Update Show Page Header and Title Reactivity

**Files:**
- Modify: `resources/js/pages/Conversations/Show.vue`

**Step 1: Wire up title reactivity**

The `useChat` composable now returns a `title` ref. Use it to update the header when the title changes:

```typescript
const { messages, isStreaming, currentToolCall, error, title, sendMessage } = useChat(
    props.conversation.id,
    props.conversation.messages,
);
```

Update the header to use the reactive title:
```vue
<h1 class="text-sm font-medium text-foreground">
    {{ title ?? conversation.title }}
</h1>
```

**Step 2: Commit**

Commit: `feat: reactive conversation title in chat header`

---

## Task 7: Final Verification

**Step 1: Run all tests**

```bash
php artisan test --compact
```

**Step 2: Run Pint**

```bash
vendor/bin/pint --dirty --format agent
```

**Step 3: Build frontend**

```bash
npm run build
```

**Step 4: Manual verification checklist**
- [ ] New conversations show "New conversation" in sidebar until first message
- [ ] After sending first message, title updates to truncated message text
- [ ] After AI responds, title updates to a smart summary
- [ ] Hovering a sidebar item shows three-dot menu, hides timestamp
- [ ] Clicking three-dot menu shows "Delete" option
- [ ] Clicking Delete shows confirmation dialog
- [ ] Confirming delete removes conversation and redirects to index
- [ ] Agent name appears as small badge below conversation title
- [ ] Cross-team deletion is blocked (404)

**Step 5: Final commit if needed**

Commit: `chore: chat area cleanup — final polish`
