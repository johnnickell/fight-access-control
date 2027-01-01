#!/usr/bin/env bash
# Run with Bash, PHP 8.4+ on PATH for protocol probes, and the managed Fight tooling for the public wrapper.
# The check writes only synthetic records in a disposable clone.
set -euo pipefail
root=$(cd "$(dirname "$0")/.." && pwd -P)
if ! command -v php >/dev/null || ! php -n -r 'exit(PHP_VERSION_ID >= 80400 ? 0 : 1);'; then
    printf 'Archive check requires PHP 8.4 or newer on PATH.\n' >&2
    exit 1
fi
(cd "$root" && ./bin/archive-planning --help >/dev/null)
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
snapshot() {
    git ls-files --cached --others --exclude-standard -z | php -n -r '
        foreach (explode("\0", rtrim(stream_get_contents(STDIN), "\0")) as $path) {
            $state = is_link($path) ? ["link", readlink($path)] : ["file", is_file($path) ? hash_file("sha256", $path) : null];
            echo serialize([$path, $state]), "\n";
        }'
}

check() {
    if ! "$@"; then printf 'FAIL: %s\n' "$*" >&2; failed=1; fi
}
refuses() {
    local expected=$1 status=0 failed=0
    snapshot > "$work/before"
    protocol eligibility > "$work/eligibility" 2>&1 || status=$?
    printf 'Invalid eligibility exit: %s\n' "$status"
    check test "$status" -eq 2
    check grep -F "$expected" "$work/eligibility"
    status=0
    protocol paths > "$work/paths" 2>&1 || status=$?
    printf 'Invalid paths-only exit: %s\n' "$status"
    check test "$status" -eq 0
    check test ! -s "$work/paths"
    status=0
    archive --apply > "$work/apply" 2>&1 || status=$?
    printf 'Invalid direct apply exit: %s\n' "$status"
    check test "$status" -eq 2
    check grep -F "$expected" "$work/apply"
    snapshot > "$work/after"
    check cmp -s "$work/before" "$work/after"
    if (( failed )); then exit 1; fi
    printf 'Invalid projection kept checkout paths and bytes unchanged.\n'
}

refuses 'record is both live and archived: TASK-99999'
rm -- "$duplicate"

alias=planning/tasks/archive/archive-check-alias-TASK.md
[[ ! -e $alias && ! -L $alias ]]
ln -s "${destination##*/}" "$alias"
refuses 'archive changes would affect a planning symbolic link'
rm -- "$alias"

child=planning/tasks/99998-TASK.md
notes=planning/tasks/archive-check-notes.md
[[ ! -e $child && ! -e $notes ]]
printf '%s\n' '---' 'id: TASK-99998' 'title: [Notes](archive-check-notes.md)' 'order: 99998' \
    'status: ready-for-agent' 'ticket: TICKET-00067' '---' > "$child"
printf '# Notes\n' > "$notes"
refuses 'planning/tickets/00067-TICKET.md: broken link archive-check-notes.md'
rm -- "$child" "$notes"

alias=planning/tickets/archive-check-alias.md
linked=planning/tasks/archive-check-alias-target.md
other=planning/tickets/99999-TASK.md
for path in "$alias" "$linked" "$other"; do [[ ! -e $path && ! -L $path ]]; done
printf '[Archive check](99999-TASK.md)\n' > "$linked"
printf '# Other target\n' > "$other"
ln -s ../tasks/archive-check-alias-target.md "$alias"
refuses 'archive changes would affect a planning symbolic link: planning/tickets/archive-check-alias.md'
rm -- "$alias" "$linked" "$other"

board=planning/tasks/BOARD.md
boardTarget=planning/tasks/archive-check-board.md
[[ -f $board && ! -L $board && ! -e $boardTarget && ! -L $boardTarget ]]
mv "$board" "$boardTarget"
ln -s "${boardTarget##*/}" "$board"
printf '%s\n' '---' 'id: TASK-99998' 'title: Active TASK' 'order: 99998' \
    'status: ready-for-agent' 'kind: bug' '---' > "$child"
refuses 'archive write paths must not cross symbolic links: planning/tasks/BOARD.md'
rm -- "$board" "$child"
mv "$boardTarget" "$board"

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
