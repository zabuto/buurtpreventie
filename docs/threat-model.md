# Threat model: Buurtpreventie
<!-- threat-model-format: 1 -->

A statement marked `(assumed)` is not shown by the repository.

## System
A Symfony 7.4 app for one neighbourhood watch association: members plan rounds on foot, find a buddy and report back.
Entry points, all calling the same use cases: REST under `/api/v1`, MCP at `/mcp` (Streamable HTTP) and over STDIO, and
console commands. One installation per association, with one or a few admins, on shared hosting, on its own subdomain
or in a path, in an account that may hold other software. A release runs in `prod`, HTTPS only (I37);
on Apache and LiteSpeed `public/.htaccess` redirects `GET` and `HEAD` to it; the host has a certificate (assumed). HSTS
goes out on API and MCP answers only once `HSTS_MAX_AGE` is above 0 (default 0). Built for a server without a proxy or CDN in front: per-IP limits use the
connecting address; behind one, the operator sets `SYMFONY_TRUSTED_PROXIES` to its addresses only. The document root
is `public/`, or the project sits in the web root of an Apache or LiteSpeed host that reads `.htaccess` (assumed). PHP
runs as PHP-FPM or on LiteSpeed, so an answer leaves before the work after it (assumed; the installation guide asks for
it, and I1 rests on it). The
operator publishes SPF and DMARC where the DNS allows, DKIM where the host signs mail, and redirects the legacy app's
addresses to fixed targets (assumed). `.gitattributes` keeps `tests/`, `hurl/`, `tools/`, `docs/`, `plugins/` and
`src/SampleData/` out of `git archive` (`tests/Release/`); the release zip is built from it (assumed), the plugin
ships through the marketplace (S9). The app for walkers is static files on `/app/` (S12). Planned, each with a surface
once it lands: an installer behind a one-time token, the tick (`POST /api/v1/system/tick`) behind a secret key, and the
legacy import.

## Principals
- P1 Anonymous client on the internet. Controls: every path, header and body sent to `/mcp` and the public paths under
  `/api/v1/`: `health`, `docs.json`, `config`, `manifest.webmanifest`, `auth/`, `media/brand/`. Trusted for: nothing.
- P2 Other site in a member's browser: a cross-site page, a sibling subdomain (same-site for `SameSite=Lax`) or, in a
  path installation, software on the same origin. Controls: requests the browser sends with the member's cookies, and
  cookies it sets for the parent domain. Trusted for: nothing.
- P3 Database-only attacker. Controls: the database rows (a copy or write access), not the files. Trusted for: nothing.
- P4 Other software in the same hosting account, such as the association's website, running as the same system user
  (assumed). Controls: every file the account can read or write, `shared/` and `var/` included. Trusted for: nothing.
- P5 Upstream maintainer of a Composer package, an npm package of the browser tests, a GitHub Action or a service image
  in `compose.yaml`. Controls: the code of a release Dependabot proposes; `dependabot-automerge.yml` merges a patch, or
  a minor update from 1.0 on, once CI is green, and only when no other package in `composer.lock` changes. An npm update
  can change other packages in `tests/browser/package-lock.json` without a check: nothing of them reaches an
  installation, but they run in the CI job `browser` and on developer machines. The CI job `browser` runs the Mailpit
  image a pull request proposes, and the image of Playwright in the version of the npm package, with a token that only
  reads the repository and without secrets. Every image of `compose.yaml` reaches developer machines. Trusted for: that
  release.
- P6 Holder of an API token, leaked ones included. Controls: method, path, body and MCP tool arguments. Trusted for:
  what its member may do, narrowed by its scopes and, on MCP, by `mcpRoles` unless the member has `mcpAllowed`.
- P7 AI client of a member: reads text other members typed (names, meeting points, outcomes, `startNote`,
  `cancelReason`) and may follow instructions in it. Controls: tool calls with the member's token. Trusted for: as P6.
- P8 Walker: a logged-in member with the role `walker`. Controls: their own sign-ups, new rounds, reports and
  comments on rounds they walk, cancelling such a round, changing or deleting one they walk alone, own contact details
  and consent, own tokens. Trusted for: acting for themselves only.
