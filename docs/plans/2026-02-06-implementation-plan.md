# Supportable Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Build a multi-tenant SaaS AI agent platform where users chat with their documents, databases, and files through pre-built agents.

**Architecture:** Laravel 12 backend with Inertia.js v2 + Vue 3 frontend. Multi-tenant via Team model with global scopes. LLM integration via provider abstraction (OpenAI, Anthropic, Google). Vector search via pgvector. Real-time streaming via SSE.

**Tech Stack:** PHP 8.4, Laravel 12, Vue 3, Inertia.js v2, Tailwind CSS v4, Pest 4, pgvector, Laravel Cashier (Stripe), Reka UI, Lucide Vue Next.

**Design Reference:** `docs/plans/2026-02-06-design-and-branding.md` — dark-first, indigo primary, cyan secondary, coral accent.

**Existing Codebase Reference:** `docs/plans/2026-02-06-supportable-design.md` — full platform design spec.

---

## Phase Overview

| Phase | Name | Description | Depends On |
|-------|------|-------------|------------|
| 1 | Foundation & Multi-Tenancy | Team model, roles, tenant isolation, team switching | — |
| 2 | Design System & Theme | Apply branding, dark-first theme, update existing layouts | Phase 1 |
| 3 | API Credentials | Encrypted LLM provider key management per team | Phase 1 |
| 4 | Data Sources — Models & Upload | DataSource, Document, DocumentChunk models + file upload | Phase 1 |
| 5 | Data Sources — Indexing Pipeline | Text extraction, chunking, embeddings, pgvector | Phase 4 |
| 6 | Data Sources — External Connections | Database, Google Drive, S3 connectors | Phase 4 |
| 7 | Agents & Tools | Agent model, Tool interface, built-in tools, tool registry | Phase 1 |
| 8 | Chat — Backend Orchestration | Conversation, Message models, LLM provider abstraction, tool loop | Phase 7 |
| 9 | Chat — Frontend Workspace | Three-panel layout, chat UI, context panel, streaming | Phase 8, Phase 2 |
| 10 | Task Groups | TaskGroup model, orchestrator pattern, multi-agent delegation | Phase 8 |
| 11 | Subscriptions & Billing | Plans, limits, Cashier/Stripe, usage tracking | Phase 1 |
| 12 | Security Hardening | Audit logs, rate limiting, architecture tests | All |

---

## Phase 1: Foundation & Multi-Tenancy

### Ralph Prompt

```
You are building multi-tenancy for the Supportable application — a Laravel 12 + Inertia Vue 3 app.

REFERENCE FILES:
- Design: docs/plans/2026-02-06-supportable-design.md
- Branding: docs/plans/2026-02-06-design-and-branding.md

EXISTING STATE:
- Fresh Laravel 12 app with Fortify auth (login, register, 2FA, email verification)
- User model at app/Models/User.php with TwoFactorAuthenticatable
- Existing migrations: users, cache, jobs, two_factor_columns
- Routes: web.php (home, dashboard), settings.php (profile, password, appearance, 2FA)
- Middleware in bootstrap/app.php: EncryptCookies, HandleAppearance, HandleInertiaRequests
- Shared Inertia props: name, auth.user, sidebarOpen

SKILLS TO USE:
- Activate `pest-testing` skill before writing any tests
- Use `search-docs` tool for Laravel 12 documentation before writing migrations, models, or policies
- Use `php artisan make:*` commands with `--no-interaction` for scaffolding
- Run `vendor/bin/pint --dirty --format agent` after PHP changes
- Run `php artisan test --compact --filter=<test>` to run specific tests

TASK: Create the Team multi-tenancy foundation.

STEP 1: Create the Team model, migration, and factory
- Run: php artisan make:model Team -mf --no-interaction
- Team migration columns: id, name (string), slug (string, unique), personal_team (boolean, default false), timestamps
- Team model: fillable [name, slug, personal_team], cast personal_team as boolean
- Add a slugify method or use Str::slug in a creating observer
- TeamFactory: define name as fake()->company(), slug derived from name, personal_team false

STEP 2: Create the team_user pivot migration
- Run: php artisan make:migration create_team_user_table --no-interaction
- Columns: id, team_id (foreignId, constrained, cascadeOnDelete), user_id (foreignId, constrained, cascadeOnDelete), role (string, default 'member'), timestamps
- Add unique index on [team_id, user_id]

STEP 3: Add relationships to User and Team models
- User model: add teams() belongsToMany with pivot('role')->withTimestamps()
- User model: add currentTeam() method that returns the team from session or first team
- Team model: add users() belongsToMany with pivot('role')->withTimestamps()
- Team model: add owner() method that returns users()->wherePivot('role', 'owner')->first()

STEP 4: Create a BelongsToTeam trait
- Create app/Concerns/BelongsToTeam.php
- Trait adds: team() belongsTo relationship, a booted() method that adds a global scope filtering by current team
- The global scope should resolve the current team from the authenticated user's currentTeam()
- Add scopeForTeam($query, Team $team) local scope as well

STEP 5: Create TeamPolicy
- Run: php artisan make:policy TeamPolicy --model=Team --no-interaction
- viewAny: authenticated users
- view: user is member of team
- create: always true (authenticated)
- update: user is owner or admin of team
- delete: user is owner of team
- Add a helper: userHasRole(User $user, Team $team, array $roles): bool

STEP 6: Create middleware to resolve current team
- Create app/Http/Middleware/ResolveCurrentTeam.php
- Reads team from session ('current_team_id'), validates user is member
- Falls back to user's first team
- Stores resolved team in session and shares via Inertia::share('currentTeam', ...)
- Register in bootstrap/app.php in the web middleware group, after auth

STEP 7: Update registration to create a personal team
- Modify app/Actions/Fortify/CreateNewUser.php
- After creating the user, create a personal Team (name: "{user->name}'s Team", personal_team: true)
- Attach user to team with role 'owner'

STEP 8: Update HandleInertiaRequests to share team data
- Modify app/Http/Middleware/HandleInertiaRequests.php
- Add to shared props: currentTeam (id, name, slug), userTeams (list of teams with roles)

STEP 9: Update TypeScript types
- Modify resources/js/types/index.ts
- Add Team type: { id: number, name: string, slug: string, personal_team: boolean }
- Add TeamMembership type: { team: Team, role: 'owner' | 'admin' | 'member' }
- Update Auth type to include currentTeam and teams

STEP 10: Write tests
Tests to create in tests/Feature/TeamTest.php:
- test('user gets personal team on registration')
- test('user can create a team')
- test('team owner can update team')
- test('team member cannot update team')
- test('team owner can delete team')
- test('user cannot access other teams data')
- test('current team is resolved from session')
- test('current team falls back to first team')
- test('team data is shared via inertia')

Run all tests: php artisan test --compact --filter=TeamTest
Run full suite: php artisan test --compact

STEP 11: Run Pint
- Run: vendor/bin/pint --dirty --format agent

STEP 12: Commit
- git add -A
- git commit -m "feat: add Team multi-tenancy foundation"

COMPLETION CRITERIA:
- Team model exists with migration, factory, and policy
- team_user pivot table exists
- User model has teams relationship and currentTeam method
- BelongsToTeam trait provides automatic team scoping
- ResolveCurrentTeam middleware resolves and shares team context
- Registration creates a personal team for new users
- TypeScript types updated with Team types
- All tests in TeamTest pass
- Full test suite passes (php artisan test --compact)
- Pint formatting passes

Output <promise>PHASE_1_COMPLETE</promise> when all criteria are met.
```

---

## Phase 2: Design System & Theme

### Ralph Prompt

