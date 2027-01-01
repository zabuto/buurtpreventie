# Design: server pages

Two web pages the server gives itself, outside the app. They are the same for everybody, on a phone and on a computer.
Both are built in phase 6 ([the plan](../../plans/plan.md)):

- **"Onderhoud (503)"** is what the server gives while an admin has the app offline (phase 6c).
- **"In aanbouw"** is what the server gives until the installer has finished (phase 6b). It is another page than
  [`under-construction.png`](../walker/mobile/under-construction.png), the screen in the app for one page to come.

The canvas "Buurtpreventie v4 — schermen" has them on the page "Serverpagina's". Format, dark mode and status follow the
[conventions of the walker screens](../walker/mobile/README.md#conventions).

| Image | Canvas title | Status | Size (CSS px) |
| --- | --- | --- | --- |
| `maintenance-mobile.png` | Onderhoud (503) — mobiel | approved 2026-12-28 | 390 × 844 |
| `maintenance-desktop.png` | Onderhoud (503) — desktop | approved 2026-12-28 | 1280 × 900 |
| `under-construction-mobile.png` | In aanbouw — mobiel | approved 2026-12-28 | 390 × 844 |
| `under-construction-desktop.png` | In aanbouw — desktop | approved 2026-12-28 | 1280 × 900 |

## HTML

`maintenance.html` and `under-construction.html` are the same pages as one HTML file each, exported from the canvas. One
file serves both sizes, and light and dark mode. They are the design; the pages themselves are planned, not built. What
the code is to do differently:

- The files are in Dutch. The server is to send the page in Dutch or English, after the language of the browser.
- The link "Opnieuw proberen" goes to `/` in the file. In the code it is to go to `app/` in the folder of the app, or an
  app in a folder of a website would send people to another site.
- The files have `style` attributes, which a content security policy with the hash of a `<style>` block refuses. In the
  code those styles are to stand in the block.
