# Design: walker, mobile

Approved screens for the **walker** role on a **phone** (390 × 844 CSS pixels). The canvas "Buurtpreventie v4 —
schermen" (page Mobile) is the workshop; this folder is the recorded version, so the frontend can be checked without
access to the canvas. Only a screen with status "approved" is built.

## Conventions

- **Folder:** `docs/design/<role>/<device>/<screen>.png`. Role: `walker`, `coordinator`, `analyst`, `admin`. Device:
  `mobile`, `tablet`, `desktop`.
- **Names:** each screen has two names. The canvas file is English (`login.dc.html`) and gives the image its name
  here (`login.png`). The canvas title is Dutch ("Inloggen", as the walker reads it) and is what the export names
  the PNG ("✅ Inloggen · goedgekeurd 18 nov@2x.png"), so every export is renamed to the Image column below. One
  file name differs: the canvas calls its first screen `Main.dc.html`, and its image is `start.png`.
- **Format:** PNG, exported from the canvas at **2x**: a screen 390 px wide is 780 px in the image. A size taken from
  the image divided by two is the size in CSS pixels (a button 104 px high in the image is 52 px in the code).
- **Font:** Inter in the canvas and so in every image; the app uses the system font
  ([ADR 0009](../../../adr/0009-system-font.md)). In the app a line may break differently, least on Apple devices; sizes,
  colours and order may not.
- **Height:** the table gives the height in CSS pixels; the image is twice as high. A screen is as high as its content
  at 390 px wide, and at least 844 px. A scrolling screen is exported at its full height, so its image is taller than
  1688 px, and its height above 844 carries "(scrolls)" (`920 (scrolls)`). The height of a draft can change in the
  canvas until approval.
- **Examples:** each image shows one state of a screen with sample data. Images of different states may differ from each
  other, and together they are not a flow from screen to screen.
- **Approved only:** a screen lands here after approval, in its approved state. A screen whose design changes goes back
  to "· concept" in the canvas and to "draft" here until it is approved again, with a new export and a new
  date. A change of font alone keeps the status and date and only replaces the image.