```
You are applying the Supportable design system to the existing Laravel 12 + Inertia Vue 3 app.

REFERENCE FILES:
- Branding: docs/plans/2026-02-06-design-and-branding.md (READ THIS FIRST — it has every color, spacing, and component spec)
- Design: docs/plans/2026-02-06-supportable-design.md

EXISTING STATE:
- Tailwind CSS v4 configured in resources/css/app.css with CSS custom properties
- Current theme uses neutral grays (shadcn-style defaults)
- Reka UI for headless components, Lucide Vue Next for icons
- CVA for component variants, cn() utility in resources/js/lib/utils.ts
- Existing components in resources/js/components/ui/ (button, card, sidebar, etc.)
- Dark mode support exists via useAppearance composable and .dark class

SKILLS TO USE:
- Activate `tailwindcss-development` skill before making CSS changes
- Activate `inertia-vue-development` skill when modifying Vue components
- Use `search-docs` for Tailwind CSS v4 documentation

TASK: Transform the existing theme from neutral grays to the Supportable dark-first colorful design system.

STEP 1: Update resources/css/app.css theme variables
Replace the existing :root and .dark CSS custom properties with the Supportable palette from the branding doc:
- Dark mode (:root) — the DEFAULT:
  - --background: hsl(222 47% 7%)  (#0a0f1a)
  - --foreground: hsl(225 33% 97%)  (#f0f4ff)
  - --card/--popover: hsl(220 26% 12%)  (#111827)
  - --primary: hsl(239 84% 67%)  (#6366f1)
  - --primary-foreground: hsl(0 0% 100%)
  - --secondary: hsl(192 91% 43%)  (#06b6d4)
  - --accent: hsl(347 77% 60%)  (#f43f5e)
  - --destructive: hsl(0 84% 60%)  (#ef4444)
  - --muted: hsl(217 22% 17%)  (#1e293b)
  - --muted-foreground: hsl(222 13% 61%)  (#8892b0)
  - --border: hsla(222 20% 61% / 0.15)
  - --input: hsla(222 20% 61% / 0.25)
  - --ring: hsl(239 84% 67%)
  - --success: hsl(160 84% 39%)  (#10b981)
  - --warning: hsl(38 92% 50%)  (#f59e0b)
  - --info: hsl(217 91% 60%)  (#3b82f6)
  - Sidebar colors: bg same as card, primary same as --primary
  - Chart colors: indigo, cyan, emerald, amber, rose
  - --radius: 0.5rem
- Light mode (.light class):
  - --background: hsl(0 0% 100%)
  - --foreground: hsl(222 47% 7%)
  - --card/--popover: hsl(210 20% 98%)
  - Keep primary/secondary/accent/semantic colors the same
  - Adjust borders to rgba(0,0,0,0.08) and rgba(0,0,0,0.12)

STEP 2: Update the appearance composable
- Modify resources/js/composables/useAppearance.ts
- Default appearance should be 'dark' instead of 'system'
- Ensure .dark is the default body class applied
- Light mode applies .light class instead

STEP 3: Update the Inertia progress bar color
- In resources/js/app.ts, change progress color from '#4B5563' to '#6366f1' (primary indigo)

STEP 4: Add custom CSS utilities for the design system
- Add to app.css after theme variables:
  - .text-success { color: var(--success) }
  - .text-warning { color: var(--warning) }
  - .text-info { color: var(--info) }
  - .bg-success { background-color: var(--success) }
  - .bg-warning { background-color: var(--warning) }
  - .bg-info { background-color: var(--info) }
  - Glow utility: .shadow-primary-glow { box-shadow: 0 0 20px hsla(239 84% 67% / 0.25) }
  - Streaming pulse animation for agent activity indicator

STEP 5: Update existing layout components for the new theme
- AppSidebar.vue: Ensure sidebar uses --sidebar-background and --sidebar-border colors
- AppSidebarLayout.vue: Verify background uses --background
- AppHeader.vue: Update to use new color tokens
- No structural changes — only verify theme tokens cascade properly

STEP 6: Verify by building
- Run: npm run build
- Check for any CSS compilation errors
- The app should render with the new dark-first theme

STEP 7: Run Pint and commit
- Run: vendor/bin/pint --dirty --format agent
- git add -A
- git commit -m "feat: apply Supportable dark-first design system"

COMPLETION CRITERIA:
- app.css has the complete Supportable color palette as CSS custom properties
- Dark mode is the default experience
- Light mode is supported via .light class
- Progress bar uses indigo primary color
- Custom utilities for success/warning/info colors exist
- npm run build succeeds without errors
- Existing pages render correctly with new theme
- Full test suite passes (php artisan test --compact)

Output <promise>PHASE_2_COMPLETE</promise> when all criteria are met.
```

---

## Phase 3: API Credentials

### Ralph Prompt

```
You are building the API credentials management system for Supportable — encrypted LLM provider API key storage per team.

REFERENCE FILES:
- Design: docs/plans/2026-02-06-supportable-design.md (Section 2: Data Models)
- Branding: docs/plans/2026-02-06-design-and-branding.md

EXISTING STATE:
- Team model exists with multi-tenancy (Phase 1 complete)
- BelongsToTeam trait provides automatic team scoping
- Design system applied (Phase 2 complete)
- Existing settings pages: profile, password, appearance, two-factor
- Settings routes in routes/settings.php
- AppSidebarLayout used for authenticated pages

SKILLS TO USE:
- Activate `pest-testing` skill before writing tests
- Activate `inertia-vue-development` skill when creating Vue pages
- Activate `tailwindcss-development` skill when styling
- Activate `wayfinder-development` skill when referencing routes in Vue
- Use `search-docs` for Laravel encryption documentation
- Use `php artisan make:*` commands with --no-interaction

TASK: Build the API credential CRUD for LLM providers.

STEP 1: Create ApiCredential model, migration, factory
- Run: php artisan make:model ApiCredential -mf --no-interaction
- Migration columns: id, team_id (foreignId, constrained, cascadeOnDelete), provider (string — 'openai', 'anthropic', 'google'), label (string), api_key (text — stored encrypted), is_default (boolean, default false), timestamps
- Add unique index on [team_id, provider, label]
- Model: use BelongsToTeam trait, fillable [team_id, provider, label, api_key, is_default]
- Cast api_key as 'encrypted', is_default as 'boolean'
- Model: add team() belongsTo, add scopeProvider($query, string $provider), add scopeDefault($query)
- Factory: team_id from Team::factory(), provider randomElement(['openai', 'anthropic', 'google']), label 'Test Key', api_key fake()->sha256(), is_default false

STEP 2: Create ApiCredentialPolicy
- Run: php artisan make:policy ApiCredentialPolicy --model=ApiCredential --no-interaction
- viewAny: user is member of the credential's team
- view: user is member of the credential's team
- create: user is owner or admin of team
- update: user is owner or admin of team
- delete: user is owner or admin of team

STEP 3: Create ApiCredentialController
- Run: php artisan make:controller Settings/ApiCredentialController --no-interaction
- index(): List credentials for current team (mask api_key — show only last 4 chars)
- store(StoreApiCredentialRequest): Create new credential, if is_default unset other defaults for same provider
- update(UpdateApiCredentialRequest, ApiCredential): Update label, is_default (never return full key)
- destroy(ApiCredential): Delete credential

STEP 4: Create Form Requests
- Run: php artisan make:request Settings/StoreApiCredentialRequest --no-interaction
  - Rules: provider (required, in:openai,anthropic,google), label (required, string, max:255), api_key (required, string), is_default (boolean)
- Run: php artisan make:request Settings/UpdateApiCredentialRequest --no-interaction
  - Rules: label (sometimes, required, string, max:255), is_default (sometimes, boolean)
  - Note: api_key is NOT updatable — user must delete and re-create

STEP 5: Add routes
- In routes/settings.php, inside the verified middleware group:
  - Route::resource('settings/api-credentials', ApiCredentialController::class)->only(['index', 'store', 'update', 'destroy'])->names('settings.api-credentials')

STEP 6: Create Vue page — resources/js/pages/settings/ApiCredentials.vue
- Use AppLayout with breadcrumbs: [{ title: 'API Credentials', href: '/settings/api-credentials' }]
- Props: credentials (array of {id, provider, label, masked_key, is_default, created_at})
- Display credentials grouped by provider (OpenAI, Anthropic, Google) in cards
- Each card shows: provider logo/icon, label, masked key (••••xxxx), default badge, created date
- "Add API Key" button opens a form (inline or modal) with provider select, label input, api_key input (password type)
- Delete button with confirmation
- Toggle default per provider
- Follow branding: dark cards, indigo primary buttons, status badges
- Add "API Credentials" to the settings navigation in NavMain or settings nav

STEP 7: Update sidebar/settings navigation
- Add 'API Credentials' nav item pointing to /settings/api-credentials
- Use Key or Shield icon from Lucide

STEP 8: Write tests — tests/Feature/Settings/ApiCredentialTest.php
- test('user can view api credentials page')
- test('user can store an api credential')
- test('api key is stored encrypted')
- test('api key is masked in response')
- test('user can set default credential per provider')
- test('setting default unsets previous default for same provider')
- test('user can delete a credential')
- test('member cannot create credentials') — only owner/admin
- test('user cannot access other teams credentials')
- test('validation rejects invalid provider')

Run: php artisan test --compact --filter=ApiCredentialTest

STEP 9: Run Pint and commit
- Run: vendor/bin/pint --dirty --format agent
- Run full test suite: php artisan test --compact
- git add -A
- git commit -m "feat: add API credential management"

COMPLETION CRITERIA:
- ApiCredential model with encrypted api_key cast
- CRUD controller with proper authorization
- Form requests for validation
- Routes registered in settings.php
- Vue page displaying credentials with masked keys
- Add/delete/default-toggle functionality working
- Settings nav includes API Credentials link
- All ApiCredentialTest tests pass
- Full test suite passes
- Pint formatting passes

Output <promise>PHASE_3_COMPLETE</promise> when all criteria are met.
```

---

## Phase 4: Data Sources — Models & Upload

### Ralph Prompt

