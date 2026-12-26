# Colour themes for an association

Status: **draft, for review**. The themes are not built.

An association picks a ready-made theme, or sets the four colours itself. A theme always holds a light and a dark set,
so one choice covers both modes.

## Advice

1. **Offer five themes**: Blue, Teal, Green, Purple and Grey, with Blue as the default.
2. **Keep the manual colours** as a sixth choice, "Own colours", with the contrast check the API has.
3. **Dark mode follows the device of the walker.** The association does not switch it on or off.
4. **High contrast is a need of the walker, not a brand.** It follows the device too, in every theme.
5. **No low-stimulation theme.** The themes share calm, neutral backgrounds instead.

## The five themes

![Start in the five themes, light above and dark below](themes.png)

| Theme | Name in the app (nl) | Primary, light | Accent, light | Primary, dark | Accent, dark |
| --- | --- | --- | --- | --- | --- |
| Blue | Blauw | `#1d4ed8` | `#1e3a8a` | `#93b4fc` | `#dbe5ff` |
| Teal | Blauwgroen | `#05668d` | `#03314b` | `#7cc4e0` | `#d8eef7` |
| Green | Groen | `#3f6b2f` | `#1b2e1f` | `#a3cc8c` | `#eef5e6` |
| Purple | Paars | `#6e2c82` | `#2a0e33` | `#cfa6dc` | `#f4e9f7` |
| Grey | Grijs | `#2e2e33` | `#111114` | `#d4d4d9` | `#ffffff` |

The primary colour is for links, buttons and the active tab. The accent is for the focus ring. Backgrounds, text and
the status colours (orange, teal, red) are the same in every theme.

- **Blue** is the colour of the screen designs.
- **Teal** is almost the default the app has (`#1f5f8b`). It leans to blue on purpose: a greener one has the hue of
  "goed".
- **Grey** suits an association whose logo clashes with every colour.

### Which are high contrast or low stimulation

No theme is a full high-contrast or low-stimulation theme. The theme colours of two come close, so an association can
take them into account. "High contrast" means 7:1 or more for links and button text, the level of AAA. For "low
stimulation" WCAG has no norm; the column shows how strong the colour is, from 0 (grey) up (OKLCH chroma × 100).

| Theme | High contrast, light | High contrast, dark | Strength of the colour, light / dark | Low stimulation |
| --- | --- | --- | --- | --- |
| Blue | No (5.86) | Yes (7.25) | 22 / 11 | No, the brightest of the five |
| Teal | No (5.58) | Yes (7.72) | 10 / 8 | Fairly calm |
| Green | No (5.48) | Yes (8.25) | 10 / 10 | Fairly calm |
| Purple | **Yes** (7.84) | **Yes** (7.23) | 15 / 9 | No |
| Grey | **Yes** (11.83) | **Yes** (10.14) | 1 / 1 | **Calmest**: no colour besides the statuses |