- P9 Analyst or coordinator. Controls: as P8. Trusted for: reading reports with notes and statistics; a coordinator also
  for reading round history, full names and the phone numbers walkers share, sending any member an invitation, acting
  for a member in a round, and reporting on, commenting on, changing,
  cancelling and deleting any round, and removing any report or comment.
- P10 Admin. Controls: members, roles, settings, brand images, catalogues and every token; reads the audit log. Trusted
  for: the administration of one association; not for reading secrets (token secrets, password hashes, `AUDIT_SECRET`)
  or for rewriting the audit log unseen.
- P11 Operator. Controls: the files, the secrets in `shared/`, console commands. Trusted for: everything.

## Assets
- A1 Personal data of members: names, email addresses, phone numbers and addresses; other members see a phone number or
  address only with consent, and an email address never; an admin sees them all.
- A2 Notes of reports and comments: free text by residents, not officers, about places and addresses, possibly
  indirectly about a person. Readable only by the walkers of the round, analysts and coordinators.
- A3 Accounts and credentials: sessions, remember-me cookies, login codes, invitations, password hashes, API tokens.
- A4 Roles: whoever gains `admin` or `coordinator` controls the association's data and its members.
- A5 Integrity of the audit log and its hash chain: the record of who changed what.
- A6 Availability of the app for walkers on shared hosting.
- A7 The round schedule: when and where rounds walk and which lack a buddy, so when a neighbourhood goes unwatched.
  Members read it, their tokens too while `apiAccess` is on (the default); MCP also needs `mcpAccess`, off by default.

## Wanted
- W1 A member, a token holder, an anonymous client or another site (P2) acts as another member or with a role or scope
  they lack, or a cookie set elsewhere puts a member in another session. Where: S1, S2, S3, S4, S5, S6, S11. Why: roles
  and scopes are the only boundary inside one association, whose website can share its domain.
- W2 Notes, comments, contact details or the round schedule (A1, A2, A7) reach someone the rules exclude, over REST,
  MCP, mail or export, or login, login code or invitation answers or timing show whether an address is a member's.
  Where: S1, S3, S4, S6, S7. Why: addresses identify people; membership and unwatched hours stay private.
- W3 A file outside `public/` is served, or a secret or credential is written outside `shared/`, such as to a log.
  Where: S1, S2, S11. Why: these secrets sign remember-me cookies, open the database or act as a member.
- W4 A session, login code, invitation or token stays usable after it ended, expired or was revoked, or after its
  member was deactivated or erased, beyond N4 and N7. Where: S1, S2, S11. Why: revocation is the answer to a leak.
- W5 A change without its audit entry, or an audit log changed by P3 or P10 without `app:audit:verify` showing it,
  beyond N1. Where: S3, S6. Why: the log is how an association answers who did what.
- W6 A denial of service as V4 defines it, such as through image decoding, CSV export or mail.
  Where: S2, S3, S5, S6, S7. Why: shared hosting has little headroom.
- W7 An update reaches `main` unreviewed: `dependabot-automerge.yml` merges more than a patch or a minor update from 1.0
  on, or a Composer package it does not name, the cooldown of I31 stops holding, or `main` takes a change outside a pull
  request with a green "CI passed" (its branch protection, in `docs/operations.md`). Where: S10. Why: what merges ships
  in `vendor/` to every installation.

## Not wanted
- N1 By whoever can write to the database (P3): removing the newest audit entries and setting the chain head back,
  emptying the changed fields of an entry so it looks erased, or changing the actor's name in an entry. Reason: accepted
  risk; the operator notes the last position of both chains elsewhere, and an entry keeps its time, actor id, action and
  subject checked. Source: `docs/adr/0007-audit-hash-chain.md`.
- N2 Rebuilding a fitting audit chain by whoever can read `AUDIT_SECRET` from the files.
  Reason: the chain guards against a database-only attacker, not a server-wide one. Source: ADR 0007.