```
You are building the data source models and file upload system for Supportable.

REFERENCE FILES:
- Design: docs/plans/2026-02-06-supportable-design.md (Section 2: Data Models, Section 6: Data Source Management)
- Branding: docs/plans/2026-02-06-design-and-branding.md

EXISTING STATE:
- Team multi-tenancy with BelongsToTeam trait (Phase 1)
- Design system applied (Phase 2)
- ApiCredential model for LLM keys (Phase 3)

SKILLS TO USE:
- Activate `pest-testing` before writing tests
- Activate `inertia-vue-development` when creating Vue pages
- Activate `tailwindcss-development` when styling
- Activate `wayfinder-development` when referencing routes in Vue
- Use `search-docs` for Laravel file storage and queue documentation

TASK: Create DataSource, Document, and DocumentChunk models plus file upload functionality.

STEP 1: Create DataSource model, migration, factory
- Run: php artisan make:model DataSource -mf --no-interaction
- Migration columns: id, team_id (foreignId, constrained, cascadeOnDelete), name (string), description (text, nullable), type (string — 'file_upload', 'google_drive', 'database', 's3'), status (string, default 'pending' — 'pending', 'indexing', 'ready', 'failed'), configuration (text, nullable — encrypted JSON for connection details), error_message (text, nullable), timestamps
- Add index on [team_id, type]
- Model: use BelongsToTeam, fillable, cast configuration as 'encrypted:array', status as string
- Relationships: team(), documents()
- Scopes: scopeReady, scopeByType
- Factory: team from Team::factory(), name fake()->words(3, true), type 'file_upload', status 'ready'

STEP 2: Create Document model, migration, factory
- Run: php artisan make:model Document -mf --no-interaction
- Migration columns: id, data_source_id (foreignId, constrained, cascadeOnDelete), title (string), file_path (string, nullable — for uploaded files), mime_type (string, nullable), file_size (integer, nullable), content_hash (string, nullable), metadata (json, nullable), chunk_count (integer, default 0), timestamps
- Model: fillable, cast metadata as 'array'
- Relationships: dataSource(), chunks()
- Factory with realistic defaults

STEP 3: Create DocumentChunk model, migration, factory
- Run: php artisan make:model DocumentChunk -mf --no-interaction
- Migration columns: id, document_id (foreignId, constrained, cascadeOnDelete), content (text), embedding (vector(1536), nullable — requires pgvector extension), token_count (integer, default 0), position (integer), metadata (json, nullable), timestamps
- Note: For the embedding column, use a raw DB statement if pgvector isn't available, or make it nullable text initially. We will configure pgvector properly in Phase 5.
- Model: fillable, cast metadata as 'array'
- Relationships: document()
- Scope: scopeForDocument

STEP 4: Create DataSourcePolicy
- Run: php artisan make:policy DataSourcePolicy --model=DataSource --no-interaction
- viewAny/view: user is member of data source's team
- create: user is member of team (any role can add data sources)
- update/delete: user is owner or admin

STEP 5: Create DataSourceController
- Run: php artisan make:controller DataSourceController --no-interaction
- index(): List data sources for current team with document counts
- show(DataSource): Show data source with its documents
- store(StoreDataSourceRequest): Create data source, handle file upload if type is file_upload
- destroy(DataSource): Delete data source and all related files/documents

STEP 6: Create StoreDataSourceRequest
- Run: php artisan make:request StoreDataSourceRequest --no-interaction
- Rules: name (required, string, max:255), description (nullable, string, max:1000), type (required, in:file_upload,google_drive,database,s3), files (required_if:type,file_upload, array), files.* (file, max:51200 — 50MB, mimes:pdf,csv,txt,md,doc,docx,json,xlsx)

STEP 7: File upload handling
- When type is 'file_upload', store files in team-scoped directory: data-sources/{team_id}/{data_source_id}/
- Create a Document record per uploaded file
- Set DataSource status to 'pending' (indexing happens in Phase 5)
- Use Laravel's Storage facade with the 'local' or 's3' disk

STEP 8: Add routes
- In routes/web.php inside authenticated+verified middleware:
  - Route::resource('data-sources', DataSourceController::class)->only(['index', 'show', 'store', 'destroy'])

STEP 9: Create Vue pages
- resources/js/pages/DataSources/Index.vue — Grid of data source cards showing name, type icon, status badge, document count, created date. "Add Data Source" button.
- resources/js/pages/DataSources/Show.vue — Data source detail with document list, status, metadata. File upload dropzone if type is file_upload.
- resources/js/pages/DataSources/Create.vue — Wizard: Step 1 choose type, Step 2 configure (file upload shows dropzone, other types show connection fields), Step 3 name and describe.
- Follow branding: dark cards, status badges (ready=success, indexing=warning, failed=error), indigo primary

STEP 10: Update sidebar navigation
- Add 'Data Sources' nav item with Database icon from Lucide, pointing to /data-sources

STEP 11: Write tests — tests/Feature/DataSourceTest.php
- test('user can view data sources index')
- test('user can create a file upload data source')
- test('files are stored in team-scoped directory')
- test('document records are created per uploaded file')
- test('user can view a data source')
- test('user can delete a data source')
- test('user cannot access other teams data sources') — tenant isolation
- test('validation rejects oversized files')
- test('validation rejects invalid file types')

Run: php artisan test --compact --filter=DataSourceTest

STEP 12: Run Pint and commit
- Run: vendor/bin/pint --dirty --format agent
- Run full test suite: php artisan test --compact
- git add -A
- git commit -m "feat: add data source models and file upload"

COMPLETION CRITERIA:
- DataSource, Document, DocumentChunk models with migrations and factories
- DataSource uses BelongsToTeam for tenant isolation
- File upload stores files in team-scoped directories
- Document records created per uploaded file
- CRUD routes and controller for data sources
- Vue pages for index, show, and create wizard
- Sidebar nav includes Data Sources link
- All DataSourceTest tests pass
- Full test suite passes
- Pint formatting passes

Output <promise>PHASE_4_COMPLETE</promise> when all criteria are met.
```

---

## Phase 5: Data Sources — Indexing Pipeline

### Ralph Prompt

```
You are building the document indexing pipeline for Supportable — text extraction, chunking, and embedding generation.

REFERENCE FILES:
- Design: docs/plans/2026-02-06-supportable-design.md (Section 6: Indexing Pipeline)

EXISTING STATE:
- DataSource, Document, DocumentChunk models exist (Phase 4)
- File upload stores files and creates Document records with status 'pending'
- ApiCredential model stores encrypted LLM provider keys (Phase 3)

SKILLS TO USE:
- Activate `pest-testing` before writing tests
- Use `search-docs` for Laravel queue and job documentation

TASK: Build the indexing pipeline: text extraction → chunking → embedding → storage.

STEP 1: Install dependencies
- Run: composer require smalot/pdfparser --no-interaction (for PDF text extraction)
- Run: composer require phpoffice/phpspreadsheet --no-interaction (for Excel/CSV)

STEP 2: Create text extractor classes
- Create app/Services/Extractors/TextExtractor.php — interface with extract(string $filePath): string
- Create app/Services/Extractors/PdfExtractor.php — uses smalot/pdfparser
- Create app/Services/Extractors/PlainTextExtractor.php — for .txt, .md, .json
- Create app/Services/Extractors/CsvExtractor.php — converts CSV to readable text
- Create app/Services/Extractors/ExcelExtractor.php — uses phpspreadsheet
- Create app/Services/Extractors/ExtractorFactory.php — resolves extractor by mime type

STEP 3: Create text chunking service
- Create app/Services/Indexing/TextChunker.php
- chunk(string $text, int $maxTokens = 500, int $overlap = 50): array
- Token-aware splitting: split on paragraph breaks first, then sentences, then at maxTokens
- Each chunk returns: ['content' => string, 'position' => int, 'token_count' => int]
- Approximate token count: str_word_count($text) * 1.3

STEP 4: Create embedding service
- Create app/Services/Indexing/EmbeddingService.php
- embed(string $text, ApiCredential $credential): array (returns float array)
- embedBatch(array $texts, ApiCredential $credential): array (returns array of float arrays)
- Supports OpenAI (text-embedding-3-small, 1536 dimensions) and will support others later
- Uses Laravel HTTP client to call the provider's embedding API
- The team's default ApiCredential for the appropriate provider is used

STEP 5: Create the indexing job
- Run: php artisan make:job IndexDocumentJob --no-interaction
- Implements ShouldQueue
- Constructor: Document $document
- handle(): 
  1. Set DataSource status to 'indexing'
  2. Extract text using ExtractorFactory
  3. Chunk text using TextChunker
  4. Get team's default embedding credential (prefer OpenAI for embeddings)
  5. Generate embeddings via EmbeddingService
  6. Store DocumentChunks with content, embedding, token_count, position
  7. Update Document chunk_count
  8. Set DataSource status to 'ready'
  9. On failure: set DataSource status to 'failed', store error_message

STEP 6: Dispatch indexing job on file upload
- Modify DataSourceController@store: after creating Document records, dispatch IndexDocumentJob for each document

STEP 7: Create a reindex action
- Add reindex(DataSource $dataSource) method to DataSourceController
- Deletes existing chunks, re-dispatches IndexDocumentJob for each document
- Add route: POST /data-sources/{data_source}/reindex

STEP 8: Write tests
- tests/Unit/Services/TextChunkerTest.php:
  - test('chunks text by paragraphs')
  - test('respects max token limit')
  - test('adds overlap between chunks')
  - test('handles empty text')

- tests/Unit/Services/ExtractorFactoryTest.php:
  - test('resolves pdf extractor for pdf mime type')
  - test('resolves plain text extractor for text files')
  - test('resolves csv extractor for csv files')

- tests/Feature/IndexDocumentJobTest.php:
  - test('job extracts text and creates chunks')
  - test('job updates data source status to ready')
  - test('job sets status to failed on error')
  - test('job updates document chunk count')
  Note: Mock the EmbeddingService for these tests to avoid API calls

Run: php artisan test --compact --filter="TextChunker|ExtractorFactory|IndexDocument"

STEP 9: Run Pint and commit
- Run: vendor/bin/pint --dirty --format agent
- Run full test suite: php artisan test --compact
- git add -A
- git commit -m "feat: add document indexing pipeline"

COMPLETION CRITERIA:
- Text extractors for PDF, plain text, CSV, Excel
- TextChunker splits text into token-aware chunks with overlap
- EmbeddingService calls OpenAI embedding API
- IndexDocumentJob processes documents through the full pipeline
- Job dispatched automatically on file upload
- Reindex endpoint available
- DataSource status updates through lifecycle (pending → indexing → ready/failed)
- All tests pass with mocked embedding service
- Full test suite passes
- Pint formatting passes

Output <promise>PHASE_5_COMPLETE</promise> when all criteria are met.
```

