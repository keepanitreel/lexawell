# Supportable - Project Overview

## Purpose
Multi-tenant SaaS platform where users chat with documents, databases, and files through pre-built AI agents. Users bring their own LLM API keys.

## Status
Early development — auth scaffolding complete, core domain models built, chat system with tool execution working.

## Tech Stack

### Backend
- **PHP 8.4** with **Laravel 12** (streamlined structure, no Kernel.php)
- **Laravel Fortify** — Authentication with 2FA support
- **Laravel Cashier + Stripe** — Subscription billing
- **Laravel Wayfinder** — Type-safe route generation for frontend
- **SQLite** (dev) / PostgreSQL + pgvector (prod)
- **Pest v4** — Testing framework

### Frontend
- **Vue 3** + **Inertia.js v2** (SPA without API, server-driven routing)
- **Tailwind CSS v4** (CSS-first config with @theme)
- **TypeScript**
- **shadcn-vue style** UI component library (reka-ui, lucide icons)
- **Vite 7** for bundling

### Key Packages
- laravel/ai — LLM abstraction layer
- smalot/pdfparser — PDF text extraction
- phpoffice/phpspreadsheet — Excel/CSV extraction

## Architecture

### Multi-Tenancy
- Team-based: all data scoped by team_id
- BelongsToTeam trait with global scopes
- ResolveCurrentTeam middleware sets current team from session

### Core Domain Models
- Team — Tenant boundary
- User — Belongs to teams via pivot with role (owner/admin/member)
- ApiCredential — Encrypted LLM provider keys per team
- DataSource — Polymorphic (files, databases, S3, Google Drive)
- Document / DocumentChunk — Indexed content + embeddings for RAG
- Agent / Tool — Pre-built chat agents with registered tool capabilities
- Conversation / Message — Chat threads with token tracking
- TaskGroup — Multi-agent workflow templates
- AuditLog / TeamUsage — Security audit trail and usage tracking

### Service Layer (app/Services/)
- Chat: ChatOrchestrator (streaming tool loop), TaskGroupOrchestrator
- LLM Providers: Anthropic, OpenAI (via LlmProviderFactory)
- Tools: ToolRegistry, SqlQueryTool, FileReaderTool, DocumentSearchTool, SummarizerTool
- Connectors: Database, S3, Google Drive (via ConnectorFactory)
- Indexing: TextChunker, EmbeddingService, extractors (PDF, CSV, Excel, plain text)
- Billing: PlanLimitService
- Security: AuditService

### Frontend Structure (resources/js/)
- pages/ — Inertia page components (DataSources, Conversations, settings, auth)
- components/ — Shared UI components + chat/ components
- composables/ — Vue composables (e.g., useChat.ts)
- layouts/ — Page layouts
- actions/ and routes/ — Wayfinder-generated route functions
- lib/ and types/ — Utilities and TypeScript definitions

### URL
- Served by Laravel Herd at https://supportable.test