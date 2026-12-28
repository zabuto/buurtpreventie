# Start

The rules behind [`start.png`](start.png), approved on 28 December 2026. The canvas calls this screen `Main.dc.html`;
in the app it is Start. The image shows how it looks, this page says what it does.

Start is the first screen for a signed-in walker. It shows what is waiting for the walker and which rounds need a buddy.

## Fixed text and data

- **Fixed:** "Je volgende ronde", "Daarna nog", "Daarna heb je nog geen ronde gepland.", "Mijn rondes", "Nog te doen",
  "Resultaat melden", "Loopmaatje nodig", "De komende 7 dagen", "zonder maatje", "Vandaag" and "Ik loop mee".
- **From the data:** the walker's name, the name of the neighbourhood, dates, times, the daypart ("Avond") and the names
  of the other walkers. The values in the image are examples.
- **Greeting:** follows the hour in `Europe/Amsterdam`: "Goedemorgen" from 6:00, "Goedemiddag" from 12:00,
  "Goedenavond" from 18:00 and "Goedenacht" from midnight until 6:00. In English, "Good evening" lasts until 6:00,
  because "Good night" is a goodbye. The name after it is the display name of the member, as on Mijn gegevens: a member
  shown as "Mila V." reads "Goedenavond, Mila V.". The app has no separate first name, so the "Mila" in the image is an
  example.

## Blocks

| Block | Shown when | What it holds |
| --- | --- | --- |
| Je volgende ronde | the walker is signed up for a coming round | the first of those rounds, never more than one |
| Nog te doen | the walker has a walked round without a report | "Resultaat melden", which opens that screen |
| Loopmaatje nodig | always; rounds in the next 7 days that need a walker fill it | a card per round, earliest first |

- **Je volgende ronde** has the round itself as a tap area, and a bottom row about the rounds after it:
  - With more rounds, the row says "Daarna nog 1 ronde" or "Daarna nog 2 rondes" and links to Mijn rondes.
  - Without more rounds, it says "Daarna heb je nog geen ronde gepland." in grey, without a link.
- **Loopmaatje nodig** shows only the next 7 days, with "De komende 7 dagen" in grey below the heading. The heading has
  no number. A round of today carries "Vandaag". A round the walker is already on has no card, because "Ik loop mee"
  does nothing there. A member without the role walker sees the cards without the button.
- **"Daarna nog 3 rondes zonder maatje"** stands below the cards, with one round "Daarna nog 1 ronde zonder maatje". The
  number counts only the rounds after those 7 days, without the ones the walker is already on. With none, the link is
  not there. It opens `buddy-needed-list`.
- **The date or the arrow** on a card opens the round.
- **"Ik loop mee"** signs the walker up at once, without a question. A notice with "Ongedaan maken" follows, and stays
  until the walker does something else or opens another screen.

## Look

- Each tile has its heading inside the tile and a bar on the left: the accent colour for the walker's own round, orange
  for "Nog te doen".
- A card below "Loopmaatje nodig" has the grey border of any card and no bar.
- Whatever opens another screen has an arrow. There are no separate underlined links.
- Tap areas are at least 44 px and buttons are 52 px high. At 320 px wide, the button on a card stands below the text.
- Start does not mention 112. Calling goes through "Spoed en contact" only.
- Start has no tip to install the app, on purpose: it would be one more message above the rounds. The explanation is
  under Mijn account, on [App op de telefoon](README.md#account).

## Variants

`start-during-round`, `start-empty`, `start-offline`, `no-connection` and `update-available` have the same layout as
Start; the [list of screens](README.md#start) has their status. Each is an example of one state. These things differ:

- **During a round** the tile is called "Je ronde hierna", because the walker is on a round at that moment.
  The round on the card has no place in "Je ronde hierna" and "Nog te doen": the card opens it.
  The card at the top appears 15 minutes before the start. Until the start it says "Je ronde begint zo" and "Start om
  20:00", from the start "Je loopt nu een ronde" and "Gestart om 20:00". The image shows a round that has started.
  The card goes once the round has a report or is cancelled, and at the latest 4 hours after the start.
- **No buddy needed** (`start-empty`, approved on 28 December 2026): when no round in the next 7 days needs a walker,
  "Loopmaatje nodig" holds no cards, and "De komende 7 dagen" is not below the heading. What the tile says depends on
  the rounds after those 7 days, counted as for "Daarna nog 3 rondes zonder maatje":
  - **With later rounds**, as in the image: "Alle rondes van de komende 7 dagen hebben genoeg lopers" and "Daarna zoeken
    nog 2 rondes een loopmaatje." The first button, "Bekijk deze 2 rondes", opens `buddy-needed-list`; the second is
    "Ronde plannen". With one round: "Daarna zoekt nog 1 ronde een loopmaatje." and "Bekijk deze ronde".
  - **Without later rounds:** "Alle rondes hebben genoeg lopers" and "De komende 7 dagen zoekt niemand een loopmaatje.
    Wil je zelf lopen? Plan een ronde.", with "Ronde plannen" as the only button, in the primary colour. This state has
    no image.
- **Only the walker's own round needs a buddy:** there are no cards either, but the text of `start-empty` would be
  untrue. The tile has no tick, and depends on the later rounds in the same way. These states have no image:
  - **With later rounds:** "De komende 7 dagen zoekt alleen je eigen ronde een loopmaatje", with the sentence and the
    two buttons of `start-empty`.
  - **Without later rounds:** "Alleen je eigen ronde zoekt een loopmaatje" and "Wil je vaker lopen? Plan een ronde.",
    with "Ronde plannen" as the only button.
- **Offline** nothing between the top bar and the tab bar can be tapped: no arrows on the rounds and no link to Mijn
  rondes. The cards of the next 7 days are all there, with "Ik loop mee" in grey and once, below the cards, "Je kunt je
  aanmelden als je weer internet hebt." "Daarna nog 3 rondes zonder maatje" is grey, keeps its arrow and is not a link.
- **New version:** at 320 px wide, the button "Vernieuwen" stands below the text of the notice.

## All rounds without a buddy

[`buddy-needed-list`](buddy-needed-list.png), approved on 28 December 2026, opens from "Daarna nog 3 rondes zonder
maatje" and "Bekijk deze 2 rondes" on Start, and from "Rondes met Maatje nodig" on an empty Mijn rondes. "Terug" goes to
Start, and the tab Start stays selected.

- **Rounds:** every coming round that needs a walker, also the ones on Start, earliest first, below "Deze week",
  "Volgende week" and "Later". A week starts on Monday.
- **Cards:** the same as on Start, with the same "Ik loop mee" and the notice with "Ongedaan maken".
- **Fixed text:** "Loopmaatje nodig" and "Deze rondes zoeken nog iemand om mee te lopen. Alleen lopen mag niet."
