# Local Docker, worktrees and build evidence

AccessControl has one package PHP service. It needs no webserver, database, hostname or shared ingress.
Use the [shared lifecycle](https://github.com/johnnickell/fight-agent-os/blob/f5631e94171d5b1c130f1793bc5bd2d1b55e66ad/docs/engineering/PROJECT_ENVIRONMENTS.md)
for managed TASKs. An independent contributor clone can use [native Compose or local PHP](#standalone-contributor-setup)
without registering with Agent OS. Do not mix the two procedures on the same checkout.

## Select the checkout

Use the installed `fight-project` from the owning Build and its canonical registry. For example:

```sh
fight-project fight-access-control worktree TASK-00264
fight-project fight-access-control status TASK-00264
fight-project fight-access-control logs TASK-00264
fight-project fight-access-control up TASK-00264
fight-project fight-access-control stop TASK-00264
```

Main is separate: request `fight-project fight-access-control status --main` explicitly. `worktree`, `status`
and `logs` do not start the package or require enrollment. `up` prepares only the declared output leaves,
checks resource ownership, then lets Compose refresh the selected package image and wait for PHP health.
`stop` retains the allocation and outputs. Report
selected checkout, Compose name and completed steps. Restore missing prerequisites on the original executor;
never guess the checkout or fall back to main. Use a separate unbound shell to intentionally inspect main.

### Allocate or resume isolated work

Follow [Delivery's ownership rules](standards/Delivery.md#worktree-and-resource-ownership). The declared
`sibling-v1` layout places registered source under `.worktrees/<main-basename>/source/` and runtime under
`.worktrees/<main-basename>/runtime/`, relative to canonical main's parent. Treat preexisting registrations
under `<main>/.runs/worktrees/` and all existing allocations as belonging to their saved runs. Never relocate a
locator, switch its executor, or create a new allocation to get past a hold. The saved command, checkout,
branch, registry and Docker engine own resume. Do not edit the global Worktrunk layout, hooks or live Pi host.

## Focused PHP commands

Start the selected service explicitly with `up`. From that checkout bind the wrapper target, for example:

```sh
export FIGHT_ACCESS_CONTROL_TARGET=TASK-00264
./bin/exec php --version
./bin/composer update --no-interaction --no-progress --prefer-dist
./bin/phpunit --no-coverage PATH
```

`./bin/exec`, `./bin/composer` and the named PHP wrappers reuse shared `exec`; they do not start services or
prepare dependencies. The wrapper binds `FIGHT_PROJECT_CHECKOUT` to its own checkout and refuses a different
existing binding. Keep the Build's `FIGHT_PROJECT_ROOT`, `FIGHT_PROJECT_BRANCH`, `FIGHT_PROJECT_INSTALLATION`
and exact executable. Set `FIGHT_ACCESS_CONTROL_PROJECT_COMMAND` to the saved absolute executable if it is not
the `fight-project` on `PATH`; this is not a fallback. For a deliberate main command, select `--main` as the
target. `fight-project fight-access-control output TASK-00264` reports `runtime_output` without creating it.

The Compose model binds only the checkout, Git common directory (read-only at the host path), and the
selected writable cache and reports leaves. The service runs with the invoking host UID/GID. Package health
requires stable PHP 8.5, minimum 8.5.14; consumer web and [release images](../releasing.md) have separate checks.

### Standalone contributor setup

Use these commands in an independent, ordinary clone without a managed or legacy allocation. If a local
PHP CLI on the supported 8.5 build line (8.5.14+) already has the required extensions and Composer, run
`composer update --no-interaction --no-progress --prefer-dist` and `./bin/quality` directly in the clone.
Otherwise use Docker Compose 2.39 or newer with an unused project name for this clone:

```sh
export FIGHT_AGENT_OS_DEFAULT_USER="$(id -u):$(id -g)"
mkdir -p var/reports var/cache
docker compose --project-name access-control-contributor up --build --wait
docker compose --project-name access-control-contributor exec -T php composer update --no-interaction --no-progress --prefer-dist
docker compose --project-name access-control-contributor exec -T php ./bin/quality
docker compose --project-name access-control-contributor down
```

Use that same explicit name each time. Keep the complete quality log and capture the actual gate command
exit before running `down`; record the exact tested content and applicable supplementary checks under
[standalone contributor proof](standards/Testing.md#standalone-contributor-proof). Do not use a managed name
or retained legacy directory. Standalone Compose does not remove source or named volumes, and never runs as
a fallback from a failed managed command.

## Select and run checks

`./bin/verify --base FULL_OID` calls the shared API 1 selector on the approved comparison base and current
committed, staged, unstaged and untracked inputs. Planning records and generated views by themselves run
offline planning validation and whitespace checks. Mixed changes or uncertain comparison history retain the
package lane. For managed TASKs, direct `./bin/build` deliberately runs the full local gate. CI uses the same selector on the exact
event candidate before setting up package PHP, Composer or site tools. Required job names stay unchanged;
a skipped lane is not an application test pass.

[`bin/verify`](../../bin/verify) needs `verification-selection`; the existing planning, archive and evidence
scripts use the managed host CLI (API 1, no additional provider capability). Install the qualified tooling kit
using the [supplier instructions](https://github.com/johnnickell/fight-agent-os/blob/f5631e94171d5b1c130f1793bc5bd2d1b55e66ad/docs/engineering/LOCAL_TOOLING.md#discover-run-and-recover).
Local wrappers discover the pair once per operation; use `FIGHT_TOOLING_LAUNCHER` and an exact
`FIGHT_TOOLING_PAIR` to retain an assigned selection. Hosted jobs install the pinned action and immutable
qualified kit declared in [the check-scope action](../../.github/actions/check-scope/action.yml). Composer
and package PHP are separate; the host evidence worker never falls back to a package container. Standalone
contributors with a supported PHP CLI can directly run `php -n scripts/planning_portfolio.php`.

## Two caches with different lifetimes

- **Docker builder cache:** shared across worktrees. No routine down prunes it, removes shared images by
  immutable ID or clears a shared builder. Managed image builds disable default attestations for stable image
  identity; that setting is not release or publication policy.
- **Application build reuse:** checkout-local. [`bin/build`](../../bin/build) locks the checkout, validates
  planning freshly, and checks for a hit with fresh Git inputs. A hit names the original receipt and skips
  preparation. On a miss or `--force`, [`bin/.build-prepare`](../../bin/.build-prepare) starts the selected
  service through shared `up`, then resolves dependencies there. [`bin/.build-full`](../../bin/.build-full)
  captures the gate exit separately from the service transport. Coverage is under `runtime_output/reports/`
  (`var/reports/` in main). See [Testing's receipt rules](standards/Testing.md#local-proof-and-private-repositories).

The checkout-local `var/build.json` pointer needs its intact original receipt and log plus
`var/build.ready.d/`, the guard renamed on verified success. An interrupted wrapper cannot publish a usable
pointer. On a retained `var/build.lock.d/`, use the printed recovery command only after proving the host
wrapper, evidence worker and all preparation/gate writers have stopped. A timed-out transport is not proof.
[`scripts/build_cache.php`](../../scripts/build_cache.php) owns fingerprinting, receipt and artifact validation.

## Run evidence and recovery

Resolve canonical main through Git's common directory and worktree registrations. Record actual identities
and allocation provenance under [Delivery](standards/Delivery.md#worktree-and-resource-ownership). Save
handoffs, complete gate log, native receipt and actual wrapper exit under the original run before retirement.
Do not move the build cache or mount the canonical evidence tree into PHP.

| Path under canonical main | Owner |
| --- | --- |
| `.runs/build/<TASK-ID>/<run>/` | Historical Build and Sync evidence. |
| `.runs/tasks/<TASK-ID>/runs/<run>/` | Work/Land handoffs and proof, including retirement; standalone Work uses its own unique run. |
| `.runs/reviews/<TASK-ID>/review.md`, `.runs/qa/<TASK-ID>/qa.md` | Independent verdicts for exact subjects. |
| `.runs/handoffs/<scope>/` | Cross-task or consumer handoffs, not alternative TASK runs. |

### Read a run after source retirement

1. From canonical main read `git rev-parse --show-toplevel --path-format=absolute --git-common-dir`,
   `git remote get-url origin` and `git worktree list --porcelain`. Match the repository and registration to
   the saved subject. The former source path is a saved identity, not a new selector.
2. Read the original ledger or handoff reference. Require a readable regular file under canonical main whose
   absolute normalized path matches `realpath` (no symlinked file or parent). Match TASK, run, attempt and
   full revision. A newer report at the same path is not proof for an older subject.
3. If a path or identity is uncertain, ask the evidence owner for the exact missing item. Do not choose by
   date, copy history, recreate source, change locks or launch a stage to recover a link.

For retained release proof, start with the [release owner's exact version ledger](../releasing.md#check-and-certify).
Match the frozen candidate, independent reports and digests. CI evidence belongs to its check.

### Preview historical evidence separately

Use the provider's read-only inventory only if qualified for the installed revision and this checkout.
Otherwise, from canonical main list top-level `.runs/` names and types without following aliases or opening
transcripts. Use exact owner references and known group metadata to classify entries as **keep**, proposed
**relocate**/**retire** if ownership and eligibility are established, or **unresolved**. Record owners,
reasons, counts and inaccessible items separately. Protect coordination, locks, independent reports, release
and CI evidence, registered worktrees and unique/shared data. Age, branch status and a completed TASK do not
prove inactivity. Do not move, delete, upload or import from a preview. See [TASK-00259's historical
rehearsal](../../planning/tasks/archive/00259-TASK.md#completion-notes) for the disposable exercise and its limits.

## Retire Docker before source

Only authorized retirement uses `fight-project fight-access-control down TASK-NNNNN` from outside its checkout,
with the saved installation, exact published subject and durable outcome as required by the
[shared command](https://github.com/johnnickell/fight-agent-os/blob/f5631e94171d5b1c130f1793bc5bd2d1b55e66ad/docs/engineering/PROJECT_ENVIRONMENTS.md).
It retires the selected services, task images, private networks and disposable volumes first, then the eligible
published checkout, Git registration, local branch and output. It preserves main, the remote head, unpublished
work and Build evidence. Keep durable or shared storage external; never put bind-backed/custom-driver volumes
or host data devices in the disposable model. The stock package has no named volumes. No AccessControl
Worktrunk hook repeats teardown, scans peer mounts or purges dependencies. An unrelated or unknown hook can
still hold native source removal. Retry only unfinished effects on the same installation; a repeat after
completion changes nothing.

### Legacy recovery and rollback

Existing allocations, interrupted retirements and private Human QA continue on their original tooling and
locator. The old package hook called `bin/down` through the original canonical checkout. Keep that checkout
and its matching launcher revision available until those runs settle; do not update that owner underneath
an in-flight operation. If an older owner cannot be restored in place, hold recovery instead of moving the
locator, invoking managed `down`, or adding a new hook. The [pre-adoption package procedure](https://github.com/johnnickell/fight-access-control/blob/09536e83e95d071a1848b8410637eb22be0781b2/docs/engineering/LOCAL_TOOLING.md#retire-docker-before-source)
records the old selection, hook, and exact-path retry. For a fresh-assignment code rollback use pre-adoption
revision `09536e83e95d071a1848b8410637eb22be0781b2` through normal delivery, after reconciling existing
owners. A code rollback does not transfer any live allocation.

## Maintainer ownership

Qualify tooling with the owning commands in an explicitly bound disposable environment. Product tests do
not qualify wrappers. See [Testing](standards/Testing.md#gate-boundaries) and the
[project profile](../../planning/agents/project-profile.md) for proof and consumer boundaries.
