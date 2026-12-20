# Threat model: Buurtpreventie
<!-- threat-model-format: 1 -->

A statement marked `(assumed)` is not shown by the repository.

## System
A Symfony 7.4 app for one neighbourhood watch association: members plan rounds on foot, find a buddy and report back.
Three entry points call the same use cases: REST under `/api/v1`, an MCP server at `/mcp` (Streamable HTTP) and over
STDIO, and console commands. One installation serves one association, a small group of members with one or a few admins,
on shared hosting, on its own subdomain or in a path, in an account that may hold other software such as a WordPress
site. HTTPS only: in `prod` the app refuses every request over plain HTTP, and on Apache and LiteSpeed
`public/.htaccess` redirects `GET` and `HEAD` to HTTPS; that the host has a certificate is assumed. The cookies carry
`Secure`, and HSTS is sent only when `HSTS_MAX_AGE` is above 0. The app is built for a server without a proxy or CDN in front: per-IP limits use the connecting address, the repository trusts no
proxy, and behind one the operator sets `SYMFONY_TRUSTED_PROXIES` to that proxy's addresses only. The operator points
the document root at `public/`, or, where the host does not allow that, puts the project in the web root of an Apache or
LiteSpeed host that reads `.htaccess` (assumed). The operator publishes SPF and DMARC records for the app's mail domain
where its DNS can be edited, has the host sign outgoing mail with DKIM where it offers that, and sets fixed targets for
redirects from an earlier address (assumed). `.gitattributes` leaves `tests/`, `hurl/`, `tools/`, `docs/` and
`src/SampleData/` out of `git archive` (`tests/Release/`), and the release zip is built from that archive
(assumed). `plugins/buurtpreventie/` ships to members' AI clients. The browser frontend, a one-time installer behind a
token, the external tick (`POST /api/v1/system/tick`) behind a secret key and the legacy import are planned and not in
this repository; each gets a surface when it lands.

## Principals
- P1 Anonymous client on the internet: anyone who reaches the host. Controls: every path, header and body sent to the
  public paths (`/api/v1/health`, `docs.json`, `config`, `manifest.webmanifest`, `/api/v1/auth/**`,
  `/api/v1/media/brand/**`) and to `/mcp`. Trusted for: nothing.
- P2 Other site in a member's browser: a cross-site page, or software on the same registrable domain, such as the
  association's website on a sibling subdomain (same-site for `SameSite=Lax` cookies) or, in a path installation, on
  the same origin. Controls: requests the browser sends with the member's cookies, and cookies it sets for the parent
  domain. Trusted for: nothing.
- P3 Holder of an API token: a script, an AI client, or whoever holds a leaked secret. Controls: method, path, body and
  MCP tool arguments within the token's scopes (`read`, `write`, `admin`). Trusted for: what the token's member may
  do, narrowed by scope and, on MCP, by the setting `mcpRoles` unless the member has `mcpAllowed`.
- P4 AI client of a member: reads text other members typed (display names, meeting points, outcomes, `startNote`,
  `cancelReason`) and may follow instructions in it. Controls: tool calls with the member's token. Trusted for: the
  same as P3 for that token.
- P5 Walker: a logged-in member with the role `walker`. Controls: their own sign-ups, reports and comments on rounds
  they walk, own contact details and consent, own tokens. Trusted for: acting for themselves only.
- P6 Analyst or coordinator. Trusted for: reading reports with notes and statistics; a coordinator also for reading
  round history and acting for a member in a round.
- P7 Admin: manages members, roles, settings, brand images, catalogues, every token and the audit log. Trusted for:
  the administration of one association; not for reading secrets (token secrets, password hashes, `AUDIT_SECRET`)
  or for rewriting the audit log unseen.
- P8 Database-only attacker: a copy of the database or write access to it, without the files. Trusted for: nothing.
- P9 Operator: files, the secrets in `shared/`, console commands. Trusted for: everything.
- P10 Upstream maintainer of a Composer package or GitHub Action: controls the code of a release that Dependabot
  proposes and, for a patch update or a minor update from 1.0 on, `dependabot-automerge.yml` merges once CI is green.
  Trusted for: nothing beyond that release.
- P11 Other software in the same hosting account, such as the association's website. Controls: every file the
  account can read or write, `shared/` and `var/` included. Trusted for: nothing. (assumed) The app cannot shut out
  software that runs as the same system user; only the hosting can, with an account of its own for the app or
  `open_basedir` for each site.