---

## Phase 6: Data Sources — External Connections

### Ralph Prompt

```
You are building external data source connections for Supportable — databases, Google Drive, and S3.

REFERENCE FILES:
- Design: docs/plans/2026-02-06-supportable-design.md (Section 6: Data Source Management)

EXISTING STATE:
- DataSource model with types: file_upload, google_drive, database, s3 (Phase 4)
- Indexing pipeline for file uploads (Phase 5)
- ApiCredential for encrypted credential storage (Phase 3)

SKILLS TO USE:
- Activate `pest-testing` before writing tests
- Activate `inertia-vue-development` when modifying Vue pages
- Use `search-docs` for Laravel documentation

TASK: Build connectors for database, Google Drive, and S3 data sources.

STEP 1: Create connector interface and base
- Create app/Services/Connectors/DataSourceConnector.php — interface
  - testConnection(DataSource $dataSource): bool
  - getMetadata(DataSource $dataSource): array (schema info, file list, etc.)
  - fetchContent(DataSource $dataSource, string $identifier): string (get specific content)
- Create app/Services/Connectors/ConnectorFactory.php — resolves connector by DataSource type

STEP 2: Database connector
- Create app/Services/Connectors/DatabaseConnector.php
- testConnection(): Create a temporary PDO connection using DataSource configuration (host, port, database, username, encrypted password, driver: mysql/pgsql)
- getMetadata(): Return table names, column names/types (INFORMATION_SCHEMA queries)
- fetchContent(): Not used directly — SQL tool handles queries at chat time
- IMPORTANT: All connections are READ-ONLY. Use SET SESSION TRANSACTION READ ONLY or connect with a read-only user.
- DataSource configuration schema for database: { driver, host, port, database, username, password }

STEP 3: S3 connector
- Create app/Services/Connectors/S3Connector.php
- testConnection(): List objects with max 1 result to verify access
- getMetadata(): List objects in the configured bucket/prefix, return file names and sizes
- fetchContent(identifier): Download file content from S3
- DataSource configuration schema for S3: { bucket, region, access_key, secret_key, prefix }
- Use Laravel's Storage facade with a dynamic S3 disk

STEP 4: Google Drive connector (OAuth stub)
- Create app/Services/Connectors/GoogleDriveConnector.php
- For now, implement as a stub that stores OAuth tokens in DataSource configuration
- testConnection(): Verify token is present and not expired
- getMetadata(): Return placeholder — full implementation requires Google API client
- fetchContent(): Return placeholder
- DataSource configuration schema: { access_token, refresh_token, token_expires_at }
- Add a note/TODO for full Google OAuth flow implementation

STEP 5: Update DataSourceController@store for external types
- For type 'database': validate connection config, call testConnection(), set status to 'ready' if successful
- For type 's3': validate config, test connection, then dispatch indexing jobs for discovered files
- For type 'google_drive': store OAuth tokens (stub for now)

STEP 6: Create TestConnectionController
- POST /data-sources/test-connection
- Accepts type and configuration, returns { success: bool, message: string }
- Used by the frontend wizard to test before saving

STEP 7: Update Vue Create wizard
- Update resources/js/pages/DataSources/Create.vue
- Step 2 shows different forms based on type:
  - file_upload: file dropzone (existing)
  - database: host, port, database name, username, password fields, driver select (MySQL/PostgreSQL), "Test Connection" button
  - s3: bucket, region, access key, secret key, prefix fields, "Test Connection" button
  - google_drive: "Connect Google Drive" button (placeholder)

STEP 8: Write tests
- tests/Unit/Services/DatabaseConnectorTest.php:
  - test('test connection succeeds with valid config') — use SQLite in-memory
  - test('test connection fails with invalid config')
  - test('get metadata returns table info')

- tests/Feature/DataSource/ExternalConnectionTest.php:
  - test('user can create a database data source')
  - test('test connection endpoint returns success for valid database')
  - test('test connection endpoint returns failure for invalid config')
  - test('database configuration is stored encrypted')
  - test('user can create an s3 data source')

Run: php artisan test --compact --filter="DatabaseConnector|ExternalConnection"

STEP 9: Run Pint and commit
- Run: vendor/bin/pint --dirty --format agent
- Run full test suite: php artisan test --compact
- git add -A
- git commit -m "feat: add external data source connectors"

COMPLETION CRITERIA:
- Connector interface with Database, S3, and GoogleDrive implementations
- Database connector enforces read-only connections
- S3 connector can list and fetch files
- Test connection endpoint validates configurations
- Vue wizard updated with type-specific forms
- Connection credentials stored encrypted
- All tests pass
- Full test suite passes
- Pint formatting passes

Output <promise>PHASE_6_COMPLETE</promise> when all criteria are met.
```

---

## Phase 7: Agents & Tools

### Ralph Prompt

```
You are building the Agent and Tool system for Supportable — pre-built AI agents and a tool registry with built-in tools.

REFERENCE FILES:
- Design: docs/plans/2026-02-06-supportable-design.md (Section 7: Tool & Plugin Architecture, Section 2: Agents)

EXISTING STATE:
- Team multi-tenancy (Phase 1)
- DataSource models with indexing (Phases 4-5)
- External connectors (Phase 6)
- ApiCredential for LLM keys (Phase 3)

SKILLS TO USE:
- Activate `pest-testing` before writing tests
- Use `search-docs` for Laravel documentation
- Use `php artisan make:*` commands with --no-interaction

TASK: Create the Agent model, Tool interface, built-in tools, and tool registry.

STEP 1: Create Agent model, migration, seeder
- Run: php artisan make:model Agent -mf --no-interaction
- Migration columns: id, slug (string, unique), name (string), description (text), system_prompt (text), icon (string — Lucide icon name), supported_data_source_types (json — array of types like ['file_upload', 'database']), is_active (boolean, default true), timestamps
- Model: NOT tenant-scoped (system-defined). fillable, cast supported_data_source_types as 'array', is_active as 'boolean'
- Relationships: tools() belongsToMany(Tool::class, 'agent_tool'), conversations()

STEP 2: Create Tool model and migration
- Run: php artisan make:model Tool -m --no-interaction
- Migration columns: id, slug (string, unique), name (string), description (text), input_schema (json), output_schema (json), handler_class (string — fully qualified class name), is_active (boolean, default true), timestamps
- Model: fillable, cast input_schema/output_schema as 'array', is_active as 'boolean'
- Relationships: agents() belongsToMany(Agent::class, 'agent_tool')

STEP 3: Create agent_tool pivot migration
- Run: php artisan make:migration create_agent_tool_table --no-interaction
- Columns: id, agent_id (foreignId, constrained, cascadeOnDelete), tool_id (foreignId, constrained, cascadeOnDelete), timestamps
- Unique index on [agent_id, tool_id]

STEP 4: Create Tool interface and base class
- Create app/Contracts/ToolInterface.php:
  - name(): string
  - slug(): string
  - description(): string
  - inputSchema(): array (JSON Schema)
  - outputSchema(): array (JSON Schema)
  - execute(array $input, ?DataSource $dataSource = null): ToolResult

- Create app/Services/Tools/ToolResult.php — value object:
  - public string $content (the text result)
  - public array $data (structured data — tables, file info, etc.)
  - public string $type ('text', 'table', 'file', 'error')
  - public bool $success
  - static success(string $content, array $data = [], string $type = 'text'): self
  - static error(string $message): self

STEP 5: Create built-in tools
- Create app/Services/Tools/DocumentSearchTool.php:
  - Searches DocumentChunks by content similarity (keyword search for now, vector search in Phase 5 integration)
  - Input: { query: string, limit: int }
  - Output: ranked list of chunks with document title, content snippet, relevance
  - Uses LIKE search on DocumentChunk content as initial implementation

- Create app/Services/Tools/SqlQueryTool.php:
  - Generates and executes read-only SQL against a connected database DataSource
  - Input: { query: string, data_source_id: int }
  - Output: query results as table data
  - CRITICAL: Validate query is SELECT only. Reject INSERT, UPDATE, DELETE, DROP, ALTER, CREATE, TRUNCATE
  - Use the DatabaseConnector to execute
  - Limit results to 100 rows

- Create app/Services/Tools/FileReaderTool.php:
  - Retrieves and reads file content from a DataSource
  - Input: { document_id: int }
  - Output: file content as text
  - Uses the text extractors from Phase 5

- Create app/Services/Tools/SummarizerTool.php:
  - Takes text and produces a summary using the team's LLM
  - Input: { text: string, max_length: int }
  - Output: summarized text
  - This tool calls the LLM itself — it needs ApiCredential access

STEP 6: Create ToolRegistry service
- Create app/Services/Tools/ToolRegistry.php
- register(ToolInterface $tool): void
- get(string $slug): ToolInterface
- all(): Collection
- forAgent(Agent $agent): Collection — returns tools linked to the agent
- Registered via AppServiceProvider or a dedicated ToolServiceProvider

STEP 7: Create ToolServiceProvider
- Run: php artisan make:provider ToolServiceProvider --no-interaction
- Register in bootstrap/providers.php
- In register(): bind ToolRegistry as singleton
- In boot(): register all built-in tools, seed Agent and Tool records if they don't exist

STEP 8: Create database seeder for agents and tools
- Create database/seeders/AgentToolSeeder.php
- Seed agents:
  - Document Analyst: slug 'document-analyst', works with file_upload/google_drive/s3, tools: document_search, file_reader, summarizer
  - Database Explorer: slug 'database-explorer', works with database, tools: sql_query, summarizer
  - Research Assistant: slug 'research-assistant', works with all types, tools: document_search, sql_query, file_reader, summarizer
- Seed tools with their schemas and handler classes
- Link agents to tools via agent_tool pivot
- Call from DatabaseSeeder

STEP 9: Write tests
- tests/Unit/Services/Tools/DocumentSearchToolTest.php:
  - test('searches document chunks by keyword')
  - test('returns ranked results with snippets')
  - test('respects limit parameter')

- tests/Unit/Services/Tools/SqlQueryToolTest.php:
  - test('executes select query and returns results')
  - test('rejects insert query')
  - test('rejects delete query')
  - test('rejects drop query')
  - test('limits results to 100 rows')

- tests/Unit/Services/Tools/ToolRegistryTest.php:
  - test('registers and retrieves tools')
  - test('returns tools for agent')
  - test('returns all registered tools')

- tests/Feature/AgentTest.php:
  - test('agents are seeded with correct tools')
  - test('agent has correct supported data source types')

Run: php artisan test --compact --filter="DocumentSearchTool|SqlQueryTool|ToolRegistry|AgentTest"

STEP 10: Run Pint and commit
- Run: vendor/bin/pint --dirty --format agent
- Run full test suite: php artisan test --compact
- git add -A
- git commit -m "feat: add agents, tools, and tool registry"

COMPLETION CRITERIA:
- Agent and Tool models with pivot table
- ToolInterface contract with ToolResult value object
- Four built-in tools: DocumentSearch, SqlQuery, FileReader, Summarizer
- SqlQueryTool strictly enforces read-only queries
- ToolRegistry singleton service with agent-specific tool resolution
- ToolServiceProvider registers all tools
- AgentToolSeeder seeds 3 agents with linked tools
- All tests pass
- Full test suite passes
- Pint formatting passes

Output <promise>PHASE_7_COMPLETE</promise> when all criteria are met.
```