- N3 What software on the same origin can do in a path installation: receive the `__Host-` cookies and pass
  `SameOriginGuard`. Reason: operator choice. Source: owner decision; `docs/admin-guide/installation.md` warns.
- N4 What a running `mcp:server` keeps until it restarts: a token that was revoked or expired, the access and roles of a
  member who was deactivated or erased or lost a role, outside the actions that check the member again (I49), and its
  access after `apiAccess` or `mcpAccess` went off. Reason: trusted principal, as running it takes the files and
  `DATABASE_URL` (P11). Source: `docs/adr/0008-mcp-server.md`.
- N5 Other software in the hosting account (P4) reading the app's files, `shared/` included. Reason: only the hosting
  can prevent it (an account of its own, or `open_basedir`). Source: `docs/admin-guide/installation.md`.
- N6 No HSTS while `HSTS_MAX_AGE` is 0, the default. Reason: operator choice, as a browser that has HSTS locks
  visitors out once the certificate is lost. Source: `docs/configuration.md`.
- N7 A copied remember-me cookie that keeps working after its member logs out, until a new password, a deactivation, a new
  email address given by someone else or its 90 days, counted from the login or from a new password set on that device, end it. Reason: accepted risk; the copy takes access to the device or browser, and a session from the cookie
  passes no action of I6 without a login code or the password. Source: `docs/adr/0006-authentication.md`.
- N8 Failed logins on one address from many IP addresses, which no limit counts together. Reason: accepted risk; a
  password has at least 15 characters and is not easy to guess, and a limit per address would let anyone keep a member
  from logging in with it. Source: ADR 0006.
- N9 A request that another tab sent before a logout and that the API handles after it, so its answer opens a session on
  that device, without "stay logged in". Reason: accepted risk; the tab in which the member logs out cancels its own requests only, and ending the
  cookie at the API takes a table of devices. Source: ADR 0006.
- N10 Somebody on two or more networks who uses up the six login code requests an hour of an address, so a member who is
  logged out gets no code for that time. Reason: accepted risk; the password keeps working and a logged-in member has
  requests of their own, while a higher limit gives more guesses at the codes of an address. Source: ADR 0006.

## Validation
- V1 A finding names the principal, the request, tool call or command it sends, and the path from the entry point to
  the operation: on HTTP through the firewall and the request listeners, then the controller or tool, the handler and
  its `denyUnlessGranted` call to the voter, or for a read of own data the actor it is scoped to.
- V2 An authorization finding names the check it gets past (a voter attribute, a token scope, `mcpRoles` or a policy
  such as `ReportReadingPolicy`) and the row of `tests/Shared/{Authorization,Http,Mcp}MatrixTest.php` that misses it.
- V3 Check with `composer test` (in-memory kernel, database tests skip); the owner runs database tests and `hurl/`.
- V4 A denial of service counts only when one request, or a few within `config/packages/rate_limiter.yaml`, from an
  anonymous client, a session or a single token makes the server do work far out of proportion: memory, CPU, disk,
  mail or PHP processes held. A flood of cheap requests does not count.

## Surfaces
### S1 Browser login and session
- paths: `config/packages/security.yaml`, `config/routes/security.yaml`, `src/Identity/Infrastructure/Security/**`, `src/Identity/Infrastructure/*.php`, `src/Identity/Infrastructure/Password/**`, `src/Identity/Infrastructure/Persistence/**`, `src/Identity/UseCase/RequestLoginCode/**`, `src/Identity/UseCase/IssueInvitation/**`, `src/Identity/UseCase/SetPassword/**`, `src/Shared/Infrastructure/Security/TokenRecentAuthentication.php`
- reached by: P1, P2, P8, P9, P10
- input: email address, password, login code with challenge id, invitation secret, `rememberMe`, cookies, `Origin`,
  `Referer`, `Sec-Fetch-Site` and `csrf-token` headers
