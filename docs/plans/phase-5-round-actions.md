---
status: draft branch: feature/phase-5-round-actions ---

# Fase 5, deel 3b: een ronde plannen, wijzigen en melden (T9 en T10)

Een loper plant, wijzigt en verwijdert een ronde, meldt zich af, plaatst een opmerking en meldt hoe het ging.

## Stand

| Fase | Stappen klaar | Stand |
| --- | --- | --- |
| 1. Basis voor een scherm van één stap, en afmelden | 0 van 5 | Open vraag 1 |
| 2. Opmerking plaatsen en verwijderen | 0 van 4 | Open vragen 1 en 3 |
| 3. Resultaat melden en ging niet door | 0 van 6 | Open vraag 1 |
| 4. Ronde plannen | 0 van 6 | Open vragen 1 en 2 |
| 5. Ronde wijzigen en verwijderen | 0 van 4 | Open vragen 1, 2 en 3 |
| 6. Opleveren | 0 van 5 | open |

- **Per**: 27 december 2026, `develop`; dit deel begint als deel 3a gemergd is.
- **Gestopt bij**: nog niet begonnen.
- **Volgende**: geen stap is vrij; eerst de open vragen.
- **Wacht op een mens**: geen, buiten de open vragen.
- **Let op**: de API weigert al wat niet mag. Een scherm hier voegt geen regel toe, maar legt een weigering uit.

## Doel

1. Elk scherm in de tabel hieronder is gebouwd zoals de goedgekeurde afbeelding.
2. Elke knop op een ronde, op Mijn rondes en in de kalender opent een gebouwd scherm; In aanbouw blijft alleen voor de
   Handleiding voor lopers.

| Groep in `docs/design/walker/mobile/README.md` | Schermen | Ontwerp |
| --- | --- | --- |
| Comment and withdrawal | alle drie | concept |
| Result | `report-result`, `round-not-walked` | concept |
| Planning a round | alle drie | concept |
| nieuw, uit prompt S | `confirm-withdrawal-enough`, `delete-round`, `delete-comment` | nog te maken |