---

## Phase 8: Chat — Backend Orchestration

### Ralph Prompt

```
You are building the chat orchestration backend for Supportable — conversations, messages, LLM provider abstraction, and the tool invocation loop.

REFERENCE FILES:
- Design: docs/plans/2026-02-06-supportable-design.md (Section 3: Agent & Chat Orchestration)

EXISTING STATE:
- Team multi-tenancy (Phase 1), ApiCredential (Phase 3)
- DataSource models (Phase 4-6), Agents & Tools (Phase 7)
- ToolRegistry with built-in tools

SKILLS TO USE:
- Activate `pest-testing` before writing tests
- Use `search-docs` for Laravel HTTP client, streaming, and SSE documentation

TASK: Build the conversation system, LLM provider abstraction, and chat orchestration loop.

STEP 1: Create Conversation model, migration, factory
- Run: php artisan make:model Conversation -mf --no-interaction
- Migration columns: id, team_id (foreignId, constrained, cascadeOnDelete), user_id (foreignId, constrained, cascadeOnDelete), agent_id (foreignId, constrained, nullOnDelete), task_group_id (foreignId, nullable, constrained, nullOnDelete), title (string, nullable), status (string, default 'active' — 'active', 'archived'), total_input_tokens (integer, default 0), total_output_tokens (integer, default 0), timestamps
- Model: use BelongsToTeam, fillable, relationships: team(), user(), agent(), taskGroup(), messages()
- Factory: team from Team::factory(), user from User::factory(), agent from Agent::factory()

STEP 2: Create Message model, migration, factory
- Run: php artisan make:model Message -mf --no-interaction
- Migration columns: id, conversation_id (foreignId, constrained, cascadeOnDelete), agent_id (foreignId, nullable, constrained, nullOnDelete), role (string — 'user', 'assistant', 'system', 'tool'), content (text, nullable), metadata (json, nullable — tool calls, tool results, model info), token_count (integer, default 0), timestamps
- Model: fillable, cast metadata as 'array', relationships: conversation(), agent()
- Factory with defaults

STEP 3: Create LLM provider abstraction
- Create app/Contracts/LlmProvider.php — interface:
  - chat(array $messages, array $tools = [], array $options = []): LlmResponse
  - stream(array $messages, array $tools = [], array $options = []): Generator (yields LlmStreamChunk)
  - supportsTools(): bool
  - name(): string

- Create app/Services/LlmProviders/LlmResponse.php — value object:
  - public string $content
  - public ?array $toolCalls (array of {id, name, arguments})
  - public int $inputTokens
  - public int $outputTokens
  - public string $finishReason ('stop', 'tool_calls', 'length')

- Create app/Services/LlmProviders/LlmStreamChunk.php — value object:
  - public ?string $contentDelta
  - public ?array $toolCall (partial tool call data)
  - public bool $isDone
  - public ?int $inputTokens (only on final chunk)
  - public ?int $outputTokens (only on final chunk)

STEP 4: Implement OpenAI provider
- Create app/Services/LlmProviders/OpenAiProvider.php
- Constructor: ApiCredential $credential, string $model = 'gpt-4o'
- chat(): POST to https://api.openai.com/v1/chat/completions
  - Format messages as OpenAI expects (role, content)
  - Format tools as OpenAI function calling schema
  - Parse response into LlmResponse
- stream(): Same endpoint with stream: true, yield LlmStreamChunk for each SSE event
- Use Laravel Http facade

STEP 5: Implement Anthropic provider
- Create app/Services/LlmProviders/AnthropicProvider.php
- Constructor: ApiCredential $credential, string $model = 'claude-sonnet-4-5-20250929'
- chat(): POST to https://api.anthropic.com/v1/messages
  - Format messages for Anthropic API (system as top-level param, user/assistant alternating)
  - Format tools as Anthropic tool use schema
  - Parse response into LlmResponse
- stream(): Same endpoint with stream: true
- Include anthropic-version header

STEP 6: Create LlmProviderFactory
- Create app/Services/LlmProviders/LlmProviderFactory.php
- make(ApiCredential $credential, ?string $model = null): LlmProvider
- Resolves provider based on $credential->provider ('openai' → OpenAiProvider, 'anthropic' → AnthropicProvider)

STEP 7: Create ChatOrchestrator service
- Create app/Services/Chat/ChatOrchestrator.php
- handleMessage(Conversation $conversation, string $userMessage): void
  1. Store user message
  2. Build message history (with token budget — keep last N messages fitting within limit)
  3. Resolve agent's system prompt
  4. Get available tools for the agent (from ToolRegistry)
  5. Get team's available data sources (name, type, description catalog)
  6. Append data source catalog to system prompt so agent can select sources
  7. Get team's default API credential for the configured provider
  8. Create LLM provider via factory
  9. Call LLM with messages + tool schemas
  10. If response has tool_calls:
      a. For each tool call, resolve tool from registry, execute it
      b. Store tool result as Message with role 'tool'
      c. Loop back to step 9 with updated messages (max 10 iterations to prevent runaway)
  11. Store final assistant response as Message
  12. Update conversation token counts

- handleStreamingMessage(Conversation $conversation, string $userMessage): Generator
  - Same logic but uses provider->stream() and yields chunks for SSE

STEP 8: Create ConversationController
- Run: php artisan make:controller ConversationController --no-interaction
- index(): List conversations for current team/user
- store(StoreConversationRequest): Create conversation, select agent
- show(Conversation): Return conversation with messages
- sendMessage(SendMessageRequest, Conversation): Calls ChatOrchestrator, returns streamed response

- Create StoreConversationRequest: agent_id (required, exists:agents,id)
- Create SendMessageRequest: message (required, string, max:10000)

STEP 9: Create SSE streaming endpoint
- Add route: POST /conversations/{conversation}/messages — returns StreamedResponse
- Use ChatOrchestrator::handleStreamingMessage
- Each SSE event: data: {"type": "content"|"tool_call"|"tool_result"|"done", "content": "...", "metadata": {...}}
- Set appropriate headers: Content-Type: text/event-stream, Cache-Control: no-cache

STEP 10: Add routes
- In routes/web.php inside authenticated+verified middleware:
  - Route::resource('conversations', ConversationController::class)->only(['index', 'store', 'show'])
  - Route::post('conversations/{conversation}/messages', [ConversationController::class, 'sendMessage'])->name('conversations.message')

STEP 11: Write tests
- tests/Unit/Services/LlmProviders/OpenAiProviderTest.php:
  - test('formats messages correctly for openai api')
  - test('formats tools as function calling schema')
  - test('parses response into llm response')
  (Mock HTTP calls)

- tests/Unit/Services/Chat/ChatOrchestratorTest.php:
  - test('stores user message')
  - test('calls llm with correct messages and tools')
  - test('executes tool calls and loops back')
  - test('limits tool call iterations to 10')
  - test('stores final assistant response')
  - test('updates conversation token counts')
  (Mock LLM provider and tools)

- tests/Feature/ConversationTest.php:
  - test('user can create a conversation')
  - test('user can view conversation with messages')
  - test('user can list conversations')
  - test('user cannot access other teams conversations')
  - test('conversation requires valid agent')

Run: php artisan test --compact --filter="OpenAiProvider|ChatOrchestrator|ConversationTest"

STEP 12: Run Pint and commit
- Run: vendor/bin/pint --dirty --format agent
- Run full test suite: php artisan test --compact
- git add -A
- git commit -m "feat: add chat orchestration with LLM providers"

COMPLETION CRITERIA:
- Conversation and Message models with migrations
- LlmProvider interface with OpenAI and Anthropic implementations
- LlmProviderFactory resolves provider from ApiCredential
- ChatOrchestrator handles full message→tool→response loop
- Tool call iteration capped at 10
- SSE streaming endpoint for real-time responses
- ConversationController with CRUD + message sending
- All tests pass with mocked LLM calls
- Full test suite passes
- Pint formatting passes

Output <promise>PHASE_8_COMPLETE</promise> when all criteria are met.
```