- invariants:
  - I1 A login refuses an unknown address, an inactive member, a member without a password and a wrong password alike:
    one password hash, then `login_failed`. What only the address of a member needs, such as the audit entry or the
    owner of a login code, happens once the answer has left and without an actor, so the activity of whoever asks does
    not show it. A login without a password is refused before the address is looked up, as the hasher does not hash an
    empty one. Enforced: `PasswordCheck::activeMember`, `PasswordCheck::verify`, `LoginCredentials::of`,
    `LoginRecorder::failed`, `RequestLoginCodeHandler`, `AnswerTimeTest`.
  - I2 A login code is accepted only for a known, unused, unexpired challenge within its attempts, of an active member,
    and the attempt is stored before the answer. To confirm a session it is accepted only for the member of that
    session; a challenge of anyone else ends alike and stays unused. A used code and a new password end the other codes
    of the member. Enforced: `LoginCodeCheck::accept`, `LoginCodeCheck::confirm`, `SetPasswordHandler`.
  - I48 A login, a confirmation and a new password give the session a new id and end the one before it, so a copy of the
    earlier cookie is never recent along with the member and ends with a new password. Enforced:
    `LoginResponses::succeeded`, `TokenCurrentSession`.
  - I3 An invitation of an active member is accepted once, until it expires, is replaced, or the member logs in by any
    method or sets a password. One whose secret an admin saw is accepted only while they are an active admin. Enforced:
    `InvitationCheck`, `LoginRecorder::loggedIn`, `SetPasswordHandler`.
  - I50 A session that started from a remember-me cookie ends with that cookie, 90 days after the login or after a new password set
    on that device, unless its member confirms it. Enforced: `RememberedLogin`, `MemberUserProvider::refreshUser`, `RememberMeTest`.
  - I4 A session of a deactivated or erased member ends on its next request, and no session, remember-me cookie,
    invitation or login code from before a deactivation works after a reactivation. Once an admin gives another member a
    new email address, none of these works either, nor does the password or an API token. A login, a new password or a
    new token at the same moment does not outlive either of them. Enforced: `MemberUserProvider`,
    `DeactivateMemberHandler`, `EndOldAddressAccessHandler`, `TokenCurrentSession::countsUntilCommit`,
    `ConcurrentMailedLoginTest`.
  - I5 A changing request under `/api/` without an `Authorization` header is same-origin. Enforced: `SameOriginGuard`.
  - I6 Setting a password, creating a token, adding or reactivating a member with a role, changing a member's email
    address, changing roles, erasing a member and seeing the secret of an invitation need a login from the last 15
    minutes, never a remember-me cookie or an API token. Enforced: `TokenRecentAuthentication::isRecent`, called in
    `SetPasswordHandler`, `CreateApiTokenHandler`, `AddMemberHandler`, `ChangeMemberHandler`,
    `ChangeMemberRolesHandler`, `EraseMemberHandler`, `ReactivateMemberHandler`, `IssueInvitationHandler`.
- sinks: session creation, remember-me cookie, password hash update, login code mail

### S2 API tokens
- paths: `src/Identity/Infrastructure/Security/ApiToken*.php`, `src/Identity/Infrastructure/Security/Token*.php`, `src/Identity/Infrastructure/Security/BearerRequestMatcher.php`, `src/Identity/UseCase/*ApiToken*/**`, `src/Identity/Domain/ApiToken.php`, `config/packages/rate_limiter.yaml`
- reached by: P1, P6, P7, P8, P10
- input: the `Authorization` header, method and path of every token request
- invariants:
  - I7 A token is refused while `apiAccess` is off, and when it is malformed, unknown, revoked, expired or of an
    inactive member, on every request. Enforced: `ApiTokenAuthenticator::authenticate`, `ApiToken::refusalAt`.
  - I8 A token request needs `admin` under `/api/v1/admin/`, `write` for an unsafe method outside `/mcp`, `read`
    otherwise. Enforced: `TokenScopeGuard::requiredScope`.
  - I9 A token never lists, creates or revokes tokens, of its member or of others; deactivating or erasing a member with
    an `admin` token revokes theirs. For a token the own-data export leaves its list of tokens out, and the own activity
    and the audit log their entries about tokens. Enforced: `TokenManagementGuard`, `ExportOwnDataHandler`,
    `ListOwnActivityHandler`, `ListAuditEntriesHandler`.
  - I10 Every HTTP request with a token that passes the scope checks counts towards its token's limits, a list of MCP
    messages once per message. Over STDIO only the changes count. Enforced: `TokenRateLimit`, `ScopedReferenceHandler`.
