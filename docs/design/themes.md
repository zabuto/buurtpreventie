# Colour themes for an association

Status: **approved on 26 December 2026**. The API has the themes; [In the app](#in-the-app) lists what is not built.

An association picks a ready-made theme, or sets the four colours itself. A theme always holds a light and a dark set,
so one choice covers both modes.

## In short

1. **Offer five themes**: Blue, Taupe, Green, Purple and Grey, with Blue as the default.
2. **Keep the manual colours** as a sixth choice, "Own colours", with the contrast check the API has.
3. **Dark mode follows the device of the walker**, unless the walker chooses on Weergave. The association does not
   switch it on or off.
4. **High contrast is a need of the walker, not a brand.** It follows the device too, in every theme.
5. **No low-stimulation theme.** The themes share calm, neutral backgrounds instead.

## The five themes

![Start in the five themes, light above and dark below](themes.png)

| Theme | Name in the app (nl) | Primary, light | Accent, light | Primary, dark | Accent, dark |
| --- | --- | --- | --- | --- | --- |
| Blue | Blauw | `#1d4ed8` | `#1e3a8a` | `#93b4fc` | `#dbe5ff` |
| Taupe | Bruin | `#6b5248` | `#2e221d` | `#d4b3a5` | `#f5ece8` |
| Green | Groen | `#3f6b2f` | `#1b2e1f` | `#a3cc8c` | `#eef5e6` |
| Purple | Paars | `#6e2c82` | `#2a0e33` | `#cfa6dc` | `#f4e9f7` |
| Grey | Grijs | `#2e2e33` | `#111114` | `#d4d4d9` | `#ffffff` |

The primary colour is for links, buttons and the active tab. The accent is for the focus ring and for the initials in
the top bar, which stand on the primary colour at 10% in light mode and 20% in dark mode. Backgrounds, text and the
status colours (orange, teal, red) are the same in every theme; the
[design of the screens](walker/mobile/README.md#colours-and-themes) lists them for both modes.

- **Blue** is the colour of the screen designs.
- **Taupe** is a greyish brown. Its hue is close to that of the orange status, at about a third of the strength.
- **Grey** suits an association whose logo clashes with every colour.

### Which are high contrast or low stimulation

No theme is a full high-contrast or low-stimulation theme. The theme colours of Grey come close, and those of Purple in
light mode, so an association can take them into account. "High contrast" means 7:1 or more for links and button text,
the level of AAA. For "low stimulation" WCAG has no norm; the column shows how strong the colour is, from 0 (grey) up
(OKLCH chroma × 100).

| Theme | High contrast, light | High contrast, dark | Strength of the colour, light / dark | Low stimulation |
| --- | --- | --- | --- | --- |
| Blue | No (5.86) | No (6.90) | 22 / 11 | No, the brightest of the five |
| Taupe | No (6.28) | Yes (7.32) | 4 / 4 | Calm: little colour |
| Green | No (5.48) | Yes (7.85) | 10 / 10 | Fairly calm |
| Purple | **Yes** (7.84) | No (6.87) | 15 / 9 | No |
| Grey | **Yes** (11.83) | **Yes** (9.64) | 1 / 1 | **Calmest**: no colour besides the statuses |

- **For high contrast: Grey.** Purple reaches 7:1 in light mode, and in dark mode everywhere but on the grey areas.
  This is about links and buttons. The grey text (6.48) and the status texts
  (from 5.74) are the same in every theme and meet AA, not AAA. Full AAA comes with the
  [high contrast](#high-contrast) of the device.
- **For low stimulation: Grey.** It is calm in colour, not in contrast: its buttons are almost black. A walker who finds
  strong contrast tiring is better off with Taupe or Green.

## Contrast

WCAG 2.2 AA asks 4.5:1 for text (1.4.3) and 3:1 for parts that carry meaning (1.4.11). Each cell gives the lowest
ratio, rounded down.

| Theme | Light: link on the page / on grey | Light: button text | Light: focus ring | Dark: link on a card / on grey | Dark: button text | Dark: focus ring |
| --- | --- | --- | --- | --- | --- | --- |
| Needed | 4.5 | 4.5 | 3 | 4.5 | 4.5 | 3 |
| Blue | 6.25 / 5.86 | 6.70 | 9.07 | 7.92 / 6.90 | 8.93 | 11.30 |
| Taupe | 6.69 / 6.28 | 7.17 | 13.49 | 8.40 / 7.32 | 9.47 | 12.24 |
| Green | 5.83 / 5.48 | 6.25 | 12.62 | 9.01 / 7.85 | 10.16 | 12.78 |
| Purple | 8.35 / 7.84 | 8.95 | 15.21 | 7.89 / 6.87 | 8.90 | 12.10 |
| Grey | 12.60 / 11.83 | 13.50 | 16.50 | 11.07 / 9.64 | 12.48 | 14.24 |

The initials have at least 8.87 in light mode and 8.52 in dark mode.

The browser tests run axe on every screen in Blue, light and dark. For all five themes, a test calculates the contrast
of links, button text and the focus ring from the colours.

**One place does not use the accent: the focus ring on the notice at the bottom** ("Je loopt mee"). The notice is dark
in light mode and light in dark mode, so a ring in the accent colour would disappear on it (1.02 to 1.70 in these
themes). The ring there has the text colour of the notice, whatever the theme. axe does not check this; a browser test
does.

**What the promise covers.** A theme meets the contrast criteria. It does not make the whole app compliant, and it says
nothing about the logo an association uploads. A text for the admin: "Deze kleuren zijn goed leesbaar, ook in het
donker."

## Dark mode

- **The device decides**, through `prefers-color-scheme`, which the app follows. A walker outside at night with a dark
  phone gets a dark app without a setting. A walker can also choose light or dark, on the screen
  [Weergave](walker/mobile/README.md#account).
- **One choice, two sets.** The admin picks "Groen" and sees a light and a dark example side by side.
- **A colour cannot serve both modes.** Text on the light page needs a dark colour, text on a dark card a light one.
  That is why each theme has a lighter version for dark mode.
- **Own colours**: the admin fills in the light colour, and the app proposes a dark one that meets the contrast. The
  admin can change it. That saves choosing four colours.
- **Dark grey, not black.** The page is `#121418` and a card `#1c2026`, so a card stands out from the page without a
  bright border. An own colour for dark mode is checked against the card, the lighter of the two.
- **The logo gets a white plate in dark mode.** A dark logo with a transparent background is hardly visible on a dark
  page, and a second logo for dark mode is more work for the admin.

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
| Slate Blue | Not needed | Passes (6.41), but looks too much like Blue |
| Ocean Teal | No | `#05668d` passes (5.95), but looks too much like Blue and like the teal of "goed"; `#028090` fails (4.36) |
| Taupe | **Taupe** | `#6b5248` passes (6.69) and looks like none of the other themes |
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

## In the app

- **The setting `colorTheme`** in the API is `blue`, `taupe`, `green`, `purple`, `grey` or `custom`; how it works
  together with the four colours is in [configuration.md](../configuration.md#colour-theme).
- **The setting stores the name, not the colours**, so a correction of a theme reaches every association with an update.
- **A test holds every theme to the contrast above**, on the page, on a card and on the grey areas, in light and dark.

Not built:

- The screen where the admin picks a theme, with the help for own colours. It belongs with the settings of the admin.
- The high contrast that follows the device.
