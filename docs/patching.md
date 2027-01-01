# Patching

What the maintainer does when a security problem turns up, in a package or in the app itself. Reporting one is in
[SECURITY.md](../SECURITY.md); the standing setup of Dependabot and the weekly audit is in
[operations.md](operations.md#dependabot).

| Where the problem is | How it shows | Follow |
| --- | --- | --- |
| A Composer package | `composer audit` fails in CI, the weekly audit opens an issue, or Dependabot proposes a fix | [A package](#a-package) |
| PHP itself | The PHP security announcements; nothing in the repository watches them | [PHP version](operations.md#php-version) |
| The app | A private report, or a finding of the maintainer | [The app](#the-app) |

## A package

An advisory for a package in `composer.lock` fails the job `checks` of every pull request, so nothing merges until the
fix is on `develop`.

1. **Look at the advisory:** `composer audit` names the affected versions. Find the first release that fixes it.
2. **Wait until the fix is 24 hours old.** Composer refuses it before that
   ([ADR 0004](adr/0004-supply-chain-protection.md)), as a hijacked release is usually found within a day. Blocked pull
   requests are no reason to go around it.
3. **Update that package only:** `composer update <package>`.
4. **Check the range:** for a critical advisory, raise the floor in `composer.json` when it allows an affected
   version, as described under [Dependabot](operations.md#dependabot).
5. **Open a pull request** with a line under Security in `CHANGELOG.md`. Other open pull requests need an update from
   `develop` after the merge.
6. **Release** a patch version when a released version ships the package. A development package never reaches an
   installation.

## The app

Before the first release no installation runs the app, so a vulnerability takes no advisory: fix it through a normal
pull request that leaves out how to exploit it. With a release out, a public pull request shows attackers the problem
before anyone can update, so the fix stays private until its release.

1. **Open a draft advisory:** a private report is one already; for a finding of your own, Security → Advisories → New
   draft security advisory. All details stay there, never in an issue, a commit or a pull request.
2. **Assess it** with the [threat model](threat-model.md): a broken rule is a vulnerability, an entry under Not wanted
   is not. Note the affected versions and the severity in the advisory.
3. **Fix it in private:** choose "Start a temporary private fork" in the advisory, and branch `hotfix/<short-name>`
   from `main` there. Start with a test that fails on the problem. Never push the branch to the public repository.
4. **Run every check locally.** CI has no access to a private fork, and merging from the advisory skips branch
   protection, so nothing else stops a mistake: `symfony composer check`, the browser tests in all three engines and
   Hurl ([testing.md](testing.md)).
5. **Merge and release in one go.** Open one pull request to `main` in the private fork and merge it from the
   advisory. The fix is public from that moment, so tag the patch release `vX.Y.Z` right after it.
6. **Publish the advisory** with the fixed version filled in, and request a CVE where needed. Publishing deletes the
   private fork. The first line of the advisory says what an association has to do. A volunteer may take days or weeks
   to update, so choose by the risk of that delay:
   - "Update this week": the default.
   - "Take the app offline in the hosting panel until you have updated": for a high or critical problem that can be
     exploited without logging in.
7. **Bring the fix to `develop`** through a pull request. With the release out, its line under Security in
   `CHANGELOG.md` may describe the problem.

The app is not a package on Packagist, so `composer audit` and Dependabot warn no installation about its advisories.

## Exception: a fix within the cooldown

Not a step of the normal way. It takes all of these:

- the problem can be exploited in a released version of the app, and its severity is high or critical;
- nothing else takes the risk away for a day, such as switching the affected part off;
- the maintainer decides on it for this one release. An agent never does so by itself.

`config.policy.cooldown` stays as it is, and so does the audit in CI. A review and a scan stand in for the wait, and
neither finds everything:

1. **Read the source changes** between the installed and the new tag. New network, file or process calls, or code that
   hides what it does, stop the update. Compare the commit of the tag with the reference on Packagist.
2. **Fetch exactly that version** without running any script:
   `composer update <package>:<version> --no-cooldown --no-scripts`. Without the version, a newer release that nobody
   read can come in. `composer.lock` changes for that package only and holds the same commit.
3. **Run a security scan over the package** in `vendor/`, before anything uses it. The scan in CI leaves out `vendor/`,
   and `composer audit` knows only problems that someone has reported, so neither sees a fresh hijack.
4. **Run `composer install` and every check**, and name the exception, its reason, the review and the scan in the pull
   request.
5. **Look once more after 24 hours:** run `composer audit`, and check that Packagist lists the release with the same
   commit. If not, go to a safe version at once and treat every secret the code could reach as leaked.
