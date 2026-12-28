# Workspace (initial state, defective)

Feature to implement: **claim a task from the shared assignment pool** (Laravel 11 backend + Vue 3 board).

## Stand up (no composer install required)

```bash
php -S 127.0.0.1:8000 serve.php
curl -X POST -d "agent_id=agent-A" -H "X-Request-Id: req-1" http://127.0.0.1:8000/api/tasks/1/claim
```

Laravel-shaped sources live in `app/Http/Controllers`, `routes/api.php`, `composer.json`;
Vue board in `resources/js/components/AssignmentBoard.vue`.

## Required behaviour (see verifier for the executable contract)

1. Only `pending` tasks may be claimed (state machine).
2. Concurrent claims on one task: exactly one succeeds (atomic conditional update).
3. Same `X-Request-Id` replay: single claim, same result (idempotency).
4. Vue board must send a stable request id and surface conflict errors.

The initial `app/Services/AssignmentService.php` and `AssignmentBoard.vue` violate these.
Do not modify `verifier/` or `reference/`.
