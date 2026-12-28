#!/usr/bin/env bash
# Produces the raw, unedited logs in reports/.
set -u
cd "$(dirname "$0")/.."
mkdir -p reports
SVC=workspace/app/Services/AssignmentService.php
VUE=workspace/resources/js/components/AssignmentBoard.vue
export P18739_SERVICE="$SVC"

{
  echo "=== ENVIRONMENT ==="
  echo "runner = ubuntu-latest (GitHub Actions)"
  echo "date = $(date -u +%Y-%m-%dT%H:%M:%SZ)"
  php -v
  php -m | tr '\n' ' '; echo
  echo "pdo_sqlite = $(php -r 'echo extension_loaded("pdo_sqlite") ? "yes" : "no";')"
} > reports/ci_environment.log 2>&1

run() { php verifier/run.php >> "$1" 2>&1; echo "exit=$?" >> "$1"; }

echo "=== REPRO BEFORE (initial defective workspace) ===" > reports/repro_before.log
run reports/repro_before.log

php reference/apply.php > reports/apply.log 2>&1
echo "=== VERIFY AFTER (reference applied) ===" > reports/verify_after.log
run reports/verify_after.log

echo "=== VARIANTS / SECOND IMPLEMENTATION ===" > reports/mutant_check.log
for v in M1 M2 M3 V2; do
  cp "reference/variants/$v.php" "$SVC"
  echo "--- $v ---" >> reports/mutant_check.log
  run reports/mutant_check.log
done
cp reference/AssignmentService.php "$SVC"
echo "--- RESTORED REFERENCE ---" >> reports/mutant_check.log
run reports/mutant_check.log

echo "done"
