# Local Docker, worktrees and build evidence

Use these commands when preparing, validating or retiring this repository. The host wrappers require Bash, Git,
Docker with native Compose `!override` support, `jq` for native JSON inventories, and native `realpath`
and Perl with its core `Errno` module for host path inspection. Fresh preparation needs
the package's normal dependency access. Guarded source removal also uses Worktrunk
(`remove --foreground --format=json --yes`), `lsof` and, for publication proof, `gh`. Local package tooling
needs neither host PHP nor Python. The separate [consumer docs workflow](../../CONTRIBUTING.md) still uses Python.

## Select the checkout

`bin/up` and `bin/down` without a selector always operate on the canonical main checkout. From an isolated
registered worktree, explicitly select it for lifecycle commands. Tooling, Composer and focused wrappers inside
that worktree select its project automatically. Do not set ambient `COMPOSE_FILE` or `COMPOSE_PROJECT_NAME` to
choose a target; the wrapper selects files, project and environment explicitly.

```sh
./bin/up                                      # Main stack
./bin/down                                    # Main down, named data volumes retained
./bin/up --worktree /absolute/registered/path  # One isolated stack
./bin/down --worktree /absolute/registered/path
```

Git registrations and the Git common directory identify canonical main, even from a linked subdirectory.
Selectors accept exact registered paths, branches and unambiguous short names. Empty or ambiguous selectors,
aliases, changed ownership and competing state fail before Docker effects. Each worktree's Compose project
hashes canonical main and the exact registered checkout path. Keep the locator with that registration; do
not redirect a retired path through a branch selector. Worktree ports bind dynamically on loopback; inspect the actual published port with
`./bin/runtime docker compose ps`. Compose health is not proof of an application/browser journey. No shared
ingress, custom DNS, certificate enrollment, database migrations or imported main data is implicit.

### Allocate or resume isolated work

