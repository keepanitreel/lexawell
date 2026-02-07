# Database Explorer Schema & Context Enhancement

## Problem

The Database Explorer agent has no knowledge of the actual database schema. When users ask questions like "what is the last VIN added," the LLM guesses column names (e.g., `added_date`) that don't exist, causing failed queries and wasted tool iterations.

## Solution

Two complementary improvements:

1. **Auto-inject database schema** into the agent's system prompt using the existing `DatabaseConnector::getMetadata()` method
2. **User-provided AI context** field on the data source configuration where users describe their schema, relationships, and domain terminology

## Data Model

Add three columns to `data_sources` table:

| Column | Type | Purpose |
|--------|------|---------|
| `ai_context` | nullable text | User-provided description of schema/domain |
| `schema_cache` | nullable JSON | Cached output of `getMetadata()` |
| `schema_cached_at` | nullable timestamp | When schema was last fetched |

## Schema Cache Behavior

- Populated automatically when a database data source is created or connection config is edited
- Stored as JSON on the DataSource model (not fetched per-message)
- Refreshed on connection config changes

## System Prompt Construction

When `ChatOrchestrator::buildSystemPrompt()` runs for a conversation, it appends:

1. Data source catalog (existing)
2. Schema metadata from `schema_cache` — formatted as table/column listing
3. User-provided `ai_context` — injected as "Context provided by the data owner"

Example prompt appendix:

```
Schema for "Vinchex DB" (ID: 3):
  Table: vins
    - id (integer, not null)
    - vin_number (varchar, not null)
    - dealer_id (integer, nullable)
    - created_at (timestamp, not null)
  Table: dealers
    - id (integer, not null)
    - name (varchar, not null)

Context provided by the data owner:
The vins table stores vehicle identification numbers. created_at is when
the record was added. The dealers table links to vins via dealer_id.
```

## UI Changes

### Create Wizard — Step 3 (Name & Describe)

Add an optional textarea below the existing name/description fields:

- Label: "Help the AI understand your data"
- Placeholder guides users on what to write (tables, columns, relationships, terminology)
- Field is optional — schema auto-injection covers the baseline

### Data Source Edit Page

Same `ai_context` textarea available for editing anytime. Users can refine as they discover what the AI struggles with.

### No changes to

- Agent system prompt editor
- Conversation UI
- Agent model or seeder

## Implementation Steps

1. **Migration** — Add `ai_context`, `schema_cache`, `schema_cached_at` to `data_sources`
2. **Model** — Update DataSource fillable/casts, add `refreshSchemaCache()` method
3. **Backend requests** — Update `StoreDataSourceRequest` and `UpdateDataSourceRequest` to accept `ai_context`
4. **ChatOrchestrator** — Modify `buildSystemPrompt()` to include schema + ai_context for database sources
5. **Frontend — Create wizard** — Add ai_context textarea to Step 3
6. **Frontend — Edit page** — Add ai_context textarea to edit form
7. **Tests** — Migration, schema cache, system prompt injection, validation

## Future Enhancements (Not in scope)

- Per-conversation context overrides
- Interactive schema mapping UI with column toggles/descriptions
- "Refresh Schema" button on edit page
- Schema diff detection (alert when schema changes)