---

## Phase 9: Chat — Frontend Workspace

### Ralph Prompt

```
You are building the three-panel workspace UI for Supportable — the chat interface, sidebar, and context panel.

REFERENCE FILES:
- Design: docs/plans/2026-02-06-supportable-design.md (Section 5: Workspace UI)
- Branding: docs/plans/2026-02-06-design-and-branding.md (Workspace Layout, Component Styling, Chat Messages)

EXISTING STATE:
- Conversation and Message models with API endpoints (Phase 8)
- SSE streaming endpoint at POST /conversations/{conversation}/messages
- Agents seeded with tools (Phase 7)
- Data sources with documents (Phases 4-6)
- Design system with dark-first theme (Phase 2)
- Existing AppSidebarLayout with sidebar navigation

SKILLS TO USE:
- Activate `inertia-vue-development` — this is a Vue-heavy phase
- Activate `tailwindcss-development` for all styling
- Activate `wayfinder-development` when referencing routes
- Use `search-docs` for Inertia.js v2 features (deferred props, polling)

TASK: Build the three-panel chat workspace.

STEP 1: Create ChatLayout component
- Create resources/js/layouts/ChatLayout.vue
- Three-panel layout per branding spec:
  - Left sidebar: 256px, collapsible to icon-only on desktop, drawer on mobile
  - Center: flex-1, min-w 480px
  - Right context panel: 384px, collapsible, hidden by default
- Use CSS Grid or Flexbox
- The existing AppSidebar can be extended or a new ChatSidebar created

STEP 2: Create ChatSidebar component
- Create resources/js/components/chat/ChatSidebar.vue
- Sections:
  - "New Conversation" button (primary, prominent)
  - Conversation list grouped by date (Today, Yesterday, This Week, Older)
  - Each item shows: title (or first message truncated), agent icon, time
  - Active conversation highlighted with primary color
  - Team switcher at bottom (if user has multiple teams)
- Clicking a conversation navigates to it via Inertia Link

STEP 3: Create AgentSelector component
- Create resources/js/components/chat/AgentSelector.vue
- Grid of agent cards for starting a new conversation
- Each card: icon, name, description, supported data source types as badges
- Clicking an agent creates a conversation via Inertia form POST

STEP 4: Create ChatPanel component (center)
- Create resources/js/components/chat/ChatPanel.vue
- Props: conversation (with messages), agents
- Message thread:
  - User messages: right-aligned, bg-primary/10 border-primary/20 rounded-xl
  - Assistant messages: left-aligned, bg-surface border-border-subtle rounded-xl
  - Tool invocation: inline indicator with secondary color, shows tool name and status
  - Tool results: collapsible section showing structured output
- Auto-scroll to bottom on new messages
- Show agent name/icon for each assistant message

STEP 5: Create ChatInput component
- Create resources/js/components/chat/ChatInput.vue
- Textarea that grows with content (auto-resize)
- Send button (primary)
- Shift+Enter for newline, Enter to send
- File attachment button (for quick uploads into conversation)
- Disabled state while waiting for response
- Character/token count indicator

STEP 6: Create SSE streaming composable
- Create resources/js/composables/useChat.ts
- Manages chat state: messages, isStreaming, currentToolCall
- sendMessage(conversationId, message): 
  - POST to /conversations/{id}/messages via fetch (not Inertia — need raw SSE)
  - Parse SSE events: content deltas, tool calls, tool results, done
  - Accumulate content deltas into current assistant message
  - Update messages array reactively
- Handles reconnection on error

STEP 7: Create ContextPanel component (right)
- Create resources/js/components/chat/ContextPanel.vue
- Tabbed interface: Documents, Query Results, Agent Activity
- Documents tab: shows referenced documents with highlighted sections
- Query Results tab: renders SQL results as a table
- Agent Activity tab: shows tool invocation history for the conversation
- Collapsible with a toggle button
- Content updates reactively based on chat messages metadata

STEP 8: Create ToolIndicator component
- Create resources/js/components/chat/ToolIndicator.vue
- Shows when agent is calling a tool: pulsing dot + tool name + "Searching documents..." / "Querying database..."
- Uses secondary/cyan color per branding
- Animated: pulse animation while active, static when complete

STEP 9: Create conversation pages
- Create resources/js/pages/Conversations/Index.vue
  - Shows AgentSelector when no conversations exist
  - Shows conversation list + empty chat panel otherwise
  - Uses ChatLayout

- Create resources/js/pages/Conversations/Show.vue
  - Full workspace: ChatSidebar + ChatPanel + ContextPanel
  - Uses ChatLayout
  - Props: conversation (with messages, agent), conversations (list for sidebar), dataSources

STEP 10: Update routes and navigation
- Add conversation pages to Inertia page resolution
- Update main sidebar nav: add "Conversations" / "Chat" as the primary nav item with MessageSquare icon
- Make it the first item in the sidebar, before Dashboard

STEP 11: Create ConversationController Inertia responses
- Update ConversationController to return Inertia views:
  - index(): Inertia::render('Conversations/Index', ['conversations' => ..., 'agents' => ...])
  - show(): Inertia::render('Conversations/Show', ['conversation' => ..., 'conversations' => ..., 'dataSources' => ...])

STEP 12: Write frontend tests (if Vitest is configured) or verify manually
- Verify: new conversation creation flow
- Verify: message sending and streaming display
- Verify: tool invocation indicators appear
- Verify: context panel shows tool results
- Verify: responsive behavior (mobile sidebar drawer, panel collapse)

STEP 13: Build and verify
- Run: npm run build
- Verify no build errors
- Run: php artisan test --compact (backend tests still pass)

STEP 14: Run Pint and commit
- Run: vendor/bin/pint --dirty --format agent
- git add -A
- git commit -m "feat: add three-panel chat workspace UI"

COMPLETION CRITERIA:
- ChatLayout with three responsive panels
- ChatSidebar with conversation list and new conversation button
- AgentSelector for starting conversations
- ChatPanel with styled user/assistant/tool messages
- ChatInput with auto-resize, Enter to send, streaming state
- SSE streaming composable that accumulates responses
- ContextPanel with tabs for documents, queries, agent activity
- ToolIndicator with animated status
- Conversation pages (Index, Show) using ChatLayout
- Navigation updated with Chat as primary item
- npm run build succeeds
- Backend tests still pass

Output <promise>PHASE_9_COMPLETE</promise> when all criteria are met.
```

---

## Phase 10: Task Groups

### Ralph Prompt

