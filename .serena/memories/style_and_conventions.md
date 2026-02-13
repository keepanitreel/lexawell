# Style and Conventions

## PHP / Laravel

### Code Style
- Laravel Pint with `laravel` preset (pint.json: `{"preset": "laravel"}`)
- Always use curly braces for control structures, even single-line
- PHP 8 constructor property promotion
- Explicit return type declarations on all methods
- Proper type hints for method parameters
- Enum keys in TitleCase

### Patterns
- Form Request classes for validation (never inline)
- Eloquent relationships with return type hints
- Model::query() preferred over DB:: facade
- Eager loading to prevent N+1
- config() helper instead of env() outside config files
- Named routes with route() function
- Queued jobs with ShouldQueue interface
- Model casts in casts() method (not $casts property)
- Factory states for test model creation

### Naming
- Descriptive variable/method names (e.g., `isRegisteredForDiscounts` not `discount()`)
- Follow Laravel conventions for controllers, models, requests, etc.

### Documentation
- PHPDoc blocks preferred over inline comments
- Array shape type definitions where appropriate
- No comments within code unless exceptionally complex

## Frontend (Vue + TypeScript)

### Patterns
- Inertia.js v2 for page rendering (no traditional Blade views for app pages)
- Vue 3 Composition API with `<script setup>`
- Single root element in Vue components
- Tailwind CSS v4 utility classes (CSS-first config with @theme)
- Wayfinder for type-safe route imports from @/actions/ and @/routes/
- shadcn-vue style component library (reka-ui base)

### File Organization
- Page components in `resources/js/pages/`
- Shared components in `resources/js/components/`
- Composables in `resources/js/composables/`
- TypeScript types in `resources/js/types/`

## Testing
- Pest v4 for all tests (no PHPUnit directly)
- Feature tests for most things, unit tests for isolated logic
- Use factories with custom states
- `createUserWithTeam()` helper in Pest.php for team-scoped tests
- RefreshDatabase trait auto-applied to Feature tests
- `fake()` for Faker access

## Multi-Tenancy
- All tenant models use BelongsToTeam concern
- Global scopes enforce team_id isolation
- Session-based current team resolution