Apply [Delivery's checkout and ownership rules](standards/Delivery.md#worktree-and-resource-ownership).
Only new allocations use the
`.config/fight-worktree-layout` declaration (`sibling-v1`). These paths are relative to the parent of canonical main:

| Path | What belongs there |
| --- | --- |
| `.worktrees/<main-basename>/source/<slug>/` | Registered source checkout and installed package dependencies |
| `.worktrees/<main-basename>/runtime/<compose-project>/` | Private locator, generated Compose configuration, focused PHP admission and disposable cache/reports |
| `<main>/.runs/` | Existing workflow coordination, locks, handoffs, independent reports and task-owned scratch |

With Agent OS, use its owning workflow's allocation procedure with the exact new source path. For manual
preparation, verify path vacancy, branch and effective Worktrunk
startup hooks, then run `wt -C "$main" switch --create "$branch" --base develop --path "$checkout" --no-cd`
with those verified values. Do not set a global path template or silently fall back to main. Verify the returned
Git registration, branch and OID before preparing the runtime.

Compose mounts the exact source, the PHP cache/reports leaves and the read-only Git common directory. It never
mounts the shared parent of `source` and `runtime` or links them through main. `./bin/runtime inspect --worktree
/absolute/path` reads the runtime address, current source OID (if present), locator and Docker inventory; it does
not rebuild or rewrite configuration. Match that identity to the TASK, run and revision in canonical `.runs/`.

Existing registrations under `<main>/.runs/worktrees/` keep their source paths and `<main>/var/worktrees/<project>/`
state, plus any `<main>/.runs/compose/<project>/` scratch. Main keeps its current data and configuration. Do not
move an existing registration or its generated files. Removing the declaration restores the previous allocation
default without changing either reader or any existing path.

From the selected isolated checkout, run:

```sh
./bin/build
```

The build validates planning and reuses a qualifying application result. On a cache miss, it prepares the
selected runtime and resolves Composer dependencies before running the gate. If the host lacks supported PHP
(stable 8.5.14 or later on the 8.5 line) and needs the planning image, first run
`./bin/up --build-only` from the canonical main checkout with updated tooling. This prepares or refreshes the
image without starting the main stack.

Use `./bin/build --force` instead of `./bin/build` when you deliberately want a fresh application gate.

For manual runtime or dependency work, use the commands you need from the selected isolated checkout:

```sh
./bin/up --worktree "$PWD"
./bin/composer update --no-interaction --prefer-dist --no-progress
./bin/exec php --version
./bin/runtime inspect
```

`bin/up --worktree PATH --build-only` builds images without starting the stack. This repository's tooling
service is `php`. Composer/quality commands retain the local project's dependency and coverage policy.
Main and worktrees have separate images, networks, source mounts and generated output. The native Git common
directory is mounted read-only so linked-worktree locators function without a metadata copy.

## Run evidence and recovery

Resolve canonical main from Git's common directory and registered worktrees. Match the repository, TASK, run,
exact source path and full revision. While source is present, verify its current Git registration. After
retirement, the original absolute source path is a saved identity from the ledger and retirement evidence,
not a current checkout selector. Resolve relative evidence paths from canonical main, not the linked checkout.

| Path | Writer and reader |
| --- | --- |
| `.runs/build/<TASK-ID>/` | Build and Sync own the run ledger, locks and per-stage attempts. Resume from the original session and ledger, never a new run chosen by date. |
| `.runs/tasks/<TASK-ID>/runs/<run>/` | Work and Land use the same Build/Sync run selected by the coordinator. Keep per-attempt handoffs, full gate log/receipt/exit, and retirement evidence here. An explicitly standalone workflow allocates its own unique run and reuses it on continuation. |
| `.runs/reviews/<TASK-ID>/review.md`, `.runs/qa/<TASK-ID>/qa.md` | Independent owners write these reports; other roles read the exact applicable revision. Do not mirror them into a worker directory. |
| `.runs/handoffs/<scope>/` | Reusable cross-task or package handoffs, including consumer handoffs. Not an alternate root for TASK Work or Land. |

### Read a run after source retirement

1. Get the exact original ledger path (`.runs/build/<TASK-ID>/<run>/ledger.md`) from the owning coordinator's
   saved reference. For a standalone or historical run, get the exact original handoff path and subject from
   its owner instead; read it in place. A TASK ID alone does not select a run.
2. In a fresh terminal at canonical main, verify the repository and main registration. These Git commands
   only read local metadata. Compare their output with the saved repository identity; the old source path
   should no longer appear in the worktree list. Match it against the ledger and recorded retirement result,
   not a new registration with the same branch name.

   ```sh
   git rev-parse --show-toplevel --path-format=absolute --git-common-dir
   git remote get-url origin
   git worktree list --porcelain
   ```

3. Before opening any evidence file, verify that its normalized absolute path is under canonical main, it is a
   readable regular file, and `realpath` returns that same path (no symlinked file or parent). Read the exact
   ledger with a read-only viewer and follow the recorded Work or Land handoff for the requested attempt in
   `.runs/tasks/<TASK-ID>/runs/<run>/` and any recorded independent report references. For a standalone or
   historical handoff with no ledger, open the exact saved path instead. Match the repository, TASK, run,
   attempt and full revision against the saved evidence, and check each report's own recorded revision. A newer
   report at the canonical path is not proof for the recovered revision.
4. If the exact reference is missing, multiple references could match, or a path or identity fails a check,
   stop the lookup and ask the original owner for the exact reference or missing evidence. Do not choose by
   date, copy evidence to a new run, recreate a checkout, or change any lock. This is a read-only lookup:
   do not invoke `/skill:build`, `/skill:sync` or another stage to recover a link.

The native PHP build's checkout-local guard, reuse pointer and gate log/receipt still belong to `./bin/build`.
Save the complete proof, including the actual wrapper exit and any native receipt, in the TASK run before
source retirement. Do not redirect the PHP cache or mount the shared evidence tree into the PHP service.
Release certification and CI use their own [version](../releasing.md) and check identities. They are not TASK
scratch, even when an older directory starts with a date. Keep local Compose locators and output at the pinned
runtime path; new workflow runs must not add loose logs, top-level dated folders, direct TASK roots, or a
separate `land/` tree.

### Adopt a compatible provider

For an explicitly selected [Agent OS adoption](../../planning/agents/project-profile.md#agent-os-workflow-binding),
resolve tooling using the provider's own instructions. In that provider, read `harness/pi/WORKFLOW.md` (Safe-boundary adoption and Direct qualification)
and `harness/pi/README.md` (Install). Use a reviewed release with canonical TASK evidence and the `sibling-v1`
layout, and update the matching Harness and shared skills together. Qualify a private copy with the installed
Pi SDK and provider's native Build/Sync probes before choosing it for new sessions. The merged provider pilot
is not a check of your installed copy. An older active session keeps its original compatible provider and run.

Only the operator selects a live update: record the exact session path privately, exit that client normally,
then use the provider's documented install and read-only check from the reviewed source. For the provider's
personal copy these commands are `./bin/install-harness` followed by `./bin/install-harness --check`; use the
provider's separate development instructions if that is how it was installed. Restart only the intended client.
Verify the effective package and matching skills and use `/fight-workflow` to verify the selected context. For
an existing run resume the exact native session file, not the newest session or a copied transcript. Missing
capability or an incompatible older reader holds new use of that layout; never move registrations or evidence
to make it fit. Ordinary AccessControl package commands require no provider installation.

### Preview historical evidence separately

Use the Agent OS read-only inventory command only if it is qualified for the installed provider revision and
this checkout. Otherwise use the local procedure below. A merged pilot or a disposable fixture is not an
installed command or permission to apply it to history. Record the provider revision and qualification before
any real batch.

1. **Inventory without changing history.** At canonical main, list top-level names and file types without
   following aliases. Use exact owner references and, where needed, names or metadata in a known group to
   distinguish dated TASK scratch from release or CI evidence. Do not open transcript bodies. Record an owner
   and reason per entry. Use **keep** for protected evidence; **relocate** or **retire** only for proposals with
   established ownership and eligibility, pending separate selection; **unresolved** for anything else. A name,
   date or completed TASK is not proof. Report counts and inaccessible views separately from empty results.
2. **Keep each owner in charge.** Build/Sync, Work/Land and independent assessors keep their evidence in the
   locations above, including locks and the isolated PHP verification receipt. The CI check owner retains CI
   logs by check identity. The release owner retains version/commit certification, version-owned handoffs and
   independent release Review/QA, including legacy and dated release evidence. Leave consumer handoffs,
   credentials, shared data and unique history in place. The legacy `.runs/worktrees/` tree stays with the
   registered worktree/runtime owner; [guarded runtime finish](#retire-docker-before-source) is the separate
   retirement path. Historical inventory does not change ordinary Land.
3. **Report and stop if no batch is selected.** Keep exact entries, holds and pending ownership decisions in
   the private TASK run. Rehearse on disposable data only. Report disposition counts, completed timings and
   blocked attempts separately. Listing or preview does not authorize a move, deletion, hosted import or upload.

#### Check retained release acceptance

Start a fresh reader at canonical main using the exact version and the release owner's saved ledger reference,
not the newest dated folder. Apply the same path checks as [run recovery](#read-a-run-after-source-retirement).
Follow the ledger to the frozen candidate and the exact independent Review and QA reports. Match repository,
version, candidate revision, verdicts and recorded digests; use the original evidence contract for older versions.
Check any claim of source retirement against the recorded cleanup result and current Git registrations. A release
branch removed from canonical main is not a removed worktree. The [release certification](../releasing.md#check-and-certify)
uses the final merge commit, which can differ from the accepted preparation candidate. Neither certifier output
nor a published tag substitutes for the independent reports. If a reference, identity or digest cannot be verified,
leave it in place and ask the release owner for the missing reference. Do not recreate the release source or
rerun certification to recover a link.

#### Rehearse the selected-batch procedure

Use a disposable batch with two entries and a neighboring reader. Record repository and owner references, exact
source/destination pairs, modes, SHA-256 file digests, empty directories and exclusions in a private manifest
outside both endpoints. Preserve an original citation and an exact old-to-new locator; do not rewrite the citation
or replace it with a symlink. For a real batch, also require explicit selection of those exact inactive paths.

- Immediately before each effect, recheck ownership, registrations, locks, both endpoints and their parent paths,
  file types, aliases and mounts. Compare exact, child and parent overlap with host handles and mounts of running
  **and stopped** containers, including bind-backed volumes. Unknown visibility or an active reader holds the
  item; a check that found no reader does not prove exclusivity. Recheck the manifest and destination vacancy
  after these observations. Changed bytes, modes, permissions or identity, collisions and uncertain state hold.
- Use a same-filesystem operation that refuses to overwrite the exact destination. Require an exclusive writer;
  the observations do not lock the paths. After each move, compare bytes and modes and resolve the original
  citation through the saved locator. Verify the neighbor is still usable.
- Interrupt after one move and recheck both endpoints against the manifest. A matching source with an absent
  destination is pending; an absent source with a matching destination is already moved. Both, neither, a
  mismatch or uncertain absence means stop. Retry only pending moves. Record the verified destination so the next
  inventory does not propose it again.
- Undo with the same checks and no-overwrite rule in reverse order. If an original path is occupied, hold rather
  than overwrite it. Verify the restored manifest and original citation, and repeat the read-only inventory.
  Report what actually moved and what stayed in place. No automatic migration, archive or prune.

## Focused PHP commands

Focused wrappers such as `./bin/exec`, `./bin/phpunit` and `./bin/deptrac` use the selected checkout's running
PHP service. Their first invocation without matching admission evidence follows the normal image build, PHP
version check and service startup. Later invocations reuse the service only while the Compose and local image
inputs, admission policy, tagged image and running container still match. Focused commands refuse symlinked
admission helpers or tooling configuration. The invoking checkout's `etc/local-tooling.json` must declare
`"setup": ["./bin/.php-admit"]`; the focused cold path always runs that PHP version check from the selected
checkout. The wrapper checks the checkout mount and runs the tool in the exact container it verified.
Deptrac runs both analyses in one invocation and skips the second when the first fails.

The private `focused-php` admission record is under the selected runtime path; it is not a build or release receipt. `./bin/build` does not write this focused admission record, and focused reuse does
not satisfy the full build gate. Focused reuse does not check for a newer upstream base image. To refresh the image
for an isolated checkout, run `./bin/up --worktree PATH`. If you also want a fresh full gate, run
`./bin/build --force`; a normal `./bin/build` can skip the image refresh on a cache hit. Local Docker and its
container contents must be trusted; this is not an image or container integrity monitor.

### Focused command runtime flow

Existing implementation at `de986aabc3233ee74e96ba1fb0d7b650551a71ea`. Arrows show execution order;
this view omits individual ownership checks and error messages. The full gate and Composer use a separate path.

```mermaid
flowchart TD
    Select["1. Select checkout and fingerprint inputs"] --> Match{"2. Do admission, image and running container match?"}
    Match -->|Yes, reuse| Exec["4. Execute in the exact verified container"]
    Match -->|No, prepare| Prepare["3. Build image, check PHP floor, start service and reverify"]
    Prepare -->|Success, record admission| Exec
    Prepare -->|Failure| Stop["Stop before running the tool"]
```

[`bin/runtime`](../../bin/runtime) selects the checkout. [`bin/.runtime-focused`](../../bin/.runtime-focused)
checks the inputs and container, calls [`bin/.php-admit`](../../bin/.php-admit) when preparation is needed,
and passes the verified container ID to `docker exec`.

## Two caches with different lifetimes

Docker's ordinary shared builder retains downloaded layers and build cache across worktrees. Lifecycle down
never runs a machine-wide prune, clears a shared builder or force-removes an immutable image ID. Isolated down
removes only reserved task image tags, project containers, private networks and disposable named volumes.
Main down preserves named data volumes. Unknown resource labels and foreign consumers, including stopped
containers, hold the affected teardown instead of being treated as disposable.

`bin/build` uses host `php -n` for its evidence worker when stable PHP 8.5.14 or later on the 8.5 line is
available. It runs with your user permissions. Otherwise it uses the prepared package PHP image in a one-shot
container with no Docker socket or network. If needed, prepare the image with `./bin/up --build-only` in main.
A local worker failure is reported without retrying in Docker.

For a sibling checkout, the evidence worker reads generated reports under `output/var/reports/` in its runtime
path. Main and legacy checkouts still use checkout-local `var/reports/`. The source-local build lock, reuse
pointer and native gate log retain their existing locations; save required proof to canonical `.runs/` before
retiring isolated source.

The host wrapper atomically creates `var/build.lock.d/` before choosing a worker. This serializes both
routes within the checkout, even when Docker and the host do not share file locks. PHP owns the hashes;
the host wrapper runs fresh offline planning validation, then preparation and the single gate on a miss. Symlink targets must resolve within the selected checkout and be
visible to the worker. The checkout-local `var/build.json` points to the full-gate receipt and log
under ignored `.runs/build/`. Reuse also requires `var/build.ready.d/`: the host creates it by renaming
its guard as the final step of a verified passing build. This single rename both confirms the pointer and
releases the lock. A pointer written before an interruption does not qualify, even after manual unlock.
A fresh gate clears the previous pointer and completion marker before running. Reuse requires identical
source, installed dependencies/lockfile, governing instructions and generated artifacts, plus unchanged
original evidence from the current PHP floor. Receipts from before the 8.5.14 floor do not qualify. Database
contents/schema/identity, containers, runtime tools and inherited environment values are not fingerprinted or
queried for cache reuse. The generated docs preview under `site/` and the
checkout-local Python environment under `etc/docs-site/.venv/` are excluded. Tracked files in either
location, documentation sources, docs tooling, configuration and lockfiles remain inputs. Creating the
generated Python environment does not invalidate an otherwise qualifying receipt.
Ordinary planning record Markdown is excluded from application inputs; planning conventions, agent
instructions, ADRs, templates and executable planning inputs remain covered. Symlink targets and bytes/modes are covered. Missing, changed or unreadable
evidence cannot qualify a hit.

The wrapper removes the guard when all build writers are known to have stopped, including after an ordinary
quality-check failure. The container records the quality exit status separately from the Docker client exit
in the current build's evidence directory. A successful Docker call and a valid completion record confirm that
the gate stopped. The evidence worker reports the check result separately from its own exit so a confirmed
failure such as exit 255 cannot be mistaken for a Docker worker transport error. A failed check keeps its
original exit status and log without writing a reuse pointer.
If the guard remains after interruption, timeout, or a Docker failure with uncertain effects, another build refuses to
start and prints an exact `rmdir` command. Use it only after verifying that the previous wrapper, evidence
worker (including any `fight-build-*` worker container for this checkout), and all preparation and gate
writers have stopped. If Docker's state cannot be checked, leave the guard in place. There is no automatic
unlock or Docker retry.

Before accepting a hit, the host rechecks which excluded paths Git tracks, and PHP fingerprints the inputs
again with that fresh list. A hit skips build preparation, including dependency installation/update and image
builds. With supported host PHP, a hit does not invoke Docker.
On a miss, configured preparation runs first and its resulting dependency contents become the gate inputs.
Planning validation, preparation and each Git snapshot have 30-minute host deadlines. If planning or preparation
times out, the wrapper reports it before waiting for the evidence worker, and the gate does not start. It closes
worker input, allows about two seconds for the host transport group to exit, then sends KILL to that local group
if it remains and waits about one more second for confirmation. The diagnostic names the group, its host PHP
or container transport (with container ID when known), and the retained guard. Local transport exit does
not prove the container stopped or that the Docker daemon made no changes. After an admitted image worker
exits normally, the wrapper checks the named worker in Docker before releasing the guard. It does not retry or clean up
Docker resources after a timeout.
An unavailable Git snapshot is not an empty tracked list. It prevents reuse, but does not stop the full gate.
Without a pre-gate fingerprint the result is not reusable. A failed gate keeps its exit without a final snapshot.
If a passing gate cannot be verified against its pre-gate fingerprint, the receipt records both the passing gate
and the failed verification; no success pointer is written.
A miss executes the entire existing gate and reports its reason and original exit. `--force` invalidates the
pointer before fresh execution; failures never publish a success. Changing Pi roles or recreating runtime
services does not invalidate an otherwise qualifying receipt. Old cache formats require one fresh build.
Report fresh planning separately from the named original application receipt; a cache hit does not provide
independent Review/QA acceptance or permit publication/merge by itself.

`locator.json` pins the source, project, Git registration and runtime path. It is not a second resource
inventory or a worker/PID admission ledger. Application boot never depends on `.runs/`.
Keep evidence while consumed; record final results in the existing work record/PR before retiring exact owned
scratch and generated output. Preserve unknown/unique data and unrelated sessions. No new TASK record is
required for this explicitly authorized rollout.

## Retire Docker before source

The single `bin/runtime finish` command below runs public `bin/down --worktree PATH` first. Repeating it uses
native Docker inventories; unavailable inventory is an error. Preserve the locator until source retirement.
Do not delete source with raw Git/rm, force Worktrunk or bypass its hooks.

After required independent acceptance, exact publication verification and durable outcome recording, run from
the canonical safe checkout:

```sh
./bin/runtime finish --worktree /absolute/registered/path   --outcome /absolute/surviving/outcome.md --published-oid FULL_OID   --pr https://github.com/OWNER/REPOSITORY/pull/NUMBER
```

The outcome must survive outside disposable source and runtime. Finish invokes down first, then checks the exact
live PR, branch and published OID. For each path, finish checks filesystem protections and revalidates ownership
before observing host consumers and then taking a fresh Docker inventory. It probes processes only in containers with
overlapping parent mounts. For local bind-backed volumes, it uses the mounted subdirectory at the actual container
destination. If that mapping is unknown and the backing path may overlap, finish holds removal.
A running or stopped peer with a deleted bind path does not block cleanup if a resolved ancestor and the
confirmed missing components place it outside the candidate. The host resolves the existing ancestor's on-disk
spelling before appending missing components, so equivalent paths are compared without lowercasing names.
The same rule applies to the backing path of a bind-backed volume. An unreadable ancestor, unresolved link or
non-directory component is not proof of absence.
Direct binds, active or unknown readers, incomplete visibility, dirty source and protected filesystem entries hold
removal. Finish checks source before invoking Worktrunk; the blocking hook repeats the source check after its own
Docker down. Once source is absent, finish verifies proof again and checks each remaining runtime path before removing
it. After host and Docker observation, finish rechecks the exact local Git and retirement identity before
removing the path or releasing the blocking hook. Remote proof, recursive filesystem checks and dirty-source
checks stay ahead of the consumer observations. These checks are not atomic: activity or identity can still
change after the final observation.
All ignored files inside the delivered task checkout are disposable, including dependency installs and
build output. Save anything needed for delivery in the PR or surviving outcome before running finish. It rechecks effective
pre/post-remove hooks in both canonical and target contexts. The pre-remove hook must be absent in both or match
the exact repository hook in `.config/wt.toml` in both. Unknown or changed hooks retain source without suppressing Docker down.
Native per-invocation consent never persists trust or skips a hook. A canonical checkout missing the supported
`bin/down` must adopt it through normal delivery before removal; do not patch an active main checkout to
circumvent that hold.

Parent-mount and host source-consumer probes have 60-second deadlines. Foreground Worktrunk removal has a
120-second deadline; native lifecycle commands and inventories have a 30-minute limit. Nested `bin/down`
commands, including the admitted pre-remove hook, stay in the process group governed by the outer deadline.
The watchdog stops that group on timeout. This does not prove that the Docker daemon made no changes.
Reobserve source, registration, ref and runtime before another removal attempt; never retry blindly.

An open PR qualifies once it is ready for review and its exact head is published. Check status
does not affect cleanup. A verified merged PR also qualifies.
Finish uses Worktrunk's ordinary non-forced removal. It checks whether the exact local ref was deleted or
retained as unmerged, and verifies the resulting OID. The remote PR head survives. After an interruption or hold,
keep the original command arguments and outcome file outside disposable source and runtime. From canonical main,
run `./bin/runtime inspect --worktree /absolute/original/path` and match the observed project, runtime, locator
and any surviving Git registration to the original evidence. Verify Docker through a fresh inventory, including
stopped containers, and verify source, local ref, runtime and generated config separately. If the hold can be cleared
and the identity still matches, rerun the same `finish` command. If source is already absent, the surviving locator
must match the original retirement proof before any remaining runtime can be removed. If proof is missing, retain
remaining resources and record what could not be verified. Repeating after full retirement only observes absence
at that original path; do not redirect through a surviving ref.

For a disposable local fixture only, use `--fixture` instead of `--pr`. The branch must be named
`fixture/task-NNNNN-<slug>`. Pass `--outcome` a JSON object in canonical `.runs/tasks/TASK-NNNNN/runs/`
containing the exact `path`, `project`, `runtime`, full `ref` (`refs/heads/...`) and `oid` observed for the owned
fixture. Use the same full OID with `--published-oid`. Fixture proof replaces only live publication verification;
it does not bypass Docker, consumer, Git, hook or postcondition checks and must not be used for delivered work.

### Isolated runtime and retirement flow

Existing TASK-00251 implementation. Arrows show execution or data flow, not dependencies. Failed proof, identity
or consumer checks stop the pending removal; the view omits individual checks, timeouts and local ref outcomes.

```mermaid
flowchart TD
    Git["Exact Git registration and runtime locator"] --> Select["bin/runtime selects source and private runtime"]
    Select -->|Prepare| Compose["Compose binds source and runtime output leaves separately"]
    Select -->|Finish or exact-path retry| Proof["Docker down, then exact publication or fixture proof"]
    Proof --> Source{"Original source still registered?"}
    Source -->|Yes| Guard["Check consumers before Worktrunk, and again after hook down when present"]
    Guard --> Remove["Non-forced Worktrunk source removal"]
    Source -->|No, use surviving locator| State["Verify Git and Docker postconditions, then refresh proof"]
    Remove --> State
    State --> Runtime["Check consumers at each runtime path, remove it and verify absence"]
```

[`bin/.runtime-native`](../../bin/.runtime-native) selects the exact paths and composes the mounts.
[`bin/.runtime-finish`](../../bin/.runtime-finish) owns proof, the blocking consumer check and exact-path retry.
The retry can still need a separate native local-ref check before final runtime removal.

## macOS Docker Desktop retained-handle workaround

This host uses **Apple Virtualization framework / gRPC FUSE** as an explicitly approved local workaround
(TASK-00183, John, 2026-11-16). Leave that selection enabled. Docker documents both AVF sharing choices in
[Desktop settings](https://docs.docker.com/desktop/settings-and-maintenance/settings/); this is not a Docker
promise of per-task descriptor release. The qualified environment was macOS 26.6.2 on Apple Silicon,
Desktop 4.99.0 / Engine 29.9.3 and Worktrunk 0.81.0. Other hosts/backends need their own qualification.

Backend maintenance is separate from task cleanup. On a separately authorized host, inspect workloads and
record the current backend, container IDs/running intent and storage/resource identities first. Use supported
Desktop Settings → General → File sharing implementation → gRPC FUSE, retaining the existing AVF selection,
then the required normal Apply & Restart Engine. That interrupts shared services. Verify settled saved Settings,
matching startup backend, engine availability and preservation afterward; retain originally stopped containers
and other settings/data. Do not repeat this already completed host change, auto-toggle backends, edit private
settings or restart shared Docker to recover ordinary cleanup. A different backend/virtualization transition
requires its own exact authority.

Under VirtioFS, unchanged-byte atomic replacement reproduced a write-capable VM descriptor surviving task down.
Under gRPC FUSE, three same-path atomic-replacement cycles completed normal guarded retirement, but one separate
post-down check held on an unqualified `com.docker.backend` directory reader before a later fresh removal passed.
No write-capable descriptor was sampled in those cycles; this does **not** guarantee immediate release or prevent
all future retention. Mixed upstream reports also preclude a universal fix claim
([#168](https://github.com/docker/desktop-feedback/issues/168),
[#218](https://github.com/docker/desktop-feedback/issues/218)).

Keep the single Docker-first retirement procedure above and every source/ref/data/hook check. After a hold,
retain source, registration and locator. Reobserve successful all-container inventory (including stopped/parent
binds), host cwd/readers/writers and exact Git/private-output/hook identity. Only qualified changed conditions
permit another normal retirement at the **original absolute path**; recheck same-path reuse as new identity.
Unknown/writable handles or incomplete visibility still hold. Elapsed time, stable bytes and a prior success are
not admission. No blind retry loop, retry queue, forced removal, writer exemption or routine shared restart.
If conditions remain unqualified, report the exact consumer/visibility prerequisite to its owner and stop.

TASK-00183 verified the shared guard on this backend. TASK-00201 moved local host operations to the wrappers;
no new supplier assent or supported per-export release contract is claimed. The old Python-only runtime-free
fixture entrypoint had no repository caller and was removed. This repository's registered application worktrees
still use the Docker-first retirement path above.

## Local QA

Use the isolated Docker environment and the focused or full project gate above for library QA.
Browser HTTPS is supplied by the framework checkout that hosts the library. Keep that application's
runtime and this repository's test services in their respective Compose projects.

## Maintainer ownership

`etc/local-tooling.json` binds local runtime setup, the gate and artifact paths. Update it whenever
those contracts change. `bin/runtime` and its `.runtime-*` files own native selection, Docker, publication and
source removal. The previous Python guards were adopted from Fight Agent OS `scripts/resource_lifecycle` at
`cbdf91562b2a5a8afb1c67cb83f24891f52015c5` (2026-11-02); the current local wrappers preserve that ownership
boundary without depending on the provider at runtime. `bin/build` owns host orchestration and
[`scripts/build_cache.php`](../../scripts/build_cache.php) owns filesystem evidence. Qualify guard changes
explicitly; no private-path dependency, symlink or automatic synchronization is installed.

### Host build and lifecycle flow

Existing build flow at `b76c93abcc98357d2ac752226be83ab69870b2a3`. Arrows show execution order;
branch labels show the outcome that takes each path. This view omits failure exits, transport deadlines, shutdown
checks and fingerprint details.

```mermaid
flowchart TD
    Start["bin/build: acquire checkout guard"] --> PHP{"Supported host PHP?"}
    PHP -->|Yes| Host["Start evidence worker with host php -n"]
    PHP -->|No| Image["Start evidence worker in prepared image"]
    Host --> Plan["bin/planning-check: validate planning"]
    Image --> Plan
    Plan --> Evidence{"Worker confirms evidence after fresh Git snapshot?"}
    Evidence -->|Hit| Reuse["Reuse original application result"]
    Evidence -->|Miss or --force| Prepare["bin/.build-prepare: prepare Docker runtime"]
    Prepare --> Gate["bin/.build-full: run full gate once"]
```

At this revision, [`bin/build` acquires the guard before starting either worker](https://github.com/johnnickell/fight-access-control/blob/b76c93abcc98357d2ac752226be83ab69870b2a3/bin/build#L42-L116).
Once the worker requests planning, [the host validates planning and drives the evidence check or full gate](https://github.com/johnnickell/fight-access-control/blob/b76c93abcc98357d2ac752226be83ab69870b2a3/bin/build#L181-L223).

[`bin/build`](../../bin/build) requests evidence from the PHP worker, runs planning, and rechecks Git
membership before confirming a hit. [`bin/runtime`](../../bin/runtime) and the host `.runtime-*` helpers
own checkout selection, Docker teardown and guarded source removal. The PHP worker does not call Docker or Git.

Validate these tools directly with native Compose/Worktrunk and normal gates, outside product test suites.

AccessControl retains its stable PHP 8.5 security floor (minimum 8.5.14). Preparation refreshes the image and
checks the actual PHP version without a source mount before package work. An unavailable refresh or unsupported
PHP stops preparation. Ordinary gate preparation retains `composer update`; `--latest` remains accepted. The
library owns a CLI tooling service and requires no HTTP stack or application database.

Local development builds set native `BUILDX_NO_DEFAULT_ATTESTATIONS=1` for the build command so cached executable layers retain a stable immutable image identity instead of a timestamped attestation index. Release/publication commands retain their own policy. This does not permit publishing local images.

Use `./bin/runtime docker ps` to list all selected-checkout containers and their published ports, including plain-run tool previews. `docker compose ps` lists Compose services only.
