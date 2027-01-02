# Configuration

Technical settings are environment variables. Settings an association changes itself (name, colours,
contact, texts) live in the database; the admin reads them with `GET /api/v1/admin/settings` and changes them with
`PATCH /api/v1/admin/settings`, a JSON Merge Patch where null restores the default.

## Files

| File | In Git | Contents |
| --- | --- | --- |
| `.env` | yes | Defaults without secrets |
| `.env.dev`, `.env.test` | yes | Defaults per environment, for development and tests only |
| `.env.local` | no | Settings and secrets of this machine or server, next to `.env` |
| `.env.local.php` | no | The PHP version of it for a server, next to `.env`: `composer dump-env prod` writes it. With this file there, Symfony reads no `.env` file at all, so it holds every value, and a change in `.env.local` counts after the next dump |

Symfony reads `.env`, then `.env.local` (not in `test`), then `.env.dev` or `.env.test` for the environment, and last
`.env.dev.local` or `.env.test.local`; a later value wins. Real secrets live only in `.env.local` or
`.env.local.php`, never in a file in Git.

`compose.yaml` takes `MARIADB_VERSION`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD` and
`MYSQL_ROOT_PASSWORD` from the shell; the defaults (`10.11`, `buurtpreventie`, `app`, `app`,
`root`) are for development only.

## Variables

| Variable | Purpose | Default |
| --- | --- | --- |
| `APP_ENV` | Environment: `dev`, `test` or `prod`. An installation runs in `prod` only | `prod` in a release, whose `.env` `git archive` fills in; `dev` in a checkout |
| `APP_SECRET` | Key that signs the remember-me cookies, the login codes and the keys of the rate limits. Unique and secret per installation; replacing it ends every remember-me cookie and open login code. Always generated, never typed: `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'` makes one for `.env.local` | required in production, in `.env.local` |
| `AUDIT_SECRET` | Key of the hash chain in the audit log (HMAC-SHA-256), apart from `APP_SECRET`, so replacing that leaves the chain intact. Generated like `APP_SECRET`. Without it the app writes no audit entry, so every change fails; a lost key leaves the chain impossible to check, so it belongs in the backup, kept apart from the database backup. Replacing it is not built | none: required everywhere, in `.env.local`; in `test` a public value in `.env.test` |
| `DATABASE_URL` | Database connection. Locally the Symfony CLI sets it from the `database` container in `compose.yaml`; on a server it goes in `.env.local`, such as `mysql://db_user:db_password@localhost:3306/db_name?charset=utf8mb4` for MariaDB and MySQL alike. URL-encode special characters in the password (`@` becomes `%40`, `:` `%3A`, `/` `%2F`, `#` `%23`, `%` `%25`), or the connection fails with a misleading error. Leave out `serverVersion`: hosts upgrade without notice, and a stale version makes Doctrine generate SQL for the wrong platform; without it, DBAL reads the version when it connects. Tests add `_test` to the database name | none; in `test`, an unreachable address in `.env.test`, so the kernel boots and the database tests skip |
| `MAILER_DSN` | How mail leaves the app, such as `smtp://user:password@smtp.example.org:587` on a server. Locally the Symfony CLI sets it from the `mailer` container (Mailpit) in `compose.yaml` | `null://null`, which sends nothing; always in `test` |
| `MAILER_FROM` | Sender of every mail, an address the mail server may send from | `noreply@localhost` (in `config/services.yaml`) |
| `MCP_TOKEN` | The secret of an API token for `symfony console mcp:server` (MCP over STDIO), which runs as the member of that token with its scopes. Set it where the MCP client starts the command, such as `env` in its configuration, never in a committed file. Without it, or with a token that is refused, the command does not start | none |
| `HSTS_MAX_AGE` | Seconds a browser keeps to HTTPS for this host after an API answer over HTTPS (`Strict-Transport-Security`), such as `31536000` for a year. Opt-in per installation: set it only once HTTPS works there, because a browser that has it refuses the site over HTTP until the time runs out, also when the certificate is lost. Covers this host only, not other subdomains of the domain | `0`, which sends no HSTS (in `config/services.yaml`) |
| `SYMFONY_TRUSTED_PROXIES` | Only for an installation behind a proxy or CDN: the addresses of that proxy, comma-separated, each an IP address or a range such as `192.0.2.0/24`. The app then reads the client address from `X-Forwarded-For` and the scheme and port from `X-Forwarded-Proto` and `X-Forwarded-Port` (`SYMFONY_TRUSTED_HEADERS` names other headers). The client address counts toward the limits per IP address on login and login codes, and is stored shortened in the audit log. Behind a proxy without it, every visitor shares the address of the proxy, so one person can block logging in for everyone. Never set `REMOTE_ADDR` or `0.0.0.0/0`, nor trust a proxy while the server is also reachable directly: anyone then picks their own address, which defeats the limits per IP address | none: the client address is the address that connects |
| `UPLOAD_DIR` | Absolute path of the folder for uploaded files, outside the web folder: the logo and icon go in `brand/` under it. The PHP user writes there, and a backup includes it | `var/uploads` in the project (in `config/services.yaml`) |
| `STATE_DIR` | Absolute path of the folder for session and lock files, in `sessions/<env>/` and `lock/<env>/` under it, outside the web folder. The PHP user writes there, and every PHP process of the app needs the same folder. A backup leaves it out | `var` in the project (in `config/services.yaml`) |
| `DEFAULT_URI` | Base URL of the app for links outside a web request, such as in emails and from the console. A subdomain (`https://buurtpreventie.example.org`) or a path (`https://example.org/buurtpreventie`), without `/public`; a trailing slash makes no difference. Anything but an http or https address with a host and at most a path is an error for `/api/v1/health`, `/api/v1/config`, the web manifest and every action that can send a message, a request for a login code included. Its host is the only host the MCP server answers (DNS rebinding protection) | `http://localhost` (in `config/services.yaml`) |

