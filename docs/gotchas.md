# Gotchas

Things that are not obvious and cost time when you do not know them.

## PHP version

- **A PHP minimum that moves up.** `require.php` in `composer.json` holds the oldest PHP release of each
  line without a known critical vulnerability, and rises with each new one. `vendor/composer/platform_check.php`
  stops the app below the lowest of them with "Your Composer dependencies require a PHP version >= …", and
  `PhpRequirement` on an old release of a newer line with "The app needs PHP … or later".
  The fix is upgrading PHP, never lowering the requirement.
- **PHP 8.4 as the target, whatever PHP runs the tools.** `config.platform.php` is the minimum 8.4, so
  Composer picks packages that run on 8.4 even under a newer PHP. PHPStan checks with
  `phpVersion: 80400` that the code uses no syntax newer than 8.4. CI runs on 8.4.

## PHPUnit

- **The memory limit comes from `phpunit.dist.xml`.** The whole suite in one process needs more than PHP's default, so
  the file sets 512 MB, which also overrules a `-d memory_limit` on the command line.
- **The test bundle hides its transaction from the ORM.** A locking read (`LockMode::PESSIMISTIC_WRITE`, such as the
  lock on the head of an audit chain) then throws "An open transaction is required"; a test that locks opens a
  transaction on the connection first, which the test bundle rolls back with the rest.

## PHPStan

- **PHPStan reads the Symfony container from `var/cache/dev/`.** After a new service or a config
  change, run `symfony console cache:warmup` first; `composer check` does that itself.
- **Symfony generates `config/reference.php`** on every cache warm-up, with different contents per
  environment (`dev` adds `when@dev` blocks). It only helps autocompletion of PHP config, so it stays
  out of Git and out of PHPStan, Mago and Rector.

## Mago

- **The Composer package downloads the Mago binary** for the platform on first use, from the Mago
  releases on GitHub. Without network access on a fresh install, the Mago checks cannot run. CI puts a verified binary
  in place first ([ADR 0004](adr/0004-supply-chain-protection.md)).
