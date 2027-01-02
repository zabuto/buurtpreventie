# Design: walker, mobile

Approved screens for the **walker** role on a **phone** (390 × 844 CSS pixels). The canvas "Buurtpreventie v4 —
schermen" (page Mobile) is the workshop; this folder is the recorded version, so the frontend can be checked without
access to the canvas. Only a screen with status "approved" is built. The two pages that the server gives itself are in
[server-pages](../../server-pages/README.md).

## Conventions

- **Folder:** `docs/design/<role>/<device>/<screen>.png`. Role: `walker`, `coordinator`, `analyst`, `admin`. Device:
  `mobile`, `tablet`, `desktop`.
- **Light and dark:** the image in this folder shows light mode; `dark/<screen>.png` shows the same screen in dark mode,
  with the same name, size and approval date. The tables below name the light one.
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
  | ✅ | "· goedgekeurd <date>" | approved <date>: to be built to this image |
  | 🟡 | "· later", with or without a phase | later: belongs to a later phase |

  The flow (`flow.dc.html`) has no status: it is an overview, not a screen to build. The status is about the design
  only; which screens are built stands in [the phase 5 plan](../../../plans/phase-5.md#schermen).

## Screens

This is the only list of walker screens on a phone; the phase plan points here. A screen or state added to the canvas
gets a row here with status "draft" and its height in the same change. Canvas titles are quoted from the canvas,
without the mark in front and the status after the "·".

As of 29 December 2026, version `1798502230-b8ce` of the canvas. The group Round follows the exports approved later that
day, and a screen approved on 1 January 2027 follows its export of that day.

### Sign-in

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `login.png` | Inloggen | approved 2026-12-25 | 844 |
| `login-error.png` | Inloggen — fout | approved 2027-01-01 | 844 |
| `login-code.png` | Code invullen | approved 2027-01-01 | 844 |
| `login-code-member.png` | Code invullen — ingelogd, nog geen code | approved 2027-01-01 | 844 |
| `login-code-error.png` | Code invullen — fout | approved 2027-01-01 | 844 |
| `session-expired.png` | Opnieuw inloggen | approved 2026-12-27 | 851 (scrolls) |
| `welcome.png` | Welkom (uitnodiging) | approved 2026-12-26 | 844 |
| `welcome-logged-in.png` | Welkom (uitnodiging) — al ingelogd | approved 2027-01-01 | 844 |
| `set-password.png` | Wachtwoord instellen (mag) | approved 2026-12-26 | 911 (scrolls) |
| `set-password-error.png` | Wachtwoord instellen — fout | approved 2026-12-26 | 963 (scrolls) |

**Welkom** has a tip below the box about the invitation, with a phone icon and without a button: "Tip: je kunt
deze app op het beginscherm van je telefoon zetten. Hoe dat werkt, lees je na het inloggen bij Mijn account." The screen
does not explain how to install: on an iPhone the app on the home screen does not share the login of Safari, and the
invitation works once, so the walker logs in first.

**A member who is logged in** has two states of their own, both with "Nu niet, ga naar de app". On `welcome-logged-in`
it is the main button, above "Uitloggen en uitnodiging gebruiken", and the screen has no tip. On `login-code-member` it
is a link, in the place of "Ander e-mailadres". A screen that waits for a tap on "Stuur een nieuwe code" has no "Geen
code gekregen? Kijk ook in je spam.", as no mail is on its way. Where the app differs from these images, [the phase 5
plan](../../../plans/phase-5.md#schermen) says how.

### Start

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `start.png` | Start | approved 2026-12-28 | 922 (scrolls) |
| `start-during-round.png` | Start — tijdens een ronde | approved 2026-12-28 | 851 (scrolls) |
| `start-empty.png` | Start — geen loopmaatje nodig | approved 2026-12-28 | 844 |
| `start-offline.png` | Start — offline | approved 2026-12-28 | 907 (scrolls) |
| `no-connection.png` | Geen verbinding | approved 2026-12-28 | 853 (scrolls) |
| `update-available.png` | Nieuwe versie beschikbaar | approved 2026-12-28 | 844 |
| `buddy-needed-list.png` | Loopmaatje nodig — alle rondes | approved 2026-12-28 | 877 (scrolls) |

What Start does and which rules it follows: [start.md](start.md).

### Calendar

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `calendar.png` | Kalender — volgende week | draft | 986 (scrolls) |
| `calendar-offline.png` | Kalender — offline, volgende week | draft | 1103 (scrolls) |
| `calendar-list.png` | Kalender — lijst | draft | 1213 (scrolls) |
| `calendar-past.png` | Kalender — vorige week | draft | 1077 (scrolls) |
| `calendar-thursday.png` | Kalender — deze week, op donderdag | draft | 1143 (scrolls) |

### Planning a round

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `plan-round.png` | Ronde plannen | draft | 860 (scrolls) |
| `form-error.png` | Ronde plannen — fout | draft | 900 (scrolls) |
| `change-round.png` | Ronde wijzigen | draft | 899 (scrolls) |
| `delete-round.png` | Ronde verwijderen | draft | 844 |

### Round

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `round-buddy-needed.png` | Ronde — loopmaatje nodig | approved 2026-12-29 | 844 |
| `round-open-spots.png` | Ronde — genoeg lopers, je kunt mee | approved 2026-12-29 | 844 |
| `round-just-full.png` | Ronde — net vol | approved 2026-12-29 | 878 (scrolls) |
| `round-full.png` | Ronde — vol | approved 2026-12-29 | 844 |
| `round-with-others.png` | Ronde — jij en andere loper(s) | approved 2026-12-29 | 1029 (scrolls) |
| `round-with-daan.png` | Ronde — jij en Daan | approved 2026-12-29 | 903 (scrolls) |
| `round-alone.png` | Ronde — alleen jij | approved 2026-12-29 | 996 (scrolls) |
| `round-in-progress.png` | Ronde — nu bezig | approved 2026-12-29 | 850 (scrolls) |
| `round-started-alone.png` | Ronde — te weinig lopers | approved 2026-12-29 | 844 |

### Comment and withdrawal

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `add-comment.png` | Opmerking toevoegen | draft | 844 |
| `delete-comment.png` | Opmerking verwijderen | draft | 844 |
| `confirm-withdrawal.png` | Afmelden bevestigen | draft | 844 |
| `confirm-withdrawal-enough.png` | Afmelden — genoeg lopers over | draft | 844 |
| `confirm-withdrawal-last.png` | Afmelden als enige loper | draft | 844 |

### Result

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `report-result.png` | Resultaat melden | draft | 844 |
| `round-not-walked.png` | Ronde ging niet door | draft | 844 |
| `round-past.png` | Afgelopen ronde | draft | 844 |
| `round-past-unreported.png` | Afgelopen ronde — nog niet gemeld | draft | 844 |

### My rounds

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `my-rounds.png` | Mijn rondes | approved 2027-01-01 | 844 |
| `my-rounds-past.png` | Mijn rondes — eerder | approved 2026-12-29 | 1217 (scrolls) |
| `my-rounds-offline.png` | Mijn rondes — offline | approved 2027-01-01 | 844 |
| `my-rounds-offline-past.png` | Mijn rondes — offline, eerder | approved 2026-12-29 | 1387 (scrolls) |
| `my-rounds-empty.png` | Mijn rondes — leeg | approved 2026-12-28 | 844 |

Mijn rondes has two sides, Komend and Eerder, and opens on Komend. `my-rounds-past` and `my-rounds-offline-past` are
`my-rounds` and `my-rounds-offline` with Eerder chosen.

The button "Rondes met Maatje nodig" on `my-rounds-empty` opens `buddy-needed-list`.

### Errors with a round

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `not-found.png` | Ronde niet gevonden | approved 2026-12-26 | 844 |
| `no-access.png` | Geen toegang | approved 2026-12-26 | 844 |

### Account

The order is that of the menu on Mijn account: first the settings, then the information.

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `my-account.png` | Mijn account | approved 2026-12-26 | 1079 (scrolls) |
| `my-details.png` | Mijn gegevens | approved 2026-12-25 | 1215 (scrolls) |
| `download-data.png` | Mijn gegevens downloaden | approved 2027-01-01 | 844 |
| `confirm-identity.png` | Wachtwoord instellen (via Mijn gegevens) | approved 2027-01-01 | 844 |
| `confirm-identity-no-code.png` | Wachtwoord instellen (via Mijn gegevens) — nog geen code | approved 2027-01-01 | 844 |
| `notifications.png` | Meldingen | approved 2026-12-27 | 866 (scrolls) |
| `display.png` | Weergave | approved 2026-12-27 | 915 (scrolls) |
| `language.png` | Taal | approved 2026-12-27 | 844 |
| `help.png` | Spoed en contact | approved 2026-12-27 | 1112 (scrolls) |
| `help-error.png` | Spoed en contact — fout | approved 2026-12-27 | 844 |
| `handbook.png` | Handleiding voor lopers | later | 999 (scrolls) |
| `install-app.png` | App op de telefoon | approved 2026-12-27 | 844 |
| `my-activity.png` | Mijn activiteit | approved 2026-12-26 | 850 (scrolls) |

What setting a password from Mijn gegevens does and which rules it follows: [confirm-identity.md](confirm-identity.md).
It also holds the hint for a new password, which is the same on the three screens that set one. The lines of Mijn
activiteit, in Dutch and English: [my-activity.md](my-activity.md).

**Mijn account** has two groups with a heading, and "Uitloggen" on its own below them, above the version:

- INSTELLINGEN: Mijn gegevens, Meldingen, Weergave, Taal, Koppelingen.
- INFORMATIE: Spoed en contact, Handleiding voor lopers, App op de telefoon, Mijn activiteit, Privacyverklaring,
  Toegankelijkheidsverklaring.

A setting that is added later goes in the first group.

**Weergave** opens from Mijn account and has two groups of radio buttons. A choice works at once, so there is no button
to save it:

| Group | Choices, the first one is the default |
| --- | --- |
| Licht of donker | Zoals mijn telefoon, Licht, Donker |
| Tekstgrootte | Zoals mijn telefoon, Groot, Extra groot |

- "Zoals mijn telefoon" follows `prefers-color-scheme` and says which one that is: "Nu: licht" or "Nu: donker".
- An example text shows the chosen size: 18, 21 or 24 pixels, so "Groot" is about 115% and "Extra groot" about 135%.
- The app always follows the text size and the zoom of the phone. "Groot" and "Extra groot" come on top of that.
- The app keeps the choice on the device only, also after logging out. Another phone starts with its own settings.
- In the app the choice holds for every screen. In the canvas only the screen itself and its example text change.

**Taal** opens from Mijn account and has two radio buttons, "Nederlands" and "English". A choice works at once, so there
is no button to save it. The screen itself follows the choice, the link to Mijn account and the bottom navigation
included:

| Text | Nederlands | English |
| --- | --- | --- |
| Heading | Taal | Language |
| Below the heading | De taal van de app en van de mails die je krijgt. | The language of the app and of the emails you get. |
| Below the choices | De eerste keer kiest de app de taal van je telefoon. Is dat geen Nederlands of Engels? Dan kiest de app Engels. De app vertaalt geen teksten die de vereniging zelf schrijft. | The first time, the app picks the language of your phone. Is that not Dutch or English? Then it picks English. The app does not translate texts written by your association. |

**App op de telefoon** opens from Mijn account and explains how to put the app on the home screen. It starts with: "Zet
deze app op het beginscherm van je telefoon. Dan open je hem met één tik, net als een gewone app. Je hoeft niets te
downloaden." Below it is a choice between iPhone and Android, with the phone the app recognises chosen, and the steps for
that phone:

| Step | iPhone, met Safari | Android, met Chrome |
| --- | --- | --- |
| 1 | Open deze website in Safari. | Open deze website in Chrome. |
| 2 | Tik onderin op Delen. | Tik rechtsboven op het menu. |
| 3 | Kies Zet op beginscherm. Zie je dat niet? Scroll dan omlaag. | Kies Toevoegen aan startscherm of App installeren. |
| 4 | Tik rechtsboven op Voeg toe. | Tik op Installeren. |
| Below the steps | Op een iPhone log je in de app één keer opnieuw in. Daarna blijf je ingelogd. | Zie je de keuze niet? Werk Chrome dan bij via de Play Store. |

In the installed app (`display-mode: standalone`) "Je gebruikt de app al." takes the place of the choice and the steps,
in the look of the status "good". The image shows the steps for the iPhone.

### Integrations

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `integrations.png` | Koppelingen | approved 2026-12-26 | 844 |
| `integrations-off.png` | Koppelingen — uitgezet | approved 2026-12-27 | 844 |
| `integrations-expired.png` | Koppelingen — verlopen | approved 2026-12-27 | 850 (scrolls) |
| `revoke-integration.png` | Koppeling intrekken | approved 2026-12-27 | 844 |
| `confirm-identity-integration.png` | Nieuwe koppeling — bevestigen | approved 2027-01-01 | 844 |
| `new-integration.png` | Nieuwe koppeling | approved 2026-12-27 | 844 |
| `integration-created.png` | Koppeling gemaakt | approved 2027-01-01 | 844 |

### General

| Image | Canvas title | Status | Height (CSS px) |
| --- | --- | --- | --- |
| `error.png` | Hier liep iets mis | approved 2026-12-27 | 844 |
| `error-no-member.png` | Hier liep iets mis — onbekend wie | approved 2026-12-27 | 844 |
| `error-offline.png` | Er ging iets mis — geen bereik | approved 2026-12-26 | 844 |
| `page-not-found.png` | Pagina niet gevonden | approved 2026-12-26 | 844 |
| `under-construction.png` | In aanbouw | approved 2026-12-26 | 844 |
| `browser-unsupported.png` | Browser te oud | approved 2026-12-25 | 844 |

### Desktop

| Image | Canvas title | Status | Size (CSS px) |
| --- | --- | --- | --- |
| `calendar-desktop.png` | Kalender — desktop, deze week (donderdag) | later (phase 5c) | 1280 × 900 |
| `calendar-desktop-past.png` | Kalender — desktop, vorige week | later (phase 5c) | 1280 × 900 |
| `calendar-desktop-next.png` | Kalender — desktop, volgende week | later (phase 5c) | 1280 × 900 |
| `start-desktop.png` | Start — desktop | later (phase 5c) | 1280 × 900 |
| `buddy-needed-list-desktop.png` | Loopmaatje nodig — desktop | later (phase 5c) | 1280 × 900 |
| `page-not-found-desktop.png` | Pagina niet gevonden — desktop | later (phase 5c) | 1280 × 900 |

These stand on the page Desktop of the canvas. Once approved, their images go in `docs/design/walker/desktop/`.

Why the groups are as they are:

- "Geen verbinding" and "Nieuwe versie beschikbaar" belong to Start: each is the start screen with a notice at the top.
- "Ronde niet gevonden" and "Geen toegang" stand with the rounds, because a link to a round leads to them.
- "Spoed en contact" and "Handleiding voor lopers" stand under Account, because the menu on "Mijn account" leads to them.
- General holds the dead ends that can appear anywhere ("Hier liep iets mis", "Er ging iets mis", "Pagina niet
  gevonden", "In aanbouw") and "Browser te oud".
- The integration screens open from "Mijn account", but form a group of their own because they have their own flow:
  confirm, create, show the code once.

"Handleiding voor lopers" is a design for later. Its link on "Mijn account" opens "In aanbouw", which shows the name of
the page it stands in for; the name in the image is an example. A screen without signing in shows no link to "In
aanbouw", as that screen links to "Spoed en contact", which needs a signed-in member.

"Hier liep iets mis — onbekend wie" (`error-no-member`) shows when the app fails and cannot find out who is there. The
bar at the top has only BUURTPREVENTIE, and the one at the bottom is empty and hidden from a screen reader. It has no link
to "Spoed en contact": that page shows the details of an association, and the app does not know which one. The line about
112 is text.

"Spoed en contact — fout" (`help-error`) shows when the settings cannot be fetched. The button "Bel 112" does not depend
on them, so it is always there.

"Spoed en contact" is the name of the screen `help` in every link and text. It has three blocks: "Spoed of gevaar",
"Contact en melden" and "Coördinator". The last one follows what the settings hold of the coordinator; the image shows
both buttons. The text above them ends with the short name of the association:

| In the settings | Buttons | Text above them |
| --- | --- | --- |
| Phone number and email address | "Bellen" and "Mailen", side by side | "Vraag over een ronde? Bel of mail de coördinator van …" |
| Email address only | "Mailen", full width | "Vraag over een ronde? Mail de coördinator van …" |
| Phone number only | "Bellen", full width | "Vraag over een ronde? Bel de coördinator van …" |
| Neither | none: the block is not there | none |

"Privacyverklaring" and "Toegankelijkheidsverklaring" have no screen in the app: each link opens a page of the
association in a new tab, and is there only with an address in the settings.

"Geen verbinding" and "Nieuwe versie beschikbaar" appear as a notice that slides down below the top bar; with reduced
motion on, it appears without sliding. No notice disappears by itself: each has a cross to close it, and stays until the
walker does that, does something else or opens another screen. A button ("Ongedaan maken", "Vernieuwen") stands below the
text, and the cross beside it.

## Illustrations

Seven screens have an illustration, in `illustrations/` as an SVG with the name of its screen; `error-no-member` has that
of `error`:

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
- **Colours:** fixed in the files as the light ones of [Colours and themes](#colours-and-themes), with `#1D4ED8` as the
  primary colour. In an SVG inlined in a Lit component they become CSS variables, so the drawing follows the theme and
  dark mode. `under-construction.svg` has no primary colour.
- **Question mark:** in `error.svg`, `page-not-found.svg` and `not-found.svg` it is text in Inter, with the system font
  as fallback. The app does not ship Inter, so there it takes the system font.

## Colours and themes

Decided on 26 December 2026: these are the only colours in the screens, shown in the canvas on the page "Overzicht"
(`kleuren.dc.html`). The images show the theme Blue, in light and in dark mode; the other themes are in
[themes.md](../../themes.md#the-five-themes). In the canvas the Tweaks "thema" and "donker" of a screen show it in
another theme or in dark mode.

**Theme**, here Blue:

| Light | Dark | In the canvas | In the app | Used for |
| --- | --- | --- | --- | --- |
| `#1D4ED8` | `#93B4FC` | primair | primary colour | buttons, links, the active tab, the bar at "Je volgende ronde", the border of a chosen option |
| `#1E3A8A` | `#DBE5FF` | accent | accent | the initials, the text of "Jij loopt mee", the focus ring, a link under the mouse |
| `#E8EEFC` | `#343E51` | accentvlak | primary colour at 10%, in dark mode 20% | behind the initials, "Jij loopt mee", the walker's own round in the calendar, and the numbers of the steps on App op de telefoon |

The app works out the accentvlak, so a theme or an own colour needs no value for it. For Blue that gives `#E8EDFB` in
light mode, which looks the same.

**Base**, the same in every theme:

| Light | Dark | Used for |
| --- | --- | --- |
| `#16191D` | `#E8EAED` | text, the notice |
| `#4F5661` | `#B4BAC4` | grey text, the example text in an empty field |
| `#FFFFFF` | `#1C2026` | cards |
| `#FFFFFF` | `#121418` | text on a button in the primary colour |
| `#FFFFFF` | `#16191D` | text on the notice |
| `#F6F7F9` | `#121418` | the background of the page |
| `#EEF0F3` | `#262B32` | grey areas, counters |
| `#DADDE3` | `#343A42` | lines and borders of cards, as decoration only |
| `#7A818C` | `#939BA6` | borders of fields and buttons |
| `#FFFFFF` | `#434A54` | the chosen button of Week and Lijst, and of iPhone and Android |
| `rgba(22,25,29,0.12)` | the same | the shadow under that button |
| `rgba(22,25,29,0.25)` | the same | the shadow under the notice |
| `rgba(255,255,255,0.14)` | `rgba(22,25,29,0.10)` | an area on the notice |

**Status**, the same in every theme and always with text and an icon. Each status has a row for dark mode:

| Status | Area | Border | Text | Other |
| --- | --- | --- | --- | --- |
| Orange: attention, for something to do, a round that needs a buddy or a warning | `#FDEFD9` | `#EDB676` | `#8A4204` | `#D9731A` for the bar |
| Orange, dark | `#3A2810` | `#8A5A1E` | `#F6C48A` | `#F0A04B` for the bar |
| Teal: good | `#E3F1EF` | `#8CC7BF` | `#0E5A53` | |
| Teal, dark | `#0F2E2B` | `#2E6E66` | `#8FD9CF` | |
| Red: error | `#FDECEA` | `#F3B4AD` | `#8F1D14` | `#B42318` for the border of a field with an error, the text of the error and red buttons |
| Red, dark | `#3A1614` | `#B5544A` | `#FFB4AB` | `#F97066` for the same, with `#121418` as the text on a filled red button |

A round under way has no colour of its own: a walker in the colour of the text on the notice, beside that text.

### Rules for parts that return

- **Teal area:** in dark mode it always has a border in `#2E6E66`, because the area is almost as dark as the card. The
  round tick (on `start-empty`) has one of 2px, a label or a message one of 1px. The tick has no border in light mode.
  The border is an inset `box-shadow`, so nothing moves between the modes.
- **Chosen option and active box of a code:** a border of 2px in the primary colour of the theme, in dark mode the one
  for dark mode. It holds for Code invullen, the code at Wachtwoord instellen (via Mijn gegevens) and at Nieuwe
  koppeling — bevestigen, Resultaat melden and Dagdeel in Ronde plannen.
- **Red buttons:** a button that removes or stops something ("Intrekken", "Afmelden", "Ronde verwijderen") has the
  colour of a card, with its text and its border in the same red: `#B42318` on `#FFFFFF`, in dark mode `#F97066` on
  `#1C2026`. The border is not grey, as that of other buttons. A filled red button is for the step that does it
  ("Afmelden" on Afmelden bevestigen) and for "Bel 112".
- **A button that confirms** says what happens, without "Ja,": "Afmelden" and "Ging niet door". The heading above it
  already asks the question.
- **A list to choose from** ("Begintijd", "Startpunt") has its own arrow, 14px from the right edge, not the one of the
  browser. The first choice at "Startpunt" is "Kies later".
- **A full round** has the label "Vol met 7 lopers"; in the calendar it is "Vol".
- **Names of walkers** stand in alphabetical order on every screen, with the reader first: "Jij, Kees en Lotte". In
  Kalender and on Mijn rondes a round with one to three walkers shows the names, and a larger one only the number:
  "7 lopers" or "Jij en 4 anderen". The screen of the round has every name.
- **Kalender — vorige week:** a part of the day without a round has a thin border in the colour of the lines, no grey
  area and no plus, because nothing can be planned there. A round without a result is orange with a dashed border, with
  "Nog niet gemeld" in the legend. It says "Melden" for a walker of that round and "Niet gemeld" for anyone else.
  "Niet gelopen" and "Afgelast" have the thin border of an empty part, with grey text. A walked round says "Gelopen",
  with or without remarks: the icon and the legend tell them apart, so the link needs the full outcome ("Gelopen, met
  opmerkingen") as its name for a screen reader. A line separates the legend from the week.
- **Example text in an empty field** (the placeholder): the grey of the grey text, with `opacity: 1`, as a browser may
  make it fainter by itself.
- **"Ander e-mailadres"** on Code invullen and Code invullen — fout is an underlined link, like "Wachtwoord vergeten?"
  on Inloggen.
- **The bar with the buttons of a round** stands above the bottom navigation and stays in view. It has 12px of space
  above the buttons, 20px below its last line and at the sides, and 8px between its parts. A small grey text
  ("Je krijgt vooraf een herinnering per mail.") stands below the buttons; the 20px keeps it readable, clear of the
  navigation. A bar without such a text has the same space.
- **The link at the top left of a round** is called "Terug", also on Afgelopen ronde: a walker gets there from the
  calendar and from Mijn rondes.
- **The way out of a screen:** the installed app has no back button of a browser, so every screen below the three tabs
  and Mijn account has a link at the top left. Below Mijn account it carries the name of the screen it leads to ("Mijn
  account"). A modal screen has "Annuleren" there, and a dead end has its main button.
- **Logo in dark mode:** a white plate of 4px around it, as a shadow and not as padding, so the logo has the same size
  and place in both modes.

## Adding an approved screen

1. Set the canvas title to "✅ <name> · goedgekeurd <date>".
2. Export the screen from the canvas as PNG at 2x, at its full height: once in light mode and once with the Tweak
   "donker" on.
3. Put the light image in this folder and the dark one in `dark/`, both under the name from the table. Check that each
   is 780 px wide and twice the screen's full height in the canvas, and that nothing is cut off at the bottom.
4. Set the status to "approved <date>" and the height in the table, with "(scrolls)" after a height above 844.

The prompts for the canvas and for Claude Code are B and D in [the phase 5 plan](../../../plans/phase-5.md) (T2).