- **Status in the canvas title:** a mark before the name, which stays visible when a long title is cut off, and the words
  after it. The Status column below mirrors them:

  | Mark | After the name | Status here |
  | --- | --- | --- |
  | 🔴 | "· concept" | draft: not approved, not built |
  | ✅ | "· goedgekeurd <date>" | approved <date>: built to this image |
  | 🟡 | "· later", with or without a phase | later: belongs to a later phase |

  The flow (`flow.dc.html`) has no status: it is an overview, not a screen to build. The status is about the design
  only; which screens are built stands in [the phase 5 plan](../../../plans/phase-5.md#schermen).

## Screens

This is the only list of walker screens on a phone; the phase plan points here. A screen or state added to the canvas
gets a row here with status "draft" and its height in the same change. Canvas titles are quoted from the canvas,
without the mark in front and the status after the "·".

As of 26 December 2026.

### Sign-in

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `login.png` | Inloggen | approved 2026-12-25 | 844 |
| `login-error.png` | Inloggen — fout | approved 2026-12-25 | 844 |
| `session-expired.png` | Opnieuw inloggen | approved 2026-12-25 | 848 (scrolls) |
| `login-code.png` | Code invullen | approved 2026-12-25 | 844 |
| `login-code-error.png` | Code invullen — fout | approved 2026-12-25 | 844 |
| `welcome.png` | Welkom (uitnodiging) | approved 2026-12-25 | 844 |
| `set-password.png` | Wachtwoord instellen (mag) | approved 2026-12-26 | 911 (scrolls) |
| `set-password-error.png` | Wachtwoord instellen — fout | approved 2026-12-26 | 963 (scrolls) |
| `browser-unsupported.png` | Browser te oud | approved 2026-12-25 | 844 |

### Start

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `start.png` | Start | approved 2026-12-25 | 844 |
| `start-during-round.png` | Start — tijdens een ronde | approved 2026-12-25 | 844 |
| `start-empty.png` | Start — geen loopmaatje nodig | approved 2026-12-25 | 844 |
| `start-offline.png` | Start — offline | approved 2026-12-25 | 844 |
| `no-connection.png` | Geen verbinding | approved 2026-12-25 | 844 |
| `update-available.png` | Nieuwe versie beschikbaar | approved 2026-12-25 | 844 |

What Start does and which rules it follows: [start.md](start.md).

### Calendar

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `calendar.png` | Kalender | draft | 844 |
| `calendar-list.png` | Kalender — lijst | draft | 1201 (scrolls) |
| `calendar-past.png` | Kalender — vorige week | draft | 1028 (scrolls) |

### Planning a round

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `plan-round.png` | Ronde plannen | draft | 844 |
| `form-error.png` | Ronde plannen — fout | draft | 846 (scrolls) |
| `change-round.png` | Ronde wijzigen | draft | 844 |

### Round

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `round-buddy-needed.png` | Ronde — loopmaatje nodig | draft | 844 |
| `round-open-spots.png` | Ronde — genoeg lopers, je kunt mee | draft | 844 |
| `round-just-full.png` | Ronde — net vol | draft | 844 |
| `round-with-others.png` | Ronde — jij en andere loper(s) | draft | 844 |
| `round-in-progress.png` | Ronde — nu bezig | draft | 844 |
| `round-alone.png` | Ronde — alleen jij | draft | 909 (scrolls) |
| `round-full.png` | Ronde — vol | draft | 844 |

### Comment and withdrawal

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `add-comment.png` | Opmerking toevoegen | draft | 844 |
| `confirm-withdrawal.png` | Afmelden bevestigen | draft | 844 |
| `confirm-withdrawal-last.png` | Afmelden als enige loper | draft | 844 |

### Result

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `report-result.png` | Resultaat melden | draft | 844 |
| `round-not-walked.png` | Ronde ging niet door | draft | 844 |
| `round-past.png` | Afgelopen ronde | draft | 844 |

### My rounds

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `my-rounds.png` | Mijn rondes | draft | 888 (scrolls) |
| `my-rounds-empty.png` | Mijn rondes — leeg | draft | 844 |

### Errors with a round

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `not-found.png` | Ronde niet gevonden | draft | 844 |
| `no-access.png` | Geen toegang | draft | 844 |

### Account

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `my-account.png` | Mijn account | approved 2026-12-25 | 844 |
| `my-details.png` | Mijn gegevens | approved 2026-12-25 | 1215 (scrolls) |
| `download-data.png` | Mijn gegevens downloaden | approved 2026-12-25 | 844 |
| `confirm-identity.png` | Wachtwoord instellen (via Mijn gegevens) | approved 2026-12-26 | 844 |
| `my-activity.png` | Mijn activiteit | approved 2026-12-26 | 850 (scrolls) |
| `notifications.png` | Meldingen | draft | 844 |

What setting a password from Mijn gegevens does and which rules it follows: [confirm-identity.md](confirm-identity.md).
It also holds the hint for a new password, which is the same on the three screens that set one. The lines of Mijn
activiteit, in Dutch and English: [my-activity.md](my-activity.md).

### Integrations

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `integrations.png` | Koppelingen | approved 2026-12-25 | 844 |
| `confirm-identity-integration.png` | Nieuwe koppeling — bevestigen | approved 2026-12-25 | 844 |
| `new-integration.png` | Nieuwe koppeling | approved 2026-12-25 | 844 |
| `integration-created.png` | Koppeling gemaakt | approved 2026-12-25 | 844 |

### General

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `error.png` | Hier liep iets mis | approved 2026-12-25 | 844 |
| `error-offline.png` | Er ging iets mis — geen bereik | approved 2026-12-25 | 844 |
| `page-not-found.png` | Pagina niet gevonden | approved 2026-12-25 | 844 |
| `under-construction.png` | In aanbouw | approved 2026-12-25 | 844 |
| `help.png` | Hulp en spoed | draft | 1173 (scrolls) |
| `privacy.png` | Privacyverklaring | later | 1255 (scrolls) |
| `handbook.png` | Handleiding voor lopers | later | 999 (scrolls) |

Why the groups are as they are:

- "Geen verbinding" and "Nieuwe versie beschikbaar" belong to Start: each is the start screen with a notice at the top.
- "Ronde niet gevonden" and "Geen toegang" stand with the rounds, because a link to a round leads to them.
- General holds the dead ends that can appear anywhere ("Hier liep iets mis", "Er ging iets mis", "Pagina niet
  gevonden", "In aanbouw"), "Hulp en spoed" and the texts of the association.
- The integration screens open from "Mijn account", but form a group of their own because they have their own flow:
  confirm, create, show the code once.

"Privacyverklaring" and "Handleiding voor lopers" are designs for later. In the app, "Privacyverklaring" and
"Toegankelijkheidsverklaring" open the association's own pages; without an address in the settings, the link is not
there. "Handleiding voor lopers" opens "In aanbouw", which shows the name of the page it stands in for; the name in the
image is an example. A screen without signing in shows no link to "In aanbouw", as that screen links to "Hulp en spoed",
which needs a signed-in member.

"Geen verbinding" and "Nieuwe versie beschikbaar" appear as a notice that slides down below the top bar; with reduced
motion on, it appears without sliding. A notice with a button ("Ongedaan maken", "Vernieuwen") stays until the walker
does something else or opens another screen; only a notice without a button disappears by itself.

## Illustrations

Six screens have an illustration, in `illustrations/` as an SVG with the name of its screen:

| File | Screen | Shows |
| --- | --- | --- |
| `error.svg` | Hier liep iets mis | a signpost with a question mark |
| `error-offline.svg` | Er ging iets mis — geen bereik | a Wi-Fi sign, crossed out |
| `page-not-found.svg` | Pagina niet gevonden | a circle with a question mark |
| `under-construction.svg` | In aanbouw | a barrier with a traffic cone |
| `no-access.svg` | Geen toegang | a gate with a lock |
| `not-found.svg` | Ronde niet gevonden | a calendar with a question mark |

- **Decoration only:** `aria-hidden="true"` on an inline SVG, `alt=""` on an `<img>`. The text on the screen says what
  is going on.
- **Size and place:** 172 × 120 CSS pixels, centred, below the heading.
- **No comments** in the files: an inlined drawing would ship them in the app. The table above says what each one shows.
- **Accent colour:** fixed as `#1D4ED8` in the files. In an SVG inlined in a Lit component, that colour may become the
  CSS variable of the accent colour; the other colours stay. `under-construction.svg` has no accent colour.
- **Question mark:** in `error.svg`, `page-not-found.svg` and `not-found.svg` it is text in Inter, with the system font
  as fallback. The app does not ship Inter, so there it takes the system font.

## Colours and themes

Decided on 26 December 2026: these are the only colours in the screens, shown in the canvas on the page "Overzicht"
(`kleuren.dc.html`). The approved screens use no others. They show the theme Blue in light mode; the other themes and
the colours for dark mode are in [themes.md](../../themes.md#the-five-themes).

**Accent**, which follows the theme. The canvas calls the primary colour "accent" and the accent "donker accent":

| Colour | In the canvas | In the app | Used for |
| --- | --- | --- | --- |
| `#1D4ED8` | accent | primary colour | buttons, links, the active tab, the bar at "Je volgende ronde" |
| `#1E3A8A` | donker accent | accent | the initials, the focus ring, a link under the mouse |
| `#E8EEFC` | licht accent | primary colour at 10% | the circle behind the initials |

The app works out the light accent, so a theme or an own colour needs no value for it. For Blue that gives `#E8EDFB`,
which looks the same.

**Base**, the same in every theme:

| Colour | Used for |
| --- | --- |
| `#16191D` | text, the dark notice |
| `#4F5661` | grey text |
| `#FFFFFF` | cards, text on the accent |
| `#F6F7F9` | the background of the page |
| `#EEF0F3` | grey areas, counters |
| `#DADDE3` | lines and borders of cards, as decoration only |
| `#7A818C` | borders of fields and buttons |
| `rgba(22,25,29,0.12)` | the shadow under the chosen button of Week and Lijst |
| `rgba(22,25,29,0.25)` | the shadow under the dark notice |
| `rgba(255,255,255,0.14)` | an area on the dark notice |

**Status**, the same in every theme and always with text and an icon:

| Status | Area | Border | Text | Other |
| --- | --- | --- | --- | --- |
| Orange: to do | `#FDEFD9` | `#EDB676` | `#8A4204` | `#D9731A` for the bar |
| Teal: good | `#E3F1EF` | `#8CC7BF` | `#0E5A53` | |
| Teal: round under way | | | | `#2DD4BF` for the dot, only on the dark notice |
| Red: error | `#FDECEA` | `#F3B4AD` | `#8F1D14` | `#B42318` for the border of a field with an error, the text of the error and a button with a risk ("Intrekken", "Ja, afmelden", "Bel 112") |

## Adding an approved screen

1. Set the canvas title to "✅ <name> · goedgekeurd <date>".
2. Export the screen from the canvas as PNG at 2x, at its full height.
3. Put the image in this folder under the name from the table, check it is 780 px wide and twice the screen's full
   height in the canvas, and set the status to "approved <date>" and the height in the table, with "(scrolls)" after a
   height above 844.

The prompts for the canvas and for Claude Code are B and D in [the phase 5 plan](../../../plans/phase-5.md) (T2).
