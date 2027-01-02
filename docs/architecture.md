# Architecture

Buurtpreventie is a modular monolith: one Symfony app with three entry points (REST, MCP and the
console) that all call the same use cases. A rule such as "at least two walkers" therefore lives
in the code once and holds for the browser, an AI client and a console command alike. The frontend lives apart in
`frontend/`, without a build step, and talks only to `/api/v1`; [frontend.md](frontend.md) describes its patterns.

The reasons for this structure are in [ADR 0001](adr/0001-modular-monolith-with-use-case-folders.md).
Dutch domain terms and their code names are in [glossary.md](glossary.md).

## Folder layout

```text
src/
  <Module>/
    Domain/           entities with their mapping, value objects, rules, guards, policies, repository interfaces
    UseCase/
      <Name>/         one folder per use case, see below
    Infrastructure/
      Persistence/    Doctrine repositories: the only place for queries
      Security/       voters
      Mcp/            MCP resources and prompts, and the guards of the MCP server
                      and other integrations: console commands, sample data, email
  Shared/
    Domain/           building blocks for every module: value objects and interfaces such as AuditTrail
    Infrastructure/   shared technical code: Doctrine types and transaction, Symfony authorization, problems,
                      the MCP plumbing, mail and notifications, the generator
  Kernel.php
frontend/             the app for walkers, see frontend.md
tests/                the same folders as src/, plus Architecture/, Database/, Dependencies/, Frontend/, Hosting/,
                      Release/, Support/, Tools/ and Workflows/, and browser/ with the browser tests on Node
hurl/                 requests to every operation of the API, see testing.md
tools/                scripts for development and releases
plugins/buurtpreventie/  the Claude Code plugin: MCP configuration and skill, see MCP server
.claude-plugin/       the marketplace that lists the plugin
```

