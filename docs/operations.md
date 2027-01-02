# Operations

What exists next to the code and who maintains what. Hosting, cron, releases and backups are
planned, not built. A server has its settings in `.env.local` or in the PHP version of it, `.env.local.php`
([configuration.md](configuration.md#files)).

## GitHub repository

- Repository: `zabuto/buurtpreventie`. The original developer owns it; a handover goes through a fork
  (see Overdraagbaarheid in [plans/plan.md](plans/plan.md)).
- Branches: `develop` is the default branch until the first release; work arrives there through pull requests
  from `feature/<short-name>`, or `bugfix/<short-name>` for a bug fix, each merged as one squash commit. `main` holds released versions only,
  tagged `vX.Y.Z`; a release merges `develop` into `main` with a merge commit, because a squash would
  leave `main` with commits `develop` lacks and make every next release conflict. Urgent fixes go
  through `hotfix/<short-name>` from `main`, back into `main` and `develop`.

### Settings made by hand

These are not stored in files and must be set again on a fork or a recreated repository:

| Setting | Where | Why |
| --- | --- | --- |
| Branch protection on `develop`: pull request required, checks "CI passed", "Conventional Commit title" and "Automatic merging off" required, all from GitHub Actions | Settings → Branches | Auto-merge would not wait for green CI otherwise, an update that breaks the migrations or a query on one of the databases would merge, a title outside Conventional Commits would become the commit message on `develop`, and a push to an update of Dependabot would merge unjudged when the job that turns automatic merging off fails |
| Branch protection on `main`: pull request required, without approvals; the check "CI passed" required, from GitHub Actions; no bypassing, for admins either; linear history off, as a release is a merge commit | Settings → Branches | `main` holds released versions only, and security updates of Dependabot target the default branch, which `main` becomes with the first release |
| Allow squash merging (default) and merge commits; no rebase merging | Settings → General | A pull request into `develop` lands as one commit; a release into `main` needs a merge commit |
| Squash merge message: pull request title and description | Settings → General | The squash commit on `develop` carries the pull request title, which the commit convention expects, instead of the title of its first commit, and the description as its body |
| Pull requests: collaborators only | Settings → General | The project takes no pull requests from others, as `.github/CONTRIBUTING.md` says |
| Allow auto-merge | Settings → General | Needed to merge Dependabot updates, and pull requests the maintainer approved, once the checks pass |
| Automatically delete head branches | Settings → General | A branch disappears from GitHub once its pull request is merged |
| Private vulnerability reporting | Settings → Code security | Reports as described in `SECURITY.md` |
| Dependabot alerts and security updates | Settings → Code security | Security updates for Composer and Actions |

## CI

The jobs of `ci.yml` start at the same time. Their names say how long they take: "Quick" is a few minutes at most, and
"Long" is up to ten. GitHub lists them in the order of the table.

| Workflow | When | What |
| --- | --- | --- |
| `ci.yml`, job `security-scan`: "Quick: security scan" | Every pull request, every push to `develop` and `main` | Opengrep with the rules in `.opengrep/rules/`; see [testing.md](testing.md#security-scan) |
| `ci.yml`, job `checks`: "Quick: code and API (PHP 8.4)" | Same | `composer check` on PHP 8.4, with a Mago binary whose build attestation holds; see [testing.md](testing.md) |
| `ci.yml`, job `database`: "Quick: database (…)", for MariaDB 10.11, MariaDB 11.8 and MySQL 8.4 | Same | A fresh `APP_SECRET` and `AUDIT_SECRET` per run, migrations from an empty database, `doctrine:schema:validate`, every `down()` and up again, the database tests with `REQUIRE_DATABASE=1`, and every sample data set; see [testing.md](testing.md#database-tests) |
| `ci.yml`, job `browser`: "Long: app in … (part 1 of 3)" | Same | The frontend in Chromium, WebKit and Firefox, with axe-core; see [testing.md](testing.md#browser-tests) |
| `ci.yml`, job "CI passed" | Same, after the jobs above | Fails unless every other job of `ci.yml` succeeded; a failed, cancelled or skipped job counts as not succeeded. Branch protection requires this job and none of the others by name, so a job added to its `needs` is required without a change to the settings; `CiPassedJobTest` fails when one is missing there |
| `pull-request-title.yml` | A pull request opened, edited, reopened or pushed to | The title is a Conventional Commit (`type(scope): summary`), because the squash merge makes it the commit message on `develop` |
| `weekly.yml`, audit job | Monday 05:00 UTC and by hand | `composer audit` on `develop`; opens an issue on an advisory |
| `weekly.yml`, look-ahead job | Same | Newest Symfony 8 on PHP 8.5, all checks; opens an issue on failure. Blocks nothing. Its checkout moves the release-line conflicts to `<8.0 \|\| >=9.0` and imports the logout routes through `security.route_loader`, which 7.4 lacks. It runs packages nobody has reviewed yet with a token that only reads and without the cache of GitHub Actions; the job `lookahead-report` gets the end of the report as text and opens the issue |
| `weekly.yml`, Opengrep major job | Same | Opens an issue once a new Opengrep major is 14 days old, or when the check fails |
| `weekly.yml`, vendored libraries job | Same | Opens an issue for each newer Lit it sees, which starts the cooldown; another one once a newer Lit has waited 7 days or a new major 14, or when a check fails |
| `dependabot-automerge.yml` | Dependabot pull requests into `develop` | Merges patch and minor updates once CI is green, except minor updates of packages below 1.0, updates that change a package in `composer.lock` they do not name, and updates of an action in this workflow. That action runs in a job that only reads. A push by a person turns automatic merging off until a maintainer turns it on. Branch protection requires the job "Automatic merging off": when it fails, nothing merges until it ran again and passed. GitHub skips it for other pull requests, which counts as passed |

The weekly jobs open one issue per kind and add a comment to that issue on a later failure; only a newer Lit gets an
issue per release, which starts its cooldown. Actions are pinned to a commit SHA; Dependabot keeps them up to date.

## Dependabot

What to do about a security advisory, for a package or for the app itself, is in [patching.md](patching.md).

`.github/dependabot.yml`: weekly for Composer, the npm packages of the browser tests (`tests/browser`), GitHub Actions
and the images in `compose.yaml` (Mailpit; the database image is set through a variable, which Dependabot skips),
targeting `develop`. Security updates target the default branch; one into `main` never merges by itself.

**Images in CI.** Dependabot does not read the commands in `ci.yml`, and it skips every database image. So each image has
one place that decides:

| Image | Decided in | Kept equal by |
| --- | --- | --- |
| Mailpit in the job `browser` | `compose.yaml`, updated by Dependabot | The job reads it (`docker compose config --images mailer`), so CI tests an update before it merges |
| MariaDB in the job `browser` | `compose.yaml`, by hand: the oldest supported line | `BrowserJobImagesTest`, which fails until `ci.yml` names the same line |
| Playwright in the job `browser`, for WebKit | `tests/browser/package-lock.json`, updated by Dependabot with the npm package | The job reads the version there, so CI tests an update before it merges |
| MariaDB and MySQL in the database jobs | `ci.yml`, by hand: the lines hosting packages offer | Nothing: these versions differ from development on purpose |

A database image names the release line only, so every run gets its newest patch.

**Cooldown.** Dependabot proposes a Composer or npm patch or minor only after 7 days and a major after 14;
actions and images wait 7 days. No dependency is exempt; `DependabotCooldownTest` keeps it that way. Security
updates are not subject to it. Composer itself withholds every release younger than 24 hours
(`config.policy.cooldown`), also for a security update and on a developer machine;
`ComposerCooldownTest` guards that. The reasons are in
[ADR 0004](adr/0004-supply-chain-protection.md).

| Update | Pull request | Merge |
| --- | --- | --- |
| Patch | All patch updates together, one pull request for Composer and one for npm | Automatic once CI is green |
| Minor | One per package, so a red CI run names the package | Automatic once CI is green; for a package below 1.0 (such as `phpat/phpat`) by the developer, because there a minor release may break the API |
| Major | One per package | By the developer |

GitHub Actions minor and patch updates arrive together in one pull request and merge the same way.

**Other packages in `composer.lock`.** An update can add, change or remove a package that the pull request does not
name, as a dependency of one it does. The workflow compares `composer.lock` with the commit the pull request started from,
leaves such an update to the developer, and lists those packages in its log. Most Composer updates bring one along. The
lock file of the browser tests is not compared: nothing of it reaches an installation.

Automatic merging relies on CI: a minor update that breaks a test, a PHPStan rule or the code style
stays open. The `SymfonyReleaseLineTest` fails when an update would put a Symfony component outside
7.4, so such an update never merges automatically.

Dependabot runs Composer without Symfony Flex, so `extra.symfony.require` holds nothing there. Every Symfony
component the app does not require itself, such as `symfony/http-kernel`, is in `conflict` in `composer.json` for
every version outside 7.4; otherwise an update of a bundle that allows Symfony 8 pulls those components to 8.
`SymfonyReleaseLineTest` fails when a component in `composer.lock` is neither required on 7.4 nor in that list.

No version that `composer.json` allows carries a known critical vulnerability, as with the PHP minimum. A direct
dependency gets its floor in `require`, an indirect one in `conflict`: `symfony/psr-http-message-bridge` conflicts with
`<7.4.27 || >=7.5`, `twig/twig` with `<3.26`. `composer audit` checks only the locked versions, so after a new critical
advisory, check whether `composer.json` still allows an affected version.

Dependabot skips major updates of Symfony packages (`symfony/*`). The app stays on 7.4 LTS until the
planned move to 8.4 LTS; a single Symfony 8 release such as 8.1 is maintained for only a few months,
and one package on 8 next to the rest on 7.4 is a mix Symfony does not support. The look-ahead job
shows what breaks on Symfony 8.

## Secrets

Secrets never go into Git. Overview:

| Secret | Where |
| --- | --- |
| `APP_SECRET` | `.env.local` locally, `.env.local` or `.env.local.php` on the server |
| `AUDIT_SECRET` | `.env.local` locally, `.env.local` or `.env.local.php` on the server; in the backup, apart from the database backup, as without it the audit chain cannot be checked |
| `DATABASE_URL`, with the password of the database user | From the container through the Symfony CLI locally, `.env.local` or `.env.local.php` on the server |
| `MAILER_DSN`, with the password of the mail server | From the container through the Symfony CLI locally, `.env.local` or `.env.local.php` on the server |

Every new key (tick, release signing) gets a row here.

## Audit chain

`symfony console app:audit:verify` checks that no entry in the audit log was changed, removed or inserted ([ADR
0007](adr/0007-audit-hash-chain.md)). The log holds two chains: `logins` for entries about logging in and `actions` for
all others. The command reports each chain intact through an entry, or the first entry that does not hold with the
reason. It exits with 1 when either breaks or an entry stands in neither, so a cron job can mail a failure. A
Maintenance screen that shows the same on hosting without SSH is planned, not built.

- **Note both last positions** the command prints, outside the server: someone who can change the database can remove
  the newest entries of a chain and set its head back, which the chain itself cannot show.
- **Keep `AUDIT_SECRET` in the backup**, apart from the database backup: without it the chain cannot be checked, and
  with both in one place, whoever takes the backup can rebuild a chain that fits.
- **Replacing the key is not built.** After a leak of `.env.local` or `.env.local.php`, the chain detects changes by anyone who
  does not have the leaked key; replacing it needs a key id per entry.
- Loading sample data empties the log and starts both chains afresh; that happens only in `dev` and `test`.

## Mail

Every mail leaves one line in the error log of PHP, with the type of the mail and the id of the member, never the
address or the text:

| Line | Level | Meaning |
| --- | --- | --- |
| `Mail … accepted by the mail server` | notice | The server of `MAILER_DSN` took the mail |
| `Notification … not delivered` | error | The server refused the mail or did not answer, or the mail could not be written; the kind of failure and its code are on the same line, without the answer of the server, which can hold the address |
| `No address for notification …` | notice | The member is deactivated or erased, so nothing was sent |

What this does not tell, by design:

- **Accepted is not delivered.** The mail server can bounce, delay or filter a mail after it took it. The app reads no
  bounces; they go to the mailbox of `MAILER_FROM`, so that has to be one someone reads.
- **A mail that fails is not sent a second time.** There is no queue, as a worker for Symfony Messenger does not run on
  every shared host. A member asks for a new login code, and an admin or coordinator sends a new invitation.
- **No line means the mail never left**, such as when the host stopped the PHP process after the response. The audit
  log shows that an invitation or a login code was due.
- `null://null`, the default of `MAILER_DSN`, accepts every mail and sends none.
- The lines live as long as the host keeps the error log; the app shows them nowhere.

## PHP version

The minimum PHP version is the oldest release without a known critical vulnerability, set per release line in
`require.php` of `composer.json`: 8.4.29, 8.5.14 and 8.6.1. The app does not start on an earlier release of a line: the
API answers every request with a 500, while the web server gives the files of the screens, and the error log names the
version to install. A new critical PHP vulnerability raises the
minimum of every line it affects, in `require.php` and in `PhpRequirement`, with the lowest in `config.platform.php` too,
followed by a patch release. Dependabot does not watch PHP itself, so this
takes following the PHP security announcements.

The extensions `ctype`, `iconv`, `intl`, `mbstring`, `gd` and `fileinfo` are required as well: search keys strip accents
with `Normalizer` and lower-case with `mb_strtolower`, and an uploaded logo or icon is checked with
`fileinfo` and redrawn with `gd`. Shared hosting enables them by default, but a hosting panel can
switch them off. Only `composer install` checks them, not the app: a request that needs a missing one fails.

With `expose_php` on, PHP names itself and its exact version in an `X-Powered-By` header, which
tells an attacker which known vulnerabilities to try. Set `expose_php = Off` in `php.ini` where the
host allows it. The app removes the header from every response it handles (`RemovePoweredByHeader`),
and `public/.htaccess` does the same on Apache with `mod_headers`, also for a response that never
reaches the app's response handling.

Apache names itself, its version and its modules (`PHP/8.x` with `mod_php`) in the `Server` header
and on its own error pages. `.htaccess` cannot change either: set `ServerTokens Prod` and
`ServerSignature Off` in the server configuration where the host allows it, or ask the host to.

## HTTPS

A production installation answers every request over plain HTTP with the 403 problem `https_required`
(`HttpsGuard`), so the app needs a certificate before it is installed. On Apache and LiteSpeed,
`public/.htaccess` first redirects `GET` and `HEAD` to HTTPS, so a typed `http://` address still opens the app.
Behind a proxy that ends TLS, Apache sees no HTTPS: the redirect then stands down when the proxy sends
`X-Forwarded-Proto: https`, and `SYMFONY_TRUSTED_PROXIES` must name that proxy, or the app refuses every request.
Such a refusal is logged at `info`, below what the error log of a production installation takes.

## Security headers

Every response under `/api/` and `/mcp` carries (`ApiSecurityHeaders`):

| Header | Value | Why |
| --- | --- | --- |
| `Content-Security-Policy` | `default-src 'none'; frame-ancestors 'none'` | The API answers with JSON: a browser that renders a response loads, runs and frames nothing |
| `X-Content-Type-Options` | `nosniff` | A browser never reads JSON as HTML or script |
| `Referrer-Policy` | `no-referrer` | No API URL leaks to another site |
| `Cross-Origin-Opener-Policy` | `same-origin` | Another site that opens the API in a window cannot reach it |
| `X-Robots-Tag` | `noindex, nofollow` | The app is for members only, so no answer belongs in a search engine |
| `Strict-Transport-Security` | `max-age=<HSTS_MAX_AGE>`, over HTTPS only, and only when an installation opts in | The browser keeps to HTTPS for this host, so an `http://` address typed on a hostile network cannot be intercepted before the redirect |

In debug mode Symfony drops the policy from an error page, so its exception page can show; in `prod`
the error response keeps it.

The files of the app under `/app/` never pass PHP, so `frontend/.htaccess` gives them their headers and compresses them.
That needs Apache or LiteSpeed with `mod_headers` and `mod_deflate`.

### nginx

nginx ignores `.htaccess`, so there the host adds this to the `server` block of the app, whose `root` is the folder
`public/`:

```nginx
location ^~ /app/ {
    index index.html;

    add_header Content-Security-Policy "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'; manifest-src 'self'; worker-src 'self'" always;
    add_header Permissions-Policy "camera=(), microphone=(), geolocation=()" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "no-referrer" always;
    add_header Cross-Origin-Opener-Policy "same-origin" always;
    add_header Cache-Control "no-cache" always;
    add_header X-Robots-Tag "noindex, nofollow" always;

    gzip on;
    gzip_vary on;
    gzip_types text/css text/javascript application/javascript application/json application/manifest+json;
}
```

- `^~` keeps a rule of the host for every `.js` or `.css` file from taking these files, which would leave out the headers.
- An app in a folder of the domain has that folder in the address: `/buurtpreventie/app/`.
- `NginxConfigurationTest` compares the example with `frontend/.htaccess`.

## Symfony 8.4 LTS

The app runs on Symfony 7.4 LTS (bug fixes until November 2028, security fixes until November 2029), for
the reasons in [ADR 0002](adr/0002-symfony-lts-and-php-minimum.md). The move to 8.4 LTS is planned
for early 2028, together with PHP 8.5; the steps are in
[plans/plan.md](plans/plan.md#overstap-naar-symfony-84-lts). The look-ahead job shows every week what
breaks on Symfony 8.

## Opengrep

The security scan downloads `opengrep_linux_x86` from the releases of `opengrep/opengrep` and runs it only after
`cosign verify-blob` accepts its signature. The signature must come from `rolling-release.yml` on `main` of
`opengrep/opengrep`, and the certificate must name the commit that the tag `v<version>` points to. The workflow signs
every release from `main`, so without the commit any build from `main` would pass.
`tools/opengrep-release.php select` picks the newest release within the major in
`tools/opengrep-major` that is at least 7 days old and immutable. GitHub locks the files and the tag of an immutable
release; the files of any other release can be replaced without changing its publication date, so the binary would
skip the 7 days.

A new major (for example 3.x) never arrives by itself. Once it is 14 days old, the weekly job opens
an issue and `composer update` prints a warning. To move to it:

1. Read its release notes for changes in rule syntax, file selection and results.
2. Compare the assets and the signing certificate of a release with those in the security scan job of `ci.yml`: the
   asset name, the workflow and branch in the identity, and the commit. Its releases must be immutable, or `select`
   finds none.
3. On a branch, change `tools/opengrep-major` and let the security scan run.
4. Fix rules or findings, and merge through a pull request once the scan has run with the version that `select`
   picks on the day of the merge.

## Lit

The frontend has no build step, so its one library sits in the repository: `frontend/vendor/lit-core.min.js`, the
bundle from `lit/dist`, which no package registry has. `frontend/vendor/vendor.json` records its version, commit,
source, SHA-256 and release date; `VendoredLibraryTest` fails when the file differs from that hash.

`php tools/vendor-lit.php <version>` is the only way in. It refuses:

- a version outside major 3, or one that npm published less than 7 days ago;
- a release without a tag in `lit/dist`;
- a commit that the weekly job saw less than 7 days ago or never, or a tag that it saw at another commit before;
- a bundle whose bytes differ between GitHub, at the commit of the tag, and jsDelivr;
- a bundle that holds another version of `lit-html`.

The commits of `lit/dist` are unsigned. Two sources catch tampering on the way or at the CDN; against a hijacked
repository only the cooldown helps, as for Composer packages. It counts from the issue "Lit <version> at <commit>" that
the weekly job opens when it first sees that commit: npm tells the age of the version only, and whoever pushes a tag sets
the date of its commit. Only issues of `github-actions[bot]` count, open or closed. When such an issue is gone, the job
opens a new one and the cooldown starts there. A tag that moved stays refused; take a later version.

The weekly job opens an issue for a newer release; when it cannot read a source, the issue holds the status of the
answer. It sends the token of the workflow to the GitHub API only: that API limits requests without a token per IP
address, and runners share one. To update, run the tool on a branch and merge through a pull request. For a new major,
first read its upgrade guide and the list of supported browsers, then change the major in
`tools/Lit/VendorLitCommand.php`.

## Common passwords

`src/Identity/Infrastructure/Password/common-passwords.txt` is built, never edited: the Dutch passwords of
`tools/common-passwords-nl.txt`, then `10k-most-common.txt` of SecLists at the commit the file names.
`php tools/common-passwords.php` rebuilds it from that commit, after a change to the Dutch passwords;
`php tools/common-passwords.php <commit>` moves it to another SecLists commit. Either way the change is a diff to
review in a pull request. `CommittedListTest` fails when a Dutch password is missing from the built file.

SecLists rarely changes this list, and at 15 characters it holds one password long enough to matter, so a move to a
newer commit needs no schedule. The Dutch passwords do the work; add a phrase members are likely to pick, never one
from a leaked list, which holds names of real people.
