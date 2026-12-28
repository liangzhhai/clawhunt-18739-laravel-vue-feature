# Verifier (independently designed)

`php verifier/run.php` runs 10 checks against `workspace/app/Services/AssignmentService.php`
(or `P18739_SERVICE=<path>` for variants). Pure PHP 8.3 CLI + `pdo_sqlite`; no composer install,
no network, no pytest-equivalent shortcuts.

| id | category | what it proves |
|---|---|---|
| F1 | function | pending task can be claimed |
| F2 | function | a claimed task cannot be claimed twice |
| F3 | function | completed/cancelled rejected (state machine) |
| F4 | function | same request id replay: one claim, identical result |
| F5 | function | result contract fields present |
| C1 | concurrency | 25 real child processes, exactly one winner |
| D1 | anti-bypass | unknown task rejected; source cannot be a constant stub |
| B1/B2 | regression | multi-task assignment and read model stay correct |
| I1 | interaction | Vue board sends a stable request id and renders conflict errors |

Design is independent of the reference implementation: it asserts observable behaviour
through the service's public API (`claim`/`get`/`claims`), not internal code shape.
`verifier_sha256` is printed so any log can prove the verifier was not modified between runs.
