# Testing

## Layout

`tests/` mirrors `src/`: the tests for `src/Maintenance/UseCase/CheckHealth/` live in
`tests/Maintenance/UseCase/CheckHealth/`. In addition:

| Folder | What |
| --- | --- |
| `tests/Architecture/` | The PHPat rules, the test that proves they fire, the folder layout test, the camelCase test for the keys of the outputs, and the test that every linked section of `architecture.md` exists |
| `tests/Architecture/Fixtures/` | Deliberate violations; outside the regular PHPStan run and the autoloader |
| `tests/<Module>/Fake/` | In-memory repositories and other small fakes of the interfaces in `Domain`, for the handler tests |
| `tests/Shared/Fake/` | Fakes of the interfaces in `Shared\Domain`: transaction, execution context, acting member, authorization, audit trail, notifier, member directory, member names, round directory, recent authentication, deferral |
| `tests/Support/` | `ApiTestCase` and `InMemoryKernel` for endpoint tests without a database, and the probe controllers of the in-memory kernel |
| `tests/Database/` | The PHPUnit extension that builds the test database before the database tests |
| `tests/Dependencies/` | Every Symfony component in `composer.json` and `composer.lock` is on the release line in `extra.symfony.require` (7.4 LTS); the Dependabot and Composer cooldowns stay at their minimums without exemptions; the PHP requirement leaves out the releases with a known critical vulnerability on every release line |
| `tests/Tools/` | The development tools in `tools/`, such as the Opengrep version choice |
| `tests/Frontend/` | What the source of `frontend/` may hold: nothing Safari 15.0 lacks, no inline code, the security headers, also in the nginx example of `docs/operations.md`, the endpoints of the API description, texts that are missing or unused, a line for every audit action on My activity, a size limit, and the vendored library as it was released |
| `tests/browser/` | The browser tests, on Node and Playwright; see [Browser tests](#browser-tests) |
| `tests/Hosting/` | The front controller in the project root, which `.htaccess` uses where the project sits in the web root; the rules of `.htaccess` and `public/.htaccess` in an Apache that the test starts on a free port and stops, skipped where Apache is not installed; and `robots.txt` |
| `tests/Release/` | What `git archive` puts in the release: only the files the app runs on, without tests, tools or sample data |
| `tests/Workflows/` | The job "CI passed" waits for every other job of `ci.yml` and passes only when all of them succeeded; the job `browser` starts Mailpit and the database line of `compose.yaml`, runs every engine and part, and starts WebKit in the version of the installed Playwright; an update of Dependabot merges by itself only when nothing else in `composer.lock` changes; the look-ahead job only reads and has no access to the cache, and its report reaches the issue as text; CI runs Mago only from an archive with a valid attestation |

## Kinds of tests

| Kind | Group | Base | For |
| --- | --- | --- | --- |
| Unit | none | `PHPUnit\Framework\TestCase` | Handlers, domain rules, templates: in memory only, no files, network, database or real clock |
| Integration | `integration` | `PHPUnit\Framework\TestCase` | Code that needs files or a process: the generator, the architecture rules, the dependency checks |
| Functional | `functional` | `App\Tests\Support\ApiTestCase` (or `WebTestCase`) | Endpoints through the kernel: route, status, JSON; on the in-memory kernel, so without a database |
| Database | `database` | `Symfony\Bundle\FrameworkBundle\Test\KernelTestCase` | Doctrine types, transactions, repository queries, the schema, concurrency and the sample data against MariaDB or MySQL |

`composer test` runs all of them; `composer test:unit` runs only the unit tests, in about a second.
A test class that leaves memory carries `#[Group('integration')]`, `#[Group('functional')]` or
`#[Group('database')]`.

## Endpoint tests

`ApiTestCase` boots `InMemoryKernel`: the app with every repository, the store of brand images, the transaction,
the audit trail, the notifier, the app version and the generators of secrets and login codes replaced by the fakes from
`tests/<Module>/Fake/` and `tests/Shared/Fake/`, the clock stopped at
`InMemoryKernel::NOW` and a `RecordingLogger` that keeps what the app logs; everything else is real, security and
voters included. `InMemoryServices` makes the swap as a compiler pass, because `config/services.yaml` loads after
anything registered next to it. Two probe controllers exist only in this kernel: one raises each kind of failure,
the other answers who a request runs as and through which channel. Endpoint tests therefore run without a database, also in `composer test` when none is
reachable. The kernel keeps its container in `var/cache/test_in_memory/`. A test arranges its data in the fakes it
takes from the container (`self::service()`), then makes one request; the client boots a fresh kernel per request, so state does not
leak between tests.

The client of `ApiTestCase` is `DescribedApiClient`. It holds every answer to the committed `openapi.json`
(`OpenApiAnswers`, on `opis/json-schema`), so a request fails without an assertion of its own when the description lacks
the status, the media type or a field, or when a value has another type than described. A problem may have members the
description does not name. After a change to an output, `composer openapi` comes before the endpoint tests. A request to
an address outside the description is not checked, and neither is the content of a body that is not JSON.

The test client sends `Accept-Language: en-us` unless told otherwise (`Request::create()`). A test that expects
Dutch says so with its own header. `ApiTestCase::createClient()` adds `Sec-Fetch-Site: same-origin`, so a changing
request passes the CSRF check; a test passes another value, or `null` to leave the header out.
`ApiTestCase::actingAs()` logs the client in on the browser firewall as a new member with the given roles. That
member lives in the fakes of the running kernel, so the session holds for one request, or for all of them after
`$client->disableReboot()`. That session is not recent; a test that needs a recent one logs in through an
authenticator. The session cookie of the test environment is `MOCKSESSID`, so a test ends a session by expiring that
cookie. The identity probe also answers whether the proof is recent. Mail goes to the null transport in `test`
(`config/packages/mailer.yaml`), where Symfony's mailer assertions see it; the kernel gives `MailNotifier` a fixed
sender and `AppUrl` a base under a path, so every mail test proves a link keeps it. The kernel counts login attempts in a plain `ArrayAdapter` of its own: a cache pool is
emptied between two requests of one client, and a pool in files would carry attempts from one test to the next.
`InMemoryCachePools` sets that adapter in a pass of its own, after Symfony's `CachePoolPass` (see
[gotchas.md](gotchas.md#symfony)).

A few endpoint tests take the whole path through Doctrine, in the groups `database` and `functional`: they extend
`ApiTestCase` with `App\Kernel` as kernel class, store their member through the repository and flush, and stop the app
clock with `Clock::set()` at `InMemoryKernel::NOW`, putting the previous clock back in `tearDown()`. The `clock`
service of the app is Symfony's global clock, so that is the clock the handlers read. `ClockChangeDatabaseTest` is
one: the rounds around both clock changes of 2027, planned and read back through the API. `AuditLogDatabaseTest` is
another: a failed login through the API, then the log of the admin, which shows the shortened IP address only.
`SignUpWithApiTokenDatabaseTest` is the curl scenario: a member logs in, makes a token and signs up with that token
alone; a token that may only read gets 403 `insufficient_scope`.

## Database tests

Every run has a test database of its own: the database name from `DATABASE_URL` plus `_test` and the
`TEST_TOKEN`, such as `buurtpreventie_test_run1a2b3c4d`. Two runs on one machine, from two terminals or
two agent sessions, never drop each other's tables. Locally, start the database as in [getting-started.md](getting-started.md#database) and run the
tests through the Symfony CLI, which sets `DATABASE_URL`: `symfony composer test`, or only the
database tests with `symfony php vendor/bin/phpunit --group database`.

- **Schema from the migrations.** Before the first test of the group `database`,
  `tests/Database/DatabaseSchemaExtension` drops and creates the test database and runs the
  migrations, once per run. It uses `bin/console` in separate processes, because MariaDB and MySQL
  commit every DDL statement at once, which would end the transaction of the test bundle.
- **One database per run.** Without a `TEST_TOKEN`, `DatabaseSchemaExtension` picks one
  (`_run` and eight hex digits) and drops the database when the run ends, failed tests or not. A
  `TEST_TOKEN` you set keeps its database after the run, to look into:
  `TEST_TOKEN=_keep symfony php vendor/bin/phpunit --group database` leaves `buurtpreventie_test_keep`.
- **A run that was killed** leaves its database behind, and may leave a connection open on the
  server that blocks dropping it. List and remove leftovers with
  `docker compose exec database mariadb -uroot -proot -e "SHOW DATABASES LIKE 'buurtpreventie\_test\_%'"`
  and ``DROP DATABASE `buurtpreventie_test_run1a2b3c4d` ``; `SHOW PROCESSLIST` and `KILL <id>` end
  a connection that holds it.
- **Every test rolls back.** `dama/doctrine-test-bundle` wraps each test in a transaction and rolls
  it back afterwards. A test that needs a table of its own creates a `TEMPORARY` table, which
  commits nothing.
- **Skip or fail.** A database test calls `TestDatabase::require()` first in its `setUp()`. Without a reachable database
  the test skips, with the reason; with `REQUIRE_DATABASE=1`, as in CI, it fails instead. A failing migration, a
  database user without the right to create the test database, or a test without the group in a run where no other test
  has it, always fails.
- **Without the Symfony CLI**, `.env.test` points at a port that never answers, so the kernel boots
  and the database tests skip.
- **Every query has a test.** Each repository method with a query (DQL, query builder or SQL) has a database test,
  mostly in `tests/<Module>/Infrastructure/Persistence/`, which CI runs on MariaDB and MySQL; `find()` and `findBy()`
  need none. A test filters on the ids it made itself.
- **The schema.** `UuidColumnTest` keeps every UUID column `BINARY(16)`, also on MariaDB, which has a
  type of its own; `UuidColumnIndexTest` requires an index on every UUID column that is not a primary
  key, since no foreign key between modules adds one ([ADR 0005](adr/0005-database-approach.md)).
- **The audit chain.** The chains run over the whole log, so a test that checks them empties the log and the heads
  first, inside the rolled-back transaction. A test that locks the head opens a transaction of
  its own: the test bundle keeps its transaction out of sight of the ORM, which refuses a locking read without one.
  `AuditChainMigrationTest` migrates back to the version before the chain, stores entries as they were, migrates up
  and checks their positions and the head. It also migrates back over the step to two chains and up, and checks that the
  actions are intact after it. It commits, so it leaves the schema at the latest version itself.
- **The sample data.** `LoadFixturesCommandTest` loads every set and checks what it holds: the same
  people and pattern on any day, the limits of the `demo` set, every hard case in `edge`, among them the start note
  and display name that try to instruct an AI client, for trying the plugin by hand.
  `LoadedSettingsAndChainTest` checks the branding of `demo`, the names of `edge` and two intact audit chains after
  every set.

### Concurrency

`ConcurrentRoundTest` covers two sign-ups for the last spot, the same member signing up twice at once, a sign-up while
the last walker leaves, a cancellation and a report of one round at once, in both orders, a sign-up while the owner
deletes or changes the round, a comment while the owner deletes it, a deactivation next to a sign-up or a withdrawal, a
sign-up while the member loses the role walker, a coordinator who signs up, removes, changes, deletes, comments or
reports while losing their role, two runs of the reminders, the buddy mail or the buddy call at once, and a round
deleted while its buddy call starts. `ConcurrentMeetingPointTest` covers a meeting point archived while a round is
planned there or moves there, and a round that moves to the point where another is planned. `ConcurrentAuditTest` covers two people who delete one comment or report, archive or
restore one outcome, restore one meeting point, or rename one of either at once: the audit log holds one entry for one
change. Each switches the test bundle off for itself (`#[SkipDatabaseRollback]`), commits for real and removes its rows
in `tearDown()`.

One PHP process cannot wait on two connections. The test therefore runs the first action through the real handler in a
transaction it keeps open, starts the second with `proc_open()` in a process of its own (`round-action.php`), waits
until that process waits for the lock on the row, commits, and reads the outcome the process prints. It sees the wait in
`information_schema.PROCESSLIST`: a `FOR UPDATE` or `ON DUPLICATE KEY UPDATE` query of another session on the same
database that stays there waits for a lock; a run next to this one has a database of its own. The process list needs no
`PROCESS` privilege for the sessions of the same database user, unlike the InnoDB lock tables. When the second process
never waits within ten seconds, or succeeds next to the first action, the test fails: without the lock on the round, or
with a count that does not lock, a second sign-up joins next to the first and a round ends both cancelled and reported.

`ConcurrentTokenRevocationTest` covers one API token revoked twice at once, by itself or with the others of its member.
`ConcurrentMailedLoginTest` covers a login code that its member can use, a login code or invitation sent while the
address of its member changes, a login by code or invitation, a new password and a new API token during that change, and
an invitation sent while its member logs in. `ConcurrentPasswordTest` covers a new password while a login renews the
hash of the earlier one. `ConcurrentLoginTest` covers a login code or invitation presented twice at once, which logs in
once.

`ConcurrentMemberTest` covers a member who is erased during a change of their contact details, a comment, an action that
locks no member or a reset of `mcpAllowed`, a member deactivated while an invitation is issued, two admins who take each
other's role, which leaves one admin, and an admin who gives themselves the role or access that another admin is taking
away. `ConcurrentSettingsTest` covers two changes that together leave a minimum above the maximum, also as the first
change ever. `ConcurrentBrandImageTest` covers two logos uploaded at once: the second replaces the first, files
included.

`RateLimitLockTest` holds the lock of every rate limit while a second process (`consume-limits.php`) takes a request
from each, and proves that it waits.

`ConcurrentAuditChainTest` uses the same order for the audit chain: two sign-ups for different rounds take
consecutive positions in an intact chain, as the second waits for the lock on the head; a sign-up that waits for
the round held by the first finishes without a deadlock, as the first takes the head only as its last step; and so does
an erasure next to a writer that takes the head before it. A login next to a planned round waits for the same lock and
joins its own chain, two first logins at once share one new chain, and a failed login that waits for an erasure keeps
no address. The test empties the log before and after itself.

`MakeUseCaseCommandTest` lets the generator create a use case in a temporary folder, checks that
`mago format` would not change it, and runs PHPStan at level max with the architecture rules on it. A mistake in the templates thus breaks a test, not
the next use case. What the templates contain is unit-tested in memory in `UseCaseTemplatesTest`.

`CommittedDescriptionTest` builds the API description from the code and compares it with the committed `openapi.json`;
it fails until `composer openapi` has run and the file is committed. An update of `nelmio/api-doc-bundle` or
`zircote/swagger-php` that writes the description differently fails it too, so such a pull request waits for a new
build. `OpenApiCoverageTest` reads `/api/v1/docs.json` on the regular test kernel: every route under `/api/v1` is in it
with its method and nothing else is; every operation names its successful answer (204 without a body, any other with a
schema for each media type) and the problem answers it can give (401 and 429 off the public paths, 403 there and for any
write, 404 with an id in the path, 409 for a write off the public paths, 422 with a body or query parameters, 400, 413
and 415 with a JSON body); and every request in `hurl/` to `{{baseUrl}}` matches a path and method of the spec, a
`{parameter}` standing for one segment (`HurlRequests`), and every operation of the spec is asked by at least one of
them. `OpenApiNamingTest` holds every property and query parameter of the spec to camelCase, and `OutputKeyNamingTest`
the keys of the array shapes in the outputs. `OpenApiSchemasTest` wants the fields of every object in an answer, and every
value of a field of fixed values. `OpenApiSummariesTest` wants a summary of one sentence for every operation,
given in an attribute of the controller, or in `nelmio_api_doc.yaml` for a route the firewall answers.

## MCP tests

`McpTestCase` (an `ApiTestCase`) talks to the MCP server through the client of the SDK, as an AI client does:
`KernelHttpClient` is a PSR-18 client that hands each request to the in-memory kernel, so switch, firewall, scope,
rate limit and voters run for real. It switches MCP on, gives the member of the test a token, and connects in
revision `2026-07-28` or, when a test asks, an older one with the handshake. The kernel takes `example.org` as its host
for the DNS rebinding protection and counts the requests of a token in an `ArrayAdapter`, like login attempts.

- Every tool has a test next to its handler test with a parity check: the same question over REST with the same
  token gives the same answer (`get_round` without full name and phone of the walkers, the note of the report and the comments), and a write tool gives the
  same audit action, on the channel `mcp` against `api`. `RecordingAuditTrail` keeps the channel of every action.
- `tests/Shared/McpToolGuardTest.php` holds every `…Tool` class to `#[McpTool]` with a `readOnlyHint` and to a test
  of its own with a parity check.
- `tests/Shared/McpMatrixTest.php` checks that the server serves the tools of the plan, that every argument of every
  tool has a single type, that every tool refuses an argument it does not have, that a read-only token reaches
  exactly the tools that only read, and that an administrator reaches only the tools for every member.
- `tests/Shared/McpContactDetailsTest.php` calls every tool, the resource and both prompts as a member who sees the
  most, with walkers who consented to sharing contact details and a note and comment that hold a phone number and an
  email address, and finds none of them. It also fails on a field for a phone number, email
  address, address or full name in any answer, empty or not, and on a note or comment with text, so a tool added
  later cannot slip one in that the sample data leave empty.
- `tests/Identity/Infrastructure/Mcp/` covers the switch, the token-only firewall, both eras, the rate limit, the roles
  on MCP per role and per picked member, a percent-encoded path to `/mcp`, the host and origin checks, and STDIO.
- `tests/Identity/Infrastructure/Security/TokenRateLimitTest.php` proves that reads and writes of one token count
  toward the same limits over REST and MCP, and that a browser session does not count.

## Rights and write actions

`tests/Identity/Infrastructure/Security/TokenScopeTest.php` sets every scope against a reading request, a changing
request and one under `/api/v1/admin/`.

`tests/Shared/HttpMatrixTest.php` runs every route against nobody logged in, a member without a role and a member with
exactly one role, over HTTP on the in-memory kernel. Each request goes to data that exists, with a valid body, so only
the rights can refuse it: a principal that may not act gets 401 (`unauthorized`) or 403 (`access_denied`), one that may
gets anything else, the 403 `reauthentication_required` of a login that is not recent included. Where a right depends on
a relation, the row takes the data of someone else. A guard test in the same class requires a row for every route under
`/api/v1/`, and no row without a route.

- `tests/Shared/AuthorizationMatrixTest.php` runs every voter attribute against nobody signed in, the
  system, and a member with no role or exactly one role, with a row per relation where a right depends
  on one (oneself, the author, a walker of the round).
- `tests/Shared/HandlerGuardTest.php` reads every handler: it carries exactly one of `#[WriteAction]`
  and `#[ReadAction]`, every attribute of a voter has rows in the matrix, the test of every write
  handler has a test starting with `it_records_` that expects its audit action, and the matrix asks
  every voter in `src/`. Both matrices fail on a role they lack.

## Browser tests

`tests/browser/` tests the frontend in the three independent engines: Chromium, WebKit (Safari, and every browser on an
iPhone) and Firefox. The CI job `browser` runs all of them on every pull request, divided over nine jobs at the same
time: three parts per engine.

| Folder | Runs | For |
| --- | --- | --- |
| `specs/behaviour/` | once per engine, at 390 px | What a walker does, partly against the real API |
| `specs/appearance/` | per engine at 320, 360 and 390 px, light and dark, and on a phone held sideways (568 by 320 px) in light | axe-core (WCAG 2.2 A and AA, contrast included), tap areas of 44 px, focus that stays in view, no movement for anyone who asked for none, and no sideways scroll, also with text at twice its size |
| `syntax.test.js` | in Node | Every script is ES2021, the notice for old browsers ES5 |

- **A name in `specs/appearance/`** gives the state of the screen, such as `the login page with empty fields`. A test of
  a whole screen checks the full list in the table, through `expectGoodAppearance()`, and a failure names the check. A
  few check one property, such as the contrast of the focus ring.
- **Every test fails** on an error in the console, an uncaught error and anything the Content-Security-Policy refuses
  (`support/test.js`).
- **The app runs for real.** `serve.js` empties the database `buurtpreventie_browser`, runs the migrations, loads the
  sample data set `test`, and starts the app in `prod` on PHP's built-in server. `server.php` serves `frontend/` with
  the headers of `frontend/.htaccess`. HTTPS stands in front, with a certificate made for the run, because a browser
  refuses the session cookie without it. The development database stays untouched, and so do the sessions, locks and
  uploads of the development app: those of the run stand in a temporary folder that goes with it.
- **Mocked answers** (`mockApi()`) give a screen a state the sample data do not have, such as a failure of the API.
- **A double click** goes through `clickTwice()`, which holds the answer of the API until both clicks are there. On a slow
  machine the second click would otherwise come after the answer, and count as a new action.
- **A stall of the runner** of a few seconds fails no test: in CI a test waits 15 seconds for a result and may take 60,
  against 5 and 30 locally, and the database keeps its data in memory. A failed test gets no second try, which would
  hide a fault that shows only now and then.
- **WebKit in CI** runs in the image of Playwright, which has the system libraries that the runner lacks. The tests, the
  app and the database run on the runner; `WEBKIT_SERVER` gives the tests the address of the browser. Without it they
  start the WebKit of the machine itself.
- **A failed test in CI** leaves its trace with the run for seven days, as `traces <engine> <part>` under Artifacts.
  `npx playwright show-trace <trace.zip>` shows each step and how long each request took.
- **Each test has members of its own.** `support/backend.js` makes a walker through the API, with an invitation and a
  password or with the invitation alone, and reads a login code from Mailpit.
- **A fixed clock** (`page.clock`) decides what "Today" and the greeting are.
- **An address per test.** The app counts failed logins per IP address, so each test sends its own in
  `X-Forwarded-For`.
- **Safari on iOS 15** runs nowhere in CI. `syntax.test.js` and `FrontendSourceTest` refuse what it lacks, and the
  header `X-Test-Browser: ios-15` makes `serve.js` leave out the headers it does not send.

Locally, with the database and Mailpit running, `npm ci --ignore-scripts` and `npx playwright install chromium` in
`tests/browser` once, then `symfony run npm run test:chromium` there.

### By hand

Optional, and no condition for a merge or a release: the standards and the tests in CI count. Worth a look after a
change to the navigation or a form:

- the keyboard alone: Tab, Shift+Tab, Enter and the space bar;
- the text size setting of an iPhone, which no engine of Playwright has, also with "Extra large" on Display;
- the steps of App on your phone on an iPhone and on an Android phone, with the names of their buttons, and the
  installed app;
- VoiceOver on an iPhone, TalkBack on an Android phone, NVDA on Windows;
- the contrast themes of Windows (`forced-colors`);
- 400% zoom.

## Mail, images and the audit chain

- **Every message has a mail.** `MailNotifierTest` holds every notification type in `src/` against the composers, and
  `RoundMailsTest` renders each mail about a round in `nl` and `en` with the real Twig setup: the link stays under the
  path of the base URL, and no name of another walker, phone number, address, email address or note appears.
  `TranslationKeysTest` requires the same keys in `nl` and `en` in every translation file.
- **Nothing leaves before the commit.** `AfterCommitDeliveryTest` runs the notifier of the app against the real
  `DoctrineTransaction`: a mail after the commit and the response, none after a rollback.
- **Images are made in the test.** `Settings\Fake\TestImages` draws PNGs and JPEGs with GD, a JPEG with a GPS location
  and a PNG with a script after its end included, so no binary file sits in `tests/`.
- **The audit trail and the handler share one transaction.** `RecordingAuditTrail` takes the `ImmediateTransaction` the
  handler runs in: an action recorded outside it throws, and one of a run that fails is not kept, as in the real trail.
- **Tampering in memory.** `Audit\Fake\TamperedEntry` copies an entry with stored values replaced, through reflection,
  as someone with access to the database would leave it; `ChainVerifierTest` points at every such change.
  `VerifyAuditChainDatabaseTest` does the same with SQL.

## Sample data in CI

The database jobs in `ci.yml` load every set with `app:fixtures:load <set> --no-interaction`, outside
the test transaction, run `app:audit:verify` after each, and fail when a set leaves no members or no audit entries,
or an audit chain that does not hold. Locally,
`symfony console app:fixtures:load demo` empties the development database; see
[getting-started.md](getting-started.md#sample-data).

## Writing tests

- **Arrange, Act, Assert.** Every test sets up its inputs, performs one action, and checks the result,
  in that order, with a blank line between the three parts.
- **One behaviour per test.** A test checks a single scenario, so its name says what broke when it
  fails. Several assertions are fine when together they describe that one outcome.
- **`#[Test]` and a sentence in snake_case**, stating the expected behaviour, without a `test` prefix.
  When the subject is the class under test, the sentence starts with `it_`:
  `it_refuses_writes_because_the_check_changes_nothing`; otherwise it names its subject:
  `every_module_has_exactly_domain_use_case_and_infrastructure`. Mago enforces the attribute.
- **Independent tests.** A test builds everything it needs in its own Arrange step or in `setUp()`,
  and cleans up in `tearDown()`. No static properties, no cache filled by an earlier test, no
  `#[Depends]`: every test passes when it runs alone and in any order.
- **Exact outcomes.** Assert the value the behaviour produces (an id, a status code, a count), not
  only that something exists: `assertNotEmpty()` or a count above zero also passes on a wrong result.
- **`$this->assert…()`** for the assertions of PHPUnit; Rector changes `self::` to it. Static methods and closures have
  no `$this` and use `self::`, and so do the assertions of Symfony, such as `self::assertResponseIsSuccessful()`, which
  no tool checks.
- **Real objects over test doubles.** Use the real class wherever it runs in memory. A mock or stub
  belongs only at a boundary the test cannot run, such as a third-party service.
- **Descriptive over DRY.** A test may repeat a line of setup so it reads on its own; a helper is for
  infrastructure (temporary folders, a PHPStan run), not for hiding what the test does.

## Reliable results

A test passes or fails for one reason only, every time:

- **Random order.** PHPUnit runs the tests in a random order and prints the seed, so a test that
  depends on another one fails early. Repeat a failing order with `vendor/bin/phpunit --random-order-seed=<seed>`.
- **No shared state.** Tests that write files use their own temporary folder and remove it.
  What the app writes goes into a temporary folder of the run (`tests/Support/RunFolder.php`): sessions and locks under
  `STATE_DIR`, the logo and icon under `UPLOAD_DIR`. It goes when the run ends, and the development app keeps its own.
  `tests/Architecture/PhpStanProcess.php` gives every PHPStan run a fresh cache folder, so an old
  result cache cannot hide a changed rule, and shows stdout and stderr when a run fails.
- **No noise.** The test environment uses a null logger, so expected errors (such as a 405) do not
  print between the results.
- **No clock, network or randomness in assertions.** Time-dependent code takes a clock that tests set
  (`MockClock`); nothing in a test reaches the network.

## Checks

`composer check` runs what the CI job `checks` runs, in the order below. The database jobs (see
[Sample data in CI](#sample-data-in-ci)), the [browser tests](#browser-tests) and the [security scan](#security-scan)
are CI jobs of their own.

| Check | Fails on |
| --- | --- |
| `composer validate --strict` | An error in `composer.json` or an outdated `composer.lock` |
| `composer audit` | A known security advisory for an installed package |
| `lint:container` | Services that do not match the types of their constructor |
| `lint:yaml config` | Invalid YAML |
| `composer deprecations` | A deprecation while building the container |
| Mago format, lint, analyze | Deviating layout, any issue of the linter, warnings and errors of the analyzer; see [code-style.md](code-style.md) |
| Rector (dry run) | Code a rule of `rector.php` would change: PHP 8.4, Symfony, PHPUnit, the style of assertions, attributes, dead code, type declarations |
| PHPStan | Errors at level max, deprecations, PHPUnit and Symfony rules, architecture rules |
| PHPUnit | A failing test, and also any deprecation, notice, warning or risky test |

Locally you can also run them one by one: `composer test`, `vendor/bin/phpstan analyse`,
`vendor/bin/mago format --dry-run`, `vendor/bin/mago lint`, `vendor/bin/mago analyze`,
`vendor/bin/rector process --dry-run`.

### Coverage

The CI job `checks` also runs `composer test:coverage` with pcov and puts the totals and the coverage per class in
the job summary. It is information only: no threshold, and a failure there never fails the run. That job has no
database, so the Doctrine repositories count low. Locally the same script needs pcov or Xdebug (`XDEBUG_MODE=coverage`)
and writes `var/coverage/coverage.txt`.

## Hurl

The files in `hurl/` check a running app from the outside, one subject per file. A file that needs a session logs
in by itself and no file needs another, so Hurl runs them in parallel by default, and in any order with `--jobs 1`.

| File | Checks |
| --- | --- |
| `public.hurl` | Health, the OpenAPI description, `/config` of a visitor with the contact, contact links and version empty, the app icon it names, the web app manifest |
| `refusals.hurl` | The 401 problems of the login endpoints |
| `account.hurl` | A login with a code from Mailpit, the own profile and its 422, the language and its 422, a password too short, an API token created, listed without its secret, used, refused under `/me/tokens` and revoked, the admin's token list and revoke of a member's tokens, activity, export, a session confirmed with the password and the 401 for an unknown code, logout, and the same code once more |
| `rounds.hurl` | The rounds of the coming week, one round with walkers, one with a report, the gaps, the own rounds to report, the 422s for an open or too long period and for gaps too many days ahead, the 404s, and the 403s of the admin for signing up, reports, statistics and history |
| `round-changes.hurl` | As the coordinator: a round planned, changed, joined, left, commented on and deleted, with its history; a report on a walked round and the lists and statistics that hold it; the 422 for a start in the past; the 409s for a round that has not started and for a second report; the 403s for MCP of all members and for the logo |
| `members.hurl` | The member list without email addresses, the admin list, one member, and the 422s and 404 |
| `new-member.hurl` | A member added, changed, given roles and invited; their login with the invitation, their password and a login with it; then deactivated, reactivated and erased; the 401 for the invitation used twice |
| `meeting-points-and-outcomes.hurl` | The lists for members and the admin, an outcome archived and restored, the 409 for a name that is taken and for a meeting point in use, the 422 for half a position, the 404 for archiving |
| `settings.hurl` | The settings, a patch without fields, the 422s for a weak colour, contact links outside their rules, an unknown MCP role and text as a logo, `/config` of a member with the contact links and version, the 404 for an image no setting names |
| `audit-log.hurl` | The log as JSON and as CSV, and the 406 for another format |

Nothing changes data that a later run needs: a file deletes the round, report and comment it made, revokes its tokens and
restores what it archived. What a request would change for good is checked by its refusal: a cancelled round, a removed
logo, MCP switched off for every member. A run leaves entries in the audit log, mails in Mailpit and, from
`new-member.hurl`, one erased member without a name. Run the files against the app under the Symfony CLI with the sample
set `demo`, the only one with a coordinator who has a password, and Mailpit:

```sh
hurl --test --variables-file hurl/local.variables --insecure --proxy http://127.0.0.1:7080 \
  --header 'Sec-Fetch-Site: same-origin' --header 'Accept-Language: nl' \
  --variable "mailpitUrl=$(symfony var:export MAILER_WEB_URL)" \
  --variable "inAWeek=$(php -r 'echo gmdate("Y-m-d\TH:i:s\Z", time() + 7 * 86400);')" \
  --variable "aMonthAgo=$(php -r 'echo gmdate("Y-m-d\TH:i:s\Z", time() - 30 * 86400);')" \
  hurl/*.hurl
```

- **Variables.** `hurl/local.variables` holds `baseUrl`, `email`, `coordinatorEmail` and `password`:
  `https://buurtpreventie.wip`, the first admin and the coordinator of `demo`, and the sample password of both.
  `mailpitUrl` points at Mailpit; `inAWeek` ends the period of the rounds and the life of the token, and `aMonthAgo`
  starts the period of the rounds behind. Every variable is required: one that is missing fails its file rather than
  skipping a step. Without Mailpit, run every file but `account.hurl`.
- **Headers.** The app takes a changing request of the browser only from its own origin, which a browser states in
  `Sec-Fetch-Site`; without that header every changing request answers 403.
- **Proxy.** `buurtpreventie.wip` is the domain of the Symfony CLI's local proxy (`symfony proxy:status`), which stays
  the same whatever port the server got; `--proxy`, `https_proxy` or `HTTPS_PROXY` reaches it. Without the proxy,
  set `--variable baseUrl=https://127.0.0.1:<port>` with the port `symfony server:list` shows.
- **`--insecure`** skips the check of the TLS certificate. The Symfony CLI serves HTTPS with a certificate from its own
  local certificate authority, which the browser trusts through the system keychain and Hurl's libcurl does not.
  Locally that check protects nothing: the connection never leaves the machine. Never pass `--insecure` for a server
  elsewhere, where the check is what proves the server is the real one.
- **Codes.** The app takes 3 requests for a code per address from one IP address in an hour, the same limit as in production, and only
  `account.hurl` asks for one, so a fourth run within the hour answers 429 there. Locally
  `symfony console cache:pool:clear cache.login_attempts` resets that count, and every count of failed logins with it.
- **Hurl 7.1 or later** (`brew install hurl`), for `isList` and the filters on lists. It is no part of `composer check`
  or CI, as it needs the running app and Mailpit.

Two checks stay with PHPUnit. Hurl cannot drop one cookie of a session and keep the stay-logged-in cookie, so the 403
`reauthentication_required` of a session that is not recent is covered by `ApiTokenEndpointsTest` and
`SetPasswordControllerTest`. Hurl checks that every member and every walker has each key and the first has exactly
these; that each one has exactly these keys is covered by `GetMemberSummariesHandlerTest` and `GetRoundHandlerTest`.

**Sending a request by hand.** One request through stdin, with `-i` for the headers:
`echo 'GET https://buurtpreventie.wip/api/v1/health' | hurl --insecure --proxy http://127.0.0.1:7080 -i`. Part of a
file runs with `--to-entry <n>`, and `--verbose` shows every request and answer. To keep a session over separate
commands, save the cookies of a run with `-c "$TMPDIR/session.txt"` (for example the login of `members.hurl` with
`--to-entry 2`) and send them with `-b "$TMPDIR/session.txt"`. A changing request needs
`-H 'Sec-Fetch-Site: same-origin'`. The cookie file holds a valid session: keep it in `$TMPDIR`, never in the repository.

## Security scan

The job `security-scan` in `ci.yml` runs Opengrep with the rules in `.opengrep/rules/`. It runs only
in CI, because verifying the downloaded binary needs Cosign. It first runs the rule tests, then scans
`src/`, `config/`, `templates/`, `public/`, `bin/` and `tools/`; any finding fails the job.

A rule is a YAML file with a test file of the same name next to it: `.php`, `.twig` for templates, or
`.test.yaml` for configuration (Opengrep would read a plain `.yaml` as a rule). A rule that covers both templates and
configuration has one of each, and Opengrep runs both. In the test file, a comment
`ruleid: <id>` marks the next line as one the rule must report and `ok: <id>` as one it must leave alone. Twig test
files use HTML comments (`<!-- ruleid: <id> -->`), because Opengrep does not read `{# #}` as an annotation. Rules for
functions also match the fully qualified call (`\exec()`), the form this code base writes. A `metavariable-regex`
matches from the start of the text, so a pattern that may match further on starts with `^.*`.

For a scan with Aikido, which is optional and no part of CI, `.aikido` leaves out `.opengrep/rules/`: the test files
there hold unsafe code on purpose. `tests/` stays in such a scan, so a real key in a test is reported. A made-up key
that a scanner takes for a real one gets `// gitleaks:allow` at the end of its line.

| Rule | Refuses |
| --- | --- |
| `command-execution` | Shell commands and generated PHP (`exec()`, `eval()`, backticks, ...) outside `tools/Version/GitVersion.php`, which asks Git for the version of a build and is not in the release |
| `unserialize-on-variable` | `unserialize()` on anything but a literal string, unless `allowed_classes` is `false` |
| `request-value-as-file-path` | A request value that reaches a file path |
| `twig-raw-filter` | The `raw` filter in a template |
| `sql-built-from-strings` | SQL or DQL built with concatenation, interpolation or `sprintf()`, also in the parts of the query builder (`select`, `from`, `join`, `where`, `groupBy`, the expression of `set`, ...). A `sprintf()` that fills in only class names (`Round::class`) stays a fixed text and is allowed, as is the `set()` of a response's headers |
| `request-value-in-query` | A request value (`get`, `query`, `request`, `attributes`, `getContent`, `toArray`, `getPayload`, the superglobals) that reaches the text of a query, also through the query builder; a value passed as a parameter, or cast to a number, is allowed. Only a receiver whose name ends in `request` counts as the request |
| `secret-compared-with-equals` | `==`, `===`, `!=`, `!==` and `strcmp()` (and its variants) on a variable or property with `token`, `secret` or `hash` in its name; compare with `hash_equals()`. A check against `null`, a boolean, a literal or a constant is allowed |
| `security-disabled` | `security: false` on any firewall but `dev`, and `csrf_protection: false` or `enabled: false` under it |
| `insecure-session-cookie` | `cookie_secure: false` and `cookie_samesite: none` outside `when@test` |
| `sql-outside-repository` | `executeQuery`, `executeStatement`, `executeCacheQuery`, `executeUpdate`, `fetch*`, `iterate*`, `createQuery`, `createNativeQuery` and `createQueryBuilder` outside `src/*/Infrastructure/Persistence/` |
| `weak-random-or-hash` | `md5`, `md5_file`, `sha1`, `sha1_file`, `rand`, `srand`, `mt_rand`, `mt_srand`, `uniqid`, `lcg_value` and `str_shuffle`, also `hash()`, `hash_file()` and `hash_hmac()` with `md5` or `sha1`; secrets come from `random_bytes()` and are hashed with SHA-256 |
| `byte-lowercase` | `strtolower()` and `strtoupper()`, which leave `É` as it is; use `mb_strtolower()` or `LookupKey` |
| `client-file-metadata` | `getClientOriginalName()`, `getClientOriginalExtension()`, `getClientMimeType()` and `guessClientExtension()`: the client picks name and type of an upload, so the format comes from the content |
| `twig-autoescape-disabled` | `{% autoescape false %}` in a template and `autoescape: false` in the configuration; its tests are a `.twig` and a `.test.yaml` file |
| `mailer-outside-notifier` | `send()` on a property or variable whose name holds `mailer`, outside `src/Shared/Infrastructure/Notification/`, so no mail goes around the queue that waits for the commit |
| `request-path-outside-helper` | `getPathInfo()` and `getRequestUri()` outside `RequestPath`, so every check reads the path the router and the firewall match |

## No deprecations

The app runs without deprecations, so the move to Symfony 8.4 LTS stays small. PHPUnit fails on any
deprecation from our own code (`failOnDeprecation`), PHPStan reports use of deprecated APIs, and
`composer deprecations` checks the container. Deprecations that arise only inside packages in
`vendor/` do not count.
