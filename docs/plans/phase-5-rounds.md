# Fase 5, deel 3: rondes, resultaat en kalender

Status: op 26 december 2026 afgesplitst van `docs/plans/phase-5.md`, dat op 18 november 2026 goedgekeurd is. Nog niet
begonnen; begint na deel 2, zodra er schermen goedgekeurd zijn.

Bron: `docs/plans/phase-5.md`. De feiten (vastgesteld 1 tot en met 29), de beslissingen (1 tot en met 76) en de
afspraken staan daar en gelden ook hier; een beslissing zonder bestandsnaam hieronder staat daar. De taken houden hun
nummer.

## Doel en klaar-criterium

Een loper opent een ronde, meldt zich aan en af, plaatst een opmerking, meldt het resultaat, ziet de eigen rondes, en
vindt en plant rondes in de kalender.

Klaar als:

- elk scherm hieronder goedgekeurd en gebouwd is;
- de links in de mails naar `#/rounds/<id>` de ronde openen, en een ronde die weg is Ronde niet gevonden;
- een scherm met een id in het adres opnieuw laadt als het id verandert (T7, voorwaarde 1);
- axe-core op elk scherm en elke toestand van dit deel geen overtreding vindt en de hoofdtaken met alleen het
  toetsenbord lukken, in de job "Browser" (beslissing 29);
- `symfony composer check` groen is en de pull request naar `develop` groen en gemergd is.

## Schermen

Status en hoogte per scherm: `docs/design/walker/mobile/README.md`.

| Groep daar | Schermen | Taak | Ontwerp |
| --- | --- | --- | --- |
| Round | alle zeven | T9 | concept |
| Comment and withdrawal | alle drie | T9 | concept |
| Result | alle drie | T9 | concept |
| My rounds | beide | T9 | concept |
| Errors with a round | `not-found`, `no-access` | T9 | goedgekeurd |
| Calendar | alle drie | T10 | concept |
| Planning a round | alle drie | T10 | concept |

Hangt af van deel 2: "Spoed en contact" in de bovenbalk van een ronde opent `#/help`.

## Taken

Branch: `feature/phase-5-rounds` vanaf `develop`.

### T9. Ronde, afmelden, opmerking en terugmelden (test eerst)

De kleinere `app.js` en de kaart op Start tijdens een ronde zijn klaar, in deel 1.

- De zeven toestanden van Ronde (`round-buddy-needed`, `round-open-spots`, `round-just-full`, `round-with-others`,
  `round-in-progress`, `round-alone`, `round-full`), Afgelopen ronde (`round-past`), Afmelden bevestigen (met de
  waarschuwing als de ronde daardoor een loopmaatje zoekt, en zonder ongedaan maken als de laatste loper zich
  afmeldt), Opmerking toevoegen met de hint (beslissing 23).
- Het label "via een AI-app" bij terugmelding en opmerking in Ronde (beslissing 38), met een browsertest op de
  terugmelding via `mcp` uit `demo`; het ontwerp staat op `round-past`.
- De knoppen van een ronde volgen `actions` (beslissing 52), met browsertests vóór en na de start, ook voor een loper
  die alleen op de ronde staat; de tekst over de herinnering zonder aantal dagen (beslissing 53).
- Resultaat melden met de uitkomsten uit `GET /outcomes` en Toelichting alleen bij `remarks` en `incident` (beslissing
  54), met ongedaan maken, Ronde ging niet door (modaal, beslissing 44), Mijn rondes.
- Spoed en contact in de bovenbalk van een ronde, tijdens een ronde (beslissing 46), met de tests daaruit; op 320 px
  breed staat de tekst "Spoed en contact" er en is "Terug" alleen de pijl, met een browsertest op de zichtbare tekst en
  op de naam van beide links (beslissing 64).
- Geen 112 buiten Spoed en contact op een scherm waar de loper is ingelogd (beslissing 61), met een browsertest dat een
  ronde, `not-found` en `no-access` geen `tel:112` hebben en 112 niet in een tekst van de app noemen. Voor de andere
  doodlopende schermen is die test er.
- "Niet doorgegaan" met de reden bij `cancelled` en "Niet gelopen" bij `not_walked` in Afgelopen ronde en Mijn rondes
  (beslissing 62), met een browsertest per toestand.

### T10. Kalender en ronde plannen (test eerst)

- De wissel Week en Lijst (beslissing 5), de week met dagdelen, de lijst per dag, vorige en volgende week,
  `calendar-list` en `calendar-past` met de namen uit beslissing 62; Ronde plannen vanuit de kalender en vanuit een
  leeg dagdeel; Ronde wijzigen en verwijderen.

### Opleveren

- `docs/`, `CHANGELOG.md` en `docs/threat-model.md` bijwerken waar dit deel ze raakt, de tabel onder Schermen in
  `docs/plans/phase-5.md`, en in `docs/plans/plan.md` de tabel "Fasen en stand", onder Frontend de kalender als week
  met dagdelen en een lijst (beslissing 5), en de vaste hint bij een notitie zonder nummers (beslissing 23).
- `composer test` zonder database, `symfony composer check` en de browsertests, met elke controle die niet draaide in
  het verslag. Daarna een pull request die als draft opent.
