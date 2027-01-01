# Buurtpreventie

The plan lives in docs/plans/plan.md and takes precedence. Read it before every phase.

## Language and naming

- Code, API, MCP tools, database and commit messages: English.
- All folder and file names: English, also under docs/ (docs/admin-guide/, not docs/beheer/).
- AGENTS.md and CLAUDE.md: English.
- README and .github/CONTRIBUTING.md: English, with a short Dutch summary. docs/, CHANGELOG.md and SECURITY.md: English,
  except docs/glossary.md (Dutch terms and their code names) and the Dutch plans
  (docs/plans/). UI texts: nl and en, through translation files.
- Domain terms follow docs/glossary.md (loopronde = Round, loopmaatje = buddy, ...).
- Every text (comments, test names, messages, docs, UI texts) follows docs/writing.md: UK English
  with US spelling for code vocabulary, no narrative, Dutch user texts at B1.
- Code follows docs/code-style.md: final (readonly) classes, native types, named arguments for
  literal flags, early return; composer check enforces the rest. Symfony recipe files
  (src/Kernel.php, public/index.php, config/preload.php, config/bundles.php, tests/bootstrap.php) stay as shipped.

## Structure

- Modules sit directly under src/, each with Domain/, UseCase/<Name>/ and Infrastructure/.
  Shared/ is not a module.
- Per use case: <Name>.php (input), <Name>Handler.php, <Name>Output.php (no entities),
  <Name>Controller.php (REST), <Name>Tool.php (MCP); only input and handler are mandatory.
  New use case: symfony console app:make:use-case <Module> <Name>.
- Domain knows nothing about HTTP or MCP. Controllers and tools only call the handler
  in their own folder. Modules use each other only through use cases or interfaces
  in Shared\Domain.
- The frontend lives only in frontend/ and talks only to /api/v1.
  Twig is used only for emails and the installer.
- PHPat rules must not fail; their messages point to docs/architecture.md.

## Definition of done for every task

- Tests first, all green; PHPStan, PHPat and Mago clean; no new deprecations.
  Tests follow Arrange-Act-Assert, check one behaviour each, carry #[Test] with a snake_case
  sentence (it_… for the class under test), never depend on another test, and stay in memory
  unless grouped integration, functional or database (docs/testing.md).
- While working, run only the tests a change touches, plus the cross-cutting ones it reaches: HttpMatrixTest
  for a route or Voter, the OpenAPI tests for an endpoint, ArchitectureRulesTest and ModuleStructureTest for a
  new class or folder.
- Run the full symfony composer check once before calling a task done, locally and not only in CI, and report
  any check that did not run.
- Every write action = audit entry + Voter + a row in the matrix test.
- New texts in nl and en; screens checked with keyboard only and on a narrow screen.
- Fixtures and glossary updated when the model changed.
- docs/ updated where behaviour or administration changed, plus a line in CHANGELOG.md.

## Data and secrets

- Only made-up sample data (symfony console app:fixtures:load demo).
  Never real personal data in the repo, in tests or in fixtures.
- Every session on the machine shares the development database buurtpreventie: only one session at a time loads
  sample data into it or runs the app against it, Hurl included.
- Never commit secrets; they belong in .env.local or shared/.env.local.
- The committed .env, .env.dev and .env.test are public and hold no secrets: agents may read and
  edit them. .env.local, .env.*.local and shared/.env.local hold secrets: never read or commit them.
- An exploitable defect that is not yet fixed is never described in the repository (code comments, docs, CHANGELOG,
  commit or pull request text) until its patch release is out; it lives in the private security advisory. An
  accepted risk is not a defect: it goes under Not wanted in docs/threat-model.md.

## Way of working

- Work on a feature/<short-name> branch from develop (bugfix/<short-name> for a bug fix), in small
  commits, and merge it back into develop through a pull request, always as a squash merge: one commit per pull request,
  with the pull request title and description as its message. That title is a Conventional Commit, `type(scope): summary` in
  English, the scope a module in lower case and optional (`feat(identity): reject guessable passwords`,
  `docs: add phase 0 task plan`); the workflow pull-request-title.yml checks it.
- A pull request into develop opens as a draft, without auto-merge; review comments become new commits on its branch.
  Off draft means approved: only the maintainer marks it ready, or tells an agent to merge it. Then turn on auto-merge
  (gh pr merge <number> --squash --auto), which waits for the required checks and not for a review.
  Dependabot is the exception: dependabot-automerge.yml decides which of its updates merge by themselves.
- A branch for a GitHub issue starts its short name with the issue number, as GitHub names it
  (feature/26-<short-name>, bugfix/26-<short-name>, hotfix/26-<short-name>). Its pull request description carries
  "Fixes #26", which closes the issue on the merge. The squash commit holds that description under the title.
- main only holds released versions: a release is develop merged into main (a merge commit, never a
  squash, so main keeps the commits of develop) with a tag vX.Y.Z. Urgent fixes go through hotfix/<short-name> from main, back into main and develop.
- ../buurtpreventie-legacy is the old repository (MIT): read only, never change it.
- Per phase, first write a task plan in docs/plans/phase-<n>.md and wait for approval.
- Ask first before: adding a dependency, an irreversible schema change, a push to a pull request that is off draft,
  or a release. Pushing a working branch and opening its draft pull request need no question; never force-push, and
  never push to develop or main.

## Commands

- Minimum PHP is the `require.php` in composer.json: the oldest release without a known critical
  vulnerability, raised with each new one; CI runs on 8.4.
- Install: composer install
- Database (development): docker compose up -d --wait; run console commands as symfony console,
  which takes DATABASE_URL from the container.
- Start: symfony server:start -d (in the background), or php -S localhost:8000 -t public; check
  /api/v1/health.
- Test: composer test (all; database tests skip), symfony composer test (all, with the database),
  composer test:unit (in-memory unit tests only), composer test:coverage (coverage per class in
  var/coverage/coverage.txt; needs pcov or Xdebug)
- The CI job `checks`: composer check (validate, audit, container and YAML lint, deprecations, Mago
  format, lint and analyze, Rector dry run, PHPStan level max with PHPat, PHPUnit). The database jobs, the browser
  tests and the Opengrep security scan are CI jobs of their own (docs/testing.md).
- Browser tests: symfony run npm run test:chromium in tests/browser, with the database and Mailpit running
  (docs/testing.md, Browser tests).
- API description: composer openapi builds src/Maintenance/Infrastructure/ApiDescription/openapi.json, which the app
  serves; run it after a change to a route, input or output and commit the file.
- Fix style: composer fix (Rector, then Mago lint fixes and Mago format).
- Single tools: vendor/bin/phpstan analyse, vendor/bin/mago format --dry-run, vendor/bin/mago lint,
  vendor/bin/mago analyze,
  vendor/bin/rector process --dry-run. PHPStan reads var/cache/dev: run symfony console cache:warmup first.
- Load fixtures: symfony console app:fixtures:load demo|test|edge (empties the database first; dev and test only).
- Check the audit chain: symfony console app:audit:verify (exit code 1 when an entry was changed, removed or inserted).
- MCP over STDIO: MCP_TOKEN=<API token> symfony console mcp:server (with mcpAccess on).
- Database tests only: symfony php vendor/bin/phpunit --group database.
