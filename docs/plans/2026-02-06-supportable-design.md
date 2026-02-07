# Supportable — AI Agent Platform Design

## Overview

Supportable is a multi-tenant SaaS platform where users chat with their documents, databases, and files through pre-built AI agents. Users bring their own LLM API keys, connect data sources, and leverage Task Groups to orchestrate multi-agent workflows — all within a full workspace UI.

---

## 1. High-Level Architecture

Four major layers:

### Tenant & Auth Layer
Each tenant (team/organization) has users, subscription plans, and isolated data. Fortify handles authentication. A `Team` model serves as the tenant boundary — all data sources, conversations, and configuration are scoped to a team. Users belong to a team with roles (owner, admin, member).

### Agent & Chat Layer
Pre-built agents (e.g., "Document Analyst," "Database Explorer") are system-defined. Each agent has a system prompt, allowed tools, and supported data source types. A chat orchestrator manages the conversation loop — sending messages to the configured LLM, invoking tools, and streaming responses.

### Data Source Layer
Two categories: **indexed sources** (uploaded files processed into vector embeddings for RAG) and **live sources** (external databases/APIs queried in real-time). A unified `DataSource` abstraction lets agents interact with both through a consistent interface.

### Tool & Plugin Layer
Tools are discrete capabilities agents can invoke. Each tool has a defined schema (inputs/outputs). At launch, all tools are built-in. A registry pattern allows third-party plugins to be added later without changing core code.

---

## 2. Data Models & Relationships

### Tenant & Users

- **Team** — The tenant boundary. Fields: name, slug, subscription plan, billing info.
- **User** — Belongs to one or more teams via `team_user` pivot with a `role` column (owner, admin, member).
- **ApiCredential** — LLM provider API keys per team. Fields: team_id, provider (openai, anthropic, google), encrypted key/token, label.

### Data Sources

- **DataSource** — Polymorphic. Fields: team_id, name, type (file_upload, google_drive, database, s3, etc.), status (pending, indexing, ready, failed), configuration (encrypted JSON).
- **Document** — An indexed piece of content. Fields: data_source_id, title, content_hash, metadata (JSON), chunk_count.
- **DocumentChunk** — The embedding unit. Fields: document_id, content, embedding (vector), token_count, position.

### Agents & Conversations

- **Agent** — System-defined, not tenant-scoped. Fields: slug, name, description, system_prompt, icon, supported_data_source_types (JSON).
- **AgentTool** — Pivot linking agents to their allowed tools.
- **Conversation** — Fields: team_id, user_id, agent_id, task_group_id (nullable), title, status.
- **Message** — Fields: conversation_id, agent_id (nullable, for Task Group attribution), role (user, assistant, system, tool), content, metadata (JSON for tool calls/results), token_count.

### Task Groups

- **TaskGroup** — Fields: team_id (nullable — null means personal), user_id (creator), name, slug, description, orchestrator_prompt, icon, is_shared (boolean).
- **TaskGroupAgent** — Pivot. Fields: task_group_id, agent_id, role_description (context for the orchestrator about how to use this agent).

### Tools & Plugins

- **Tool** — Registry entry. Fields: slug, name, description, input_schema (JSON), output_schema (JSON), handler_class, is_active.

### Billing & Usage

- **team_usage** — Tracks current period counts: messages_sent, storage_bytes, data_sources_count.

---

## 3. Agent & Chat Orchestration

### Conversation Flow

1. User selects an agent (or launches from a Task Group) and sends a message.
2. The orchestrator builds the LLM request: agent system prompt, available tools, conversation history (token-budgeted), and the user's message.
3. The agent receives a catalog of the team's available data sources (name, type, description) and intelligently selects relevant ones based on the user's message — no manual source selection required.
4. The LLM responds with either a direct answer or a tool call.
5. **If tool call**: the orchestrator executes the tool, stores the result as a `tool` role message, then loops back to the LLM. This continues until the agent produces a final response.
6. The assistant response is stored and streamed to the frontend.
7. Mid-conversation, the agent can pull in additional data sources as the topic shifts.

