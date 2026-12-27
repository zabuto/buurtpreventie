---
status: draft branch: feature/phase-5-rounds ---

# Fase 5, deel 3a: rondes bekijken en meelopen (T9 en T10)

Een loper opent een ronde, loopt met één tik mee, ziet de eigen rondes en vindt een ronde in de kalender.

## Stand

| Fase | Stappen klaar | Stand |
| --- | --- | --- |
| 1. Basis voor de schermen van een ronde | 0 van 7 | Open vraag 1; één stap: Open vraag 4 |
| 2. Ronde vóór de start, en meelopen | 0 van 6 | Open vragen 2 en 3 |
| 3. Ronde tijdens en na de start | 0 van 6 | Open vraag 2 |
| 4. Mijn rondes | 0 van 4 | Open vraag 2 |
| 5. Kalender: de week | 0 van 6 | Open vraag 2 |
| 6. Kalender: de lijst | 0 van 3 | Open vraag 2 |
| 7. Opleveren | 0 van 4 | open |

- **Per**: 27 december 2026, `develop`; dit deel begint als pull request #105 (deel 2) gemergd is.
- **Gestopt bij**: nog niet begonnen.
- **Volgende**: fase 1, na antwoord op Open vraag 1.
- **Wacht op een mens**: geen, buiten de open vragen.
- **Let op**: alle gegevens komen uit bestaande endpoints. Lijkt een stap een wijziging in PHP nodig te hebben, kijk dan
  eerst bij vastgesteld 19 in `phase-5.md`.

## Doel

1. Elk scherm in de tabel hieronder is gebouwd zoals de goedgekeurde afbeelding.
2. Een link naar een ronde, uit een mail of uit de app, opent die ronde; is ze er niet meer, dan Ronde niet gevonden.
3. "Ik loop mee" werkt vanaf een ronde zoals vanaf Start, met "Ongedaan maken".

| Groep in `docs/design/walker/mobile/README.md` | Schermen | Ontwerp |
| --- | --- | --- |
| Round | alle zeven | concept |
| Result | alleen `round-past` | concept |
| My rounds | beide | concept |
| Calendar | alle drie | concept |
| Errors with a round | `not-found`, `no-access` | goedgekeurd |
| nieuw, uit prompt S | `round-started-alone`, `round-past-unreported` | nog te maken |