- sinks: `ApiToken::markUsed`, every handler a token reaches

### S3 REST API for members and admins
- paths: `config/routes.yaml`, `config/routes/**`, `config/packages/**`, `config/bundles.php`, `src/Kernel.php`, `translations/problems.*.yaml`, `src/*/UseCase/**`, `src/*/Domain/**`, `src/*/Infrastructure/Persistence/**`, `src/Membership/Infrastructure/*.php`, `src/Shared/Infrastructure/Doctrine/**`, `src/*/Infrastructure/Security/*Voter.php`, `src/*/Domain/**/*Policy.php`, `src/Membership/Domain/*Guard.php`, `src/Shared/Infrastructure/Security/**`, `src/Shared/Infrastructure/Http/**`
- reached by: P1 (public paths), P2, P6, P8, P9, P10
- input: JSON bodies (`#[JsonBody]`, which refuses unknown fields), query strings (`#[QueryString]`, which refuses unknown parameters), ids in the path, `Accept` and `Accept-Language`
- invariants:
  - I11 Every handler carries exactly one of `#[WriteAction]` and `#[ReadAction]`; every write handler's voter attribute
    has matrix rows, and its test one that starts with `it_records_` and expects its audit action. Enforced: `tests/Shared/{HandlerGuard,AuthorizationMatrix}Test.php`.
  - I12 A handler refuses through `denyUnlessGranted` what no voter grants; one without that call has no route or
    tool, or reads only the actor's own data or public data. Enforced: `SymfonyAuthorization`, the voters, policies.
  - I13 A note of a report and the comments of a round go only to its walkers, analysts, coordinators, the system and,
    in the own-data export, their author. Enforced: `ReportReadingPolicy`, `ExportOwnPatrolDataHandler`.
  - I51 A body above 128 KiB is refused before it is decoded, a list in an input is counted before its items are checked,
    an answer names at most fifty unknown fields, and the export of own data holds at most 10,000 activity entries.
    Enforced: `RequestBodyLimit`, `UnknownFields`, `RequestLimitsTest`, `ExportOwnDataHandler`.
  - I14 The last admin cannot lose the `admin` role, be deactivated or be erased. Enforced: `LastAdminGuard`.
  - I49 An admin or coordinator who loses a role or is deactivated while their request waits for a lock changes no member
    and no round of others with it, apart from taking access away (the reset of `mcpAllowed`, revoking the tokens of a
    member) and from an invitation, which goes to the address of the member. Enforced: `RepositoryActingMember`,
    `WalkerCheck`, `ConcurrentMemberTest`, `ConcurrentRoundTest`.
  - I15 An error answer carries no exception message. Enforced: `ProblemResponder`.
- sinks: Doctrine repositories under `src/*/Infrastructure/Persistence/`, member data in outputs, role changes

### S4 MCP server
- paths: `config/packages/mcp.yaml`, `config/routes/mcp.yaml`, `config/services.yaml`, `src/*/UseCase/*/*Tool.php`, `src/Identity/Infrastructure/Mcp/**`, `src/Shared/Infrastructure/Mcp/**`, `src/Patrol/Infrastructure/Mcp/**`
- reached by: P1, P6, P7, P11 (STDIO)
- input: JSON-RPC bodies, tool names and arguments, `Host`, `Origin`, the `MCP_TOKEN` environment variable on STDIO
- invariants:
  - I16 With `mcpAccess` off every request to `/mcp` is 404 before a token is looked up. Enforced: `McpSwitch`.
  - I17 On `/mcp` a member without `mcpAllowed` keeps only the roles in `mcpRoles`, and is refused when none is left.
    Walking a round lets them report and comment there only with the role walker. Enforced:
    `ApiTokenAuthenticator::rolesOnMcp`, `RoundPolicy`, `McpRolesTest`.
  - I18 A tool call needs `read` for a tool with `readOnlyHint: true` and `write` for any other, and a write counts
    towards the write limit. Enforced: `ScopedReferenceHandler::handle`.
  - I19 No tool takes a member id, and no answer of a tool, resource or prompt holds a phone number, address, email
    address, report note or comment. Enforced: the `*Tool.php` classes; `tests/Shared/McpContactDetailsTest.php`.
  - I20 STDIO runs as the member of the token in `MCP_TOKEN`, checked once at start. Enforced: `StdioAuthentication`.
