# Ralph Prompt Files

Each phase is a standalone `.txt` file with no backticks or special shell characters. Run them with `/ralph-loop`.

## Run Commands

```bash
# Phase 1: Foundation & Multi-Tenancy
/ralph-loop "$(cat docs/ralph-prompts/phase-01-foundation.txt)" --max-iterations 30 --completion-promise "PHASE_1_COMPLETE"

# Phase 2: Design System & Theme
/ralph-loop "$(cat docs/ralph-prompts/phase-02-design-system.txt)" --max-iterations 20 --completion-promise "PHASE_2_COMPLETE"

# Phase 3: API Credentials
/ralph-loop "$(cat docs/ralph-prompts/phase-03-api-credentials.txt)" --max-iterations 25 --completion-promise "PHASE_3_COMPLETE"

# Phase 4: Data Sources — Models & Upload
/ralph-loop "$(cat docs/ralph-prompts/phase-04-data-sources.txt)" --max-iterations 30 --completion-promise "PHASE_4_COMPLETE"

# Phase 5: Data Sources — Indexing Pipeline
/ralph-loop "$(cat docs/ralph-prompts/phase-05-indexing.txt)" --max-iterations 25 --completion-promise "PHASE_5_COMPLETE"

# Phase 6: Data Sources — External Connections
/ralph-loop "$(cat docs/ralph-prompts/phase-06-external-connections.txt)" --max-iterations 20 --completion-promise "PHASE_6_COMPLETE"

# Phase 7: Agents & Tools
/ralph-loop "$(cat docs/ralph-prompts/phase-07-agents-tools.txt)" --max-iterations 25 --completion-promise "PHASE_7_COMPLETE"

# Phase 8: Chat — Backend Orchestration
/ralph-loop "$(cat docs/ralph-prompts/phase-08-chat-backend.txt)" --max-iterations 35 --completion-promise "PHASE_8_COMPLETE"

# Phase 9: Chat — Frontend Workspace
/ralph-loop "$(cat docs/ralph-prompts/phase-09-chat-frontend.txt)" --max-iterations 35 --completion-promise "PHASE_9_COMPLETE"

# Phase 10: Task Groups
/ralph-loop "$(cat docs/ralph-prompts/phase-10-task-groups.txt)" --max-iterations 30 --completion-promise "PHASE_10_COMPLETE"

# Phase 11: Subscriptions & Billing
/ralph-loop "$(cat docs/ralph-prompts/phase-11-billing.txt)" --max-iterations 25 --completion-promise "PHASE_11_COMPLETE"

# Phase 12: Security Hardening
/ralph-loop "$(cat docs/ralph-prompts/phase-12-security.txt)" --max-iterations 20 --completion-promise "PHASE_12_COMPLETE"
```

## Phase Dependencies

```
Phase 1 ──┬── Phase 2 (can parallel with 3, 4)
           ├── Phase 3 (can parallel with 2, 4)
           ├── Phase 4 ── Phase 5 ── Phase 6
           ├── Phase 7 ── Phase 8 ──┬── Phase 9
           │                        └── Phase 10
           └── Phase 11 (integrates with all, run after Phase 1)
Phase 12 ── run last (depends on all)
```

## Parallel Execution (in separate worktrees)

- Phase 2 + Phase 3 + Phase 4 (all only need Phase 1)
- Phase 5 + Phase 6 (both need Phase 4, no conflicts)
- Phase 9 + Phase 10 (both need Phase 8, different concerns)
