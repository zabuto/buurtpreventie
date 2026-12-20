# Security

## Reporting a vulnerability

Always report a vulnerability privately, never in a public issue: open the **Security** tab of the
repository and choose **Report a vulnerability**
(<https://github.com/zabuto/buurtpreventie/security/advisories/new>).

If you can, include:

- the version or commit where you found it;
- the steps to reproduce it;
- what an attacker can do with it.

## Scope

The [threat model](https://github.com/zabuto/buurtpreventie/blob/develop/docs/threat-model.md) lists who the app trusts
for what, the rules it must keep and the defects that are out of scope. A report that shows one of those rules broken
is a vulnerability. A statement marked `(assumed)` is up to the operator of an installation, and an entry under
**Not wanted** is a known, accepted risk: neither is a vulnerability of the app.

## What to expect

Buurtpreventie is a volunteer project, provided as is, without warranty (see `LICENSE`). Reports are
handled on a best-effort basis; there is no guaranteed response time. A confirmed vulnerability is
fixed in a patch release and described in a GitHub Security Advisory, with a CVE where needed.

## Supported versions

Only the latest release receives security fixes.
