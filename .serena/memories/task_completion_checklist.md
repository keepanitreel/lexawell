# Task Completion Checklist

When a task is completed, always run through these steps:

## 1. Format PHP Code
```bash
vendor/bin/pint --dirty --format agent
```

## 2. Run Tests
```bash
# Run affected tests first
php artisan test --compact --filter=RelevantTest

# Then run full suite to check for regressions
php artisan test --compact
```

## 3. Rebuild Frontend (if frontend changed)
```bash
npm run build
```

## 4. Lint Frontend (if frontend changed)
```bash
npm run lint
npm run format:check
```

## 5. Verify
- All tests pass
- No formatting issues
- Frontend builds without errors
- Changes match the requirements