## Assets
- A1 Personal data of members: names, e-mail addresses, phone numbers and addresses; other members see a phone number
  or address only with consent, and an e-mail address never.
- A2 Notes of reports and comments: free text by residents, not officers, about places and addresses, possibly
  indirectly about a person. Readable only by the walkers of the round, analysts and coordinators.
- A3 Accounts and credentials: sessions, remember-me cookies, login codes, invitations, password hashes, API tokens.
- A4 Roles: whoever gains `admin` or `coordinator` controls the association's data and its members.
- A5 Integrity of the audit log and its hash chain: the record of who changed what.
- A6 Availability of the app for walkers on shared hosting.
- A7 The round schedule: when and where rounds walk and which lack a buddy, so when a neighbourhood goes unwatched.
  Members read it, their tokens too while `apiAccess` is on (the default); MCP also needs `mcpAccess`, off by default.

## Wanted
- W1 A member, a token holder or an anonymous client acts as another member, or with a role or scope they lack.
  Where: S1, S2, S3, S4. Why: roles and scopes are the only boundary inside one association.
- W2 Notes, comments, contact details or the round schedule (A1, A2, A7) reach someone the rules exclude, over REST,
  MCP, mail or export. Where: S3, S4, S6, S7. Why: an address identifies a person, so it is personal data under the
  GDPR, and the schedule shows when nobody walks.
- W3 A session, login code, invitation or token stays usable after it ended, expired or was revoked, or after its
  member was deactivated or erased. Where: S1, S2. Why: revocation is the answer to a leak.
- W4 Another site makes a member's browser change something, or sets a cookie that puts the member in another
  session (P2). Where: S1, S3, S11. Why: the website of an association can share its domain.
- W5 A change without its audit entry, or an audit log changed by P7 or P8 without `app:audit:verify` showing it.
  Where: S6. Why: the log is how an association answers who did what.
- W6 An enumeration of member e-mail addresses through login, login code or invitation answers or timing.
  Where: S1. Why: whether someone walks for the watch is their own business; nobody learns it from the app.
- W7 A file outside `public/` is served, or other software in the hosting account (P11) reads the secrets in `shared/`.
  Where: S11. Why: its secrets sign remember-me cookies and open the database.

## Not wanted
No report has been closed as not actionable; the entries below come from documents and owner decisions.
- N1 Removing the newest audit entries and setting the chain head back by whoever can write to the database.
  Reason: accepted risk; the operator notes the last position elsewhere. Source: `docs/adr/0007-audit-hash-chain.md`.
- N2 Rebuilding a fitting audit chain by whoever can read `AUDIT_SECRET` from the files.
  Reason: the chain guards against a database-only attacker, not a server-wide one. Source: ADR 0007.
- N3 What software on the same origin can do in a path installation: receive the `__Host-` cookies and pass
  `SameOriginGuard`. Reason: operator choice. Source: owner decision; `docs/admin-guide/installation.md` warns.
- N4 A revoked or expired token that works on in a running `mcp:server` until it restarts. Reason: trusted principal,
  as running it takes the files and `DATABASE_URL` (P9). Source: `docs/adr/0008-mcp-server.md`.

## Validation
- V1 A finding names the principal, the request, tool call or command it sends, and the path from the entry point to
  the operation: on HTTP through the firewall and the request listeners, then the controller or tool, the handler and
  its `denyUnlessGranted` call to the voter, or for a read of own data the actor it is scoped to.
- V2 An authorization finding names the check it gets past (a voter attribute, a token scope, `mcpRoles` or a policy
  such as `ReportReadingPolicy`) and the row of `tests/Shared/AuthorizationMatrixTest.php`,
  `tests/Shared/HttpMatrixTest.php` or `tests/Shared/McpMatrixTest.php` that fails to cover it.
- V3 Check a finding with `composer test`: unit tests and endpoint tests on the in-memory kernel, without a database.
  A database test or a Hurl file in `hurl/` is left to the owner, who runs the database and the app.
- V4 A denial of service counts only when one request, or a few within the limits in
  `config/packages/rate_limiter.yaml`, from an anonymous client, a session or a single token makes the server do
  work far out of proportion: memory, CPU, disk or mail. A flood of cheap requests does not count.