### LLM Provider Abstraction

A `LlmProvider` interface with implementations for OpenAI, Anthropic, and Google. Each handles API formatting, tool call schemas, and streaming. The team's `ApiCredential` determines provider and key. Users set a default provider per team and can override per conversation.

### Token & Cost Tracking

Each message tracks `token_count`. A `ConversationUsage` summary tracks total input/output tokens. This feeds into plan limits and gives users usage visibility.

### Streaming

Responses stream via Server-Sent Events (SSE). Tool invocations are broadcast in real-time so the UI can show "Searching documents..." or "Querying database..."

---

## 4. Task Groups

### Concept

Task Groups are named workflow templates that chain agents together under an orchestrator. Examples: "Compliance Review," "Financial Analysis," "Research Brief."

### Scope

- **Team-level** (shared): Admins create them, all team members can use them.
- **Personal**: Individual users create their own.

### Orchestrator Pattern

A Task Group has a top-level orchestrator prompt that acts as the "manager brain."

1. User launches a conversation from a Task Group.
2. The orchestrator prompt becomes the system prompt.
3. User sends a message.
4. The orchestrator LLM reads the message and the list of available agents (with role descriptions and tools).
5. It delegates to one or more agents — each runs as a sub-call with its own system prompt and tools.
6. Sub-agent results flow back to the orchestrator, which synthesizes a final response.
7. The workspace UI shows which agents are active and what they're doing.

---

## 5. Workspace UI

### Three-Panel Layout

**Left Sidebar**
- Conversation list, grouped by Task Group or standalone.
- "New Conversation" — choose an agent or launch from a Task Group.
- Team switcher.
- Navigation: Dashboard, Data Sources, Task Groups, Settings.

**Center Panel — Chat**
- Message thread with role indicators (user, assistant, specific agent names).
- Real-time tool invocation indicators.
- For Task Groups, a label showing which agent is currently active.
- Input bar with file attachment support.
- Streaming responses.

**Right Side Panel — Context Panel**
- Dynamically shows content based on agent activity.
- **Document view**: Referenced documents with highlighted sections.
- **Query results**: Database results as tables.
- **File previews**: PDFs, images, CSVs inline.
- **Agent activity**: Sub-agent outputs in Task Group conversations.
- Collapsible; overlays on smaller screens.

**Key Interactions**
- Clicking a source citation opens it in the side panel.
- Users can pin items in the side panel.
- Conversation title auto-generates but is editable.

---

## 6. Data Source Management & Indexing

### Connection Flow (Wizard)

1. **Choose type** — File Upload, Google Drive, Dropbox, PostgreSQL, MySQL, S3.
2. **Authenticate/Configure** — Drag-and-drop for uploads; OAuth or credentials for external services.
3. **Select scope** — Pick specific folders, tables, or buckets.
4. **Name & describe** — Label like "Q4 Legal Contracts" so agents understand the source.

### Indexing Pipeline (Uploaded Files & Document Sources)