| Module | Covers |
| --- | --- |
| `Patrol` | Rounds, signing up, buddies, round reports |
| `Membership` | Members, roles, consent, certificate |
| `Identity` | Login, login codes, invitations, passwords, API tokens |
| `Audit` | Recording and showing the audit log |
| `Settings` | What an association sets for itself: name, colours, logo and icon, contact, texts, walkers of a new round, reminder, hour of the buddy mail, language, and access with API tokens and over MCP |
| `Maintenance` | Health check and the API description |
| `SampleData` | Made-up sample data, loaded through the use cases of the other modules; see [Sample data](#sample-data) |

Every module has exactly `Domain/`, `UseCase/` and `Infrastructure/`. `Shared` is not a module: it
has no use cases. `tests/Architecture/ModuleStructureTest.php` guards this; PHPat sees classes only,
not empty folders.

### A use case: fixed files

A `UseCase/<Name>/` folder holds only these files, all `final readonly`:

| File | Role | Required |
| --- | --- | --- |
| `<Name>.php` | Input: the contract, with Validator constraints | yes |
| `<Name>Handler.php` | Orchestration: permission, transaction, domain calls, audit entry, notifications; returns the output | yes |
| `<Name>Output.php` | Output: scalars, arrays and other outputs, no domain objects | when there is output |
| `<Name>Controller.php` | REST adapter: request to input, call the handler, return JSON | when there is a REST entry |
| `<Name>Tool.php` | MCP adapter: tool call to input, validate it, call the handler | when there is an MCP entry |

## Worked example: CheckHealth

`Maintenance/UseCase/CheckHealth` answers `GET /api/v1/health` with `{"status":"ok"}`. The generator
creates the folder, to be filled in:

```bash
symfony console app:make:use-case Maintenance CheckHealth
```

**Input** (`CheckHealth.php`). The health check asks for nothing, so the input is empty. The handler
still takes it, so REST and MCP call it the same way.

```php
final readonly class CheckHealth
{
}
```

**Output** (`CheckHealthOutput.php`). Public, plain fields only: the controller turns the object into
JSON directly.

```php
final readonly class CheckHealthOutput
{
    public function __construct(public string $status)
    {
    }
}
```

**Handler** (`CheckHealthHandler.php`). The rules live here. The endpoint is public, so the answer
carries no version or environment details.

```php
#[ReadAction]
final readonly class CheckHealthHandler
{
    public function __invoke(CheckHealth $input): CheckHealthOutput
    {
        return new CheckHealthOutput(status: 'ok');
    }
}
```

**Controller** (`CheckHealthController.php`). Thin: route, build the input, call the handler. The
`/api/v1` prefix comes from `config/routes.yaml`.

```php
#[AsController]
final readonly class CheckHealthController
{
    public function __construct(private CheckHealthHandler $handler)
    {
    }

    #[OA\Get(summary: 'Tells whether the app answers.')]
    #[Route('/health', name: 'maintenance_check_health', methods: ['GET'])]
    #[OA\Response(
        response: 200,
        description: 'The app answers.',
        content: new OA\JsonContent(ref: new Model(type: CheckHealthOutput::class)),
    )]
    public function __invoke(): JsonResponse
    {
        return new JsonResponse(($this->handler)(new CheckHealth()));
    }
}
```

A use case with input receives it through `#[JsonBody]`; the generator sets that up. It is the `#[MapRequestPayload]` of
Symfony that takes JSON only (415 for another format) and refuses a field the input lacks (422 with the name of the
first fifty fields, through `UnknownFields`); `JsonBodyTest` fails on a controller that maps its body another way.
A query string comes in through `#[QueryString]`, which refuses a parameter the input lacks the same way
(`QueryStringTest`). An endpoint without a query of its own ignores one.
Nelmio cannot read the output from a `JsonResponse`, so `#[OA\Response]` names the successful answer: the status with
the `…Output` class as its schema, or a 204 without a body.

`RequestBodyLimit` refuses a body above 128 KiB under `/api/` with the 413 problem `content_too_large`, before the
firewall or a controller decodes it. A route that takes a file has the default `_own_body_limit: true` and reads no more
than it needs itself. The body is validated before the handler asks a voter, so an input with a list caps its length
with `Assert\Count` in an `Assert\Sequentially` before `Assert\All` looks at the items: a list that is too long gives
one violation, not one per item.

**Tool.** CheckHealth has none: an AI client has no use for the health check. A use case with a tool is in
[MCP server](#mcp-server).

**Tests** in `tests/Maintenance/UseCase/CheckHealth/`: a unit test for the handler and a functional test for the
endpoint (the answer, and that `POST` is refused).

## Adding a feature

1. Pick the module: where does the concept belong according to [glossary.md](glossary.md)?
2. Create the folder: `symfony console app:make:use-case <Module> <Name>`, with a PascalCase name that
   says what happens, such as `SignUpForRound`.
3. Write the handler test first in `tests/<Module>/UseCase/<Name>/` and watch it fail.
4. Fill in input and output, then the handler. A write handler carries `#[WriteAction]` with its voter
   attribute and audit action, a rule in the policy of its module, and rows in
   `tests/Shared/AuthorizationMatrixTest.php`; a read handler carries `#[ReadAction]`.
   `tests/Shared/HandlerGuardTest.php` fails without the marker, the rows or a handler test whose name starts with
   `it_records_` and that expects the audit action.
5. Set the route, method and summary in the controller, and name, description and annotations of the tool. Delete the
   controller or tool when the use case has no such entry point. A tool gets a test of its own with a parity test
   against the controller; `tests/Shared/McpToolGuardTest.php` fails without one.
6. Run `composer openapi` when a route, input or output changed, then `composer check`. An architecture error names the rule and links to the section below.
7. Update `docs/` and `CHANGELOG.md`.

## Shared building blocks

A handler reaches storage through the repository interfaces in the `Domain` of its module, and rights, the audit log and
messages through interfaces in `Shared\Domain`, so its tests run in memory with a small fake per interface.

| `Shared\Domain` | What it does | Implementation |
| --- | --- | --- |
| `Transaction` | Runs an operation as one unit: a change and its audit entry are stored together or not at all. `afterCommit()` holds a callback until the outermost run has committed and drops it when that run fails, and the callback handles its own failure, as the change is stored by then; `beforeCommit()` runs one as the last step inside the outermost run, for a lock that must come last | `Shared\Infrastructure\Doctrine\DoctrineTransaction` |
| `ExecutionContext`, `Channel` | The member performing the action with their roles (an `Actor`), or none for the system, and the channel (`web`, `api`, `mcp`, `cron`, `console`) | `Shared\Infrastructure\Security\TokenExecutionContext`, which reads Symfony's token storage; `RunAs` fills it for console commands and fixtures, an authenticator for HTTP and MCP. A member run through `RunAs` counts as a recent login: whoever runs a console command proved who they are by reaching the server |
| `AuditTrail`, `AuditedAction` | Records an action; time, actor and channel come from the clock and the execution context | `Audit\Infrastructure\ChainedAuditTrail`, which links the entry to its hash chain as the last step of the transaction |
| `MemberNames` | The display name of a member, or none for an erased one, so another module can record or show who acted | `Membership\Infrastructure\RepositoryMemberNames` |
| `ActingMember` | Refuses an action once the member who performs it lost a role they act with, or their access, while it waited for a lock | `Membership\Infrastructure\RepositoryActingMember` |
| `MemberDirectory`, `MemberProfile`, `MemberIdentity` | Whether a member is active, who wants to hear about open rounds, a member's names and phone number (only with consent), the address mail goes to (none for an inactive member), the language they read it in, and the identity the login works with, by id or email address: id, current roles, whether the member may log in and `mcpAllowed` | `Membership\Infrastructure\RepositoryMemberDirectory` |
| `RoundDirectory` | When rounds start, for a list of ids at once, so another module can date what it knows of a round; a deleted round is missing | `Patrol\Infrastructure\RepositoryRoundDirectory` |
| `Authorization`, `AccessDenied` | `denyUnlessGranted()` asks the voters of every module and throws `AccessDenied` on a refusal | `Shared\Infrastructure\Security\SymfonyAuthorization` |
| `Notifier`, `Notification` | Sends a member a message by type and parameters; the domain holds no texts. A mail reads each parameter through `Notification::text()` or `number()`, which refuse one the sender left out | `Shared\Infrastructure\Notification\AfterCommitNotifier`, which hands each message on after the commit, in a request once the response has left (`AfterResponse`), and logs a delivery that fails rather than throwing, as the change is stored by then; then `MailNotifier`, which mails every type in HTML and text through the `MailComposer` of its type; neither logs the parameters, which can hold a code or secret |
| `Deferral` | Puts off work that must not show, not in the time of the answer nor in the activity of whoever asked, so it runs without an actor, on the same channel | `Shared\Infrastructure\Notification\AfterResponseDeferral`, which runs it once the response has left and logs a failure, as the answer is out by then |
| `RecentAuthentication`, `ReauthenticationRequired` | Whether the member acting proved who they are in the last 15 minutes (`@upgrade-8.4`, sudo mode), and the refusal of a sensitive action without that proof | `Shared\Infrastructure\Security\TokenRecentAuthentication`, which reads the token attribute `authenticated_at` |
| `Role`, `Actor` | The fixed roles `walker`, `coordinator`, `analyst` and `admin`, without inheritance, and a member with their roles, as the policies of every module decide on them | |
| `NotFound` | No item of a kind has a given id; entry points turn it into their own answer, such as HTTP 404 | |
| `RuleViolation`, `StateConflict`, `InvalidValue` | A domain rule refused the action: the state forbids it (`RoundIsFull`) or a value breaks a rule (`StartInPast`). Every domain exception is one of these or `NotFound`; its code is the short class name in snake case | |
| `RuleViolationDetails` | A refusal that tells the client what it needs to act on it, such as the item that already holds a name; `ProblemResponder` adds its `details()` to the problem answer | |
| `LocalTime` | Converts an instant to `Europe/Amsterdam`, the clock of dayparts, calendar days and everything a walker reads. `USABLE_MOMENT` is the pattern every date in an input fits, next to its format (`MomentInputTest`) | |
| `LocalDay` | A calendar day on that clock, from midnight to midnight: 23 or 25 hours on the days the clock changes | |
| `WriteAction`, `ReadAction` | Mark a handler as changing something, with its voter attribute and audit action, or as only reading | |
| `Unchanged` | The default of an input field that a JSON Merge Patch leaves out, so a handler keeps the current value where null clears it; `validationGroups()` gives the groups to validate | |
| `BackedEnumValues` | Gives an enum `values()`, so an input constraint takes its choices from the enum (`Assert\Choice(callback: ...)`) | |
| `BrandingSource`, `Branding` | Name, sender name, primary colour for light and dark mode, language, mail logo and contact address of the association, read afresh for each mail as one snapshot (`now()`, one read of the settings and the logo), in the language given or else that of the association | `Settings\Infrastructure\Branding\SettingsBranding` |
| `AppUrl` | The base URL of the app from `DEFAULT_URI`, on a subdomain or under a path; `to('app/#/…')` makes every absolute link that leaves the app outside a request, such as in a mail, so the path of the installation is in each | |
| `Language` | The languages of the app, by their ISO 639-1 code | |
| `EmailAddress`, `InvalidEmailAddress` | An address trimmed and in lower case, with accents kept | |
| `PhoneNumber`, `InvalidPhoneNumber` | A phone number as a member types it, with whitespace tidied: digits, spaces, brackets and hyphens, an optional leading plus, at least six digits. Shared, as members and the contact of the association both have one | |
| `LookupKey`, `InvalidName` | The search and uniqueness key of a name: no case, accents, punctuation or extra whitespace; a name that leaves nothing, or a key above 100 characters, is refused | |
| `AppSecret`, `NameHoldsSecret` | Finds an API token or invitation in a text somebody typed: `LookupKey` and the name of an API token refuse a name that holds one, and the audit log cuts it to its prefix | |

Time comes from `Psr\Clock\ClockInterface` in handlers and as a `DateTimeImmutable $now` argument in
domain methods. Instants are stored with the Doctrine type `utc_datetime_immutable`
(`Shared\Infrastructure\Doctrine\UtcDateTimeImmutableType`), which writes and reads UTC whatever the
time zone of PHP.

When an operation in `Transaction` throws, Doctrine rolls back and closes the entity manager; the
outermost run resets it, so the next unit of work in the same process gets a working one.

**Rights.** The rules of each module live in a policy in its `Domain`: `RoundPolicy`, `ReportReadingPolicy`,
`MemberPolicy`, `CredentialPolicy`, `SettingsPolicy` and `AuditPolicy`.
A voter per subject in `<Module>\Infrastructure\Security`
reads the actor from the token with `TokenActor` and asks the policy, so handler and voters always see
the same actor. Scheduled actions are granted only to `ROLE_SYSTEM`, the identity `RunAs::system()`
sets; an action no voter decides on is refused.

The voters decide on the roles the request came in with. A handler that manages a member or acts on a round of others also
calls `ActingMember::ensureKeepsRolesUntilCommit()` inside its transaction, before it locks the round: that locks the
acting member, together with the member the action is about, in the order of their ids, and refuses with `access_denied`
once a role is gone or the member is inactive. `ResetMcpAllowed` and `RevokeMemberApiTokens` do not ask it, as they only
take access away, and neither does `InviteMember`: the link goes to the member, and one an admin saw as well opens
nothing once they are no active admin.

**Errors.** Under `/api/` and `/mcp`, `Shared\Infrastructure\Http\ProblemResponder` turns every failure into
`application/problem+json` (RFC 9457): a `StateConflict` is 409, an `InvalidValue` 422, `NotFound` 404,
`AccessDenied` 403, `ReauthenticationRequired` 403 with the code `reauthentication_required`, invalid input 422 with a `violations` list per field, and anything unexpected 500. The `type`
is `urn:buurtpreventie:problem:<code>`, the `title` comes from `translations/problems.<locale>.yaml` in the language
of `Accept-Language` (Dutch by default). `AcceptLanguageLocale` reads that header before the router, so an unknown
address or a wrong method gets its title in that language too. The exception message never reaches the client: it holds ids and
internals, and goes to the log only. A new domain exception therefore implements `StateConflict` or `InvalidValue`
and gets a title in both files; `RuleViolationCoverageTest` fails otherwise.

A handler that calls the handler of another module, such as `EraseMember` calling
`WithdrawMemberFromUpcomingRounds`, `RevokeMemberApiTokens`, `EraseAccount` and `EraseActorName`, runs that handler's transaction inside
its own. Doctrine nests it with a savepoint, so a failure in either undoes both.

## Authentication

The reasons for this design are in [ADR 0006](adr/0006-authentication.md). Two firewalls guard `/api/`, picked by the
request, and a third the MCP server at `/mcp`. A fourth, `brand_images`, asks for no login:

| Firewall | Takes | Authenticator | Channel |
| --- | --- | --- | --- |
| `brand_images` | The logo and icons under `/api/v1/media/brand/` | None | none |
| `mcp` | Every request to `/mcp`, with or without a header | `Identity\Infrastructure\Security\ApiTokenAuthenticator` | `mcp` |
| `api_token` | Every API request with an `Authorization` header, whatever its scheme | `Identity\Infrastructure\Security\ApiTokenAuthenticator` | `api` |
| `browser` | Every other request, with a session | `PasswordAuthenticator`, `LoginCodeAuthenticator`, `InvitationAuthenticator`, `ConfirmationAuthenticator` and Symfony's `remember_me`, all in `Identity\Infrastructure\Security` except the last | `web` |

The token firewall is stateless. Its authenticator takes every request, so a broken or unknown header is refused
like a wrong token: an empty 401 with `WWW-Authenticate: Bearer`, and the reason only in the log. It looks the
token up by the SHA-256 hash of the secret on every request, so a revocation or a deactivation counts at once.
Before that it reads the setting `apiAccess` through `GetApiTokenAccess`, one query: switched off, it refuses every
token (`tokens_disabled`), and `CreateApiToken` refuses a new one with the 409 problem `api_tokens_disabled`, while
listing and revoking keep working, since revoking is a step after a leak. `ApiToken::refusalAt()` decides why a known token lets nobody in (revoked, expired, member inactive); the member
comes from `MemberDirectory::identity()`, read afresh, so a changed role counts on the next request. On `/mcp` the
authenticator narrows the roles: a member with `mcpAllowed` keeps every role, any other member keeps only the roles in
the setting `mcpRoles` (`GetMcpAccess`), so the voters see no other. With no role left, `McpNotForRole` makes it the
403 problem `mcp_not_for_role`, raised in the firewall and so before `TokenRateLimit` counts the request. REST keeps
every role of the member.

Under `/api/` a request needs a logged-in member, except `/api/v1/health`, `/api/v1/docs.json`, `/api/v1/config`,
`/api/v1/manifest.webmanifest`, and everything under `/api/v1/auth/` and `/api/v1/media/brand/`. Without one, `SessionEntryPoint` answers with the 401 problem `unauthorized` and logs the path.

`POST /api/v1/auth/login` takes `{email, password}` and answers 204 with a session cookie
(`__Host-buurtpreventie_session`); the session gets a new id at login. `PasswordCheck` runs as two steps of the
passport, after Symfony's login throttling: it
finds the active member by address through `MemberDirectory::identityByEmail()`, then checks the password and renews a
hash made with an older algorithm or cost, under a lock on the account and only while that hash is still the stored one. Every refusal is the same 401 problem
`login_failed`; an unknown address or inactive member costs one hash too, so neither answer nor timing shows whether
an address belongs to a member. `LoginRecorder` writes `account.logged_in` with the member as actor and
`account.login_failed` for a known member without an actor, nobody having proved who tried; both carry the IP
address without its last byte (IPv4) or last 80 bits (IPv6). A failed attempt is recorded once the answer has left
(`Deferral`). An attempt on an unknown address goes to the log only, without the address. Five failed attempts on
one address from one IP address within 15 minutes, or 30 from one IP address within an hour, give 429 with `Retry-After`; a successful login clears the first count only.
A "stay logged in" cookie that comes in above the limit is refused too, but stays for when the limit has passed, as it
does after an invitation that has ended (`KeepRememberMeCookie`). A login that cannot be recorded starts no session.
`POST /api/v1/auth/logout` ends the session and clears its cookie. Login and logout take `POST` only.

**Login code.** `POST /api/v1/auth/login-code` (`RequestLoginCode`) takes `{email}` and always answers 202 with a
`challengeId`, which the browser keeps. An active member gets an eight-digit code by mail; any other address gets a
challenge that no code opens, so neither answer nor attempts tell whether the address belongs to a member. Every request
stores a challenge without a member before it is answered. The address is looked up once the answer has left
(`Deferral`), and the challenge of a member gets its owner then, so neither the time of the answer nor an early attempt
tells either; a failure there reaches the log only. `LoginCodeRequestThrottle` allows 3 requests per address and IP
address, 6 per address from all IP addresses and 10 per IP address (per /64 network for IPv6) in an hour, then 429 with
`Retry-After`. A logged-in member who asks for a code to their own address has 3 an hour that nobody else uses up; a
request with an API token counts like one of nobody logged in. An
earlier code of the member keeps working until one is used, which ends the others. `POST /api/v1/auth/login-code/verify`
takes `{challengeId, code}`; spaces and hyphens in the code do not count. `LoginCodeCheck` stores the attempt before it
answers: a wrong code is the 401 problem `login_code_wrong` with `attemptsLeft`, a challenge that is unknown, used,
older than 60 minutes, past 5 attempts or of a member deactivated since is `login_code_ended`. A sixth attempt from the
same IP address within 15 minutes gets the 429 of the login throttling instead. A new password ends the open codes as
well. Only an HMAC of challenge id and code is stored.

**Invitation.** `POST /api/v1/auth/invitation` takes `{secret}`, which the frontend reads from behind the `#` of the
link in the mail, so it reaches no access log. `InvitationCheck` accepts an invitation once, within 48 hours, for an
active member; anything else is the 401 problem `invitation_ended`. `IssueInvitation` sends one and ends the earlier
ones. A login by any method and a new password end them too: a member with a way in needs no invitation. Only an admin
with a recent authentication who invites a member who never logged in gets the secret back; the invitation remembers
that admin (`Invitation::shownTo`) and is accepted only while they are an active admin.

**Every browser login** answers 204, records `account.logged_in` or `account.login_failed` with the method (`password`,
`code`, `invitation`), and counts in Symfony's login throttling. `"rememberMe": true` in the body sets the cookie
`__Host-buurtpreventie_remember` for 90 days, from the login or from a new password set on that device (`RememberedLogin`), signed with
`MemberUser::$credentialsVersion`, the moment of the member's last new password, deactivation or new email address given
by someone else. Each of them ends every remembered device and every session, because `MemberUser` is the same user only
while that version is; the session that set a new password goes on under a new id (`CurrentSession`), and its cookie is
renewed. A login without an email address or password is the 422 problem `invalid_input` with a field error, given
before the address is looked up. A login stamps the token with `authenticated_at`, which makes it recent for 15 minutes
(`RecentAuthentication`); a session from the cookie and an API token never are. Every login and confirmation gives the
session a new id and ends the one before it (`LoginResponses`), so only the browser that gave the proof holds the recent
session. `POST /api/v1/auth/confirm` makes an existing session recent. It takes `{challengeId, code}` from `POST
/api/v1/auth/login-code`, which the frontend uses, so it works for a member without a password too, or `{password}`, for
a script that reads no mail. A code counts only for the member of the session (`LoginCodeCheck::confirm`): one of
another member, or for an address without one, is `login_code_ended` and stays unused. A refusal leaves the session and
the stay-logged-in cookie as they were. A confirmation is no login, so only a refusal reaches the audit log.
`BrowserTokenChannel` puts the channel `web` on every token of the browser firewall. A request without a token also runs
on `web`, without an actor. The work of a request for a code has no actor either, whoever asks, and runs on the channel
of that request.

`MemberUserProvider` reloads the member of a session on every request: a deactivated or erased member drops out at once,
and a changed role counts from the next request without a new login (`MemberUser` is the same user as long as the member
and the version of the credentials are). Deactivating also ends every session, remembered device, invitation and login
code (`EndRememberedLogins`, `EndMailedLogins`), so a reactivation brings back only the password. Every login by code or
invitation, creating a token and setting a password lock the member first, so none of them outlives a deactivation, an
erasure or an end of all access at the same moment. Setting a password and creating a token also compare the version of
the credentials with that of their session under the lock (`CurrentSession::countsUntilCommit`). The version moves on
with every change, also within one second and for a member who never logged in (`Account::endRememberedLogins`).

`HttpsGuard` runs right after `AcceptLanguageLocale`, before the router, every other guard and the firewalls: in
`prod` it refuses every request over plain HTTP with the 403 problem `https_required`, so a password, login code or
token sent that way gets no answer to go on with. The secret has crossed the network unencrypted all the same: revoke
the token or change the password. Behind a proxy, `isSecure()` trusts only the proxies in `SYMFONY_TRUSTED_PROXIES`.

`SameOriginGuard` runs before the firewalls and refuses a changing request for the browser firewall, the login
included, unless it comes from the same origin: by `Sec-Fetch-Site`, else by `Origin` or `Referer`, else by a
`csrf-token` header of at least 24 characters, which the frontend sets for browsers that send neither, such as
Safari on iOS 15. Symfony's `SameOriginCsrfTokenManager` decides. A refusal is the 403 problem `csrf_check_failed`.
A request with an API token carries no cookie and is not checked.

`TokenScopeGuard` runs right after the firewall and holds a token request to its scopes: `read` for `GET` and
`HEAD` and for every request to `/mcp`, `write` for every other method, `admin` for everything under
`/api/v1/admin/`. A missing scope is a 403
problem `insufficient_scope`. The voters then decide on the roles as for any request, so scope and role must both
allow an action. `TokenManagementGuard` refuses every token request to a path that manages tokens
(`/api/v1/me/tokens`, `/api/v1/admin/api-tokens` and `/api/v1/admin/members/{id}/api-tokens`) with the 403 problem
`browser_only`, whatever its scopes: a leaked token can neither create, list nor revoke tokens. The export of a member's
own data (`ExportOwnData`) lists their tokens, without a secret, in the browser only: with a token, `tokens` is null.

`TokenRateLimit` runs after `TokenScopeGuard` and holds every token request, on `/api/v1` and `/mcp` alike, to the
limits of that token in `config/packages/rate_limiter.yaml`, keyed by the id of the token, never its secret, and counted
in files in `cache.token_requests`, under a lock (`config/packages/lock.yaml`): 60 reads a minute and 2000 a day
(`token_reads_per_minute`, `token_reads_per_day`), 20 writes an hour (`token_writes_per_hour`). A `GET` or `HEAD` is a
read, any other method a write, and every message in a request to `/mcp` a read; a tool call that writes counts toward
the write limit too, in `ScopedReferenceHandler`. Above a limit the answer is the 429 problem `too_many_requests` with
`Retry-After`; a tool call above the write limit is a tool error with the same problem and the seconds in `retryAfter`.
The paths share the limits, so a token stopped on one cannot carry on along the other; a browser session does not count.
The first time on a local day that a token reaches its daily limit, `TokenLimitTrace` records, under a lock of its own,
`api_token.limit_reached` with the name of the token and the channel of the request, and mails the member
(`account.token_limit_reached`) which token and when, and to revoke it and tell the coordinator when it was not them.
Like the mail about a new token, it holds no link: a security warning with one is what a phishing mail looks like, so
the member opens the app themselves. Later refusals that day leave no trace. Reading itself stays out of the audit log,
which would otherwise hold a reading history of every member.

**Own account.** Everything under `/api/v1/me` is about the member logged in, and the controllers there pass no member
id: one in a JSON body is refused as an unknown field, with 422. `GET /me` (`GetOwnProfile`) shows the whole profile,
and in `recentlyAuthenticated` whether the session is recent, so the frontend asks for a code only when one is needed;
it is always false with an API token. `PATCH /me` (`ChangeOwnContactDetails`) takes phone number, address, consent,
notifications about open rounds and the language, `nl` or `en`; null removes a phone number or address, empty text is
refused. Consent, notifications and language go through `ChangeContactConsent`, `ChangeOpenRoundNotifications` and
`ChangeLanguage`, so they are the same audit actions wherever they change. The language is null for a member who has
none, such as before the first login, and nobody goes back to none. Name, display name and email address stay with the
admin, so a hijacked session cannot move the address a login code goes to. `PUT /me/password` (`SetPassword`) and `POST
/me/tokens` (`CreateApiToken`) need a recent login, otherwise the 403 problem `reauthentication_required`; a login or
confirmation with a code counts, which is how a member replaces a forgotten password. `GuessablePasswords` refuses a
password that is easy to guess with 422 `password_too_weak`, one code for every rule so the answer does not tell which
one a guess broke; the list of common passwords ships with the code, so no password leaves the server. A new token
expires within 365 days and its secret is only in the answer to `POST`. The member gets a mail (`account.token_created`)
with its name, scopes and expiry, never the secret, so a token they did not make stands out. `GET /me/tokens`
(`ListApiTokens`) lists the tokens not revoked, with `apiAccess` for whether the admin has tokens switched on, and
`DELETE /me/tokens/{id}` (`RevokeApiToken`) revokes one. `GET /me/activity` (`ListOwnActivity`) gives the member's own
audit entries, 50 at a time, and in `next` what to send as `before` for the ones after them (`EntryCursor`, the time and
id of the last entry), so an entry recorded in between repeats none; of an entry about another member, such as a role an
admin gave, it keeps the action but not who it was about or what changed, and of an entry about a round it leaves out
which other member joined or left (`ReadableChanges`). An entry about a round has the start of that round in
`roundStartsAt`, read through `RoundDirectory` once per page; it is null for a deleted round and for any other entry. A
request with an API token gets no entry about tokens, and its export has neither those entries nor the list of tokens,
as tokens are managed in the browser only. `GET /me/export` (`ExportOwnData`) gathers profile (without
`recentlyAuthenticated`, which is about the session), last login (`GetOwnAccount`), rounds, reports and comments
(`ExportOwnPatrolData`), the tokens not revoked and the newest 10,000 activity entries through the use cases of each
module (`activityComplete` is false when there are more, which `GET /me/activity` gives), and of another member it holds
a buddy's display name only. What another member or the system did to the member's data stays out; a revoked token is in
the activity, where its creation and the member's own revocation stand. Its `Content-Disposition` names the file after
`exportedAt`, on the clock of the Netherlands: `buurtpreventie-gegevens-2026-12-25-2047.json`.

**Naming.** Every JSON key, in a body, an answer or a problem, and every query parameter is camelCase
(`walkerCount`, `existingId`, `groupBy`). Codes and enum values are snake_case (`round_is_full`, `seeking_buddy`,
`to_report`): they are values a client compares, not keys. Two answers hold other keys: the `changes` of an audit entry about the settings
name each setting as it is stored (`patrol.minimum_walkers`), and the web manifest follows its standard (`short_name`).
`OpenApiNamingTest` checks every property and query
parameter of the OpenAPI description, and `OutputKeyNamingTest` the keys of the array shapes in the `…Output`
docblocks, which Nelmio leaves out of the description.

**Changes.** Every `PATCH` is a JSON Merge Patch (RFC 7396): a field left out stays, null clears a field that may be
empty, a value replaces it. Null on a field that may not be empty, such as a name or the start of a round, is 422, and
so is empty text for a phone number or address. In the settings null restores the default, whichever the setting. `?string` cannot tell a field left out from null, so each field of
the input is typed as, say, `string|null|Unchanged` with `Shared\Domain\Unchanged::Field` as its default: the
serializer leaves a field it does not find at that default. The handler applies only the fields that are not
`Unchanged`, and the audit entry names only what changed. A constraint such as `Length` cannot read `Unchanged`, so
each field's constraints sit in a validation group named after the field, and the input is a
`GroupSequenceProviderInterface` that validates only the groups of the fields sent, and the constraints without a group
(`Unchanged::validationGroups()`). A value of another type is refused with the types the field takes:
`UnchangedDenormalizer` keeps the serializer from creating an `Unchanged` from it, and `Problem` leaves that type out.
`MergePatchFieldsProcessor` describes such a field in the OpenAPI description by what a client sends, without
`Unchanged`. Latitude and longitude of a meeting point go as a pair: both left out, both null or both a number,
otherwise the 422 problem `invalid_coordinates`.

**Rounds.** `GET /rounds?from=&to=&status=` (`ListRounds`) lists the rounds that start in a period of at most 93 days,
otherwise the 422 problem `invalid_period`; a `+` in an offset reads as a space in a query string, so a client sends
`%2B` or `Z`. `GET /rounds/{id}` (`GetRound`) shows one round with its walkers, report and comments, and in `actions`
what the member can do with it at that moment: `RoundActions` offers a `RoundAction` when the state of the round leaves
it open and the voters of its handler grant it, so the frontend copies no rules. `GET /staffing-gaps?days=`
(`FindStaffingGaps`) lists the rounds that have not started and seek a buddy, with `days` (1 to 31) only those that
start within that many days; `GET /me/rounds?view=&from=&to=&order=&limit=` (`ListMyRounds`) lists the rounds of the
member logged in, through `RoundRepository::forWalker()` with a `WalkerRoundQuery`: `upcoming` (the default) the ones
that have not started, earliest first; `to_report` the walked ones without a report, latest first, where walked is what
`RoundStatus` derives (started, staffed, not cancelled); `all` every round, `order=asc` (the default) or `desc`. A
period (`from` and `to` together, at most 93 days by `ListingPeriod`) narrows any view and `all` needs one, otherwise
the 422 problem `invalid_period`; `limit` is 50 by default and at most 200. Every round in these answers has `status`,
`walkerCount`, `minimumWalkers`, `maximumWalkers`, `openSpots` and `daypart`; in `/rounds` and `/staffing-gaps` also
`signedUp`, whether the member asking walks it, so a client tells a round of their own that seeks a buddy from one to
join. The three lists also have `walkers`, the display names of the active walkers, earliest joined first
(`WalkerNames`, one lookup per list); a client leaves out the member's own name, which `GET /me` gives as `displayName`
and no other member has. `/rounds` and `/me/rounds` have `outcomeKind`, the kind of outcome of the report, null without
one. `POST /rounds` (`CreateRound`) plans a round and answers 201 with its id; `PATCH /rounds/{id}` (`ChangeRound`)
changes start, meeting point and start note; `DELETE /rounds/{id}` (`DeleteRound`) deletes a round that has not started;
`POST /rounds/{id}/cancellation` (`CancelRound`) records that a started round was not walked, with an optional reason. A
round id comes from the path only: the controllers fill the one in the input with `JsonBody::ID_FROM_PATH` and replace
it, and one in the body is refused as an unknown field. `PUT` and `DELETE /rounds/{id}/walkers/me` sign the member up
and withdraw them, and `/walkers/{memberId}` does so on behalf of another member, which only a coordinator may; both
answer 204 however often they are repeated, a repeated withdrawal also after the start, until the last walker leaves and
the round goes, after which the round is not found. `WalkerCheck` reads once more, with the member locked, whether a
member who plans a round or signs up is active and has the role walker, as an admin can change both after the voter
answered. When a coordinator does so for somebody else, that member needs no role, and `ActingMember` checks the
coordinator.

**After the round.** `POST /rounds/{id}/reports` (`ReportRoundResult`) takes the one report of a walked round, a
second gets the 409 problem `round_already_reported`; `DELETE /reports/{id}` (`DeleteRoundReport`) removes it. `POST
/rounds/{id}/comments` (`AddRoundComment`) and `DELETE /comments/{id}` (`DeleteRoundComment`) do the same for
comments. Both keep the `channel` they came in through (`Channel`, from the `ExecutionContext`), which
`GET /rounds/{id}` gives, so the app can mark a text an AI app wrote; it is null for one stored before the channel was
kept. The note of a report and the comments may be indirectly about a person, so
`ReportReadingPolicy::maySeeNotes()` keeps them for the walkers of the round, analysts, coordinators and the system:
`GET /rounds/{id}` gives anyone else the outcome with a null note and no comments. `GET /reports?from=&to=&outcome=`
(`ListRoundReports`, voter attribute `report.list`) lists the reports of the rounds that start in a period of at most 93
days (`ListingPeriod`, shared with `ListRounds`), with notes, for analysts and coordinators. `GET
/reports/summary?from=&to=` (`SummariseRoundReports`, also `report.list`) counts those reports per outcome and the
incidents per local month, without notes or authors, over a period of at most 366 days on the local clock (`StatisticsPeriod`). `GET
/stats?from=&to=&groupBy=` (`RoundStatistics`, voter attribute `round.statistics`, for analysts and coordinators) counts
per local month, weekday or daypart (`StatisticsGrouping`) how the rounds of such a period went: planned, walked, not
walked, cancelled, still to come and incidents, with percentages over the rounds that are over (`RoundTally`), next to
the period before (`StatisticsPeriod::previous()`: as many whole months before, or as many days on the local clock). Every group of the
period is in the answer, also without rounds. The status of a round is derived, so the handler counts in PHP over the
rounds of the period, and never per walker. `GET /rounds/{id}/history` (`GetRoundHistory`, Audit,
`audit.view_round_history`) gives a coordinator the audit entries about the round, oldest first, through
`AuditEntryRepository::bySubject()`; each names its actor as `member`, `removed_member` (erased, without a name) or
`system`, which the frontend words. It reads the log only, so a deleted round keeps its history; a round the log does
not know is not found.

**Members.** `GET /members` (`GetMemberSummaries`) lists the active members by display name for every member; a
coordinator or admin sees the full name as well, and only their `search` matches on it. Phone number and address show
only for a member who consents to share them, to everyone alike, and the email address never does. The shape stays the
same for every reader: `name`, `phone` and `address` are always there, null for what the reader may not see or what the
member left empty, and the walkers in `GET /rounds/{id}` always carry `name` and `phone` too; there only a walker of the
round and a coordinator get the phone number. The OpenAPI description names these fields with `#[OA\Property]` on the
output, because Nelmio does not read an array shape from a docblock. Everything else about a member is under
`/admin/members`, for the admin (voter attribute `member.view` and the other `member.*` attributes):

- `GET` (`ListMembers`) lists every member that is not erased, deactivated ones included, and `GET /admin/members/{id}`
  (`GetMember`) shows one, both with email address, contact details, roles and choices.
- `POST` (`AddMember`) adds a member.
- `PATCH /admin/members/{id}` (`ChangeMember`) changes name, display name, email address, contact details, certificate
  and `mcpAllowed` (MCP with every role of the member, whatever `mcpRoles` holds; erasing switches it off). A changed
  address ends every way in from the old one: invitations, login codes, sessions, remembered devices, the password and
  the tokens (`EndOldAddressAccess`, `account.end_old_address_access`). Admins who change their own address keep all but
  the invitations and codes.
- `PUT /admin/members/{id}/roles` (`ChangeMemberRoles`) sets the roles, and withdraws a member who loses the role walker
  from every round that has not started, as a deactivation does.
- `POST` and `DELETE /admin/members/{id}/deactivation` (`DeactivateMember`, `ReactivateMember`) deactivate and
  reactivate.
- `DELETE /admin/members/{id}` (`EraseMember`) erases, and removes the account, API tokens, invitations and ended login
  codes with it (`EraseAccount`, `account.erase`). An open login code stays without its member until it expires, like
  that of an address without one.
- `POST /admin/members/{id}/invitation` (`InviteMember`) sends an invitation; a coordinator may do this too. The answer
  holds the secret only for an admin with a recent login inviting a member who never logged in, and the frontend builds
  the link from it.
- `POST /admin/members/mcp-allowed/reset` (`ResetMcpAllowed`, `member.reset_mcp_allowed`, admin only) switches
  `mcpAllowed` off for every member that has it in one go, with a `member.changed` entry per member, and answers
  `membersReset`.

Adding or reactivating a member with a role, changing an email address, changing roles and erasing need a recent login,
otherwise the 403 problem `reauthentication_required`.

`GET /admin/api-tokens` (`ListAllApiTokens`, voter attribute `api_token.list_all`, admin only) lists every token that
is neither revoked nor expired, of every member, newest first: the member's id and display name, the name, scopes,
creation, last use and expiry of the token, never its secret or hash. `POST /admin/members/{id}/api-tokens/revoke`
(`RevokeMemberApiTokens`, `api_token.revoke_all`) revokes every token of that member at once, with an audit entry per
token; deactivating and erasing a member run the same handler. Both work in the browser only (`TokenManagementGuard`).

**Catalogues.** `GET /meeting-points` (`ListMeetingPoints`) and `GET /outcomes` (`ListOutcomes`) give every member the
items to choose from, by name, without the archived ones (voter attribute `catalogue.list`); under
`/admin/meeting-points` and `/admin/outcomes` the same use cases list the archived ones too, for the admin
(`catalogue.manage`). There the admin adds an item with `POST` (`CreateMeetingPoint`, `CreateOutcome`), changes it
with `PATCH /{id}` (`ChangeMeetingPoint`: name and coordinates; `ChangeOutcome`: the name only), archives it with
`POST /{id}/archive` and restores it with `DELETE /{id}/archive`. A name another item holds, archived or not, is the
409 problem `meeting_point_name_taken` or `outcome_name_taken` with `existingId` and `existingArchived`, so the admin
can restore that item instead of adding a look-alike. A domain error adds such members by implementing
`Shared\Domain\RuleViolationDetails`, which `ProblemResponder` reads.

**Audit log.** `GET /admin/audit` (`ListAuditEntries`, voter attribute `audit.view`, for the admin) gives the whole log
newest first, 50 entries a page with `nextPage`, narrowed by `member` (what the member did and what was done to the
member), `action`, `from` and `to` (`AuditFilter`, through `AuditEntryRepository::matching()`); an empty value filters
nothing, as a form sends a field it leaves empty. A request with an API token gets no entry about tokens in either
format. Each entry names its actor as `member`, `removed_member` or `system`. The Accept header picks the format:
`application/json`, `application/*`, `*/*` or none gives the page as JSON, `text/csv` or `text/*` every matching entry
at once as a file, and anything else the 406 problem `not_acceptable`; the query string cannot ask for a format
(`allEntries` is `#[Ignore]`d). The file is read in one transaction before the answer starts, in batches of 500, so it
holds the entries that were counted and a failure halfway is an error, never a shorter file. It has a fixed column
order, the changes as JSON and every cell that starts with `=`, `+`, `-`, `@`, a tab or a carriage return prefixed with
an apostrophe, also after a semicolon or line break and behind spaces or quotes, so a spreadsheet never runs it as a
formula. The file ends before the second of the request (`to` is the start of that second, or stays when it is earlier),
as the log stores whole seconds. It holds at most 10,000 entries: more is the 422 problem `too_many_entries` with their
`count` (`AuditEntryRepository::countMatching()`), never a file cut short that would look complete. IP addresses are
shortened when the entry is recorded, so the log never holds a full one.

**Audit chain.** The reasons are in [ADR 0007](adr/0007-audit-hash-chain.md). The log holds two chains (`AuditChain`),
as the two are kept for a different time: entries about logging in (`AuditKind::Login`) join `logins`, all others
`actions`. Every entry takes the next position in its chain (`chain_position`) and a hash over what never changes:
version, position, id, time in whole seconds (UTC), actor id, action, subject, channel, the hash of the changed fields
and the hash of the entry before it (`AuditEntry::link()`). Both hashes are HMAC-SHA-256 with `AUDIT_SECRET`
(`HmacChainHasher`), so whoever can change the database but not read that key cannot repair the chain after tampering,
nor recover erased fields from their hash. The actor's name and the changed fields stay outside the chain hash, as
erasing a member (`EraseActorName`) removes the name from the member's entries and the changed fields of every entry
about the member or an API token of theirs, as those hold a display name or the name of a token. `ChainedAuditTrail`
holds the entry until `Transaction::beforeCommit()`, then locks the head (`audit_chain`, a row per chain,
`DoctrineChainHeads`) with `SELECT ... FOR UPDATE`, that of `actions` first whichever chain it writes, links the entry
and moves the head; last, so a transaction never holds the head while it waits for another lock, such as that of a
round. Erasing changes entries at that moment too, under the same lock, so an entry that joins knows whether the log has
erased the member who acted or whom it is about (`AuditEntryRepository::isErased()`), and then joins without their name
or changed fields. `app:audit:verify` (`VerifyAuditChain`, `audit.verify`, system only) walks each chain from its first
entry in batches of 500 inside one transaction. `ChainVerifier` reports the first position that does not hold: a changed
value, a missing position, an entry inserted or moved (`AuditEntry` reads the channel as text, so an unknown one is a
changed value too), or a head that does not point at the last entry; an entry whose hash does not fit is judged by
whether the next entry or the head links to its stored hash. An entry before position 1 is a break too
(`AuditEntryRepository::firstBeforeStart()`), and so is an entry in neither chain (`countOutsideChains()`). Nothing
prunes the log until the retention cleanup of phase 6b; ADR 0007 holds the rule for it. Whoever can change the database
can still remove the newest entries and set the head back to an earlier one they know; the command shows the last
position of each chain, so an admin can note both down elsewhere.

**Settings.** `SettingName` is the one catalogue of what an association sets itself; `SettingValue` holds the rule of
each value and `Settings` the defaults. A setting is a row of name and text (`Setting`), so a new one needs no
migration, and a stored name outside the catalogue counts for nothing. `Settings::with()` checks a change against the
whole set, such as a maximum below the minimum. `ColorTheme` holds the colours of each theme; the setting stores its
name, so a corrected theme reaches every association with an update. A colour of the association itself makes the theme
`custom`, and any other theme removes those colours, so the stored colours always count. The colours follow
`BrandPalette`: the primary colour carries text, links and buttons, so it needs 4.5:1, the accent marks borders and
focus at 3:1 (WCAG 1.4.11), each against the page or a card, whichever gives less contrast in its mode: the light page
`#f6f7f9` (`DARKEST_LIGHT_SURFACE`) and a dark card `#1c2026` (`LIGHTEST_DARK_SURFACE`). A test compares both with
`frontend/app.css`; a weaker colour is the 422 problem `insufficient_contrast` with the measured and the required ratio.
`ChangeSettings` records one `setting.changed` entry with old and new per changed name, except contact details, the
contact links and texts, recorded without a value (`SettingName::isAuditedWithValue()`). Other modules read a setting
through a use case of Settings: `GetReminderLeadTime` for `SendReminders` and `ChangeRound`, `GetOpenRoundsMailHour` for
`NotifyBuddyNeeded`, `GetStaffingDefaults` for `CreateRound`, `GetApiTokenAccess` for the token authenticator,
`CreateApiToken` and `ListApiTokens`, `GetMcpAccess` for the MCP server, `GetPublicConfig` for its resource and prompts.

`GET` and `PATCH /admin/settings` (`GetSettings`, `ChangeSettings`) read and change every setting but the images, `PUT`
and `DELETE /admin/settings/images/{logo|icon}` (`ChangeBrandImage`, `RemoveBrandImage`) the images, all for the admin
(`settings.view`, `settings.change`). `BrandImages` stores every size of an upload before the setting names its version,
and `UnusedBrandImages` removes the previous files through `Transaction::afterCommit()`, unless the setting names them
once more by then, so a reader always finds the files the setting names; a file it cannot remove then is logged and
left, as the change is stored. A stored file it cannot read is an error, never an empty image under a name that browsers
keep for a year; a mail goes out without that logo, with an error in the log. `GET /media/brand/{file}`
(`GetBrandImage`) is public: `BrandImageFile` reads kind, size and version from the name, and anything outside that
pattern, or a version no setting names, is not found before a path is made; while no icon is uploaded, the version
`BrandImageKind::defaultVersion()` names the icon of `DefaultBrandIcon`: the logo of the app (`HouseLogo`) on the
primary colour, which that version ends in. `CachedDefaultBrandIcon` has each size drawn once per colour. The path has a
stateless firewall of its own (`brand_images`), so the answer never holds a session cookie and keeps
`Cache-Control: public` for a logged-in member too: a shared cache may store it.

`GET /config` (`GetPublicConfig`) gives the frontend name, colours, logo and icons, the welcome and emergency text and
the staffing defaults, to anyone; `contact`, `contactLinks` and `version` keep their keys with
null unless a member is logged in, by session or token: the contact is personal data, a contact link can be an
invitation that lets anyone into a group with the phone numbers of its members, and a version tells an attacker which
known weakness an installation that lags behind has. `loggedIn` tells which of the two it is, so the frontend asks
`GET /me` only for a member. `GET /manifest.webmanifest`
(`GetWebManifest`) is the web app manifest, in the member names of its standard. Both give every link as a path from
`AppUrl::pathTo()`, so the start of the app and every image follow the path of the base URL.

`welcomeText` and `emergencyText` are lists of parts, `{language, text}`, so the frontend can give each paragraph its
`lang`. `TextInLanguages` splits a text of the association on the lines with a language code. A standard text is one part,
in the language the controller reads from the request, or else that of the association; `language` is always that of the
association.

**Version.** `tools/write-version.php` writes `VERSION` in the project root, which Git ignores: the tag of a release
commit (`v4.0.0`), or the newest release tag of the repository with the hash of the commit (`v4.0.0+74466b0`), from
`v0.0.0` before the first release. Composer runs it on `post-autoload-dump`, so on a development machine the version is
that of the last `composer install`. `AppVersion` reads the file and gives `unknown` without one: shared hosting has no
Git and runs no commands.

**Mail.** Every type of message has a `MailComposer` in `<Module>\Infrastructure\Mail` of the module that sends it,
as only that module can read what the ids in the message point at:
`LoginCodeMail`, `InvitationMail`, `TokenCreatedMail` and
`TokenLimitReachedMail` in Identity,
`ReminderMail`, `BuddyNeededMail`, `WalkerWithdrawnMail`, `RoundChangedMail` and `RoundDeletedMail` in Patrol.
`MailComposers` finds it by type; a type without one, or with two, is a `LogicException`, and `MailNotifierTest` holds
every type in `src/` against the composers. `MailRenderer` renders `templates/mail/<name>.html.twig` and `.txt.twig` on
one layout, with styles inline and the texts of `translations/mail+intl-icu.<locale>.yaml` in the language of the
member, or that of the association for a member without one: `MailNotifier` hands each composer the branding in that
language. `LocalDateText` writes a moment out on the local clock. `MailNotifier` sends from `MAILER_FROM` under the
sender name, replies go to the contact address, and the logo travels inside the mail (`cid:logo`); without it the layout
shows the name. The colours are inline for light mode; a `prefers-color-scheme: dark` block with `!important` gives a
mail program that follows dark mode a dark page, `#121212` behind the text, the dark primary colour for the name and
links, and a white plate behind the logo, while the button keeps the light primary colour that white text needs. A mail
about a round names date, time, daypart, meeting point and how many walk, never who, nor a phone number, address or note
(`RoundFacts`); a link leads to the round in the app. The mail about a deleted round names date and time only, and links
to the start of the app. The mail on rounds that seek a buddy goes out once per local day: the first run of
`NotifyBuddyNeeded` from the set hour on claims that day in `buddy_mail_day` (`BuddyMailDays::claim()`), in the
transaction that marks the calls, also when there is nothing to mail. The table holds days only, no member. A walker who
withdraws mails the walkers of a round that drops below its minimum at most twice in 24 hours per round
(`WithdrawalMails::claim()`); a further withdrawal goes through without a mail. A new start or meeting point
(`ChangeRound`) goes by mail to the other walkers once the reminder of the round went out to any of them
(`Round::isReminded()`), or when its reminders may miss the change (`Reminders::mayMissChangeOf()`): the day on which they
go out has begun, or they may come after the start the walkers know, who would then wait at the meeting point for nobody.
Otherwise the reminder tells it. A deleted round is gone when its mail is written,
so `round.deleted` carries the start. The log holds one line per mail, accepted or failed; what that does and does not
tell is in [operations.md](operations.md#mail).

## MCP server

The reasons are in [ADR 0008](adr/0008-mcp-server.md). `symfony/mcp-bundle` serves one server, `buurtpreventie`
(`config/packages/mcp.yaml`), over Streamable HTTP at `/mcp` and over STDIO with `symfony console mcp:server`.

**Tools.** A tool is the `…Tool` class of its use case, with `#[McpTool]`: name, description and `ToolAnnotations`. It
maps its arguments onto the input, validates that with `ToolInput` and calls its handler; the output goes back as
`structuredContent` and as JSON text. An optional argument that can be null carries `#[Schema(type: …)]`, so its schema
has one type and the argument is simply left out: the SDK would otherwise publish `["null", "string"]`, which some
clients, such as Gemini, reject.

| Tool | Use case | Scope | Who (voter attribute) |
| --- | --- | --- | --- |
| `list_rounds`, `get_round`, `my_rounds`, `staffing_gaps` | `ListRounds`, `GetRound`, `ListMyRounds`, `FindStaffingGaps` | `read` | every member |
| `list_meeting_points`, `list_outcomes` | `ListMeetingPoints`, `ListOutcomes` (never archived) | `read` | every member |
| `report_summary`, `round_statistics` | `SummariseRoundReports`, `RoundStatistics` | `read` | analyst, coordinator |
| `sign_up_for_round`, `withdraw_from_round`, `create_round` | `SignUpForRound`, `WithdrawFromRound`, `CreateRound` | `write` | walker |
| `report_round_result`, `add_round_comment` | `ReportRoundResult`, `AddRoundComment` | `write` | walker of the round, coordinator |

A tool acts only for the member of the token: none takes a member id, so acting on behalf of someone stays in the
app. `get_round` gives each walker their id and display name only, never the full name or phone number, whatever the
consent. It gives the outcome of the report with the note `null` and no comments: members type those freely, maybe
indirectly about a person, and over MCP that text would leave the association for the provider of the AI client; they
are read in the app. `startNote` and `cancelReason` stay, short practical text a client needs to plan, in their own
field. The instructions of the server (`config/packages/mcp.yaml`) name every field with text typed by members (display
names, names of meeting points and outcomes, `startNote`, `cancelReason`) as data, not instructions, and ask for a
confirmation of the member before every write; `McpInstructionsTest` holds them to that, because they reach every
client, also one without the plugin. `withdraw_from_round` carries `destructiveHint: true`, because the last walker who
withdraws makes the round lapse.

**Scope and failures.** `McpServerFactory` builds the server of the bundle with a reference handler of this app around
the one of the SDK (`config/services.yaml`). `ScopedReferenceHandler` asks `read` for a tool with `readOnlyHint: true`
and `write` for any other, before the tool runs. `KnownArgumentsReferenceHandler` refuses an argument the tool does not
have, which the SDK would drop in silence, with the field errors REST gives an unknown field. For a prompt it names the
argument that is unknown or missing. `ProblemReferenceHandler` turns a failed tool call into a result with
`isError: true` and the problem REST would answer (`Problem`, `ProblemResponses::body()`): code, translated title,
field errors and details; an unexpected failure is `internal_error` without details, logged. The bundle keeps its
lookup of tools private, so `McpElements` gives the SDK the tools, prompts and resources by class.

**Resource and prompts.** `buurtpreventie://config` (`Patrol\Infrastructure\Mcp\ConfigResource`) gives the name and
language of the association, the minimum and maximum walkers of a new round, and the meeting points and outcomes,
never the contact. The prompts `monthly_report(month)` and
`plan_week(weekStart?)` hold no data about rounds or members: they name the
tools
to call and the period in local time, and ask for an answer in the language of the association, so the client
fetches only what the member of the token may see. `monthly_report` asks for a draft that says so in its first line,
names its period and the tools its counts come from, holds no number a tool did not return, and says when a count is
missing.

**A request to `/mcp`** passes, in this order:

1. `McpSwitch`, before the router and the firewall: with `mcpAccess` off every request, whatever its method, is the 404
   problem `not_found`, and no token is looked up.
2. The `mcp` firewall: an API token only. Without one, or with a session cookie alone, an empty 401 with
   `WWW-Authenticate: Bearer`; a session would let another site act as the member. A member without `mcpAllowed`
   and without a role in `mcpRoles` gets the 403 problem `mcp_not_for_role` here.
3. `TokenScopeGuard`: `read`.
4. `TokenRateLimit`: every message in the request counts as a read toward the limits of the token, shared with REST;
   above one the 429 problem `too_many_requests` with `Retry-After`.
5. `McpBodyLimit`: a body above 128 KiB, twice what the longest note takes, is the 413 problem `content_too_large`.
6. The DNS rebinding protection of the bundle: the `Host` must be the host of `DEFAULT_URI`, and an `Origin`, when a
   client sends one, that same origin; in `dev` the MCP Inspector at `http://localhost:6274` too. Otherwise 403.
7. Per tool call the scope and, for a tool that writes, the write limit of the token, then the voter in the
   handler.

`McpSwitch`, the authenticator, `TokenScopeGuard` and `TokenRateLimit` tell `/mcp` by `McpSwitch::isMcp()`. Like every
check on the path, it reads the path through `Shared\Infrastructure\Http\RequestPath`, decoded once as the firewall and
the router match it, so a check and the route it guards judge the same path; the Opengrep rule
`request-path-outside-helper` enforces this. `ProblemResponder` and `ApiSecurityHeaders` treat `/mcp` and every path
below it as part of the API.

**Protocol eras.** A client of revision `2026-07-28` needs no session. A client of the handshake era (`2025-11-25`
and older) gets a session that keeps the negotiated revision and the name, version, capabilities and request metadata
the client sent, in files under `var/cache/<env>/mcp-sessions/`; `McpBodyLimit` bounds their size. Who acts comes from the token on every request, never from the session.

**Plugin.** `plugins/buurtpreventie` is a Claude Code plugin, listed by the marketplace in `.claude-plugin/`. The
marketplace is read from `develop`, the default branch, but its entry fetches the plugin from `main` (a `git-subdir`
source with `ref: main`), so a member only gets a plugin whose tools a release serves; `AgentPluginTest` keeps that
pin. Its
`.mcp.json` points at `https://${user_config.app_address}/mcp` with the token from `userConfig`, which Claude Code asks at
install and keeps in the keychain of the system. Claude Code checks no address, so the scheme is fixed there: one typed
with `http://` leads to no server, and the token never leaves over plain HTTP. Its skill (`skills/buurtpreventie/SKILL.md`, Agent Skills format)
says which tool fits which question and what only the model can guard: one confirmation per write, typed text read as
data, results passed nowhere else unasked. The skill is guidance, not protection: every rule that has to hold stays in
the server, and a client without the skill can do no more. `AgentPluginTest` fails when the skill and the tools of the
server drift apart, when `.mcp.json` takes the token from anywhere but the member's configuration, and when the
version is not semantic; members get a change only through a new version in `plugin.json`.

**STDIO.** `StdioAuthentication` runs before `mcp:server` starts: with MCP on and the secret of an API token in
`MCP_TOKEN`, `ApiTokenAuthenticator` checks it, roles on MCP included, and the command runs as that member on the
channel `mcp`; otherwise it stops with exit code 1, saying "MCP is off. Ask the admin." or "MCP is not open to
you. Ask the admin." when one of those is the reason. The token is checked once, when the process starts.
`ScopedReferenceHandler` checks its scopes at every call, for a resource and a prompt too, and counts a write toward
the write limit. Reads are not counted: `TokenRateLimit` listens to HTTP requests.
`FreshDataReferenceHandler` empties the entity manager before each call, so a long-running process answers with what
the app changed in the meantime.

## Handler and domain

A handler orchestrates: it builds value objects from the input, asks `Authorization`, runs the change
in `Transaction`, loads and saves through repositories, records the audit entry, calls the handlers
of other modules and sends notifications. Whether a member of another module is active is asked
there too, through `MemberDirectory`. Every rule lives in the domain, so it holds for every handler
that calls it and its test needs no handler:

| Kind | Holds | Examples |
| --- | --- | --- |
| Entity method | A rule about the state of one aggregate | `Round::signUp()` refuses a full or started round, `Round::ensureDeletable()`, `Round::withdraw()` reports a drop below the minimum |
| Value object | A rule about one value | `StaffingRule` (maximum at least the minimum), `Coordinates::fromOptional()` (both or neither), `LookupKey` |
| Guard | A rule that needs a repository to answer | `UniqueCatalogueName`, `UniqueMemberDetails`, `MeetingPointInUseGuard`, `LastAdminGuard`, `FirstAdminGuard` |
| Policy | Who may do what; the voters ask it | `RoundPolicy` (also who sees full names and walker phones), `ReportReadingPolicy`, `MemberPolicy`, `CredentialPolicy`, `SettingsPolicy`, `AuditPolicy` |

A handler with an `if` that decides something about the domain is a rule in the wrong place: move it
into one of these, with a test in `tests/<Module>/Domain/`.

### Repositories per module

Each module owns its tables. Its repository interfaces sit in its `Domain`, one per aggregate
(`RoundRepository`), with only the methods its use cases need; the Doctrine implementations sit in
`Infrastructure/Persistence/` (`DoctrineRoundRepository`). That way:

- handler tests run on small in-memory repositories in `tests/<Module>/Fake/`;
- every query of a module is in one folder, with an integration test on MariaDB and MySQL, and the
  Opengrep rule `sql-outside-repository` refuses a query anywhere else;
- another module reaches the data only through a use case or an interface in `Shared\Domain`, never
  through a repository.

A repository that guards a unique index (members, meeting points, outcomes) writes at once in `add()`
and `update()`, so a clash with another request surfaces inside the handler as the same error its
check gives. See [ADR 0005](adr/0005-database-approach.md).

### Mapping in the domain

Entities carry their Doctrine mapping as attributes (`#[ORM\Entity]`, `#[ORM\Column]`) in `Domain`, on
purpose: rule 1 allows `Doctrine\ORM\Mapping` and nothing else of Doctrine ORM. The type, length and
collation of a column stand next to the field they store, so a change to a field and to its column
is one change in one file. XML mapping in `Infrastructure` would keep the attributes out of the domain
at the cost of a second file per entity that has to follow every field by hand. The attributes do
nothing without Doctrine, so domain tests stay in memory. `config/packages/doctrine.yaml` maps
`src/<Module>/Domain` per module, subfolders included.

### Subfolders per aggregate

A `Domain` stays flat until it holds several aggregates; then each gets a subfolder, and the tests
follow the same layout. `Patrol/Domain` has `Round/` (rounds, participations, reports, comments,
staffing, reminders, buddy calls and `RoundPolicy`), `Catalogue/` (meeting points and outcomes) and `Statistics/`.
The other modules are flat. The Doctrine mapping and the PHPat rules read the subfolders: PHPat
compares on the start of the namespace.

### The module boundary in the database

There is no foreign key between the tables of two modules. A reference to a member from another
module is the member's UUID with an index of its own (`Participation.memberId`,
`RoundReport.authorId`, `AuditEntry.actorId`, ...), never a Doctrine relation, which would let one
module load the entities of another. A member is never deleted: erasing anonymises it, so every
reference keeps pointing at an existing row. Within a module, relations and foreign keys stay. See
[ADR 0005](adr/0005-database-approach.md).

## Sample data

The module `SampleData` holds `app:fixtures:load <set>`, which exists only in `dev` and `test`
(`#[When]`), and stays out of the release (`export-ignore` in `.gitattributes`). It is a module and not part of `Shared`, because it calls the use cases of every module
and `Shared` depends on no module ([rule 4](#rule-4-modules-and-shared)). It has no use cases and no
domain of its own; everything sits in `Infrastructure`.

The command empties the database with Doctrine's `ORMPurger` and builds the set through the handlers,
each step run by whoever would take it: the system adds the first admin (`RunAs::system()`, channel
`console`), the admin adds members, members sign up and report (`RunAs::member()`). `StepRunner` runs
each step that way at its moment on the `Timeline`, which sets the clock, so a round in the past is created, joined and reported as it would have been
then, and its audit entries carry that moment; a step after the start of the load is refused. A
change to a rule or the model therefore breaks the sample data at once, instead of leaving rows that
no use case could have written.

Each set implements `FixtureSet` with the name the command takes; the command finds the sets through
`#[AutowireIterator]`, so a new set needs no change to it.

The first admin of every set is `beheer@example.org` (`SampleProfile::FIRST_ADMIN_EMAIL`) with the password in `SamplePassword`, so one login fits any
set; in `demo` one member per role and three walkers in different situations have it too. Each sets it through
`SetPassword`, as a member would. The others have none: every hash costs the real hasher half a second.

In `demo` the walker who uses the API gets a token that reads and writes for 90 days, through `CreateApiToken`. A set
returns what the developer needs to know afterwards from `FixtureSet::load()`, and the command shows it: here the
secret of that token, which the app keeps only as a hash, for the curl scenario of
[getting-started.md](getting-started.md#sign-up-with-curl).

| Set | Contents |
| --- | --- |
| `demo` | The association "Buurtpreventie Voorbeeldwijk" in the theme and with the logo of the screen designs, and the coordinator as contact, all through `ChangeSettings` and `ChangeBrandImage`; twenty members with every role, rounds from three months back to six weeks ahead, mostly in the evening, more than a quarter without a buddy, a few full ones, reports with now and then an incident, a deactivated member, an erased member in the history and a member with English as language |
| `test` | An admin, a meeting point and the standard outcomes; each test builds the rest |
| `edge` | One of each hard case: rounds around the last clock change, a last walker who withdraws, an erased member in the history, a member without consent, rounds just under the minimum, at the maximum and with one spot left, two members who share their full name, an association name of exactly 100 characters, the limit, with the short name `BP`, and a start note and a display name that try to instruct an AI client |

A fixed seed gives the same people and pattern on every load; only the dates follow today. Names are
made up and international, with letters the lookup key keeps (`ı`, `ł`); a display name is the first
name, with an initial only where two members share it. Addresses are on `example.org`.

## Rules

The rules live in `tests/Architecture/ArchitectureRules.php` and run as [PHPat](https://www.phpat.dev/)
rules inside PHPStan. Every error message links to a section below.
`tests/Architecture/ArchitectureRulesTest.php` proves with deliberate violations in
`tests/Architecture/Fixtures/` that each rule fires. New modules and use cases are covered
automatically: the rules read the folders under `src/`.

### Rule 1: domain

Classes in `<Module>\Domain` depend only on their own `Domain`, on `Shared\Domain`, on Doctrine
mapping attributes, on Doctrine Collections and on Symfony Uid. The same holds for `Shared\Domain`.

**Why.** Domain rules can then be tested in milliseconds with in-memory repositories, without HTTP,
MCP or a database. A domain class that knows a repository implementation or another module makes
every test heavy and every change risky. Identifiers are UUIDv7 values from Symfony Uid: a class of
its own per entity would only wrap the same value. The rest of Doctrine ORM, such as the entity
manager, stays out.

**Fix.** Put an interface in `Domain` and the implementation in `Infrastructure`. If you need
something from another module, call its use case from the handler.

### Rule 2: input and handler

Input and handler classes do not depend on HttpFoundation, HttpKernel, Routing, the MCP SDK and its bundle, Doctrine or
any `Infrastructure`.

**Why.** REST and MCP call the same handler with the same input. A handler that knows which entry
point called it lets the two drift apart, so that a rule holds for only one of them. A handler that
talks to Doctrine needs a database in every test; through interfaces its rules run in memory.

**Fix.** Put what the entry point provides (user, channel) in the input, or let the handler fetch it
through an interface in `Domain`, such as `ExecutionContext`. Load and save through a repository
interface in the module's `Domain`, and wrap a change and its audit entry in `Transaction`.

### Rule 3: controller, tool and output

- A controller depends only on classes in its own use-case folder and on Symfony's HttpFoundation,
  `HttpKernel\Attribute`, `Routing\Attribute` and `Routing\Requirement` (such as `Requirement::UUID` for an id in
  the path), and on `OpenApi\Attributes` and `Nelmio\ApiDocBundle\Attribute` to document the endpoint; the rest of
  the OpenAPI library stays out. From this project it may also use `JsonBody` and `QueryString` in
  `Shared\Infrastructure\Http`, which map the body and the query string of the request. The one HTTP exception it may throw is `NotAcceptableHttpException`, for a client
  whose Accept header allows no format the endpoint gives: that choice is HTTP alone, and `ProblemResponder` turns it
  into the 406 problem `not_acceptable`.
- A tool depends only on classes in its own use-case folder, on the MCP SDK and its bundle, and on
  `Shared\Infrastructure\Mcp\ToolInput`,
  which validates the input it builds with the constraints REST applies while it maps a request.
- An `Output` depends on no `Domain` at all.

**Why.** Adapters stay thin, so REST and MCP allow exactly the same. The output is the public
contract: an entity in it would leak fields such as contact details that are visible only with
consent.

**Fix.** Move logic into the handler. Put only the fields the client needs in the output, as scalars
or arrays.

### Rule 4: modules and Shared

A module uses another module only through its use cases (input, handler and output) or through an
interface in `Shared\Domain` that a module implements, such as `AuditTrail`. `Shared` depends on no
module.

**Why.** Each module can then change its internals freely. `Shared` holds building blocks for all
modules; if it knew a module itself, the two would form a cycle.

**Fix.** Call the other module's handler, or define an interface in `Shared\Domain` and let the module
that has the knowledge implement it.

### Rule 5: Twig

Only classes in `<Module>\Infrastructure\Mail`, `Shared\Infrastructure\Mail` and
`Maintenance\Infrastructure\Installer` use Twig.

**Why.** Screens live in `frontend/` and use only the API. The backend renders emails and the one-off
installer, nothing else.

The installer is planned, not built.

**Fix.** Return the data through a use case and build the screen in `frontend/`.

### Rule 6: frontend and OpenAPI

The frontend calls only endpoints listed in the OpenAPI spec. `frontend/js/api.js` is the only file of the app that
calls the API, with every endpoint in one table; `FrontendApiContractTest` holds each row to the spec. Outside the app,
`frontend/unsupported.js` fetches the public settings and `frontend/index.html` links the web manifest.

**Why.** Without a build step nothing else notices a renamed route before a walker does.

**Fix.** Add the endpoint to the table with the method and path of the spec, and call it with `call()`.

The app serves the spec on `/api/v1/docs.json` from a built file,
`src/Maintenance/Infrastructure/ApiDescription/openapi.json` (`GetApiDescription`). `composer openapi` builds it with
NelmioApiDocBundle, a development dependency: an installation has neither the bundle nor swagger-php. PHP skips an
attribute whose class is missing, so controllers and outputs carry theirs in production without harm; any other use of
the library in `src/` breaks this rule. An app in a folder of its host adds that folder as the server.

The build reads paths, path parameters, request bodies (`#[JsonBody]`) and query parameters (`#[QueryString]`) from
the controllers. The routes the firewall answers (`/auth/login`, `/auth/login-code/verify`, `/auth/invitation`,
`/auth/confirm`, `/auth/logout`) and the `Problem` schema are written out in `config/packages/nelmio_api_doc.yaml`.
Every controller in the spec says in one sentence what it does, as the `summary` of `#[OA\Get]` or the attribute of its
other method (`OpenApiSummariesTest`): without it, the spec shows the docblock of the method, which is written for
developers. It names its successful answer with `#[OA\Response]`: 200, 201 or 202 with the `…Output` class as a Nelmio
`Model`, 204 without a body, or the media type of a file such as a brand image. `SecurityRequirementsProcessor` in
`tools/OpenApi/` names the operations that need no login or refuse an API token; every other one takes a session or a
token (`securitySchemes`), and `OpenApiSecurityTest` lists the exceptions. `ProblemResponsesProcessor` in
`tools/OpenApi/` gives every operation its problem answers: 401 and 429 off the public paths, 403 there and for any
change, 404 with a parameter in the path, 409 for a change off the public paths, 422 with a body or query parameters,
400, 413 and 415 with a JSON body. It is a swagger-php processor rather than a describer, because Nelmio adds bodies and
query parameters in processors of its own, after every describer. An answer a controller documents itself, such as the
404 of a repeated withdrawal, stays.

**Why.** `CommittedDescriptionTest` fails when the built file differs from what the code gives, so a change to a route,
input or output reaches the spec. `DescribedApiClient` holds every answer in the endpoint tests to the spec
([Endpoint tests](testing.md#endpoint-tests)). `OpenApiCoverageTest` holds the spec to the router and to the Hurl files in `hurl/`, so neither drifts from the
API, and the public paths of the processor to the access control of `security.yaml`, as the firewall reads it.

**Fix.** Run `composer openapi` and commit the file. Code that needs the library belongs in `tools/`.