## Surfaces
### S1 Browser login and session
- paths: `config/packages/security.yaml`, `config/routes/security.yaml`, `src/Identity/Infrastructure/Security/**`, `src/Identity/Infrastructure/*.php`, `src/Identity/Infrastructure/Password/**`, `src/Identity/Infrastructure/Persistence/**`, `src/Identity/UseCase/RequestLoginCode/**`, `src/Identity/UseCase/IssueInvitation/**`, `src/Identity/UseCase/SetPassword/**`, `src/Shared/Infrastructure/Security/TokenRecentAuthentication.php`
- reached by: P1, P2, P5, P6, P7
- input: e-mail address, password, login code with challenge id, invitation secret, `rememberMe`, cookies, `Origin`,
  `Referer`, `Sec-Fetch-Site` and `csrf-token` headers
- invariants:
  - I1 A login refuses an unknown address, an inactive member, a member without a password and a wrong password with
    the same `login_failed` problem. Enforced: `PasswordCheck::activeMember`, `PasswordCheck::password`.
  - I2 A login code is accepted only for a known, unused, unexpired challenge within its attempts, of an active
    member, and the attempt is stored before the answer. Enforced: `LoginCodeCheck::member`.
  - I3 An invitation of an active member is accepted once, until it expires or is replaced. Enforced: `InvitationCheck`.
  - I4 A session of a deactivated or erased member ends on its next request. Enforced: `MemberUserProvider`.
  - I5 A changing request under `/api/` without an `Authorization` header is same-origin. Enforced: `SameOriginGuard`.
  - I6 Setting a password, creating a token, changing roles and erasing a member need a login from the last 15 minutes.
    Enforced: `TokenRecentAuthentication::isRecent`, called in `SetPasswordHandler`, `CreateApiTokenHandler`,
    `ChangeMemberRolesHandler`, `EraseMemberHandler`.
- sinks: session creation, remember-me cookie, password hash update, login code mail

### S2 API tokens
- paths: `src/Identity/Infrastructure/Security/ApiTokenAuthenticator.php`, `src/Identity/Infrastructure/Security/BearerRequestMatcher.php`, `src/Identity/Infrastructure/Security/TokenScopeGuard.php`, `src/Identity/Infrastructure/Security/TokenManagementGuard.php`, `src/Identity/Infrastructure/Security/TokenRateLimit.php`, `src/Identity/Infrastructure/Security/TokenLimits.php`, `src/Identity/Infrastructure/Security/TokenLimitTrace.php`, `src/Identity/UseCase/*ApiToken*/**`, `src/Identity/Domain/ApiToken.php`, `config/packages/rate_limiter.yaml`
- reached by: P1, P3, P4, P5, P7
- input: the `Authorization` header, method and path of every token request
- invariants:
  - I7 A token is refused while `apiAccess` is off, and when it is malformed, unknown, revoked, expired or of an
    inactive member, on every request. Enforced: `ApiTokenAuthenticator::authenticate`, `ApiToken::refusalAt`.
  - I8 A token request needs `admin` under `/api/v1/admin/`, `write` for an unsafe method outside `/mcp`, `read`
    otherwise. Enforced: `TokenScopeGuard::requiredScope`.
  - I9 A token never lists, creates or revokes tokens under `/api/v1/me/tokens`. Enforced: `TokenManagementGuard`.
  - I10 Every token request that passes the scope checks counts towards its token's limits. Enforced: `TokenRateLimit`.
- sinks: `ApiToken::markUsed`, every handler a token reaches

### S3 REST API for members and admins
- paths: `config/routes.yaml`, `config/routes/**`, `config/packages/**`, `config/bundles.php`, `src/Kernel.php`, `translations/problems.*.yaml`, `src/*/UseCase/**`, `src/*/Domain/**`, `src/*/Infrastructure/Persistence/**`, `src/Membership/Infrastructure/*.php`, `src/Shared/Infrastructure/Doctrine/**`, `src/*/Infrastructure/Security/*Voter.php`, `src/*/Domain/**/*Policy.php`, `src/Membership/Domain/*Guard.php`, `src/Shared/Infrastructure/Security/**`, `src/Shared/Infrastructure/Http/**`
- reached by: P1 (public paths), P2, P3, P5, P6, P7
- input: JSON bodies (`#[MapRequestPayload]`), query strings, ids in the path, `Accept` and `Accept-Language`
- invariants:
  - I11 Every handler carries exactly one of `#[WriteAction]` and `#[ReadAction]`; the voter attribute of every write
    handler has rows in the authorization matrix, and its test proves the audit entry.
    Enforced: `tests/Shared/HandlerGuardTest.php`, `tests/Shared/AuthorizationMatrixTest.php`.
  - I12 A handler refuses through `denyUnlessGranted` what no voter grants; one without that call has no route or
    tool, or reads only the actor's own data or public data. Enforced: `SymfonyAuthorization`, the voters, policies.
  - I13 A note of a report and the comments of a round go only to its walkers, analysts, coordinators, the system and,
    in the own-data export, their author. Enforced: `ReportReadingPolicy`, `ExportOwnPatrolDataHandler`.
  - I14 The last admin cannot lose the `admin` role, be deactivated or be erased. Enforced: `LastAdminGuard`.
  - I15 An error answer carries no exception message. Enforced: `ProblemResponder`.