- sinks: the Patrol handlers the tools call; text members typed, passed to an AI client

### S5 Settings and brand images
- paths: `src/Settings/**`, `translations/settings.*.yaml`
- reached by: P1 (public reads), P10
- input: setting values, uploaded logo and icon bytes, the file name in `/api/v1/media/brand/{file}`
- invariants:
  - I21 A brand image name becomes a file only when it fits `<kind>-<size>-<version>.png` with a known size and the
    version a setting names, or that of the default icon while none is
    uploaded. Enforced: `BrandImageFile::fromName`, `GetBrandImageHandler`.
  - I22 An upload is taken only as PNG or JPEG by its content, at most 2 MB and 2048 by 2048 pixels, and redrawn as PNG.
    A JPEG has one frame, no broken marker and at most 32 scans. Enforced: `BrandImageKind`, `GdBrandImageConverter`,
    `JpegHeader`.
  - I23 `GET /api/v1/config` gives the contact, the contact links, which can hold an invitation to a group, and the
    version of the app to members only. Enforced: `GetPublicConfigHandler`.
- sinks: GD decoding, files under the brand image folder, settings that reach mail and the frontend

### S6 Audit log
- paths: `src/Audit/**`
- reached by: P3, P8 (own activity), P9 (round history), P10, P11
- input: filter values of `/api/v1/admin/audit`, the `Accept` header, the database rows themselves
- invariants:
  - I24 Every entry is linked into one of two HMAC-SHA-256 chains keyed with `AUDIT_SECRET`, `logins` or `actions`, as
    the last step of its transaction, under one lock for both. Enforced: `ChainedAuditTrail::record`, `HmacChainHasher`,
    `DoctrineChainHeads::lock`.
  - I25 `app:audit:verify` reports in each chain the first entry that is missing, inserted, moved or changed in a hashed
    value, and fails on an entry in neither chain; the actor's name is not hashed (N1). Enforced: `ChainVerifier`,
    `VerifyAuditChainHandler`.
  - I26 A CSV cell in which `=`, `+`, `-`, `@`, a tab or a carriage return starts a formula, at its start or after a
    semicolon or line break, also behind spaces or quotes, gets an apostrophe there. Enforced: `ListAuditEntriesOutput`.
  - I47 No entry holds an API token, an invitation secret or a field for a password: a field whose name contains `password`,
    `secret`, `token` or `hash` is refused, and a token or invitation secret in a text is cut to its prefix. Enforced: `AuditEntry::of`.
- sinks: CSV export, erasure of actor names (`EraseActorName`)

### S7 Mail
- paths: `src/*/Infrastructure/Mail/**`, `src/Shared/Infrastructure/Mail/**`, `src/Shared/Infrastructure/Notification/**`, `templates/mail/**`, `translations/mail+intl-icu.*.yaml`
- reached by: P1 (login codes), P6 and P7 (round mails, and the mail at a daily limit), P8, P9, P10 (their actions send
  mail to others, with names and settings they typed)
- input: round facts such as the name of a meeting point, setting values (name, colours, contact), token names, login
  codes and invitation secrets
- invariants:
  - I27 A round mail names no walker, phone number, address or note. Enforced: `RoundFacts`, `RoundDeletedMail`.
  - I28 Member and setting text is HTML-escaped in mail: Twig's default escaping, with no `raw` filter under
    `templates/`. The name of an API token stands between quotation marks and holds no line break, `://` or `www.`.
    Enforced: `MailRenderer`, `CreateApiToken`, the Opengrep rules `twig-raw-filter` and `twig-autoescape-disabled`.
