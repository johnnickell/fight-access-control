# Local Docker, worktrees and build evidence

Use the repository wrappers from the selected checkout. Local package work needs no webserver, database,
shared ingress or Agent OS installation. The wrappers use Bash and Git; Docker with Compose `!override`
support and normal dependency access are needed for PHP runtime preparation. Native inventory and path checks
use `jq`, `realpath` and Perl. Guarded source retirement also uses Worktrunk, `lsof` and `gh`.

## Select the checkout

`./bin/up` and `./bin/down` without a selector target canonical main. For an isolated stack use
`./bin/up --worktree /absolute/registered/path` or `./bin/down --worktree /absolute/registered/path`.
Tooling wrappers select the worktree they are run from. Do not use ambient `COMPOSE_FILE` or
`COMPOSE_PROJECT_NAME` to select a target. Use exact paths for retirement; never redirect a retired path
through a branch selector.

### Allocate or resume isolated work

Follow [Delivery's ownership rules](standards/Delivery.md#worktree-and-resource-ownership). For a new allocation,
[the layout declaration](../../.config/fight-worktree-layout) (`sibling-v1`) puts the registered checkout at
`.worktrees/<main-basename>/source/<slug>/` and private runtime at
`.worktrees/<main-basename>/runtime/<compose-project>/`, relative to canonical main's parent. Keep coordination
and durable evidence in canonical main's `.runs/`. Resume the original checkout; keep legacy registrations
under `<main>/.runs/worktrees/` and their generated files in place.

For manual allocation, verify path vacancy, the branch/base and effective Worktrunk startup hooks before
`wt -C "$main" switch --create "$branch" --base develop --path "$checkout" --no-cd`. Verify the resulting
registration, branch and OID before setup. Do not change the global path template or fall back to main.
If using [optional Agent OS](../../planning/agents/project-profile.md#agent-os-workflow-binding), follow its
allocation procedure with the same exact path; install or update it only under its own instructions.

[`bin/runtime`](../../bin/runtime) pins the project to canonical main and the exact checkout path. Compose
binds the source, private output leaves and read-only Git common directory, not the shared parent of source
and runtime. `./bin/runtime inspect --worktree /absolute/path` reads the locator, Git identity when present
and native inventory without preparing the stack. `./bin/runtime docker ps` lists selected-checkout containers
and ports; `./bin/runtime docker compose ps` lists Compose services. Worktree ports bind dynamically on
loopback. Compose health is not proof of a consumer or browser journey.

## Focused PHP commands

Run just the wrapper you need, for example `./bin/exec php --version`, `./bin/phpunit --no-coverage PATH`
or `./bin/deptrac`. [Testing](standards/Testing.md#gate-boundaries) decides when focused proof is
sufficient and when to run `./bin/build`; do not preinstall dependencies or rerun its phases on autopilot.
Pass a test file or directory for a focused PHPUnit run. When using `--filter`, pass the narrowest
applicable path too so PHPUnit discovers only those tests. The wrapper uses the full gate's 512 MiB
PHP limit.

A cold focused invocation prepares and starts the selected `php` service. On later calls
[`bin/.runtime-focused`](../../bin/.runtime-focused) reuses it only when admission policy, inputs, tagged
image, container and mount still match. It rejects aliased tooling configuration/helpers and executes in the
exact verified container. [`bin/.php-admit`](../../bin/.php-admit) checks stable CLI PHP 8.5, minimum 8.5.14,
before mounted package work. A refresh or admission failure stops execution; no silent offline fallback.
The private focused admission record is not a gate receipt or an upstream image freshness check. Use
`./bin/up --worktree /absolute/registered/path` for an explicit image refresh. `--build-only` prepares images
without starting the stack; without a selector it targets main. Consumer web runtimes and
[release images](../releasing.md) have separate owners and checks.

For deliberate manual dependency resolution, use `./bin/composer update --no-interaction --prefer-dist --no-progress`.
[`bin/composer`](../../bin/composer) uses `--build-only` for the current checkout, then runs Composer once in a
container that is removed on exit (`compose run --rm --no-deps`). It does not start the persistent `php` service
or create the focused admission record.

## Two caches with different lifetimes

- **Docker builder cache:** shared across worktrees. No routine down prunes it, removes shared images by
  immutable ID or clears a shared builder. Local image builds disable default attestations for stable image
  identity; that setting is not release or publication policy.
- **Application build reuse:** checkout-local. [`bin/build`](../../bin/build) locks the checkout before the
  evidence worker starts, validates planning freshly, and checks for a hit with fresh Git inputs. A hit names
  the original application receipt and skips preparation. On a miss or `--force`,
  [`bin/.build-prepare`](../../bin/.build-prepare) refreshes and admits the runtime, then resolves dependencies.
  [`bin/.build-full`](../../bin/.build-full) runs the gate and captures its exit separately from Docker's.
  See [Testing's receipt rules](standards/Testing.md#local-proof-and-private-repositories) before reporting
  either result.

The evidence worker uses supported host `php -n` or a prepared package image in a one-shot container with no
network or Docker socket. If a needed image is missing, prepare it with `./bin/up --build-only` in canonical
main. A failed host worker is not retried in Docker. For a sibling checkout, `output/var/reports/` under the
private runtime holds coverage; main and legacy use checkout-local `var/reports/`.

[`scripts/build_cache.php`](../../scripts/build_cache.php) owns fingerprint and artifact validation;
[`etc/local-tooling.json`](../../etc/local-tooling.json) binds the commands and paths. The checkout-local
`var/build.json` pointer needs an intact original receipt and log plus `var/build.ready.d/`, the guard renamed
at verified success. A pointer left by interruption does not qualify. Missing/changed inputs or evidence
cannot produce a hit. Unknown Git input identity permits gate execution, not reuse; a passing result that
cannot be verified against the pre-gate inputs does not publish a success pointer. Planning record prose and
untracked generated outputs such as `site/` and `etc/docs-site/.venv/` are excluded from application inputs,
not governing instructions, executable planning inputs, tracked files there, dependency contents or docs
sources. Containers, runtime tool versions, database state and ambient environment are not reuse proofs.

On a retained `var/build.lock.d/`, use the wrapper's exact printed `rmdir` command only after proving that
its host wrapper, evidence worker (including any `fight-build-*` container), preparation and gate writers
have stopped. A timed-out transport or missing Docker visibility is not proof. Leave the guard and report the
specific hold if stop cannot be established; no automatic unlock or Docker retry.

## Run evidence and recovery

Resolve canonical main through Git's common directory and worktree registrations. Record actual identities
and creation provenance at setup under [Delivery](standards/Delivery.md#worktree-and-resource-ownership).
Keep handoffs, complete gate log/receipt and actual exit under the original run; copy required checkout-local
proof there before retirement. Do not move the build cache or mount the shared evidence tree into PHP.

| Path under canonical main | Owner |
| --- | --- |
| `.runs/build/<TASK-ID>/<run>/` | Build/Sync ledger and stage attempts; coordination and locks stay with their owner. |
| `.runs/tasks/<TASK-ID>/runs/<run>/` | Work/Land handoffs and proof, including retirement; standalone Work uses its own unique run. |
| `.runs/reviews/<TASK-ID>/review.md`, `.runs/qa/<TASK-ID>/qa.md` | Independent verdicts for exact subjects. |
| `.runs/handoffs/<scope>/` | Cross-task or consumer handoffs, not alternative TASK runs. |

### Read a run after source retirement

1. From canonical main read `git rev-parse --show-toplevel --path-format=absolute --git-common-dir`,
   `git remote get-url origin` and `git worktree list --porcelain`. Match the repository and registration to
   the saved subject. The former source path is a saved identity, not a new selector.
2. Use the original coordinator's exact `ledger.md` reference under the run above, or the original owner's
   exact standalone/historical handoff. Resolve each relative evidence path from canonical main; before
   reading, require a readable regular file under that root whose absolute normalized path matches `realpath`
   (no symlinked file or parent). Match TASK, run, attempt and full revision; a newer report at the same
   canonical path is not proof for an older subject.
3. If a reference, path or identity is uncertain, ask the evidence owner for the exact missing item. Do not
   choose by date, copy history, recreate source, change locks or launch a stage to recover a link.

For retained release proof, start with the [release owner](../releasing.md#check-and-certify)'s exact version
ledger. Match the frozen candidate, independent reports and digests before relying on them. Certification of
a final merge commit or a signed tag does not substitute for those reports. CI evidence belongs to its check.

### Preview historical evidence separately

Use the provider's read-only inventory only if qualified for the installed revision and this checkout.
Otherwise, from canonical main list top-level `.runs/` names and types without following aliases or opening
transcripts. Use exact owner references and known group metadata to classify entries as **keep**, proposed
**relocate**/**retire** if ownership and eligibility are established, or **unresolved**. Record owners,
reasons, counts and inaccessible items separately. Protect coordination, locks, independent reports, release
and CI evidence, registered worktrees and unique/shared data. Age, branch status and a completed TASK do not
prove inactivity. Do not move, delete, upload or import from a preview. See [TASK-00259's historical
rehearsal](../../planning/tasks/00259-TASK.md#completion-notes) for the disposable exercise and its limits.

## Retire Docker before source

Keep creation provenance (repository/TASK, exact registration and branch/OID, project, runtime/locator and
owned resources) from setup and save needed evidence before removal. After independent acceptance, verified
publication and durable outcome recording, use the single guarded command from canonical main:

```sh
./bin/runtime finish --worktree /absolute/registered/path \
  --outcome /absolute/surviving/outcome.md --published-oid FULL_OID \
  --pr https://github.com/OWNER/REPOSITORY/pull/NUMBER
```

1. **Docker first.** [`bin/.runtime-finish`](../../bin/.runtime-finish) calls `./bin/down --worktree PATH`
   before source or PR checks. [`bin/.runtime-native`](../../bin/.runtime-native) verifies project labels,
   registration/locator and native ownership, using all-container inventory including stopped containers.
   Isolated down removes only task containers, private networks, disposable named volumes and task image
   tags. Main down preserves named volumes. Unknown inventory/ownership or foreign consumers hold the effects
   that depend on that proof; a source hold does not suppress eligible Docker teardown.
2. **Prove the live subject before removing source.** Match the exact origin PR, `develop` base, branch and
   full OID to a ready open PR and live remote ref, or to a verified merged PR with integration proven in
   `origin/develop`. CI status is not retirement proof. Keep the outcome outside disposable source/runtime.
   Dirty or recreated source, a changed ref, or unknown effective Worktrunk hooks hold source. The wrapper
   requires absent post-remove hooks and either absent pre-remove hooks or the exact repository blocking
   pre-remove hook in both contexts. That hook repeats down and the source check. Use the wrapper's non-forced
   removal, not raw Git or `rm`; per-invocation consent never bypasses hooks or persists trust.
3. **Check each path before removal.** [`bin/.runtime-source`](../../bin/.runtime-source) checks filesystem
   protections and identity, host readers/writers/cwds, then fresh running and stopped container mounts. Direct
   and child binds hold; stopped parent mounts hold, and running parent mounts require qualified config and
   process inspection. Include local bind-backed volume subpaths at their actual destinations. An unresolved
   mapping or uninspectable path is not absence; a deleted mount is non-blocking only if its resolved ancestor
   and confirmed missing components prove it lies outside the candidate. Recheck identity after the probes.
   These observations are not atomic, so stop on changes. Hold only the affected effect and its dependents.
4. **Verify the result.** Verify Docker absence, source and registration absence, exact local ref outcome and
   runtime/config absence separately. With those other postconditions verified, `retained_unmerged` is eligible
   closeout: the exact unchanged local ref intentionally survives non-forced removal. Keep the open PR's remote
   head. Do not report a failed or unverified postcondition as retired.

After timeout, interruption or hold, preserve the original arguments, outcome and locator. A stopped client
is not proof the daemon did nothing. Run `./bin/runtime inspect --worktree /absolute/original/path` and
reobserve all postconditions before retrying only unfinished effects with the same finish command. If source
is absent but runtime remains, require matching retirement fields in the surviving locator and fresh subject
proof before touching runtime. If everything is already absent, an absence result does not prove what happened
to the local ref. Never switch to a new registration or force through an unknown state.

For an explicitly authorized disposable fixture only, the same wrapper accepts `--fixture` in place of `--pr`:
use `fixture/task-NNNNN-<slug>` and an outcome JSON object in canonical `.runs/tasks/TASK-NNNNN/runs/`
with observed `path`, `project`, `runtime`, full `ref` and `oid` matching `--published-oid`. This substitutes
for publication proof only, not ownership, consumer, hook or postcondition checks.

## macOS Docker Desktop retained-handle workaround

Apple Virtualization framework / gRPC FUSE is the qualified local workaround in
[TASK-00183](../../planning/tasks/archive/00183-TASK.md), not a guarantee of descriptor release or proof
for other hosts. Keep the approved backend; do not change settings or restart shared Docker to clear a hold.
Only the wrapper's narrow, identity-checked read-only Docker VM descriptor qualification can admit a handle.
Unknown or writable handles and incomplete visibility still hold the affected path. Elapsed time and unchanged
conditions alone do not clear a hold. Use the
same Docker-first procedure at the original path, not a retry loop or an exception to removal checks.

## Maintainer ownership

Qualify wrapper changes directly with the owning commands in an explicitly selected isolated environment,
including the changed success and rejection paths. Product tests do not qualify the wrappers. See
[Testing](standards/Testing.md#gate-boundaries) for gate selection and [the project profile](../../planning/agents/project-profile.md)
for consumer runtime boundaries.