- **Recipe files stay as shipped**, and most tools skip them; see
  [code-style.md](code-style.md#symfony-recipe-files).
- **`composer check` fails on every issue of `mago lint`, notes included**: an empty `catch` block, `?:`, a method with a high
  Halstead difficulty or a class with too many branches or methods. Catch into a variable and assert on it, write
  `false === $x ? [] : $x`, and split a method or a test class rather than silence the rule.
- **Global functions and constants are written fully qualified**: `\sprintf()`, `\PHP_BINARY`. Mago
  fails the check on an unqualified call, because PHP first looks for the name in the current
  namespace.

## Rector

- **A handler keeps its input parameter, even while the input is empty.** Rector would remove an
  unused parameter; `rector.php` skips that rule for `src/*/UseCase/*`, because REST and MCP pass the
  same input.
- **Rector cannot read a property on a `match` expression** (`match (...) { ... }->property`); put the `match` in a
  variable first.
- **The Rector cache can hide a finding.** Rector caches its result per file and only throws the cache
  away when that file, its configuration or the Symfony container XML (`var/cache/dev/...Container.xml`)
  changes. A rule that newly applies because of a change elsewhere stays silent until then. When a
  result looks too clean, run `vendor/bin/rector process --dry-run --clear-cache`.

## Doctrine

- **A refreshed entity cannot hold a readonly object.** Doctrine sets a readonly property only to the value it has, and
  compares objects by identity: a `Uuid` or `DateTimeImmutable` read back is another object, so the refresh fails with
  "Attempting to change readonly property". A query with `Query::HINT_REFRESH`, such as
  `RoundRepository::getForUpdate()`, refreshes the round and its walkers, so `Round` and `Participation` keep writable
  properties. `find()` with a lock mode refreshes too, so `Member`, which `MemberRepository::getForUpdate()` locks,
  keeps a writable id, `Account`, which `AccountRepository::ofMemberForUpdate()` locks, both of its ids, and
  `LoginChallenge`, which `LoginChallengeRepository::forUpdate()` locks, its dates.
- **An entity loaded only when read cannot have a readonly id.** A `ManyToOne` target, such as the meeting point
  of a round or the outcome of a report, is a lazy object that already holds its id; loading it sets the id again
  as a new `Uuid` object with the same value, and a readonly property accepts only the identical object. `MeetingPoint` and `Outcome` keep a writable id.
  Only a test that clears the entity manager before reading the relation sees it.
- **A refresh with a lock throws away what is not flushed.** `refresh($entity, LockMode::PESSIMISTIC_WRITE)` reads
  the row and overwrites the managed entity; a change made earlier in the same transaction but not yet flushed is
  gone. The audit chain flushes the head after each entry for that reason, or two entries in one transaction would
  take the same position.
- **A failed flush closes the entity manager.** After a unique index refuses a row, the entity manager
  accepts no further query; a repository that needs to know which row holds the value reads it through
  the connection. `DoctrineTransaction` resets the manager for the next use case.

## Database

- **`bin/console` does not see the database container.** Only the Symfony CLI reads the port
  Docker picked and sets `DATABASE_URL`, so run console commands as `symfony console`. A fixed
  `DATABASE_URL` in `.env.local` breaks when the container gets a new port after a restart.
- **Creating or dropping a database needs `serverVersion`.** `doctrine:database:create` and `drop` ask for
  the platform first; without `serverVersion` in `DATABASE_URL`, DBAL connects to the named database to
  read the version, and fails with "Unknown database" while it does not exist. The Symfony CLI adds
  the version locally and CI sets it per image. On a server, leave it out, as
  [configuration.md](configuration.md) explains.
- **Docker Compose reads `.env`, not `.env.local`,** for the variables in `compose.yaml`. Override
  them in the shell, never in the committed `.env`.
- **InnoDB fixes the snapshot at the first plain read.** In `REPEATABLE READ`, the default, every plain
  `SELECT` in a transaction sees the data as it was at the first one. A count after an earlier read
  misses a row another transaction committed in the meantime, even after taking a lock. Count with a
  locking read (`FOR UPDATE`), which always sees the latest commit; see
  [ADR 0005](adr/0005-database-approach.md). A missing row needs one too: the head of the audit chain `logins` is made
  at the first login, and a plain read after the wait would make it twice.
- **A locking read without an index locks every row it reads.** `FOR UPDATE` locks the rows InnoDB
  scans, not only the rows that match. The member roles have no index, so
  `MemberRepository::activeAdminsForUpdate()` locks every member row until the transaction ends.

## Symfony

- **`DEFAULT_URI`** has a default in `config/services.yaml` (`http://localhost`). Without it,
  `cache:clear` fails with "Environment variable not found". Set the real base URL in `.env.local`.
- **`AUDIT_SECRET` has no default.** Without it every write fails with "Environment variable not found:
  AUDIT_SECRET", as no audit entry can be signed; add it to `.env.local` once, as for `APP_SECRET`.
- **The Symfony CLI sets `DEFAULT_URI` and `MAILER_DSN`** when it runs a command, also for tests: its local domain
  and Mailpit. The test environment pins the mailer to `null://null`, and a test that checks a link sets the base
  address itself.
- **A kernel without debug does not check its cache.** With `APP_DEBUG=0` the kernel keeps using the
  container in `var/cache/<env>/`, however much the code changed since. An outdated container in
  `var/cache/test/` can refuse every voter attribute, so every handler throws `AccessDenied`. Clear it with
  `symfony console cache:clear --env=test` after pulling changes to services or voters.
- **From Symfony 8.2, `CachePoolPass` restores every pool of `framework.cache.pools` as configured.** It runs
  before optimization at priority 32, so a compiler pass that replaces a configured pool runs below that priority, or
  its replacement is lost without an error.
- **`bin/console debug:container --deprecations` always exits with code 0.** `composer deprecations`
  therefore checks the text of its output.
- **`zircote/swagger-php` stays below 7.** NelmioApiDocBundle extends `OpenApi\Generator`, which swagger-php 7
  deprecates, so `composer deprecations` fails on 7. The `conflict` entry in `composer.json` holds the 6 line,
  which still gets releases; drop it once Nelmio builds on `OpenApi\Builder`.
- **Nelmio adds request bodies and query parameters in swagger-php processors**, after every describer. A describer
  therefore sees no input; `ProblemResponsesProcessor` is a processor for that reason.
- **Nelmio does not read the output of a controller** that returns a `JsonResponse`: the spec lists no success
  answer unless the controller carries an `#[OA\Response]`, which every controller in the spec does.
- **Nelmio does not read array shapes** (`list<array{id: string, ...}>`) from a docblock: such a list is an object
  with free properties in the spec. Name the fields with `#[OA\Property(items: new OA\Items(...))]` on the output
  property; `OpenApiSchemasTest` fails on an object in an answer without them. `additionalProperties: false` there makes
  Nelmio fail, so the spec keeps the free properties as well.
- **Nelmio finds a response by its status with `===`**: an `#[OA\Response]` carries an integer, a lookup by
  `'404'` misses it and adds a second 404. `ProblemResponsesProcessor` looks for the documented answer itself.
- **`#[MapQueryString]` answers a validation failure with 404** unless the controller sets
  `validationFailedStatusCode: 422`, as every controller here does.
- **A `+` in a query string reads as a space**, so `?from=2026-11-16T00:00:00+01:00` fails validation. A client sends
  `%2B` or an offset `Z`.
- **A route parameter does not reach `#[JsonBody]`.** For an id in the path, the controller fills the id of
  the input with the serializer context `default_constructor_arguments` (`JsonBody::ID_FROM_PATH`) and replaces it with
  the one from the path. The property carries `#[Ignore]`, so a body that names the id gets 422.
- **`allow_extra_attributes => false` alone answers an unknown field with 500**: the framework does not turn the
  `ExtraAttributesException` of the serializer into an answer. `UnknownFields` makes it a 422 with violations.

## MCP

- **Every pattern under `registry` in `config/packages/mcp.yaml` must match a service** with an MCP attribute, or
  the container fails to build.
- **A listener on an event of the SDK cannot refuse a call**: an exception there escapes the transport as a 500. A
  check per tool belongs in a reference handler, as `ScopedReferenceHandler` does.
- **The SDK publishes a nullable parameter as a type list** (`["null", "string"]`). That is valid JSON Schema, but a
  client with one type per property rejects it; `#[Schema(type: 'string')]` on the parameter gives one type.
- **The SDK checks the arguments against the input schema before any reference handler**: a missing argument is a
  JSON-RPC error (`-32602`), not a tool result with a problem.
- **`ping` does not exist in revision `2026-07-28`**, and a request of that revision needs
  `io.modelcontextprotocol/clientCapabilities` in its `_meta`. A test by hand sends `tools/list` with both.
- **An environment variable in a service argument must stay in use**: a test kernel that replaces the argument of
  `mcp.server.buurtpreventie.middleware_factory` outright gets "Environment variables … are never used", so
  `InMemoryServices` keeps the variable next to `example.org`.