- sinks: Doctrine repositories under `src/*/Infrastructure/Persistence/`, member data in outputs, role changes

### S4 MCP server
- paths: `config/packages/mcp.yaml`, `config/routes/mcp.yaml`, `config/services.yaml`, `src/*/UseCase/*/*Tool.php`, `src/Identity/Infrastructure/Mcp/**`, `src/Shared/Infrastructure/Mcp/**`, `src/Patrol/Infrastructure/Mcp/**`
- reached by: P1, P3, P4, P9 (STDIO)
- input: JSON-RPC bodies, tool names and arguments, `Host`, `Origin`, the `MCP_TOKEN` environment variable on STDIO
- invariants:
  - I16 With `mcpAccess` off every request to `/mcp` is 404 before a token is looked up. Enforced: `McpSwitch`.
  - I17 On `/mcp` a member without `mcpAllowed` keeps only the roles in `mcpRoles`, and is refused when none is left.
    Enforced: `ApiTokenAuthenticator::rolesOnMcp`.
  - I18 A tool call needs `read` for a tool with `readOnlyHint: true` and `write` for any other, and a write counts
    towards the write limit. Enforced: `ScopedReferenceHandler::handle`.
  - I19 No tool takes a member id, and no answer of a tool, resource or prompt holds a phone number, address, e-mail
    address, report note or comment. Enforced: the `*Tool.php` classes; `tests/Shared/McpContactDetailsTest.php`.
  - I20 STDIO runs as the member of the token in `MCP_TOKEN`, checked once at start. Enforced: `StdioAuthentication`.
- sinks: the Patrol handlers the tools call; text members typed, passed to an AI client

### S5 Settings and brand images
- paths: `src/Settings/**`, `translations/settings.*.yaml`
- reached by: P1 (public reads), P7
- input: setting values, uploaded logo and icon bytes, the file name in `/api/v1/media/brand/{file}`
- invariants:
  - I21 A brand image name becomes a file only when it fits `<kind>-<size>-<version>.png` with a known size and the
    version a setting names. Enforced: `BrandImageFile::fromName`, `GetBrandImageHandler`.
  - I22 An upload is taken only as PNG or JPEG by its content, at most 2 MB and 2048 by 2048 pixels, and redrawn as PNG.
    Enforced: `BrandImageKind`, `GdBrandImageConverter`.
  - I23 `GET /api/v1/config` gives the contact and group link to members only. Enforced: `GetPublicConfigHandler`.
- sinks: GD decoding, files under the brand image folder, settings that reach mail and the frontend

### S6 Audit log
- paths: `src/Audit/**`
- reached by: P5 (own activity), P6 (round history), P7, P8, P9
- input: filter values of `/api/v1/admin/audit`, the `Accept` header, the database rows themselves
- invariants:
  - I24 Every entry is linked into an HMAC-SHA-256 chain keyed with `AUDIT_SECRET` as the last step of its
    transaction. Enforced: `ChainedAuditTrail::record`, `HmacChainHasher`.
  - I25 `app:audit:verify` reports the first changed, missing, inserted or moved entry. Enforced: `ChainVerifier`.
  - I26 A CSV cell that starts with `=`, `+`, `-`, `@`, a tab or a carriage return gets an apostrophe in front.
    Enforced: `ListAuditEntriesOutput`.
- sinks: CSV export, erasure of actor names (`EraseActorName`)

