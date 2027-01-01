# Contributing

Fight AccessControl is in public-source incubation. Contributions are welcome through reviewed pull requests
that follow this repository's planning, architecture, quality, and Git Flow contracts. Contributions are
provided under the repository's [MIT License](LICENSE).

## Before changing code

Start with [AGENTS.md](AGENTS.md) and its routing entry; [CLAUDE.md](CLAUDE.md) forwards to the same authority.
For execution, read the selected accepted TASK and its blockers under [planning/](planning/README.md), then
inspect current source and follow the relevant standards and guides linked from `AGENTS.md`. The project
profile is a reference for local bindings and exceptions, not a required first read.

With optional Fight Agent OS/Pi tooling, `/skill:next` recommends and stops; explicitly invoke
`/skill:build TASK-NNNNN` for the selected approved TASK, substituting its actual ID. Build coordinates work,
independent review, QA and open-PR delivery without another approval for already delegated effects. Use
`/skill:work TASK-NNNNN` only for implementation alone. Follow the
[workflow binding](planning/agents/project-profile.md#agent-os-workflow-binding) and
[state-specific continuations](planning/CONVENTIONS.md#workflow-continuations); no private tooling is required
for contributors following the local standards directly.

Use Git Flow:

- `main` is the stable production line.
- `develop` integrates completed work.
- `feature/task-NNNNN-<slug>` branches from `develop` and returns through review; preserve an authorized existing TASK branch.
- Never commit feature work directly to `develop` or `main`.

Managed Build or Work defaults to registered isolation. Honor an explicit registered checkout (including main
only if explicitly selected) and resume the exact existing run rather than allocating again. Follow
[Delivery](docs/engineering/standards/Delivery.md#worktree-and-resource-ownership) to verify ownership and
conflicts, record intended ownership before allocation and record actual PR/resource identities as they exist.
Do not fall back to main. Save logs and handoffs in the [canonical ignored run](docs/engineering/LOCAL_TOOLING.md#run-evidence-and-recovery),
not in disposable source or the commit. Preserve unrelated changes; do not copy consumer implementations here.

## Package PHP runtime

Use [Local Tooling](docs/engineering/LOCAL_TOOLING.md#focused-php-commands) for managed TASKs and
[standalone setup](docs/engineering/LOCAL_TOOLING.md#standalone-contributor-setup) for an independent clone.
Managed TASKs use the [check selector](docs/engineering/LOCAL_TOOLING.md#select-and-run-checks).
Package CLI evidence does not qualify a consumer's web runtime; consumers assess and update their own runtime
and restart services through their own procedures.

## Consumer documentation site

Run `./bin/docs-build` with [uv](https://docs.astral.sh/uv/) and Python 3.12. uv uses the locked dependencies in
`etc/docs-site/uv.lock`; it can download Python if needed. Docker and Composer are not needed for the site.
The command checks navigation, local links and anchors through a strict MkDocs build. On success it prints the
absolute path to a new static artifact under ignored `site/`. To preview, serve that directory locally:

```bash
site_dir=$(./bin/docs-build) && python3 -m http.server --bind 127.0.0.1 --directory "$site_dir" 8000
```

Open `http://127.0.0.1:8000/`. On failure, the command exits nonzero without returning an artifact path or
replacing an earlier successful artifact. The site command never deploys. Keep navigation in `mkdocs.yml` aligned
with the allowlist in `etc/docs-site/consumer_files.py`: publish only consumer pages and the assets they need. Repository guides, release procedures,
engineering standards, planning and evidence are not part of the site artifact. Run `./bin/documentation-check`
separately for repository Markdown links.

The **Consumer docs** Actions workflow runs this build when the package lane is selected. A push to `main`
with that lane selected also uploads the successful build and deploys that artifact to GitHub Pages. Pull requests and `develop` do not deploy. If the
build, upload, or deployment fails, check the failed job in Actions; a failed run does not replace the last
successful site.

At delivery, ask the authorized repository owner to confirm that Pages uses **GitHub Actions** as its source,
that the `github-pages` environment allows deployment from `main`, and that the intended readers can access the
site. After changes reach `main` through the existing authorized merge process, match the successful Actions run
and Pages deployment to the exact `main` commit and open the URL reported by the deployment. The
[public consumer docs](https://johnnickell.github.io/fight-access-control/) show the last successful deployment;
use the [repository docs](docs/index.md) for the current checkout. The workflow does not change repository settings
or branch policy.

Put integration summaries and entry points in the consumer pages. Put detailed behavior in the guide for the
owning capability and link to it from the site rather than copying it. Use the [project profile](planning/agents/project-profile.md)
for current package and engineering rules, the [release runbook](docs/releasing.md) for release preparation, and
planning records for approved decisions and acceptance. Cite superseded material at its original commit instead
of keeping a second set of guides. When removing or merging a page, check inbound links and preserve the referenced
section or link to its historical snapshot, as appropriate.

## Quality and review

Managed TASKs use the repository-owned wrappers and Testing's [receipt and reuse rules](docs/engineering/standards/Testing.md#local-proof-and-private-repositories).
Independent clones run the same complete `./bin/quality` gate and provide [standalone proof](docs/engineering/standards/Testing.md#standalone-contributor-proof).
Follow Testing for [gate selection](docs/engineering/standards/Testing.md#gate-boundaries) and
[hosted checks](docs/engineering/standards/Testing.md#hosted-checks).

For type-contract work, run `./bin/type-contracts` during iteration and follow the
[fixture guide](docs/type-contracts.md) to register exact positive inference and expected-negative diagnostics.
`bin/quality` requires these product contracts; qualify changes to the runner separately with
`./bin/exec php scripts/qualify_type_contracts.php`, outside default PHPUnit and production coverage.
Representative fixtures do not establish whole-library correctness or qualify missing Common dispatch/Event APIs.

Coding style composes Fight Common's published PHPCS ruleset through [phpcs.xml](phpcs.xml), with the
repository's documented exclusions and extensions. It covers the package's required strict types, layout,
naming, spacing, arrays, and documentation checks; do not copy Fight Common sniffs into this repository.

Production declaration/contract changes also reconcile the required [structural ownership inventory](docs/engineering/contract-inventory.md).
Its compact fingerprints run in `bin/quality`; detailed candidate evidence stays ignored and pending semantic judgments
remain with the existing correction owners. Qualify changes to the inventory tool separately from product PHPUnit.

Keep Domain/Application framework-neutral with dependency direction `Adapter → Application → Domain`.
The approved capability-first optional Adapter boundary has [PSR-15 Permission admission](docs/http-permission-admission.md)
with Slim/Yii 3 qualification. Include adapters in normal style/static-analysis/architecture tests and exact coverage;
keep native dependencies optional and registration explicit. Do not add framework integration, persistence or other
capabilities outside the active TASK. Report security concerns using [SECURITY.md](SECURITY.md), never through a public issue.

Follow [Delivery's authority rules](docs/engineering/standards/Delivery.md#workflow-authority) before commits,
publication or other external effects. Use the [release runbook](docs/releasing.md) only for separately
authorized library releases; never globally replace historical version references.