Bronnen: `docs/plans/phase-5.md` voor de feiten (vastgesteld 1 tot en met 29), de beslissingen (1 tot en met 76), de
afspraken en [de lessen uit deel 2](phase-5.md#lessen-uit-deel-2); een beslissing zonder bestandsnaam hieronder staat
daar. `docs/design/walker/mobile/` voor de afbeeldingen en de README. De conceptschermen zijn op 27 december 2026 naast
de API gelegd, in versie `1798323193-982e` van het canvas; wat niet klopt, staat in prompt S (Bijlagen).

**Buiten dit deel**: alles met een formulier of een bevestiging, dus afmelden, een opmerking plaatsen, resultaat melden,
ging niet door, plannen, wijzigen en verwijderen (`docs/plans/phase-5-round-actions.md`), en offline
(`docs/plans/phase-5-offline.md`). Hun knoppen staan er wel en openen In aanbouw.

## Open vragen

1. **Deel 3 splitsen in 3a en 3b?** De gebruiker beslist. Blokkeert: de start.
   - **Advies: ja**, met de grens tussen een scherm met tabbalk (3a, 15 schermen) en een scherm van één stap met
     "Annuleren" (3b, 8 schermen). Alles wat je niet kunt terugdraaien, zit dan samen in één pull request, je keurt de
     schermen in twee kleinere groepen goed, en 3b bouwt op de ronde die er al staat.
   - **Nadeel**: tot 3b klaar is, opent "Resultaat melden" op Start In aanbouw. Er is nog geen release, dus geen loper
     merkt dat.
   - **Alternatief**: splitsen op onderwerp, eerst ronde en resultaat, dan kalender en plannen. Dan heeft elk deel zijn
     eigen formulieren, en leest de review twee keer over fouten bij opslaan. Of één deel van 23 schermen; deel 2 had er
     17, en die pull request is al lang.
2. **De schermen goedkeuren.** De gebruiker, na prompt S. Blokkeert: fase 2 tot en met 6, elk alleen voor de eigen
   schermen.
3. **Wie ziet een opmerking bij een ronde?** De gebruiker beslist. Blokkeert: fase 2.
   - `round-buddy-needed` toont een opmerking van Joost aan een loper die nog niet meeloopt. De API geeft opmerkingen
     alleen aan wie op de ronde staat, de coördinator en de analist (`ReportReadingPolicy`).
   - **Advies: de API blijft, het scherm verandert.** In een opmerking staan afspraken tussen lopers ("ik kom iets
     later"); wie niet meeloopt, heeft die niet nodig. Wat een nieuwe loper wel moet weten, staat in de startnotitie, en
     die ziet elk lid (zie ook Open vraag 2 van deel 3b). Prompt S haalt de opmerking weg.
   - **Alternatief**: opmerkingen openzetten voor elk lid. Dan leest de hele groep mee met wat lopers onderling
     afspreken.
4. **Mag de app groter worden dan 100 KB?** De gebruiker beslist. Blokkeert: de stap over
   de grens in fase 1.
   - De app is 77 KB gecomprimeerd op 27 december 2026. Deel 2 voegde met 17 schermen 39 KB toe. Naar schatting komt
     deel 3a op 95 KB, 3b op 110 en deel 4 op 120.
   - **Advies: de grens naar 130 KB.** Op een trage 4G-verbinding (1,6 Mbit/s) scheelt 30 KB ongeveer 0,15 seconde, één
     keer, en na deel 4 komt de app uit de cache van de telefoon.
   - **Alternatief**: elk scherm pas laden als het nodig is. Dan blijft de start klein, maar elk scherm kan apart
     mislukken zonder bereik, en dat vraagt een extra foutscherm en extra tests. Of de commentaren uit de bestanden
     halen; dat vraagt een buildstap, en die wil de app niet (ADR 0010).

## Klaar als

1. Elk scherm uit de tabel goedgekeurd en gebouwd is.
2. De link in een mail naar `#/rounds/<id>` de ronde opent, ook na inloggen, en een ronde die weg is Ronde niet
   gevonden.
3. Een scherm met een id of een week in het adres opnieuw laadt als dat verandert (T7, voorwaarde 1).
4. Geen link in de app op Pagina niet gevonden uitkomt, en In aanbouw alleen opent voor de Handleiding en de schermen
   van deel 3b.
5. axe-core op elk scherm en elke toestand geen overtreding vindt, en een ronde vinden en meelopen met alleen het
   toetsenbord lukt, in de job "Browser" (beslissing 29).
6. Elke controle onder Controles groen is, en CI groen op de laatste commit van de pull request naar `develop`. De merge
   volgt na akkoord van de beheerder van de repo.

## Regels en risico's

1. De app toont een knop alleen als `actions` hem noemt (beslissing 52). Ze rekent geen rechten uit.
2. Telefoonnummers, opmerkingen en toelichtingen uit `GET /rounds/{id}` staan alleen in het geheugen van het scherm:
   nooit in `localStorage`, een cache, een log of een adres (vastgesteld 8).
3. Geen ander scherm dan Spoed en contact heeft `tel:112` of noemt 112 in een tekst van de app (beslissing 61). Wat een
   loper zelf schreef, blijft staan, als tekst zonder belknop.
4. Tekst van een loper komt als tekst in de DOM, nooit als HTML.
5. Een kwetsbaarheid die nog openstaat, komt alleen in het verslag aan de gebruiker, nooit in de repo, een commit of de
   pull request.
6. Een test wordt niet afgezwakt, overgeslagen of weggehaald om groen te worden.

| Risico | Gevolg | Maatregel |
| --- | --- | --- |
| Een laat antwoord van een vorige ronde of week | De loper ziet de verkeerde ronde onder het goede adres | Alleen het antwoord bij het huidige adres telt, met een test die het eerste antwoord vasthoudt |
| De toestand volgt uit status, tijd, aantal lopers en wie kijkt | Een combinatie zonder scherm | Eén functie met een test per rij van de tabel onder Ontwerp, punt 1 |
| De app-shell groeit: 77 van 100 KB op 27 december 2026, en deel 2 voegde 39 KB toe | `AppShellSizeTest` wordt rood | De test draait in elke fase. De grens is Open vraag 4 |
| Een week heeft 21 vakken van 65 px breed op 320 px | Tekst loopt eruit, of een vak is te klein om te raken | Uiterlijktests op 320 px met Extra groot en tekst op 200% |

## Ontwerp

Punten 1 tot en met 11 vullen in wat de beslissingen openlaten. In `draft` kan de gebruiker ze nog wijzigen.

1. **Eén scherm Ronde, één functie die de toestand kiest**, in `rounds.js`, uit het antwoord, de eigen `id` en de klok.
   De eerste rij die past, telt:

   | Toestand | Als |
   | --- | --- |
   | `round-past`, "Niet doorgegaan" | `status` is `cancelled` |
   | `round-past`, met de uitkomst | er is een `report` |
   | `round-in-progress` | begonnen, hooguit 4 uur geleden, en `walked` |
   | `round-started-alone` | begonnen, hooguit 4 uur geleden, `not_walked`, en de loper staat erop, alleen of met te weinig anderen |
   | `round-past`, "Niet gelopen" | begonnen en `not_walked` |
   | `round-past-unreported` | langer dan 4 uur geleden begonnen, zonder terugmelding |
   | `round-alone` | niet begonnen, de loper staat er als enige op |
   | `round-with-others` | niet begonnen, de loper staat erop met anderen |
   | `round-full` | niet begonnen, geen plek meer |
   | `round-buddy-needed` | niet begonnen, `seeking_buddy` |
   | `round-open-spots` | de rest |

   Het label (Loopmaatje nodig, Genoeg lopers) volgt `status`, niet het aantal lopers: een vereniging kan een minimum
   van drie kiezen, en dan zoekt een ronde met twee lopers nog iemand.
2. **`round-in-progress` voor wie niet meeloopt** heeft het label "Nu bezig" en geen knoppen. Spoed en contact in de
   bovenbalk en "Jij loopt mee" zijn er alleen voor een loper van de ronde (beslissing 46). Op "Niet gelopen" houdt een
   loper van de ronde de knop "De ronde ging niet door", zolang `actions` `cancel` noemt.
3. **`round-just-full` is geen toestand van de ronde maar een antwoord op de tik**: de API weigert met `round_is_full`,
   het scherm laadt opnieuw en toont de melding. Hetzelfde gebeurt als de loper op Start tikt; daar blijft de melding
   die er is.
4. **Na elke actie haalt het scherm de ronde opnieuw op**, want `actions` verandert mee.
5. **"Terug" op een ronde gaat naar de vorige pagina in de app**, en zonder vorige pagina naar Start, zoals de knop
   "Terug" op In aanbouw. In `router.js` wordt dat een waarde van `back`.
6. **De week staat in het adres**: `#/calendar` is deze week, `#/calendar/<maandag>` een andere. Zo komt een loper met
   "Terug" in dezelfde week uit. Bladeren vervangt het adres, zodat de terugknop de kalender verlaat en niet week voor
   week teruggaat. Een datum die niet bestaat, wordt deze week; een andere dag dan maandag de week van die dag.
7. **"Melden" in de week staat alleen bij een ronde waar de loper op stond** (`signedUp`) en opent Resultaat melden. Bij
   een ronde van anderen kan de loper niets melden: daar staat "Niet gemeld", en die opent de ronde.
8. **Een plus staat alleen in een dagdeel dat nog kan**: niet in een dag die voorbij is, en vandaag niet in een dagdeel
   dat voorbij is. Hij opent `#/rounds/new/<dag>/<dagdeel>`, tot deel 3b In aanbouw.
9. **"Eerder" op Mijn rondes gaat 93 dagen terug**, het meeste dat de API in één keer geeft (`ListingPeriod`), met een
   regel die dat zegt. Alternatief: een knop om verder terug te gaan; dat is een extra scherm voor iets wat een loper
   zelden zoekt.
10. **De keuze Week of Lijst** staat in `localStorage` onder `buurtpreventie.calendar-view` en blijft na uitloggen,
    zoals de keuzes van Weergave.
11. **Een gewist lid** heet "verwijderd lid" (`docs/glossary.md`), bij een opmerking of terugmelding zonder naam.
    `inactiveWalkerCount` telt mee in "en 2 anderen".

| Route | Scherm | Fase |
| --- | --- | --- |
| `#/rounds/<id>` | `round-*`, `not-found`, `no-access` | 2 en 3 |
| `#/my-rounds` | `my-rounds`, `my-rounds-empty` | 4 |
| `#/calendar`, `#/calendar/<maandag>` | `calendar`, `calendar-past`, `calendar-list` | 5 en 6 |

## Stappen

Elke stap begint met de test.

### Fase 1: Basis voor de schermen van een ronde

Hangt af van: deel 2 in `develop`, en Open vraag 1. Deze fase heeft geen goedgekeurd scherm nodig.

- [ ] De functie die de toestand kiest (Ontwerp, punt 1), met een test per rij, op de minuut van de start, op 4 uur
  erna, met een minimum van drie lopers, en voor een loper die niet meeloopt.
- [ ] `isUnderWay()` werkt met het antwoord van `GET /rounds/{id}` (`report`) en met dat van `GET /me/rounds`
  (`reported`), en is één functie.
- [ ] `router.js`: "Terug" naar de vorige pagina (Ontwerp, punt 5) en een adres met meer dan één deel dat wisselt.
  `LATER` in `router.spec.js` noemt elke route van 3a en 3b apart, zodat een gebouwde route er niet meer onder valt.
- [ ] `getRound` en `listRounds` in `ENDPOINTS`, elk vanaf de fase die ze gebruikt, en `roundAnswers()` in
  `tests/browser/support/rounds.js` met antwoorden zoals de echte API ze geeft: een `status` uit `RoundStatus`, en
  `actions` die daarbij past.
- [ ] Elke route van deel 3b in `router.js`, op In aanbouw, met de naam van de pagina in `nl.json` en `en.json`. De
  tabel staat onder Ontwerp in `phase-5-round-actions.md`. Zonder deze stap komt "Afmelden" op Pagina niet gevonden uit.
- [ ] De grens in `AppShellSizeTest` en in `docs/plans/phase-5.md` (Klaar als). (Open vraag 4)
- [ ] `docs/frontend.md`: hoe een scherm met een id in het adres laadt.

**Acceptatie**: `router.spec.js`, `start.spec.js`, `start-during-round.spec.js` en `tests/Frontend` groen, en Start is
niet veranderd.

### Fase 2: Ronde vóór de start, en meelopen

Hangt af van: fase 1, Open vragen 2 en 3. Schermen: `round-buddy-needed`, `round-open-spots`, `round-just-full`,
`round-with-others`, `round-alone`, `round-full`.

- [ ] De zes schermen op één component, met de tekst over de herinnering zonder aantal dagen (beslissing 53). (Open
  vragen 2 en 3)
- [ ] De knoppen volgen `actions` (beslissing 52), met een browsertest per toestand, ook als `actions` leeg is. De
  knoppen van 3b openen In aanbouw. (Open vraag 2)
- [ ] "Ik loop mee" met "Ongedaan maken", één verzoek bij dubbel tikken, een ronde die net vol is (Ontwerp, punt 3) en
  geen bereik. De code van Start wordt gedeeld, niet gekopieerd. (Open vraag 2)
- [ ] De telefoonknop bij een loper die zijn nummer deelt, met de naam in de naam van de link, en zonder nummer geen
  knop. (Open vraag 2)
- [ ] De vaste balk met knoppen boven de tabbalk: de focus blijft zichtbaar en de knop is op 844 px in beeld (beslissing
  44). (Open vraag 2)
- [ ] Ronde niet gevonden bij een 404 en Geen toegang bij een 403, met 112 nergens op het scherm (beslissing 61), en een
  link uit een mail die na het inloggen de ronde opent.

**Acceptatie**: de browsertests in Chromium, WebKit en Firefox voor de nieuwe bestanden, `tests/Frontend`, en de
afbeeldingen naast de schermen gelegd.

### Fase 3: Ronde tijdens en na de start

Hangt af van: fase 2, Open vraag 2. Schermen: `round-in-progress`, `round-started-alone`, `round-past`,
`round-past-unreported`.

- [ ] De ronde die nu bezig is en de ronde zonder loopmaatje, met een vaste klok vóór, op en na de start. Het scherm
  wisselt vanzelf van toestand als de minuut omslaat (beslissing 46). (Open vraag 2)
- [ ] Spoed en contact in de bovenbalk met de tests uit beslissing 46: 16 en 15 minuten vóór de start, 4 uur erna, na
  een terugmelding, bij een afgelaste ronde en voor wie niet meeloopt. (Open vraag 2)
- [ ] Op 320 px staat de tekst "Spoed en contact" er en is "Terug" alleen de pijl, met een test op de zichtbare tekst en
  op de naam van beide links (beslissing 64). (Open vraag 2)
- [ ] Afgelopen ronde met de vijf uitkomsten, "Niet doorgegaan" met de reden en "Niet gelopen" zonder (beslissing 62),
  en de ronde die nog niet gemeld is. (Open vraag 2)
- [ ] De toelichting alleen voor wie haar mag lezen: geeft de API `note` niet, dan staat er geen leeg blok maar de regel
  uit het ontwerp. (Open vraag 2)
- [ ] Het label "via een AI-app" bij `channel` `mcp` (beslissing 38), met een nagebootst antwoord: de browsertests
  draaien op de set `test`, en de terugmelding via `mcp` zit alleen in `demo`. (Open vraag 2)

**Acceptatie**: als fase 2.

### Fase 4: Mijn rondes

Hangt af van: fase 1, Open vraag 2. Schermen: `my-rounds`, `my-rounds-empty`.

- [ ] De drie blokken uit drie verzoeken: Nog te doen (`to_report`), Komende rondes (`upcoming`) en Eerder (`all`,
  nieuwste eerst, Ontwerp, punt 9). Een ronde staat er één keer. (Open vraag 2)
- [ ] De uitkomst per ronde met de namen uit beslissing 54 en 62, met een test per uitkomst. (Open vraag 2)
- [ ] Leeg: geen enkele ronde, en alleen eerdere rondes. (Open vraag 2)
- [ ] Terug in de app na een minuut haalt de lijst opnieuw op (beslissing 36). (Open vraag 2)

**Acceptatie**: als fase 2.

### Fase 5: Kalender: de week

Hangt af van: fase 1, Open vraag 2. Schermen: `calendar`, `calendar-past`.

- [ ] De week met drie dagdelen per dag uit `GET /rounds`, van maandag 0:00 tot de maandag erna in Nederland, met een
  test op de week waarin de klok verzet wordt en op een telefoon in een andere tijdzone. (Open vraag 2)
- [ ] Vorige en volgende week, het weeknummer, "deze week" en "vorige week", en het adres (Ontwerp, punt 6), ook rond de
  jaarwisseling. (Open vraag 2)
- [ ] Wat er in een vak staat: Maatje nodig, Lopers, Vol, Jij en de uitkomsten, twee rondes in één dagdeel, en "Melden"
  of "Niet gemeld" (Ontwerp, punt 7). (Open vraag 2)
- [ ] De plus per dagdeel (Ontwerp, punt 8) met dag en dagdeel in zijn naam. (Open vraag 2)
- [ ] De week als tabel voor een schermlezer, met dagen en dagdelen als koppen, en elke link met de volledige uitkomst
  als naam. (Open vraag 2)
- [ ] Een laat antwoord van een andere week telt niet, met een test die het antwoord vasthoudt. (Open vraag 2)

**Acceptatie**: als fase 2, met de week op 320 px, Extra groot en tekst op 200%.

### Fase 6: Kalender: de lijst

Hangt af van: fase 5, Open vraag 2. Scherm: `calendar-list`.

- [ ] De wissel Week en Lijst (beslissing 5), die de telefoon onthoudt (Ontwerp, punt 10), ook als de browser opslag
  weigert. (Open vraag 2)
- [ ] De lijst met alleen de dagen met een ronde en de namen van de lopers, "jij" voorop, en een week zonder rondes.
  (Open vraag 2)
- [ ] Een week die voorbij is, met de uitkomsten uit `calendar-past`. (Open vraag 2)

**Acceptatie**: als fase 2.

### Fase 7: Opleveren

Hangt af van: elke fase die klaar is. Blijft er een fase open, dan beschrijft deze fase alleen wat er is.

- [ ] Een ronde vinden in de kalender en meelopen met alleen het toetsenbord, met een browsertest tegen de echte API.
- [ ] `docs/`, `CHANGELOG.md`, `docs/glossary.md` en `docs/threat-model.md` opnieuw gelezen tegen de code: wie een
  telefoonnummer, een opmerking en een toelichting ziet.
- [ ] De tabel onder Schermen in `docs/plans/phase-5.md`, en in `docs/plans/plan.md` "Fasen en stand" en, onder
  Frontend, de kalender als week met dagdelen en een lijst (beslissing 5).
- [ ] `composer test` zonder database, elke controle onder Controles, en CI groen op de pull request.

**Acceptatie**: Klaar als, punten 1 tot en met 6.

## Uitvoeren

### Wat een mens doet

| Wat | Blokkeert | Hoe |
| --- | --- | --- |
| Pull request #105 mergen | ja, alles | Alleen de beheerder van de repo |
| Prompt R en daarna prompt S in het canvas | ja, fase 2 tot en met 6 | R staat in `phase-5-account.md`, S onder Bijlagen |
| De schermen goedkeuren en exporteren | ja, elke fase voor haar eigen schermen | Met prompt B en D uit `phase-5.md` |
| Database, Mailpit en de Symfony-server starten | ja, voor browsertests | Staan ze uit, dan meldt de sessie welke |
| De pull request van draft halen en mergen | nee | Alleen de beheerder van de repo |
| VoiceOver en een echte telefoon | nee | Met de hand, en geen voorwaarde (`docs/testing.md`, By hand) |

### Controles

De commando's staan in [phase-5-account.md](phase-5-account.md#controles) en gelden hier ongewijzigd: de geraakte tests
tijdens een stap, de vijftien onderdelen aan het eind van een fase, en daarna de browsertests in Chromium. Voor dit deel
komt erbij:

- **Elke nieuwe of gewijzigde spec ook in WebKit en Firefox**, vóór een push: `cd tests/browser && symfony run npx
  playwright test --project='webkit behaviour' --project='firefox behaviour' <bestand>`.
- **De grootte van de app**: `symfony php vendor/bin/phpunit tests/Frontend/AppShellSizeTest.php`.
- **Hurl** alleen als een stap toch de API raakt.

**Vooraf nodig**: `gh pr view 105 --json state` geeft `MERGED`, `git rev-list --count HEAD..origin/develop` geeft 0, en
van elk scherm dat een fase noemt staan de afbeelding en `dark/` in `docs/design/walker/mobile/`, met status "approved"
in de README.

### Modellen

| Fase | Model | Omdat | Beslissingen |
| --- | --- | --- | --- |
| 1 | `opus` | de toestand van een ronde en het patroon voor elk scherm erna | 44, 46, 52 |
| 2 | `opus` | wie wat van een ander ziet, en een wedloop om de laatste plek | 22, 36, 37, 44, 48, 52, 53, 61 |
| 3 | `opus` | spoedhulp tijdens een ronde, en de toelichting die niet iedereen mag lezen | 38, 46, 54, 61, 62, 64 |
| 4 | `sonnet` | een lijst volgens het patroon, bewezen door browsertests | 21, 36, 51, 54, 57, 62 |
| 5 | `opus` | rekenen met weken en tijdzones, en een tabel op 320 px | 5, 21, 36, 54, 62 |
| 6 | `sonnet` | dezelfde gegevens in een andere vorm | 5, 21, 62 |
| 7 | `sonnet` | documenten en controles, daarna leest `opus` alles na | 5, 29 |

### Opdracht per fase

Eén opdracht voor elke fase, met het nummer ingevuld:

```
Lees /Users/anke.heijnen/Sites/buurtpreventie/docs/plans/phase-5-rounds.md en voer fase <n> uit, en niets anders. Lees
ook AGENTS.md, docs/frontend.md, uit docs/plans/phase-5.md "Lessen uit deel 2" en alleen de beslissingen die onder
Modellen bij fase <n> staan, en uit docs/plans/phase-5-account.md alleen "Controles".

- Het plan is het goedgekeurde ontwerp: begin geen ontwerp- of planworkflow. Beslissingen, regels en de volgorde van de
  stappen staan vast. Namen en aantallen haal je uit de code als die afwijkt van het plan.
- Sla een stap over die een open vraag noemt, en bouw geen scherm zonder status "approved" in
  docs/design/walker/mobile/README.md.
- Controleer eerst de vinkjes van deze fase tegen de code.
- Test eerst, volgens anke:writing-tests. Schrijf de code volgens anke:code-elegance.
- Maak aan het eind met Playwright een schermafbeelding van elke toestand op 390 px, licht en donker, bekijk die naast
  de goedgekeurde en herstel de verschillen. Wat bewust afwijkt, gaat in "Schermen terug naar concept" van dit plan. De
  schermafbeeldingen blijven buiten de repo.
- Zet elke keuze die het plan openliet, en elke tekst zonder goedgekeurd scherm, in de bijlage "Keuzes en teksten".
- Is er een beslissing nodig die alleen de gebruiker kan nemen, zet dan status op paused, schrijf in Stand welke, en
  stop vóór dat deel.
- Raak de dev-database niet aan, push niet en gebruik gh niet. Start of stop geen services, lees geen .env.local, en
  verander niets aan het canvas. Een geweigerd commando omzeil je niet: meld het.
- Draai aan het eind de controles en commit pas als ze groen zijn, volgens anke:commit-message. Geen commit hoort bij
  twee fasen.
- Vink de stappen af met hun bewijs en herschrijf Stand, in de laatste commit van de fase.
- Meld kort: de commits, elke controle met de uitslag, de keuzes, en wat er openbleef.
```

### Opdracht voor de review

`opus`, want fase 4, 6 en 7 hebben geen andere lezer op een sterk model.

```
Lees /Users/anke.heijnen/Sites/buurtpreventie/docs/plans/phase-5-rounds.md. Review de branch feature/phase-5-rounds
tegen origin/develop met php-team:php-code-review, langs Regels en risico's, Ontwerp en Klaar als, en de beslissingen
onder Modellen. Kijk het scherpst naar: een toestand van een ronde zonder scherm, een laat antwoord onder een ander
adres, een telefoonnummer of toelichting die buiten het scherm terechtkomt, tijd rond de start en het verzetten van de
klok, en 112 buiten Spoed en contact. Verander niets en vraag niets. Meld elke bevinding met bestand, regel, wat er
misgaat en hoe zeker je bent. Een kwetsbaarheid meld je alleen hier, niet in een bestand.
```

### Zonder toezicht

Unattended: no, because Open vragen 1 tot en met 4 blokkeren fase 1 tot en met 6. Zijn ze beantwoord, is elk scherm
goedgekeurd en draaien de database, Mailpit en de Symfony-server, dan kan dit deel in één nacht. De opdracht voor de
nacht uit [phase-5-account.md](phase-5-account.md#zonder-toezicht) is dan de basis.

## Bijlagen

### Prompt S: de conceptschermen gelijk aan de API

Eenmalig, in de chat van het canvas, na prompt R. De prompt gaat over de schermen van deel 3a, 3b en 4 samen, zodat het
canvas maar één keer verandert. Hij volgt de adviezen bij de open vragen: kiest de gebruiker anders, pas dan eerst het
punt aan dat erbij hoort.

| Punt | Hoort bij |
| --- | --- |
| 1 | Open vraag 3 van dit deel |
| 2 tot en met 5 | Ontwerp, punten 1, 7 en 9 van dit deel |
| 6 | Open vraag 2 van deel 3b |
| 7 tot en met 11 | Ontwerp en Open vraag 3 van deel 3b |
| 12 | Open vraag 1 van deel 4 |

````text
Pas op de pagina Mobile de schermen hieronder aan. Lees eerst de bron van elk scherm opnieuw. Verander alleen wat hier
staat: geen ander scherm, geen andere tekst en geen andere maat. Gebruik de onderdelen, kleuren en maten die het canvas
al heeft, voor licht en voor donker (de tweak "donker"). Neem elke tekst letterlijk over. Elk scherm hieronder heeft of
krijgt de titel "🔴 <naam> · concept". Een nieuw scherm is een eigen bestand van 390 px breed en minstens 844 px hoog,
naast het scherm waar het bij hoort. Maak elk kader zo hoog als zijn inhoud.

A. Een ronde bekijken
1. round-buddy-needed: haal de opmerking van Joost weg uit het blok AFSPRAAK. De regel "Start: ..." blijft. Een loper
   die nog niet meeloopt, ziet geen opmerkingen.
2. Nieuw: round-started-alone, "Ronde — begonnen, te weinig lopers", naast round-in-progress. Een kopie van
   round-in-progress met deze verschillen. Het label "Nu bezig, gestart om 20:00" wordt "Begonnen om 20:00", grijs. In
   het blok LOPERS staat alleen "Mila (jij)". Onder het blok AFSPRAAK komt de tekst: Er zijn te weinig lopers, dus deze
   ronde telt niet als gelopen. De knop onderaan heet "De ronde ging niet door", in de stijl van die knop op
   report-result, en gaat naar round-not-walked. "Resultaat melden" is er niet. "Spoed en contact" blijft in de
   bovenbalk.
3. Nieuw: round-past-unreported, "Afgelopen ronde — nog niet gemeld", naast round-past. Een kopie van round-past. Het
   label is "Nog niet gemeld", oranje, zoals in calendar-past. In het blok RESULTAAT staat: Er is nog geen resultaat
   gemeld. Onderaan komt een vaste balk met de knop "Resultaat melden", zoals op round-in-progress. Die gaat naar
   report-result.
4. my-rounds: onder de kop "Eerder" komt in de grijze tekststijl: Je ziet de laatste 3 maanden.
5. calendar-past: voeg op zaterdag 14 november, in de avond, een ronde van anderen toe: 20:00, met daaronder "Niet
   gemeld". Dezelfde stijl als "Melden" (oranje, gestreepte rand). Hij gaat naar round-past-unreported. "Melden" blijft
   voor de ronde waar Mila zelf op stond.

B. Een ronde wijzigen
6. plan-round, form-error en change-round: het veld "Opmerking (mag leeg blijven)" wordt "Waar spreken jullie af? (mag
   leeg blijven)", met als voorbeeldtekst: Bijvoorbeeld: bij de bakker. Eronder komt in de grijze tekststijl: Elk lid
   kan dit lezen. Daaronder blijft de hint "Schrijf geen namen, ..." staan. Op change-round is dit veld nieuw, onder
   Startpunt.
7. round-not-walked: onder het veld "Waarom niet? (mag leeg blijven)" komt in de grijze tekststijl: Elk lid kan dit
   lezen. Daaronder: Schrijf geen namen, kentekens of signalementen. Zag je iets strafbaars? Geef het direct door aan de
   politie.
8. Nieuw: confirm-withdrawal-enough, "Afmelden — genoeg lopers over", naast confirm-withdrawal. Een kopie. De tekst
   wordt: Er blijven genoeg lopers over. De ronde gaat gewoon door.
9. Nieuw: delete-round, "Ronde verwijderen", naast change-round. Een kopie van confirm-withdrawal-last. "Annuleren" gaat
   naar change-round. De kop wordt: Ronde verwijderen? De tekst wordt: De ronde van dinsdag 24 november, 20:00
   verdwijnt. Je kunt dit niet terugdraaien. De rode knop heet "Verwijderen". "Ronde verwijderen" op change-round opent
   dit scherm.
10. round-with-others, round-in-progress en round-alone: bij een opmerking van Mila zelf ("Jij: ...") komt rechts de
   link "Verwijderen", in de rode tekstkleur, minstens 44 px hoog. Hij gaat naar delete-comment.
11. Nieuw: delete-comment, "Opmerking verwijderen", naast add-comment. Een kopie van delete-round. "Annuleren" gaat naar
   round-with-others. De kop wordt: Opmerking verwijderen? De tekst wordt: "Ik ben er om 19:55." Daaronder: Je kunt dit
   niet terugdraaien. De rode knop heet "Verwijderen".

C. Zonder internet
12. Nieuw: calendar-offline, "Kalender — offline", naast calendar, en my-rounds-offline, "Mijn rondes — offline", naast
   my-rounds. Elk een kopie, met onder de bovenbalk dezelfde zwarte melding als op start-offline. Een ronde is geen link
   en heeft geen pijl. Op calendar-offline zijn de plus in een dagdeel en de knop "Ronde plannen" weg. Op
   my-rounds-offline is "Resultaat melden" grijs, zoals "Ik loop mee" op start-offline.

Voeg aan het eind elk nieuw scherm toe aan flow, met dezelfde pijlen als hierboven. Zet nergens "goedgekeurd": dat doe
ik zelf. Meld daarna in een tabel per bestand: nieuw of gewijzigd, de titel, de hoogte, en wat je niet kon doen. Voeg
voor docs/design/walker/mobile/README.md per nieuw scherm een regel toe: bestandsnaam, titel, "draft" en de hoogte.
````

### Schermen terug naar concept

Wat bij het bouwen bewust anders wordt dan de goedgekeurde afbeelding, staat hier, met de reden. Nog leeg.

### Keuzes en teksten

| Fase | Soort | Wat | Waarom en alternatief | Waar |
| --- | --- | --- | --- | --- |