### S7 Mail
- paths: `src/*/Infrastructure/Mail/**`, `src/Shared/Infrastructure/Mail/**`, `src/Shared/Infrastructure/Notification/**`, `templates/mail/**`, `translations/mail+intl-icu.*.yaml`
- reached by: P5, P6, P7 (their actions send mail to others, with names and settings they typed)
- input: round facts, setting values (name, colours, contact), login codes and invitation secrets
- invariants:
  - I27 A round mail names no walker, phone number, address or note. Enforced: `RoundFacts`, `RoundCancelledMail`.
  - I28 Member and setting text is HTML-escaped in mail: Twig's default escaping, with no `raw` filter under
    `templates/`. Enforced: `MailRenderer`, the Opengrep rules `twig-raw-filter` and `twig-autoescape-disabled`.
- sinks: outgoing SMTP to member addresses

### S8 Console and sample data
- paths: `src/*/Infrastructure/Console/**`, `src/SampleData/**`, `src/Shared/Infrastructure/Generator/**`, `bin/console`, `migrations/**`
- reached by: P9
- input: command arguments
- invariants:
  - I29 `app:fixtures:load` exists only in `dev` and `test`. Enforced: `#[When]` on `LoadFixturesCommand`.
- sinks: emptying the database

### S9 AI client plugin
- paths: `plugins/buurtpreventie/**`, `.claude-plugin/**`
- reached by: P4
- input: the server URL and token a member configures
- invariants:
  - I30 `.mcp.json` takes the token only from the member's configuration, and the marketplace fetches the plugin from
    `main`. Enforced: `tests/Shared/Infrastructure/Mcp/AgentPluginTest.php`.
- sinks: the member's AI client

### S10 Dependencies and CI
- paths: `composer.json`, `composer.lock`, `.gitattributes`, `.github/**`, `.opengrep/**`, `tools/**`
- reached by: P10
- input: package and action versions, workflow files
- invariants:
  - I31 Composer installs no release under 24 hours old; Dependabot proposes none under 7 days, security fixes excepted.
    Enforced: `tests/Dependencies/ComposerCooldownTest.php`, `tests/Dependencies/DependabotCooldownTest.php`.
  - I32 Every Symfony component stays on 7.4, so no update moves one to another release line unseen.
    Enforced: `tests/Dependencies/SymfonyReleaseLineTest.php`.
- sinks: the shipped `vendor/`, CI secrets

### S11 Hosting and files
- paths: `.htaccess`, `index.php`, `public/**`, `src/Shared/Infrastructure/Http/HttpsGuard.php`, `config/preload.php`, `config/packages/framework.yaml`, `config/packages/security.yaml`
- reached by: P1, P2, P11
- input: requests for any path under the document root, cookies for the parent domain, the files of the account
- invariants:
  - I33 Sessions are files in `var/sessions/`, outside `public/`. Enforced: `framework.yaml` `session.save_path`.
  - I34 A remember-me cookie is signed with `APP_SECRET` and the member's `credentialsVersion`, so a new password
    ends it on every device. Enforced: `config/packages/security.yaml` `remember_me.signature_properties`.
  - I35 Where the host reads `.htaccess`, every request maps into `public/`, so nothing outside it is served; without
    `mod_rewrite` the host answers 500. Enforced: `.htaccess`, `public/.htaccess`.
  - I36 The session and remember-me cookies carry the `__Host-` prefix, so no other host can set them. Enforced:
    `session.name` in `config/packages/framework.yaml`, `remember_me.name` in `config/packages/security.yaml`.
  - I37 In `prod` no request over plain HTTP reaches the router, the firewall or a handler. Enforced: `HttpsGuard`,
    `tests/Shared/Infrastructure/Http/HttpsInProductionTest.php`.
- sinks: the secrets in `shared/`, `var/sessions/`, `var/log/`

## Global invariants
- G1 Every module reaches another module's data only through its use cases or a `Shared\Domain` interface, and every
  query sits in a repository. Enforced: `tests/Architecture/ArchitectureRules.php`, the Opengrep rule
  `sql-outside-repository` in `.opengrep/rules/`.
- G2 A change and its audit entry commit together or not at all. Enforced: `DoctrineTransaction`.
- G3 No secret is stored readable: API tokens and invitations as SHA-256, login codes as HMAC, passwords through
  the `auto` hasher. Enforced: `ApiToken::hash`, `Invitation::hash`, `HmacLoginCodeHasher`, `SymfonyPasswordHasher`.
- G4 Every check on the request path reads it through `RequestPath`. Enforced: `RequestPath`, the Opengrep rule
  `request-path-outside-helper`.