- sinks: outgoing SMTP to member addresses

### S8 Console and sample data
- paths: `src/*/Infrastructure/Console/**`, `src/SampleData/**`, `src/Shared/Infrastructure/Generator/**`, `bin/console`, `migrations/**`
- reached by: P11
- input: command arguments
- invariants:
  - I29 `app:fixtures:load` exists only in `dev` and `test`. Enforced: `#[When]` on `LoadFixturesCommand`.
- sinks: emptying the database

### S9 AI client plugin
- paths: `plugins/buurtpreventie/**`, `.claude-plugin/**`
- reached by: P7
- input: the app address and token a member configures
- invariants:
  - I30 `.mcp.json` takes the token only from the member's configuration and sends it over HTTPS only, whatever address
    the member types, and the marketplace fetches the plugin from `main`. Enforced: `tests/Shared/Infrastructure/Mcp/AgentPluginTest.php`.
- sinks: the member's AI client

### S10 Dependencies and CI
- paths: `composer.json`, `composer.lock`, `compose.yaml`, `.gitattributes`, `.github/**`, `.opengrep/**`, `.aikido`, `tools/**`
- reached by: P5
- input: package, action and image versions, workflow files
- invariants:
  - I31 Composer installs no release under 24 hours old, outside the exception in `docs/patching.md`; Dependabot proposes
    none under 7 days, security fixes excepted.
    Enforced: `tests/Dependencies/ComposerCooldownTest.php`, `tests/Dependencies/DependabotCooldownTest.php`.
  - I32 Every Symfony component stays on release line 7.4. Enforced: `tests/Dependencies/SymfonyReleaseLineTest.php`.
  - I44 An update merges by itself only into `develop`, when every package that changes in `composer.lock` is one it names
    and it leaves the workflow that decides this alone; a later push by anyone turns automatic merging off first, and
    cannot merge while that failed. The action it uses runs in a job that only reads. Enforced:
    `tests/Workflows/DependabotAutomergeTest.php`, the branch protection in `docs/operations.md`.
  - I45 The look-ahead job runs packages that did not go through a pull request with a token that only reads and without
    access to the cache of GitHub Actions. Another job writes the issue, from the report as text. Enforced: `tests/Workflows/LookaheadReportTest.php`.
  - I46 The CI job `checks` runs Mago only from an archive whose attestation names its release workflow and the version and
    commit in `composer.lock`. Enforced: `ci.yml`, `tests/Workflows/VerifiedMagoTest.php`.
  - I54 A bundle of Lit comes in only seven days after the weekly job first saw its commit under that version, and never
    from a tag that moved. Enforced: `tools/Lit/LitRelease.php`, `tools/Lit/Sightings.php`, `VendorLitCommandTest`,
    `LitSightingsTest`.
- sinks: the shipped `vendor/`, CI secrets

### S11 Hosting and files
- paths: `.htaccess`, `index.php`, `public/**`, `src/Shared/Infrastructure/Http/HttpsGuard.php`, `src/Shared/Infrastructure/Session/**`, `config/preload.php`, `config/packages/framework.yaml`, `config/packages/security.yaml`
- reached by: P1, P2, P4
- input: requests for any path under the document root, `X-Forwarded-Proto`, parent-domain cookies, the account's files
- invariants:
  - I33 Sessions are files in `sessions/` under `STATE_DIR` (`var/` by default), outside `public/`, one unused for an
    hour does not open, and each session that starts removes the files of those. Enforced: `framework.yaml`
    `session.save_path` and `session.gc_*`, `ExpiringSessionFiles`, `SessionLifetimeTest`.
  - I34 A remember-me cookie is signed with `APP_SECRET` and the member's `credentialsVersion`, so a new password, a
    deactivation or a new email address given by someone else ends it on every device. Two changes within one second
    give two versions. Enforced: `security.yaml` `remember_me.signature_properties`, `Account::endRememberedLogins`.
  - I35 Where the host reads `.htaccess`, every request maps into `public/`, so nothing outside it is served; without
    `mod_rewrite` the host answers 500. Enforced: `.htaccess`, `public/.htaccess`, `HtaccessTest`.
  - I36 The session and remember-me cookies carry the `__Host-` prefix, so no other host can set them. Enforced:
    `framework.yaml` `session.name`, `security.yaml` `remember_me.name`.
  - I37 In `prod` a request over plain HTTP gets `https_required` before the router, the firewall or a handler;
    `X-Forwarded-Proto` counts only from `SYMFONY_TRUSTED_PROXIES`. `prod` is the default of a release. Enforced:
    `HttpsGuard`, `HttpsInProductionTest`, `ReleaseArchiveTest`.