```
You are building the Task Group system for Supportable — multi-agent workflow templates with an orchestrator pattern.

REFERENCE FILES:
- Design: docs/plans/2026-02-06-supportable-design.md (Section 4: Task Groups)
- Branding: docs/plans/2026-02-06-design-and-branding.md

EXISTING STATE:
- Conversation and Message models (Phase 8)
- Chat orchestration with LLM providers and tool loop (Phase 8)
- Agents with tools (Phase 7)
- Frontend workspace (Phase 9)

SKILLS TO USE:
- Activate `pest-testing` before writing tests
- Activate `inertia-vue-development` when creating Vue pages
- Activate `tailwindcss-development` when styling
- Activate `wayfinder-development` when referencing routes

TASK: Build Task Groups with orchestrator-driven multi-agent delegation.

STEP 1: Create TaskGroup model, migration, factory
- Run: php artisan make:model TaskGroup -mf --no-interaction
- Migration columns: id, team_id (foreignId, nullable, constrained, cascadeOnDelete — null for personal), user_id (foreignId, constrained, cascadeOnDelete), name (string), slug (string), description (text, nullable), orchestrator_prompt (text), icon (string, nullable — Lucide icon name), is_shared (boolean, default false), timestamps
- Add unique index on [team_id, slug] (scoped to team)
- Model: use BelongsToTeam (conditionally — team_id can be null for personal), fillable
- Relationships: user(), team(), agents() via pivot, conversations()
- Scopes: scopeShared, scopePersonal, scopeAvailableFor(User $user) — shared team ones + user's personal ones

STEP 2: Create task_group_agent pivot migration
- Run: php artisan make:migration create_task_group_agent_table --no-interaction
- Columns: id, task_group_id (foreignId, constrained, cascadeOnDelete), agent_id (foreignId, constrained, cascadeOnDelete), role_description (text, nullable — context for the orchestrator), sort_order (integer, default 0), timestamps
- Unique index on [task_group_id, agent_id]

STEP 3: Create TaskGroupPolicy
- Run: php artisan make:policy TaskGroupPolicy --model=TaskGroup --no-interaction
- viewAny: authenticated
- view: user is member of task group's team OR task group is personal and belongs to user
- create: authenticated (any user can create personal ones)
- update: owner of the task group OR team admin/owner for shared ones
- delete: same as update

STEP 4: Create TaskGroupOrchestrator service
- Create app/Services/Chat/TaskGroupOrchestrator.php
- Extends or works alongside ChatOrchestrator
- handleMessage(Conversation $conversation, string $userMessage): void
  1. The conversation's TaskGroup provides the orchestrator_prompt as system prompt
  2. The orchestrator LLM receives: the user message, a catalog of available agents (name, description, role_description, their tools)
  3. The orchestrator decides which agent(s) to delegate to
  4. For each delegation: create a sub-call with the agent's own system prompt and tools
  5. Sub-agent results flow back to the orchestrator
  6. Orchestrator synthesizes a final response
  7. All messages are stored with the appropriate agent_id for UI attribution
- Max delegation depth: 1 (orchestrator → agent, no agent-to-agent)
- Max sub-agent calls per turn: 5

STEP 5: Update ChatOrchestrator to detect Task Groups
- If conversation has a task_group_id, delegate to TaskGroupOrchestrator instead

STEP 6: Create TaskGroupController
- Run: php artisan make:controller TaskGroupController --no-interaction
- index(): List available task groups (shared + personal)
- show(TaskGroup): Task group detail with agents
- store(StoreTaskGroupRequest): Create task group with agent assignments
- update(UpdateTaskGroupRequest, TaskGroup): Update name, prompt, agents
- destroy(TaskGroup): Delete

- Create StoreTaskGroupRequest:
  - name (required, string, max:255)
  - description (nullable, string, max:1000)
  - orchestrator_prompt (required, string, max:5000)
  - is_shared (boolean)
  - agents (required, array, min:1)
  - agents.*.agent_id (required, exists:agents,id)
  - agents.*.role_description (nullable, string, max:500)

STEP 7: Add routes
- Route::resource('task-groups', TaskGroupController::class)
- POST /task-groups/{task_group}/start — creates a conversation from the task group

STEP 8: Create Vue pages
- resources/js/pages/TaskGroups/Index.vue
  - Grid of task group cards: name, description, agent count, shared/personal badge
  - "Create Task Group" button
  - Tabs: "Shared" and "My Task Groups"

- resources/js/pages/TaskGroups/Show.vue
  - Task group detail: name, description, orchestrator prompt
  - List of assigned agents with role descriptions
  - "Start Conversation" button
  - Edit/Delete buttons for authorized users

- resources/js/pages/TaskGroups/Create.vue
  - Form: name, description, orchestrator prompt (textarea), is_shared toggle
  - Agent picker: multi-select from available agents, each with optional role_description field
  - Preview of how the orchestrator prompt will work

STEP 9: Update ChatSidebar and AgentSelector
- Add Task Groups section to ChatSidebar or AgentSelector
- Users can start a conversation from a Task Group in addition to selecting a single agent
- Show Task Group conversations with a distinct visual indicator (different icon or label)

STEP 10: Update ChatPanel for multi-agent display
- When a conversation belongs to a Task Group:
  - Show which agent generated each message (agent name + icon next to message)
  - Show orchestrator "thinking" state when delegating
  - Agent Activity tab in ContextPanel shows delegation chain

STEP 11: Update sidebar navigation
- Add 'Task Groups' nav item with Layers icon from Lucide

STEP 12: Write tests
- tests/Feature/TaskGroupTest.php:
  - test('user can create a personal task group')
  - test('admin can create a shared task group')
  - test('user can view available task groups')
  - test('user can start conversation from task group')
  - test('task group orchestrator delegates to agents')
  - test('orchestrator synthesizes sub-agent responses')
  - test('member cannot update shared task group')
  - test('user cannot access other teams shared task groups')
  - test('max sub-agent calls enforced')

Run: php artisan test --compact --filter=TaskGroupTest

STEP 13: Run Pint and commit
- Run: vendor/bin/pint --dirty --format agent
- Run full test suite: php artisan test --compact
- git add -A
- git commit -m "feat: add Task Groups with orchestrator pattern"

COMPLETION CRITERIA:
- TaskGroup model with pivot to agents
- TaskGroupOrchestrator delegates to sub-agents and synthesizes responses
- CRUD for task groups (shared + personal)
- Vue pages: index, show, create
- Start conversation from task group
- Chat UI shows agent attribution in multi-agent conversations
- Sidebar nav includes Task Groups
- All TaskGroupTest tests pass
- Full test suite passes
- Pint formatting passes

Output <promise>PHASE_10_COMPLETE</promise> when all criteria are met.
```

---

## Phase 11: Subscriptions & Billing

### Ralph Prompt

```
You are building the subscription and billing system for Supportable using Laravel Cashier with Stripe.

REFERENCE FILES:
- Design: docs/plans/2026-02-06-supportable-design.md (Section 8: Subscription Plans)

EXISTING STATE:
- Team model as tenant boundary (Phase 1)
- All core features built (Phases 1-10)

SKILLS TO USE:
- Activate `pest-testing` before writing tests
- Activate `inertia-vue-development` when creating Vue pages
- Use `search-docs` for Laravel Cashier documentation

TASK: Implement subscription plans with usage limits and Stripe billing.

STEP 1: Install Laravel Cashier
- Run: composer require laravel/cashier --no-interaction
- Run: php artisan vendor:publish --tag=cashier-migrations --no-interaction
- Run: php artisan migrate --no-interaction
- Add Billable trait to Team model (teams are the billing entity, not users)

STEP 2: Create plan configuration
- Create config/plans.php with plan definitions:
  - 'free': name, stripe_price_id (null), limits: { members: 1, messages_per_month: 50, file_uploads: 5, storage_mb: 50, data_sources: 2, task_groups: 3, tools: 'built_in' }
  - 'pro': name, stripe_price_id (env), limits: { members: 5, messages_per_month: 1000, file_uploads: null (unlimited), storage_mb: 5120, data_sources: 10, task_groups: null, tools: 'built_in' }
  - 'business': name, stripe_price_id (env), limits: { members: null, messages_per_month: null, file_uploads: null, storage_mb: null, data_sources: null, task_groups: null, tools: 'all' }

STEP 3: Create team_usage migration
- Run: php artisan make:migration create_team_usage_table --no-interaction
- Columns: id, team_id (foreignId, constrained, cascadeOnDelete), period_start (date), period_end (date), messages_sent (integer, default 0), storage_bytes (bigInteger, default 0), data_sources_count (integer, default 0), timestamps
- Unique index on [team_id, period_start]

STEP 4: Create TeamUsage model
- Run: php artisan make:model TeamUsage --no-interaction
- Relationships: team()
- Methods: increment(string $metric, int $amount = 1), hasReachedLimit(string $metric): bool
- Add static currentForTeam(Team $team): self — gets or creates usage record for current billing period

STEP 5: Create PlanLimitService
- Create app/Services/Billing/PlanLimitService.php
- check(Team $team, string $action): bool — returns true if team can perform action
- enforce(Team $team, string $action): void — throws PlanLimitExceededException if not allowed
- getUsage(Team $team): array — returns current usage vs limits
- getLimitsForPlan(string $plan): array
- Actions: 'send_message', 'upload_file', 'add_data_source', 'add_member', 'create_task_group'

STEP 6: Create PlanLimitExceededException
- Create app/Exceptions/PlanLimitExceededException.php
- Properties: string $limitType, int $currentUsage, int $limit
- Message: "You've reached your {limitType} limit ({currentUsage}/{limit}). Upgrade your plan to continue."

STEP 7: Integrate plan checks into existing features
- ChatOrchestrator::handleMessage — check 'send_message' limit, increment usage
- DataSourceController::store — check 'upload_file' or 'add_data_source' limit, increment usage
- TaskGroupController::store — check 'create_task_group' limit
- Team member invitation (when added) — check 'add_member' limit
- Handle PlanLimitExceededException in exception handler — return Inertia error or JSON response

STEP 8: Create SubscriptionController
- Run: php artisan make:controller Settings/SubscriptionController --no-interaction
- show(): Current plan, usage stats, upgrade options
- checkout(string $plan): Create Stripe Checkout session, redirect
- portal(): Redirect to Stripe Customer Portal for managing subscription
- webhook(): Handle Stripe webhooks (plan changes, payment failures)

STEP 9: Add routes
- In routes/settings.php:
  - GET /settings/subscription — SubscriptionController@show
  - POST /settings/subscription/checkout/{plan} — SubscriptionController@checkout
  - GET /settings/subscription/portal — SubscriptionController@portal
- In routes/web.php (no auth):
  - POST /stripe/webhook — SubscriptionController@webhook

STEP 10: Create Vue page — resources/js/pages/settings/Subscription.vue
- Current plan card with name and badge
- Usage meters: messages (bar chart), storage (bar chart), data sources (count/limit)
- Plan comparison table showing Free vs Pro vs Business
- Upgrade button for each plan
- "Manage Billing" button linking to Stripe Portal
- Follow branding: dark cards, primary buttons for upgrade CTA

STEP 11: Create UsageBanner component
- Create resources/js/components/UsageBanner.vue
- Shows a warning banner when usage is above 80% of any limit
- Shows a blocking banner when a limit is reached with upgrade CTA
- Displayed in the main layout when relevant

STEP 12: Add settings navigation
- Add 'Subscription' to settings nav with CreditCard icon

STEP 13: Create monthly usage reset command
- Run: php artisan make:command ResetMonthlyUsage --no-interaction
- Resets message counters for all teams at the start of each billing period
- Register in routes/console.php with Schedule::command()->monthly()

STEP 14: Write tests
- tests/Unit/Services/PlanLimitServiceTest.php:
  - test('free plan allows 50 messages')
  - test('free plan blocks at 51st message')
  - test('pro plan allows 1000 messages')
  - test('business plan has no message limit')
  - test('returns correct usage stats')

- tests/Feature/SubscriptionTest.php:
  - test('user can view subscription page')
  - test('plan limits are enforced on message sending')
  - test('plan limits are enforced on file upload')
  - test('plan limits are enforced on data source creation')
  - test('usage is tracked per billing period')
  - test('upgrade prompt shown when limit reached')

Run: php artisan test --compact --filter="PlanLimitService|SubscriptionTest"

STEP 15: Run Pint and commit
- Run: vendor/bin/pint --dirty --format agent
- Run full test suite: php artisan test --compact
- git add -A
- git commit -m "feat: add subscriptions, billing, and usage limits"

COMPLETION CRITERIA:
- Laravel Cashier installed with Billable on Team model
- Plan configuration in config/plans.php
- TeamUsage model tracking monthly usage
- PlanLimitService checking and enforcing limits
- Limits integrated into ChatOrchestrator, DataSourceController, TaskGroupController
- SubscriptionController with Stripe checkout and portal
- Subscription settings page with usage meters and plan comparison
- UsageBanner component for limit warnings
- Monthly usage reset command scheduled
- All tests pass
- Full test suite passes
- Pint formatting passes

Output <promise>PHASE_11_COMPLETE</promise> when all criteria are met.
```