1. File lands in storage (S3 or local disk).
2. Queued job extracts text (PDF parsing, CSV reading, etc.).
3. Text split into token-aware chunks respecting paragraph/section boundaries.
4. Chunks sent to embedding API (team's provider or system default).
5. Embeddings stored in `DocumentChunk` using pgvector.
6. Status: `indexing` → `ready`.

### Live Sources (Databases, APIs)

No pre-indexing. The agent's tool generates queries at chat time. For databases, the tool receives schema metadata (tables, columns, types) so the LLM writes appropriate queries. **Read-only access enforced** — only SELECT statements.

### Re-syncing

Document sources can be manually re-synced or auto-sync on a schedule (paid plans).

---

## 7. Tool & Plugin Architecture

### Tool Contract

Every tool implements a `Tool` interface:
- `name()` / `slug()` — Identifier.
- `description()` — Human-readable, also passed to the LLM.
- `inputSchema()` — JSON Schema for parameters.
- `outputSchema()` — JSON Schema for return value.
- `execute(array $input, DataSource $source): ToolResult` — Runs the tool.

### Built-in Tools at Launch

- **Document Search** — Semantic search via vector similarity. Returns ranked chunks with source attribution.
- **SQL Query** — Generates and executes read-only SQL. Receives schema metadata, returns results.
- **File Reader** — Retrieves files from connected storage. Returns content or preview.
- **Web Fetcher** — Fetches content from URLs provided in conversation.
- **Summarizer** — Condenses large text bodies. Useful as a sub-step for other agents.

### Plugin Registry (Future-Ready)

Tools registered in a `ToolRegistry` service via a service provider. Future third-party tools need to:
1. Implement the `Tool` interface.
2. Register in the registry.
3. Provide a manifest (name, description, schemas, required permissions).

No core code changes needed. When ready for the marketplace, add a `Plugin` model and browsing UI.

### Permissions

Each tool declares required capabilities (e.g., "database read access"). The orchestrator only offers tools matching the conversation's available data sources.

---

## 8. Subscription Plans & Usage Limits

### Free
- 1 team member
- 50 messages/month
- 5 file uploads (50MB total storage)
- 2 connected data sources
- 3 personal Task Groups
- Built-in tools only

### Pro
- 5 team members
- 1,000 messages/month
- Unlimited file uploads (5GB storage)
- 10 connected data sources
- Unlimited Task Groups (personal + shared)
- Auto-sync for data sources
- Priority support

### Business
- Unlimited team members
- Unlimited messages
- Unlimited storage
- Unlimited data sources
- Marketplace plugins (when available)
- Custom agents (future)
- SSO, audit logs
- Dedicated support

### Enforcement

A `PlanLimit` service checks usage before each action. When a limit is hit, users get a clear message with an upgrade prompt — never a silent failure.

### Billing

Laravel Cashier with Stripe. Teams subscribe, owners manage billing. Usage counters reset monthly.

---

## 9. Security & Multi-Tenancy

### Tenant Isolation
Every query scoped to the current team via global scopes. Middleware resolves the current team. Policies enforce team membership.

### Credential Encryption
API keys and OAuth tokens encrypted at rest via Laravel encryption. Never logged, never returned unmasked. Decrypted only at moment of use.

### Data Source Security
- **Databases**: Read-only enforcement (SELECT/DESCRIBE only). Dedicated read-only DB users when possible.
- **File storage**: Tenant-scoped paths. Signed URLs with short expiry.
- **OAuth tokens**: Encrypted, auto-refreshed, user-revocable.

### LLM Security
- Data sent to user's own LLM provider with their own key — Supportable never sees their data.
- System prompts not exposed to end users.
- Tool outputs sanitized to prevent XSS.

### Rate Limiting
Per-user and per-team rate limits. Max tool invocations per conversation turn capped to prevent runaway loops.

### Audit Log
Key actions logged: data source connections, credential changes, conversations, team member changes. Viewable by admins on Business plan.

---

## 10. Testing Strategy

### Backend — Pest

- **Unit tests**: Tool implementations, LLM provider abstraction, plan limit checks, embedding chunking, query sanitization.
- **Feature tests**: Conversation flow, data source CRUD, Task Group orchestration, plan enforcement, team management, OAuth flows.
- **Architecture tests**: All tenant models have team global scope. All tools implement the Tool interface.

### Frontend — Vitest + Vue Test Utils

- Component tests: Chat interface, side panel, Task Group builder, data source wizard.
- Integration tests: SSE streaming, tool invocation display, workspace layout.

### Key Test Scenarios

- Tenant isolation: User A cannot access User B's data.
- Plan limits: Free tier hits cap, gets upgrade prompt.
- Agent orchestration: Task Group delegates correctly and synthesizes results.
- Tool safety: SQL tool rejects write queries.
- Credential security: API keys never returned unmasked.

### CI Pipeline

- `php artisan test --compact` — Backend.
- `npm run test` — Frontend.
- `vendor/bin/pint --test` — Code style.
- Runs on every push.
