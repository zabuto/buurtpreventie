# Changelog

All notable changes per version. Format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
versions follow [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- Symfony 7.4 LTS base on PHP 8.4.29, 8.5.14, 8.6.1 or later, with the modules `Patrol`, `Membership`, `Identity`,
  `Audit`, `Settings`, `Maintenance` and `SampleData`.
- Health check `GET /api/v1/health`.
- Generator `symfony console app:make:use-case <Module> <Name>`.
- Architecture rules (PHPat) and a folder layout test, explained in `docs/architecture.md`.
- Checks through `composer check`: PHPStan level max, Mago (format, lint, analyze), Rector, PHPUnit, `composer audit`
  and deprecations.
- GitHub Actions for CI, a weekly audit and a weekly look-ahead on Symfony 8 and PHP 8.5 (in its own checkout it
  moves the conflicts of the indirect components to the 8 line and imports the logout routes through
  `security.route_loader`); Dependabot with automatic merging of patch and minor updates once CI is green (minor
  updates of packages below 1.0 excepted). Dependabot skips major Symfony updates, so the app stays on 7.4 LTS.
- The CI job "CI passed" succeeds only when every other job of `ci.yml` did, so branch protection requires one check of
  that workflow and `ci.yml` holds the list.
- A pull request title is a Conventional Commit (`type(scope): summary`), checked by `pull-request-title.yml`,
  because the squash merge makes it the commit message; Dependabot titles start with `chore(deps)`.
- Every Symfony component the app gets through another package conflicts with versions outside 7.4, so an update
  without Symfony Flex, as Dependabot runs it, keeps the components on one release line.
- `STATE_DIR` names the folder for session and lock files, `var` by default; a test run keeps them, and its uploads, in
  a temporary folder that it removes.
- Development database: MariaDB 10.11 in `compose.yaml` on a free port, handed to the app by the
  Symfony CLI.
- Test suite in unit, integration and functional groups; `composer test:unit` runs the unit tests.
- `.github/CONTRIBUTING.md`: the software comes as is, without warranty or support, and the project takes no pull
  requests from others.
- `SECURITY.md` and documentation in `docs/`, including the code style and writing guidelines.
- Cooldowns against hijacked releases: Dependabot waits 7 days for a patch or minor and 14 for a
  major (actions 7), Composer withholds releases younger than 24 hours. Security updates skip the
  Dependabot cooldown.
- Security scan in CI: Opengrep, verified with Cosign, with rules and rule tests in
  `.opengrep/rules/`. A new Opengrep major is reported weekly and after `composer update`.
- ADRs on Symfony 7.4 LTS and the PHP minimum, the licence, and supply-chain protection.
- Doctrine ORM and Migrations on MariaDB and MySQL; the PHP extensions `ctype`, `fileinfo`, `gd`, `iconv`,
  `intl` and `mbstring` are required.
- Shared building blocks for handlers: `Transaction`, `ExecutionContext`, `AuditTrail`,
  `Authorization` and `Notifier`, the value objects `EmailAddress` and `LookupKey`, the Doctrine
  type `utc_datetime_immutable`, and authorization through Symfony's voters.
- Architecture rules: the domain may use Symfony Uid; input and handlers may not use Doctrine.
- Database tests in the group `database`, on a test database of the run's own, built from the
  migrations and dropped when the run ends, so two runs at once never interfere; they skip without a
  database, unless `REQUIRE_DATABASE=1`.
- Patrol domain: rounds with a staffing rule fixed at creation, derived status, open spots and
  daypart; signing up (idempotent, refused when full or started), withdrawing, round reports, outcomes,
  meeting points with coordinates, comments, reminders once per walker per day, and who may change a
  round or delete a report or comment.
- Migrations and Doctrine repositories for every module, each query with an integration test on MariaDB and MySQL;
  no foreign key between modules, and an index on every member reference.
- Signing up and withdrawing lock the round and count its walkers with a locking read: two walkers on the last spot
  leave one signed up and the other refused, and a sign-up never vanishes with a deleted round. A comment, the
  reminders and archiving a meeting point take such a lock too. A test races two real connections.
- A clash on a unique email address, display name or catalogue name between two requests gives the same error as
  the check before it.
- Membership: members with one email address for mail and login, a unique display name and an
  erasure that keeps the member; adding, changing, roles, consent, (de)activating, erasing and a
  member list that shows full names only to coordinators and admins.
- A member who loses the role walker is withdrawn from every round that has not started; walkers of a round that drops
  below its minimum get a mail.
- Deactivating or erasing a member withdraws it from every round that has not started and revokes its
  tokens, in one transaction. A round left without walkers is deleted; walkers of a round that drops
  below its minimum get a notification, which the log records.
- One walker who withdraws from a round mails the others at most twice in 24 hours; withdrawing itself has no limit.
- Audit log: every write action stores time, actor with their display name at that moment or the
  system, channel and changed fields, never a field holding a password, token or other secret; an API token or
  invitation typed in a text is stored as its prefix only.
  Erasing a member wipes its name from the log and keeps its actions; an entry written at the same moment holds no
  name either.
- Who acts comes from Symfony's token storage, for handlers and voters alike: `RunAs` sets a member or
  the system identity (`ROLE_SYSTEM`) with the channel it acts through, for entry points without HTTP authentication. A
  failed transaction resets the entity manager, so the next use case in the same process works.
- `MemberDirectory` lets other modules ask whether a member is active, who wants to hear about open
  rounds, and a member's names and phone number (only with consent).
- The last active admin keeps the admin role and cannot be deactivated or erased.
- Patrol use cases: create (also on behalf of an active member), change and delete rounds; sign up and
  withdraw, also on behalf; report a walked round and delete the report; comment and delete a comment;
  manage meeting points and outcomes; list rounds, show a round and find staffing gaps; send reminders
  and buddy calls as the system. A round starts after it is planned and cannot change once started.
- A started round that was not walked, such as after a no-show, can be cancelled with a reason by a
  walker of the round or a coordinator; its status is `cancelled` and it takes no report.
- Rights: a voter per subject on the policy of its module (rounds, participations, reports, comments,
  catalogues, members, API tokens, accounts, audit log), an authorization matrix over every attribute,
  and a guard test that holds every handler to its voter, matrix rows and audit test.
- A meeting point where an upcoming round starts cannot be archived; archived meeting points and outcomes
  are not offered for a new choice.
- Identity: accounts with an optional password, and API tokens stored as a hash with
  scopes, expiry and revocation; a token secret is always generated, and any other value is refused. Settings: the default minimum and maximum walkers of a new round.
- Responses do not name PHP or its version: the app and `public/.htaccess` remove `X-Powered-By`.
- API responses carry a Content-Security-Policy that allows nothing, `nosniff`, `Referrer-Policy: no-referrer`
  and `Cross-Origin-Opener-Policy: same-origin`, and over HTTPS `Strict-Transport-Security` once an installation
  opts in with `HSTS_MAX_AGE`.
- `AddFirstAdmin`: the system adds the first admin, only while no active admin exists.
- Login in the browser: `POST /api/v1/auth/login` with email address and password gives a session, `POST
  /api/v1/auth/logout` ends it. A failed attempt gets the same answer whatever went wrong; repeated failures are
  throttled with 429. A failed attempt is recorded, and a login code made, once the answer has left, so its time tells
  nothing about an address. An outdated password hash is renewed at login. A deactivated member is logged out on the next
  request, a changed role counts at once. Logins and failed attempts on a known member are in the audit log with a
  shortened IP address. Changing requests from the browser must come from the same origin.
- Mail through Symfony Mailer (`MAILER_DSN`, sender `MAILER_FROM`); in development Mailpit in `compose.yaml` catches
  every mail. The log never holds message parameters.
- Login with a code by mail: `POST /api/v1/auth/login-code` answers the same for any address and mails an active
  member an eight-digit code for 60 minutes, at most 3 requests per address and IP address, 6 per address and 10 per IP
  address in an hour;
  `POST /api/v1/auth/login-code/verify` logs in with the code and the id of the request, at most 5 attempts. Without
  `APP_SECRET` the app refuses to hash a login code.
- Invitations: a link that logs a member in once within 48 hours (`POST /api/v1/auth/invitation`), sent by a
  coordinator or admin (`InviteMember`).
- A new password has at least 15 characters of any kind, and at most 4,096 bytes. A password that is easy to guess
  is refused with 422 `password_too_weak`: one on the list of common passwords that ships with the app, one holding
  the member's name or the part of the email address before the @, or one below medium on Symfony's
  `PasswordStrength`.
- Stay logged in for 90 days with `"rememberMe": true`, counted from the login however often the app is used. A new password ends every other session and every
  remembered device. A login without an email address or password gets a field error instead of a failed login.
- `POST /api/v1/auth/confirm` makes a session recent with a code from `POST /api/v1/auth/login-code`, which also works
  for a member without a password, or with the password; `recentlyAuthenticated` in `GET /api/v1/me` tells whether it is
  needed. A new password needs a login or confirmation
  of the last 15 minutes, otherwise 403 `reauthentication_required`. The audit entry of a login names its method.
- A member chooses to hear about rounds that seek a buddy (`ChangeOpenRoundNotifications`), only for themselves.
- A round list covers at most 93 days.
- Sample data: `app:fixtures:load demo|test|edge` in `dev` and `test`, built through the use cases with a fixed seed
  and dates from today. The first admin of every set, `beheer@example.org`, and in `demo` one member per role and
  three walkers log in with one made-up password, which the command shows.
- Messages leave only once the change they are about is committed, never for a change that is rolled back; a
  delivery that fails after the commit is logged and does not undo the change.
- Settings of the association: `GET` and `PATCH /api/v1/admin/settings` for the admin, with name, short name, four
  brand colours checked for contrast in light and dark mode, contact of the coordinator, the contact links,
  sender name, a welcome and an emergency text with standard texts in Dutch and English, privacy and
  accessibility pages, walkers of new rounds (a minimum of 2 or more), days ahead of the reminder, language, and access
  with API tokens.
- A colour theme for the association: `colorTheme` in the settings is `blue` (the default), `taupe`, `green`, `purple`,
  `grey` or `custom`. Each theme has colours with enough contrast for light and dark mode. Colours of the association
  itself make it `custom`; another theme removes them.
- The standard emergency text says to call 112 for danger, a crime or something suspicious.
- Logo and app icon: `PUT` and `DELETE /api/v1/admin/settings/images/logo` and `/icon` for the admin take a PNG or
  JPEG, checked by its content, and store every size the app uses as a fresh PNG without metadata in `UPLOAD_DIR`;
  `GET /api/v1/media/brand/{file}` serves them to anyone, cached for a year.
- `GET /api/v1/config` for the frontend, public: name, colours, logo and icons, the welcome and emergency text and the
  staffing defaults; the contact of the coordinator, the contact links and the version only for a member logged in. `GET /api/v1/manifest.webmanifest` lets a phone install the app under the name, colour and icon of the
  association, started under the path of `DEFAULT_URI`. Without an uploaded icon the app uses its
  own logo in the primary colour.
- Every message is a mail in HTML and text, in the language of the member or else that of the association, with
  its name, colour and logo: login code, invitation, reminder, a round that seeks a buddy, a walker who withdrew, a changed
  round and a deleted round. A mail names no member, phone number, address or note; replies go to the contact address of the
  association. In dark mode a mail turns dark, with the dark primary colour of the association. Mails use only CSS
  that mail programs keep, spacing as padding on table cells and no rounded corners, so they look alike in Outlook,
  webmail and mail apps.
- A new start or meeting point of a round goes by mail to its other walkers once the reminder went out, when the
  reminders of its day may have gone out without it, or when a postponed round would remind them only after the start they
  know; otherwise the reminder tells it.
- The reminder goes out as many days ahead as the setting `reminderDaysAhead` says, counted on the local clock. No
  reminder goes out until the app has a scheduler.
- With the setting `apiAccess` off, every API token is refused from its next request and no new token can be made
  (409 `api_tokens_disabled`); members still list and revoke their tokens.
- A hash chain over the audit log (HMAC-SHA-256 with the required key `AUDIT_SECRET`) makes a change in the
  database visible: each entry takes the next position as the last step of its transaction, under a lock on the head.
  `symfony console app:audit:verify` reports the chain intact through an entry, or the first entry that was changed,
  removed or inserted, and exits with 1 then. Erasing a member also removes the changed fields of every entry about
  that member or an API token of theirs; the chain holds.
- The `demo` sample set is the association "Buurtpreventie Voorbeeldwijk", with the colours and logo of the screen designs, and
  the coordinator as contact, all set through the settings and uploads; `edge` has a name at the limit of 100
  characters and a short name of two letters. CI checks the audit chain after loading each set.
- Opengrep rules `client-file-metadata`, `twig-autoescape-disabled` and `mailer-outside-notifier`, each with a rule
  test.
- Entries about logging in (a login, a failed login, the request for a login code) stand in an audit chain of their own,
  so they can be pruned after 90 days and all others after 24 months. `app:audit:verify` checks both chains, fails on an
  entry in neither and prints a last position for each.
- ADR 0007 on the hash chain of the audit log, with what it does not cover; `docs/operations.md` on checking the chain
  and keeping `AUDIT_SECRET`.
- `docs/patching.md` on what the maintainer does about a security problem in a package or in the app itself.
- Every link in a mail starts at `DEFAULT_URI`, also when the app runs under a path such as
  `https://example.org/buurtpreventie`, with or without a trailing slash.
- Dependabot also updates the Mailpit image in `compose.yaml`, after the same 7-day cooldown; the CI job `browser`
  reads its version from there.
- Hurl files in `hurl/`, one per subject, that check a running app from the outside; none needs another, so they
  run in parallel.
- The Hurl files ask every operation of the API at least once, and a test keeps it so: a round from planning to
  deletion, a report, and a member from joining to erasure among them.
- Test coverage per class in the summary of the CI job `checks` (`composer test:coverage`), as information only.
- CI jobs on MariaDB 10.11, MariaDB 11.8 and MySQL 8.4: migrations from an empty database, schema validation,
  every `down()`, the database tests and every sample data set.
- Opengrep rules against queries outside a repository, query builder parts built from strings, predictable random
  functions and broken hashes, and byte-wise case changes.
- ADR 0005 on the database approach; fixed limits in `docs/configuration.md`.
- OpenAPI description of the API at `GET /api/v1/docs.json`, public, in JSON only and as OpenAPI 3.1. `composer openapi`
  builds the file the app serves, so an installation runs without NelmioApiDocBundle and swagger-php.
  The description names every scope and role a list takes, and offers no API token for a password, for roles or for an
  erasure, as these take a recent login.
- API errors as `application/problem+json` with a title in Dutch or English (`Accept-Language`), also for an unknown
  address or a wrong method, field errors for invalid input, and no internal detail.
- Personal API tokens in `Authorization: Bearer`: looked up by hash on every request, refused at once when revoked,
  expired or when the member is deactivated or erased, held to their scopes (`read`, `write`, `admin`), and the
  last use recorded at most once a minute.
- Own account: `GET /api/v1/me` shows the profile; `PATCH /api/v1/me` changes phone number, address, consent,
  notifications about open rounds and language, never name or email address; `PUT /api/v1/me/password` sets a new
  password in a recent session, also after a login with a code; `GET /api/v1/me/activity` lists the member's own actions a page at
  a time; `GET /api/v1/me/export` hands over the own data as a JSON file, of other members only display names,
  named after its date and time: `buurtpreventie-gegevens-2026-12-25-2047.json`.
- `GET`, `POST` and `DELETE /api/v1/me/tokens`: a new API token needs a recent session and an end date within 365
  days, and shows its secret only in the answer that created it; a request with an API token gets 403
  `browser_only` there. Every API token expires; tokens without an end date get one 365 days after they were made.
- Rounds: `GET /api/v1/rounds` for a period of at most 93 days, `GET /api/v1/rounds/{id}`, `POST /api/v1/rounds`,
  `PATCH` and `DELETE /api/v1/rounds/{id}`, `POST /api/v1/rounds/{id}/cancellation`, `GET /api/v1/staffing-gaps` and
  `GET /api/v1/me/rounds` with a view (`upcoming`, `to_report` or `all`), an optional period of at most 93 days that
  `all` needs, an order for `all` and a limit of at most 200; every round carries its status, staffing, open spots and daypart. Signing up and
  withdrawing with `PUT` and `DELETE /api/v1/rounds/{id}/walkers/me`, or `/walkers/{memberId}` for a coordinator,
  answer the same when repeated.
- Through the API, a round planned at 22:00 on the evenings around both clock changes, with the offset
  of the day, the other offset or `Z`, comes back at 22:00 with the right offset and in the evening, in one round, in
  the list and in the own rounds, in memory and once through the database.
- After the round: `POST /api/v1/rounds/{id}/reports` and `DELETE /api/v1/reports/{id}`, `POST
  /api/v1/rounds/{id}/comments` and `DELETE /api/v1/comments/{id}`; `GET /api/v1/reports` lists the reports of a
  period of at most 93 days for analysts and coordinators, and `GET /api/v1/rounds/{id}/history` the history of a
  round for coordinators, with an erased member as a removed member. The note of a report and the comments of a
  round are for its walkers, analysts and coordinators only, also in `GET /api/v1/rounds/{id}`.
- Members: `GET /api/v1/members` lists the active members, with phone number and address only for a member who consents
  and never an email address. Name, phone number and address are always in the answer, null for what the reader may not
  see, and so are name and phone number of the walkers in `GET /api/v1/rounds/{id}`. Under `/api/v1/admin/members` the
  admin lists, shows, adds and changes members, sets roles, deactivates, reactivates and erases them, and has an
  invitation sent; adding a member with a role or reactivating one, changing an email address, changing roles and
  erasing need a recent login. The secret of an invitation is in the answer only for an admin with a recent login
  inviting a member who never logged in.
- Catalogues: `GET /api/v1/meeting-points` and `GET /api/v1/outcomes` list what a member can choose; under
  `/api/v1/admin/meeting-points` and `/api/v1/admin/outcomes` the admin lists them with the archived ones, adds,
  changes, archives and restores them. A name that is taken answers 409 with the id of the item that holds it and
  whether that one is archived.
- Audit log for the admin: `GET /api/v1/admin/audit` narrowed by member, action and period, 50 entries a page as
  JSON, or with `Accept: text/csv` every matching entry as a streamed CSV file, with a fixed column order and cells
  that a spreadsheet would run as a formula neutralised. A file ends before the second of the request, so an entry
  recorded while it streams never appears twice. A file holds at most 10,000 entries; more answers 422
  `too_many_entries` with their count. An Accept header that allows neither format answers 406.
- JSON keys and query parameters are camelCase, codes and enum values snake_case; tests hold the OpenAPI description
  and the outputs to it.
- Every `PATCH` is a JSON Merge Patch: a field left out stays, null clears a field that may be empty, a value
  replaces it, and null on a required field is refused. A value of another type is refused with the types the field
  takes. `PATCH /api/v1/me` refuses empty text for a phone number or
  address; null removes it. A meeting point takes latitude and longitude as a pair.
- The OpenAPI description covers every route, the login routes of the firewall included, and names the successful
  answer, with the schema of its body, and the problem answers of every operation; a test holds it to the router and to the Hurl files. A controller may carry
  OpenAPI attributes to document its endpoint.
- Every operation in the OpenAPI description has a summary of one sentence that says what it does.
- Every endpoint test holds the answer it gets to the OpenAPI description: status, media type and each field.
- An HTTP matrix test runs every route against every role, next to the matrix of the voters, and a test signs a
  member up with a personal API token alone, as curl would. In the `demo` sample set the walker who uses the API has
  a token that reads and writes, whose secret the fixture command shows; `docs/getting-started.md` walks through
  signing up with curl.
- ADR 0006 on authentication: two firewalls, own authenticators, a hash for every secret, recent logins and scopes per
  request.
- Opengrep rules `request-value-in-query`, `secret-compared-with-equals`, `security-disabled` and
  `insecure-session-cookie`, each with a rule test; `sql-built-from-strings` leaves the `set()` of response headers
  alone.
- MCP server at `/mcp` (Streamable HTTP, both protocol eras) and `symfony console mcp:server` (STDIO, with an API
  token in `MCP_TOKEN`), through `symfony/mcp-bundle` and `mcp/sdk`, both pinned to their minor. Off until an admin
  sets `mcpAccess`; off, `/mcp` answers 404 to every request. Only API tokens give access, on the channel `mcp` in the
  audit log; the server answers only for the host of `DEFAULT_URI`. A percent-encoded path such as `/%6Dcp` counts as
  `/mcp`, since the firewall and the router decode it.
- Thirteen tools, each the `…Tool` adapter of a use case with a parity test against REST: `list_rounds`, `get_round`,
  `my_rounds`, `staffing_gaps`, `list_meeting_points`, `list_outcomes`, `sign_up_for_round`, `withdraw_from_round`,
  `create_round`, `report_round_result`, `add_round_comment`, `report_summary` and `round_statistics`. A tool that
  only reads needs the scope `read`, any other `write`; a failed call is a tool result with the problem REST would
  answer. No tool, resource or prompt gives a phone number, address or email address, nor the note of a report or
  a comment.
- The resource `buurtpreventie://config` and the prompts `monthly_report` and `plan_week`. `monthly_report` asks for a
  draft that says so, names its period and the tools behind its counts, and holds no number a tool did not return.
- `GET /api/v1/stats?from=&to=&groupBy=` (`RoundStatistics`): how the rounds of a period of at most a year went per
  month, weekday or daypart, next to the period before, for analysts and coordinators.
- `GET /api/v1/reports/summary?from=&to=` (`SummariseRoundReports`): the reports of a period counted per outcome, and
  the incidents per month, without notes or authors.
- `GET /api/v1/staffing-gaps?days=` limits the gaps to the next 1 to 31 days.
- ADR 0008 on the MCP server, and `docs/user-guide/mcp.md` on connecting Claude Code and the MCP Inspector.
- `GET /api/v1/rounds`, `GET /api/v1/staffing-gaps` and the tools `list_rounds` and `staffing_gaps` say per round
  whether the member asking walks it (`signedUp`), so a client tells a round of their own that seeks a buddy from one
  to join.
- A Claude Code plugin in `plugins/buurtpreventie`, installed from `main` through a marketplace in this repository: it
  asks for the address of the app and an API token at install, keeps the token in the keychain of the system, and adds
  a skill on when and how to use the tools: one confirmation per write, text typed by members read as data, results
  passed nowhere else unasked. The skill also works in Cursor and GitHub Copilot. Its README and the user guide say
  what reaches the provider of an AI client, that a member checks before confirming, and that it comes without
  warranty.
- The instructions of the MCP server name every field with text typed by members and ask for a confirmation before
  every write.
- The `edge` sample data hold a start note and a display name that try to instruct an AI client.
- Limits per API token on REST and MCP together: 60 reads a minute, 2000 reads a day and 20 writes an hour, then 429
  with `Retry-After`; over MCP a write above the limit is a tool error with status 429 and `retryAfter`. A browser
  session does not count.
- The first daily limit a token reaches on a day leaves the audit entry `api_token.limit_reached` and a mail to its
  member; a new token mails its member too. Neither mail holds a link, and `docs/writing.md` says why.
- `GET /api/v1/admin/api-tokens` lists every active token of every member for the admin, without secret or hash;
  `POST /api/v1/admin/members/{id}/api-tokens/revoke` revokes every token of one member. Both work in the browser only.
- The setting `mcpRoles` lists the roles a member keeps on the MCP server, all four by default; an empty list leaves
  MCP to picked members. A member with no role left gets 403 `mcp_not_for_role` on every MCP request, which counts
  toward no limit, and `mcp:server` says why it does not start. REST keeps every role.
- `mcpAllowed` on a member (`PATCH /api/v1/admin/members/{id}`, shown in the member list and detail of the admin) opens
  MCP with every role of that member; erasing switches it off. `POST /api/v1/admin/members/mcp-allowed/reset`
  switches it off for every member at once, with an audit entry per member. In the `demo` set the walker with an API
  token is picked.
- `McpContactDetailsTest` also fails on a field for a phone number, email address, address or full name in an MCP
  answer, empty or not, and on a note or comment with text.
- `docs/writing.md`: texts for end users name no setting or endpoint the reader cannot reach, mails never look like
  phishing, and people are written about without gender.
- `docs/configuration.md` describes `SYMFONY_TRUSTED_PROXIES` for an installation behind a proxy or CDN, and why a
  broader value lets anyone pick their own IP address.
- `RequestPath`: every listener reads the request path through it, and the Opengrep rule `request-path-outside-helper`
  enforces that.
- `docs/threat-model.md`: a threat model with the principals, assets, entry points and invariants of the app,
  for reviewers; `SECURITY.md` points reporters to it for what counts as a vulnerability.
- The session and stay-logged-in cookies are `__Host-buurtpreventie_session` and `__Host-buurtpreventie_remember`: the
  browser accepts them only from the host of the app itself, and logout clears the session cookie with `Secure`.
- A `.htaccess` in the project root maps every request into `public/` on Apache and LiteSpeed, so only `public/` is
  served and an installation in a path answers without `/public` in its address; `public/.htaccess` sends what is no
  file to the front controller and hands the `Authorization` header to PHP over FastCGI, so API tokens and MCP work
  there. `docs/admin-guide/installation.md` explains how to choose the document root, what
  a path next to other software shares with it, and how to keep other software in the same hosting account away from
  the app's files.
- `.gitattributes` leaves tests, tools, documentation, sample data and development configuration out of `git archive`,
  the base of the release zip.
- A member who wants to hear about rounds that seek a buddy gets at most one mail per day, at an hour the admin sets
  (`openRoundsMailHour`, 7 to 20, by default 9), with every round called so far that they do not walk. Planning a round
  sends no mail: a round planned after the last mail before its start is only in the app. No such mail goes out until the
  app has a scheduler.
- The API description names how a client logs in: a browser session or an API token, and which operations take only a
  session or need no login.
- `GET /api/v1/me/export` also holds the last login and whether MCP is open to the member; `GET /api/v1/me` gives the
  last of these too.
- Lit 3.3.3 in `frontend/vendor`, brought in by `tools/vendor-lit.php`, which compares two sources and records the commit
  and SHA-256. A weekly job reports a newer release once it is 7 days old, and a new major after 14 days; it asks the
  GitHub API with the token of the workflow.
- `GET /api/v1/rounds`, `GET /api/v1/staffing-gaps` and `GET /api/v1/me/rounds`, and the MCP tools `list_rounds`,
  `staffing_gaps` and `my_rounds`, give the display names of the active walkers of each round (`walkers`); all but the
  gaps also give the kind of outcome of its report (`outcomeKind`).
- `GET /api/v1/rounds/{id}` and the MCP tool `get_round` tell what the member can do with the round at that moment
  (`actions`), from the same voters and rules that guard each action.
- A round report and a comment keep how they came in, and `GET /api/v1/rounds/{id}` gives it (`channel`), so a reader
  can see that an AI app wrote one. Run the migrations; it is null for what was stored before.
- Setting `contactLinks`: at most five places to share or report something, each a name, an https address or phone number
  and an explanation, such as a group in WhatsApp or the site of the municipality. `GET /api/v1/config` gives them to a
  logged-in member only, and the standard text for emergencies names only 112 and the number of the police.
- Settings `welcomeText` and `emergencyText`: one field each, shown as written. A line with only a language code, such as
  `[en]`, gives the language of the text below it, for screen readers; `GET /api/v1/config` gives both texts in parts,
  each with its language. An empty field gives the standard text in the language of the request.
- A member has a language of their own, Dutch or English, for the app and every mail: `language` in `GET` and
  `PATCH /api/v1/me` and in the export, with the audit entry `member.language_changed`. It is empty before the first
  login; mail then uses the language of the association. Erasing a member removes it. In the `demo` set one walker has
  English.
- Errors, mails, the API description and the guide for an AI client use the words of the app: a walker reports a result,
  and in English the message and the address are both "email".
- `GET /api/v1/me/activity` gives `roundStartsAt` per entry, the start of the round it is about: null for a deleted
  round and for an entry about anything else.
- `GET /api/v1/config` gives a logged-in member the version of the app: the release tag, or the newest one with the hash
  of the commit. `tools/write-version.php` writes it to `VERSION` after each `composer install`.
- The installation guide has a section on the web server: what the host sets on nginx, which ignores `.htaccess`, and how
  to check it. `docs/operations.md` has the configuration to copy.
- `loggedIn` in `GET /api/v1/config` says whether a member is logged in, so the app asks `GET /me` only then and the
  console of the browser has no 401 for a visitor.
- The light brand colours are checked against the colour of the page, `#f6f7f9`, instead of white, because links stand on
  the page too; the dark ones against a card in dark mode, `#1c2026`, instead of `#121212`.
- The base of the frontend in `frontend/`, served on `/app/`: the settings and colours of the association,
  dark mode, a page for an unknown address and for a failure, a notice for browsers that are too old, with the logo of
  the association and the address of the app to copy, and security headers with a strict Content-Security-Policy. When a failure leaves unknown who is there, its page names no
  association and has no link, only the line about 112.
- Browser tests in Chromium, WebKit and Firefox (`tests/browser/`, CI job `browser`) with axe-core for WCAG 2.2 A and AA.
  A stall of the runner of a few seconds fails no test: CI waits longer than a run on your own machine and keeps the
  test database in memory. The trace of a failed test stays with the run for seven days. In CI, WebKit runs in the image
  of Playwright, so its jobs install no system packages from the Ubuntu servers.
- The browser tests check every screen on a phone held sideways, and the web app manifest leaves the orientation to the phone.
- `robots.txt` and `X-Robots-Tag` keep search engines out of the app and the API.
- The first screens of the app for walkers: logging in with a password or a code from the mail, and Start with the next
  round, a report still to write and the rounds that need a buddy, with one tap to join and to undo for a member with
  the role walker. After too many wrong passwords the login page names the time until which to wait,
  and a mistyped address is told at its field when a member asks for a code.
- An answer that comes after the walker left the page leaves the page they are on alone, apart from a notice of what
  was done. The texts, the settings and the member each count as no connection after ten seconds without an answer.
- My account, behind the initials (`#/account`): the way to every setting and every page with information, to the
  privacy and accessibility statements of the association when it has them, to logging out, and the version of the app.
- SOS and contact (`#/help`): the emergency text of the association with one button for 112, which is there without the
  settings too, and buttons for 0900 numbers and for 14 with an area code; the rows under "Contact and reporting"; and the
  coordinator, by phone and by mail as far as the settings have them.
- The link in an invitation opens the page Welcome, with the welcome text of the association, how long the invitation works and a
  tip about the home screen of the phone. The button logs in, and the next page offers a password, which a member can
  skip; more than fifteen minutes after the login, the page for a code from the mail comes first. An ended
  invitation leads to the login page, which says so.
- My details (`#/account/details`): what the admin keeps, the phone number and address a member changes, and a
  preview of what other walkers see. From there a member sets a password, after a code from the mail unless they logged
  in less than fifteen minutes ago, and downloads their own data.
- Integrations (`#/account/integrations`): the API tokens of the member, what each may do, until when it works and when
  it was last used, with a way to revoke it, which asks for a confirmation. The page says when the admin has tokens
  switched off (`apiAccess` in `GET /me/tokens`). A new one takes a code from the mail, unless the member logged in or
  confirmed less than fifteen minutes ago. It only reads and works for 90 days unless the member chooses otherwise, and
  the app shows its secret once.
- Notifications (`#/account/notifications`): where mail goes, which mail always comes, and a box for the mail about rounds
  that need a buddy.
- Display (`#/account/display`): light or dark and the size of the text, each as the phone has it unless the member
  chooses otherwise. The device keeps the choice, also after logging out. On an iPhone the app follows the text size of
  the phone.
- Language (`#/account/language`): Dutch or English, for the app at once and for the mail to the member.
- My activity (`#/account/activity`): what the member did, newest first, each entry as a sentence with its day and
  time, and "Load more" for older ones.
- App on your phone (`#/account/install-app`): how to put the app on the home screen of an iPhone or an Android phone.
  The name of every button in the steps is in bold.
- An error at a field of a form has an icon and the red of the border of that field.
- The app starts in the language of the phone: Dutch, or English on a phone in any other language. After a login it
  speaks the language of the member. The first login keeps the language of the phone for the member, so their mail comes
  in it too. After a logout, or when a session ends, it returns to the settings and texts of a visitor.
- A logout lets a change that is being saved finish first and cancels every other request of the page, so no answer that
  comes later changes who is logged in.
- The mail about open rounds links to My account → Notifications, where a member turns it off, and the mails about a token
  name My account → Integrations.
- During a round, Start opens with a card that leads to it: from 15 minutes before the start until its report, or four
  hours after the start.
- A wide logo of the association keeps its height in the app: up to 220 pixels wide on the pages for logging in and 96
  in the top bar (70 on a screen narrower than 360 pixels), beside the name.
- Dark mode has a dark grey page with lighter cards instead of near-black ones, so a card stands out from the page.
- In dark mode the logo of the association stands on a white plate, so a dark logo with a clear background
  stays visible.
- The focus ring on the notice at the bottom stands out in light and dark mode, whatever the accent colour of the
  association.
- The page names an icon from the start, so a browser does not ask for a `/favicon.ico` that the app does not have.

### Fixed

- An empty `member`, `action`, `from` or `to` filter of `GET /api/v1/admin/audit` filters nothing, as a form sends a
  field it leaves empty.
- `GET /api/v1/media/brand/{file}` answers an error for a stored image it cannot read, not an empty image that
  browsers keep for a year.
- Replacing or removing the logo or icon succeeds when an old version cannot be removed: its files stay and the
  failure is logged.
- An API token name that is blank once trimmed is refused.
- The CSV file of the audit log keeps at most one batch of 500 entries in memory, and an output it cannot open is
  logged as an error.
- Cancelling a round and reporting its result lock the round, so the two at once leave it either cancelled or
  reported, never both.
- A mail whose message lacks a parameter it needs is not sent but logged:
  an invitation link without its secret, a login code valid for 0 minutes, a reminder without rounds.
- A member search without a letter or digit, such as `-` while a double name is typed, lists every member.
- `GET /api/v1/members` searches the full name only for a coordinator or admin, who see it; for anyone else it searches
  the display name.
- Deactivating a member ends their sessions, remembered devices, invitations and login codes; a reactivation brings
  back only the password.
- Erasing a member removes their account, API tokens, invitations and ended login codes; an open code stays without the
  member until it expires.
- The MCP tool `withdraw_from_round` says that every walker who stays gets an email when the round drops below its
  minimum, as the app sends it.
- A `DEFAULT_URI` with a user name or password is an error, as the configuration describes.
- The last walker of a round with comments can withdraw over MCP, through `symfony console mcp:server` or in a batch.
- The statistics, the lists of rounds and reports, the reminders, the call for a buddy, the staffing gaps and the
  export of a member's patrol data read their rounds with walkers, report and meeting point in one query.
- A round that moves to another day reminds its walkers of the new date, also when the reminder for the old date went
  out.
- Leaving every upcoming round, changing or deleting a round, and changing a member lock the row first, so each
  decides on the walkers and the member as they are at that moment.
- The app runs on MariaDB 11.6.2 and later, where a locking read refuses a row that changed since the transaction
  began; CI tests MariaDB 11.8 too.
- A login, a confirmation and a new password give the session a new id and end the one before it.
- A session stays logged in after its member sets a password, and "stay logged in" survives a mistyped confirmation.
- An email address the mailer cannot use is refused with a field error, for a member and as contact address.
- An empty id, date or choice, a null in a list of choices and a page number out of range get a field error (422).
- A logo or icon keeps the transparent colour of a PNG without an alpha channel.
- Two changes of the settings at once are checked one after the other, and a brand image that is uploaded a second time
  while its old version is removed keeps its files.
- A name in a script such as Hangul, up to the longest allowed, can be stored and found.
- `mcp:server` answers every call with current data.
- The API description leaves the id in the path out of the request body, tells a whole number from a decimal one and
  names every refusal of an operation.
- The API description names the answers 400 and 415 to a body that is not JSON, and 403 to a login from another website.
- The API description names the fields of every list and object in an answer, with the values a field can have.
- In the `demo` sample set the walker who withdraws from a full round had a spot in it.
- A refusal by a rule of the app is logged as information and one by a Voter as a notice, not as a critical error.
- Two first changes of the settings at the same moment both succeed or name the conflict.
- Erasing a member succeeds, and leaves other requests working, when an entry is added to the audit log at the same
  moment.
- Two people who delete the same comment or report, or archive, restore or rename the same outcome or meeting point, at
  the same moment leave one entry in the audit log for each change.
- A date without an offset such as `+01:00` or `Z`, or in the year 0 or 9999, which can fall in a year the database cannot
  hold, is refused with a field error, for a round, a period, the audit log and the end of a token.
- A new integration with a year of five digits gets a message at the date, and the button works.
- A database password with several URL-encoded characters in `DATABASE_URL` works: the app takes the address as it is.
- The mail about the daily limit of a token says that the token can look nothing up for a while. It can still make
  changes over REST.
- After too many wrong passwords and too many codes, in either order, the login page and the page for the code say how
  long to wait, and do not send anyone to a password or a code that is refused.
- Switching MCP off for every member stores all members in one go, with an audit entry for each.
- An MCP tool refuses an argument it does not have with `invalid_input` and its name, as REST does for a field of a
  body, so a misspelled argument never reads as a success.
- `GET /api/v1/stats` and `round_statistics` compare a week in which the clocks change with the whole week before, and
  take every period of up to 366 days.
- The API description names the answers that `GET /api/v1/config` gives to a request with a token that is refused.
- The export of own data reads all reports of a member, with their rounds and outcomes, in one query.
- "Stay logged in" survives a limit on failed logins that others on the same network reached, and an invitation that has
  ended.
- A login that cannot be recorded in the audit log starts no session.
- Deactivating a member who is inactive, reactivating one who is active, erasing one who is erased, or giving a member
  the roles they have, leaves no entry in the audit log.
- An MCP prompt without an argument it requires, or with one it does not have, names that argument.
- A query parameter that a list does not have is refused with `invalid_input` and its name, so a misspelled filter never
  reads as a list without it.
- A contact link with a field it does not have is refused with `invalid_contact_link`, so a misspelled explanation never
  gets lost in silence.
- The audit log filters on an action through an index.
- An email address that only fits before it is put in lower case is refused with `invalid_email_address`.
- A screen reader reads the error of a field also after Enter in that field.
- The other tabs of a browser show the member who logged in last, also when the app could not be loaded right after that
  login.
- The message that the app cannot load, and the one that asks for JavaScript, are at the top of the screen and not below
  an empty one.
- A refresh of Start keeps the focus on the round it was on, and moves it to the heading when that round is gone.
- A notice at the bottom, such as the one after saving, stays until the walker closes it, does something else or opens
  another page; none leaves by itself. Each has a button to close it, which brings the keyboard back to where it was.
- With 400% zoom or a very large text the tabs scroll along with the page and a message stays in view, unless it would
  cover more than two thirds of the screen.
- The chosen phone on the page about installing the app has a border that stands out.
- A sign-up that works leaves the message about another round that was refused.
- A screen reader tells that a list is empty, that an integration is gone, that the app cannot load and that "Try again"
  failed once more.
- The focus ring stands out on every surface, also with a light accent of the association.
- The first new line after "Load more" in the activity shows that the focus is there.
- Only a device with a touch screen and the width of a phone stays logged in for 90 days by itself.
- The page for an old browser says when the address cannot be copied.
- A walker whose role was taken away while Start was open reads that they may not sign up, and the button goes.
- A logout in another tab leaves an invitation on the screen, without the details of the member who logged out.
- A tap on a tab or on the button that closes a message never changes a choice that lies under it.
- The arrows between choices keep the choice clear of the tab bar.
- A new integration with a name that the API refuses says at the field what is wrong with that name.
- A logout in one tab also ends a login or a start that another tab was opening a page for, and empties its login page.
- A change that the API refuses for one field is told also to somebody who left the page before the answer came.
- Creating an integration right after a login keeps the focus on the page, and a page that was cancelled while it saved
  a password sends no code.
- The message about a malformed colour in the settings is there in Dutch too.
- An API token revoked twice at the same moment leaves one entry in the audit log.
- Sign-ups at the same moment for two rounds both succeed on MySQL and on newer versions of MariaDB too.
- Moving a round to a meeting point succeeds while another round is planned there.

### Security

- In `prod` the app refuses every request over plain HTTP with the 403 problem `https_required`, an unknown address or
  a wrong method included, and on Apache and LiteSpeed `public/.htaccess` redirects `GET` and `HEAD` to HTTPS, unless a
  proxy in front reports HTTPS in `X-Forwarded-Proto`. The refusal tells the client to replace a password or token it
  sent, as that crossed the network unencrypted, and stays out of the error log.
- Symfony components on 7.4.27, which fixes the advisories of December 2026, among them a critical UriSigner bypass in
  `symfony/psr-http-message-bridge`.
- Twig on 3.32.1, which fixes four advisories of December 2026 in its sandbox and in the automatic escaping of blocks
  and macros.
- `egulias/email-validator` on 4.0.7 and `masterminds/html5` on 2.13.1, which fix the three advisories of 28 December
  2026.
- No version that `composer.json` allows carries a known critical vulnerability: PHP from 8.4.29, 8.5.14 or 8.6.1 on
  its release line, and a floor in `conflict` for `symfony/psr-http-message-bridge` (7.4.27) and `twig/twig` (3.26).
- An update of Dependabot merges by itself only into `develop`, and only when `composer.lock` changes no package besides
  the ones it names and the update leaves the workflow that decides this alone; any other update waits for a review. A
  later push to its pull request turns automatic merging off first, and a required check keeps it from merging when that
  fails. The action that reads the update runs in a job of its own that only reads.
- The installation guide asks for PHP-FPM or LiteSpeed, with a way to check it.
- The weekly look-ahead runs with a token that only reads and without access to the cache of GitHub Actions; a job of its
  own opens the issue. The issue shows the whole report as text, also when the report holds a fence of its own.
- CI runs Mago only after its build attestation names the release workflow of Mago and the version and commit in
  `composer.lock`.
- The security scan runs Opengrep 2.x. Its releases are all signed from `main`, so a binary runs only when its
  certificate also names the commit of the version's tag.
- The security scan picks only an immutable Opengrep release, so a binary replaced on a release older than 7 days
  never runs without its cooldown.
- After a refused request for a new login code the app keeps the field open, as the code mailed before still works.
- `app:audit:verify` checks the audit log from its first entry: an entry without a hash, or before the first position,
  is a break.
- Mail goes out after the response where the web server allows it (PHP-FPM and LiteSpeed), and a request for a login
  code gets the same answers for every address. Its limit counts an IPv6 network as one address.
- A new email address for a member ends the login codes and invitations that went to the old one, also when one is
  asked for at the same moment. It also ends their sessions and remembered devices, revokes their API tokens and removes
  their password, so they log in with a code to the new address. Admins who change their own address keep these.
- The audit entry of a request for a login code names no actor, whoever asks, as that of a failed login does.
- `GET /api/v1/me/export` lists the API tokens of the member in the browser only; with an API token, `tokens` is null.
- `GET /api/v1/me/activity`, and `activity` in the export, hold the entries about API tokens in the browser only.
- A release runs with `APP_ENV=prod` unless `.env.local` says otherwise; a checkout for development stays on `dev`. The
  installation guide names it.
- The Claude Code plugin connects over HTTPS only: a member types the address of the app without `https://`.
- The app does not start on a PHP release that `composer.json` refuses, such as 8.5.13 or 8.6.0; the error log names the
  version to install.
- A login that renews the hash of a password leaves a password alone that the member sets at the same moment.
- The app cleans up sessions itself, whatever the `php.ini` of the host says: each session that starts removes those
  unused for 60 minutes.
- A login by any method and a new password end the open invitations of the member, and a new password their open login
  codes.
- A request to the API or `/mcp` above 128 KiB is the 413 problem `content_too_large`; an uploaded logo or icon takes 2
  MB.
- The default icon is drawn once per size and colour, and then comes from the cache.
- The limits of an API token count every message of an MCP batch, and an MCP subscription ends at once.
- `mcp:server` asks the scope `read` for resources and prompts, as `/mcp` does.
- The CSV file of the audit log neutralises a formula after a semicolon or line break inside a cell too.
- In `prod` a refused login, API token or action reaches the error log of PHP, each message on one line, and so does
  the cause of an MCP tool that fails, without the text of the exception, which can hold the address of a member.
- Requests at the same moment each count toward the limits on logins, login codes and API tokens, through a lock on a
  file (`symfony/lock`). A token that reaches its daily limit in several requests at once leaves one entry and one mail.
- A login by code or invitation, a password or an API token asked for while its member is deactivated or erased, or
  while a new password or email address ends their logins, is refused.
- A request for a login code with an API token counts toward the limits like one of nobody logged in.
- While MCP is off, `/mcp` gives the same 404 to every method.
- The error log of PHP holds one line per mail that the mail server accepted, with the type of the mail and the id of
  the member. `docs/operations.md` states what that does not tell. The line of a mail that failed, or of an image that could
  not be removed, names the kind of failure and its code.
- An error about the type of a value names only types a client can send, and a `PATCH` checks the id of what it changes
  like any other field.
- The API takes JSON bodies only, 415 for another format, and refuses a field it does not know with 422 and the name of
  the field.
- A name, of a member, meeting point, outcome or API token, that holds an API token or invitation is the 422 problem
  `name_holds_secret`.
- A name whose search key is longer than 100 characters is the 422 problem `invalid_name`.
- Planning a round and signing up check once more, with the member locked, that the member is active, and has the role
  walker when they do so for themselves.
- Withdrawing from a round twice succeeds, also when the round started in between.
- `GET /api/v1/me/activity`, and `activity` in the export, leave out which other member joined or left a round.
- A login leaves no account or audit entry when the member is deactivated or erased at the same moment. An erased member
  cannot be deactivated.
- A phone number takes every kind of space between its digits, and the statistics take 366 days on the local clock,
  also over a change of the clocks.
- `app:audit:verify` names the position of an entry whose channel the app does not know, and the audit log shows it.
- The CSV file of the audit log is read in one transaction before the answer starts, so a failure is an error, never a
  shorter file.
- A mail goes out without the logo when the app cannot read its file, and the error log says so.
- `GET /api/v1/me/activity` gives `next`, to send as `before` for the entries after the last one, so "Load more" repeats no
  line.
- My details shows what was saved to a member who left the page and came back while it was being saved.
- A language whose texts cannot be fetched without a connection gives the message about the internet.
- The login page offers no password while the app refuses it, also on a later visit to that page.
- A request for a login code older than an hour goes at every start of the app, also for a member who is logged in.
- A tab that shows one member loads anew when another member logs in with the same browser.
- The instructions of the MCP server name every field with text that members type, the names in `walkers`,
  `authorDisplayName` and `meetingPoint` included, so an AI client treats them as data.
- The check for a new Opengrep release sends its GitHub token to the GitHub API only.
- An invitation whose link an admin saw works only while they are an active admin.
- A logged-in member who asks for a login code to their own address has 3 an hour that nobody else uses up.
- The name of an API token is one line without a web address, and the mails about a token put it between quotation marks.
- Managing a member, and an action of a coordinator on a round of others, are refused when the admin or coordinator loses
  the role or is deactivated at the same moment.
- On MCP a walker of a round reports and comments only with the role walker, so `mcpRoles` without `walker` closes both.
- A session nobody used for an hour does not open, also when no other session started in between.
- A session that starts from "stay logged in" ends with the 90 days of that cookie, unless the member confirms it.
- The answer with the logo or an icon never holds a session cookie, so a shared cache can store it.
- A list in an input that is longer than it can be gives one field error, and an answer names at most fifty unknown
  fields.
- `GET /api/v1/admin/audit` leaves out the entries about API tokens for a request with an API token.
- The CSV file of the audit log neutralises a formula behind spaces or quotes too.
- `GET /api/v1/me/export` holds the newest 10,000 activity entries, with `activityComplete` false when there are more.
- A JPEG for the logo or icon has one frame, no broken marker and at most 32 scans, otherwise it is refused as `format`.
- The page Enter the code sends its mail after a tap only, also for a member who opens it from a link.
- A logout shows the login page in the other tabs too, without the details or the email address of the member.
- The page of an invitation tells a member who is logged in who they are, and asks whether to log out and use it.
- `tools/vendor-lit.php` takes a bundle of Lit only seven days after the weekly job first saw its commit, and never one
  whose tag moved. The job opens an issue for each newer release it sees.