- **For high contrast: Purple or Grey.** This is about links and buttons. The grey text (6.48) and the status texts
  (from 5.74) are the same in every theme and meet AA, not AAA. Full AAA comes with the
  [high contrast](#high-contrast) of the device.
- **For low stimulation: Grey.** It is calm in colour, not in contrast: its buttons are almost black. A walker who finds
  strong contrast tiring is better off with Teal or Green.

## Contrast

WCAG 2.2 AA asks 4.5:1 for text (1.4.3) and 3:1 for parts that carry meaning (1.4.11). Each cell gives the lowest
ratio, rounded down.

| Theme | Light: link on the page / on grey | Light: button text | Light: focus ring | Dark: link on a card / on grey | Dark: button text | Dark: focus ring |
| --- | --- | --- | --- | --- | --- | --- |
| Needed | 4.5 | 4.5 | 3 | 4.5 | 4.5 | 3 |
| Blue | 6.25 / 5.86 | 6.70 | 9.66 | 9.07 / 7.25 | 9.07 | 14.86 |
| Teal | 5.95 / 5.58 | 6.37 | 12.68 | 9.66 / 7.72 | 9.66 | 15.60 |
| Green | 5.83 / 5.48 | 6.25 | 13.44 | 10.32 / 8.25 | 10.32 | 16.80 |
| Purple | 8.35 / 7.84 | 8.95 | 16.20 | 9.04 / 7.23 | 9.04 | 15.91 |
| Grey | 12.60 / 11.83 | 13.50 | 17.58 | 12.68 / 10.14 | 12.68 | 18.73 |

Start, the calendar page and the login page pass axe in all five themes, light and dark.

**One place does not use the accent: the focus ring on the notice at the bottom** ("Je loopt mee"). The notice is dark
in light mode and light in dark mode, so a ring in the accent colour would disappear on it (1.00 to 1.70 in these
themes). The ring there has the text colour of the notice, whatever the theme. axe does not check this; a browser test
does.

**What the promise covers.** A theme meets the contrast criteria. It does not make the whole app compliant, and it says
nothing about the logo an association uploads. A text for the admin: "Deze kleuren zijn goed leesbaar, ook in het
donker."

## Dark mode

- **The device decides**, through `prefers-color-scheme`, which the app follows. A walker outside at night with a
  dark phone gets a dark app without a setting.
- **One choice, two sets.** The admin picks "Groen" and sees a light and a dark example side by side.
- **A colour cannot serve both modes.** Text on the light page needs a dark colour, text on a dark card a light one.
  That is why each theme has a lighter version for dark mode.
- **Own colours**: the admin fills in the light colour, and the app proposes a dark one that meets the contrast. The
  admin can change it. That saves choosing four colours.
- **The logo is the weak spot.** A dark logo with a transparent background is hardly visible on a dark page. The
  simplest answer is a white plate behind the logo in dark mode; a second logo for dark mode is more work for the admin.

## Own colours: the check for the admin

The app checks the contrast itself, so an admin needs no other tool. The API refuses a colour that is too weak and says
which colour it is, the ratio it has and the ratio it needs. The screen can show the same while the admin chooses:

- **A live example**: a link, a button and the focus ring in the chosen colour, in light and in dark.
- **A verdict in words**, with an icon: "Goed te lezen" or "Te licht. Kies een donkerdere kleur."
- **A colour that does pass**: the nearest shade that meets the contrast, with the button "Gebruik deze kleur".
- **A warning, not a refusal**, for red, orange and green-blue: "Deze kleur lijkt op de kleur van een foutmelding."
- **No ratios on the screen**, unless the admin opens "Meer uitleg".

The calculation is a few lines of code, so it needs no dependency and sends nothing to another site. The API stays the
one that decides: the screen only helps to choose.

## High contrast

A walker with low vision needs high contrast whatever the association picks, so it belongs to the device setting:

- **`prefers-contrast: more`** (the setting for more contrast on the device): white or black backgrounds, darker grey
  text, clear borders, and the accent takes the place of the primary colour. Links then reach at least 10.35 in light
  mode and 16.66 in dark mode, above the 7:1 of AAA.
- **`forced-colors`** (contrast themes of Windows): the browser replaces the colours. Only what a colour alone shows
  needs a check, such as the bar on a card.

Values for the backgrounds, text and borders, which meet AAA in both modes:

| Part | Light | Dark |
| --- | --- | --- |
| Background | `#ffffff` | `#000000` |
| Text | `#000000` (21.00) | `#ffffff` (21.00) |
| Grey text | `#374151` (10.30) | `#d1d5db` (14.25) |
| Borders | `#4b5563` (7.55) | `#9ca3af` (8.27) |

## The options that were compared

Every ratio is calculated from the colour codes. Some ratios in the lists differ from these.

### Colour palettes

| Palette | Verdict | Why |
| --- | --- | --- |
| Slate Blue | Not needed | Passes (6.41), but is almost the same as Teal |
| Ocean Teal | **Teal** | `#05668d` passes (5.95); `#028090` does not (4.36) |
| Forest Green | **Green**, darker | `#4f7942` passes on the page (4.72) but not on grey (4.43), so the theme has `#3f6b2f` |
| Royal Plum | **Purple** | `#6e2c82` passes with room to spare (8.35) |
| Monochrome | **Grey** | `#2e2e33` passes (12.60) |
| Soft Lavender | No | `#4b4a9c` passes (7.10), but its dark set is hard to tell from Blue |
| Ruby Red | No | `#b3123b` passes (6.38), but looks like the red of an error: every button would read as a warning |
| Sunset Orange | No | `#e2541f` fails (3.54); the darker `#9a2e10` passes (7.06) but looks like the red and orange of the statuses |

Of the other accents in the screen designs, teal `#0f766e` (5.10) has the same hue as "goed". Violet `#7c3aed`
(5.31) passes, but Purple covers it. Amber `#b45309` passes on the page (4.68), fails on grey (4.39) and looks like "Nog
te doen".

### Low stimulation

None of the seven passes as it stands in both modes, because the accent also has to serve as link text (4.5:1). The
table gives the lowest ratio, on the background or on a card.

| Option | Text, light / dark | Grey text, light / dark | Accent, light / dark |
| --- | --- | --- | --- |
| Arctic Slate | 10.25 / 8.72 | 6.05 / 7.44 | **3.30** / 5.02 |
| Moss & Parchment | **4.09** / 6.40 | **2.85** / **4.44** | **2.21** / 5.40 |
| Deep Petrol & Cream | **4.39** / 4.86 | **3.63** / **4.11** | **3.00** / **4.11** |
| Soft Indigo & Oat | 6.56 / 6.18 | **4.06** / **4.26** | **4.03** / **4.09** |
| Dusty Plum & Pine | 8.69 / 10.90 | **4.02** / **4.46** | 5.59 / **3.94** |
| Botanical Sage | 15.20 / 14.89 | 5.58 / 6.72 | 6.26 / **3.53** |
| Warm Sand | 15.06 / 15.14 | 5.58 / 6.71 | 5.31 / **3.91** |

Bold is below 4.5. Their borders stay below 3:1 as well, too little for the edge of a field.

They also bring a background of their own. Every status colour would then need a check, and perhaps a new value, per
theme and per mode. The app has the calm part already: an off-white page, no pure black in dark mode, and no movement
for a walker who asks the device for less.

If a calm theme is wanted later, Botanical Sage and Warm Sand are the best start: only their dark accent has to become
lighter.

### High contrast

All five pass AA in both modes. Two accents miss AAA: Royal Cobalt (4.54 light, 6.42 dark) and Electric Amber (6.60
light). Carbon & Snow is the neutral one, and the values under [High contrast](#high-contrast) come from it. The other
four add a colour, which the theme of the association brings already.

## How it could work in the app

- A new setting `colorTheme`: `blue`, `teal`, `green`, `purple`, `grey` or `custom`. The four colour settings
  count only with `custom`.
- **Store the name, not the colours.** A correction of a theme then reaches every association with an update.
- `GET /api/v1/config` keeps giving four colours, so the app and the mails need no change. The icon the
  app draws for an association without its own has the default primary colour; it should take the colour of the theme.
- One test builds every theme and checks each pair in the table above, so a theme that fails cannot ship.
- An association that has set its own colours becomes `custom` and sees no change.

## To decide

1. Are these the five themes, and are the Dutch names right?
2. Does Blue become the default for an association that sets nothing?
3. Is a white plate behind the logo in dark mode good enough?
4. When: the setting in the API can come first; the screen to pick a theme belongs with the settings of the admin.
