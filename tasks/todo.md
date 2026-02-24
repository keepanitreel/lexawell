# Data Sources - Cleanup & Fixes

## Work Streams

Tasks are organized into parallel work streams. Streams A and B can run concurrently. Stream C depends on A completing first.

---

### Stream A: UI Cleanup (Tasks 1, 2, 3) — No backend changes needed

**Task 1: Remove document count from data source index cards**
- [ ] `resources/js/pages/DataSources/Index.vue` — Remove the `documents_count` display (lines 158-162) and the `documents_count` field from the interface
- [ ] `app/Http/Controllers/DataSourceController.php` — Remove `withCount('documents')` from `index()` query (line 23)
- [ ] Keep the delete button in CardContent but remove the document count span
- [ ] Update/write test to verify index no longer returns documents_count

**Task 2: Remove status badge everywhere**
- [ ] `resources/js/pages/DataSources/Index.vue` — Remove the `<Badge>` on line 147-149 and the `statusVariant` function and Badge import
- [ ] `resources/js/pages/DataSources/Show.vue` — Remove the status `<Badge>` on line 127-129 and the `statusVariant` function and Badge import
- [ ] Keep status in the data model (still useful internally), just don't display it

**Task 3: Merge show/edit into a single edit page**
- [ ] `app/Http/Controllers/DataSourceController.php`:
  - Change `show()` to redirect to `edit()` route, OR change `show()` to render `DataSources/Edit` with the same data as `edit()`
  - Add `documents` relation load to `edit()` so documents are still visible if needed
  - Change `update()` redirect from `data-sources.show` → `data-sources.edit`
  - Add delete functionality accessible from the edit page
- [ ] `resources/js/pages/DataSources/Edit.vue`:
  - Update breadcrumbs (remove "Edit" breadcrumb, make it just "Data Sources > {name}")
  - Change back arrow link to go to `/data-sources` index (not show page)
  - Add a Delete button in the header area
  - Change "Cancel" link to go to `/data-sources` index
- [ ] `resources/js/pages/DataSources/Index.vue`:
  - Change card link from `/data-sources/${source.id}` to `/data-sources/${source.id}/edit`
- [ ] `resources/js/pages/DataSources/Show.vue` — Can be removed or kept as redirect (decide based on existing links)
- [ ] Update tests for the route changes

---

### Stream B: Backend Fixes (Tasks 4, 5) — Independent of Stream A

**Task 4: Fix 422 error in AI Context Assistant**
- [ ] Root cause: `DataSourceContextController` (line 28-29) aborts 422 when no default `ApiCredential` exists for the team
- [ ] The ContextAssistant.vue catches the 422 but shows a generic error. Improve the error message:
  - Option A: Return a JSON error body with a specific message from the backend (not just `abort(422)`)
  - Option B: Parse the error message in ContextAssistant.vue and show a helpful message like "No API key configured. Add one in Settings."
- [ ] Check: Does the `GenerateContextRequest` validation itself cause a 422 before reaching the controller? Verify `type`, `messages`, `data_source_id`/`configuration` rules
- [ ] Add a pre-check on the frontend: before opening the assistant, verify an API credential exists (or handle the error gracefully)
- [ ] Write test for the 422 error case with helpful message

**Task 5: Make password optional for database data sources**
- [ ] `app/Http/Requests/StoreDataSourceRequest.php` — `configuration.password` is already `nullable` (line 35). Verify this is actually the issue or if it's a frontend validation problem
- [ ] `app/Http/Requests/UpdateDataSourceRequest.php` — `configuration.password` is already `nullable` (line 32). Looks correct
- [ ] Check `resources/js/pages/DataSources/Create.vue` — Verify password field is not marked required on the frontend
- [ ] Check `app/Services/Connectors/DatabaseConnector.php` — Line 93: `$config['password']` is passed to PDO. If password is null/empty, PDO should handle it. Verify this works with passwordless DB connections
- [ ] Write test: create database data source without password, verify no validation errors

---

### Stream C: New Features (Tasks 6, 7, 8) — Depends on Stream A (Task 3) for edit page structure

**Task 6: Make Database Connection section collapsible**
- [ ] `resources/js/pages/DataSources/Edit.vue`:
  - Wrap the database connection section in a collapsible component (use `Collapsible` from shadcn-vue or a disclosure pattern)
  - Add a `const isEditing = computed(() => !!props.dataSource.id)` to detect edit vs create context
  - Default collapsed when editing (data source has an ID), expanded when creating
  - Show a summary when collapsed (e.g. "mysql://user@host:port/database")
- [ ] Same treatment for S3 section if applicable

**Task 7: Split edit form into two-column layout**
- [ ] `resources/js/pages/DataSources/Edit.vue`:
  - Change from single-column `max-w-2xl` to a two-column grid (e.g. `grid grid-cols-1 lg:grid-cols-2 gap-6`)
  - Left column: Name, Description, AI Context ("Help the AI understand your data")
  - Right column: Database Connection (collapsible from Task 6), Table list (Task 8)
  - Responsive: stack to single column on small screens
  - Save/Delete buttons span full width below both columns

**Task 8: Fetch and display database tables with toggle guardrails**
- [ ] **Backend — New endpoint**:
  - Create `DataSourceTableController` (or add method to `DataSourceController`)
  - `GET /data-sources/{data_source}/tables` — Returns list of table names from the connected database
  - Use `DatabaseConnector::getMetadata()` to get table names (already exists, just extract keys)
  - Or use `schema_cache` if available (faster, no live connection needed)
  - Return: `{ tables: string[] }`
- [ ] **Backend — Store allowed tables**:
  - Add migration: `allowed_tables` (json, nullable) column to `data_sources` table
  - Add to model fillable + cast as array
  - Update `UpdateDataSourceRequest` to accept `allowed_tables` (nullable, array of strings)
  - When null/empty, all tables are allowed (default permissive)
- [ ] **Frontend — Table list component**:
  - Create `resources/js/components/data-sources/TableList.vue`
  - Fetches tables from the endpoint on mount (or receives them as props)
  - Displays each table name with a toggle switch
  - Toggle on = success styling (green) — AI can query
  - Toggle off = warning styling (amber/yellow) — AI cannot query
  - "Select All" / "Deselect All" convenience buttons
  - Integrates with the edit form's data to save `allowed_tables`
- [ ] **Frontend — Integration in Edit.vue**:
  - Show TableList below Database Connection in right column
  - Only visible for `type === 'database'`
  - Wire toggle state to form data for save
- [ ] **Backend — Enforce guardrails in SqlQueryTool**:
  - When executing queries, check `data_source.allowed_tables`
  - If a query references a blocked table, return an error result
  - Parse table names from the query (basic regex or EXPLAIN-based)
- [ ] Write tests for: table listing endpoint, allowed_tables persistence, guardrail enforcement