## Settings of the association

Every setting a change of the settings takes, by its name in the API; the logo and icon are
[uploaded](#logo-and-icon). The catalogue is `Settings\Domain\SettingName`; a value is stored once the
admin sets it, also when it equals the default, and null removes it again.

| Setting | Takes | Default |
| --- | --- | --- |
| `associationName` | Text, at most 100 characters | Buurtpreventie |
| `associationShortName` | Text under the icon on a home screen, at most 30 characters | Buurtpreventie |
| `colorTheme` | `blue`, `taupe`, `green`, `purple`, `grey` or `custom`; see [Colour theme](#colour-theme) | `blue` |
| `primaryColor`, `accentColor` | `#rrggbb`; at least 4.5:1 and 3:1 against `#f6f7f9`, the light page | those of the theme |
| `primaryDarkColor`, `accentDarkColor` | `#rrggbb`; at least 4.5:1 and 3:1 against `#1c2026`, a card in dark mode | those of the theme |
| `contactName`, `contactEmail`, `contactPhone` | The coordinator members can reach: at most 100 characters, an email address, a phone number | none |
| `contactLinks` | The places to share or report something: a list of at most five rows in the order members see, always sent whole; see [Contact links](#contact-links). `GET /api/v1/config` gives it to a logged-in member only | an empty list |
| `mailSenderName` | The name mails come from, at most 100 characters; the address stays `MAILER_FROM` | the name of the association |
| `welcomeText`, `emergencyText` | Plain text in one or more languages, at most 2,000 characters; see [Welcome and emergency text](#welcome-and-emergency-text) | the standard text in `translations/settings.<locale>.yaml` |
| `privacyUrl`, `accessibilityUrl` | An https address of a page of the association, at most 255 characters | none |
| `minimumWalkers`, `maximumWalkers` | 2 to 20 and 2 to 50, the maximum at least the minimum; for new rounds only. Never 1, as nobody walks alone | 2 and 7 |
| `reminderDaysAhead` | Planned, not built: nothing starts the reminders. 1 to 7: the reminder covers the rounds of the local calendar day this many days ahead; a round signed up for later than that gets none | 1 |
| `openRoundsMailHour` | Planned, not built: nothing starts the mail. 7 to 20: the hour (local clock) from which the one mail of the day about rounds that seek a buddy goes out | 9 |
| `language` | `nl` or `en`: the language the association writes its texts in, and that of the mails to a member who has no language yet; the app itself follows the member, or the phone before a login | `nl` |
| `apiAccess` | `true` or `false`: whether API tokens give access. `false` refuses every token from its next request (an empty 401, logged as `tokens_disabled`) and a new token (409 `api_tokens_disabled`); members still list and revoke their tokens | `true` |
| `mcpAccess` | `true` or `false`: whether the MCP server at `/mcp` answers. With `true`, what the tools give (rounds, display names of walkers, outcomes, counts) reaches the provider of the AI client each member picks; name that in the privacy statement of the association (`privacyUrl`) before switching it on. `false` answers every request there with 404 from its next request, and `mcp:server` does not start; API tokens keep working on REST. With `apiAccess` `false` the MCP server refuses every token (401) | `false` |
| `mcpRoles` | A list of `walker`, `coordinator`, `analyst` and `admin`: the roles a member keeps on the MCP server, unless the admin picked that member (see below). A member keeps only the roles that are both their own and in this list, so with only `analyst` a walker who is also an analyst gets the statistics but cannot sign up, report or comment there, also not for a round they walk. A member with none of them gets the 403 problem `mcp_not_for_role` on every MCP request, which counts toward no limit. An empty list leaves MCP to the picked members alone. REST and the app keep every role. Stored sorted, each role once | all four |

Each colour is checked against its background and the minimum against the maximum, over the whole set, so a refused
value leaves every value of the patch unstored. The audit log names each setting that changed with its old and new
value, except contact details, the contact links and texts, which it names without a value.

### Contact links

The rows under "Contact and reporting" on the screen "SOS and contact": a group in WhatsApp or Signal, the site or app where
the municipality takes reports, or a phone number. Each row holds plain text:

| Field | Takes | Example |
| --- | --- | --- |
| `name` | Text, at most 40 characters | `WhatsApp-groep van de buurt` |
| `link` | An https address with a host and no user name, or a phone number of at least five digits; at most 255 characters | `https://example.org/melden`, `14 0123` |
| `explanation` | Text, at most 100 characters; empty, null or left out for none | `Deel hier wat je in de buurt ziet.` |

- A field outside its rule, or one a row does not have, is refused with 422 `invalid_contact_link`, and `112` as a link with 422
  `emergency_number_as_contact_link`: the app has one button for that number, which no setting changes. Both name the row,
  counted from 0, and the field in `field`, such as `contactLinks[1][link]`.
- Without rows, members read nowhere in the app how to report something to the municipality.

### Welcome and emergency text

Members read each text as the association wrote it; the app translates nothing. An empty line starts a paragraph. A text
in more languages holds them below each other, each under a line with only its code, two small letters from ISO 639-1:

```text
Bel 112 bij gevaar.

[en]
Call 112 when in danger.
```

- Text above the first code is in the language of the association (`language`), so a text in one language needs no code.
- The line with the code is not shown. A screen reader takes the language from it.
- Anything else between brackets, such as `[eng]` or `[EN]`, stays in the text, so a typing error is visible.
- Without a text of the association, and for one that holds only codes, members get the standard text in the language
  their request asks for (`Accept-Language`): Dutch or English, and Dutch for any other. `GET /api/v1/admin/settings`
  shows it in the language of the association.

### Colour theme

A theme sets the colours for light and dark mode in one choice, each with enough contrast; the device of the member
decides which mode shows. The `GET` gives the four colours that count, whatever the theme.

| Theme | `primaryColor` | `accentColor` | `primaryDarkColor` | `accentDarkColor` |
| --- | --- | --- | --- | --- |
| `blue` | `#1d4ed8` | `#1e3a8a` | `#93b4fc` | `#dbe5ff` |
| `taupe` | `#6b5248` | `#2e221d` | `#d4b3a5` | `#f5ece8` |
| `green` | `#3f6b2f` | `#1b2e1f` | `#a3cc8c` | `#eef5e6` |
| `purple` | `#6e2c82` | `#2a0e33` | `#cfa6dc` | `#f4e9f7` |
| `grey` | `#2e2e33` | `#111114` | `#d4d4d9` | `#ffffff` |

- **Own colours**: a patch with one of the four colours makes the theme `custom`. A colour left open is that of `blue`.
- **Back to a theme**: a patch with `colorTheme`, or with null for the default, removes the own colours. The audit log
  keeps their values.
- A patch with a theme other than `custom` and a colour is refused: 422 `invalid_setting`, with the stored name
  of the colour in `setting`, such as `brand.primary`.

### MCP per member and API tokens

Next to `mcpRoles`, the admin picks single members for MCP with `"mcpAllowed": true` on `PATCH
/api/v1/admin/members/{id}`, such as a few walkers who use an AI client while the other walkers do not. A picked member
keeps every role on the MCP server. `GET /api/v1/admin/members` and `/api/v1/admin/members/{id}` show the field; erasing
a member switches it off. `POST /api/v1/admin/members/mcp-allowed/reset` switches it off for every picked member at once
and answers `{"membersReset": n}`, so only `mcpRoles` counts. Each change leaves a `member.changed` entry in the audit
log, also through the reset. `mcpAccess` `false` closes MCP to everyone and keeps the picks.

`GET /api/v1/admin/api-tokens` lists every active API token of every member, without its secret, and
`POST /api/v1/admin/members/{id}/api-tokens/revoke` revokes every token of one member. Both work in the browser only: a
request with an API token gets the 403 problem `browser_only`.

### Logo and icon

The admin uploads them with `PUT /api/v1/admin/settings/images/logo` and `/icon`, the file itself as the body, and
puts the default back with `DELETE`. What a file is follows from its content alone: name, extension and
`Content-Type` count for nothing. A refused file is the 422 problem `unsupported_image` with the `condition` it breaks.

| Condition | Logo | Icon |
| --- | --- | --- |
| `format` | PNG, or JPEG with one frame, at most 32 scans and no broken marker | the same |
| `file_size` | at most 2 MB | at most 2 MB |
| `too_large`, `not_square`, `too_small` | at most 2048 × 2048 pixels, any proportion | square, from 512 × 512 to 2048 × 2048 pixels |
| Stored as | PNG within 512 × 512 (screen) and within 512 × 128 (mail) | PNG of 512, 192, 180 (Apple) and 32 (favicon) pixels |

Without an uploaded icon the app uses its own logo, a white house, on the primary colour of the association. Without a
logo the frontend shows the name of the association. `GET /api/v1/config` gives the paths of both,
the web app manifest those of the icon in 192 and 512 pixels.

Every size is drawn afresh with GD, so only the pixels stay: no metadata such as the place a photo was taken, and
nothing hidden after the image. A JPEG keeps the orientation of its pixels; GD ignores the rotation a phone notes
in its metadata. The files are named `<kind>-<size>-<version>.png`, the version from the uploaded content, and
`GET /api/v1/media/brand/<file>` serves, to anyone, only a file of the version a setting names, or the app's own icon while none is
uploaded, cached for a year.
The files of the previous image go once the change is committed.

## Fixed limits

Values in the code that no setting changes. A new limit gets a row here.

### Rounds and messages

| Limit | Value | Where |
| --- | --- | --- |
| Local clock | `Europe/Amsterdam` for dayparts, calendar days, reminders and buddy calls; stored instants are UTC | `LocalTime::ZONE` |
| Default walkers of a new round | Minimum 2, maximum 7, until an admin changes the settings `minimumWalkers` and `maximumWalkers` | `StaffingDefaults` |
| Walkers of one round | Minimum at least 2, maximum at least the minimum; fixed when the round is created | `StaffingRule` |
| Dayparts | `morning` before 12:00, `afternoon` before 18:00, `evening` from 18:00 | `Daypart` |
| Start of a round | After the moment it is created or moved; no change once started | `RoundStart`, `Round::change()` |
| Round and report lists | A period that ends after its start and lasts at most 93 days: a quarter in local time, the hour the clocks go back included | `ListingPeriod` |
| Statistics and summary of the reports | A period that ends after its start and lasts at most 366 days; whole local months compare with as many months before, any other period with one of as many days right before | `StatisticsPeriod` |
| Staffing gaps | `days` from 1 to 31; without it every upcoming round | `FindStaffingGaps` |
| Own rounds | 50 by default, at most 200 per answer (`limit`) | `ListMyRounds` |
| Buddy call | Planned, not built: nothing starts it. Once per round: in the first daily mail on 5, 3, 1 or 0 days before the start (local clock) that falls after the round was created and before it starts. A round without one gets no call; the app shows it | `BuddyCall::LEAD_DAYS` |
| Buddy mail | Planned, not built: nothing starts it. At most one per member per local calendar day, from the hour in `openRoundsMailHour`, with every round called so far that seeks a buddy and that they do not walk, and only when one of them is new. A round that comes up later that day waits for the next one | `BuddyCaller`, `BuddyMailDays` |
| Reminder | Planned, not built: nothing starts the reminders. One message per active walker per local calendar day, for all their rounds of that day | `Reminders` |

### Field lengths

The input of a use case refuses a longer value; the column holds at least as much.

| Field | Maximum (characters) |
| --- | --- |
| Email address | 180; 255 in a request for a login code |
| Full name, display name | 100 |
| Phone number | 30, with at least 6 digits; digits, spaces, brackets, hyphens and a leading `+` only |
| Address | 255 |
| Search term for members | 100 |
| Name of a meeting point or outcome | 100 |
| Start note of a round, reason for a cancellation | 500 |
| Comment | 2,000 |
| Note of a round report | 5,000 |
| Name of an API token | 100 |
| Password | at least 15 characters (NIST SP 800-63B for a password as the only factor), at most 4,096 bytes; any kind of character. Not on the list of common passwords in `src/Identity/Infrastructure/Password/common-passwords.txt`, not holding the member's name or the part of the email address before the @ (a part shorter than 4 characters does not count), and at least medium on Symfony's `PasswordStrength`; capitals and spaces do not count |

### Other values

| Limit | Value | Where |
| --- | --- | --- |
| Coordinates | Latitude −90 to 90, longitude −180 to 180, six decimals (about 10 cm) | `Coordinates`, `DECIMAL(9,6)` |
| API token secret | `bpt_` and 64 hexadecimal characters from 32 random bytes, stored as SHA-256; any other value is refused | `ApiToken`, `RandomSecretGenerator` |
| API token scopes | At least one of `read`, `write` and `admin` | `CreateApiToken`, `TokenScope` |
| API token name | One line of at most 100 characters, without `://`, `www.` or a sign that turns the reading direction | `CreateApiToken` |
| API token expiry | Always, after the moment of creation and at most 365 days later | `ApiToken::MAXIMUM_LIFETIME_IN_DAYS` |
| Session | Cookie `__Host-buurtpreventie_session`: `Secure`, `HttpOnly`, `SameSite=Lax`, path `/`, no domain; files in `sessions/<env>/` under `STATE_DIR`; a new id at a login, a confirmation and a new password, which ends the one before it. A session nobody used for 60 minutes does not open, and its file is removed as soon as any session starts, whatever the `php.ini` of the host says. A session that starts from the stay-logged-in cookie ends with that cookie, unless the member confirms it | `config/packages/framework.yaml`, `ExpiringSessionFiles`, `MemberUser::$sessionEndsAt` |
| Failed logins | 5 per address (or login challenge, or invitation) and IP address in 15 minutes, 30 per IP address in an hour, for IPv6 per /64 network, then 429; a successful login clears the first count, and a "stay logged in" cookie refused by the limit stays | `config/packages/rate_limiter.yaml` |
| Login code | Eight digits, 60 minutes, once, at most 5 attempts; a code that is used, a new password, a new email address, a deactivation and an erasure end the other open codes of the member | `LoginChallenge` |
| Login code requests | 3 per address and IP address, 6 per address from all IP addresses and 10 per IP address in an hour, for IPv6 per /64 network, then 429; a logged-in member who asks for their own address has 3 an hour instead, which a request with an API token never uses | `config/packages/rate_limiter.yaml` |
| Requests with an API token | REST and MCP together, per token: 60 reads a minute, 2000 reads a day and 20 writes an hour, of which MCP over STDIO counts the writes only, then 429 with `Retry-After` (via MCP a tool error with `retryAfter` for a write); counted in files | `config/packages/rate_limiter.yaml` (`token_reads_per_minute`, `token_reads_per_day`, `token_writes_per_hour`) |
| Mails about a withdrawal | 2 in 24 hours per walker and round, to the other walkers of a round that drops below its minimum; withdrawing itself has no limit | `config/packages/rate_limiter.yaml` (`withdrawal_mails`) |
| Locks of the limits above | One file per limit and key in `lock/<env>/` under `STATE_DIR`, so requests at the same moment each count. The PHP user writes there, on a disk that supports `flock()`; the files stay behind, empty and without an address in their name | `config/packages/lock.yaml` |
| Body of a request | At most 128 KiB, then 413; an uploaded logo or icon 2 MB | `RequestBodyLimit`, `McpBodyLimit`, `BrandImageKind` |
| MCP sessions | Only for a client of the handshake era: the negotiated revision and what the client says about itself, one hour, in `var/cache/<env>/mcp-sessions/` | `config/packages/mcp.yaml` |
| Invitation | `bpi_` and 64 hexadecimal characters, stored as SHA-256; 48 hours, once; a new invitation, a login by any method, a new password, a new email address and a deactivation end the open ones, and one whose link an admin saw works only while they are an active admin | `Invitation` |
| Stay logged in | Cookie `__Host-buurtpreventie_remember` for 90 days from the login, however often it is used: `Secure`, `HttpOnly`, `SameSite=Lax`, path `/`, no domain; ends with a new password, a deactivation or a new email address given by someone else. The device that sets the new password gets a new cookie, for 90 days from then | `config/packages/security.yaml` |
| Recent login | 15 minutes after a login or a confirmation with a code or password; needed for a new password, a new API token, adding or reactivating a member with a role, changing the email address of a member, changing roles, erasing a member and seeing the secret of an invitation. A console command run as a member counts as recent | `TokenRecentAuthentication`, `RunAs` |
| Own activity | 50 entries per page, newest first | `ListOwnActivityHandler::PAGE_SIZE` |
| Activity in the export of own data | The newest 10,000 entries | `ExportOwnDataHandler` |
| Audit log of the admin | 50 entries per page, newest first; as CSV every matching entry, at most 10,000, read 500 at a time; without the entries about tokens for a request with an API token | `ListAuditEntriesHandler` |
| Audit fields | A field name containing `password`, `secret`, `token` or `hash` is refused | `AuditEntry` |