- sinks: the secrets in `shared/`, the sessions under `STATE_DIR`, the error log of PHP, which the host puts where it wants

### S12 Frontend
- paths: `frontend/**`, `public/app`
- reached by: P1, P2, P8, P9, P10
- input: the part of the address behind the `#`, answers of the API with text other members typed, `localStorage`
- invariants:
  - I38 The page runs only scripts of its own origin and is never shown in a frame. Enforced: the
    Content-Security-Policy in `frontend/.htaccess`, `FrontendHeadersTest`, `FrontendSourceTest`; on
    nginx by the host, with the example in `docs/operations.md`, `NginxConfigurationTest`.
  - I39 Text of the API and the address reaches the page as text, never as HTML. Enforced: the templates of Lit;
    `FrontendSourceTest` refuses `innerHTML` and `unsafeHTML`.
  - I40 The page to open after a login is a path behind the `#`, so a link never leads to another site. Enforced:
    `routeOf` and `replacePage` in `frontend/js/router.js`.
  - I41 `localStorage` holds no session, code, password or secret of an invitation or token: only the request for a
    login code, also one to confirm a session, with its challenge id and the email address, until a login, a logout, a
    confirmation, a code that ended, another address or the first start after an hour; the id of the member for the
    moment of a login or logout, which tells the other tabs; and the choices on Display (light or dark, text size),
    which say nothing about a member and stay after a logout. Enforced: `frontend/js/session.js`,
    `frontend/appearance.js`.
  - I42 The secret of a new token is on the page that made it and nowhere else in the browser, until the member leaves
    that page; only the member copies it. Enforced: `frontend/js/screens/new-integration.js`, tested in `new-integration.spec.js`.
  - I43 A link that the page builds from a contact link or a phone number in a text of the settings opens only an
    `https:` or a `tel:` address. Enforced: `ContactLink`, `frontend/js/screens/help.js`,
    `frontend/js/phone-numbers.js`.
  - I52 A link to the app does nothing by itself: a mail with a code and the use of an invitation take a tap, and a
    member who is logged in first reads that the invitation logs them out. Enforced: `frontend/js/screens/login-code.js`,
    `frontend/js/components/confirmation.js`, `frontend/js/screens/welcome.js`, tested in `set-password.spec.js` and
    `invitation.spec.js`.
  - I53 After a logout no tab of that browser shows a detail of the member, also one that was opening their page.
    What somebody typed on its login page goes too. Enforced: `Session.followOtherTab()`, `open()` and `restore()` in
    `frontend/js/session.js`, tested in `logout.spec.js`.
- sinks: the page of a logged-in member, requests with their cookies

## Global invariants
- G1 Every module reaches another module's data only through its use cases or a `Shared\Domain` interface, and every
  query sits in a repository. Enforced: `tests/Architecture/ArchitectureRules.php`, Opengrep `sql-outside-repository`.
- G2 A change and its audit entry commit together or not at all. Enforced: `DoctrineTransaction`.
- G3 No secret is stored readable: API tokens and invitations as SHA-256, login codes as HMAC, passwords through
  the `auto` hasher. Enforced: `ApiToken::hash`, `Invitation::hash`, `HmacLoginCodeHasher`, `SymfonyPasswordHasher`. A name that holds an API token or invitation is refused. Enforced: `LookupKey::fromName`,
  `TokenTerms`.
- G4 Every check on the request path reads it through `RequestPath`. Enforced: Opengrep `request-path-outside-helper`.