---

## Phase 12: Security Hardening

### Ralph Prompt

```
You are hardening the security of the Supportable application — audit logs, rate limiting, architecture tests, and final security review.

REFERENCE FILES:
- Design: docs/plans/2026-02-06-supportable-design.md (Section 9: Security & Multi-Tenancy)

EXISTING STATE:
- All features built (Phases 1-11)
- Team multi-tenancy with BelongsToTeam trait and global scopes
- Encrypted API credentials
- Read-only SQL enforcement in SqlQueryTool

SKILLS TO USE:
- Activate `pest-testing` before writing tests
- Use `search-docs` for Laravel rate limiting and middleware documentation

TASK: Final security hardening pass — audit logs, rate limiting, architecture tests, XSS prevention.

STEP 1: Create AuditLog model and migration
- Run: php artisan make:model AuditLog -m --no-interaction
- Migration columns: id, team_id (foreignId, constrained, cascadeOnDelete), user_id (foreignId, nullable, constrained, nullOnDelete), action (string — 'data_source.created', 'credential.created', 'member.added', etc.), auditable_type (string, nullable), auditable_id (unsignedBigInteger, nullable), metadata (json, nullable — old/new values, context), ip_address (string, nullable), user_agent (string, nullable), timestamps
- Add index on [team_id, action, created_at]
- Model: fillable, cast metadata as 'array', relationship: team(), user()

STEP 2: Create AuditService
- Create app/Services/Security/AuditService.php
- log(string $action, ?Model $auditable = null, array $metadata = []): void
  - Resolves team, user, IP, user agent from request context
  - Creates AuditLog record
- Methods: logCreated, logUpdated, logDeleted — convenience wrappers
- Register as singleton

STEP 3: Add audit logging to key actions
- ApiCredentialController: log credential created, deleted
- DataSourceController: log data source created, deleted
- TaskGroupController: log task group created, updated, deleted
- Team member changes: log member added, removed, role changed
- ConversationController: log conversation created (not every message — too noisy)

STEP 4: Create audit log viewer
- Add to SubscriptionController or create AuditLogController
- GET /settings/audit-log — list recent audit entries for team (paginated)
- Only available to team owners/admins
- Only for Business plan (check plan limit)
- Create resources/js/pages/settings/AuditLog.vue
  - Table: timestamp, user, action, details
  - Filter by action type
  - Follow branding

STEP 5: Enhance rate limiting
- In bootstrap/app.php or a RateLimitServiceProvider:
  - 'chat-message': 30 per minute per user (free), 120 per minute (pro/business)
  - 'api-credentials': 10 per minute per user
  - 'data-source-upload': 10 per minute per user
  - 'test-connection': 5 per minute per user
- Apply rate limiters to appropriate routes via middleware

STEP 6: Add tool invocation safety limits
- In ChatOrchestrator: max 10 tool calls per conversation turn (already exists — verify)
- In TaskGroupOrchestrator: max 5 sub-agent delegations per turn (already exists — verify)
- Log a warning if limits are hit

STEP 7: XSS prevention review
- Verify all tool outputs are sanitized before rendering in Vue
- Ensure Markdown rendering (if any) uses a sanitizer
- Verify user-generated content (conversation titles, task group names) is escaped
- Vue's template syntax auto-escapes by default, but verify v-html is not used unsafely

STEP 8: SQL injection prevention review
- Verify SqlQueryTool uses parameterized queries or at minimum validates query structure
- Double-check that the read-only enforcement catches all write operations including:
  - INSERT, UPDATE, DELETE, DROP, ALTER, CREATE, TRUNCATE, REPLACE, MERGE
  - GRANT, REVOKE, CALL, EXECUTE
  - Queries with ; (multi-statement)

STEP 9: Write architecture tests — tests/Architecture/SecurityTest.php
Using Pest's architecture testing:
- test('all tenant models use BelongsToTeam trait')
  - arch()->expect('App\Models')->toUse('App\Concerns\BelongsToTeam')
  - Specifically check: DataSource, ApiCredential, Conversation, TaskGroup, TeamUsage, AuditLog
- test('all tools implement ToolInterface')
  - Check all classes in App\Services\Tools that aren't abstract/interfaces
- test('api keys are never logged')
  - Grep for patterns that might log sensitive data
- test('controllers use form request validation')
  - Verify store/update methods type-hint form requests

STEP 10: Write security tests — tests/Feature/SecurityTest.php
- test('user cannot access other teams conversations')
- test('user cannot access other teams data sources')
- test('user cannot access other teams api credentials')
- test('user cannot access other teams task groups')
- test('api credentials are never returned unmasked')
- test('sql tool rejects all write operations')
- test('rate limiting blocks excessive requests')
- test('audit log records credential creation')
- test('audit log records data source deletion')

Run: php artisan test --compact --filter="SecurityTest"

STEP 11: Run full test suite and Pint
- Run: vendor/bin/pint --dirty --format agent
- Run: php artisan test --compact
- Ensure ALL tests pass across all phases

STEP 12: Commit
- git add -A
- git commit -m "feat: add security hardening — audit logs, rate limiting, architecture tests"

COMPLETION CRITERIA:
- AuditLog model with migration
- AuditService logging key actions
- Audit log viewer for Business plan teams
- Enhanced rate limiting on all endpoints
- Tool invocation safety limits verified
- XSS prevention verified
- SQL injection prevention comprehensive
- Architecture tests verify tenant isolation and tool contracts
- Security feature tests verify cross-tenant access prevention
- ALL tests across ALL phases pass
- Pint formatting passes

Output <promise>PHASE_12_COMPLETE</promise> when all criteria are met.
```

---

## Execution Guide

### Running Each Phase with Ralph

```bash
# Phase 1: Foundation
/ralph-loop "$(cat docs/plans/2026-02-06-implementation-plan.md | sed -n '/^## Phase 1/,/^## Phase 2/p')" --max-iterations 30 --completion-promise "PHASE_1_COMPLETE"

# Phase 2: Design System
/ralph-loop "$(cat docs/plans/2026-02-06-implementation-plan.md | sed -n '/^## Phase 2/,/^## Phase 3/p')" --max-iterations 20 --completion-promise "PHASE_2_COMPLETE"

# ... and so on for each phase
```

Alternatively, copy the Ralph Prompt content (inside the code blocks) for each phase directly into the `/ralph-loop` command.

### Phase Dependencies

```
Phase 1 (Foundation) ──┬── Phase 2 (Design System)
                       ├── Phase 3 (API Credentials)
                       ├── Phase 4 (Data Sources: Models) ── Phase 5 (Indexing) ── Phase 6 (External)
                       └── Phase 7 (Agents & Tools) ── Phase 8 (Chat Backend) ──┬── Phase 9 (Chat UI)
                                                                                 └── Phase 10 (Task Groups)
                       └── Phase 11 (Billing) — can run after Phase 1, integrates with all
Phase 12 (Security) ── depends on all phases
```

### Parallel Execution Opportunities

These phases can run concurrently (in separate worktrees):
- Phase 2 + Phase 3 + Phase 4 (all depend only on Phase 1)
- Phase 5 + Phase 6 (both depend on Phase 4, but don't conflict)
- Phase 9 + Phase 10 (both depend on Phase 8, different concerns)

### Estimated Ralph Iterations per Phase

| Phase | Est. Iterations | Complexity |
|-------|----------------|------------|
| 1 | 10-20 | Medium — models, middleware, tests |
| 2 | 5-10 | Low — CSS changes, verification |
| 3 | 10-15 | Medium — CRUD, encryption, Vue page |
| 4 | 15-25 | High — multiple models, file upload, Vue wizard |
| 5 | 10-20 | Medium-High — extractors, chunking, jobs |
| 6 | 10-15 | Medium — connectors, config validation |
| 7 | 15-20 | High — interfaces, 4 tools, registry, seeders |
| 8 | 20-30 | Very High — LLM providers, orchestrator, SSE |
| 9 | 20-30 | Very High — Vue heavy, streaming, 3-panel layout |
| 10 | 15-25 | High — orchestrator delegation, multi-agent UI |
| 11 | 15-20 | Medium-High — Cashier, limits, billing UI |
| 12 | 10-15 | Medium — audit, tests, review |
