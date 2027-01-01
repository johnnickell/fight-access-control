#!/usr/bin/env bash
# Run directly with Bash; the check writes only synthetic records in a disposable clone.
set -euo pipefail
root=$(cd "$(dirname "$0")/.." && pwd -P)
work=$(mktemp -d)
trap 'rm -rf -- "$work"' EXIT
git clone --quiet --no-local "$root" "$work/checkout"
cd "$work/checkout"
[[ -z $(git status --porcelain) && ! -e vendor ]]
# Include the candidate's planning code when checking before commit.
cp "$root/scripts/Planning/"{Archive,Portfolio}.php scripts/Planning/

id=TASK-99999
record=planning/tasks/99999-TASK.md
duplicate=planning/tasks/archive-check-duplicate-TASK.md
destination=planning/tasks/archive/99999-TASK.md
note=archive-check-link.md
for path in "$record" "$duplicate" "$destination" "$note"; do [[ ! -e $path ]]; done
if git grep -q "$id" -- planning; then exit 1; fi
printf '%s\n' '---' "id: $id" 'title: Archive check' 'order: 99999' 'status: done' 'kind: bug' '---' > "$record"
cp "$record" "$duplicate"
printf '[Archive check](%s)\n' "$record" > "$note"

archive() { php -n scripts/archive_planning.php tasks "$id" "$@"; }
protocol() {
    php -n -r '$mode = $argv[1];
        $argv = ["archive_planning.php", "tasks", $argv[2], "--apply"];
        $planningEligibilityOnly = $mode === "eligibility";
        $planningPaths = $mode === "paths";
        require "scripts/archive_planning.php";' -- "$1" "$id"
}
snapshot() { git ls-files --cached --others --exclude-standard -z | xargs -0 shasum -a 256; }
snapshot > "$work/before"

failed=0
check() {
    if ! "$@"; then printf 'FAIL: %s\n' "$*" >&2; failed=1; fi
}
status=0
protocol eligibility > "$work/eligibility" 2>&1 || status=$?
printf 'Invalid eligibility exit: %s\n' "$status"
check test "$status" -eq 2
check grep -F 'record is both live and archived: TASK-99999' "$work/eligibility"
status=0
protocol paths > "$work/paths" 2>&1 || status=$?
printf 'Invalid paths-only exit: %s\n' "$status"
check test "$status" -eq 0
check test ! -s "$work/paths"
status=0
archive --apply > "$work/apply" 2>&1 || status=$?
printf 'Invalid direct apply exit: %s\n' "$status"
check test "$status" -eq 2
check grep -F 'record is both live and archived: TASK-99999' "$work/apply"
snapshot > "$work/after"
check cmp -s "$work/before" "$work/after"
if (( failed )); then exit 1; fi
printf 'Invalid projection kept checkout paths and bytes unchanged.\n'

rm -- "$duplicate"
archive > "$work/preview"
status=0
protocol eligibility || status=$?
[[ $status == 3 ]]
protocol paths > "$work/paths"
tr '\0' '\n' < "$work/paths" | grep -Fx "F$note"
[[ -f $record && ! -e $destination ]]
./bin/archive-planning tasks "$id" --apply > "$work/apply"
grep -Fx "Would archive: $record -> $destination" "$work/preview"
grep -Fx "Archive: $record -> $destination" "$work/apply"
grep -Fx "[Archive check](planning/tasks/archive/99999-TASK.md)" "$note"
[[ ! -e $record && -f $destination ]]
grep -F 'Planning validated:' "$work/apply"