Bronnen: `docs/plans/phase-5.md` voor de feiten (vastgesteld 1 tot en met 29), de beslissingen (1 tot en met 76), de
afspraken en [de lessen uit deel 2](phase-5.md#lessen-uit-deel-2); een beslissing zonder bestandsnaam hieronder staat
daar. `docs/plans/phase-5-rounds.md` voor de toestanden van een ronde en voor prompt S, die ook de schermen van dit deel
aanpast.

**Buiten dit deel**: een ronde plannen voor iemand anders, een loper van een ronde halen en een resultaat van een ander
verwijderen. Dat zijn rechten van de coördinator (fase 5b).

## Open vragen

1. **De schermen goedkeuren.** De gebruiker, na prompt S. Blokkeert: fase 1 tot en met 5, elk alleen voor de eigen
   schermen.
2. **Waar komt de tekst terecht die een loper bij het plannen typt?** De gebruiker beslist. Blokkeert: fase 4 en 5.
   - Het canvas heeft een veld "Opmerking". De API bewaart dat als opmerking, en die ziet alleen wie al op de ronde
     staat. Het loopmaatje dat de loper zoekt, leest hem dus niet.
   - **Advies: het veld wordt "Waar spreken jullie af?"** en gaat naar `startNote`. Die ziet elk lid, en hij staat op de
     ronde al bij "Start:". Een opmerking plaatsen kan daarna op de ronde zelf. De API heeft het veld al, bij plannen en
     bij wijzigen.
   - **Alternatief**: het veld houden zoals het is, met een zin die zegt wie het leest.
3. **Vraagt de app om een bevestiging bij het verwijderen van een ronde en van een eigen opmerking?** De gebruiker
   beslist. Blokkeert: fase 2 en 5.
   - Het canvas zegt bij Opmerking toevoegen "Je kunt hem later weer verwijderen", maar heeft daar geen knop voor.
     "Ronde verwijderen" werkt in het canvas zonder vraag.
   - **Advies: ja, beide**, zoals bij het intrekken van een koppeling: het kan niet terug. Prompt S maakt de twee
     schermen.
   - **Alternatief**: bij een opmerking direct verwijderen met "Ongedaan maken". De app plaatst hem dan opnieuw, met een
     andere tijd en onderaan de lijst. Dat is geen echte weg terug.

## Klaar als

1. Elk scherm uit de tabel goedgekeurd en gebouwd is.
2. Geen link in de app op Pagina niet gevonden uitkomt, en In aanbouw alleen opent voor de Handleiding voor lopers.
3. Elke actie die niet terug kan, eerst om een bevestiging vraagt; elke andere heeft "Ongedaan maken" of is te wijzigen
   (test per actie).
4. Een formulier bij een fout, bij een 5xx en zonder bereik blijft staan met wat de loper invulde (beslissing 44).
5. axe-core op elk scherm en elke toestand geen overtreding vindt, en een ronde plannen en een resultaat melden met
   alleen het toetsenbord lukt, in de job "Browser" (beslissing 29).
6. Elke controle onder Controles groen is, en CI groen op de laatste commit van de pull request naar `develop`. De merge
   volgt na akkoord van de beheerder van de repo.

## Regels en risico's

1. Een veld dat elk lid kan lezen (`startNote` en de reden bij ging niet door), zegt dat onder het veld, met de hint van
   beslissing 23.
2. De app verstuurt een actie één keer: een tweede tik tijdens het verzoek doet niets, met een test met `clickTwice()`.
3. Wat een loper typte, staat alleen in het formulier: niet in `localStorage`, een log of een adres.
4. Geen scherm van dit deel noemt 112 in een tekst van de app (beslissing 61).
5. Tekst van een loper en de naam van een uitkomst of startpunt komen als tekst in de DOM, nooit als HTML.
6. Een kwetsbaarheid die nog openstaat, komt alleen in het verslag aan de gebruiker, nooit in de repo, een commit of de
   pull request.
7. Een test wordt niet afgezwakt, overgeslagen of weggehaald om groen te worden.

| Risico | Gevolg | Maatregel |
| --- | --- | --- |
| Het bereik valt weg nadat de API een ronde of opmerking bewaarde | De loper verstuurt hem nog een keer, en er staan er twee | De melding zegt waar de loper eerst kijkt (Ontwerp, punt 4) |
| Iemand anders meldt het resultaat, of loopt mee, terwijl het formulier open staat | De API weigert | Het scherm gaat naar de ronde en zegt wat er veranderde (Ontwerp, punt 1) |
| Een beheerder archiveert een uitkomst of startpunt terwijl het formulier open staat | De API weigert | De fout bij het veld, en de lijst wordt opnieuw opgehaald |
| De laatste loper meldt zich af en de ronde bestaat niet meer | "Terug" leidt naar een ronde die weg is | Na afloop vervangt Mijn rondes het adres |

## Ontwerp

Punten 1 tot en met 9 vullen in wat de beslissingen openlaten. In `draft` kan de gebruiker ze nog wijzigen.

1. **Elk scherm haalt eerst de ronde op en kijkt in `actions`.** Mag de actie niet (meer), dan opent de ronde, met een
   melding in gewone taal. Zo werkt ook een adres dat een loper bewaarde.
2. **Na het opslaan vervangt de ronde het adres van het formulier**, met een melding. De terugknop komt dus niet op een
   verstuurd formulier uit. Bestaat de ronde niet meer (verwijderd, of de laatste loper meldde zich af), dan is dat Mijn
   rondes.
3. **"Ongedaan maken"** staat in de melding na afmelden (opnieuw aanmelden) en na een resultaat (`DELETE /reports/{id}`,
   beslissing 54). Is de ronde intussen vol, dan zegt de melding dat. Na het afmelden van de laatste loper, na ging niet
   door en na verwijderen is er geen weg terug, dus daar vraagt het scherm het vooraf.
4. **Geen bereik bij het versturen van een nieuwe ronde of opmerking**: de app weet niet of die bewaard is. De melding
   zegt: "Je hebt geen internet. Kijk eerst bij Mijn rondes of je ronde er al staat." Bij een resultaat en bij ging niet
   door hoeft dat niet: een tweede keer weigert de API.
5. **Afmelden heeft drie teksten**, naar wat er overblijft: niemand (de ronde vervalt), minder dan het minimum (de ronde
   zoekt weer een loopmaatje, en de anderen krijgen bericht) of genoeg lopers. Het aantal en de namen komen uit de
   ronde, niet uit de tekst van het canvas: met een minimum van drie blijven er twee over die "nog" zoeken.
6. **Begintijd is een lijst per half uur binnen het dagdeel**: ochtend 0:00 tot en met 11:30, middag 12:00 tot en met
   17:30, avond 18:00 tot en met 23:30, met 10:00, 14:00 en 20:00 vooraf gekozen. Vandaag vallen tijden die voorbij zijn
   weg. De nacht hoort bij de ochtend, want de API rekent ook zo (`Daypart`). Een bestaande ronde op een andere tijd,
   zoals 19:45, houdt die tijd als keuze. Alternatief: het tijdveld van de telefoon; dat ziet er op elk toestel anders
   uit en kent het dagdeel niet.
7. **De datum is het datumveld van de telefoon** (`<input type="date">`) met vandaag als eerste dag. Safari 15 kent het
   veld, maar niet elke browser houdt de grens tegen bij typen, dus de fout uit `form-error` blijft nodig.
8. **Het dagdeel is een hulp bij het kiezen** en gaat niet naar de API: die rekent het uit de begintijd.
9. **Toelichting verdwijnt bij een uitkomst zonder toelichting** (beslissing 54). Kiest de loper daarna weer een andere
   uitkomst, dan staat de tekst er nog; alleen wat in beeld is, gaat mee.

| Route | Scherm | Fase |
| --- | --- | --- |
| `#/rounds/<id>/withdraw` | `confirm-withdrawal`, `-enough`, `-last` | 1 |
| `#/rounds/<id>/comment` | `add-comment` | 2 |
| `#/rounds/<id>/comments/<comment>/delete` | `delete-comment` | 2 |
| `#/report/<id>` | `report-result` | 3 |
| `#/rounds/<id>/cancel` | `round-not-walked` | 3 |
| `#/rounds/new`, `#/rounds/new/<dag>/<dagdeel>` | `plan-round`, `form-error` | 4 |
| `#/rounds/<id>/change` | `change-round`, `form-error` | 5 |
| `#/rounds/<id>/delete` | `delete-round` | 5 |

`#/report/<id>` staat al in `router.js`, en Start linkt ernaartoe.

## Stappen

Elke stap begint met de test.

### Fase 1: Basis voor een scherm van één stap, en afmelden

Hangt af van: deel 3a in `develop`, Open vraag 1. Schermen: `confirm-withdrawal`, `confirm-withdrawal-enough`,
`confirm-withdrawal-last`.

- [ ] Wat elk scherm van dit deel deelt: de ronde ophalen, `actions` controleren, één verzoek tegelijk, en na afloop het
  adres vervangen (Ontwerp, punten 1 en 2). (Open vraag 1)
- [ ] De routes van dit deel, die sinds deel 3a In aanbouw openen, krijgen `isModal` en een "Annuleren" dat naar de
  ronde gaat, ook als de loper het adres zelf opent. (Open vraag 1)
- [ ] Afmelden met de drie teksten (Ontwerp, punt 5), ook met een minimum van drie lopers. (Open vraag 1)
- [ ] "Ongedaan maken" na afmelden, niet voor de laatste loper, en een ronde die intussen vol is. (Open vraag 1)
- [ ] De ronde begint terwijl het scherm open staat: de API weigert, en de ronde zegt waarom. (Open vraag 1)

**Acceptatie**: de browsertests in Chromium, WebKit en Firefox voor de nieuwe bestanden, `tests/Frontend`, en de
afbeeldingen naast de schermen gelegd.

### Fase 2: Opmerking plaatsen en verwijderen

Hangt af van: fase 1, Open vragen 1 en 3. Schermen: `add-comment`, `delete-comment`.

- [ ] Opmerking toevoegen met de hint, gekoppeld met `aria-describedby` (beslissing 23): leeg, alleen spaties, en over
  de 2000 tekens. (Open vraag 1)
- [ ] Geen bereik bij het plaatsen (Ontwerp, punt 4): de tekst blijft staan en de melding wijst naar de ronde. (Open
  vraag 1)
- [ ] "Verwijderen" bij een eigen opmerking: de `authorId` is de eigen `id`. `actions` noemt dit niet, en de API weigert
  het bij die van een ander. (Open vraag 3)
- [ ] Opmerking verwijderen met de vraag vooraf, ook als hij al weg is. (Open vraag 3)

**Acceptatie**: als fase 1.

### Fase 3: Resultaat melden en ging niet door

Hangt af van: fase 1, Open vraag 1. Schermen: `report-result`, `round-not-walked`.

- [ ] De uitkomsten uit `GET /outcomes` in de volgorde van de API, met de uitleg per `kind` uit de vertalingen
  (beslissing 54), ook met twee uitkomsten van dezelfde soort en zonder uitkomst. (Open vraag 1)
- [ ] Toelichting alleen bij `remarks` en `incident` (Ontwerp, punt 9), met een test op wat er verstuurd wordt. (Open
  vraag 1)
- [ ] Versturen, de melding met "Ongedaan maken", en een ronde die een ander net meldde. (Open vraag 1)
- [ ] Ging niet door, met de reden en de zin dat elk lid die leest (vastgesteld 28). (Open vraag 1)
- [ ] De weg vanaf Start, Mijn rondes, de kalender en een ronde, en "Annuleren" terug naar waar de loper was. (Open
      vraag 1)
- [ ] Melden met alleen het toetsenbord, tegen de echte API. (Open vraag 1)

**Acceptatie**: als fase 1.

### Fase 4: Ronde plannen

Hangt af van: fase 1, Open vragen 1 en 2. Schermen: `plan-round`, `form-error`.

- [ ] Datum, dagdeel en begintijd (Ontwerp, punten 6 tot en met 8), vooraf ingevuld vanuit een leeg dagdeel, met een
  verzonnen dag in het adres, en op een telefoon in een andere tijdzone. (Open vraag 1)
- [ ] De begintijd als moment met de juiste afstand tot UTC, in de week waarin de klok verzet wordt. (Open vraag 1)
- [ ] Startpunt uit `GET /meeting-points` met "Kies later", ook zonder startpunten. (Open vraag 1)
- [ ] Waar spreken jullie af, naar `startNote`, over de 500 tekens. (Open vraag 2)
- [ ] De fouten uit `form-error` bij het veld waar ze over gaan, met de focus op het eerste, ook als de API ze geeft
  (`start_in_past`). (Open vraag 1)
- [ ] Na het plannen opent de ronde; zonder bereik de melding uit Ontwerp, punt 4. (Open vraag 1)

**Acceptatie**: als fase 1.

### Fase 5: Ronde wijzigen en verwijderen

Hangt af van: fase 4, Open vragen 1, 2 en 3. Schermen: `change-round`, `delete-round`.

- [ ] Hetzelfde formulier met de waarden van de ronde, dat alleen verstuurt wat veranderde (JSON Merge Patch): een leeg
  veld wist, een veld dat gelijk bleef gaat niet mee. (Open vraag 1)
- [ ] Een gearchiveerd startpunt en een tijd buiten de lijst blijven staan tot de loper iets anders kiest. (Open vraag
      2)
- [ ] Een loopmaatje meldt zich aan terwijl het formulier open staat: de API weigert, en de ronde zegt waarom. (Open
  vraag 1)
- [ ] Verwijderen met de vraag vooraf, daarna Mijn rondes. (Open vraag 3)

**Acceptatie**: als fase 1.

### Fase 6: Opleveren

Hangt af van: elke fase die klaar is. Blijft er een fase open, dan beschrijft deze fase alleen wat er is.

- [ ] `LATER` in `router.spec.js` bevat alleen `#/handbook`, en de tocht langs alle links slaagt (Klaar als, punt 2).
- [ ] Een ronde van plannen tot resultaat melden met alleen het toetsenbord, tegen de echte API.
- [ ] `docs/`, `CHANGELOG.md`, `docs/glossary.md` en `docs/threat-model.md` opnieuw gelezen tegen de code.
- [ ] De tabel onder Schermen in `docs/plans/phase-5.md`, en in `docs/plans/plan.md` "Fasen en stand" en, onder
  Frontend, de vaste hint bij een notitie zonder nummers (beslissing 23).
- [ ] `composer test` zonder database, elke controle onder Controles, en CI groen op de pull request.

**Acceptatie**: Klaar als, punten 1 tot en met 6.

## Uitvoeren

### Wat een mens doet

| Wat | Blokkeert | Hoe |
| --- | --- | --- |
| Deel 3a mergen | ja, alles | Alleen de beheerder van de repo |
| De schermen goedkeuren en exporteren | ja, elke fase voor haar eigen schermen | Prompt S uit `phase-5-rounds.md`, daarna B en D uit `phase-5.md` |
| Database, Mailpit en de Symfony-server starten | ja, voor browsertests | Staan ze uit, dan meldt de sessie welke |
| De pull request van draft halen en mergen | nee | Alleen de beheerder van de repo |
| VoiceOver en een echte telefoon | nee | Met de hand, en geen voorwaarde (`docs/testing.md`, By hand) |

### Controles

De commando's staan in [phase-5-account.md](phase-5-account.md#controles), met Hurl alleen als een stap toch de API
raakt. Voor dit deel komt erbij wat onder Controles in [phase-5-rounds.md](phase-5-rounds.md#controles) staat: nieuwe
specs ook in WebKit en Firefox, en de grootte van de app.

**Vooraf nodig**: `test -f frontend/js/screens/round.js` op `develop`, `git rev-list --count HEAD..origin/develop` geeft
0, en van elk scherm dat een fase noemt staan de afbeelding en `dark/` in `docs/design/walker/mobile/`, met status
"approved" in de README.

### Modellen

| Fase | Model | Omdat | Beslissingen |
| --- | --- | --- | --- |
| 1 | `opus` | het patroon voor elk formulier erna, en een ronde die verdwijnt | 36, 37, 44, 52 |
| 2 | `sonnet` | een formulier volgens het patroon | 23, 38, 44, 58 |
| 3 | `opus` | wat elk lid leest, en twee lopers die tegelijk melden | 23, 37, 44, 52, 54, 58, 62 |
| 4 | `opus` | rekenen met tijd, en een fout per veld | 23, 44, 58 |
| 5 | `opus` | een wijziging die de ronde van een ander kan raken | 44, 52 |
| 6 | `sonnet` | documenten en controles, daarna leest `opus` alles na | 23, 29, 34 |

### Opdracht per fase

Eén opdracht voor elke fase, met het nummer ingevuld:

```
Lees /Users/anke.heijnen/Sites/buurtpreventie/docs/plans/phase-5-round-actions.md en voer fase <n> uit, en niets anders.
Lees ook AGENTS.md, docs/frontend.md, uit docs/plans/phase-5.md "Lessen uit deel 2" en alleen de beslissingen die onder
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

`opus`, want fase 2 en 6 hebben geen andere lezer op een sterk model.

```
Lees /Users/anke.heijnen/Sites/buurtpreventie/docs/plans/phase-5-round-actions.md. Review de branch
feature/phase-5-round-actions tegen origin/develop met php-team:php-code-review, langs Regels en risico's, Ontwerp en
Klaar als, en de beslissingen onder Modellen. Kijk het scherpst naar: een actie die twee keer verstuurd wordt, een actie
die niet terug kan zonder vraag vooraf, een veld dat elk lid leest zonder dat het scherm dat zegt, een begintijd rond
het verzetten van de klok, en een formulier dat zijn tekst verliest bij een fout. Verander niets en vraag niets. Meld
elke bevinding met bestand, regel, wat er misgaat en hoe zeker je bent. Een kwetsbaarheid meld je alleen hier, niet in
een bestand.
```

### Zonder toezicht

Unattended: no, because Open vragen 1 tot en met 3 blokkeren fase 1 tot en met 5. Zijn ze beantwoord, is deel 3a
gemergd, is elk scherm goedgekeurd en draaien de database, Mailpit en de Symfony-server, dan kan dit deel in één nacht,
met de opdracht uit [phase-5-account.md](phase-5-account.md#zonder-toezicht) als basis.

## Bijlagen

### Schermen terug naar concept

Wat bij het bouwen bewust anders wordt dan de goedgekeurde afbeelding, staat hier, met de reden. Nog leeg.

### Keuzes en teksten

| Fase | Soort | Wat | Waarom en alternatief | Waar |
| --- | --- | --- | --- | --- |
