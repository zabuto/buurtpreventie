# ADR 0010: the frontend in Lit, without a build step

- Status: accepted
- Date: 2026-12-26

## Context

The app for walkers is a set of static files that talks only to `/api/v1`. An association installs and updates the app
on shared hosting, without Node, and one developer maintains it. Walkers use their own phones, down to an iPhone on iOS
15, so Safari 15.0 is the oldest supported browser. The app shell stays under 100 KB compressed. The content security
policy allows no inline script and no inline style.

The developer had little experience with Lit, so the choice was tested first on three real screens: logging in, the
code from the mail, and Start. The alternative was Preact with htm, which needs no build step either. It was weighed on
what those screens showed, not built.

## Decision

- **Lit 3 stays the library of the frontend**, for every screen that follows.
- **No build step.** The browser loads the files as they are in the repository. Lit is one vendored file,
  `frontend/vendor/lit-core.min.js`, imported by a relative path: an import map works from Safari 16.4 only. How it
  comes in and stays up to date is in [ADR 0004](0004-supply-chain-protection.md).
- **`lit-core`, not `lit-all`**: the extra directives have not been needed.
- **Light DOM, with one style sheet.** Without `adoptedStyleSheets`, which Safari has from 16.4, Lit puts the styles of
  a shadow root in a `<style>` element, and the content security policy refuses that. In the light DOM a `<label>` and
  `aria-describedby` also reach a field in another component.
- **ES2021 without decorators or class fields.** Decorators need a build step, and a class field hides the accessors of
  Lit. Properties stand in `static get properties()`.

The patterns that follow from this are in [frontend.md](../frontend.md).

## What the trial showed

| Point | Result |
| --- | --- |
| Accessibility and security policy | axe-core (WCAG 2.2 A and AA), the keyboard tests and the content security policy are clean in Chromium, WebKit and Firefox |
| Safari 15.0 | The source uses nothing it lacks, checked by `acorn` and `FrontendSourceTest`. No test runs in a real Safari 15 |
| Size | On 26 December 2026, with the login and Start, the app shell is about 40 KB compressed, of which Lit is 6 KB |
| Text of members | Reaches the page as text, never as HTML, by the templates of Lit |

What took the work lies outside the library: state that has to survive a change of screen, answers that arrive late,
the focus when a button disappears or a fixed bar covers it, and an outcome for each kind of failure. Preact with htm
leaves the same work to the app, so a switch would mean building the same screens again for no gain the trial shows.

## Consequences

- **An installation needs no Node.** Only the browser tests use it, on a developer machine and in CI.
- **No component hides its styles.** Every rule in `app.css` reaches the whole page, so a component gets class names of
  its own, and an `id` has to be unique on the page.
- **Lit keeps a component when only the address changes.** A screen with an id in its address loads again when that id
  changes.
- **Every screen gets a test with a slow answer and one that walks through it with Tab**, as those are the mistakes Lit
  does not prevent.
- **File names carry no hash**, so the browser asks for each file again and gets a 304 when it is unchanged
  (`Cache-Control: no-cache`).
- **The syntax stays at the oldest browser.** `FrontendSourceTest` and `syntax.test.js` refuse what Safari 15.0 lacks,
  and a fault of Safari 15 itself goes unseen until a walker reports it.
- **Leaving Lit stays possible.** The API, the MCP server and the backend know nothing of the frontend, so another
  library replaces the files in `frontend/` only.
