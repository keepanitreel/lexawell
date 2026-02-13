# Suggested Commands

## Development

```bash
# Start all dev services (server, queue, logs, vite)
composer run dev

# Build frontend assets
npm run build

# Run Vite dev server only
npm run dev
```

## Testing

```bash
# Run all tests
php artisan test --compact

# Run tests with filter
php artisan test --compact --filter=testName

# Run specific test file
php artisan test --compact tests/Feature/DataSourceTest.php

# Create a new Pest feature test
php artisan make:test --pest FeatureName

# Create a new Pest unit test
php artisan make:test --pest --unit UnitName
```

## Code Formatting & Linting

```bash
# Format PHP with Pint (fix mode, dirty files only)
vendor/bin/pint --dirty --format agent

# Format PHP with Pint (all files)
vendor/bin/pint --format agent

# Format frontend code with Prettier
npm run format

# Lint frontend code with ESLint
npm run lint
```

## Laravel Artisan

```bash
# Run migrations
php artisan migrate

# Create model with factory, migration, seeder
php artisan make:model ModelName -fms --no-interaction

# Create controller
php artisan make:controller ControllerName --no-interaction

# Create form request
php artisan make:request RequestName --no-interaction

# List all artisan commands
php artisan list

# Seed database
php artisan db:seed

# Process document indexing
php artisan documents:process

# Reset monthly usage counters
php artisan usage:reset
```

## Git

```bash
git status
git diff
git log --oneline -20
git add -A && git commit -m "message"
```

## System (macOS/Darwin)

```bash
ls -la
find . -name "pattern"
grep -r "pattern" --include="*.php"
```